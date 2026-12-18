# LAPORAN INVESTIGASI READ-ONLY — PHASE 5.5.5.5.8
## Audit Pemisahan Mailbox Microsoft Graph: Internal Company Notification vs External Vendor Communication

**Project:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Modul:** Infrastructure & Integration (Microsoft Graph, Travel Management, HR & Notification Engine)  
**Status Audit:** READ-ONLY — Selesai Ditelusuri dan Diverifikasi  
**Dokumen Referensi:** `LAPORAN_READ_ONLY_MAILBOX_SEPARATION_AUDIT.md`  

---

## 1. Executive Summary

Investigasi *read-only* telah dilakukan terhadap seluruh komponen aplikasi Laravel EIMS untuk memetakan arsitektur pengiriman email saat ini dan merancang pemisahan dua mailbox Microsoft 365 resmi:

1. **Internal Company Notification (`eims-notification@rapidinfrastruktur.com`)**:
   - Dikhususkan untuk komunikasi dan notifikasi internal perusahaan: **Vendor Outstanding Report**, **SPD Notification**, **SPD Report Approval**, **Leave Notification**, notifikasi persetujuan internal, dan laporan internal masa mendatang.
2. **External Vendor Communication (`mia@rapidinfrastruktur.com`)**:
   - Dikhususkan dan dipertahankan untuk komunikasi operasional eksternal dengan rekanan/vendor travel: **Travel Request Inquiry**, **Revision Request**, **Final Booking Confirmation & E-Ticket**, serta penerimaan/polling email balasan vendor (*inbound parsing*).

### Temuan Kunci Utama:
1. **Dua Mesin Pengiriman Berbeda**:
   - **Mekanisme A (Standard Laravel Notifications / Mailable via Symfony Transport)**: Digunakan oleh modul HR (Leave dan SPD). Menggunakan driver `MAIL_MAILER=graph` yang didaftarkan di [AppServiceProvider.php](file:///c:/Users/it/Documents/projects/eims/app/Providers/AppServiceProvider.php#L54-L71) menggunakan `symfony/microsoft-graph-mailer`. Saat ini membaca sender dari `config('mail.from.address')` yang di file `.env` masih mengarah ke `it@rapidinfrastruktur.com`.
   - **Mekanisme B (Custom Microsoft Graph REST Client)**: Diimplementasikan di [MicrosoftGraphMailService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php). Digunakan oleh Travel Management (Inquiry, Revision, Booking) dan Notification Setting (**Vendor Outstanding Report** yang diimplementasikan pada Phase 5.5.5.5.6).
2. **Penyebab Tercampurnya Vendor Outstanding Report**:
   - Di [MicrosoftGraphMailService.php line 1839](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L1839), method `sendNotificationEmailWithAttachment()` saat ini memanggil `$this->getHoMailbox()`, yang secara *fallback* mengambil konstanta `public const HO_OPERATIONAL_MAILBOX = 'mia@rapidinfrastruktur.com'`. Akibatnya, email internal Vendor Outstanding Report saat ini terkirim menggunakan akun `mia@rapidinfrastruktur.com`.
3. **Mekanisme Autentikasi Aplikasi (App-Only)**:
   - Autentikasi Graph menggunakan OAuth 2.0 **Client Credentials Grant** (`client_id`, `client_secret`, `tenant_id`). Token yang diperoleh berjenis *Application Token* (`https://graph.microsoft.com/.default`), bukan token interaktif pengguna (*Delegated*).
   - Pengiriman dilakukan langsung pada endpoint target pengguna/mailbox: `/v1.0/users/{mailbox}/sendMail` atau `/v1.0/users/{mailbox}/messages/{draftId}/send`.
   - Tidak diperlukan delegasi *Send As* antar-mailbox di Exchange Online jika URL Graph dan header `from` merujuk ke mailbox yang sama.
4. **Sent Items Terisolasi Aman**:
   - Logika rekonsiliasi *Sent Items* pada [MicrosoftGraphMailService.php line 1963](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L1963) menargetkan `/v1.0/users/{senderEmail}/mailFolders/sentitems/messages`. Ketika sender diarahkan ke `eims-notification@rapidinfrastruktur.com`, rekonsiliasi dan riwayat *Sent Items* untuk laporan internal otomatis tersimpan di folder Sent Items `eims-notification`, terpisah sepenuhnya dari Sent Items `mia@rapidinfrastruktur.com`.

---

## 2. Kondisi Microsoft Graph Saat Ini

### A. Metode Autentikasi Graph
- Diimplementasikan di [MicrosoftGraphMailService.php line 165–192](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L165-L192) (`getAccessToken()`):
  - **Grant Type**: `client_credentials`
  - **Token URL**: `https://login.microsoftonline.com/{tenant_id}/oauth2/v2.0/token`
  - **Scope**: `https://graph.microsoft.com/.default`
  - **Caching**: Disimpan di cache aplikasi selama 3000 detik (50 menit) dengan key `ms_graph_app_token_{md5(clientId)}`.
  - **Kredensial**: Mengambil dari `config('services.microsoft_graph')` (`tenant_id`, `client_id`, `client_secret`) yang bersumber dari variabel environment:
    - `MAIL_TENANT_ID`
    - `MAIL_CLIENT_ID`
    - `MAIL_CLIENT_SECRET`

### B. Konfigurasi Sender Mailbox Saat Ini
1. **Travel & Vendor Outstanding Report**:
   - Di [MicrosoftGraphMailService.php line 27–28](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L27-L28):
     ```php
     public const HO_OPERATIONAL_MAILBOX = 'mia@rapidinfrastruktur.com';
     public const HO_OPERATIONAL_NAME = 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia';
     ```
   - Di [MicrosoftGraphMailService.php line 51–62](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L51-L62):
     ```php
     public function getHoMailbox(): string
     {
         return (string) config('services.travel.ho_mailbox', self::HO_OPERATIONAL_MAILBOX);
     }
     public function getHoSenderName(): string
     {
         return (string) config('services.travel.ho_sender_name', self::HO_OPERATIONAL_NAME);
     }
     ```
   - *Fakta*: `config/services.php` saat ini **tidak memiliki** key `services.travel.ho_mailbox`. Sehingga pemanggilan fungsi selalu jatuh (*fallback*) ke hardcoded `mia@rapidinfrastruktur.com`.
2. **HR Notifications (Leave & SPD)**:
   - Terdaftar di [config/mail.php line 118–121](file:///c:/Users/it/Documents/projects/eims/config/mail.php#L118-L121):
     - `from.address`: `env('MAIL_FROM_ADDRESS', 'hello@example.com')`
     - `from.name`: `env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel'))`
   - *Fakta*: Di file `.env` saat ini, `MAIL_FROM_ADDRESS=it@rapidinfrastruktur.com` dan `MAIL_FROM_NAME="EIMS Notification"`.

### C. Mekanisme Endpoint Graph yang Digunakan
1. **Pembuatan Draft**:
   - `POST https://graph.microsoft.com/v1.0/users/{senderEmail}/messages`
2. **Pengiriman Draft (HTTP 202 Accepted)**:
   - `POST https://graph.microsoft.com/v1.0/users/{senderEmail}/messages/{draftId}/send`
3. **Pengiriman Langsung (`sendMail`)**:
   - `POST https://graph.microsoft.com/v1.0/users/{senderEmail}/sendMail`
   - Digunakan oleh `sendRevision()` dan Symfony `MicrosoftGraphTransport` (`AppServiceProvider.php`).
4. **Pemeriksaan Rekonsiliasi Sent Items**:
   - `GET https://graph.microsoft.com/v1.0/users/{senderEmail}/mailFolders/sentitems/messages?...`
   - Digunakan oleh `sendInquiry()`, `sendFinalBookingConfirmation()`, dan `sendNotificationEmailWithAttachment()`.
5. **Inbound Polling**:
   - `GET https://graph.microsoft.com/v1.0/users/{senderEmail}/mailFolders/inbox/messages?...`
   - Digunakan untuk memeriksa balasan vendor pada inbox `mia@rapidinfrastruktur.com`.

### D. Permission Microsoft Graph yang Dibutuhkan
Berdasarkan implementasi kode aktual:
- **`Mail.Send`** (*Application Permission*): Diperlukan untuk mengirim draft (`/messages/{id}/send`) dan mengirim langsung (`/sendMail`).
- **`Mail.ReadWrite`** (*Application Permission*): Diperlukan untuk membuat draft (`/messages`), membaca status draft, memeriksa folder *Sent Items*, serta membaca dan mengunduh lampiran pada folder *Inbox*.

---

## 3. Inventarisasi Seluruh Email Sender dan Pemanggilnya

Berikut adalah inventarisasi menyeluruh seluruh pemanggil email di dalam repository EIMS:

| No | Modul / Fitur | File & Method Pemanggil | Jenis Komunikasi | Mail Service yang Digunakan | Sender Saat Ini | Sender yang Seharusnya | Risiko Perubahan |
|---|---|---|---|---|---|---|---|
| 1 | **Travel Management** — Inquiry Tiket/Hotel ke Vendor | [SendTravelInquiryEmailJob.php:103](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SendTravelInquiryEmailJob.php#L103) & [MicrosoftGraphMailService.php:239](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L239) (`sendInquiry`) | Eksternal (Vendor) | `MicrosoftGraphMailService` (REST Graph) | `mia@rapidinfrastruktur.com` | `mia@rapidinfrastruktur.com` | **Rendah**: Tetap dipertahankan, jangan diubah. |
| 2 | **Travel Management** — Permintaan Revisi Penawaran ke Vendor | [TravelInquiryController.php:464](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelInquiryController.php#L464) & [MicrosoftGraphMailService.php:544](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L544) (`sendRevision`) | Eksternal (Vendor) | `MicrosoftGraphMailService` (REST Graph) | `mia@rapidinfrastruktur.com` | `mia@rapidinfrastruktur.com` | **Rendah**: Tetap dipertahankan, jangan diubah. |
| 3 | **Travel Management** — Final Booking Confirmation ke Vendor | [TravelBookingController.php:444](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelBookingController.php#L444) & [MicrosoftGraphMailService.php:641](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L641) (`sendFinalBookingConfirmation`) | Eksternal (Vendor) | `MicrosoftGraphMailService` (REST Graph) | `mia@rapidinfrastruktur.com` | `mia@rapidinfrastruktur.com` | **Rendah**: Tetap dipertahankan, jangan diubah. |
| 4 | **Travel Management** — Inbound Thread Reply Notification (Internal ke Mia) | [MicrosoftGraphMailService.php:1201](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L1201) (`sendInboundThreadNotification`) | Internal (Thread ke Mia) | `MicrosoftGraphMailService` (REST Graph `/reply`) | `mia@rapidinfrastruktur.com` | `mia@rapidinfrastruktur.com` | **Rendah**: Khusus untuk thread vendor balasan, harus tetap di thread Mia. |
| 5 | **Travel Management** — Vendor Inbound Email Polling | [MicrosoftGraphMailService.php:1323](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L1323) (`pollActiveInquiries`) & [PollTravelInboundEmailsCommand.php:34](file:///c:/Users/it/Documents/projects/eims/app/Console/Commands/Travel/PollTravelInboundEmailsCommand.php#L34) | Inbound Reading | `MicrosoftGraphMailService` (REST Graph `/inbox/messages`) | Membaca inbox `mia@rapidinfrastruktur.com` | Membaca inbox `mia@rapidinfrastruktur.com` | **Rendah**: Tetap membaca mailbox Mia. |
| 6 | **Finance Travel** — Vendor Outstanding Report Email | [VendorOutstandingReportDeliveryService.php:331](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php#L331) & [SendVendorOutstandingReportEmailJob.php:56](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php#L56) | **Internal Company Notification** | `MicrosoftGraphMailService::sendNotificationEmailWithAttachment` | `mia@rapidinfrastruktur.com` | `eims-notification@rapidinfrastruktur.com` | **Sedang**: Perlu pemisahan parameter pengirim di `sendNotificationEmailWithAttachment`. |
| 7 | **HR Management** — Pengajuan Cuti (Leave Submitted) | [LeaveRequestController.php:164](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L164) & [LeaveSubmittedNotification.php:55](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveSubmittedNotification.php#L55) | **Internal Company Notification** | Laravel Notification (`['mail']` via Symfony Graph Transport) | `it@rapidinfrastruktur.com` (via `MAIL_FROM_ADDRESS`) | `eims-notification@rapidinfrastruktur.com` | **Rendah**: Cukup mengubah `MAIL_FROM_ADDRESS` di konfigurasi/env. |
| 8 | **HR Management** — Cuti Disetujui (Approved to Employee) | [LeaveRequestController.php:354, 403](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L354) & [LeaveApprovedEmployeeNotification.php:55](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedEmployeeNotification.php#L55) | **Internal Company Notification** | Laravel Notification (`['mail']` via Symfony Graph Transport) | `it@rapidinfrastruktur.com` (via `MAIL_FROM_ADDRESS`) | `eims-notification@rapidinfrastruktur.com` | **Rendah**: Cukup mengubah `MAIL_FROM_ADDRESS` di konfigurasi/env. |
| 9 | **HR Management** — Notifikasi Cuti ke HR Admin | [LeaveRequestController.php:360, 409](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L360) & [LeaveApprovedHrNotification.php:53](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveApprovedHrNotification.php#L53) | **Internal Company Notification** | Laravel Notification (`['mail']` via Symfony Graph Transport) | `it@rapidinfrastruktur.com` (via `MAIL_FROM_ADDRESS`) | `eims-notification@rapidinfrastruktur.com` | **Rendah**: Cukup mengubah `MAIL_FROM_ADDRESS` di konfigurasi/env. |
| 10 | **HR Management** — Cuti Ditolak (Rejected to Employee) | [LeaveRequestController.php:460](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L460) & [LeaveRejectedEmployeeNotification.php:55](file:///c:/Users/it/Documents/projects/eims/app/Notifications/LeaveRejectedEmployeeNotification.php#L55) | **Internal Company Notification** | Laravel Notification (`['mail']` via Symfony Graph Transport) | `it@rapidinfrastruktur.com` (via `MAIL_FROM_ADDRESS`) | `eims-notification@rapidinfrastruktur.com` | **Rendah**: Cukup mengubah `MAIL_FROM_ADDRESS` di konfigurasi/env. |
| 11 | **HR Management** — Permintaan Approval SPD (Manager & Cost Control) | [SpdController.php:478](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdController.php#L478), [SpdApprovalController.php:251](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php#L251) & [SpdApprovalResultNotification.php:40](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php#L40) | **Internal Company Notification** | Laravel Notification (`['mail']` via Symfony Graph Transport) | `it@rapidinfrastruktur.com` (via `MAIL_FROM_ADDRESS`) | `eims-notification@rapidinfrastruktur.com` | **Rendah**: Cukup mengubah `MAIL_FROM_ADDRESS` di konfigurasi/env. |
| 12 | **HR Management** — Hasil Approval/Rejection SPD (ke HR & Karyawan) | [SpdApprovalController.php:308, 321, 420, 479](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php#L308) & [SpdApprovalResultNotification.php:40](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php#L40) | **Internal Company Notification** | Laravel Notification (`['mail']` via Symfony Graph Transport) | `it@rapidinfrastruktur.com` (via `MAIL_FROM_ADDRESS`) | `eims-notification@rapidinfrastruktur.com` | **Rendah**: Cukup mengubah `MAIL_FROM_ADDRESS` di konfigurasi/env. |
| 13 | **HR Management** — Pengajuan & Hasil Approval SPD Report | [SpdReportController.php:486](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdReportController.php#L486), [SpdReportApprovalController.php:232, 241, 315](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdReportApprovalController.php#L232) & [SpdReportNotification.php:35](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdReportNotification.php#L35) | **Internal Company Notification** | Laravel Notification (`['mail']` via Symfony Graph Transport) | `it@rapidinfrastruktur.com` (via `MAIL_FROM_ADDRESS`) | `eims-notification@rapidinfrastruktur.com` | **Rendah**: Cukup mengubah `MAIL_FROM_ADDRESS` di konfigurasi/env. |

---

## 4. Pemetaan Email Internal vs Eksternal

```
                              ┌──────────────────────────────────────────┐
                              │            MICROSOFT 365 TENANT          │
                              │       Rapid Infrastruktur Indonesia      │
                              └─────────────────────┬────────────────────┘
                                                    │
                   ┌────────────────────────────────┴────────────────────────────────┐
                   │                                                                 │
                   ▼                                                                 ▼
┌──────────────────────────────────────┐                         ┌──────────────────────────────────────┐
│        EXTERNAL VENDOR MAILBOX       │                         │      INTERNAL NOTIFICATION MAILBOX   │
│     mia@rapidinfrastruktur.com       │                         │ eims-notification@rapidinfrastruktur │
└──────────────────┬───────────────────┘                         └──────────────────┬───────────────────┘
                   │                                                                │
   [MicrosoftGraphMailService REST]                                 [REST Graph & Symfony Graph Mailer]
                   │                                                                │
                   ├─► Travel Inquiry Outbound (Vendor)                             ├─► Vendor Outstanding Report
                   ├─► Revision Request Outbound (Vendor)                           ├─► Leave Request Notifications
                   ├─► Final Booking Confirmation (Vendor)                          ├─► SPD Approval Notifications
                   ├─► Inbound Polling (From Vendor Inbox)                          ├─► SPD Report Notifications
                   └─► Thread Reply Notification (Internal to Mia)                  └─► Future Internal Alerts/Reports
```

### A. Kebijakan Mailbox Eksternal (`mia@rapidinfrastruktur.com`)
- **Tujuan**: Menjaga reputasi komunikasi, identitas historis, dan alur balasan vendor rekanan travel yang telah berjalan lama.
- **Sifat**: *Two-way communication* (mengirim penawaran/konfirmasi dan menerima serta mem-parsing balasan vendor).
- **Sent Items**: Khusus menampung bukti pengiriman resmi tiket, reservasi hotel, dan penawaran vendor.

### B. Kebijakan Mailbox Internal (`eims-notification@rapidinfrastruktur.com`)
- **Tujuan**: Standarisasi identitas seluruh notifikasi operasional sistem EIMS kepada karyawan, manajer, direksi, dan auditor internal.
- **Sifat**: *One-way notification* / *System Mailbox* (tidak difungsikan untuk menerima balasan vendor).
- **Sent Items**: Khusus menampung rekonsiliasi pengiriman laporan keuangan internal dan notifikasi HR.

---

## 5. Analisis Queue dan Sent Items

### A. Perilaku Penentuan Sender Mailbox pada Queue Jobs
1. **`SendVendorOutstandingReportEmailJob`**:
   - Hanya menerima serialisasi ID log: `public int $deliveryLogId`.
   - Objek sender **TIDAK di-hardcode** ke dalam payload queue job.
   - Sender di-resolve saat job dieksekusi di worker (`handle()`):
     `SendVendorOutstandingReportEmailJob::handle()` → `VendorOutstandingReportDeliveryService::processDeliveryLog()` → `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()`.
   - **Dampak**: Jika konfigurasi sender diubah, job baru yang sedang antre saat worker dijalankan akan langsung menggunakan sender baru tanpa merusak payload job.
2. **`SendTravelInquiryEmailJob`**:
   - Hanya menerima serialisasi ID inquiry: `public int $inquiryId`.
   - Di method `handle()`, menyelesaikan `$senderEmail = $inquiry->sender_email ?: $graphService->getHoMailbox()`.
   - **Dampak**: Tetap stabil menggunakan `mia@rapidinfrastruktur.com`.
3. **Queue Notification HR (`LeaveSubmittedNotification`, `SpdApprovalResultNotification`, dll.)**:
   - Mengimplementasikan `ShouldQueue`.
   - Method `toMail()` dipanggil saat worker memproses job, dan alamat sender dibaca dari `config('mail.from.address')` saat eksekusi.
   - **Dampak**: Begitu konfigurasi diperbarui, semua notifikasi antrean berikutnya otomatis dikirim dari `eims-notification@rapidinfrastruktur.com`.

### B. Analisis Rekonsiliasi Sent Items & Idempotensi Retry
- Pada `sendNotificationEmailWithAttachment()`:
  - Sebelum mengirim, sistem membuat draft di `/v1.0/users/{senderEmail}/messages`. ID draft dicatat pada `notification_delivery_logs.graph_message_id`.
  - Jika worker mengalami *crash* atau *timeout* saat memanggil `/send`, pada *retry* berikutnya sistem mengecek draft pada endpoint `/v1.0/users/{senderEmail}/messages/{draftId}`.
  - Jika draft sudah tidak ada di folder Drafts (berarti telah dikirim oleh Exchange), sistem melakukan pencarian rekonsiliasi pada `/v1.0/users/{senderEmail}/mailFolders/sentitems/messages`.
  - **Kesimpulan Verifikasi**: Karena rekonsiliasi Sent Items Graph menggunakan variabel dinamis `{$senderEmail}`, memindahkan sender ke `eims-notification@rapidinfrastruktur.com` **tidak merusak logika rekonsiliasi**, asalkan pada saat retry digunakan `senderEmail` yang konsisten dengan saat draft dibuat.

---

## 6. Persyaratan Microsoft 365 Shared Mailbox

Berdasarkan audit teknis terhadap kode aktual dan dokumentasi Microsoft Graph API:

### A. Izin Aplikasi Microsoft Graph (Application Permissions)
Aplikasi EIMS saat ini menggunakan *Azure App Registration* dengan *Client Credentials*. Izin yang harus dipastikan ada pada App Registration di portal *Microsoft Entra ID* / *Azure Portal*:

1. **`Mail.Send`** (*Application Permission*):
   - Memberikan hak kepada aplikasi untuk mengirim email atas nama mailbox mana pun di tenant (termasuk `eims-notification@rapidinfrastruktur.com` dan `mia@rapidinfrastruktur.com`).
2. **`Mail.ReadWrite`** (*Application Permission*):
   - Memberikan hak untuk membuat draft, mengunggah lampiran, memeriksa status draft, dan membaca *Sent Items*.
3. **Status Admin Consent**:
   - Wajib berstatus *Granted for PT Rapid Infrastruktur Indonesia*.

### B. Karakteristik Shared Mailbox di Microsoft 365
- **Lisensi**:
  - Di Microsoft 365, *Shared Mailbox* dengan ukuran di bawah 50 GB **tidak memerlukan lisensi berbayar Exchange Online terpisah** jika tidak diakses secara login langsung oleh user interaktif.
  - Namun, objek mailbox tersebut tetap memiliki identitas *UserPrincipalName* di Microsoft Entra ID yang dapat diakses oleh Microsoft Graph App-Only Token.
- **Akses Langsung via Graph**:
  - Aplikasi yang memiliki izin aplikasi `Mail.Send` dan `Mail.ReadWrite` dapat langsung mengakses endpoint:
    `https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages`
    dan
    `https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail`
  - Tidak memerlukan kata sandi pengguna (*passwordless*) dan tidak memerlukan MFA karena menggunakan sertifikat/rahasia aplikasi (*client secret*).

### C. Exchange Online ApplicationAccessPolicy (PENTING)
- **Fakta Teknis**:
  - Secara default di Microsoft 365, izin aplikasi Graph berlaku untuk seluruh mailbox di tenant.
  - Namun, jika administrator Exchange Online sebelumnya pernah menerapkan kebijakan pembatasan akses aplikasi (*ApplicationAccessPolicy*) menggunakan PowerShell `New-ApplicationAccessPolicy` (untuk membatasi EIMS hanya boleh mengakses `mia@rapidinfrastruktur.com`), maka permintaan Graph ke `eims-notification@rapidinfrastruktur.com` akan menghasilkan error `HTTP 403 Forbidden` (`ErrorAccessDenied: Access is denied`).
- **Tindakan untuk Administrator M365**:
  - Administrator M365 perlu memastikan bahwa `eims-notification@rapidinfrastruktur.com` dimasukkan ke dalam *mail-enabled security group* yang diizinkan untuk App ID EIMS, atau memverifikasi dengan perintah PowerShell:
    ```powershell
    Test-ApplicationAccessPolicy -Identity "eims-notification@rapidinfrastruktur.com" -AppId "<MAIL_CLIENT_ID>"
    ```
    Hasil uji harus menunjukkan `AccessCheckResult : Granted`.

### D. Salinan Sent Items pada Shared Mailbox
- Agar tim internal (misalnya IT / GA / Finance) yang memiliki hak akses delegate ke Shared Mailbox di Outlook dapat melihat email laporan yang dikirimkan oleh sistem EIMS, administrator M365 disarankan mengaktifkan opsi salinan Sent Items pada mailbox tersebut:
  ```powershell
  Set-Mailbox -Identity "eims-notification@rapidinfrastruktur.com" -MessageCopyForSentAsEnabled $true
  ```

---

## 7. Rancangan Arsitektur Pemisahan Sender

### A. Konfigurasi Lingkungan (`.env` dan `config/`)
Tambahkan pemisahan konfigurasi yang terstruktur pada [config/services.php](file:///c:/Users/it/Documents/projects/eims/config/services.php) dan [config/mail.php](file:///c:/Users/it/Documents/projects/eims/config/mail.php):

```php
// config/services.php
'microsoft_graph' => [
    'tenant_id' => env('MAIL_TENANT_ID'),
    'client_id' => env('MAIL_CLIENT_ID'),
    'client_secret' => env('MAIL_CLIENT_SECRET'),

    // Mailbox Operasional Notifikasi Internal (Shared Mailbox Baru)
    'notification_mailbox' => env('MAIL_NOTIFICATION_ADDRESS', 'eims-notification@rapidinfrastruktur.com'),
    'notification_sender_name' => env('MAIL_NOTIFICATION_NAME', 'EIMS Notification'),

    // Mailbox Operasional Rekanan Vendor Travel (Tetap Mia)
    'vendor_mailbox' => env('MAIL_VENDOR_ADDRESS', 'mia@rapidinfrastruktur.com'),
    'vendor_sender_name' => env('MAIL_VENDOR_NAME', 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia'),
],
```

Dan perbarui nilai default `from` di [config/mail.php](file:///c:/Users/it/Documents/projects/eims/config/mail.php) atau file `.env`:
```env
MAIL_FROM_ADDRESS=eims-notification@rapidinfrastruktur.com
MAIL_FROM_NAME="EIMS Notification"
```

### B. Standardisasi pada `MicrosoftGraphMailService.php`
1. Tambahkan konstanta & accessor untuk mailbox notifikasi:
   ```php
   public const NOTIFICATION_OPERATIONAL_MAILBOX = 'eims-notification@rapidinfrastruktur.com';
   public const NOTIFICATION_OPERATIONAL_NAME = 'EIMS Notification';

   public function getNotificationMailbox(): string
   {
       return (string) config('services.microsoft_graph.notification_mailbox', self::NOTIFICATION_OPERATIONAL_MAILBOX);
   }

   public function getNotificationSenderName(): string
   {
       return (string) config('services.microsoft_graph.notification_sender_name', self::NOTIFICATION_OPERATIONAL_NAME);
   }
   ```
2. Tetapkan method `getHoMailbox()` / `getVendorMailbox()` tetap mengembalikan `mia@rapidinfrastruktur.com` untuk menjaga kompatibilitas ke belakang (*backward compatibility*) modul Travel Inquiry, Revision, dan Final Booking Confirmation.
3. Pada method `sendNotificationEmailWithAttachment(array $payload)`:
   Ubah resolusi sender agar secara default menggunakan mailbox notifikasi internal:
   ```php
   $senderEmail = trim((string) ($payload['sender_email'] ?? $this->getNotificationMailbox()));
   $senderName = trim((string) ($payload['sender_name'] ?? $this->getNotificationSenderName()));
   ```
4. Rekonsiliasi Sent Items dan draft creation pada `sendNotificationEmailWithAttachment()` otomatis mengikuti `$senderEmail` yang diberikan, sehingga rekonsiliasi langsung mengarah ke `eims-notification@rapidinfrastruktur.com`.

### C. Konsistensi Modul HR Management (Leave & SPD)
- Karena seluruh notifikasi HR (`LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `SpdApprovalResultNotification`, `SpdReportNotification`, dll.) dikirim melalui Laravel Notification Channel `['mail']`, Symfony Graph Transport secara otomatis menggunakan `config('mail.from.address')`.
- Dengan mengatur `MAIL_FROM_ADDRESS=eims-notification@rapidinfrastruktur.com`, seluruh email HR akan otomatis berpindah ke `eims-notification@rapidinfrastruktur.com` tanpa perlu mengubah kode controller atau kelas notifikasi HR satu per satu.

---

## 8. Daftar File yang Kemungkinan Perlu Diubah pada Tahap Implementasi

Berdasarkan rancangan minimal regresi di atas, file yang perlu disentuh pada tahap implementasi sangat terbatas dan terisolasi:

1. [config/services.php](file:///c:/Users/it/Documents/projects/eims/config/services.php):
   - Menambahkan key konfigurasi `notification_mailbox`, `notification_sender_name`, `vendor_mailbox`, `vendor_sender_name` di bawah `microsoft_graph`.
2. [app/Services/Travel/MicrosoftGraphMailService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php):
   - Menambahkan konstanta `NOTIFICATION_OPERATIONAL_MAILBOX` dan `NOTIFICATION_OPERATIONAL_NAME`.
   - Menambahkan helper method `getNotificationMailbox()` dan `getNotificationSenderName()`.
   - Mengubah baris 1839–1840 pada `sendNotificationEmailWithAttachment()` agar menggunakan `getNotificationMailbox()` (dengan opsi override via `$payload['sender_email']`).
3. [app/Services/Notification/VendorOutstandingReportDeliveryService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php):
   - Memastikan pemanggilan `sendNotificationEmailWithAttachment()` secara eksplisit menyertakan identitas sender `eims-notification@rapidinfrastruktur.com` atau memanfaatkan default service.
   - Mencatat sender aktif pada `attachment_meta['sender_email']` agar tersimpan permanen pada delivery log.
4. [.env.example](file:///c:/Users/it/Documents/projects/eims/.env.example):
   - Memperbarui dokumentasi variabel environment: `MAIL_FROM_ADDRESS=eims-notification@rapidinfrastruktur.com`, `MAIL_NOTIFICATION_ADDRESS`, dan `MAIL_VENDOR_ADDRESS`.
5. [tests/Feature/Notification/VendorOutstandingReportDeliveryEngineTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Notification/VendorOutstandingReportDeliveryEngineTest.php) & [VendorOutstandingManualSendAndLogUiTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Notification/VendorOutstandingManualSendAndLogUiTest.php):
   - Memperbarui assertion mock Graph pada pengujian agar memverifikasi URL endpoint `users/eims-notification@rapidinfrastruktur.com/...` untuk pengiriman laporan outstanding.

*Catatan: Seluruh file Travel Inquiry, Revision, Final Booking, dan Polling Controller TIDAK PERLU DIUBAH sama sekali.*

---

## 9. Risiko Regresi dan Mitigasinya

| Potensi Risiko | Tingkat Dampak | Skenario Terjadinya | Strategi Mitigasi Terverifikasi |
|---|---|---|---|
| **Exchange ApplicationAccessPolicy Blocking** | Tinggi | Jika M365 memiliki policy pembatasan yang belum memasukkan `eims-notification@rapidinfrastruktur.com`, Graph akan menolak dengan HTTP 403. | Administrator M365 wajib memverifikasi dengan `Test-ApplicationAccessPolicy` sebelum perubahan diterapkan di production. |
| **Gangguan Alur Komunikasi Vendor** | Tinggi | Jika pemisahan mailbox mengubah konfigurasi umum `HO_OPERATIONAL_MAILBOX`. | Mailbox `mia@rapidinfrastruktur.com` dipertahankan sebagai default untuk seluruh method travel (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, `pollActiveInquiries`). Pemisahan hanya menyasar `sendNotificationEmailWithAttachment` dan `config('mail.from.address')`. |
| **Draft Id Inconsistency pada Retry Job** | Sedang | Job outstanding report gagal di tengah jalan saat sender masih `mia`, lalu di-retry setelah sender beralih ke `eims-notification`. | Sistem penanganan `AmbiguousGraphDeliveryException` yang sudah ada akan mendeteksi status ambigu ini dan menghentikan pengiriman ganda secara aman. Selain itu, implementasi dilakukan saat antrean kosong. |
| **Kegagalan Assertion pada Test Suite Existing** | Rendah | Unit/feature test lama yang mengharapkan `mia@rapidinfrastruktur.com` pada payload Outstanding Report gagal. | Test suite `tests/Feature/Travel/` (seperti `CategoryEmailGraphTest`) memverifikasi email inquiry vendor sehingga tidak terpengaruh. Hanya test suite notifikasi yang diselaraskan dengan mailbox baru. |

---

## 10. Rekomendasi Tahapan Implementasi dan Testing

1. **Tahap 1: Verifikasi Kesiapan M365 oleh Administrator**
   - Pastikan mailbox `eims-notification@rapidinfrastruktur.com` aktif sebagai Shared Mailbox.
   - Pastikan App Registration EIMS memiliki hak akses ke mailbox tersebut (`Test-ApplicationAccessPolicy`).
2. **Tahap 2: Implementasi Konfigurasi & Service Update (Additive & Non-Breaking)**
   - Perbarui `config/services.php` dan `MicrosoftGraphMailService.php`.
   - Update `sendNotificationEmailWithAttachment()` agar menggunakan `getNotificationMailbox()`.
   - Pastikan default `getHoMailbox()` tetap mengarah ke `mia@rapidinfrastruktur.com`.
3. **Tahap 3: Automated Testing & Verifikasi Mock**
   - Jalankan `tests/Feature/Notification/VendorOutstandingReportDeliveryEngineTest.php`.
   - Jalankan `tests/Feature/Notification/VendorOutstandingManualSendAndLogUiTest.php`.
   - Jalankan seluruh regression suite travel: `tests/Feature/Travel/CategoryEmailGraphTest.php`, `BookingAndTicketTest.php`, `VendorInquiryTest.php`.
   - Pastikan seluruh 79 travel regression tests dan 46 notification tests lulus 100%.
4. **Tahap 4: Live Staging/Production Verification**
   - Kirim satu email manual Outstanding Report ke alamat email penguji internal.
   - Periksa header email: pastikan From adalah `EIMS Notification <eims-notification@rapidinfrastruktur.com>`.
   - Periksa bahwa vendor inquiry tetap terkirim dari `mia@rapidinfrastruktur.com`.

---

## 11. Kesimpulan dan Hal yang Memerlukan Persetujuan

### Kesimpulan Investigasi:
Pemisahan kedua mailbox Microsoft 365 dapat dilakukan secara **bersih, aman, dan tanpa merusak alur komunikasi vendor existing**.
- Modul Travel Management yang berkomunikasi dengan vendor eksternal akan tetap 100% menggunakan `mia@rapidinfrastruktur.com`.
- Modul internal (Vendor Outstanding Report, Leave, SPD) akan menggunakan `eims-notification@rapidinfrastruktur.com`.
- Risiko regresi sangat minim karena kode lama yang menangani komunikasi vendor tidak perlu dimodifikasi logika intinya.

### Hal yang Memerlukan Persetujuan Pengguna:
1. Menyetujui penambahan key konfigurasi `notification_mailbox` dan `vendor_mailbox` pada `config/services.php`.
2. Menyetujui pembaruan nilai default `MAIL_FROM_ADDRESS` menjadi `eims-notification@rapidinfrastruktur.com` untuk menyelaraskan notifikasi HR (Leave & SPD).
3. Menyetujui modifikasi terisolasi pada `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()` untuk menggunakan `getNotificationMailbox()`.
4. Konfirmasi dari administrator Microsoft 365 mengenai kesiapan izin mailbox `eims-notification@rapidinfrastruktur.com` terhadap App Registration EIMS.

---
**STATUS AKHIR: INVESTIGASI SELESAI — STOP.**  
Tidak ada perubahan kode aplikasi yang dilakukan pada tahap ini. Menunggu review dan persetujuan pengguna sebelum melanjutkan ke tahap implementasi.
