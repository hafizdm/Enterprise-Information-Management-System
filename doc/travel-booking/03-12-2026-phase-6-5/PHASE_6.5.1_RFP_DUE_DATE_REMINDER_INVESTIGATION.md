# PHASE 6.5.1 — INVESTIGASI RFP DUE DATE REMINDER
## Laporan Investigasi Notification Engine Phase 6.1 & Kesiapan Scheduler (READ-ONLY)

**Tanggal:** 3 Desember 2026  
**Project:** EIMS — PT Rapid Infrastruktur Indonesia  
**Mode:** Strictly Read-Only Investigation (Tanpa Perubahan Kode, Database, Migration, maupun Konfigurasi)

---

## 1. Kondisi Notification Engine Saat Ini

Notification Engine Phase 6.1 telah berjalan dengan arsitektur terpusat yang terisolasi pada mailbox internal (`eims-notification@rapidinfrastruktur.com` via `MicrosoftGraphMailService`, terpisah dari mailbox vendor):

- **Katalog Terpusat (`NotificationTypeRegistry`):** Mendukung pendaftaran tipe notifikasi per `(module, notification_type, channel)` lengkap dengan flag kapabilitas `supports_manual`, `supports_schedule`, `supports_event`, `supports_threshold`, `supports_template`, `default_template`, `allowed_placeholders`, dan `threshold_schema`.
- **Manajemen Admin (`NotificationSetting`, `NotificationRecipient`, `NotificationSchedule`):** Administrator (`System Administrator`) dapat mengaktifkan/menonaktifkan master switch (`is_active`), mengelola penerima `TO`/`CC` statis (manual email, User, atau Role), mengatur jadwal eksekusi (`daily`, `weekly`, `biweekly`, `monthly` dalam `Asia/Jakarta`), menyesuaikan template (`subject`, `intro`, `outro`), serta mengubah nilai `threshold_config` dari UI `/admin/notification-settings`.
- **Dispatcher & Queue (`InternalNotificationDispatcher` & `SendInternalNotificationEmailJob`):** Mengunci idempotency via `delivery_request_key` unik di database, merender template, mencatat log ke `notification_delivery_logs`, lalu mendispatch `SendInternalNotificationEmailJob` (`ShouldQueue`, `ShouldBeUnique`, `ShouldQueueAfterCommit`, `tries = 3`, `backoff = [15, 60, 180]`) dengan `->afterCommit()`.

---

## 2. File dan Komponen yang Diperiksa

- `app/Services/Notification/NotificationTypeRegistry.php`
- `app/Services/Notification/InternalNotificationDispatcher.php`
- `app/Services/Notification/NotificationSettingService.php`
- `app/Services/Notification/NotificationIdempotencyKeyGenerator.php`
- `app/Services/Notification/TravelRequestNotificationService.php`
- `app/Models/Notification/NotificationSetting.php`
- `app/Models/Notification/NotificationSchedule.php`
- `app/Models/Notification/NotificationDeliveryLog.php`
- `app/Jobs/Notification/SendInternalNotificationEmailJob.php`
- `app/Console/Commands/Travel/DispatchScheduledVendorOutstandingReportsCommand.php`
- `routes/console.php`
- `app/Models/Travel/TravelRfp.php`

---

## 3. Jawaban Pertanyaan Investigasi (1–9)

1. **Cara menambahkan notification type baru untuk RFP Due Date:**
   - Daftarkan definisi baru di `NotificationTypeRegistry::builtInDefinitions()` (mis. module `finance`, `notification_type: 'rfp_due_date_reminder'`, `channel: 'email'`) dengan `auto_sync => true`, `default_active => false` (aman sampai admin mengaktifkannya & mengisi penerima), `supports_schedule => true`, `supports_threshold => true`, `supports_template => true`, serta `threshold_schema` dan `allowed_placeholders`.
2. **Dukungan pengiriman terjadwal:**
   - **Ya, sudah didukung penuh.** `NotificationSchedule` menyimpan `frequency_type`, `time_of_day`, `timezone` (`Asia/Jakarta`), `next_run_at`, dan `is_active`. `routes/console.php` mendaftarkan command scheduler `->everyMinute()->withoutOverlapping()->runInBackground()`, dan `NotificationSettingService::getDueSchedules()` + `advanceScheduleAfterRun()` mengelola eksekusi dan pergeseran jadwal berikutnya secara atomik (`DB::transaction` + `lockForUpdate`).
3. **Pengelolaan konfigurasi reminder sebelum Due Date, pada Due Date, dan setelah Overdue:**
   - `NotificationSetting::threshold_config` (JSON) dan `threshold_schema` pada `NotificationTypeRegistry` sudah mendukung konfigurasi angka dari UI Admin tanpa mengubah kode!
   - Dapat didefinisikan `threshold_schema` misalnya:
     - `remind_days_before` (default `3`, min `0`, max `30`) — pengingat `H-N` sebelum `due_date`.
     - `remind_on_due_date` / toggle `H-0` (atau cukup `1`/`0`, karena `threshold_schema` mendukung parameter numerik).
     - `remind_overdue_interval_days` (default `1` atau `7`, min `1`, max `30`) — pengingat berkala setelah `Overdue`, atau dikirim harian pada jam terjadwal untuk setiap RFP `Overdue` (atau per slot harian).
4. **Penentuan penerima notifikasi:**
   - Menggunakan `NotificationSettingService::resolveCombinedRecipients($module, $notificationType, $dynamicTo, $dynamicCc, $channel)`:
     - **Penerima utama (`TO`):** Dikonfigurasi di `NotificationSetting` (`NotificationRecipient`), misalnya **Role `Finance`** (atau email grup Finance).
     - **Penerima tembusan (`CC`):** Opsional dapat dikonfigurasi di `NotificationRecipient` (mis. **Role `GA HO`** atau pembuat RFP `$rfp->creator` sebagai `dynamic_cc` bila disetujui bisnis).
     - Jika tidak ada penerima `TO` aktif atau setting tidak aktif (`is_deliverable === false`), `InternalNotificationDispatcher` tidak mengirim email dan mencatat `NotificationDeliveryLog` berstatus `failed` (`cancelled_setting_inactive` / `cancelled_no_active_to_recipients`).
5. **Pencegahan reminder yang sama dikirim berulang (Idempotency):**
   - `notification_delivery_logs.delivery_request_key` memiliki constraint `UNIQUE` dan dikunci dengan `lockForUpdate()` di `InternalNotificationDispatcher::dispatch()`.
   - Untuk reminder RFP Due Date, kunci idempotency harus menyertakan identitas slot/tanggal + jenis reminder/RFP, misalnya:
     - Mode **Digest Harian** (1 email rekap untuk Finance per jadwal): `sched:finance:rfp_due_date_reminder:email:{utcSlot_YmdHis}Z` (via `NotificationIdempotencyKeyGenerator::forScheduledRun()`).
     - Atau mode **Per-RFP per Hari/Milestone**: `thresh:finance:rfp_due_date_reminder:email:rfp:{rfp_id}:{milestone_or_Ymd}` (sehingga 1 RFP tidak pernah menerima reminder milestone/hari yang sama lebih dari 1x meski scheduler berjalan ulang).
6. **Penanganan RFP yang sudah `paid` atau `cancelled`:**
   - Query kandidat wajib memfilter `where('status', 'unpaid')` dan mengecek ulang `$freshRfp->status === 'unpaid'` tepat sebelum dispatch. Selain itu, `TravelRfp::getDueStatusAttribute()` sudah mengembalikan `null` bila `status !== 'unpaid'`.
7. **Penanganan RFP tanpa Due Date (`due_date IS NULL`):**
   - Query kandidat wajib memakai `whereNotNull('due_date')`. RFP dengan `due_status === TravelRfp::DUE_STATUS_NO_DUE_DATE` diabaikan oleh reminder otomatis (tidak pernah dianggap `Upcoming`, `Due Today`, maupun `Overdue`).
8. **Pencatatan keberhasilan & kegagalan di Delivery Log:**
   - Sebelum dikirim: `status = 'queued'`, `attempts = 0`, `recipients_to_snapshot`, `recipients_cc_snapshot`, `subject`, `context_meta`.
   - Saat diproses worker: `status = 'processing'`, `attempts` bertambah, `graph_message_id` / `draft_created` dicatat untuk mencegah kirim ganda pada retry.
   - Berhasil diterima Microsoft Graph: `status = 'accepted_by_graph'`, `sent_at`, `graph_message_id`, `internet_message_id`.
   - Gagal: `status = 'failed'`, `failed_at`, `graph_status`, `error_message` (disanitasi).
9. **Aktivasi reminder melalui Notification Settings:**
   - Karena `NotificationTypeRegistry::syncRegisteredSettings()` menyinkronkan definisi dengan `auto_sync => true` tanpa menimpa pengaturan admin, tipe baru otomatis muncul di `/admin/notification-settings`. Administrator cukup mengaktifkan master toggle (`is_active`), menambahkan penerima (`TO`/`CC`), mengaktifkan jadwal (`NotificationSchedule`), dan menyesuaikan `threshold_config`.

---

## 4. Rekomendasi Jadwal, Penerima & Idempotency (Untuk Desain Phase 6.5.2)

- **Mode Pengiriman yang Direkomendasikan (Digest Harian Terjadwal vs Per-RFP):**
  - **Rekomendasi Utama: Scheduled Daily Digest (1 email ringkasan harian per jadwal aktif)** pada jam kerja (mis. `08:00 WIB`), mengelompokkan daftar RFP `unpaid` yang masuk kriteria `Upcoming (H <= N)`, `Due Today (H-0)`, dan `Overdue`.
  - **Alasan:** Menghindari spam kotak masuk Finance apabila terdapat puluhan RFP yang jatuh tempo di hari yang sama, selaras dengan pola `DispatchScheduledVendorOutstandingReportsCommand`, dan tetap mendukung `send_when_empty = false` (tidak mengirim email bila tidak ada RFP yang memenuhi kriteria reminder pada hari itu).
- **Penerima:**
  - `TO`: Dikelola di `NotificationSetting` (rekomendasi default/konfigurasi admin: Role `Finance`).
  - `CC`: Opsional di `NotificationSetting` (mis. Role `GA HO` bila diperlukan).
- **Idempotency:**
  - Gunakan `NotificationIdempotencyKeyGenerator::forScheduledRun('finance', 'rfp_due_date_reminder', $scheduledSlotUtc)` yang menghasilkan kunci unik per slot jadwal (`sched:finance:rfp_due_date_reminder:email:{YmdHis}Z`), ditambah `lockForUpdate()` pada `NotificationSchedule`.

---

## 5. Risiko dan Dampak

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| `default_active => true` tanpa penerima `TO` | Log `failed` muncul di dashboard admin sebelum dikonfigurasi | Set `default_active => false` sampai admin mengaktifkan & mengisi penerima `Finance` |
| Spam email jika 1 email per RFP setiap hari | Kotak masuk Finance penuh | Gunakan format **Daily Digest** + `send_when_empty = false` |
| RFP baru saja dibayar sebelum worker jalan | Email mengingatkan tagihan yang sudah lunas | Evaluasi query `status = 'unpaid'` dilakukan tepat saat jadwal dieksekusi sebelum dispatch |
| Pengiriman ke mailbox vendor | Melanggar isolasi email internal | Gunakan hanya `InternalNotificationDispatcher` (`eims-notification@rapidinfrastruktur.com`) |

---

## 6. Rekomendasi Desain Phase 6.5.2

Pada tahap **Phase 6.5.2 (Business & Technical Design)**, disarankan merancang:
1. Spesifikasi katalog `finance.rfp_due_date_reminder` pada `NotificationTypeRegistry` (placeholder, default template, `threshold_schema` untuk `remind_days_before` & opsi `include_overdue`).
2. Artisan command baru (mis. `travel:dispatch-rfp-due-date-reminders`) yang terdaftar di `routes/console.php` (`everyMinute()->withoutOverlapping()->runInBackground()`) mengikuti pola `DispatchScheduledVendorOutstandingReportsCommand`.
3. Service penyusun digest & dispatcher (`RfpDueDateReminderService`) yang membaca `travel_rfps` (`status = 'unpaid'`, `due_date IS NOT NULL`), mengelompokkan `Overdue`, `Due Today`, dan `Upcoming (<= remind_days_before)`, serta memanggil `InternalNotificationDispatcher`.
4. Skenario test lengkap menggunakan `Queue::fake()` dan `Http::fake()` / mock Graph agar tidak ada email sungguhan yang terkirim.
