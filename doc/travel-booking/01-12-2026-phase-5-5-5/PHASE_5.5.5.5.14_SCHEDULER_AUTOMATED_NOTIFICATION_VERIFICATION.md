# LAPORAN VERIFIKASI SCHEDULER & AUTOMATED NOTIFICATION — PHASE 5.5.5.5.14
## Scheduler & Automated Notification Verification (EIMS)

**Proyek:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Fase:** Phase 5.5.5.5.14 – Scheduler & Automated Notification Verification  
**Branch Aktif:** `main` (Commit HEAD: `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`)  
**Lingkungan:** Local Development (Windows, PHP `8.5.10`, Laravel `13.33.0`, PHPUnit `12.5.35`, SQLite `:memory:`)  
**Tanggal:** 1 Desember 2026  
**Final Status:** **PASS**

---

## 1. Executive Summary

Phase 5.5.5.5.14 telah diselesaikan untuk melengkapi mekanisme **Scheduled Vendor Outstanding Report** pada lingkungan Local Development.

Hasil investigasi mengonfirmasi bahwa model `NotificationSchedule`, kalkulator jadwal `NotificationScheduleCalculator`, generator kunci idempotensi `NotificationIdempotencyKeyGenerator`, service `NotificationSettingService`, serta `VendorOutstandingReportDeliveryService` dan `SendVendorOutstandingReportEmailJob` sudah tersedia, namun **Artisan Command** dan **registrasi Laravel Scheduler** belum dibuat.

Implementasi minimal telah ditambahkan melalui:
1. `app/Console/Commands/Travel/DispatchScheduledVendorOutstandingReportsCommand.php` (`travel:dispatch-vendor-outstanding-reports`)
2. Registrasi scheduler pada `routes/console.php` (`everyMinute()`, `withoutOverlapping()`, `runInBackground()`)
3. Suite pengujian `tests/Feature/Notification/VendorOutstandingReportSchedulerTest.php` (`13 tests, 74 assertions`)

Seluruh pengujian pasca-implementasi lulus **100%** (**84 tests, 84 passed, 715 assertions, 0 failures**), tanpa mengubah `.env`, konfigurasi mailbox, fitur manual send, Leave/SPD/Vendor Communication, atau environment production.

---

## 2. Existing Architecture

Komponen yang telah tersedia sebelum Phase 5.5.5.5.14:
- **`NotificationSchedule`** (`app/Models/Notification/NotificationSchedule.php`): menyimpan konfigurasi jadwal (`weekly`, `biweekly`, `monthly`), `timezone` (default `Asia/Jakarta`), `anchor_date`, `monthly_type` (`day_of_month` / `day_pattern`), `send_when_empty`, `is_active`, `last_run_at`, `next_run_at`, serta `scopeDue()`.
- **`NotificationScheduleCalculator`** (`app/Services/Notification/NotificationScheduleCalculator.php`): menghitung `next_run_at` secara ketat (`> $after`) untuk `weekly`, `biweekly` (interval 14 hari dari `anchor_date`), dan `monthly` (tanggal kalender atau pola ordinal `first`..`last`).
- **`NotificationSettingService`** (`app/Services/Notification/NotificationSettingService.php`): menyediakan `getDueSchedules()`, `advanceScheduleAfterRun()`, dan `buildScheduledDeliveryKey()`.
- **`NotificationIdempotencyKeyGenerator`** (`app/Services/Notification/NotificationIdempotencyKeyGenerator.php`): menghasilkan kunci deterministik berbasis slot UTC (`sched:travel:outstanding_report:email:{YmdHis}Z`).
- **`VendorOutstandingReportDeliveryService`** & **`SendVendorOutstandingReportEmailJob`**: membuat `NotificationDeliveryLog` dengan snapshot penerima immutable dan mengeksekusi pengiriman PDF via Microsoft Graph pada mailbox `eims-notification@rapidinfrastruktur.com`.

---

## 3. Implementasi yang Dilakukan

1. **Membuat Artisan Command:**
   - File baru: `app/Console/Commands/Travel/DispatchScheduledVendorOutstandingReportsCommand.php`
   - Signature: `travel:dispatch-vendor-outstanding-reports`
2. **Mendaftarkan Command ke Laravel Scheduler:**
   - File diubah: `routes/console.php`
   - Menambahkan `Schedule::command('travel:dispatch-vendor-outstanding-reports')->everyMinute()->withoutOverlapping()->runInBackground();`
3. **Menambahkan Feature Test Suite Scheduler:**
   - File baru: `tests/Feature/Notification/VendorOutstandingReportSchedulerTest.php` (13 test cases, 74 assertions).

Tidak ada perubahan pada `VendorOutstandingReportDeliveryService`, `NotificationScheduleCalculator`, `NotificationSettingService`, `.env`, konfigurasi mailbox, maupun modul Leave/SPD/Vendor Communication.

---

## 4. Artisan Command & Scheduler Registration

- **Command:** `php artisan travel:dispatch-vendor-outstanding-reports`
- **Alur Kerja Command:**
  1. Mengambil jadwal due untuk modul `travel` melalui `NotificationSettingService::getDueSchedules($nowWib, 'travel')`, lalu memfilter `notification_type = 'outstanding_report'` dan `channel = 'email'`.
  2. Memproses tiap jadwal dalam blok `try/catch` terisolasi agar kegagalan satu jadwal tidak menghentikan jadwal lainnya.
  3. Di dalam `DB::transaction()`, mengunci baris `NotificationSchedule` (`lockForUpdate()`) dan memvalidasi ulang `is_active`, `setting.is_active`, serta `next_run_at <= now`.
  4. Membangun kunci idempotensi slot melalui `buildScheduledDeliveryKey()` dan memanggil `VendorOutstandingReportDeliveryService::createDeliveryRequest(..., dispatchJob: false)`.
  5. Jika `status === 'queued'`, `unpaid_rfp_count === 0`, dan `!send_when_empty`, menandai log sebagai `NotificationDeliveryLog::STATUS_SKIPPED` (`skipped_no_unpaid_rfp`) tanpa mendispatch job.
  6. Memajukan `next_run_at` & `last_run_at` via `advanceScheduleAfterRun()` di dalam transaksi yang sama setelah delivery request berhasil tercatat.
  7. Mendispatch `SendVendorOutstandingReportEmailJob($dispatchedLogId)` setelah transaksi commit.
- **Verifikasi `php artisan schedule:list`:**
  ```text
   */5 * * * * php artisan travel:poll-inbound .. Next Due: 4 minutes from now
   * * * * *   php artisan travel:dispatch-vendor-outstanding-reports .. Next Due: 16 seconds from now
  ```

---

## 5. Schedule Calculation Results

Terverifikasi melalui `NotificationScheduleCalculatorTest` dan `VendorOutstandingReportSchedulerTest`:
- **Weekly:** Menjalankan tepat pada hari (`1..7`) dan jam konfigurasi WIB; setelah dieksekusi pada `2026-11-30 08:00:00 WIB`, `next_run_at` maju ke `2026-12-07 08:00:00 WIB`. Jadwal 1 detik sebelum due (`07:59:59 WIB`) tidak diproses.
- **Biweekly:** Mengikuti anchor 14 hari (`anchor_date = 2026-11-02`); Senin off-week (`2026-11-23`) tidak diproses, Senin sesuai siklus (`2026-11-30 08:30:00 WIB`) diproses dan `next_run_at` maju +14 hari ke `2026-12-14 08:30:00 WIB`.
- **Monthly (Tanggal / `day_of_month`):** Tanggal 25 pukul `09:00 WIB` (`2026-11-25`) diproses dan maju ke `2026-12-25 09:00:00 WIB`.
- **Monthly (Ordinal / `day_pattern`):** Pola `last` Monday pukul `10:00 WIB` (`2026-11-30`) diproses dan maju ke Senin terakhir bulan berikutnya (`2026-12-28 10:00:00 WIB`).
- **Timezone:** Seluruh evaluasi due dan perhitungan slot menggunakan `Asia/Jakarta` (`WIB`), dengan konversi penyimpanan DB sesuai `app.timezone`.

---

## 6. Idempotency & Concurrency Verification

- **Eksekusi Berulang:** Menjalankan `travel:dispatch-vendor-outstanding-reports` 3 kali berturut-turut pada slot yang sama hanya menghasilkan **1** `NotificationDeliveryLog` (`sched:travel:outstanding_report:email:20261130010000Z`) dan **1** `SendVendorOutstandingReportEmailJob`.
- **Concurrency & Locking:** `lockForUpdate()` pada `notification_schedules` ditambah re-validasi `next_run_at <= now` mencegah eksekusi ganda secara bersamaan; jika log untuk slot tersebut sudah terbentuk, `DuplicateDeliveryRequestException` ditangkap dengan aman tanpa membuat log duplikat atau job duplikat, lalu `next_run_at` disinkronkan maju.
- **Rollback Safety & Failure Isolation:** Kegagalan pada satu pemrosesan jadwal menggagalkan transaksinya (sehingga `next_run_at` tetap pada slot semula dan tidak maju prematur) sambil tetap melanjutkan pemrosesan jadwal berikutnya.

---

## 7. Skip Conditions

Sesuai definisi bisnis existing `VendorOutstandingReportService::buildBaseQuery()` (`TravelRfp::where('status', 'unpaid')`):
- **Tidak ada unpaid RFP (`paid` only):** Ketika `send_when_empty = false`, command mencatat `NotificationDeliveryLog` dengan `status = 'skipped'`, `graph_status = 'skipped_no_unpaid_rfp'`, `unpaid_rfp_count = 0`, tidak mendispatch `SendVendorOutstandingReportEmailJob`, dan memajukan `next_run_at`.
- **Travel Order tanpa unpaid RFP aktif (RFP `cancelled`):** `VendorOutstandingReportService` mengembalikan `total_unpaid_rfp = 0`; command melewati pengiriman dengan `status = 'skipped'` (`skipped_no_unpaid_rfp`) dan tidak mendispatch job.

---

## 8. Queue & Delivery Log Verification

- Dengan `Queue::fake()`, jadwal due dengan unpaid RFP mencatat `NotificationDeliveryLog` berstatus `queued` (`trigger_type = 'scheduled'`) dan mendispatch tepat 1 `SendVendorOutstandingReportEmailJob` dengan `deliveryLogId` yang sesuai.
- Pengujian end-to-end dengan `Http::fake()` (sync queue) memverifikasi job menghasilkan PDF, memanggil endpoint Graph mailbox `eims-notification@rapidinfrastruktur.com`, dan memperbarui Delivery Log menjadi `status = 'accepted_by_graph'`, `graph_status = 'accepted_by_graph_202'`, `graph_message_id = 'draft-sched-001'`, serta `sent_at` terisi.

---

## 9. Test Results

Seluruh suite dijalankan setelah edit terakhir menggunakan database `:memory:` SQLite dengan `Http::preventStrayRequests()` dan `Mail::fake()` (nol email riil terkirim):

1. **Suite Notifikasi, Kalkulator, Idempotency, Mailbox, Manual Send & Scheduler (8 File):**
   - `NotificationScheduleCalculatorTest.php`
   - `NotificationIdempotencyKeyGeneratorTest.php`
   - `MailboxSeparationConfigurationTest.php`
   - `NotificationSettingServiceTest.php`
   - `VendorOutstandingReportDeliveryEngineTest.php`
   - `VendorOutstandingManualSendAndLogUiTest.php`
   - `InternalNotificationMailboxMigrationTest.php`
   - `VendorOutstandingReportSchedulerTest.php` *(13 tests baru)*
   - **Hasil:** **68 tests, 68 passed, 534 assertions, 0 failures**.

2. **Suite Vendor Outstanding Report (`VendorOutstandingReportTest.php`):**
   - **Hasil:** **16 tests, 16 passed, 181 assertions, 0 failures**.

**Total Gabungan Pasca-Edit Terakhir:** **84 tests, 84 passed, 715 assertions, 0 failures**.

---

## 10. Modified Files

**File Baru pada Phase 5.5.5.5.14:**
- `app/Console/Commands/Travel/DispatchScheduledVendorOutstandingReportsCommand.php`
- `tests/Feature/Notification/VendorOutstandingReportSchedulerTest.php`
- `PHASE_5.5.5.5.14_SCHEDULER_AUTOMATED_NOTIFICATION_VERIFICATION.md`

**File Dimodifikasi pada Phase 5.5.5.5.14:**
- `routes/console.php` (menambahkan registrasi `Schedule::command('travel:dispatch-vendor-outstanding-reports')->everyMinute()->withoutOverlapping()->runInBackground()`)

Seluruh perubahan lokal sebelumnya (62 modified files dan 133 untracked files sebelum Phase 5.5.5.5.14) tetap dipertahankan utuh tanpa reset/stash/checkout.

---

## 11. Known Limitations

1. **Eksekusi Worker/Cron Nyata:** Pengujian dilakukan pada lingkungan Local Development menggunakan `Carbon::setTestNow()`, `Queue::fake()`, `Mail::fake()`, dan `Http::fake()`. Eksekusi cron daemon `php artisan schedule:run` dan worker `php artisan queue:work` pada server Hostinger serta pengiriman riil ke Microsoft 365 tidak dijalankan pada fase ini.
2. **Simulasi Concurrency SQLite:** Locking `lockForUpdate()` dan pencegahan duplikat diverifikasi pada level transaksi dan simulasi worker bersamaan dengan `:memory:` SQLite (di mana row-level lock bersifat table/database-level pada SQLite).

---

## 12. Final Status

### **PASS**
