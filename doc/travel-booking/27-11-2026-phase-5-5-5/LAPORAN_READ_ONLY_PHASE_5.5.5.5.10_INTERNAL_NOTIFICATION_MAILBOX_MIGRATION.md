# LAPORAN INVESTIGASI TEKNIS READ-ONLY — PHASE 5.5.5.5.10
## Internal Notification Mailbox Migration (Tahap 1: Technical Audit)

**Proyek:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Fase:** Phase 5.5.5.5.10 (Tahap 1 – Read-Only Technical Investigation)  
**Branch Aktif:** `main`  
**Tanggal Investigasi:** 27 November 2026  
**Sifat Pekerjaan:** **100% READ-ONLY** (Tidak ada perubahan kode produksi, konfigurasi `.env`, database, migration, seeder, maupun pengiriman email riil)

---

## 1. Executive Summary

Audit teknis menyeluruh terhadap seluruh mekanisme pengiriman email pada kode sumber aktual EIMS menunjukkan bahwa aplikasi saat ini mengoperasikan **dua jalur transportasi Microsoft Graph yang berbeda** dengan **tiga sumber penentu alamat pengirim (*sender*)**:

1. **Jalur 1 — Custom REST Client (`App\Services\Travel\MicrosoftGraphMailService`)**:
   - Digunakan oleh seluruh alur komunikasi vendor Travel Management (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, `pollActiveInquiries`, `sendInboundThreadNotification`) **serta** pengiriman laporan internal `VendorOutstandingReportDeliveryService` (`sendNotificationEmailWithAttachment`).
   - Saat ini, seluruh komunikasi vendor telah menggunakan `mia@rapidinfrastruktur.com` melalui `getHoMailbox()`.
   - Namun, `VendorOutstandingReportDeliveryService::processDeliveryLog()` memanggil `sendNotificationEmailWithAttachment()` tanpa mengirimkan parameter `sender_email` dan `sender_name`, sehingga masih jatuh ke *default fallback* `getHoMailbox()` (`mia@rapidinfrastruktur.com`).

2. **Jalur 2 — Laravel Notification + Symfony Microsoft Graph Mailer (`symfony/microsoft-graph-mailer`)**:
   - Digunakan oleh **6 kelas Laravel Notification** untuk modul HR Leave (`LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `LeaveApprovedHrNotification`, `LeaveRejectedEmployeeNotification`), SPD (`SpdApprovalResultNotification`), dan SPD Report (`SpdReportNotification`).
   - Keenam kelas tersebut mengimplementasikan `ShouldQueue`, tidak memanggil `->from(...)` pada `MailMessage`, dan bergantung sepenuhnya pada konfigurasi global `config('mail.from.address')` (`MAIL_FROM_ADDRESS=it@rapidinfrastruktur.com` pada `.env` lokal saat ini, atau `hello@example.com` jika variabel `.env` kosong).
   - Di balik layar, `Symfony\Component\Mailer\Bridge\MicrosoftGraph\Transport\MicrosoftGraphApiTransport` memanggil endpoint `POST https://graph.microsoft.com/v1.0/users/{envelopeSender}/sendMail`, di mana `{envelopeSender}` diambil dari `DelayedEnvelope::getSender()` (prioritas header MIME: `Sender` -> `Return-Path` -> `From`).

3. **Kesiapan Fondasi Phase 5.5.5.5.9**:
   - Konfigurasi `services.notification.mailbox` (`eims-notification@rapidinfrastruktur.com`) dan `services.notification.sender_name` (`EIMS Notification`), beserta resolver `getNotificationMailbox()` dan `getNotificationSenderName()`, **sudah tersedia dan teruji unit**, namun **belum dipanggil oleh satu pun caller produksi**.

4. **Kesimpulan Kelayakan Migrasi**:
   - Pemindahan seluruh notifikasi internal ke `eims-notification@rapidinfrastruktur.com` dapat dilakukan secara **bedah presisi (*surgical per-caller override*) hanya pada 7 file kelas aplikasi** (1 Delivery Service + 6 Notification classes) **tanpa mengubah `MAIL_FROM_ADDRESS` global di `.env` maupun `config/mail.php`**, dan **tanpa menyentuh satu pun caller komunikasi vendor**.
   - Satu mekanisme khusus pada modul Travel—yaitu `MicrosoftGraphMailService::sendInboundThreadNotification()`—wajib **tetap menggunakan `mia@rapidinfrastruktur.com`** karena bekerja sebagai *self-reply* di dalam *Outlook conversation thread* milik inbox Mia (`POST /users/mia@.../messages/{vendorMessageId}/reply`).

---

## 2. Inventory Seluruh Caller Email Internal

Berdasarkan pemindaian menyeluruh terhadap direktori `app/`, `routes/`, dan `config/`, berikut adalah **seluruh** mekanisme pengiriman email internal yang ada di EIMS saat ini:

### 2.1. Travel Finance — Vendor Outstanding Report
- **Entry Point Controller (Manual):** `App\Http\Controllers\Travel\VendorOutstandingReportController::sendEmail()` ([VendorOutstandingReportController.php:90-163](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/VendorOutstandingReportController.php#L90-L163))
- **Entry Point Terjadwal (Fondasi Service):** `VendorOutstandingReportDeliveryService::createDeliveryRequest(triggerType: 'scheduled', ...)` *(Catatan fakta: command scheduler otomatis untuk laporan ini belum terdaftar di `routes/console.php`; saat ini baru `travel:poll-inbound` yang terjadwal).*
- **Queue Job:** `App\Jobs\Travel\SendVendorOutstandingReportEmailJob` ([SendVendorOutstandingReportEmailJob.php:16-84](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php#L16-L84)) — `ShouldQueue`, `ShouldBeUnique`, `$tries = 3`, `$timeout = 120`, `$backoff = [15, 60, 180]`, `$uniqueFor = 600`.
- **Service Pengirim:** `App\Services\Notification\VendorOutstandingReportDeliveryService::processDeliveryLog()` ([VendorOutstandingReportDeliveryService.php:212-421](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php#L212-L421)) memanggil `$this->graphMailService->sendNotificationEmailWithAttachment([...])` pada baris 331–356.
- **Transport:** `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()` (REST HTTP langsung ke Microsoft Graph API: *Draft-to-Send* + *Sent Items Reconciliation*).
- **Lampiran:** PDF A4 Landscape (`vendor-outstanding-report-YYYYmmdd-HHMMSS.pdf`) hasil render in-memory DomPDF.

### 2.2. HR — Leave Notification (4 Kelas Notification)
Seluruh notifikasi cuti menggunakan Laravel Notification (`implements ShouldQueue`, channel `['mail']`), didorong ke antrean database (`QUEUE_CONNECTION=database`) melalui job bawaan `Illuminate\Notifications\SendQueuedNotifications`, dan dikirim melalui mailer default `graph` (`MicrosoftGraphApiTransport`):

1. **Pengajuan Cuti Baru ke Manager (`LeaveSubmittedNotification`)**
   - **Class:** `App\Notifications\LeaveSubmittedNotification::toMail()` ([LeaveSubmittedNotification.php:28-145](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveSubmittedNotification.php#L28-L145))
   - **Caller:** `App\Http\Controllers\HR\LeaveRequestController::store()` baris 164 (`$managerUser->notify(...)`).
   - **Penerima:** User Manager (`User::routeNotificationForMail()`).
   - **Lampiran:** `leave-request-{id}.pdf` (DomPDF) + tombol signed URL Approve/Reject.

2. **Persetujuan Cuti ke Karyawan Pemohon (`LeaveApprovedEmployeeNotification`)**
   - **Class:** `App\Notifications\LeaveApprovedEmployeeNotification::toMail()` ([LeaveApprovedEmployeeNotification.php:26-99](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedEmployeeNotification.php#L26-L99))
   - **Caller:**
     - `LeaveRequestController::managerApprove()` baris 353–356 (`Notification::route('mail', $employeeRequester->email)->notify(...)`)
     - `LeaveRequestController::managerApproveFromEmail()` baris 402–405 (`Notification::route('mail', $employeeRequester->email)->notify(...)`)
   - **Penerima:** Email karyawan pemohon (`AnonymousNotifiable`).
   - **Lampiran:** `leave-request-{id}-approved.pdf` (DomPDF).

3. **Tembusan Monitoring Persetujuan Cuti ke HR (`LeaveApprovedHrNotification`)**
   - **Class:** `App\Notifications\LeaveApprovedHrNotification::toMail()` ([LeaveApprovedHrNotification.php:26-103](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedHrNotification.php#L26-L103))
   - **Caller:**
     - `LeaveRequestController::managerApprove()` baris 359–362 (`Notification::route('mail', 'iwan.krisnawan@rapidinfrastruktur.com')->notify(...)`)
     - `LeaveRequestController::managerApproveFromEmail()` baris 408–411 (`Notification::route('mail', 'iwan.krisnawan@rapidinfrastruktur.com')->notify(...)`)
   - **Penerima:** `iwan.krisnawan@rapidinfrastruktur.com`.
   - **Lampiran:** `leave-request-{id}-approved.pdf` (DomPDF).

4. **Penolakan Cuti ke Karyawan Pemohon (`LeaveRejectedEmployeeNotification`)**
   - **Class:** `App\Notifications\LeaveRejectedEmployeeNotification::toMail()` ([LeaveRejectedEmployeeNotification.php:26-106](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveRejectedEmployeeNotification.php#L26-L106))
   - **Caller:** `LeaveRequestController::managerReject()` baris 459–462 (`Notification::route('mail', $employeeRequester->email)->notify(...)`).
   - **Penerima:** Email karyawan pemohon.
   - **Lampiran:** `leave-request-{id}-rejected.pdf` (DomPDF).

### 2.3. HR — SPD Notification (`SpdApprovalResultNotification`)
- **Class:** `App\Notifications\SpdApprovalResultNotification::toMail()` ([SpdApprovalResultNotification.php:40-134](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php#L40-L134)) — `implements ShouldQueue`, channel `['mail']`, menggunakan Blade view `emails.spd-approval` dan melampirkan `spd-{id}.pdf` (DomPDF).
- **5 Titik Pemanggilan (Callers):**
  1. `App\Http\Controllers\HR\SpdController::store()` ([SpdController.php:478-485](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdController.php#L478-L485)) — Permintaan approval tahap Manager (`$managerUser->notify(..., 'approved', 'manager', 'request')`).
  2. `App\Http\Controllers\HR\SpdApprovalController::approve()` ([SpdApprovalController.php:251-258](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php#L251-L258)) — Permintaan approval tahap Cost Control setelah disetujui Manager (`$costControlUser->notify(..., 'approved', 'cost_control', 'request')`).
  3. `App\Http\Controllers\HR\SpdApprovalController::approve()` ([SpdApprovalController.php:308-328](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php#L308-L328)) — Hasil final *Approved* oleh Cost Control ke pembuat SPD (`$hrUser`) dan pelaku perjalanan (`$employeeUser`, dicegah duplikat bila akun sama).
  4. `App\Http\Controllers\HR\SpdApprovalController::reject()` ([SpdApprovalController.php:420-426](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php#L420-L426)) — Hasil *Rejected* oleh Manager ke `$hrUser`.
  5. `App\Http\Controllers\HR\SpdApprovalController::reject()` ([SpdApprovalController.php:479-485](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php#L479-L485)) — Hasil *Rejected* oleh Cost Control ke `$hrUser`.

### 2.4. HR — SPD Report Approval Notification (`SpdReportNotification`)
- **Class:** `App\Notifications\SpdReportNotification::toMail()` ([SpdReportNotification.php:35-128](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdReportNotification.php#L35-L128)) — `implements ShouldQueue`, channel `['mail']`, menggunakan Blade view `emails.spd-report`, melampirkan `spd-report-{id}.pdf` (DomPDF) serta berkas bukti pengeluaran opsional (`expense_evidence` dari disk `public`).
- **3 Titik Pemanggilan (Callers):**
  1. `App\Http\Controllers\HR\SpdReportController::store()` ([SpdReportController.php:486-491](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdReportController.php#L486-L491)) — Permintaan approval laporan SPD ke Manager (`$managerUser->notify(..., 'request')`).
  2. `App\Http\Controllers\HR\SpdReportApprovalController::approve()` ([SpdReportApprovalController.php:232-244](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdReportApprovalController.php#L232-L244)) — Hasil *Approved* ke karyawan pelapor (`$employeeUser`) dan pembuat SPD (`$hrUser`, dicegah duplikat bila akun sama).
  3. `App\Http\Controllers\HR\SpdReportApprovalController::reject()` ([SpdReportApprovalController.php:315-317](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdReportApprovalController.php#L315-L317)) — Hasil *Rejected* ke karyawan pelapor (`$employeeUser`).

### 2.5. Modul Lain yang Telah Diperiksa (Terverifikasi Tidak Mengirim Email)
- **Autentikasi & Manajemen User (`AuthController`, `Admin\UserController`):** Login berbasis `username` dan reset password manual oleh Admin (`must_change_password`), tidak mengirim email reset password atau verifikasi.
- **Digital Business Card (`EmployeeBusinessCardController`, `PublicBusinessCardController`):** Tidak mengirim email.
- **Observer & Sinkronisasi SPD (`SpdObserver`, `SyncApprovedSpdToTravelJob`):** Hanya menyinkronkan record database `spds` ke `travel_requests`.
- **`routes/web.php` baris 18 (`use Illuminate\Support\Facades\Mail;`):** Hanya *unused import*, tidak ada pemanggilan `Mail::` di route.

---

## 3. Inventory Seluruh Caller Email Vendor (Wajib Tetap di Mailbox Mia)

Seluruh komunikasi eksternal ke vendor travel dan pengelolaan thread balasan vendor dikelola secara terpusat melalui `MicrosoftGraphMailService` dan **tidak boleh dipindahkan** ke mailbox notifikasi internal:

1. **Travel Inquiry Outbound (Pembuatan & Kirim Ulang):**
   - `TravelInquiryController::create()` ([TravelInquiryController.php:101](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelInquiryController.php#L101)) — Menampilkan pratinjau `$hoSenderEmail = $graphService->getHoMailbox()`.
   - `TravelInquiryController::store()` ([TravelInquiryController.php:185,271,318](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelInquiryController.php#L185)) — Menyimpan `sender_email = $graphService->getHoMailbox()` (`mia@rapidinfrastruktur.com`) ke `travel_inquiries` dan mendispatch `SendTravelInquiryEmailJob`.
   - `TravelInquiryController::resend()` ([TravelInquiryController.php:384-398](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelInquiryController.php#L384-L398)) — Memperbarui `sender_email = $graphService->getHoMailbox()` dan mendispatch `SendTravelInquiryEmailJob(..., forceResend: true)`.
   - `SendTravelInquiryEmailJob::handle()` ([SendTravelInquiryEmailJob.php:97-108](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SendTravelInquiryEmailJob.php#L97-L108)) — Memanggil `$graphService->sendInquiry($inquiry, $this->forceResend)`; khusus saat `app()->environment('testing')`, juga memanggil `Mail::to(...)->send(new TravelInquiryMail(...))` untuk kompatibilitas `Mail::fake()`.
   - `MicrosoftGraphMailService::sendInquiry()` ([MicrosoftGraphMailService.php:301-601](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L301-L601)) — Mengirim email ke PIC kategori vendor dari `$this->getHoMailbox()` (`mia@rapidinfrastruktur.com`) via *Draft-to-Send* (`/users/mia@.../messages` + `/send`) dan *Sent Items Reconciliation*, serta mencatat ke `vendor_email_messages`.

2. **Travel Revision Outbound (Permintaan Revisi Penawaran):**
   - `TravelInquiryController::revision()` ([TravelInquiryController.php:450-472](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelInquiryController.php#L450-L472)) -> memanggil `$graphService->sendRevision(...)` secara sinkron.
   - `MicrosoftGraphMailService::sendRevision()` ([MicrosoftGraphMailService.php:606-698](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L606-L698)) — Mengirim balasan revisi ke vendor dalam `conversationId` yang sama menggunakan `$this->getHoMailbox()` (`POST /v1.0/users/mia@rapidinfrastruktur.com/sendMail`).

3. **Final Booking Confirmation Outbound:**
   - `TravelBookingController::sendFinalConfirmation()` ([TravelBookingController.php:429-452](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelBookingController.php#L429-L452)) -> memanggil `$graphService->sendFinalBookingConfirmation(...)` secara sinkron.
   - `MicrosoftGraphMailService::sendFinalBookingConfirmation()` ([MicrosoftGraphMailService.php:703-982](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L703-L982)) — Mengirim konfirmasi final booking dari `$this->getHoMailbox()` (`mia@rapidinfrastruktur.com`) via *Draft-to-Send* + *Sent Items Reconciliation*.

4. **Inbound Vendor Polling & Attachment Retrieval:**
   - `PollTravelInboundEmailsCommand` (`travel:poll-inbound`, dijadwalkan setiap 5 menit di `routes/console.php:12-15`) & `TravelInquiryController::pollReplies()` ([TravelInquiryController.php:421-445](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelInquiryController.php#L421-L445)).
   - `MicrosoftGraphMailService::pollActiveInquiries()` ([MicrosoftGraphMailService.php:1385-1801](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L1385-L1801)) — Memeriksa `/v1.0/users/{senderMailbox}/mailFolders/inbox/messages` (di mana `senderMailbox` adalah `mia@rapidinfrastruktur.com`) dan mengunduh lampiran tiket/penawaran ke private storage.

5. **Pengecualian Teknis Penting — Inbound Thread Self-Reply (`sendInboundThreadNotification`):**
   - `MicrosoftGraphMailService::sendInboundThreadNotification()` ([MicrosoftGraphMailService.php:1263-1372](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L1263-L1372)) dipanggil oleh `pollActiveInquiries()` baris 1785 ketika balasan vendor cocok (*matched*).
   - Meskipun berisi kartu tombol aksi internal untuk operator HR/GA HO (Mia), method ini mengeksekusi Graph action `POST /v1.0/users/{senderMailbox}/messages/{vendorMessageId}/reply` (dengan `toRecipients` dikunci hanya ke `mia@rapidinfrastruktur.com`, `cc = []`, `bcc = []`).
   - **Wajib tetap di `mia@rapidinfrastruktur.com`:** `{vendorMessageId}` adalah ID pesan di dalam mailbox `mia@rapidinfrastruktur.com`. Jika dipanggil menggunakan endpoint `/users/eims-notification@rapidinfrastruktur.com/messages/{vendorMessageId}/reply`, Microsoft Graph akan menolak dengan `404 ErrorItemNotFound` dan merusak penyatuan *conversation thread* di Outlook Mia.

---

## 4. Pemetaan Sender Mailbox Aktual vs Target Sender

Tabel berikut memetakan fakta yang telah diverifikasi langsung dari kode sumber dan konfigurasi lokal (`.env`, `config/services.php`, `config/mail.php`):

| Modul | File/Class/Method | Sender Saat Ini | Target Sender | Mekanisme |
|---|---|---|---|---|
| **Travel Finance (Internal Report)** | `VendorOutstandingReportDeliveryService::processDeliveryLog()` -> `SendVendorOutstandingReportEmailJob` | `mia@rapidinfrastruktur.com` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`) *(fallback `getHoMailbox()` karena `sender_email` belum dikirim di `$payload`)* | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()` (REST Graph Draft + `/send` + Sent Items Reconciliation, Queued) |
| **HR Leave (Internal Approval Request)** | `LeaveSubmittedNotification::toMail()` (dipanggil `LeaveRequestController::store()`) | `it@rapidinfrastruktur.com` (`EIMS Notification`) *(dari global `MAIL_FROM_ADDRESS` di `.env`; default kode `hello@example.com`)* | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | Laravel Notification (`ShouldQueue`) -> Laravel Mail (`graph`) -> Symfony `MicrosoftGraphApiTransport` (`POST /users/{sender}/sendMail`) |
| **HR Leave (Internal Approval Result - Employee)** | `LeaveApprovedEmployeeNotification::toMail()` (dipanggil `managerApprove` & `managerApproveFromEmail`) | `it@rapidinfrastruktur.com` (`EIMS Notification`) *(global `MAIL_FROM_ADDRESS`)* | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | Laravel Notification (`ShouldQueue`) -> Laravel Mail (`graph`) -> Symfony `MicrosoftGraphApiTransport` (`POST /users/{sender}/sendMail`) |
| **HR Leave (Internal HR Monitoring)** | `LeaveApprovedHrNotification::toMail()` (dipanggil `managerApprove` & `managerApproveFromEmail`) | `it@rapidinfrastruktur.com` (`EIMS Notification`) *(global `MAIL_FROM_ADDRESS`)* | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | Laravel Notification (`ShouldQueue`) -> Laravel Mail (`graph`) -> Symfony `MicrosoftGraphApiTransport` (`POST /users/{sender}/sendMail`) |
| **HR Leave (Internal Rejection Result)** | `LeaveRejectedEmployeeNotification::toMail()` (dipanggil `managerReject`) | `it@rapidinfrastruktur.com` (`EIMS Notification`) *(global `MAIL_FROM_ADDRESS`)* | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | Laravel Notification (`ShouldQueue`) -> Laravel Mail (`graph`) -> Symfony `MicrosoftGraphApiTransport` (`POST /users/{sender}/sendMail`) |
| **HR SPD (Internal Approval Request & Result)** | `SpdApprovalResultNotification::toMail()` (dipanggil `SpdController::store`, `SpdApprovalController::approve` & `reject`) | `it@rapidinfrastruktur.com` (`EIMS Notification`) *(global `MAIL_FROM_ADDRESS`)* | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | Laravel Notification (`ShouldQueue`) -> Laravel Mail (`graph`) -> Symfony `MicrosoftGraphApiTransport` (`POST /users/{sender}/sendMail`) |
| **HR SPD Report (Internal Approval Request & Result)** | `SpdReportNotification::toMail()` (dipanggil `SpdReportController::store`, `SpdReportApprovalController::approve` & `reject`) | `it@rapidinfrastruktur.com` (`EIMS Notification`) *(global `MAIL_FROM_ADDRESS`)* | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | Laravel Notification (`ShouldQueue`) -> Laravel Mail (`graph`) -> Symfony `MicrosoftGraphApiTransport` (`POST /users/{sender}/sendMail`) |
| **Travel Vendor Inquiry (External Vendor)** | `TravelInquiryController::store/resend` -> `SendTravelInquiryEmailJob` -> `MicrosoftGraphMailService::sendInquiry()` & `TravelInquiryMail` | `mia@rapidinfrastruktur.com` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`) | **TETAP** `mia@rapidinfrastruktur.com` *(Tidak diubah)* | `MicrosoftGraphMailService` (REST Graph Draft + `/send` + Sent Items Reconciliation, Queued) |
| **Travel Vendor Revision (External Vendor)** | `TravelInquiryController::revision()` -> `MicrosoftGraphMailService::sendRevision()` | `mia@rapidinfrastruktur.com` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`) | **TETAP** `mia@rapidinfrastruktur.com` *(Tidak diubah)* | `MicrosoftGraphMailService` (REST Graph `POST /users/{sender}/sendMail`, Sync) |
| **Travel Final Booking Confirmation (External Vendor)** | `TravelBookingController::sendFinalConfirmation()` -> `MicrosoftGraphMailService::sendFinalBookingConfirmation()` | `mia@rapidinfrastruktur.com` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`) | **TETAP** `mia@rapidinfrastruktur.com` *(Tidak diubah)* | `MicrosoftGraphMailService` (REST Graph Draft + `/send` + Sent Items Reconciliation, Sync) |
| **Travel Inbound Polling & Thread Self-Reply (Vendor Thread)** | `PollTravelInboundEmailsCommand` / `pollReplies` -> `MicrosoftGraphMailService::pollActiveInquiries()` & `sendInboundThreadNotification()` | `mia@rapidinfrastruktur.com` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`) | **TETAP** `mia@rapidinfrastruktur.com` *(Tidak diubah)* | `MicrosoftGraphMailService` (REST Graph `GET /inbox/messages` & `POST /messages/{id}/reply`) |

---

## 5. Audit Konfigurasi & Resolver Phase 5.5.5.5.9

Pemeriksaan aktual pada [config/services.php](file:///c:/Users/it/Documents/projects/eims/config/services.php#L44-L55) dan [MicrosoftGraphMailService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L27-L124) mengonfirmasi status masing-masing kunci konfigurasi dan helper:

1. **`services.notification.mailbox`**:
   - Didefinisikan di `config/services.php:52` -> `env('MAIL_NOTIFICATION_ADDRESS', 'eims-notification@rapidinfrastruktur.com')`.
   - Status pemakaian: **Hanya dibaca oleh `MicrosoftGraphMailService::getNotificationMailbox()`**. Belum digunakan di `.env` lokal sehingga otomatis memakai nilai default `eims-notification@rapidinfrastruktur.com`.
2. **`services.notification.sender_name`**:
   - Didefinisikan di `config/services.php:53` -> `env('MAIL_NOTIFICATION_NAME', 'EIMS Notification')`.
   - Status pemakaian: **Hanya dibaca oleh `MicrosoftGraphMailService::getNotificationSenderName()`**.
3. **`services.travel.vendor_mailbox` & `services.travel.vendor_sender_name`**:
   - Didefinisikan di `config/services.php:45-46` -> `env('MAIL_VENDOR_ADDRESS', 'mia@rapidinfrastruktur.com')` dan `env('MAIL_VENDOR_NAME', 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia')`.
   - Status pemakaian: **Sudah aktif digunakan** oleh seluruh alur vendor melalui `getHoMailbox()` dan `getHoSenderName()`.
4. **`getNotificationMailbox()` & `getNotificationSenderName()`**:
   - Tersedia di `MicrosoftGraphMailService.php:111-124` lengkap dengan *safe fallback* ke konstanta `NOTIFICATION_OPERATIONAL_MAILBOX` / `NOTIFICATION_OPERATIONAL_NAME` apabila konfigurasi bernilai `null` atau string kosong.
   - Status pemakaian: **Baru dipanggil di `MailboxSeparationConfigurationTest.php`**, belum dipanggil oleh caller produksi mana pun.
5. **`getVendorMailbox()` & `getHoMailbox()`**:
   - `getVendorMailbox()` mendelegasikan ke `getHoMailbox()`. Keduanya mengembalikan `mia@rapidinfrastruktur.com` secara konsisten.
6. **`sendNotificationEmailWithAttachment(array $payload)`**:
   - Pada `MicrosoftGraphMailService.php:1901-1902`:
     ```php
     $senderEmail = trim((string) ($payload['sender_email'] ?? $this->getHoMailbox()));
     $senderName = trim((string) ($payload['sender_name'] ?? $this->getHoSenderName()));
     ```
   - Method ini **sudah mendukung override `sender_email` dan `sender_name` per panggilan**, sementara perilaku default saat parameter tersebut dikosongkan sengaja dipertahankan ke `getHoMailbox()` (dan diuji secara eksplisit pada `MailboxSeparationConfigurationTest.php:300-308`). Oleh karena itu, **jangan mengubah fallback internal `sendNotificationEmailWithAttachment()`**; cukup kirimkan `'sender_email'` dan `'sender_name'` secara eksplisit dari `VendorOutstandingReportDeliveryService`.

---

## 6. Analisis Mekanisme Microsoft Graph, Symfony Transport, & Queue

### 6.1. Bagaimana `MailMessage::from()` Mengendalikan Endpoint Microsoft Graph pada Laravel Notification
Fakta teknis yang telah diverifikasi langsung dari kode vendor terinstal:
1. `Illuminate\Mail\Mailer::createMessage()` ([Mailer.php:562-564](file:///c:/Users/it/Documents/projects/eims/vendor/laravel/framework/src/Illuminate/Mail/Mailer.php#L562-L564)) mula-mula menyetel `From` default dari `config('mail.from')`.
2. Saat Notification mengeksekusi `toMail()`, `Illuminate\Notifications\Channels\MailChannel::addSender()` ([MailChannel.php:238-243](file:///c:/Users/it/Documents/projects/eims/vendor/laravel/framework/src/Illuminate/Notifications/Channels/MailChannel.php#L238-L243)) memanggil `$mailMessage->from($message->from[0], $message->from[1])` apabila `$message->from` diisi.
3. `Symfony\Component\Mime\Email::from()` ([Email.php:121-128](file:///c:/Users/it/Documents/projects/eims/vendor/symfony/mime/Email.php#L121-L128)) memanggil `setListAddressHeaderBody('From', $addresses)` yang **menimpa penuh** header `From` sebelumnya.
4. `Mailer::sendSymfonyMessage()` membentuk `Envelope::create($message)` (`DelayedEnvelope`). Pada [DelayedEnvelope.php:83-95](file:///c:/Users/it/Documents/projects/eims/vendor/symfony/mailer/DelayedEnvelope.php#L83-L95), `getSenderFromHeaders()` membaca urutan prioritas:
   - Header `Sender` (`$email->sender(...)`)
   - Header `Return-Path`
   - Header `From` (`$email->from(...)`)
5. `Symfony\Component\Mailer\Bridge\MicrosoftGraph\Transport\MicrosoftGraphApiTransport::doSendApi()` ([MicrosoftGraphApiTransport.php:53-87](file:///c:/Users/it/Documents/projects/eims/vendor/symfony/microsoft-graph-mailer/Transport/MicrosoftGraphApiTransport.php#L53-L87)) membangun URL dari `$envelope->getSender()->getAddress()`:
   ```
   POST https://graph.microsoft.com/v1.0/users/{envelopeSender}/sendMail
   ```
   dan mengisi payload JSON `message.sender` dari `$envelope->getSender()` serta `message.from` dari `$email->getFrom()[0]`.
6. **Kesimpulan Teknis Penting:** Dengan menyetel **keduanya** pada `MailMessage`—yaitu `->from($senderEmail, $senderName)` **dan** `->withSymfonyMessage(fn (\Symfony\Component\Mime\Email $email) => $email->sender(new \Symfony\Component\Mime\Address($senderEmail, $senderName)))` (pola yang sama persis dengan `TravelInquiryMail.php:67-71`)—kita menjamin 100% bahwa baik URL endpoint Graph (`/users/eims-notification@rapidinfrastruktur.com/sendMail`), `message.sender`, maupun `message.from` selalu menggunakan `eims-notification@rapidinfrastruktur.com` terlepas dari nilai `MAIL_FROM_ADDRESS` atau `Return-Path` global!

### 6.2. Keamanan Serialisasi Queue pada Laravel Notification (`ShouldQueue`)
- `MicrosoftGraphMailService` menyimpan `$tenantId`, `$clientId`, dan **`$clientSecret`** sebagai properti objek ([MicrosoftGraphMailService.php:44-54](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L44-L54)).
- **Larangan Arsitektur:** **JANGAN** menginjeksi `MicrosoftGraphMailService` ke dalam constructor kelas `Notification` yang mengimplementasikan `ShouldQueue`. Jika disimpan sebagai properti pada `Notification`, Laravel akan ikut men-serialize `$clientSecret` dalam bentuk teks jelas (*plaintext*) ke kolom `payload` tabel `jobs` di database, sekaligus berisiko merusak deserialisasi job yang sudah mengantre sebelum deployment!
- **Pola Aman:** Panggil `app(MicrosoftGraphMailService::class)->getNotificationMailbox()` dan `getNotificationSenderName()` **hanya di dalam method `toMail()`** (yang dieksekusi pada saat worker memproses job, bukan saat serialisasi).

### 6.3. Rekonsiliasi Sent Items, Graph Message ID, Status HTTP 202, & Risiko In-Flight Delivery
1. **Vendor Outstanding Report (`MicrosoftGraphMailService::sendNotificationEmailWithAttachment`):**
   - Membuat draft via `POST /v1.0/users/{senderEmail}/messages` (HTTP `201`), menyimpan `graph_message_id` (`draftId`) dan `internet_message_id` ke `notification_delivery_logs` melalui callback `on_draft_created`, lalu mengirim via `POST /v1.0/users/{senderEmail}/messages/{draftId}/send` (HTTP `202 Accepted`).
   - Status HTTP `202` dicatat secara jujur sebagai `status = 'accepted_by_graph'` dan `graph_status = 'accepted_by_graph_202'` (bukan *delivered to inbox*).
   - **Risiko In-Flight Retry Saat Pergantian Mailbox:**
     - Apabila terdapat record `NotificationDeliveryLog` yang sedang dalam status retry (`attempts >= 1`) dan sudah telanjur membuat `graph_message_id` (`draftId`) di mailbox lama (`mia@rapidinfrastruktur.com`) sesaat sebelum kode dimigrasikan, maka pada percobaan retry berikutnya, pemeriksaan `GET /users/eims-notification@.../messages/{draftId}` akan menghasilkan `404` dan pencarian di `Sent Items` milik `eims-notification` tidak akan menemukan pesan tersebut. Akibatnya, sistem akan melempar `AmbiguousGraphDeliveryException` (*fail-closed*, menghentikan retry otomatis tanpa mengirim duplikat, tetapi menandai log sebagai `ambiguous_delivery_state`).
   - **Mitigasi Presisi Tinggi:**
     - Simpan snapshot `'sender_email'` dan `'sender_name'` di dalam kolom JSON `attachment_meta` pada saat `VendorOutstandingReportDeliveryService::createDeliveryRequest()` membuat log baru.
     - Pada `processDeliveryLog()`, tentukan pengirim dengan aturan:
       1. Jika `!empty($metaConfig['sender_email'])`: gunakan snapshot `$metaConfig['sender_email']` (dan `$metaConfig['sender_name']`).
       2. Jika `sender_email` belum ada di `attachment_meta` **tetapi** `!empty($log->graph_message_id)` (artinya draft in-flight warisan sebelum migrasi): fallback ke `$this->graphMailService->getHoMailbox()` agar rekonsiliasi draft/Sent Items memeriksa mailbox tempat draft tersebut dibuat.
       3. Selain itu (log baru tanpa draft sebelumnya): gunakan `$this->graphMailService->getNotificationMailbox()`.
     - Simpan juga `'sender_email' => $graphResult['sender_email']` ke `$updatedAttachmentMeta` setelah Graph menerima pesan untuk keperluan jejak audit (*audit trail*).

2. **HR Leave & SPD Notifications (`MicrosoftGraphApiTransport`):**
   - Menggunakan endpoint sekali-jalan `POST /v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` yang langsung mengembalikan HTTP `202 Accepted` dengan body kosong (tanpa *Draft ID* dan tanpa *Sent Items Reconciliation*).
   - Job `SendQueuedNotifications` di tabel `jobs` hanya menyimpan referensi model (`LeaveRequest`, `Spd`, `SpdReport`) dan mengeksekusi `toMail()` saat worker berjalan. Dengan demikian, job notifikasi HR yang sedang mengantre di tabel `jobs` saat deployment **tidak memiliki state `draftId` di mailbox lama** dan akan langsung terkirim mulus menggunakan `eims-notification@rapidinfrastruktur.com`.

---

## 7. Daftar File yang Perlu Diubah & Rekomendasi Perubahan Minimal (Tahap Implementasi Mendatang)

Tidak diperlukan perubahan database migration, seeder, route, controller, Blade view, `.env`, maupun `config/mail.php`. Hanya **7 file produksi** (ditambah opsional 1 trait helper kecil bila diinginkan untuk DRY pada 6 Notification, atau langsung pada masing-masing kelas agar perubahan ekstra eksplisit) dan **file pengujian**:

### A. File Produksi (7 File)

1. **[app/Services/Notification/VendorOutstandingReportDeliveryService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php)**
   - Pada `createDeliveryRequest()` (baris 154–157 & 179–182): bekukan `'sender_email' => $this->graphMailService->getNotificationMailbox()` dan `'sender_name' => $this->graphMailService->getNotificationSenderName()` ke dalam `attachment_meta`.
   - Pada `processDeliveryLog()` (baris 330–364): resolusi `$senderEmail` dan `$senderName` dari `$metaConfig` (dengan fallback aman untuk legacy in-flight draft bila `$log->graph_message_id` sudah terisi tanpa `meta['sender_email']`, atau ke `getNotificationMailbox()` untuk pengiriman normal), teruskan `'sender_email'` dan `'sender_name'` ke `$this->graphMailService->sendNotificationEmailWithAttachment([...])`, dan catat `'sender_email' => $graphResult['sender_email']` pada `$updatedAttachmentMeta`.

2. **[app/Notifications/LeaveSubmittedNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveSubmittedNotification.php)**
   - Di dalam `toMail()`: ambil `$senderEmail = app(MicrosoftGraphMailService::class)->getNotificationMailbox()` dan `$senderName = app(MicrosoftGraphMailService::class)->getNotificationSenderName()`, lalu tambahkan `->from($senderEmail, $senderName)` serta `->withSymfonyMessage(fn (Email $email) => $email->sender(new Address($senderEmail, $senderName)))` pada `MailMessage`.

3. **[app/Notifications/LeaveApprovedEmployeeNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedEmployeeNotification.php)**
   - Perubahan minimal identik di dalam `toMail()`: set `->from($senderEmail, $senderName)` dan `->withSymfonyMessage(...)` menggunakan resolver `getNotificationMailbox()` / `getNotificationSenderName()`.

4. **[app/Notifications/LeaveApprovedHrNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedHrNotification.php)**
   - Perubahan minimal identik di dalam `toMail()`: set `->from($senderEmail, $senderName)` dan `->withSymfonyMessage(...)` menggunakan resolver `getNotificationMailbox()` / `getNotificationSenderName()`.

5. **[app/Notifications/LeaveRejectedEmployeeNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveRejectedEmployeeNotification.php)**
   - Perubahan minimal identik di dalam `toMail()`: set `->from($senderEmail, $senderName)` dan `->withSymfonyMessage(...)` menggunakan resolver `getNotificationMailbox()` / `getNotificationSenderName()`.

6. **[app/Notifications/SpdApprovalResultNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php)**
   - Perubahan minimal identik di dalam `toMail()`: set `->from($senderEmail, $senderName)` dan `->withSymfonyMessage(...)` menggunakan resolver `getNotificationMailbox()` / `getNotificationSenderName()`. *(Catatan non-regression: jangan menghapus atau mengubah logika PDF/signed URL yang sudah ada).*

7. **[app/Notifications/SpdReportNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdReportNotification.php)**
   - Perubahan minimal identik di dalam `toMail()`: set `->from($senderEmail, $senderName)` dan `->withSymfonyMessage(...)` menggunakan resolver `getNotificationMailbox()` / `getNotificationSenderName()`.

### B. File Pengujian (2 File Diperluas / Dibuat Baru)

1. **[tests/Feature/Notification/VendorOutstandingReportDeliveryEngineTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Notification/VendorOutstandingReportDeliveryEngineTest.php)**
   - Perketat assertion pada test pengiriman Graph agar memverifikasi URL endpoint mengandung `/v1.0/users/eims-notification@rapidinfrastruktur.com/messages`, payload `from.emailAddress.address` dan `sender.emailAddress.address` bernilai `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`), serta tambahkan test khusus rekonsiliasi legacy in-flight draft dan override konfigurasi `services.notification.mailbox`.

2. **File Test Baru: `tests/Feature/Notification/InternalNotificationMailboxMigrationTest.php`** *(Direkomendasikan)*
   - Mengingat saat ini **belum ada satu pun file test** di `tests/` yang menguji keenam kelas `Leave*Notification`, `SpdApprovalResultNotification`, dan `SpdReportNotification` (terverifikasi 0 hasil pencarian di `tests/`), buat 1 suite test terisolasi untuk memverifikasi seluruh 6 kelas notifikasi HR + non-regresi vendor mailbox.

---

## 8. Analisis Dampak dan Risiko Regresi

| Risiko | Tingkat Risiko | Penyebab Potensial | Mitigasi yang Direkomendasikan |
|---|---|---|---|
| **Perubahan tidak sengaja pada sender komunikasi vendor (`mia@...`)** | **Tinggi bila global, Nol bila per-caller** | Mengubah `getHoMailbox()` atau fallback default `sendNotificationEmailWithAttachment()`. | **Dilarang** mengubah `getHoMailbox()`, `config/mail.php`, atau `.env` global. Hanya lakukan override eksplisit pada 7 caller internal. |
| **Kerusakan `sendInboundThreadNotification()` pada polling balasan vendor** | **Tinggi bila salah klasifikasi** | Menganggap `sendInboundThreadNotification` sebagai notifikasi internal biasa lalu mengganti endpoint-nya ke `eims-notification@...`. | Biarkan `sendInboundThreadNotification()` tetap menggunakan `$this->getHoMailbox()` (`mia@rapidinfrastruktur.com`) karena terikat pada `vendorMessageId` di inbox Mia. |
| **Kebocoran `client_secret` ke tabel `jobs` atau gagal unserialize job lama** | **Sedang–Tinggi** | Menyimpan instance `MicrosoftGraphMailService` sebagai properti pada class `Notification` yang `ShouldQueue`. | Resolusi `app(MicrosoftGraphMailService::class)` hanya dilakukan secara lokal di dalam body `toMail()`. Tidak menambah properti class pada Notification. |
| **Draft in-flight `NotificationDeliveryLog` saat cutover gagal rekonsiliasi** | **Rendah–Sedang** | Draft dibuat di mailbox `mia@...` sebelum deploy, lalu di-retry ke mailbox `eims-notification@...` setelah deploy. | Bekukan `sender_email` di `attachment_meta` saat `createDeliveryRequest()`, dan gunakan fallback ke `getHoMailbox()` bila `graph_message_id` sudah ada namun `attachment_meta['sender_email']` belum tercatat. |
| **Header `Sender` vs `From` berbeda di Symfony `MicrosoftGraphApiTransport`** | **Sedang** | Hanya memanggil `->from(...)` apabila di masa depan terdapat global `Return-Path` atau `Sender` header di `config/mail.php`. | Setel `->from(...)` **sekaligus** `->withSymfonyMessage(fn ($e) => $e->sender(...))` sehingga `DelayedEnvelope::getSender()` selalu konsisten dengan `From`. |
| **HTTP 403 `ErrorAccessDenied` dari Microsoft Graph di staging/production** | **Tinggi (Operasional M365)** | App Registration Entra ID belum diberi izin ke shared mailbox `eims-notification@rapidinfrastruktur.com` pada Exchange Application Access Policy. | Verifikasi izin Exchange Online oleh Administrator M365 sebelum mengaktifkan worker produksi (lihat Bagian 10). |

---

## 9. Test Plan untuk Setiap Alur Email (Tanpa Mengirim Email Riil)

Seluruh pengujian pada tahap implementasi wajib menggunakan `Http::preventStrayRequests()`, `Http::fake()`, `Mail::fake()`, atau `Symfony\Component\HttpClient\MockHttpClient`:

1. **Vendor Outstanding Report (`VendorOutstandingReportDeliveryEngineTest` & `InternalNotificationMailboxMigrationTest`):**
   - Verifikasi pembuatan draft memanggil `POST https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages`.
   - Verifikasi pengiriman draft memanggil `POST https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages/{draftId}/send`.
   - Verifikasi JSON `from.emailAddress` & `sender.emailAddress` bernilai `eims-notification@rapidinfrastruktur.com` / `EIMS Notification`.
   - Verifikasi `Sent Items Reconciliation` memeriksa `/v1.0/users/eims-notification@rapidinfrastruktur.com/mailFolders/sentitems/messages`.
   - Verifikasi kompatibilitas in-flight legacy log (bila `graph_message_id` sudah ada tanpa `attachment_meta['sender_email']`, tetap merekonsiliasi ke `mia@rapidinfrastruktur.com`).
   - Verifikasi dynamic config override (`config(['services.notification.mailbox' => ...])`) dan fallback aman saat config kosong/`null`.

2. **HR Leave Notifications (4 Kelas):**
   - Uji `LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `LeaveApprovedHrNotification`, dan `LeaveRejectedEmployeeNotification` dengan kondisi `config(['mail.from.address' => 'it@rapidinfrastruktur.com'])`.
   - Verifikasi `MailMessage::$from`, header MIME `From` & `Sender` pada `Symfony\Component\Mime\Email`, serta `DelayedEnvelope::getSender()->getAddress()` seluruhnya menghasilkan `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`).
   - Uji integrasi transport menggunakan `MicrosoftGraphApiTransport` + `MockHttpClient` (mengembalikan HTTP `202`) untuk membuktikan request HTTP Graph benar-benar menembak `POST https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` lengkap dengan lampiran PDF DomPDF yang valid (`%PDF-`).

3. **SPD & SPD Report Notifications (2 Kelas, Seluruh Variasi Stage/Mode):**
   - Uji `SpdApprovalResultNotification` untuk mode `request` (Manager & Cost Control) dan mode `result` (`approved` & `rejected`).
   - Uji `SpdReportNotification` untuk mode `request` dan `result` (`approved` & `rejected`, termasuk lampiran `expense_evidence` dari `Storage::fake('public')`).
   - Verifikasi melalui `MicrosoftGraphApiTransport` + `MockHttpClient` bahwa endpoint yang dipanggil adalah `POST https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` dengan `from` & `sender` = `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`), dan tidak ada properti sensitif (`clientSecret`) yang ikut terserialisasi saat `serialize($notification)`.

4. **Non-Regression Vendor Communication Suites:**
   - Jalankan kembali `MailboxSeparationConfigurationTest`, `VendorInquiryTest`, `CategoryEmailGraphTest`, `BookingAndTicketTest`, `InboundEmailAuditFixTest`, `InboundThreadNotificationTest`, dan `VendorOutstandingManualSendAndLogUiTest` untuk memastikan 100% komunikasi vendor (Inquiry, Revision, Final Booking Confirmation, Inbound Polling, dan Inbound Thread Self-Reply) tetap eksklusif menggunakan `mia@rapidinfrastruktur.com`.

---

## 10. Ketergantungan Microsoft 365 & Batasan Verifikasi (Fakta Terverifikasi vs Belum Dapat Diverifikasi)

### A. Fakta yang Telah Diverifikasi Langsung dari Repository & Konfigurasi Lokal
- Struktur konfigurasi di `config/services.php` dan `config/mail.php`.
- Nilai non-sensitif di `.env` lokal: `MAIL_MAILER=graph`, `MAIL_FROM_ADDRESS=it@rapidinfrastruktur.com`, `MAIL_FROM_NAME="EIMS Notification"`, `QUEUE_CONNECTION=database`.
- Kode sumber penuh `MicrosoftGraphMailService`, `VendorOutstandingReportDeliveryService`, keenam kelas `app/Notifications/*.php`, seluruh controller HR & Travel, serta implementasi internal `vendor/symfony/microsoft-graph-mailer` dan `vendor/laravel/framework`.
- Ketiadaan test existing untuk keenam kelas notifikasi HR/SPD di direktori `tests/`.

### B. Ketergantungan Eksternal Microsoft 365 yang Belum Dapat Diverifikasi secara Read-Only Lokal
Karena investigasi ini melarang pengiriman email riil dan tidak melakukan koneksi jaringan ke tenant Microsoft 365 produksi:
1. **Status Provisioning Shared Mailbox di Exchange Online:** Diasumsikan berdasarkan informasi bisnis bahwa `eims-notification@rapidinfrastruktur.com` telah selesai diprovisioning penuh oleh Exchange Online dan dapat diakses melalui Graph endpoint `/v1.0/users/eims-notification@rapidinfrastruktur.com`.
2. **Izin Aplikasi Entra ID (*Application Permissions*):** App Registration yang digunakan pada `MAIL_CLIENT_ID` wajib memiliki izin Microsoft Graph bertipe **Application** (dengan *Admin Consent* aktif):
   - `Mail.Send` — wajib untuk `POST /users/eims-notification@.../sendMail` (Leave, SPD, SPD Report) dan `POST /users/eims-notification@.../messages/{id}/send` (Vendor Outstanding Report).
   - `Mail.ReadWrite` — wajib untuk pembuatan draft `POST /users/eims-notification@.../messages`, pembacaan status draft `GET /messages/{id}`, dan pembacaan `GET /mailFolders/sentitems/messages` saat rekonsiliasi retry pada Vendor Outstanding Report.
3. **Exchange Online Application Access Policy / RBAC for Applications:** Apabila tenant M365 perusahaan membatasi akses App Registration hanya ke security group / daftar mailbox tertentu (mis. sebelumnya hanya mengizinkan `mia@rapidinfrastruktur.com` dan `it@rapidinfrastruktur.com`), tim IT/M365 Administrator wajib menambahkan `eims-notification@rapidinfrastruktur.com` ke dalam cakupan *policy* tersebut sebelum pengujian integrasi riil dilakukan.
4. **Kapasitas Penyimpanan Shared Mailbox:** Karena baik `MicrosoftGraphApiTransport` maupun *Draft-to-Send* menyimpan salinan email keluar (beserta lampiran PDF) ke folder `Sent Items` milik `eims-notification@rapidinfrastruktur.com`, ukuran kotak surat (*50 GB default untuk Shared Mailbox tanpa lisensi*) perlu dipantau secara berkala dalam jangka panjang.
