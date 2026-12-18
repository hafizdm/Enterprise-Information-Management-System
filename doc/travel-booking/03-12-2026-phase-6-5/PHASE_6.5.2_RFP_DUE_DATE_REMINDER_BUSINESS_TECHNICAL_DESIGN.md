# PHASE 6.5.2 — RFP DUE DATE REMINDER
## Business & Technical Design — Scheduled Daily Digest

**Tanggal:** 3 Desember 2026  
**Acuan Investigasi:** `doc/travel-booking/03-12-2026-phase-6-5/PHASE_6.5.1_RFP_DUE_DATE_REMINDER_INVESTIGATION.md`  
**Mode:** Design Only (Tanpa Perubahan Source Code, Migration, maupun Database)

---

## 1. Business Requirements

1. Menyediakan pengingat email otomatis harian (**Scheduled Daily Digest**) bagi tim **Finance** (serta tembusan opsional **GA HO**) mengenai dokumen RFP berstatus `unpaid` yang memiliki `due_date`.
2. Mengelompokkan tagihan yang perlu perhatian ke dalam tiga kategori jelas: **Overdue**, **Due Today**, dan **Upcoming Due Date**.
3. Memanfaatkan **Notification Engine Phase 6.1** (`NotificationTypeRegistry`, `NotificationSetting`, `NotificationSchedule`, `InternalNotificationDispatcher`, `SendInternalNotificationEmailJob`, `NotificationDeliveryLog`) tanpa mengubah engine inti maupun mailbox vendor.
4. Menjaga keamanan operasional:
   - `default_active = false` hingga Administrator mengaktifkan dan mengisi penerima.
   - `send_when_empty = false` sehingga tidak mengirim email kosong apabila tidak ada RFP yang masuk kriteria.
   - Tidak mengubah rumus `Outstanding`, `Aging` (`rfp_date`), `Mark as Paid`, maupun workflow RFP.

---

## 2. Business Rules

| Kode | Aturan Bisnis |
| :--- | :--- |
| **BR-01** | Notification Type resmi: module `finance`, `notification_type = 'rfp_due_date_reminder'`, `channel = 'email'`. |
| **BR-02** | Kandidat RFP wajib memenuhi: `status = 'unpaid'` **DAN** `due_date IS NOT NULL`. |
| **BR-03** | RFP berstatus `paid`, `cancelled`, atau `due_date IS NULL` **dilarang** masuk ke dalam digest. |
| **BR-04** | Evaluasi tanggal menggunakan kalender **WIB (`Asia/Jakarta`)**: `$todayWib = Carbon::today('Asia/Jakarta')->toDateString()`. |
| **BR-05** | Kriteria pengelompokan: |
| | - **Overdue:** `due_date < $todayWib` |
| | - **Due Today:** `due_date == $todayWib` |
| | - **Upcoming Due Date:** `$todayWib < due_date <= $todayWib->copy()->addDays($upcomingDays)` dengan rentang default **`7 hari` (`H+1` s.d. `H+7`)**, dapat dikonfigurasi via `config/travel.php` (`rfp_due_date_reminder.upcoming_days`, default `7`). |
| **BR-06** | Jika jumlah total RFP dari ketiga kelompok (`overdue_count + due_today_count + upcoming_count`) bernilai `0` dan `send_when_empty = false`, pengiriman email dilewati (tidak memanggil Graph API). |
| **BR-07** | Overdue dihitung murni dari `due_date` terhadap `$todayWib`, tidak mengubah perhitungan `Aging` (`rfp_date`) maupun `Outstanding`. |

---

## 3. Digest Layout (Struktur Email)

Email dikirim menggunakan wrapper template `InternalNotificationDispatcher` (`greeting_html`, `rendered intro`, `core_body_html`, `rendered outro`):

1. **Ringkasan Eksekutif (Summary Box):**
   - Tanggal Evaluasi (`dd/mm/YYYY` WIB) & Rentang Upcoming (`H+1 s/d H+7`).
   - Jumlah RFP & Total Nominal Tagihan (`SUM(total_expenses)`) per kelompok (**Overdue**, **Due Today**, **Upcoming**) serta **Total Keseluruhan**.
   - *Keputusan Desain:* Total nominal per kelompok **ditampilkan** agar Finance dapat memprioritaskan alokasi kas pembayaran secara langsung.
2. **Bagian 1 — Overdue** (diurutkan paling lama overdue `due_date ASC`, `rfp_date ASC`):
   - Kolom tabel: `No.`, `No. RFP`, `No. Invoice`, `Vendor` (`name` + `code`), `Tgl RFP`, `Due Date`, `Keterlambatan` (`X hari`), `Total Tagihan (Rp)`, `Status` (`UNPAID`).
3. **Bagian 2 — Due Today** (diurutkan `rfp_number ASC`):
   - Kolom tabel sama, dengan keterangan `Jatuh Tempo Hari Ini`.
4. **Bagian 3 — Upcoming Due Date (`H+1` s/d `H+7`)** (diurutkan `due_date ASC`):
   - Kolom tabel sama, dengan keterangan `H-X`.
5. Seluruh nilai bersumber langsung dari `TravelRfp` (`rfp_number`, `invoice_number`, `rfp_date`, `due_date`, `total_expenses`, `status`, relasi `vendor`) dengan HTML escaping `e(...)`.

---

## 4. Recipient Matrix

Mengikuti `NotificationSettingService::resolveCombinedRecipients('finance', 'rfp_due_date_reminder', [], [], 'email')`:

| Tipe Penerima | Sumber | Konfigurasi Default / Rekomendasi |
| :--- | :--- | :--- |
| **TO (Utama)** | `NotificationRecipient` (`recipient_type = 'to'`) | Role `Finance` (atau email grup/user Finance yang diaktifkan Admin). |
| **CC (Opsional)** | `NotificationRecipient` (`recipient_type = 'cc'`) | Role `GA HO` (opsional, dikelola Admin melalui Notification Settings). |

- **Deduplikasi:** `NotificationSettingService::resolveCombinedRecipients()` otomatis melakukan deduplikasi email case-insensitive (dan mencegah email yang sudah berada di `TO` masuk lagi ke `CC`).
- **Jika `TO` belum dikonfigurasi / tidak valid / setting nonaktif:** `InternalNotificationDispatcher` membatalkan pengiriman sebelum menyentuh Graph API dan mencatat `NotificationDeliveryLog` berstatus `failed` (`cancelled_setting_inactive` atau `cancelled_no_active_to_recipients`).

---

## 5. Scheduling Design

- **Mekanisme Existing:** Memanfaatkan `NotificationSchedule` (`frequency_type = 'daily'`, `timezone = 'Asia/Jakarta'`, `send_when_empty = false`) dan `NotificationSettingService::getDueSchedules()`.
- **Jam Pengiriman Rekomendasi:** **`08:00 WIB`** (`time_of_day = '08:00:00'`), sebelum jam operasional transaksi Finance dimulai.
- **Command Scheduler:** Artisan command baru `travel:dispatch-rfp-due-date-reminders` didaftarkan pada `routes/console.php`:
  ```php
  Schedule::command('travel:dispatch-rfp-due-date-reminders')
      ->everyMinute()
      ->withoutOverlapping()
      ->runInBackground();
  ```
- **Jika Scheduler Terlambat:** `getDueSchedules()` mengambil jadwal dengan `next_run_at <= now()`, mengeksekusi slot `scheduledFor = $lockedSchedule->nextRunAtInScheduleTimezone()` sekali, lalu memajukan `next_run_at` ke hari berikutnya via `advanceScheduleAfterRun()` (tidak menumpuk pengiriman ganda untuk hari yang terlewat).
- **Jika Digest Kosong:** Ketika total kandidat = `0` dan `send_when_empty = false`, tidak ada job email yang dikirim; jadwal tetap dimajukan ke hari berikutnya.

---

## 6. Idempotency Design

- **Kunci Idempotency (`delivery_request_key`):**
  Menggunakan `NotificationSettingService::buildScheduledDeliveryKey('finance', 'rfp_due_date_reminder', $scheduledFor, 'email')` yang menghasilkan:
  `sched:finance:rfp_due_date_reminder:email:{utcSlot_YmdHis}Z`
  (dengan constraint `UNIQUE` pada `notification_delivery_logs.delivery_request_key` + `lockForUpdate()` di `InternalNotificationDispatcher`).
- **Analisis Skenario:**
  - **Retry Queue (`SendInternalNotificationEmailJob`):** `tries = 3`, `backoff = [15, 60, 180]`, `ShouldBeUnique`. Jika job mengalami retry karena error jaringan sementara, `processDeliveryLog()` mengunci row log yang sama (`STATUS_ACCEPTED_BY_GRAPH` / `graph_message_id` check) sehingga tidak pernah membuat log baru maupun mengirim email ganda.
  - **Pengiriman Ulang Setelah Gagal Permanen (`STATUS_FAILED`):** Karena `delivery_request_key` unik per slot jadwal, admin/operator tidak mengalami tabrakan otomatis oleh scheduler di menit berikutnya; bila diperlukan replay manual untuk tanggal yang sama pada fase lanjut, replay harus memakai key unik terpisah atau `dispatch` tidak mengulang slot yang sudah tercatat.
  - **Perubahan Data RFP Setelah Digest Terkirim:** Tidak memicu pengiriman ulang pada hari yang sama (digest bersifat snapshot harian jam jadwal; perubahan baru tercermin pada digest hari berikutnya).
  - **Perubahan Penerima Setelah Digest Terkirim:** Snapshot penerima (`recipients_to_snapshot`, `recipients_cc_snapshot`) sudah terkunci pada `NotificationDeliveryLog` saat dispatch sehingga eksekusi hari berjalan konsisten.

---

## 7. Notification Settings Design

Didaftarkan di `NotificationTypeRegistry::builtInDefinitions()`:

- `module`: `NotificationSettingService::MODULE_FINANCE` (`'finance'`)
- `notification_type`: `'rfp_due_date_reminder'`
- `channel`: `'email'`
- `auto_sync`: `true`
- `default_active`: `false`
- `supports_manual`: `false`
- `supports_schedule`: `true`
- `supports_event`: `false`
- `supports_threshold`: `false` (menghindari perubahan `NotificationSettingService::updateThresholdConfig()` yang saat ini khusus untuk `credit_limit_warning`; rentang Upcoming `7` hari dikelola via `config/travel.php`)
- `supports_template`: `true`
- `allowed_frequencies`: `[NotificationScheduleCalculator::FREQ_DAILY]`
- `default_template`:
  - `subject`: `'[EIMS] Daily Digest Jatuh Tempo RFP — {{report_date}} ({{total_rfp_count}} Tagihan)'`
  - `intro`: `'Berikut ringkasan harian tagihan RFP berstatus UNPAID yang telah melewati atau mendekati tanggal jatuh tempo (per {{report_date}} WIB, rentang Upcoming {{upcoming_days}} hari ke depan).'`
  - `outro`: `'Mohon tim Finance meninjau dan memproses pembayaran sesuai prioritas jatuh tempo melalui menu Finance Monitoring RFP.'`
- `allowed_placeholders` (strict whitelist):
  - `report_date`, `upcoming_days`, `total_rfp_count`, `total_amount_display`, `overdue_count`, `overdue_amount_display`, `due_today_count`, `due_today_amount_display`, `upcoming_count`, `upcoming_amount_display`.

---

## 8. Technical Architecture

1. **`NotificationTypeRegistry`:** Menambahkan konstanta `TYPE_RFP_DUE_DATE_REMINDER = 'rfp_due_date_reminder'` dan definisinya di `builtInDefinitions()`.
2. **`config/travel.php`:** Menambahkan `'rfp_due_date_reminder' => ['upcoming_days' => (int) env('TRAVEL_RFP_UPCOMING_REMINDER_DAYS', 7)]`.
3. **`App\Services\Notification\RfpDueDateReminderService` (Baru):**
   - `collectDigestData(CarbonInterface $referenceWib, int $upcomingDays): array` — Query `TravelRfp::with('vendor')->where('status', 'unpaid')->whereNotNull('due_date')`, mengelompokkan `overdue`, `due_today`, `upcoming`, menghitung jumlah & total nominal per kelompok.
   - `buildCoreBodyHtml(array $digest): string` — Menyusun HTML tabel ringkasan + 3 bagian tabel bersih (tanpa menyertakan data non-existing).
   - `dispatchScheduledSlot(NotificationSchedule $schedule, CarbonInterface $nowWib): array` — Mengunci `NotificationSchedule` (`lockForUpdate()`), membangun key `forScheduledRun`, jika kosong & `!$send_when_empty` tidak mengirim email, selain itu memanggil `InternalNotificationDispatcher::dispatch([...])`, lalu `advanceScheduleAfterRun()`.
4. **`App\Console\Commands\Travel\DispatchScheduledRfpDueDateRemindersCommand` (Baru):**
   - Signature: `travel:dispatch-rfp-due-date-reminders`.
   - Mengambil `getDueSchedules($nowWib, MODULE_FINANCE)` untuk `rfp_due_date_reminder` dan mendelegasikan ke `RfpDueDateReminderService::dispatchScheduledSlot()`.
5. **`routes/console.php`:** Mendaftarkan command dengan `everyMinute()->withoutOverlapping()->runInBackground()`.

---

## 9. Test Scenarios (Untuk Phase 6.5.3)

Menggunakan `Queue::fake()`, `Mail::fake()`, `Carbon::setTestNow()`, dan mock/fake `MicrosoftGraphMailService` (nol email sungguhan):

1. RFP `unpaid` dengan `due_date` dalam `H+1..H+7` masuk kelompok **Upcoming**; `H+8` tidak masuk.
2. RFP `unpaid` dengan `due_date == todayWib` masuk kelompok **Due Today**.
3. RFP `unpaid` dengan `due_date < todayWib` masuk kelompok **Overdue**.
4. RFP berstatus `paid` tidak masuk digest meskipun `due_date <= todayWib`.
5. RFP berstatus `cancelled` tidak masuk digest.
6. RFP dengan `due_date IS NULL` tidak masuk digest.
7. Digest kosong (`0` kandidat) dengan `send_when_empty = false` tidak mengirim email / tidak mendispatch `SendInternalNotificationEmailJob`.
8. Penerima `TO` (Finance) dan `CC` (GA HO) ter-resolve dan terdeduplikasi sesuai konfigurasi `NotificationSetting`.
9. Menjalankan command dua kali pada slot jadwal yang sama tidak menghasilkan pengiriman duplikat (dicegah idempotency key + `advanceScheduleAfterRun`).
10. Retry job `SendInternalNotificationEmailJob` pada log yang sudah `accepted_by_graph` tidak mengirim email ganda.
11. Perbedaan jam antara `UTC` dan `Asia/Jakarta` (mis. `23:30 UTC` = `06:30 WIB` hari berikutnya) tetap menghitung `today` berdasarkan `Asia/Jakarta`.
12. `TravelFinanceDashboardService` KPI & `VendorOutstandingReportService` bucket aging (`rfp_date`) tetap identik dan tidak berubah.

---

## 10. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Perbedaan tanggal UTC vs WIB pada malam hari | RFP salah masuk `Due Today` / `Overdue` | Selalu gunakan `Carbon::today('Asia/Jakarta')` di `RfpDueDateReminderService` |
| Reminder terkirim sebelum Admin isi penerima | Log `failed` muncul di log engine | Set `default_active => false` di `NotificationTypeRegistry` |
| Email kosong dikirim setiap hari | Gangguan ke tim Finance | Paksa `send_when_empty = false` pada evaluasi digest |
| Bentrok dengan `VendorOutstandingReport` | Mengubah logic laporan existing | Pisahkan total di service & command baru khusus `finance.rfp_due_date_reminder` |

---

## 11. Implementation Plan Phase 6.5.3

1. Daftarkan `TYPE_RFP_DUE_DATE_REMINDER` pada `NotificationTypeRegistry` + konfigurasi `upcoming_days` pada `config/travel.php`.
2. Buat `RfpDueDateReminderService` untuk pengumpulan digest, rendering tabel HTML, dan dispatch terjadwal via `InternalNotificationDispatcher`.
3. Buat `DispatchScheduledRfpDueDateRemindersCommand` dan daftarkan di `routes/console.php`.
4. Buat `tests/Feature/Notification/RfpDueDateReminderTest.php` mencakup seluruh 12 skenario di atas.
5. Jalankan focused test & regression test Notification + Finance tanpa mengirim email sungguhan.
