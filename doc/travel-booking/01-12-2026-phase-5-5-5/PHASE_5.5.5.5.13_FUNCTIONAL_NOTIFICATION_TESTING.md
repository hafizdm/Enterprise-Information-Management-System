# LAPORAN PENGUJIAN FUNGSIONAL — PHASE 5.5.5.5.13
## Functional Notification Testing (EIMS)

**Proyek:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Fase:** Phase 5.5.5.5.13 – Functional Notification Testing  
**Branch Aktif:** `main` (Commit HEAD: `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`)  
**Tanggal Pengujian:** 1 Desember 2026  
**Status Keseluruhan:** **PASS (Pengujian Fungsional Lokal Terkendali dengan Mock/Fake)**  
*(Catatan: Pengiriman email riil ke Microsoft 365 Cloud berstatus `NOT TESTED` sesuai aturan keamanan pengujian lokal)*

---

## 1. Executive Summary

Pengujian fungsional terhadap seluruh mekanisme notifikasi EIMS pasca-implementasi Phase 5.5.5.5 telah selesai dilaksanakan pada lingkungan lokal menggunakan `Http::fake()`, `Mail::fake()`, `Queue::fake()`, dan `Symfony\Component\HttpClient\MockHttpClient` tanpa mengirim email sungguhan ke penerima internal maupun eksternal.

**Hasil Konsolidasi Eksekusi Test:**
- **Suite Notifikasi Internal & Pemisahan Mailbox (4 File):** `39 tests, 39 passed, 374 assertions` (**100% PASS**).
- **Suite Non-Regresi Komunikasi Vendor & Inbound Thread (4 File):** `93 tests, 93 passed, 418 assertions` (**100% PASS**).
- **Total Eksekusi Pengujian pada Sesi Ini:** **132 tests, 132 passed, 0 failures, 792 assertions**.

Seluruh kelompok utama (Vendor Outstanding Report, Leave Notification, SPD Notification, Vendor Communication, dan Mailbox Separation) terbukti berfungsi sesuai kebutuhan pada level service/notification/transport, dengan dua catatan celah cakupan (*coverage gap*) pada trigger HTTP controller HR (Leave & SPD) serta status `NOT TESTED` untuk pengiriman langsung ke server Exchange Online Microsoft 365.

---

## 2. Environment Pengujian

- **OS & Runtime:** Windows, PHP `8.5.10` (CLI), Laravel Framework `13.33.0`, PHPUnit `12.5.35`.
- **Database Pengujian:** SQLite `:memory:` (`RefreshDatabase`, sesuai `phpunit.xml` — tanpa mengubah database MySQL lokal maupun production).
- **Isolasi Jaringan & Email:** `Http::preventStrayRequests()`, `Http::fake()`, `Mail::fake()`, `Queue::fake()`, `Storage::fake('local')`, `Storage::fake('public')`, dan `MockHttpClient` pada `MicrosoftGraphTransportFactory`.
- **Konfigurasi Mailbox Lokal (`.env` tidak diubah):**
  - Global `MAIL_FROM_ADDRESS=it@rapidinfrastruktur.com`
  - Internal Notification: `eims-notification@rapidinfrastruktur.com` (`EIMS Notification`)
  - Vendor Communication: `mia@rapidinfrastruktur.com` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`)
- **Kondisi Git Awal & Akhir:** Branch `main`, `62` modified tracked files, `132` -> `133` untracked entries (hanya bertambah file laporan ini; tidak ada perubahan kode, `.env`, atau konfigurasi).

---

## 3. Test Case dan Hasil

### Command Pengujian yang Dijalankan
1. **Suite Notifikasi & Pemisahan Mailbox:**
   ```powershell
   php vendor/bin/phpunit tests/Unit/Notification/MailboxSeparationConfigurationTest.php tests/Feature/Notification/InternalNotificationMailboxMigrationTest.php tests/Feature/Notification/VendorOutstandingReportDeliveryEngineTest.php tests/Feature/Notification/VendorOutstandingManualSendAndLogUiTest.php
   ```
   **Hasil:** `39 tests, 39 passed, 374 assertions` (51.60s).

2. **Suite Non-Regresi Komunikasi Vendor & Inbound Thread:**
   ```powershell
   php vendor/bin/phpunit tests/Feature/Travel/InboundThreadNotificationTest.php tests/Feature/Travel/InboundEmailAuditFixTest.php tests/Feature/Travel/CategoryEmailGraphTest.php tests/Feature/Travel/VendorInquiryTest.php
   ```
   **Hasil:** `93 tests, 93 passed, 418 assertions` (23.23s).

### Matriks Hasil per Kelompok Notifikasi

| Kelompok | Skenario / Test Case | Sumber Bukti Pengujian | Status |
|---|---|---|---|
| **A. Vendor Outstanding Report** | 1. Manual Send (RBAC Finance/Admin, double-submit guard, sync-free HTTP) | `VendorOutstandingManualSendAndLogUiTest` (9 tests) | **PASS** |
| | 2. Validasi TO & CC (snapshot freeze, blokir jika TO kosong/setting nonaktif, nol email vendor) | `VendorOutstandingReportDeliveryEngineTest` & `ManualSendAndLogUiTest` | **PASS** |
| | 3. Validasi PDF Attachment (`%PDF-`, A4 Landscape, size, SHA-256, gagal sebelum Graph jika DomPDF error) | `VendorOutstandingReportDeliveryEngineTest` | **PASS** |
| | 4. Validasi Delivery Log (5 status label, `accepted_by_graph_202`, Sent Items reconciliation, redaksi secret) | `VendorOutstandingReportDeliveryEngineTest` & `ManualSendAndLogUiTest` | **PASS** |
| | 5. Validasi Sender Mailbox (`eims-notification@...` + fallback Mia untuk legacy draft) | `VendorOutstandingReportDeliveryEngineTest` | **PASS** |
| **B. Leave Notification** | 1. Leave Submitted (`LeaveSubmittedNotification`) | `InternalNotificationMailboxMigrationTest::test_leave_submitted_notification_uses_eims_notification_mailbox_via_graph_transport` | **PASS** |
| | 2. Leave Approved Employee (`LeaveApprovedEmployeeNotification`) | `InternalNotificationMailboxMigrationTest::test_leave_approved_employee_notification_uses_eims_notification_mailbox` | **PASS** |
| | 3. Leave Approved HR (`LeaveApprovedHrNotification`) | `InternalNotificationMailboxMigrationTest::test_leave_approved_hr_notification_uses_eims_notification_mailbox` | **PASS** |
| | 4. Leave Rejected (`LeaveRejectedEmployeeNotification`) | `InternalNotificationMailboxMigrationTest::test_leave_rejected_employee_notification_uses_eims_notification_mailbox` | **PASS** |
| | *Catatan Trigger HTTP Controller Leave (`LeaveRequestController`)* | Tidak ada feature test HTTP terpisah untuk controller Leave | **NOT TESTED** *(via HTTP route)* |
| **C. SPD Notification** | 1. SPD Approval Result (`SpdApprovalResultNotification` mode `request` & `result`) | `InternalNotificationMailboxMigrationTest::test_spd_approval_result_notification_uses_eims_notification_mailbox_in_all_modes` | **PASS** |
| | 2. SPD Report Notification (`SpdReportNotification` mode `request` + attachment) | `InternalNotificationMailboxMigrationTest::test_spd_report_notification_uses_eims_notification_mailbox_and_preserves_attachments` | **PASS** |
| | *Catatan Trigger HTTP Controller SPD & `SpdReportNotification` mode `result`* | Tidak ada feature test HTTP terpisah untuk controller SPD/SPD Report | **NOT TESTED** *(via HTTP route)* |
| **D. Vendor Communication** | 1. Vendor Inquiry (queue job + Graph Draft-to-Send + category contact) | `VendorInquiryTest` (47 tests), `CategoryEmailGraphTest`, `MailboxSeparationConfigurationTest` | **PASS** |
| | 2. Vendor Revision (`sendRevision` + thread `conversationId`) | `VendorInquiryTest`, `MailboxSeparationConfigurationTest` | **PASS** |
| | 3. Final Booking Confirmation (`sendFinalBookingConfirmation`) | `VendorInquiryTest`, `InternalNotificationMailboxMigrationTest` | **PASS** |
| | 4. Inbound Thread Reply (`sendInboundThreadNotification` & polling) | `InboundThreadNotificationTest` (10 tests), `InboundEmailAuditFixTest` | **PASS** |
| **E. Mailbox Separation** | Isolasi `eims-notification@...` vs `mia@...` & override/fallback config | `MailboxSeparationConfigurationTest` (10 tests), `InternalNotificationMailboxMigrationTest` | **PASS** |
| **F. Real M365 Delivery** | Pengiriman email riil ke Exchange Online tenant PT Rapid Infrastruktur Indonesia | Dilarang oleh aturan pengujian lokal | **NOT TESTED** |

---

## 4. Mailbox Verification

1. **Internal Notification (`eims-notification@rapidinfrastruktur.com` / `EIMS Notification`):**
   - `VendorOutstandingReportDeliveryService` terverifikasi menembak `POST https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages` dan `/messages/{draftId}/send` dengan payload `from` & `sender` = `eims-notification@rapidinfrastruktur.com`.
   - Keenam Laravel Notification (`LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `LeaveApprovedHrNotification`, `LeaveRejectedEmployeeNotification`, `SpdApprovalResultNotification`, `SpdReportNotification`) terverifikasi menembak `POST https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail` melalui `MicrosoftGraphApiTransport` meskipun `config('mail.from.address')` disetel ke `it@rapidinfrastruktur.com`.
2. **Vendor Communication (`mia@rapidinfrastruktur.com`):**
   - `sendInquiry()`, `sendRevision()`, `sendFinalBookingConfirmation()`, `pollActiveInquiries()`, dan `sendInboundThreadNotification()` seluruhnya terverifikasi hanya memanggil endpoint `/v1.0/users/mia@rapidinfrastruktur.com/...` dan tidak pernah menggunakan `eims-notification@rapidinfrastruktur.com`.

---

## 5. Recipient TO/CC Verification

- **Vendor Outstanding Report:**
  - Modal preview dan payload Graph hanya memuat penerima `TO` dan `CC` aktif yang dibekukan saat request dibuat (`recipients_to_snapshot` & `recipients_cc_snapshot`).
  - Perubahan master penerima setelah job masuk antrean tidak mengubah snapshot pengiriman.
  - Alamat email vendor (`vendors.email` & `vendor_category_contacts`) dan penerima nonaktif terbukti 100% dikecualikan.
  - Pengiriman diblokir apabila tidak ada penerima `TO` aktif atau `NotificationSetting` nonaktif.
- **Leave Notifications:**
  - `LeaveSubmittedNotification` terkirim ke email Manager (`budi.manager@rapidinfrastruktur.com`).
  - `LeaveApprovedEmployeeNotification` & `LeaveRejectedEmployeeNotification` terkirim ke email karyawan pemohon (`andi.pratama@rapidinfrastruktur.com`).
  - `LeaveApprovedHrNotification` terkirim ke email monitoring HR (`iwan.krisnawan@rapidinfrastruktur.com`).
- **SPD & SPD Report Notifications:**
  - Mode `request` terkirim ke Manager (`budi.manager@rapidinfrastruktur.com`); mode `result` (`rejected`/`approved`) terkirim ke pembuat SPD (`siti.hrd@rapidinfrastruktur.com`).

---

## 6. Attachment Verification

- **Vendor Outstanding Report:** Menghasilkan tepat 1 lampiran PDF (`#microsoft.graph.fileAttachment`, `application/pdf`, ekstensi `.pdf`, diawali header valid `%PDF-`), dengan pencatatan `size_bytes` dan `sha256` pada `attachment_meta`. Kegagalan DomPDF membatalkan eksekusi sebelum memanggil Graph API.
- **Leave Notifications:** Masing-masing melampirkan 1 file PDF valid (`leave-request-{id}.pdf`, `-approved.pdf`, `-rejected.pdf`, diawali `%PDF-`).
- **SPD & SPD Report Notifications:** `SpdApprovalResultNotification` melampirkan `spd-{id}.pdf`; `SpdReportNotification` melampirkan 2 file (`spd-report-{id}.pdf` dan bukti pengeluaran `receipt-001.pdf` dari `Storage::disk('public')`).

---

## 7. Delivery Log Verification

Terverifikasi melalui `VendorOutstandingReportDeliveryEngineTest` dan `VendorOutstandingManualSendAndLogUiTest`:
- Status awal tercatat `queued` saat controller men-dispatch `SendVendorOutstandingReportEmailJob` (tanpa render PDF sinkron di HTTP request).
- Respons Graph `HTTP 202` dicatat jujur sebagai `status = 'accepted_by_graph'` dan `graph_status = 'accepted_by_graph_202'` (tidak pernah diklaim `delivered`), dengan `graph_message_id`, `internet_message_id`, `sent_at`, dan `attachment_meta['sender_email']`.
- Retry job memakai baris log yang sama (`attempts` bertambah, tidak membuat log duplikat), merekonsiliasi `Sent Items` jika draft sudah terkirim, dan berhenti (*fail-closed* sebagai `ambiguous_delivery_state`) jika status Graph ambigu.
- UI Delivery Log Index & Detail menampilkan 5 label status resmi, snapshot penerima yang immutable, metadata PDF, serta menyensor `Bearer` token, JWT, dan `client_secret` menjadi `[REDACTED]`.

---

## 8. Vendor Communication Non-Regression

Seluruh 93 test pada `InboundThreadNotificationTest`, `InboundEmailAuditFixTest`, `CategoryEmailGraphTest`, dan `VendorInquiryTest` lulus **100%** (418 assertions):
- `sendInquiry()`, `sendRevision()`, dan `sendFinalBookingConfirmation()` tetap mengirim dari `mia@rapidinfrastruktur.com` dengan CC pemohon dan CC kategori vendor yang tepat.
- `pollActiveInquiries()` tetap mem-polling inbox `mia@rapidinfrastruktur.com`, memvalidasi pengirim vendor secara ketat, dan menyimpan lampiran ke private storage.
- `sendInboundThreadNotification()` tetap membalas di dalam `conversationId` Outlook milik Mia dengan `toRecipients = [mia@rapidinfrastruktur.com]` dan `ccRecipients = []`, `bccRecipients = []`.

---

## 9. Daftar Bug atau Temuan

- **Bug Fungsional:** **Tidak ditemukan bug (0 failures, 0 errors)** pada seluruh 132 test yang dijalankan.
- **Temuan Cakupan Pengujian (Non-Bug / Coverage Observations):**
  1. **Trigger HTTP Controller Leave & SPD (`NOT TESTED` via HTTP route):** Keenam kelas Notification Leave & SPD telah teruji menyeluruh mulai dari serialisasi antrean hingga pengiriman melalui `MailChannel` + `MicrosoftGraphApiTransport`, namun trigger dari HTTP controller (`LeaveRequestController`, `SpdController`, `SpdApprovalController`, `SpdReportController`, `SpdReportApprovalController`) serta `SpdReportNotification` mode `result` belum memiliki feature test HTTP terpisah.
  2. **Pengiriman Riil Microsoft 365 Cloud (`NOT TESTED`):** Seluruh pengujian menggunakan mock/fake lokal sesuai aturan keamanan; izin App Registration Entra ID (`Mail.Send`, `Mail.ReadWrite`) untuk `eims-notification@rapidinfrastruktur.com` belum diuji ke server Microsoft 365 production.

---

## 10. Kesimpulan

### **Status Akhir: `PASS` (Pada Pengujian Fungsional Lokal Terkendali dengan Mock/Fake)**

Seluruh perilaku notifikasi internal (Vendor Outstanding Report, Leave, SPD, SPD Report), Delivery Log, attachment PDF, pemisahan mailbox (`eims-notification@rapidinfrastruktur.com` vs `mia@rapidinfrastruktur.com`), serta non-regresi komunikasi vendor terbukti bekerja sesuai spesifikasi tanpa ada bug yang ditemukan.

---

## 11. Rekomendasi Tahapan Berikutnya

1. **Penambahan Test Trigger HTTP Controller Leave & SPD (Opsional, Sebelum Release):** Jika diinginkan cakupan end-to-end 100% pada controller HR, tambahkan feature test HTTP menggunakan `Notification::fake()` untuk `LeaveRequestController` dan `Spd*Controller`.
2. **Eksekusi Checklist Server Hostinger & Izin M365:** Sebelum melangkah ke Phase 5.5.5.5.14 (Controlled Production Deployment & Verification), pastikan administrator Hostinger & M365 telah menyelesaikan checklist read-only dari Phase 5.5.5.5.12.2 (khususnya status kode ter-deploy, worker/cron, izin `Mail.Send`/`Mail.ReadWrite` untuk `eims-notification@rapidinfrastruktur.com`, dan `DB_QUEUE_RETRY_AFTER >= 150`).
3. **Menunggu Persetujuan Pengguna:** Sesuai aturan Phase 5.5.5.5.13, eksekusi dihentikan di sini dan tidak melanjutkan ke Phase 5.5.5.5.14 tanpa persetujuan eksplisit.
