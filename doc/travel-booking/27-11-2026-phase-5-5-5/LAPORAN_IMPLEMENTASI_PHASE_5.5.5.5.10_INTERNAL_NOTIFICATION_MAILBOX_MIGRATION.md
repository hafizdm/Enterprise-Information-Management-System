# LAPORAN IMPLEMENTASI — PHASE 5.5.5.5.10
## Internal Notification Mailbox Migration

**Proyek:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Fase:** Phase 5.5.5.5.10 – Internal Notification Mailbox Migration  
**Branch Aktif:** `main`  
**Tanggal Implementasi:** 27 November 2026  
**Status:** **SELESAI & TERVERIFIKASI (234 Tests, 1.870 Assertions — 100% PASSED)**

---

## 1. Ringkasan Implementasi

Implementasi pemisahan *sender mailbox* untuk seluruh notifikasi internal perusahaan pada EIMS telah selesai dieksekusi secara presisi sesuai rancangan arsitektur yang disetujui pada `LAPORAN_READ_ONLY_PHASE_5.5.5.5.10_INTERNAL_NOTIFICATION_MAILBOX_MIGRATION.md`:

1. **Migrasi 7 Caller Internal ke `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`):**
   - Seluruh laporan **Vendor Outstanding Report** serta keenam notifikasi internal HR (**Leave Request**, **SPD Approval**, dan **SPD Report Approval**) kini menggunakan konfigurasi dan resolver resmi Phase 5.5.5.5.9 (`MicrosoftGraphMailService::getNotificationMailbox()` & `getNotificationSenderName()`).
2. **Keamanan Serialisasi Queue (`ShouldQueue`):**
   - Pada keenam kelas Laravel Notification, resolusi `MicrosoftGraphMailService` dilakukan secara lokal di dalam method `toMail()` (eksekusi runtime worker), **tanpa** menyimpannya pada constructor/properti class. Terverifikasi melalui pengujian `serialize()` bahwa tidak ada `client_secret` yang tersimpan pada payload antrean database.
3. **Konsistensi Header MIME & Endpoint Microsoft Graph (`MicrosoftGraphApiTransport`):**
   - Setiap `MailMessage` pada keenam kelas Laravel Notification menyetel `->from($senderEmail, $senderName)` sekaligus `->withSymfonyMessage(fn (Email $email) => $email->sender(new Address($senderEmail, $senderName)))`. Hal ini menjamin `DelayedEnvelope::getSender()` pada Symfony Mailer menembak endpoint `POST https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` meskipun `MAIL_FROM_ADDRESS` global bernilai lain.
4. **Snapshot Sender & Kompatibilitas Draft Antrean Lama pada Vendor Outstanding Report:**
   - `VendorOutstandingReportDeliveryService::createDeliveryRequest()` kini membekukan `sender_email` dan `sender_name` ke dalam `attachment_meta` saat log pengiriman dibuat.
   - `VendorOutstandingReportDeliveryService::processDeliveryLog()` meneruskan `sender_email` dan `sender_name` ke `sendNotificationEmailWithAttachment()`, serta memiliki proteksi kompatibilitas mundur (*legacy in-flight draft fallback*): apabila sebuah record `NotificationDeliveryLog` warisan sebelum migrasi sudah memiliki `graph_message_id` namun belum memiliki snapshot `attachment_meta['sender_email']`, sistem secara aman memakai fallback `getHoMailbox()` (`mia@rapidinfrastruktur.com`) khusus untuk merekonsiliasi/mengirim draft lama tersebut tanpa memicu false `404` / `ambiguous_delivery_state`.
5. **Isolasi Penuh Komunikasi Vendor (`mia@rapidinfrastruktur.com`):**
   - Seluruh jalur komunikasi eksternal vendor (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, `pollActiveInquiries`) serta *in-thread Outlook self-reply* (`sendInboundThreadNotification`) **tidak diubah** dan terbukti tetap menggunakan `mia@rapidinfrastruktur.com`.
   - Tidak ada perubahan pada `.env`, `config/mail.php`, database migration, maupun seeder. Tidak ada email riil yang dikirim, dan tidak dilakukan commit/push/deploy.

---

## 2. Pemetaan Sender Sebelum vs Sesudah Implementasi

| No | Caller / Modul | File & Method | Sender Sebelum | Sender Sesudah | Endpoint Microsoft Graph Aktual |
|---:|---|---|---|---|---|
| 1 | **Travel Finance — Vendor Outstanding Report** | [VendorOutstandingReportDeliveryService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php) (`createDeliveryRequest` & `processDeliveryLog`) | `mia@rapidinfrastruktur.com` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`) *(default fallback `getHoMailbox()`)* | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) *(+ fallback `mia@...` khusus legacy draft tanpa snapshot)* | `POST /v1.0/users/eims-notification@rapidinfrastruktur.com/messages` & `/messages/{id}/send` |
| 2 | **HR Leave — Pengajuan Cuti ke Manager** | [LeaveSubmittedNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveSubmittedNotification.php) (`toMail`) | Global `MAIL_FROM_ADDRESS` (`it@rapidinfrastruktur.com` / `hello@example.com`) | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | `POST /v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` |
| 3 | **HR Leave — Persetujuan Cuti ke Karyawan** | [LeaveApprovedEmployeeNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedEmployeeNotification.php) (`toMail`) | Global `MAIL_FROM_ADDRESS` (`it@rapidinfrastruktur.com` / `hello@example.com`) | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | `POST /v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` |
| 4 | **HR Leave — Monitoring Persetujuan ke HR** | [LeaveApprovedHrNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedHrNotification.php) (`toMail`) | Global `MAIL_FROM_ADDRESS` (`it@rapidinfrastruktur.com` / `hello@example.com`) | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | `POST /v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` |
| 5 | **HR Leave — Penolakan Cuti ke Karyawan** | [LeaveRejectedEmployeeNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveRejectedEmployeeNotification.php) (`toMail`) | Global `MAIL_FROM_ADDRESS` (`it@rapidinfrastruktur.com` / `hello@example.com`) | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | `POST /v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` |
| 6 | **HR SPD — Request & Hasil Approval SPD** | [SpdApprovalResultNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php) (`toMail`) | Global `MAIL_FROM_ADDRESS` (`it@rapidinfrastruktur.com` / `hello@example.com`) | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | `POST /v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` |
| 7 | **HR SPD Report — Request & Hasil Approval Laporan SPD** | [SpdReportNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdReportNotification.php) (`toMail`) | Global `MAIL_FROM_ADDRESS` (`it@rapidinfrastruktur.com` / `hello@example.com`) | `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`) | `POST /v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` |
| — | **Vendor Communication & Inbound Thread (Non-Regresi)** | [MicrosoftGraphMailService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php) (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, `pollActiveInquiries`, `sendInboundThreadNotification`) | `mia@rapidinfrastruktur.com` | **TETAP** `mia@rapidinfrastruktur.com` *(Tidak diubah)* | `/v1.0/users/mia@rapidinfrastruktur.com/...` |

---

## 3. Daftar File yang Diubah / Ditambahkan

### A. File Produksi (7 Caller Internal — Sesuai Scope Persetujuan)
1. [app/Services/Notification/VendorOutstandingReportDeliveryService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php) — Menyimpan snapshot `sender_email` & `sender_name` pada `attachment_meta` saat `createDeliveryRequest()`, meneruskannya pada `processDeliveryLog()`, serta mempertahankan fallback `getHoMailbox()` (`mia@rapidinfrastruktur.com`) khusus untuk legacy draft lama yang sudah memiliki `graph_message_id` tanpa snapshot sender.
2. [app/Notifications/LeaveSubmittedNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveSubmittedNotification.php) — Menetapkan `->from(...)` dan Symfony `Sender` header secara lokal pada `toMail()` menggunakan `getNotificationMailbox()` & `getNotificationSenderName()`.
3. [app/Notifications/LeaveApprovedEmployeeNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedEmployeeNotification.php) — Menetapkan `->from(...)` dan Symfony `Sender` header secara lokal pada `toMail()`.
4. [app/Notifications/LeaveApprovedHrNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedHrNotification.php) — Menetapkan `->from(...)` dan Symfony `Sender` header secara lokal pada `toMail()`.
5. [app/Notifications/LeaveRejectedEmployeeNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveRejectedEmployeeNotification.php) — Menetapkan `->from(...)` dan Symfony `Sender` header secara lokal pada `toMail()`.
6. [app/Notifications/SpdApprovalResultNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php) — Menetapkan `->from(...)` dan Symfony `Sender` header secara lokal pada `toMail()`.
7. [app/Notifications/SpdReportNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdReportNotification.php) — Menetapkan `->from(...)` dan Symfony `Sender` header secara lokal pada `toMail()`.

### B. File Pengujian & Dokumentasi
8. [tests/Feature/Notification/VendorOutstandingReportDeliveryEngineTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Notification/VendorOutstandingReportDeliveryEngineTest.php) — Memperketat assertion endpoint Graph `/users/eims-notification@rapidinfrastruktur.com/messages`, payload `from`/`sender`, snapshot `attachment_meta`, serta menambahkan test kompatibilitas legacy draft antrean lama (`test_legacy_queued_draft_without_sender_snapshot_safely_falls_back_to_mia_mailbox`).
9. [tests/Feature/Notification/InternalNotificationMailboxMigrationTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Notification/InternalNotificationMailboxMigrationTest.php) *(Baru)* — Suite pengujian end-to-end menggunakan `MailChannel` + `MicrosoftGraphTransportFactory` + `MockHttpClient` dan `Http::fake()` untuk keenam kelas Laravel Notification, keamanan serialisasi queue (`client_secret`), dynamic config override/fallback, dan non-regresi komunikasi vendor.
10. [LAPORAN_IMPLEMENTASI_PHASE_5.5.5.5.10_INTERNAL_NOTIFICATION_MAILBOX_MIGRATION.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/27-11-2026-phase-5-5-5/LAPORAN_IMPLEMENTASI_PHASE_5.5.5.5.10_INTERNAL_NOTIFICATION_MAILBOX_MIGRATION.md) *(Baru)* — Laporan implementasi fase ini.

---

## 4. Hasil Pengujian Otomatis

Seluruh pengujian dijalankan menggunakan `Http::preventStrayRequests()`, `Http::fake()`, `Mail::fake()`, dan `Symfony\Component\HttpClient\MockHttpClient` tanpa satu pun pengiriman email riil:

### 4.1. Suite Dedicated Migrasi Mailbox Internal (`InternalNotificationMailboxMigrationTest`)
```powershell
php vendor/bin/phpunit tests/Feature/Notification/InternalNotificationMailboxMigrationTest.php
```
- **Hasil:** **PASSED** — `8 tests, 8 passed, 90 assertions` (7.95s)
- **Cakupan Terverifikasi:**
  - `LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `LeaveApprovedHrNotification`, `LeaveRejectedEmployeeNotification` menembak `POST https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` meskipun `mail.from.address` global disetel ke `it@rapidinfrastruktur.com`, dengan subject, penerima, signed URL, dan lampiran PDF utuh.
  - `SpdApprovalResultNotification` (mode `request` & `result`) dan `SpdReportNotification` (mode `request` + lampiran ganda PDF & `expense_evidence`) menembak `/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail`.
  - Serialisasi queue (`serialize($notification)`) terverifikasi bebas dari `client_secret`.
  - Override dinamis `services.notification.mailbox` dan fallback aman saat nilai kosong/`null` berjalan akurat.
  - Seluruh komunikasi vendor (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, `sendInboundThreadNotification`, `pollActiveInquiries`) terbukti 100% tetap menggunakan `/users/mia@rapidinfrastruktur.com/`.

### 4.2. Full Notification Unit & Feature Test Suite (9 File Test)
```powershell
php vendor/bin/phpunit tests/Unit/Notification tests/Feature/Notification
```
- **Hasil:** **PASSED** — `65 tests, 65 passed, 642 assertions` (17.70s)
- **Mencakup:**
  - `MailboxSeparationConfigurationTest` (10 tests)
  - `VendorOutstandingReportDeliveryEngineTest` (12 tests — termasuk verifikasi endpoint `eims-notification@...`, Sent Items reconciliation, dan fallback legacy draft ke `mia@...`)
  - `VendorOutstandingManualSendAndLogUiTest` (9 tests)
  - `TravelNotificationSettingWebTest`, `NotificationSettingServiceTest`, `NotificationScheduleCalculatorTest`, `NotificationIdempotencyKeyGeneratorTest`, `NotificationModelTest`
  - `InternalNotificationMailboxMigrationTest` (8 tests)

### 4.3. Full Travel Management & Vendor Email Regression Battery (11 File Test)
```powershell
php vendor/bin/phpunit tests/Feature/Travel/VendorInquiryTest.php tests/Feature/Travel/CategoryEmailGraphTest.php tests/Feature/Travel/BookingAndTicketTest.php tests/Feature/Travel/InboundEmailAuditFixTest.php tests/Feature/Travel/InboundThreadNotificationTest.php tests/Feature/Travel/VendorOutstandingReportTest.php tests/Feature/Travel/VendorPaymentReportTest.php tests/Feature/Travel/TravelRoleBasedNavigationTest.php tests/Feature/Travel/RfpManagementTest.php tests/Feature/Travel/BookingCancellationCreditReleaseTest.php tests/Feature/Travel/SpdTravelRequestSeparationTest.php
```
- **Hasil:** **PASSED** — `169 tests, 169 passed, 1.228 assertions` (38.82s)

### Ringkasan Total Eksekusi Pengujian
| Kelompok Suite | Jumlah Test | Passed | Failed | Assertions | Status |
|---|---:|---:|---:|---:|---|
| Notification Unit & Feature Suites (termasuk 6 HR/SPD Notifications, VOR Delivery, & Mailbox Separation) | 65 | 65 | 0 | 642 | **100% PASS** |
| Travel Management & Vendor Communication Regression Suites | 169 | 169 | 0 | 1.228 | **100% PASS** |
| **TOTAL KESELURUHAN** | **234** | **234** | **0** | **1.870** | **100% PASS** |

---

## 5. Pemeriksaan `git diff` dan `git status`

- **Branch Aktif:** `main`
- **Pemeriksaan `git diff -- app/Notifications/`:**
  - Hanya 6 file kelas Notification (`LeaveSubmittedNotification.php`, `LeaveApprovedEmployeeNotification.php`, `LeaveApprovedHrNotification.php`, `LeaveRejectedEmployeeNotification.php`, `SpdApprovalResultNotification.php`, `SpdReportNotification.php`) yang memiliki penambahan minimal resolusi sender lokal di dalam `toMail()`.
- **Pemeriksaan `VendorOutstandingReportDeliveryService.php`:**
  - Hanya menambahkan pembekuan `sender_email` / `sender_name` pada `attachment_meta`, pengiriman parameter tersebut ke `sendNotificationEmailWithAttachment()`, dan fallback kompatibilitas legacy draft.
- **Pemeriksaan Guardrail Repository:**
  - `.env` dan `config/mail.php` **tidak berubah**.
  - `MicrosoftGraphMailService.php` **tidak berubah** dari kondisi Phase 5.5.5.5.9.
  - Seluruh perubahan lokal sebelumnya dan untracked files tetap utuh 100%.
  - **Tidak ada** `git commit`, `git push`, migration, seeder, atau deployment yang dijalankan.

---

## 6. Catatan & Ketergantungan Operasional yang Perlu Diperhatikan Saat Go-Live

1. **Otorisasi Cloud Microsoft 365 / Entra ID (Di Luar Repository):**
   - Sebelum mengaktifkan pengiriman email riil pada environment staging/production, tim Administrator Microsoft 365 perlu memastikan App Registration (`MAIL_CLIENT_ID`) telah memiliki izin aplikasi (*Application Permissions*):
     - `Mail.Send` (untuk pengiriman email HR Leave, SPD, SPD Report via `/sendMail`, serta Vendor Outstanding Report via `/messages/{id}/send`).
     - `Mail.ReadWrite` (untuk pembuatan draft `/messages` dan rekonsiliasi `/mailFolders/sentitems/messages` pada Vendor Outstanding Report).
   - Apabila tenant Exchange Online menerapkan *Application Access Policy* / *RBAC for Applications*, pastikan shared mailbox `eims-notification@rapidinfrastruktur.com` sudah masuk ke dalam daftar mailbox yang diizinkan bagi aplikasi tersebut agar tidak menerima `HTTP 403 ErrorAccessDenied`.
2. **Scheduler Command Vendor Outstanding Report (Fase Terpisah):**
   - Sesuai ruang lingkup yang ditetapkan hingga Phase 5.5.5.5.10, fondasi jadwal dinamis (`NotificationScheduleCalculator`), metode `createDeliveryRequest(triggerType: 'scheduled')`, queue job, dan pemisahan mailbox `eims-notification@rapidinfrastruktur.com` seluruhnya telah siap, sementara registrasi Artisan command scheduler berkala untuk Vendor Outstanding Report belum termasuk dalam ruang lingkup fase ini.
