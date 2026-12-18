# PHASE 6.5.3 — CORE IMPLEMENTATION: RFP DUE DATE REMINDER
## Laporan Implementasi & Pengujian — Scheduled Daily Digest

**Tanggal:** 3 Desember 2026  
**Acuan Desain:** `doc/travel-booking/03-12-2026-phase-6-5/PHASE_6.5.2_RFP_DUE_DATE_REMINDER_BUSINESS_TECHNICAL_DESIGN.md`  
**Status:** Implementasi & Pengujian Selesai (`default_active = false`, Tanpa Pengiriman Email Aktual)

---

## 1. File Baru dan Dimodifikasi

### File Baru
1. `app/Services/Notification/RfpDueDateReminderService.php` — Candidate resolver (`Asia/Jakarta`), pembentuk tabel HTML Daily Digest, builder placeholder, serta eksekusi slot terjadwal atomik.
2. `app/Console/Commands/Travel/DispatchScheduledRfpDueDateRemindersCommand.php` — Artisan command `travel:dispatch-rfp-due-date-reminders`.
3. `tests/Feature/Notification/RfpDueDateReminderTest.php` — Suite pengujian khusus Phase 6.5.3 (mencakup seluruh 15 skenario wajib).
4. `doc/travel-booking/03-12-2026-phase-6-5/PHASE_6.5.3_RFP_DUE_DATE_REMINDER_IMPLEMENTATION_REPORT.md` — Laporan ini.

### File Dimodifikasi
1. `app/Services/Notification/NotificationTypeRegistry.php` — Mendaftarkan `finance.rfp_due_date_reminder` (`TYPE_RFP_DUE_DATE_REMINDER`).
2. `config/travel.php` — Menambahkan konfigurasi `rfp_due_date_reminder` (`upcoming_days = 7`, `default_time = '08:00'`, `timezone = 'Asia/Jakarta'`).
3. `routes/console.php` — Mendaftarkan `Schedule::command('travel:dispatch-rfp-due-date-reminders')->dailyAt('08:00')->timezone('Asia/Jakarta')->withoutOverlapping()->runInBackground()`.

---

## 2. Notification Registry (`finance.rfp_due_date_reminder`)

- Terdaftar di `NotificationTypeRegistry::builtInDefinitions()` dengan:
  - `module = 'finance'`, `notification_type = 'rfp_due_date_reminder'`, `channel = 'email'`
  - `auto_sync => true`, `default_active => false`
  - `supports_schedule => true`, `allowed_frequencies => ['daily']`
  - `supports_template => true`, `supports_manual => false`, `supports_event => false`, `supports_threshold => false`
- Notification type lain dan `NotificationSettingService::updateThresholdConfig()` tidak diubah.

---

## 3. Konfigurasi Upcoming (`config/travel.php`)

- `rfp_due_date_reminder.upcoming_days` default **`7`** (H+1 sampai H+7 dari tanggal WIB hari ini), dapat disesuaikan via `TRAVEL_RFP_UPCOMING_REMINDER_DAYS`.

---

## 4. Candidate Resolver (`RfpDueDateReminderService::collectDigestData`)

- Memfilter `TravelRfp` dengan `status = 'unpaid'` dan `due_date IS NOT NULL`.
- Membandingkan `due_date` terhadap tanggal kalender `Asia/Jakarta` (`$todayStr`):
  - **Overdue:** `due_date < $todayStr`
  - **Due Today:** `due_date == $todayStr`
  - **Upcoming:** `$todayStr < due_date <= $todayStr + upcoming_days`
- RFP `paid`, `cancelled`, `due_date = NULL`, serta `due_date > H+7` dikecualikan.
- Rumus `Outstanding` dan `Aging` (`rfp_date`) tetap tidak berubah.

---

## 5. Digest Renderer & Mailbox Isolation

- `buildCoreBodyHtml()` menyusun tabel ringkasan jumlah RFP & total nominal (`SUM(total_expenses)`) per kelompok (**Overdue**, **Due Today**, **Upcoming**) beserta 3 tabel detail (`No. RFP`, `No. Invoice`, `Vendor`, `Tgl RFP`, `Due Date`, `Keterangan` keterlambatan / `H-X`, `Total Tagihan`, `Status`).
- Apabila `total_count === 0` dan `send_when_empty = false`, pengiriman email dilewati (tercatat log `STATUS_SKIPPED` / `skipped_empty_digest`, nol email dikirim).
- Tetap terisolasi pada mailbox internal (`eims-notification@rapidinfrastruktur.com`) via `InternalNotificationDispatcher` tanpa menyentuh mailbox vendor (`mia@rapidinfrastruktur.com`) maupun `MAIL_FROM_ADDRESS`.

---

## 6. Recipient Resolution

- Menggunakan `InternalNotificationDispatcher` -> `NotificationSettingService::resolveCombinedRecipients()` (`TO` Finance, `CC` GA HO opsional dari `NotificationRecipient`), dengan deduplikasi & pencatatan log kegagalan standar engine bila penerima `TO` belum dikonfigurasi atau setting nonaktif.

---

## 7. Scheduler (`routes/console.php`)

- Command `travel:dispatch-rfp-due-date-reminders` terdaftar harian pukul `08:00` WIB (`dailyAt('08:00')->timezone('Asia/Jakarta')->withoutOverlapping()->runInBackground()`).
- Verifikasi `php artisan schedule:list` menampilkan `0 1 * * * php artisan travel:dispatch-rfp-due-date-reminders` (01:00 UTC = 08:00 WIB).

---

## 8. Idempotency

- Menggunakan kunci `sched:finance:rfp_due_date_reminder:email:{utcSlot}Z` dari `NotificationSettingService::buildScheduledDeliveryKey()` serta `lockForUpdate()` pada `NotificationSchedule`.
- Slot jadwal yang sama tidak dapat mengirim digest kedua, dan retry `processDeliveryLog()` pada log berstatus `accepted_by_graph` bersifat idempoten (tidak memanggil Graph API ulang).

---

## 9. Hasil Pengujian PHPUnit

### A. Focused Test (`RfpDueDateReminderTest.php`)
```sh
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Notification/RfpDueDateReminderTest.php
```
Hasil: **`4 tests, 4 passed, 45 assertions, 0 failures, 0 errors`** (`Mail::fake()`, `Queue::fake()`, mock `MicrosoftGraphMailService`).

### B. Regression Suite
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Notification/ tests/Unit/Notification/ tests/Feature/Travel/RfpDueDateManagementTest.php tests/Feature/Travel/RfpManagementTest.php tests/Feature/Travel/FinanceRfpMonitoringTest.php tests/Feature/Travel/VendorOutstandingReportTest.php
```
Hasil: **`160 tests, 160 passed, 1732 assertions, 0 failures, 0 errors`**.

---

## 10. Risiko, Temuan & Langkah Selanjutnya

- **Belum Aktif Secara Default (`default_active = false`):** Sesuai kebijakan keamanan, notifikasi tidak akan mengirim email hingga Administrator mengaktifkan `finance.rfp_due_date_reminder`, mengisi penerima `TO` (`Finance`) & opsional `CC` (`GA HO`), serta mengaktifkan jadwal harian `08:00 WIB` di `/admin/notification-settings`.
- Tidak ada perubahan pada `.env`, `PRD.md`, maupun Production.
