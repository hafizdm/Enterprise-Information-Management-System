# LAPORAN PRODUCTION READINESS ASSESSMENT — PHASE 5.5.5.5.12.2

**Proyek:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Modul:** Travel Management / Business Travel Booking System  
**Fase:** Phase 5.5.5.5.12.2 – Production Readiness Assessment (Assessment & Planning Only)  
**Dasar Audit:** `LAPORAN_READ_ONLY_PRODUCTION_ENVIRONMENT_AUDIT_PHASE_5.5.5.5.12.1.md` (`INSUFFICIENT EVIDENCE`)  
**Tanggal:** 1 Desember 2026  
**Status Pekerjaan:** **100% READ-ONLY & PLANNING** (Tidak ada perubahan kode, konfigurasi, `.env`, database, queue worker, cron job, commit, push, maupun deployment)

---

## 1. Executive Summary

Assessment kesiapan production ini menyusun pemetaan gap, analisis risiko, strategi deployment, dan strategi rollback berdasarkan kondisi kode sumber aktual pada workspace lokal serta hasil audit environment production Phase 5.5.5.5.12.1.

**Ringkasan Penilaian Utama:**
1. **Status Kesiapan Production:** **`INSUFFICIENT EVIDENCE`** — **Rekomendasi: `NO-GO` untuk *controlled email delivery test* maupun deployment langsung saat ini** hingga akses verifikasi read-only server Hostinger terpenuhi dan prasyarat deployment diputuskan.
2. **Working Tree Lokal Belum Ter-Commit (`RISK IDENTIFIED`):** Seluruh pekerjaan sejak commit `247cd03` (11 November 2026) — mencakup **62 file *modified*** dan **131 entri *untracked*** (modul Travel Management lanjutan, Finance RFP/Reports, Business Card, hingga Dynamic Notification & Mailbox Separation) — masih berada di working tree lokal. Melakukan `git add . && git commit` secara sekaligus berisiko tinggi karena mencampur seluruh fitur multi-fase dalam satu commit raksasa tanpa pemisahan rilis.
3. **Kesiapan Kode Aplikasi Internal Mailbox (`VERIFIED FROM SOURCE CODE`):** Pemisahan mailbox (`eims-notification@rapidinfrastruktur.com` untuk 7 caller internal dan `mia@rapidinfrastruktur.com` untuk seluruh komunikasi vendor termasuk `sendInboundThreadNotification()`) sudah matang dan lulus 234 tests / 1.870 assertions secara lokal (dengan mock/fake).
4. **Celah Kritis Non-Code & Runtime (`RISK IDENTIFIED` / `NOT VERIFIED`):**
   - Kondisi server Hostinger (`git commit` aktif, `.env`, worker, cron, DB `notification_*`, izin cloud M365 `eims-notification@...`) berstatus `NOT VERIFIED`.
   - `DB_QUEUE_RETRY_AFTER` default (`90` detik) lebih kecil dari `$timeout` `SendVendorOutstandingReportEmailJob` (`120` detik).
   - Scheduler pengiriman otomatis *Vendor Outstanding Report* belum terdaftar di `routes/console.php` (memerlukan fase implementasi terpisah bila akan diaktifkan).

---

## 2. Previous Audit Findings (`Phase 5.5.5.5.12.1` & `5.5.5.5.11`)

Merujuk pada [LAPORAN_READ_ONLY_PRODUCTION_ENVIRONMENT_AUDIT_PHASE_5.5.5.5.12.1.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-5-5-5/LAPORAN_READ_ONLY_PRODUCTION_ENVIRONMENT_AUDIT_PHASE_5.5.5.5.12.1.md):
- `VERIFIED IN PRODUCTION`: Endpoint web publik `https://eims.rapidinfrastruktur.com` (`302` ke `/login`) dan `/up` (`200 OK`) aktif di Hostinger (`platform: hostinger`, `panel: hpanel`, `X-Powered-By: PHP/8.5.13`).
- `NOT VERIFIED`: Lokasi folder deployment, versi kode di Hostinger, `.env` production, status queue worker, cron job Hostinger, ekstensi PHP/DomPDF di server, tabel database production (`jobs`, `failed_jobs`, `notification_*`), serta izin Microsoft 365 Exchange Online untuk `eims-notification@rapidinfrastruktur.com`.
- `VERIFIED FROM SOURCE CODE`: Seluruh 7 caller internal pada Phase 5.5.5.5.10 telah dimigrasikan ke `eims-notification@rapidinfrastruktur.com`, sementara komunikasi vendor tetap terkunci pada `mia@rapidinfrastruktur.com`. Dokumen `point.md` tidak ditemukan di repository lokal (`Test-Path point.md` = `False`).

---

## 3. Git Working Tree Assessment

- **Status Verifikasi:** `VERIFIED FROM SOURCE CODE`
- **Branch Aktif:** `main`
- **Commit HEAD:** `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4` (`247cd03 checkpoint: Card Business Barcode`)
- **Remote:** `origin https://github.com/hafizdm/Enterprise-Information-Management-System.git`
- **Total Perubahan Lokal:** **62 file *modified*** dan **131 entri *untracked*** (file & direktori).

### 3.1. Pengelompokan File Lokal Berdasarkan Fase & Ruang Lingkup

#### A. Phase 5.5.5.5.9 – Mailbox Configuration & Separation
- **Modified:**
  - `config/services.php` — Menambahkan blok `travel.vendor_mailbox` (`MAIL_VENDOR_ADDRESS`, default `mia@...`) dan `notification.mailbox` (`MAIL_NOTIFICATION_ADDRESS`, default `eims-notification@...`).
- **Untracked:**
  - `app/Services/Travel/MicrosoftGraphMailService.php` — Memuat resolver `getNotificationMailbox()`, `getNotificationSenderName()`, `getVendorMailbox()`, `getHoMailbox()`, serta dukungan override sender di `sendNotificationEmailWithAttachment()`. *(Catatan: file ini juga memuat seluruh implementasi Graph Travel dari fase sebelumnya).*
  - `tests/Unit/Notification/MailboxSeparationConfigurationTest.php` (di bawah `tests/Unit/Notification/`).
- **Modified terkait Test Alignment (`5.5.5.5.9.1`):**
  - `tests/Feature/Travel/VendorInquiryTest.php` — Penambahan test P3–P5 Travel Inquiry & penyelarasan assertion pre-ticketing cancellation baris 822–830.

#### B. Phase 5.5.5.5.10 – Internal Notification Mailbox Migration
- **Modified (6 Laravel Notification HR):**
  - `app/Notifications/LeaveSubmittedNotification.php`
  - `app/Notifications/LeaveApprovedEmployeeNotification.php`
  - `app/Notifications/LeaveApprovedHrNotification.php`
  - `app/Notifications/LeaveRejectedEmployeeNotification.php`
  - `app/Notifications/SpdApprovalResultNotification.php`
  - `app/Notifications/SpdReportNotification.php`
- **Untracked:**
  - `app/Services/Notification/VendorOutstandingReportDeliveryService.php` (di dalam `app/Services/Notification/`) — Snapshot `sender_email`/`sender_name` di `attachment_meta` + fallback legacy draft Mia.
  - `tests/Feature/Notification/InternalNotificationMailboxMigrationTest.php` & `VendorOutstandingReportDeliveryEngineTest.php` (di dalam `tests/Feature/Notification/`).

#### C. Pekerjaan Phase 5.5.5 Lainnya (Dynamic Notification Setting, Manual Send UI, Delivery Log, & Outstanding Report)
- **Modified:**
  - `database/seeders/RolePermissionSeeder.php` — Permission `notification-setting.view`, `notification-setting.manage`, dan permission Travel/Finance terkait.
  - `resources/views/layouts/app.blade.php` — Menu sidebar Notification Setting & Travel Management.
  - `routes/web.php` — Route `notification-settings.travel.*` & `travel.finance.outstanding-report.*`.
- **Untracked:**
  - `database/migrations/2026_11_26_000026_create_notification_settings_tables.php`
  - `app/Models/Notification/` (`NotificationSetting`, `NotificationRecipient`, `NotificationSchedule`, `NotificationDeliveryLog`)
  - `app/Services/Notification/` (`NotificationSettingService`, `NotificationScheduleCalculator`, `NotificationIdempotencyKeyGenerator`, Exceptions)
  - `app/Http/Controllers/Notification/` (`TravelNotificationSettingController`, `TravelNotificationDeliveryLogController`)
  - `app/Http/Controllers/Travel/VendorOutstandingReportController.php`
  - `app/Services/Travel/VendorOutstandingReportService.php`
  - `app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php`
  - `resources/views/notification_settings/` & `resources/views/travel/finance/reports/vendor_outstandings*.blade.php`
  - `tests/Feature/Notification/` & `tests/Feature/Travel/VendorOutstandingReportTest.php`

#### D. Perubahan Modul Lain yang Tidak Terkait Langsung dengan Mailbox Separation (Travel Phase 5.x, Finance RFP, HR, Business Card)
- **Modified:**
  - Controllers: `HR/EmployeeController.php`, `HR/SpdController.php`, `Travel/MasterVendorController.php`, `Travel/TravelBookingController.php`, `Travel/TravelInquiryController.php`, `Travel/TravelRequestController.php`, `Travel/VendorQuotationController.php`
  - Models: `Spd.php`, `User.php`, `employee.php`, `Travel/*` (9 model)
  - Policies: 6 policy di `app/Policies/Travel/`
  - Providers & Bootstrap: `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `routes/console.php`
  - Services: `app/Services/Travel/TravelRequestService.php`
  - Views: `dashboard.blade.php`, `hr/employees/*`, `hr/spds/*`, `travel/bookings/*`, `travel/inquiries/*`, `travel/quotations/*`, `travel/requests/*`, `travel/vendors/*`
  - Tests: `EmployeeBusinessCardTest.php`, `BookingAndTicketTest.php`, `MasterVendorTest.php`, `TravelRequestTest.php`
- **Untracked:**
  - `app/Console/Commands/Travel/PollTravelInboundEmailsCommand.php`, `app/Http/Controllers/DashboardController.php`, `TravelFinanceRfpController.php`, `TravelOrderController.php`, `TravelRfpController.php`, `VendorCreditLimitController.php`, `VendorPaymentReportController.php`, `SendTravelInquiryEmailJob.php`, `app/Mail/`, `app/Models/Travel/*` (10 model baru), `app/Policies/Travel/*` (2 policy baru), `app/Services/Travel/*` (6 service baru), `config/travel.php`, `database/migrations/2026_11_10_000008` s.d. `2026_11_20_000025` (18 migration), `resources/views/dashboard/`, `emails/travel/`, `travel/finance/`, `travel/orders/`, `travel/rfps/`, serta 32 file feature test di `tests/Feature/Travel/`.

#### E. Laporan & Dokumentasi (Untracked, Tidak Boleh Masuk Production Release Code)
- 32 file laporan investigasi/implementasi/audit `.md` di root (`LAPORAN_*.md`, `PHASE_5.5.*.md`, `DASHBOARD_*.md`, `FINANCE_*.md`, `HOTFIX_*.md`) serta direktori `docs/`.

#### F. File Untracked yang Memerlukan Perhatian Khusus
1. **`app/Services/Travel/MicrosoftGraphMailService.php`** & **`app/Services/Notification/*`**: Berstatus untracked! Jika deployment hanya meng-copy file modified atau gagal meng-include direktori baru, aplikasi akan crash (`Class not found`).
2. **`database/migrations/2026_11_10_000008` s.d. `2026_11_26_000026`**: 19 file migration untracked. Urutan & status mana yang sudah/belum dijalankan di database production Hostinger harus diperiksa terlebih dahulu.
3. **Laporan `.md` & `docs/`**: Sebaiknya tidak ikut dideploy ke server web public atau diisolasi dari release branch.

### 3.2. Risiko Apabila Seluruh Working Tree Di-Commit Sekaligus
- **`RISK IDENTIFIED` (Tinggi):** Meng-commit 62 file modified dan 131 entri untracked sekaligus dalam 1 commit mencampuradukkan modul HR, Business Card, Travel Inquiry, Order, RFP, Credit Limit, Payment Report, Outstanding Report, dan Mailbox Separation. Akibatnya:
  - Sangat sulit melakukan `git revert` parsial jika terjadi regresi pada salah satu modul di production.
  - Tidak jelas bagian mana yang sudah ada di server Hostinger saat ini vs bagian mana yang benar-benar baru (berpotensi memicu konflik migration atau duplikasi data bila production ternyata sudah memiliki sebagian kode via upload manual).

---

## 4. Local vs Production Gap

| Aspek | Kondisi Lokal (`VERIFIED FROM SOURCE CODE`) | Kondisi Production Hostinger | Gap / Risiko |
|---|---|---|---|
| **Git Commit / Codebase** | `247cd03` + 62 modified + 131 untracked | `NOT VERIFIED` (Web aktif PHP 8.5.13) | Potensi *drift* antara kode production dan working tree lokal. |
| **Mailbox Config (`config/services.php`)** | `services.notification.mailbox` (`eims-notification@...`) & `services.travel.vendor_mailbox` (`mia@...`) | `NOT VERIFIED` | Jika belum ter-deploy, notifikasi internal masih memakai `MAIL_FROM_ADDRESS` global atau `mia@...`. |
| **Database Schema Notification** | 4 tabel (`notification_*`) termigrasi di DB lokal | `NOT VERIFIED` | Jika migration `2026_11_26_000026` belum jalan di prod, halaman Notification Setting & Delivery Log akan `500 QueryException`. |
| **Permission Seeding** | `notification-setting.view` & `manage` ter-assign ke Finance & System Admin | `NOT VERIFIED` | Tanpa seeding aditif permission, menu Notification Setting tidak muncul dan endpoint return `403`. |
| **Queue `retry_after` vs `$timeout`** | `DB_QUEUE_RETRY_AFTER=90` (default) < Job `$timeout=120` | `NOT VERIFIED` | Risiko double-pickup job pada beban PDF/Graph lambat. |
| **Scheduled VOR Command** | Belum ada command di `routes/console.php` | `NOT VERIFIED` | Pengiriman terjadwal otomatis belum dapat berjalan tanpa implementasi command khusus. |

---

## 5. Production Access Checklist (READ-ONLY untuk Administrator Hostinger)

*Catatan Keamanan: Jangan menyalin nilai `APP_KEY`, `DB_PASSWORD`, `MAIL_CLIENT_SECRET`, token OAuth, atau password server ke dalam hasil pemeriksaan.*

| No | Item Pemeriksaan | Perintah / Cara Cek READ-ONLY | Kriteria Lulus |
|---:|---|---|---|
| 1 | **Deployment Directory** | `pwd` / cek document root domain `eims.rapidinfrastruktur.com` di hPanel | Lokasi root Laravel teridentifikasi jelas |
| 2 | **Commit / Release Version** | `git rev-parse HEAD` & `git status -s` (atau timestamp `app/Services/Travel/MicrosoftGraphMailService.php`) | Diketahui apakah kode Phase 5.5.5.5.10 sudah ada |
| 3 | **Status Source Code** | Cek keberadaan `app/Notifications/*.php` (cek `getNotificationMailbox`) & `app/Services/Notification/VendorOutstandingReportDeliveryService.php` | Seluruh 7 caller internal sesuai versi lokal |
| 4 | **Status `.env` (Non-Sensitif)** | `grep -E '^(APP_ENV|APP_DEBUG|APP_URL|DB_CONNECTION|QUEUE_CONNECTION|DB_QUEUE_RETRY_AFTER|MAIL_MAILER|MAIL_FROM_ADDRESS|MAIL_VENDOR_|MAIL_NOTIFICATION_)=' .env` dan cek status ada/tidaknya `MAIL_TENANT_ID`, `MAIL_CLIENT_ID`, `MAIL_CLIENT_SECRET` (`wc -c` / non-empty check) | `APP_ENV=production`, `MAIL_MAILER=graph`, credential Graph terisi, `QUEUE_CONNECTION` jelas |
| 5 | **Queue Worker Process** | `ps aux \| grep -E 'queue:work\|artisan'` & cek Cron/Supervisor di hPanel | Worker aktif & dimuat ulang setelah deploy terakhir |
| 6 | **Cron Job Hostinger** | Cek menu Cron Jobs di hPanel (atau `crontab -l`) | Ada cron `* * * * * /path/to/php /path/to/artisan schedule:run` sesuai path PHP 8.5 |
| 7 | **PHP CLI & Ekstensi DomPDF** | `/path/to/php -v` dan `/path/to/php -m \| grep -E 'gd\|mbstring\|dom\|xml\|curl\|pdo_mysql'` | PHP CLI >= 8.3 (ideal 8.5), ekstensi `gd`, `mbstring`, `dom`, `xml`, `pdo_mysql` aktif |
| 8 | **DomPDF Package** | `grep -A3 '"barryvdh/laravel-dompdf"' composer.lock` | Terpasang versi `^3.1` di `vendor/` |
| 9 | **Database Tables & Migrations** | `php artisan migrate:status` (READ-ONLY) atau `SELECT migration FROM migrations ORDER BY id DESC LIMIT 25;` | Migration `2026_11_26_000026_create_notification_settings_tables` berstatus `Ran` |
| 10 | **Pending Jobs** | `SELECT id, queue, attempts, reserved_at, available_at, created_at FROM jobs;` | Tidak ada backlog job lama yang macet |
| 11 | **Failed Jobs** | `SELECT id, uuid, queue, failed_at FROM failed_jobs ORDER BY id DESC LIMIT 20;` | Tidak ada lonjakan failed jobs terkait mail/Graph |
| 12 | **Notification Recipients & Schedules** | `SELECT id, module, notification_type, is_active FROM notification_settings;` • `SELECT id, notification_setting_id, recipient_type, is_active FROM notification_recipients;` • `SELECT id, frequency_type, timezone, is_active, next_run_at FROM notification_schedules;` | Setting aktif, minimal 1 recipient `TO` aktif, timezone `Asia/Jakarta` |

---

## 6. Queue Configuration Assessment

- **Status Verifikasi:** `VERIFIED FROM SOURCE CODE` (`.env` production: `NOT VERIFIED`)
- **Konfigurasi Aktual di `config/queue.php` & Job:**
  - Driver default: `database` (tabel `jobs`, `after_commit = false`).
  - `DB_QUEUE_RETRY_AFTER`: default `90` detik.
  - `SendVendorOutstandingReportEmailJob`: `$tries = 3`, `$timeout = 120` detik, `$backoff = [15, 60, 180]`, `$uniqueFor = 600` (`ShouldBeUnique`).
  - `SendTravelInquiryEmailJob`: `$tries = 3`, `$backoff = [15, 60, 180]`.
  - 6 Laravel Notification HR (`ShouldQueue`): menggunakan `SendQueuedNotifications` standar Laravel.
- **Rekomendasi Konfigurasi (`RECOMMENDATION`):**
  - Pada `.env` production, setel `DB_QUEUE_RETRY_AFTER=150` (atau `>= 180`), karena nilai `retry_after` **wajib lebih besar** daripada `$timeout` job terbesar (`120` detik).
  - Pada perintah worker di production, gunakan `--timeout=120 --tries=3` agar selaras dengan properti job.

---

## 7. Queue Worker Risk Assessment

- **Status Verifikasi:** `NOT VERIFIED` (runtime Hostinger) | `VERIFIED FROM SOURCE CODE` (mekanisme proteksi kode)
- **Analisis Risiko:**
  1. **Risiko Duplicate Processing (`RISK IDENTIFIED`):** Jika `DB_QUEUE_RETRY_AFTER=90` dibiarkan sementara DomPDF + Microsoft Graph API membutuhkan >90 detik, worker lain dapat mengambil job yang sama. *Mitigasi kode yang sudah ada:* `NotificationDeliveryLog` memakai `lockForUpdate()` dan menolak status terminal (`accepted_by_graph` / `skipped`), serta `SendNotificationEmailWithAttachment` memakai *Draft-to-Send* + *Sent Items Reconciliation* + `AmbiguousGraphDeliveryException` (*fail-closed*).
  2. **Risiko Job Tertahan (`RISK IDENTIFIED`):** Di shared hosting Hostinger, daemon `queue:work` jangka panjang sering dihentikan oleh *process killer* server. Jika worker dijalankan via cron `queue:work --stop-when-empty` setiap menit, keterlambatan eksekusi maksimal 1 menit dan kode selalu fresh tiap cron jalan. Sebaliknya, jika memakai daemon persisten (`supervisor`), wajib menjalankan `php artisan queue:restart` setiap selesai deploy agar tidak memakai kode/config lama.

---

## 8. Microsoft Graph & Mailbox Assessment

- **Status Verifikasi:** `VERIFIED FROM SOURCE CODE` | Izin tenant M365 production: `NOT VERIFIED`
- **Verifikasi Pemisahan Desain (`VERIFIED FROM SOURCE CODE`):**
  - **Internal (`eims-notification@rapidinfrastruktur.com`):** Digunakan oleh `VendorOutstandingReportDeliveryService`, `LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `LeaveApprovedHrNotification`, `LeaveRejectedEmployeeNotification`, `SpdApprovalResultNotification`, dan `SpdReportNotification`.
  - **Vendor (`mia@rapidinfrastruktur.com`):** Tetap digunakan oleh `sendInquiry()`, `sendRevision()`, `sendFinalBookingConfirmation()`, `pollActiveInquiries()`, dan `sendInboundThreadNotification()` (wajib tetap di Mia untuk kesinambungan thread Outlook).
  - **Legacy Draft Fallback:** `VendorOutstandingReportDeliveryService` aman menggunakan fallback `mia@...` khusus jika `graph_message_id` sudah terisi tanpa snapshot `attachment_meta['sender_email']`.
- **Pemeriksaan Production yang Diperlukan (`RECOMMENDATION`):**
  - Verifikasi oleh Administrator M365 pada Entra ID App Registration (`MAIL_CLIENT_ID`) bahwa izin **Application** `Mail.Send` dan `Mail.ReadWrite` telah berstatus *Admin Consent Granted*.
  - Verifikasi *Exchange Online Application Access Policy* / *RBAC for Applications* mengizinkan akses ke **kedua** mailbox: `eims-notification@rapidinfrastruktur.com` dan `mia@rapidinfrastruktur.com`.

---

## 9. Notification Database Readiness

- **Status Verifikasi:** `VERIFIED FROM SOURCE CODE` | Database production: `NOT VERIFIED`
- **Struktur Tabel Wajib ([2026_11_26_000026_create_notification_settings_tables.php](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_26_000026_create_notification_settings_tables.php)):**
  1. `notification_settings` — Header konfigurasi (`module`, `notification_type`, `channel`, `is_active`).
  2. `notification_recipients` — Daftar `to` / `cc` beserta `is_active`.
  3. `notification_schedules` — Konfigurasi `weekly` / `biweekly` / `monthly`, `timezone`, `is_active`, `send_when_empty`, `next_run_at`.
  4. `notification_delivery_logs` — Snapshot penerima, `attachment_meta` (menyimpan `sender_email` & `sender_name`), `delivery_request_key` (unique), `status`, `graph_message_id`.
- **Cara Verifikasi READ-ONLY di Production:** Jalankan `php artisan migrate:status` atau query `SELECT` ke `information_schema.tables` dan `permissions` (`notification-setting.view`, `notification-setting.manage`). Jangan menjalankan `migrate` atau `seeder` tanpa persetujuan eksplisit.

---

## 10. Scheduler Readiness

- **Status Verifikasi:** `VERIFIED FROM SOURCE CODE` | Cron Hostinger: `NOT VERIFIED`
- **Komponen yang Sudah Tersedia:**
  - `NotificationScheduleCalculator` (validasi & kalkulasi `next_run_at` untuk `weekly`, `biweekly`, `monthly` dalam `Asia/Jakarta`).
  - `NotificationSchedule::scopeDue()` ([NotificationSchedule.php:92-107](file:///c:/Users/it/Documents/projects/eims/app/Models/Notification/NotificationSchedule.php#L92-L107)).
  - `VendorOutstandingReportDeliveryService::createDeliveryRequest(triggerType: 'scheduled', ...)` & `NotificationSettingService::buildScheduledDeliveryKey()`.
- **Komponen yang Masih Hilang (`RISK IDENTIFIED`):**
  1. Belum ada Artisan Command (misalnya `travel:send-outstanding-report-scheduled`) yang mengambil `NotificationSchedule::due()->get()`, memanggil `createDeliveryRequest('scheduled', ...)`, dan memperbarui `last_run_at` / `next_run_at` secara atomik.
  2. Belum ada registrasi `Schedule::command(...)->everyMinute()->withoutOverlapping()` pada `routes/console.php`.
  3. Belum terverifikasi adanya cron `* * * * * php artisan schedule:run` pada hPanel Hostinger.
- **Catatan Scope:** Implementasi command scheduler ini harus dipisahkan sebagai fase implementasi tersendiri setelah mendapat persetujuan pengguna.

---

## 11. Deployment Scope Assessment

- **File yang Perlu Masuk Deployment (untuk Mailbox Separation & Outstanding Report):**
  - `config/services.php`
  - `app/Services/Travel/MicrosoftGraphMailService.php`
  - `app/Notifications/` (6 kelas Leave, SPD, SPD Report)
  - `app/Services/Notification/*`, `app/Models/Notification/*`, `app/Http/Controllers/Notification/*`, `app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php`
  - `app/Http/Controllers/Travel/VendorOutstandingReportController.php`, `app/Services/Travel/VendorOutstandingReportService.php`
  - `database/migrations/2026_11_26_000026_create_notification_settings_tables.php` (serta dependency migration Travel/RFP sebelumnya jika belum ada di production!)
  - `database/seeders/RolePermissionSeeder.php` (atau provisioning aditif 2 permission `notification-setting.*`), `routes/web.php`, `resources/views/layouts/app.blade.php`, `resources/views/notification_settings/*`, `resources/views/travel/finance/reports/vendor_outstandings*.blade.php`.
- **File yang TIDAK Boleh Ikut Deployment Production:**
  - `.env` lokal, `.phpunit.result.cache`, `scratch/*`, seluruh file laporan audit/implementasi `*.md` di root, `docs/`, dan file test (`tests/` tidak wajib di server production).
- **Dependency & Composer:** `composer.json` sudah memuat `barryvdh/laravel-dompdf: ^3.1` dan `symfony/microsoft-graph-mailer: ^8.1`; pastikan `composer install --no-dev --optimize-autoloader` di production selaras dengan `composer.lock`.

---

## 12. Deployment Strategy (Konseptual — Belum Dieksekusi)

1. **Pra-Deployment & Isolasi Git:**
   - Lakukan verifikasi kondisi server Hostinger terlebih dahulu (Checklist Bagian 5).
   - Pisahkan perubahan lokal ke dalam commit yang terstruktur berdasarkan modul/fase (atau pastikan tag/backup release sebelum merge), hindari satu commit raksasa tanpa klasifikasi.
2. **Urutan Deployment Terkendali:**
   1. Backup penuh database MySQL production (`mysqldump`) dan arsip kode/file `.env` server production.
   2. Aktifkan *maintenance mode* singkat (`php artisan down`) jika ada perubahan skema tabel.
   3. Deploy source code release baru (tanpa menimpa `.env` dan `storage/` production) dan pastikan autoloader (`composer install --no-dev --optimize-autoloader`).
   4. Periksa `php artisan migrate:status`; jalankan hanya migration yang benar-benar pending setelah dikonfirmasi aman.
   5. Provisioning aditif permission `notification-setting.view` & `notification-setting.manage` (tanpa mereset role/permission existing) serta reset cache permission Spatie (`permission:cache-reset`).
   6. Verifikasi `.env` production (`DB_QUEUE_RETRY_AFTER=150`, `MAIL_MAILER=graph`, tidak menyentuh `MAIL_FROM_ADDRESS` global bila tidak perlu).
   7. Bersihkan dan bangun ulang cache Laravel (`config:cache`, `route:cache`, `view:cache`) jika sebelumnya memakai cache.
   8. Restart queue worker (`php artisan queue:restart`) agar worker memuat konfigurasi dan class terbaru.
   9. Nonaktifkan *maintenance mode* (`php artisan up`).
3. **Verifikasi Pasca-Deployment:**
   - Cek `/up` (`200 OK`), login halaman UI Notification Setting, cek `failed_jobs` = 0, lalu lakukan *controlled email delivery test* 1x ke alamat internal terkendali dan verifikasi header pengirim `eims-notification@rapidinfrastruktur.com` serta 1x uji non-regresi alur Mia.

---

## 13. Rollback Strategy (Konseptual — Belum Dieksekusi)

1. **Kondisi Pemicu Rollback:** Error `500` aplikasi, kegagalan otorisasi Graph massal, atau regresi pengiriman email vendor (`mia@...`).
2. **Prosedur Rollback:**
   1. Hentikan/jeda worker sementara (atau aktifkan `php artisan down`) agar tidak memproses job baru dengan kode bermasalah.
   2. Kembalikan direktori source code / release tag ke snapshot backup sebelum deployment (`git checkout` / restore arsip release sebelumnya), lalu jalankan `config:clear`, `route:clear`, `view:clear`.
   3. **Penanganan Database & Log:** Jangan melakukan `migrate:rollback` secara membabi-buta jika data transaksi baru sudah masuk; tabel `notification_*` bersifat aditif dan tidak merusak fitur existing bila dibiarkan. Restore dump database hanya jika terjadi kerusakan integritas skema.
   4. **Risiko Job yang Masih Tertahan di Tabel `jobs` Saat Rollback:**
      - Jika ada `SendVendorOutstandingReportEmailJob` yang sudah masuk ke `jobs` dan di-*rollback* ke kode *sebelum* Phase 5.5.5.5.10, `VendorOutstandingReportDeliveryService` lama tidak membaca `attachment_meta['sender_email']` dan akan fallback ke `mia@...` (atau gagal jika class `VendorOutstandingReportDeliveryService` belum ada di release lama). Karena itu, sebelum menaikkan worker pasca-rollback, periksa `SELECT id, queue, payload FROM jobs` (tanpa mengekspos secret) untuk memastikan kompatibilitas class job yang masih antre.
   5. Restart queue worker (`php artisan queue:restart`) setelah kode kembali ke versi stabil, lalu nyalakan aplikasi (`php artisan up`).

---

## 14. Risk Register

| ID | Risiko | Level | Status | Mitigasi |
|---|---|---|---|---|
| **R-01** | Tidak ada visibilitas runtime server Hostinger (`.env`, worker, cron, DB, kode ter-deploy) | **Kritis** | `NOT VERIFIED` | Wajib jalankan Checklist Bagian 5 sebelum `GO` / pengujian email production. |
| **R-02** | 62 file modified & 131 untracked belum di-commit di lokal | **Tinggi** | `RISK IDENTIFIED` | Rencanakan strategi commit terstruktur; jangan *blind commit all* tanpa pemetaan modul. |
| **R-03** | Scheduler *Vendor Outstanding Report* belum terdaftar di `routes/console.php` | **Tinggi** | `RISK IDENTIFIED` | Pisahkan implementasi Artisan command + schedule ke fase khusus sebelum klaim pengiriman terjadwal aktif. |
| **R-04** | `DB_QUEUE_RETRY_AFTER` (90s) < `SendVendorOutstandingReportEmailJob::$timeout` (120s) | **Sedang** | `RISK IDENTIFIED` | Setel `DB_QUEUE_RETRY_AFTER >= 150` di `.env` production. |
| **R-05** | Izin Entra ID / Exchange Access Policy untuk `eims-notification@rapidinfrastruktur.com` | **Sedang** | `NOT VERIFIED` | Koordinasi konfirmasi dengan Administrator M365 sebelum tes pengiriman riil. |
| **R-06** | Worker daemon memegang bytecode/config lama setelah deploy | **Sedang** | `RISK IDENTIFIED` | Wajib jalankan `php artisan queue:restart` pada prosedur deployment. |

---

## 15. Outstanding Decisions (Membutuhkan Keputusan Pengguna)

1. **Akses / Bukti Server Hostinger:** Apakah tim/administrator dapat memberikan output Checklist Bagian 5 (READ-ONLY) dari Hostinger?
2. **Strategi Commit & Release:** Apakah seluruh modul uncommitted (Travel RFP/Credit Limit/Reports + Notification) akan di-commit bertahap per modul atau dalam satu baseline release menuju production?
3. **Ruang Lingkup Go-Live Awal:** Apakah uji coba production pertama hanya mencakup *Manual Send* Vendor Outstanding Report + Leave/SPD Notifications, sementara *Scheduled* Vendor Outstanding Report ditunda ke fase implementasi command scheduler tersendiri?
4. **Penyesuaian `DB_QUEUE_RETRY_AFTER`:** Apakah disetujui untuk menaikkan `DB_QUEUE_RETRY_AFTER` menjadi `150` detik pada `.env` production saat tahap persiapan deployment?

---

## 16. GO / NO-GO Recommendation

### **Penilaian Kesiapan: `INSUFFICIENT EVIDENCE`**  
### **Rekomendasi Keputusan: `NO-GO` (Untuk Deployment Langsung / Controlled Email Test Saat Ini)**

**Alasan Teknis & Bisnis:**
- Secara **source code lokal**, migrasi 7 caller internal ke `eims-notification@rapidinfrastruktur.com`, isolasi vendor pada `mia@rapidinfrastruktur.com`, keamanan serialisasi queue, dan proteksi legacy draft sudah terverifikasi matang.
- Namun, untuk lingkungan **production Hostinger**, seluruh komponen runtime kritis (kode aktual yang ter-deploy, `.env`, queue worker, cron job, izin cloud M365, dan status database) masih **`NOT VERIFIED`**. Mengeluarkan status `READY` atau `GO` tanpa bukti runtime server melanggar prinsip *non-regression* dan berisiko menyebabkan kegagalan pengiriman atau bentrokan migrasi/antrean di production.

---

## 17. Next Phase Proposal

Direkomendasikan urutan langkah terstruktur berikut setelah pengguna meninjau laporan ini:
1. **Phase 5.5.5.5.12.3 (Server Evidence Collection — READ-ONLY):** Administrator Hostinger menjalankan Checklist Bagian 5 dan menyerahkan hasilnya untuk memvalidasi gap aktual antara lokal dan server Hostinger.
2. **Phase 5.5.5.5.13 (Pre-Deployment Alignment & Git Release Preparation — Atas Persetujuan):** Penataan commit terstruktur, penyelarasan `DB_QUEUE_RETRY_AFTER`, dan (jika disetujui) implementasi terpisah Artisan command scheduler untuk *Vendor Outstanding Report*.
3. **Phase 5.5.5.5.14 (Controlled Production Deployment & Verification):** Deployment terkontrol + `queue:restart` + *controlled email delivery test* 1x internal & 1x verifikasi non-regresi vendor.
