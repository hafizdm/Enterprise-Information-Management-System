# LAPORAN AUDIT LINGKUNGAN PRODUCTION (READ-ONLY) — PHASE 5.5.5.5.12.1

**Proyek:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Modul:** Travel Management / Business Travel Booking System  
**Production URL:** `https://eims.rapidinfrastruktur.com`  
**Production Hosting:** Hostinger (`hpanel` / `hcdn`)  
**Tanggal Audit:** 1 Desember 2026  
**Sifat Audit:** **100% READ-ONLY** (Tidak ada perubahan kode, konfigurasi, `.env`, database, queue worker, cron job, maupun pengiriman email riil)  

---

## 1. Executive Summary

Audit kesiapan lingkungan production (`Phase 5.5.5.5.12.1`) telah dilakukan secara **READ-ONLY** dengan memverifikasi kondisi repository lokal, konfigurasi source code, respons HTTPS publik dari `https://eims.rapidinfrastruktur.com`, serta memeriksa ketersediaan akses server Hostinger dari lingkungan kerja saat ini.

**Ringkasan Hasil Utama:**
1. **Akses Server Production Tidak Tersedia di Lingkungan Lokal (`NOT VERIFIED`):**
   - Dokumen `handover point.md`, konfigurasi `~/.ssh/config`, kunci SSH pribadi, kredensial hPanel/SSH Hostinger, maupun koneksi database production tidak tersedia di workspace maupun direktori user lokal.
   - Pemeriksaan HTTP/HTTPS publik membuktikan server production **aktif** (`https://eims.rapidinfrastruktur.com` -> `302` ke `/login`, `/up` -> `200 OK`) pada platform **Hostinger** dengan **PHP 8.5.13**. Namun, isi file, `.env`, status proses queue worker, cron job, dan isi tabel database production **tidak dapat diverifikasi**.
2. **Perubahan Lokal Belum Di-Commit ke Git (`RISK IDENTIFIED`):**
   - Branch aktif `main` masih berada pada commit `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4` (*checkpoint: Card Business Barcode*). Seluruh implementasi Phase 5.5.x termasuk mailbox separation (`5.5.5.5.9`–`5.5.5.5.10`) masih berstatus *uncommitted working tree* (modified & untracked).
3. **Celah Konfigurasi Scheduler & Queue Timeout di Source Code (`RISK IDENTIFIED`):**
   - **Scheduler:** `routes/console.php` saat ini **hanya** menjadwalkan `travel:poll-inbound` (setiap 5 menit). Belum ada Artisan command maupun entri `Schedule::command(...)` untuk menjalankan pengiriman terjadwal **Vendor Outstanding Report**.
   - **Queue `retry_after` vs `$timeout`:** `config/queue.php` menetapkan `DB_QUEUE_RETRY_AFTER` default `90` detik, sedangkan `SendVendorOutstandingReportEmailJob` memiliki `$timeout = 120` detik.
4. **Penilaian Kesiapan Production:** **`INSUFFICIENT EVIDENCE`** (belum dapat dinyatakan `READY` karena komponen runtime kritis di server Hostinger berstatus `NOT VERIFIED` serta kode lokal belum di-commit/deploy secara terverifikasi).

---

## 2. Project Context

- **Aplikasi:** Enterprise Information Management System (EIMS) — Laravel Framework `13.33.0` (`composer.json`: `laravel/framework: ^13.17`), PHP Lokal `8.5.10` / Production `PHP/8.5.13`.
- **Pemisahan Mailbox yang Ditetapkan:**
  - **Internal EIMS Notification:** `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) untuk Vendor Outstanding Report, Leave Notification, SPD Notification, SPD Report Notification.
  - **Vendor Communication:** `mia@rapidinfrastruktur.com` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`) untuk Vendor Inquiry, Vendor Revision, Final Booking Confirmation, Inbound Polling, dan `sendInboundThreadNotification()`.

---

## 3. Audit Scope

Audit mencakup 10 domain sesuai mandat Phase 5.5.5.5.12.1:
1. Production Deployment & Code Alignment
2. Laravel Queue Configuration
3. Queue Worker Operational Status
4. Laravel Scheduler & Hostinger Cron Job
5. Microsoft Graph & Mailbox Configuration
6. DomPDF & PDF Generation Readiness
7. Notification Setting & Database
8. Pending Jobs & Failed Jobs
9. Legacy Queue & Sender Snapshot Risk
10. Production Operational Readiness

---

## 4. Git Status & Repository Protection

- **Status Verifikasi:** `VERIFIED FROM SOURCE CODE`
- **Temuan & Bukti:**
  - Branch aktif: `main`
  - Commit HEAD: `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4` (`247cd03 checkpoint: Card Business Barcode`)
  - Remote: `origin https://github.com/hafizdm/Enterprise-Information-Management-System.git`
  - Working tree lokal memiliki puluhan file *modified* (termasuk `app/Notifications/*.php`, `config/services.php`, `routes/console.php`, `bootstrap/app.php`, dll.) dan banyak file/direktori *untracked* (termasuk `app/Services/Notification/*`, `app/Services/Travel/MicrosoftGraphMailService.php`, `app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php`, `database/migrations/2026_11_26_000026_create_notification_settings_tables.php`, serta laporan-laporan audit sebelumnya).
- **Dampak Bisnis & Risiko (`RISK IDENTIFIED`):** Karena perubahan belum di-commit dan di-push ke remote `origin`, deployment otomatis berbasis Git (jika digunakan di Hostinger) tidak akan membawa kode Phase 5.5.5.5.10.
- **Rekomendasi:** Pertahankan seluruh perubahan lokal hingga pengguna menyetujui strategi commit/deployment; jangan lakukan reset, stash, atau cleanup.

---

## 5. Production Deployment Status

- **Status Verifikasi:**
  - Ketersediaan endpoint web publik: `VERIFIED IN PRODUCTION`
  - Lokasi folder deployment, branch/commit server, dan status modifikasi server-side: `NOT VERIFIED`
- **Bukti:**
  - `curl.exe -sI --max-time 10 https://eims.rapidinfrastruktur.com` mengembalikan `HTTP/1.1 302 Found` (`Location: https://eims.rapidinfrastruktur.com/login`), header `platform: hostinger`, `panel: hpanel`, `X-Powered-By: PHP/8.5.13`, `Server: hcdn`.
  - `curl.exe -sI --max-time 10 https://eims.rapidinfrastruktur.com/up` mengembalikan `HTTP/1.1 200 OK` (sesuai konfigurasi health route di [bootstrap/app.php:15](file:///c:/Users/it/Documents/projects/eims/bootstrap/app.php#L15)).
  - Pemeriksaan `~/.ssh/config` dan `c:\Users\it\Documents\projects` mengonfirmasi tidak adanya konfigurasi SSH Hostinger maupun dokumen `handover point.md`.
- **Risiko:** Tidak ada bukti langsung mengenai versi kode yang sedang berjalan di Hostinger.
- **Rekomendasi:** Sediakan akses SSH read-only Hostinger (atau jalankan inspeksi langsung oleh admin server) untuk memverifikasi path deployment, `git log -1` / timestamp file, dan `.env` non-sensitif.

---

## 6. Local vs Production Code Alignment

- **Status Verifikasi:** `NOT VERIFIED` (Production source code tidak dapat diakses secara langsung)
- **Temuan:** Implementasi lokal terbaru (7 caller internal + mailbox separation + DomPDF + Notification Setting) telah diverifikasi pada workspace lokal, namun keselarasan file-file berikut di server Hostinger **belum dapat dibuktikan**:
  - `app/Services/Travel/MicrosoftGraphMailService.php`
  - `app/Services/Notification/VendorOutstandingReportDeliveryService.php`
  - `app/Services/Notification/NotificationSettingService.php`
  - `app/Services/Notification/NotificationScheduleCalculator.php`
  - `app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php`
  - `app/Notifications/*.php` (6 kelas Leave, SPD, SPD Report)
  - `config/services.php` & `routes/console.php`
- **Dampak Bisnis:** Mengirim notifikasi atau menjalankan worker sebelum memverifikasi code alignment berisiko memakai kode lama (mis. pengirim masih `mia@...` atau `it@...`).
- **Rekomendasi:** Bandingkan checksum/isi file kunci di Hostinger dengan repository lokal sebelum melakukan *controlled email delivery test*.

---

## 7. Laravel Queue Configuration

- **Status Verifikasi:**
  - Konfigurasi source code lokal: `VERIFIED FROM SOURCE CODE`
  - Konfigurasi aktual `.env` production: `NOT VERIFIED`
- **Bukti File/Konfigurasi:**
  - [config/queue.php:16](file:///c:/Users/it/Documents/projects/eims/config/queue.php#L16): `'default' => env('QUEUE_CONNECTION', 'database')`
  - [config/queue.php:38-45](file:///c:/Users/it/Documents/projects/eims/config/queue.php#L38-L45): Driver `database`, tabel `jobs`, `'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90)`, `'after_commit' => false`.
  - [config/queue.php:123-127](file:///c:/Users/it/Documents/projects/eims/config/queue.php#L123-L127): `failed_jobs` menggunakan driver `database-uuids`.
  - [SendVendorOutstandingReportEmailJob.php:23-40](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php#L23-L40): `$tries = 3`, `$timeout = 120`, `$backoff = [15, 60, 180]`, `$uniqueFor = 600`.
  - `.env` lokal: `QUEUE_CONNECTION=database`.
- **Risiko (`RISK IDENTIFIED`):**
  1. `DB_QUEUE_RETRY_AFTER` default adalah `90` detik, lebih kecil daripada `$timeout = 120` detik pada `SendVendorOutstandingReportEmailJob`. Jika job berjalan >90 detik, worker kedua dapat menganggap job expired dan mengambil ulang job tersebut.
  2. Nilai `QUEUE_CONNECTION` di production Hostinger belum terverifikasi (jika masih `sync`, request HTTP akan memblokir saat render DomPDF + Graph API; jika `database`, membutuhkan worker aktif).
- **Rekomendasi:** Verifikasi `QUEUE_CONNECTION` dan `DB_QUEUE_RETRY_AFTER` di `.env` production (disarankan `DB_QUEUE_RETRY_AFTER >= 150` jika menggunakan `database` queue).

---

## 8. Queue Worker Operational Status

- **Status Verifikasi:** `NOT VERIFIED`
- **Temuan:** Hostinger shared/cloud hosting umumnya tidak menyediakan `systemd`/`supervisor` secara default kecuali VPS atau konfigurasi cron worker berkala (`queue:work --stop-when-empty`). Tanpa akses SSH/hPanel, status apakah worker aktif, jumlah worker, command yang dipakai, atau apakah worker masih memegang cache kode/config lama tidak dapat diperiksa.
- **Dampak Bisnis & Risiko (`RISK IDENTIFIED`):**
  - Jika worker tidak berjalan di Hostinger dengan `QUEUE_CONNECTION=database`, seluruh job `SendVendorOutstandingReportEmailJob`, `SendTravelInquiryEmailJob`, dan 6 `ShouldQueue` Notification HR akan menumpuk di tabel `jobs` tanpa pernah terkirim.
  - Jika worker daemon sudah berjalan *sebelum* deploy kode Phase 5.5.5.5.10 dan belum di-restart (`php artisan queue:restart`), worker tersebut masih menjalankan bytecode/config lama di memori.
- **Rekomendasi:** Periksa daftar proses (`ps aux | grep queue`) atau konfigurasi cron/supervisor Hostinger secara read-only sebelum pengujian.

---

## 9. Laravel Scheduler & Hostinger Cron

- **Status Verifikasi:**
  - Definisi schedule pada source code: `VERIFIED FROM SOURCE CODE`
  - Konfigurasi Cron Job di Hostinger & eksekusi runtime: `NOT VERIFIED`
- **Bukti File/Kode:**
  - [routes/console.php:11-15](file:///c:/Users/it/Documents/projects/eims/routes/console.php#L11-L15):
    ```php
    // Scheduled inbound email polling for Travel Booking module
    Schedule::command('travel:poll-inbound')
        ->everyFiveMinutes()
        ->withoutOverlapping()
        ->runInBackground();
    ```
  - Daftar command di `app/Console/Commands/Travel/`: hanya terdapat `PollTravelInboundEmailsCommand.php` dan `ReconcileSpdRequestsCommand.php`.
  - [NotificationScheduleCalculator.php:13-46](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/NotificationScheduleCalculator.php#L13-L46) mendukung `weekly`, `biweekly`, `monthly` (`day_of_month` & `day_pattern`), dengan default timezone `Asia/Jakarta`.
- **Temuan Kritis (`RISK IDENTIFIED`):**
  - Meskipun kalkulator jadwal (`NotificationScheduleCalculator`), UI pengaturan jadwal, dan `VendorOutstandingReportDeliveryService::createDeliveryRequest(triggerType: 'scheduled', ...)` sudah tersedia di source code, **belum ada Artisan command maupun entri `Schedule::command(...)` di `routes/console.php` untuk mengeksekusi pengiriman terjadwal Vendor Outstanding Report**.
  - Selain itu, apakah Cron Job Hostinger sudah menjalankan `* * * * * /path/to/php /path/to/artisan schedule:run` tidak dapat diverifikasi tanpa akses hPanel/SSH.
- **Rekomendasi:** Bedakan pengujian *manual send* dengan *scheduled notification*. Jangan mengharapkan *scheduled notification* Vendor Outstanding Report terkirim otomatis sebelum command scheduler-nya diimplementasikan dan cron Hostinger terverifikasi.

---

## 10. Microsoft Graph Configuration

- **Status Verifikasi:**
  - Struktur konfigurasi source code & transport: `VERIFIED FROM SOURCE CODE`
  - Nilai/keberadaan `.env` production (`MAIL_TENANT_ID`, `MAIL_CLIENT_ID`, `MAIL_CLIENT_SECRET`, `MAIL_MAILER`, dll.) serta izin Entra ID / Exchange Online terhadap production: `NOT VERIFIED`
- **Bukti File/Konfigurasi:**
  - [config/services.php:38-54](file:///c:/Users/it/Documents/projects/eims/config/services.php#L38-L54): Menyediakan `microsoft_graph` (`tenant_id`, `client_id`, `client_secret`), `travel.vendor_mailbox` (`MAIL_VENDOR_ADDRESS`, default `mia@rapidinfrastruktur.com`), dan `notification.mailbox` (`MAIL_NOTIFICATION_ADDRESS`, default `eims-notification@rapidinfrastruktur.com`).
  - [config/mail.php:52-55](file:///c:/Users/it/Documents/projects/eims/config/mail.php#L52-L55) & [AppServiceProvider.php:54-71](file:///c:/Users/it/Documents/projects/eims/app/Providers/AppServiceProvider.php#L54-L71): Mendaftarkan custom mailer `graph` menggunakan `Symfony\Component\Mailer\Bridge\MicrosoftGraph\Transport\MicrosoftGraphTransportFactory`.
  - `.env` lokal terverifikasi memiliki `MAIL_MAILER=graph`, `MAIL_FROM_ADDRESS=it@rapidinfrastruktur.com` (tetap dipertahankan tanpa diubah).
- **Risiko (`RISK IDENTIFIED`):** Jika di production App Registration Entra ID belum diberi *Application Permission* `Mail.Send` + `Mail.ReadWrite` (atau diblokir *Exchange Application Access Policy*) untuk `eims-notification@rapidinfrastruktur.com`, pengiriman internal akan gagal dengan `HTTP 403 ErrorAccessDenied`.
- **Rekomendasi:** Pastikan `MAIL_TENANT_ID`, `MAIL_CLIENT_ID`, `MAIL_CLIENT_SECRET`, `MAIL_MAILER=graph` tersedia di `.env` production (tanpa menampilkan nilainya) dan izin shared mailbox `eims-notification@rapidinfrastruktur.com` sudah aktif di Microsoft 365.

---

## 11. Internal & Vendor Mailbox Verification

- **Status Verifikasi:** `VERIFIED FROM SOURCE CODE` (berlaku pada codebase lokal; status deployment di production `NOT VERIFIED`)
- **Bukti File & Baris:**
  - **Internal Notification (`eims-notification@rapidinfrastruktur.com`):**
    1. [VendorOutstandingReportDeliveryService.php:134-188,336-392](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php#L134-L188)
    2. [LeaveSubmittedNotification.php:114-122](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveSubmittedNotification.php#L114-L122)
    3. [LeaveApprovedEmployeeNotification.php:58-66](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedEmployeeNotification.php#L58-L66)
    4. [LeaveApprovedHrNotification.php:56-64](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedHrNotification.php#L56-L64)
    5. [LeaveRejectedEmployeeNotification.php:58-66](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveRejectedEmployeeNotification.php#L58-L66)
    6. [SpdApprovalResultNotification.php:118-126](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php#L118-L126)
    7. [SpdReportNotification.php:97-105](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdReportNotification.php#L97-L105)
    *(Seluruhnya menetapkan `->from(...)` dan Symfony `Sender` header secara lokal di `toMail()` menggunakan `getNotificationMailbox()`).*
  - **Vendor Communication (`mia@rapidinfrastruktur.com`):**
    - [MicrosoftGraphMailService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php): `sendInquiry()` (baris 316), `sendRevision()` (baris 610), `sendFinalBookingConfirmation()` (baris 720), `pollActiveInquiries()` (baris 1427), dan `sendInboundThreadNotification()` (baris 1279, 1313, 1322) seluruhnya menggunakan `getHoMailbox()` (`mia@rapidinfrastruktur.com`).

---

## 12. DomPDF & PDF Generation Readiness

- **Status Verifikasi:**
  - Package & source code lokal: `VERIFIED FROM SOURCE CODE`
  - Eksekusi runtime PDF di PHP 8.5.13 Hostinger & ekstensi PHP (`gd`, `mbstring`, `dom`, `xml`): `NOT VERIFIED`
- **Bukti File:**
  - [composer.json:10](file:///c:/Users/it/Documents/projects/eims/composer.json#L10): `"barryvdh/laravel-dompdf": "^3.1"` (`composer.lock`: `barryvdh/laravel-dompdf` `v3.1.2`, `dompdf/dompdf` `v3.1.6`).
  - `config/dompdf.php` tidak di-publish (menggunakan default vendor).
  - [VendorOutstandingReportDeliveryService.php:440-490](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php#L440-L490): `generateReportPdf()` merender view `travel.finance.reports.vendor_outstandings_pdf` (A4 landscape) secara in-memory dan memvalidasi header `%PDF-` tanpa menulis file sementara ke disk.
- **Risiko:** Tidak ada masalah kompatibilitas PHP 8.5 yang terdeteksi pada test lokal (PHP 8.5.10), namun ketersediaan ekstensi PHP (`gd`/`imagick` untuk logo pada template PDF, `mbstring`, `dom`) dan batas `memory_limit` pada server Hostinger (PHP 8.5.13) belum terverifikasi.

---

## 13. Notification Setting & Database

- **Status Verifikasi:**
  - Struktur migrasi & model: `VERIFIED FROM SOURCE CODE`
  - Keberadaan tabel, data recipient TO/CC, status `is_active`, jadwal, dan `notification_delivery_logs` di database production: `NOT VERIFIED`
- **Bukti File:**
  - [2026_11_26_000026_create_notification_settings_tables.php](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_26_000026_create_notification_settings_tables.php): Mendefinisikan 4 tabel (`notification_settings`, `notification_recipients`, `notification_schedules`, `notification_delivery_logs`).
  - Policy/Rule: Jika setting belum dikonfigurasi, nonaktif, atau tidak memiliki penerima `TO` aktif, `VendorOutstandingReportDeliveryService::createDeliveryRequest()` akan membatalkan pengiriman secara aman (*fail-closed*) tanpa mengirim job ke queue.
- **Rekomendasi:** Jalankan query `SELECT`-only di database MySQL production untuk memastikan ke-4 tabel sudah dimigrasikan, permission `notification-setting.view` / `notification-setting.manage` sudah ter-seed, dan minimal 1 recipient `TO` aktif telah terdaftar.

---

## 14. Pending Jobs & Failed Jobs

- **Status Verifikasi:** `NOT VERIFIED` (Tidak ada akses ke database MySQL production)
- **Temuan dari Source Code:**
  - Tabel standar Laravel `jobs`, `job_batches`, dan `failed_jobs` didefinisikan pada [0001_01_01_000002_create_jobs_table.php](file:///c:/Users/it/Documents/projects/eims/database/migrations/0001_01_01_000002_create_jobs_table.php).
- **Rekomendasi:** Sebelum deployment atau restart worker di production, periksa `SELECT id, queue, attempts, reserved_at, available_at, created_at FROM jobs;` dan `SELECT id, uuid, queue, failed_at FROM failed_jobs;` (tanpa menampilkan payload sensitif) untuk memastikan tidak ada antrean macet.

---

## 15. Legacy Queue & Sender Snapshot Risk

- **Status Verifikasi:**
  - Mekanisme kode penanganan legacy queue: `VERIFIED FROM SOURCE CODE`
  - Keberadaan aktual job lama di tabel `jobs` production: `NOT VERIFIED`
- **Analisis Bukti Kode:**
  1. **Vendor Outstanding Report ([VendorOutstandingReportDeliveryService.php:336-349](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php#L336-L349)):**
     - Log baru selalu menyimpan `sender_email` (`eims-notification@rapidinfrastruktur.com`) dan `sender_name` (`EIMS Notification`) di `attachment_meta`.
     - Jika ada *legacy queued draft* yang sudah sempat menyimpan `graph_message_id` (draft di mailbox Mia) sebelum migrasi tanpa `attachment_meta['sender_email']`, logika fallback baris 342–345 secara eksplisit memakai `$this->graphMailService->getHoMailbox()` (`mia@rapidinfrastruktur.com`) agar proses retry / Sent Items reconciliation tetap mencari di mailbox yang benar.
     - **Catatan Risiko:** Jika di production terdapat `NotificationDeliveryLog` lama berstatus `queued` yang *belum* memiliki `graph_message_id` dan *belum* memiliki `attachment_meta['sender_email']`, saat diproses oleh kode baru log tersebut akan masuk ke cabang `else` (baris 346–349) dan dikirim melalui `eims-notification@rapidinfrastruktur.com` — perilaku ini aman dan memang diinginkan.
  2. **6 Laravel Notifications HR (`ShouldQueue`):**
     - Tidak menyimpan `MicrosoftGraphMailService` pada constructor/properti, sehingga tidak ada `client_secret` yang terserialisasi di tabel `jobs`. Job lama di tabel `jobs` (yang hanya menyimpan referensi model `LeaveRequest`, `Spd`, `SpdReport`) kompatibel dengan perubahan `toMail()` dan akan otomatis memakai `eims-notification@rapidinfrastruktur.com` setelah worker memuat kode terbaru.

---

## 16. Production Operational Readiness

| Komponen | Status Source Code Lokal | Status Runtime Production | Keterangan |
|---|---|---|---|
| **Code Deployment & Git Alignment** | `VERIFIED` (Uncommitted) | `NOT VERIFIED` | Kode lokal belum di-commit; tidak ada akses SSH untuk cek server Hostinger. |
| **Laravel Queue Config** | `VERIFIED` (`retry_after=90` < `timeout=120`) | `NOT VERIFIED` | `.env` production (`QUEUE_CONNECTION`) belum dapat dibaca. |
| **Queue Worker Operational** | N/A | `NOT VERIFIED` | Status worker aktif/cron worker Hostinger tidak dapat diperiksa. |
| **Scheduler & Hostinger Cron** | `RISK IDENTIFIED` (Command VOR belum ada) | `NOT VERIFIED` | `routes/console.php` baru menjadwalkan `travel:poll-inbound`. |
| **Microsoft Graph & Mailboxes** | `VERIFIED` (7 internal + Mia vendor) | `NOT VERIFIED` | Izin M365 Entra ID untuk `eims-notification@...` & `.env` prod belum terverifikasi. |
| **DomPDF Readiness** | `VERIFIED` (`^3.1` / `v3.1.6`) | `NOT VERIFIED` | Ekstensi PHP & `memory_limit` pada PHP 8.5.13 Hostinger belum terverifikasi. |
| **Notification Setting & DB** | `VERIFIED` (4 tabel & model lengkap) | `NOT VERIFIED` | Tabel DB, permission, & recipient production belum dapat di-SELECT. |
| **Pending / Failed Jobs & Legacy Queue** | `VERIFIED` (Fallback Mia aman) | `NOT VERIFIED` | Isi tabel `jobs`, `failed_jobs`, & `notification_delivery_logs` prod belum diperiksa. |

---

## 17. Findings & Risk Assessment

1. **`NOT VERIFIED` — Tidak Ada Akses Server/DB Production Hostinger:** Seluruh pemeriksaan runtime server (`git log`, `.env`, proses worker, cron Hostinger, tabel DB MySQL) tidak dapat dijalankan dari lingkungan lokal ini.
2. **`RISK IDENTIFIED` (Tinggi) — Kode Phase 5.5.5.5.10 Belum Di-Commit ke Git:** Seluruh perubahan mailbox separation masih berstatus uncommitted di working tree lokal.
3. **`RISK IDENTIFIED` (Tinggi) — Scheduler Vendor Outstanding Report Belum Terdaftar di `routes/console.php`:** Pengiriman otomatis terjadwal tidak akan berjalan meskipun jadwal diatur di UI Notification Setting, karena belum ada command scheduler yang membaca `notification_schedules.next_run_at`.
4. **`RISK IDENTIFIED` (Sedang) — Ketidaksesuaian `DB_QUEUE_RETRY_AFTER` (90s) vs `$timeout` Job (120s):** Berpotensi menyebabkan double-pickup pada driver `database` jika render DomPDF + Graph API melebihi 90 detik.
5. **`RISK IDENTIFIED` (Sedang) — Ketergantungan Izin Cloud M365:** Mailbox `eims-notification@rapidinfrastruktur.com` membutuhkan izin `Mail.Send` & `Mail.ReadWrite` (serta Application Access Policy Exchange Online jika dibatasi) sebelum pengiriman email riil diuji.

---

## 18. Recommended Next Actions

1. **Verifikasi Akses & Kondisi Server Hostinger (Read-Only oleh Admin/SSH):**
   - Periksa path deployment, versi kode aktual, `.env` (`APP_ENV`, `QUEUE_CONNECTION`, `DB_QUEUE_RETRY_AFTER`, `MAIL_MAILER`, keberadaan `MAIL_TENANT_ID`/`CLIENT_ID`/`CLIENT_SECRET`), status proses worker, cron Hostinger, migrasi `2026_11_26_000026`, serta query `SELECT`-only pada `jobs`, `failed_jobs`, `notification_settings`, `notification_recipients`, dan `notification_delivery_logs`.
2. **Keputusan Pengguna Terkait Commit & Deployment:**
   - Lakukan commit & deployment kode yang telah teruji (Phase 5.5.5.5.9–5.5.5.5.10) apabila server production belum memuat perubahan tersebut, diikuti `php artisan queue:restart` pada proses deploy yang disetujui.
3. **Penyesuaian Konfigurasi & Implementasi Lanjutan (Jika Disetujui):**
   - Pertimbangkan menyetel `DB_QUEUE_RETRY_AFTER=150` (atau lebih besar dari `$timeout = 120`) pada `.env` production.
   - Implementasikan Artisan command + entri `Schedule::command(...)` di `routes/console.php` pada fase terpisah jika fitur *scheduled* Vendor Outstanding Report akan diaktifkan di production.

---

## 19. Conclusion — Production Readiness Classification

### **Klasifikasi: `INSUFFICIENT EVIDENCE`**

Berdasarkan bukti audit yang terkumpul:
- **Sisi Source Code Lokal:** Arsitektur pemisahan mailbox (`eims-notification@rapidinfrastruktur.com` untuk 7 caller internal dan `mia@rapidinfrastruktur.com` untuk seluruh komunikasi vendor termasuk `sendInboundThreadNotification()`) serta proteksi legacy draft telah terverifikasi dengan baik.
- **Sisi Lingkungan Production Hostinger:** Tidak dapat dinyatakan `READY` karena komponen kritis di server production (keselarasan kode yang ter-deploy, `.env` production, status queue worker, cron Hostinger, izin M365 pada mailbox baru, dan isi tabel `jobs`/`failed_jobs`/`notification_*`) berstatus **`NOT VERIFIED`** akibat ketiadaan akses server, ditambah temuan bahwa kode lokal belum di-commit dan scheduler command Vendor Outstanding Report belum terdaftar di `routes/console.php`.

---

## 20. Audit Evidence & Verification Notes

- **Perintah Verifikasi Read-Only yang Dijalankan pada Sesi Ini:**
  - `git branch --show-current; git rev-parse HEAD; git log -1 --oneline` -> `main`, `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`
  - `git status --short` -> memverifikasi kondisi working tree lokal tetap utuh tanpa modifikasi.
  - `php -v; php artisan --version` -> `PHP 8.5.10`, `Laravel Framework 13.33.0`.
  - `curl.exe -sI --max-time 10 https://eims.rapidinfrastruktur.com` -> `HTTP/1.1 302 Found`, `platform: hostinger`, `panel: hpanel`, `X-Powered-By: PHP/8.5.13`.
  - `curl.exe -sI --max-time 10 https://eims.rapidinfrastruktur.com/up` -> `HTTP/1.1 200 OK`.
  - Pemeriksaan file konfigurasi & source code: `composer.json`, `composer.lock`, `config/queue.php`, `config/services.php`, `config/mail.php`, `bootstrap/app.php`, `routes/console.php`, `app/Providers/AppServiceProvider.php`, `app/Services/Notification/VendorOutstandingReportDeliveryService.php`, `app/Services/Notification/NotificationScheduleCalculator.php`, `app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php`, `app/Services/Travel/MicrosoftGraphMailService.php`, `app/Notifications/*.php`, `database/migrations/0001_01_01_000002_create_jobs_table.php`, `database/migrations/2026_11_26_000026_create_notification_settings_tables.php`.
- **Jaminan Non-Regression:** Tidak ada file kode, test, konfigurasi, `.env`, database, queue worker, maupun cron job yang diubah selama audit ini.
