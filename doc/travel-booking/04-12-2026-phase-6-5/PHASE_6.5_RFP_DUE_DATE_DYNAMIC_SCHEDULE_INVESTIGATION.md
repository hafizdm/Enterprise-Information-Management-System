# PHASE 6.5 — INVESTIGATION REPORT: RFP DUE DATE REMINDER DYNAMIC SCHEDULE

**Tanggal:** 4 Desember 2026  
**Scope:** Investigasi & Analisis Teknis (Read-Only — Tanpa Perubahan Kode/Database/Konfigurasi)  
**Target Fitur:** Pengaturan jadwal dinamis (`Daily`, `Weekly`, `Monthly`) untuk `finance.rfp_due_date_reminder.email` melalui `/admin/notification-settings/{id}`

---

## Ringkasan Eksekutif (Jawaban Utama)

**Ya, pilihan frekuensi Daily, Weekly, dan Monthly dapat dibuat dinamis melalui halaman Notification Settings (`/admin/notification-settings/{id}`) tanpa membangun ulang Notification Engine.**

Notification Engine EIMS (`NotificationSchedule`, `NotificationScheduleCalculator`, `NotificationSettingService`, `NotificationSettingController`, dan `admin/notification_settings/show.blade.php`) **secara arsitektural sudah mendukung** frekuensi `daily`, `weekly`, `biweekly`, dan `monthly` (baik `day_of_month` maupun `day_pattern`).

Alasan mengapa RFP Due Date Reminder saat ini masih berjalan harian pukul `08:00 WIB` adalah:
1. `NotificationTypeRegistry` membatasi `'allowed_frequencies'` untuk `finance.rfp_due_date_reminder.email` hanya ke `['daily']`.
2. `routes/console.php` menjadwalkan command `travel:dispatch-rfp-due-date-reminders` dengan `->dailyAt('08:00')->timezone('Asia/Jakarta')`, bukan `->everyMinute()` seperti `travel:dispatch-vendor-outstanding-reports`.
3. `RfpDueDateReminderService::collectDigestData()` dan rendering email masih berorientasi digest harian (`Overdue`, `Due Today`, `Upcoming H+1..H+N`) dan belum menyesuaikan rentang rekap untuk `Weekly` (Senin–Minggu) maupun `Monthly` (tanggal 1–akhir bulan).

---

## 1. Existing Architecture

Komponen yang membentuk alur RFP Due Date Reminder saat ini:

| Layer | File | Peran |
| --- | --- | --- |
| Registry | `app/Services/Notification/NotificationTypeRegistry.php` | Mendaftarkan `finance.rfp_due_date_reminder.email` (`supports_schedule: true`, `allowed_frequencies: ['daily']`, `supports_template: true`, `auto_sync: true`). |
| Model Jadwal | `app/Models/Notification/NotificationSchedule.php` | Menyimpan konfigurasi jadwal pada tabel `notification_schedules` beserta scope `due()` dan konversi timezone `next_run_at`. |
| Calculator | `app/Services/Notification/NotificationScheduleCalculator.php` | Validasi, normalisasi, deskripsi jadwal (`describeSchedule()`), dan kalkulasi `calculateNextRunAt()` untuk `daily`, `weekly`, `biweekly`, dan `monthly`. |
| Service Engine | `app/Services/Notification/NotificationSettingService.php` | `upsertSchedule()`, `toggleScheduleActive()`, `advanceScheduleAfterRun()`, `getDueSchedules()`, `buildScheduledDeliveryKey()`. |
| Admin Controller & UI | `app/Http/Controllers/Admin/NotificationSettingController.php` & `resources/views/admin/notification_settings/show.blade.php` | Menampilkan detail pengaturan, form jadwal dinamis berdasarkan `$definition['allowed_frequencies']`, dan menyimpan via `PUT /admin/notification-settings/{setting}/schedule`. |
| Scheduler | `routes/console.php` | Menjalankan `travel:dispatch-rfp-due-date-reminders` pada `dailyAt('08:00')` timezone `Asia/Jakarta`. |
| Console Command | `app/Console/Commands/Travel/DispatchScheduledRfpDueDateRemindersCommand.php` | Mengambil `getDueSchedules($nowWib, MODULE_FINANCE)` lalu memanggil `RfpDueDateReminderService::dispatchScheduledSlot()`. |
| Domain Service | `app/Services/Notification/RfpDueDateReminderService.php` | Mengambil data `TravelRfp` unpaid, mengelompokkan `Overdue / Due Today / Upcoming`, menangani `send_when_empty`, dan mengirim via `InternalNotificationDispatcher`. |
| Dispatcher & Log | `app/Services/Notification/InternalNotificationDispatcher.php` & `app/Models/Notification/NotificationDeliveryLog.php` | Menegakkan idempotency (`delivery_request_key` unik), mencatat log pengiriman (`queued` / `skipped` / `sent` / `failed`), dan mengirim job email `SendInternalNotificationEmailJob`. |

---

## 2. Existing Execution Flow

1. **Konfigurasi Admin (`/admin/notification-settings/{id}`):**
   - `NotificationSettingController::show()` mengambil `$definition = $registry->forSetting($setting)`, `$schedule = $setting->schedule`, `$nextRunLocal`, dan `$lastRunLocal`.
   - Saat disimpan (`updateSchedule`), controller meneruskan payload ke `NotificationSettingService::upsertSchedule()`.
   - `upsertSchedule()` memvalidasi input melalui `NotificationScheduleCalculator::validateAndNormalize()`, mengecek apakah `frequency_type` ada di `$definition['allowed_frequencies']`, menghitung `next_run_at` jika `is_active = true`, menyimpan ke `notification_schedules`, dan mencatat audit log (`SCHEDULE_CREATED` / `SCHEDULE_UPDATED`).
2. **Evaluasi Scheduler (`routes/console.php`):**
   - Laravel Scheduler mengeksekusi `travel:dispatch-rfp-due-date-reminders` **hanya 1 kali sehari pada pukul 08:00 WIB** (`->dailyAt('08:00')->timezone('Asia/Jakarta')`).
3. **Eksekusi Command (`DispatchScheduledRfpDueDateRemindersCommand::handle`):**
   - Menghitung `$nowWib = Carbon::now('Asia/Jakarta')`.
   - Memanggil `$settingService->getDueSchedules($nowWib, 'finance')` (yang memakai `NotificationSchedule::due()` dengan kondisi `is_active = true`, `next_run_at IS NOT NULL`, `next_run_at <= $now`, dan `setting.is_active = true`).
   - Memfilter hasil untuk `notification_type === 'rfp_due_date_reminder'` dan `channel === 'email'`.
   - Memanggil `$reminderService->dispatchScheduledSlot($candidateSchedule, $nowWib)`.
4. **Eksekusi Service (`RfpDueDateReminderService::dispatchScheduledSlot`):**
   - Membuka transaksi DB dan mengunci baris `NotificationSchedule` dengan `lockForUpdate()`.
   - Melakukan double-check kondisi aktif dan `next_run_at <= $nowAppTz` (mencegah race condition antar worker).
   - Membentuk `$scheduledFor = $lockedSchedule->nextRunAtInScheduleTimezone() ?? $nowWib` dan `$deliveryKey` via `buildScheduledDeliveryKey()`.
   - Memanggil `collectDigestData($nowWib)`.
   - **Opsi `Tetap kirim jika data kosong` (`send_when_empty`):**
     - Jika `total_count === 0 && !$lockedSchedule->send_when_empty`, service **tidak mengirim email**, mengecek duplikasi `delivery_request_key`, mencatat `NotificationDeliveryLog` dengan `status = 'skipped'` dan `graph_status = 'skipped_empty_digest'`, lalu memajukan jadwal dengan `advanceScheduleAfterRun($lockedSchedule, $nowWib)`.
     - Jika `total_count > 0` **atau** `$lockedSchedule->send_when_empty === true`, service memanggil `$this->dispatcher->dispatch(..., dispatchJob: false)`, memperbarui `total_outstanding_amount` dan `unpaid_rfp_count` pada `NotificationDeliveryLog`, memajukan jadwal dengan `advanceScheduleAfterRun()`, lalu mendispatch `SendInternalNotificationEmailJob($dispatchedLogId)` setelah transaksi commit.

---

## 3. Supported Frequency

| Komponen | `daily` | `weekly` | `biweekly` | `monthly` |
| --- | :---: | :---: | :---: | :---: |
| Tabel `notification_schedules` (`frequency_type` varchar(20)) | Sudah | Sudah | Sudah | Sudah |
| `NotificationScheduleCalculator` | Sudah | Sudah | Sudah | Sudah |
| `NotificationSettingService::upsertSchedule()` | Sudah | Sudah | Sudah | Sudah |
| `NotificationSettingController::updateSchedule()` | Sudah | Sudah | Sudah | Sudah |
| UI `admin/notification_settings/show.blade.php` | Sudah | Sudah | Sudah | Sudah |
| `NotificationTypeRegistry` (`finance.rfp_due_date_reminder.email`) | **Ya** | **Belum** (dibatasi `['daily']`) | Tidak diminta | **Belum** (dibatasi `['daily']`) |
| `routes/console.php` | Terkunci `08:00` | Tidak cocok (`dailyAt('08:00')`) | Tidak cocok | Tidak cocok |

**Kesimpulan bagian ini:** Penambahan dukungan `weekly` dan `monthly` **tidak memerlukan perubahan arsitektur Notification Engine** — cukup memperluas `allowed_frequencies` pada registry, mengubah frekuensi polling scheduler di `routes/console.php` menjadi `everyMinute()`, serta menyesuaikan logika pengelompokan periode digest dan guard idempotency di domain service RFP.

---

## 4. Scheduler and Next Run Mechanism

- **Next Run:** Dihitung secara otomatis oleh `NotificationScheduleCalculator::calculateNextRunAt()` saat jadwal dibuat/diperbarui (`upsertSchedule`), diaktifkan kembali (`toggleScheduleActive`), dan setelah setiap eksekusi (`advanceScheduleAfterRun`), lalu disimpan ke `notification_schedules.next_run_at` (dalam timezone aplikasi dan ditampilkan di UI dalam `Asia/Jakarta`).
- **Temuan Kritis Scheduler (`routes/console.php`):**
  - Saat ini baris 24–27 menjalankan `travel:dispatch-rfp-due-date-reminders` dengan `->dailyAt('08:00')->timezone('Asia/Jakarta')`.
  - Akibatnya, jika admin mengatur jadwal Daily/Weekly/Monthly pada pukul `10:00 WIB`, command **tidak akan berjalan pada pukul 10:00 WIB** melainkan baru berjalan keesokan harinya pukul `08:00 WIB` (terlambat 22 jam).
  - Sebaliknya, `travel:dispatch-vendor-outstanding-reports` (baris 18–21) sudah menggunakan `->everyMinute()`, sehingga `getDueSchedules($nowWib)` mengevaluasi `next_run_at <= now` secara tepat waktu setiap menit.

---

## 5. RFP Digest Grouping Logic

Saat ini `RfpDueDateReminderService::collectDigestData()` mengambil `TravelRfp` dengan `status = 'unpaid'` dan `due_date IS NOT NULL`, lalu mengklasifikasikannya dengan percabangan `if / elseif / elseif` berbasis tanggal kalender WIB (`Y-m-d`):

1. **Overdue:** `due_date < $todayStr`
2. **Due Today:** `due_date === $todayStr`
3. **Upcoming:** `due_date <= $todayStr + $upcomingDays` (default 7 hari dari `config('travel.rfp_due_date_reminder.upcoming_days', 7)`)

Karena memakai `if / elseif / elseif`, satu RFP UNPAID dijamin hanya masuk ke **satu kelompok**.

### Evaluasi Penyesuaian untuk Daily, Weekly, dan Monthly

Jika jadwal bersifat dinamis, pengelompokan perlu menyesuaikan frekuensi agar isi email selaras dengan periode pengirimannya dan tetap *mutually exclusive* (`if / elseif / elseif`):

- **Daily:**
  - `Overdue`: `due_date < today`
  - `Due Today`: `due_date == today`
  - `Upcoming`: `today < due_date <= today + upcoming_days`
- **Weekly (periode Senin s/d Minggu pada minggu tanggal eksekusi):**
  - `Overdue`: `due_date < today` (seluruh tagihan yang sudah melewati tanggal hari ini, termasuk hari sebelum hari kirim pada minggu berjalan jika jadwal bukan Senin)
  - `Due This Week`: `today <= due_date <= endOfWeek(Minggu)` (jika dikirim Senin, otomatis mencakup Senin s/d Minggu penuh; jika dikirim hari lain, tidak tumpang tindih dengan Overdue)
  - *(Opsional/tetap atau dihilangkan pada Weekly)*: Jika tidak memakai `Upcoming` terpisah atau `Due This Week` menggantikan `Due Today + Upcoming`, pastikan kondisi tetap `if ($dueStr < $todayStr) ... elseif ($dueStr <= $weekEndStr) ...` sehingga tidak ada RFP ganda.
- **Monthly (periode tanggal 1 s/d akhir bulan pada bulan tanggal eksekusi):**
  - `Overdue`: `due_date < today`
  - `Due This Month`: `today <= due_date <= endOfMonth` (jika dikirim tanggal 1, otomatis mencakup tanggal 1 s/d akhir bulan secara penuh; jika dikirim tanggal lain, tagihan yang sudah lewat tetap masuk `Overdue` dan sisa bulan berjalan masuk `Due This Month`).

Catatan penting:
- Pada kondisi Weekly/Monthly, `template_data` (`due_today_count`, `upcoming_count`, dll. sesuai `allowed_placeholders` di `NotificationTypeRegistry`) dan judul tabel HTML di `buildCoreBodyHtml()` saat ini masih hardcoded menyebut `"Daily Digest"`, `"Due Today"`, dan `"Upcoming (H+1 s/d H+N)"`. Ini perlu disesuaikan secara label/konteks frekuensi tanpa memutus kontrak placeholder yang sudah ada.

---

## 6. Idempotency Mechanism

- **Mekanisme Saat Ini:**
  - `NotificationSettingService::buildScheduledDeliveryKey()` memanggil `NotificationIdempotencyKeyGenerator::forScheduledRun()`, menghasilkan kunci berbasis **slot waktu UTC**:
    `sched:finance:rfp_due_date_reminder:email:{YYYYMMDDHHMMSS}Z`
    yang berasal dari `$lockedSchedule->nextRunAtInScheduleTimezone()`.
  - Kolom `notification_delivery_logs.delivery_request_key` memiliki *unique constraint* (`uk_nlog_delivery_request_key`), dan `InternalNotificationDispatcher::dispatch()` melakukan pengecekan `lockForUpdate()` sebelum membuat log.

- **Potensi Duplikasi Jika Jadwal Diubah Dinamis:**
  - Karena kunci idempotency saat ini terikat pada **jam:menit:detik slot** (`YmdHisZ`), perubahan konfigurasi oleh admin pada periode yang sama akan menghasilkan `next_run_at` baru dengan timestamp berbeda:
    1. Admin menjalankan Daily pukul `08:00 WIB` pada hari Senin (terkirim dengan key `...010000Z`). Pukul `09:00 WIB`, admin mengubah jadwal menjadi Weekly setiap Senin pukul `10:00 WIB`. `upsertSchedule()` menghitung `next_run_at` baru = Senin `10:00 WIB` (`...030000Z`). Saat pukul `10:00 WIB` tiba, email kedua **terkirim lagi di hari yang sama**.
    2. Hal serupa terjadi jika admin mengubah jam pengiriman dari `10:00` ke `10:15` pada hari/minggu/bulan yang sama setelah email periode tersebut sudah terkirim.

- **Rekomendasi:**
  - Untuk `rfp_due_date_reminder` terjadwal, tambahkan **period-based idempotency key** (atau pengecekan log periode aktif sebelum dispatch):
    - **Daily:** `sched:finance:rfp_due_date_reminder:email:daily:{YYYY-MM-DD}` (WIB)
    - **Weekly:** `sched:finance:rfp_due_date_reminder:email:weekly:{YYYY}-W{WW}` (ISO week WIB, Senin–Minggu)
    - **Monthly:** `sched:finance:rfp_due_date_reminder:email:monthly:{YYYY-MM}` (bulan kalender WIB)
  - Dengan pendekatan ini, satu periode hanya menghasilkan maksimal satu email digest terjadwal (status `queued`/`sent`/`skipped`), meskipun admin mengubah jam atau berpindah frekuensi di tengah periode berjalan. *(Catatan: jika admin memang ingin mengirim ulang manual, fitur itu terpisah dari trigger `scheduled`).*

---

## 7. UI and Database Impact

### Dampak Database
- **Tidak ada perubahan schema / tidak perlu migration.**
- Kolom `notification_schedules` sudah lengkap:
  - `frequency_type` (`varchar(20)`)
  - `time_of_day` (`time`)
  - `day_of_week` (`tinyint unsigned`, 1=Senin..7=Minggu)
  - `monthly_type` (`enum('day_of_month', 'day_pattern')`)
  - `day_of_month` (`tinyint unsigned`, 1–31)
  - `monthly_week_ordinal` & `monthly_day_of_week`
  - `timezone`, `is_active`, `send_when_empty`, `last_run_at`, `next_run_at`

### Dampak UI (`resources/views/admin/notification_settings/show.blade.php`)
- UI **sudah memiliki** komponen dinamis lengkap:
  - Dropdown `Frekuensi` membaca `$allowedFrequencies` dari `NotificationTypeRegistry`.
  - Input `Jam Pengiriman (WIB)` (`time_of_day`).
  - Panel `#adminWeeklyFields` (pilihan hari Senin–Minggu) otomatis tampil saat `weekly` dipilih.
  - Panel `#adminMonthlyFields` (pilihan tanggal 1–31 atau pola minggu+hari) otomatis tampil saat `monthly` dipilih.
  - Tampilan `Eksekusi Berikutnya (Next Run)` dan `Eksekusi terakhir` sudah otomatis membaca `$nextRunLocal` dan `$lastRunLocal`.
- Penyesuaian UI yang mungkin diperlukan hanya bersifat opsional/minor (misalnya penyesuaian teks deskripsi `Daily Digest` atau penyederhanaan opsi `day_pattern` jika hanya tanggal 1–31 yang diinginkan).

---

## 8. Identified Risks

1. **Scheduler Mismatch (`dailyAt('08:00')`):** Jika `routes/console.php` tidak diubah ke `->everyMinute()`, seluruh jam selain `08:00` tidak akan pernah tereksekusi tepat waktu.
2. **Duplikasi Lintas Perubahan Jadwal:** Idempotency slot `YmdHisZ` dapat menyebabkan pengiriman ganda di hari/minggu/bulan yang sama jika admin mengubah frekuensi atau jam setelah digest periode berjalan terkirim.
3. **Tanggal 29–31 pada Jadwal Bulanan:** Untuk `day_of_month` 29–31 pada bulan pendek (misalnya Februari), perlu memastikan perilaku `NotificationScheduleCalculator::calculateMonthlyNextRun()` (apakah clamp ke akhir bulan) sudah sesuai ekspektasi Finance.
4. **Ketidaksinkronan Copy Template Default:** `default_template` dan `buildCoreBodyHtml()` saat ini menyebut "Daily Digest" / "Harian" / "Due Today" / "Upcoming H+1..H+7". Jika admin memilih Weekly/Monthly tanpa mengubah template, redaksi email masih bernuansa harian jika tidak dibuat dinamis.
5. **Test Existing:** Perubahan di `NotificationTypeRegistry` atau `RfpDueDateReminderService` harus menjaga agar test existing (`RfpDueDateReminderTest`, `NotificationScheduleCalculatorTest`, `Phase61DynamicNotificationEngineTest`) tetap hijau.

---

## 9. Recommended Technical Design

1. **Aktifkan Frekuensi di Registry (`NotificationTypeRegistry`):**
   - Ubah `allowed_frequencies` untuk `finance.rfp_due_date_reminder.email` menjadi:
     `[FREQ_DAILY, FREQ_WEEKLY, FREQ_MONTHLY]`.
   - Sesuaikan nama/deskripsi agar netral (mis. `RFP Due Date Reminder` tanpa mengikat kata "Daily Digest" jika mendukung multi-frekuensi).
2. **Ubah Interval Scheduler Command (`routes/console.php`):**
   - Ubah `travel:dispatch-rfp-due-date-reminders` dari `->dailyAt('08:00')->timezone('Asia/Jakarta')` menjadi `->everyMinute()->withoutOverlapping()->runInBackground()` (konsisten dengan `travel:dispatch-vendor-outstanding-reports`).
3. **Grouping Period-Aware (`RfpDueDateReminderService`):**
   - Terima parameter `$frequencyType` (dari `$lockedSchedule->frequency_type`, default `'daily'`) pada `collectDigestData()` dan `buildCoreBodyHtml()`:
     - `daily`: `Overdue` (`< today`), `Due Today` (`== today`), `Upcoming` (`today+1 .. today+N`).
     - `weekly`: `Overdue` (`< today`), `Due This Week` (`today .. endOfWeek(Minggu)`).
     - `monthly`: `Overdue` (`< today`), `Due This Month` (`today .. endOfMonth`).
   - Pastikan seluruh kategori menggunakan `if / elseif / elseif` sehingga tidak ada RFP UNPAID ganda.
4. **Idempotency Berbasis Periode (`RfpDueDateReminderService`):**
   - Gunakan kunci idempotency period-scoped khusus untuk `rfp_due_date_reminder` terjadwal (`daily:{Y-m-d}`, `weekly:{o-W}`, `monthly:{Y-m}` dalam zona `Asia/Jakarta`) tanpa mengubah `NotificationIdempotencyKeyGenerator::forScheduledRun()` secara global untuk notifikasi lain.

---

## 10. Exact Files Expected to Change During Implementation

1. `app/Services/Notification/NotificationTypeRegistry.php` — menambah `FREQ_WEEKLY` & `FREQ_MONTHLY` ke `allowed_frequencies` untuk `rfp_due_date_reminder`, serta penyesuaian label/default template agar sesuai multi-frekuensi.
2. `routes/console.php` — mengubah jadwal `travel:dispatch-rfp-due-date-reminders` menjadi `->everyMinute()->withoutOverlapping()->runInBackground()`.
3. `app/Services/Notification/RfpDueDateReminderService.php` — menyesuaikan `collectDigestData()`, `buildCoreBodyHtml()`, `buildTemplateData()`, dan pembentukan period-based `deliveryKey` di `dispatchScheduledSlot()` berdasarkan `$lockedSchedule->frequency_type`.
4. `resources/views/admin/notification_settings/show.blade.php` — *(opsional/minimal)* jika ingin membatasi pilihan bulanan hanya ke tanggal kalender atau menyesuaikan teks bantuan UI.
5. `tests/Feature/Notification/RfpDueDateReminderTest.php` — menambah skenario test untuk jadwal `weekly`, `monthly`, grouping periode, idempotency lintas perubahan jam/frekuensi, dan `everyMinute` due evaluation.

*(Tidak ada perubahan pada controller, model, migration, seeder, Credit Limit Warning Phase 6.6, maupun alur pembayaran RFP.)*

---

## 11. Implementation Scope and Testing Plan

- **Scope Implementasi:** Terbatas pada 3 file aplikasi (`NotificationTypeRegistry.php`, `routes/console.php`, `RfpDueDateReminderService.php`) + file test `RfpDueDateReminderTest.php`.
- **Rencana Pengujian (Tanpa Email Sungguhan):**
  1. Unit/Feature test `NotificationSettingController::updateSchedule()` untuk `rfp_due_date_reminder` dengan frekuensi `daily` (`10:00 WIB`), `weekly` (Senin `10:00 WIB`), dan `monthly` (tanggal 1 `10:00 WIB`), memverifikasi `next_run_at` di DB.
  2. Feature test command `travel:dispatch-rfp-due-date-reminders` dengan `Carbon::setTestNow()` pada slot `10:00 WIB` untuk masing-masing frekuensi, dengan `Http::fake()` / mock Graph Mail.
  3. Test grouping `collectDigestData()` untuk `daily`, `weekly`, dan `monthly` guna memastikan tidak ada RFP UNPAID yang muncul di lebih dari satu kelompok.
  4. Test idempotency ketika jadwal diubah dari `daily` ke `weekly`/`monthly` atau jam diubah pada periode yang sama.
  5. Test `send_when_empty = false` vs `true` pada frekuensi `weekly` dan `monthly`.
  6. Regression suite seluruh `tests/Feature/Notification/` dan `tests/Unit/Notification/`.
