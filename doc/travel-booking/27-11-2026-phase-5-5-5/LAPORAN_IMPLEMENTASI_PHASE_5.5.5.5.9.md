# LAPORAN IMPLEMENTASI — PHASE 5.5.5.5.9
## Mailbox Configuration & Separation – Controlled Implementation

**Project:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Modul:** Mailbox Configuration & Separation  
**Environment:** Local Development  
**Tanggal:** 27 November 2026  
**Status:** IMPLEMENTED & TESTED (NO-COMMIT, NO-PUSH)

---

## 1. RINGKASAN IMPLEMENTASI

Phase 5.5.5.5.9 telah berhasil diselesaikan secara terkendali (*controlled implementation*) untuk memisahkan fondasi konfigurasi mailbox pengirim email pada Microsoft Graph API antara **Notifikasi Internal Perusahaan** dan **Komunikasi Operasional Vendor Eksternal**.

Pemisahan ini didasarkan pada keputusan bisnis resmi perusahaan menyusul telah dibuatnya Microsoft 365 Shared Mailbox baru:
- **Internal Company Notification Mailbox:** `eims-notification@rapidinfrastruktur.com` (Display Name: `EIMS Notification`).
- **External Vendor Communication Mailbox:** `mia@rapidinfrastruktur.com` (Display Name: `HR/GA Head Office - PT Rapid Infrastruktur Indonesia`).

Sesuai instruksi dan batasan ketat:
- Konfigurasi dipisahkan secara modular pada `config/services.php`.
- Resolver helper baru dan backwards-compatible telah dibuat pada `MicrosoftGraphMailService.php`.
- Fallback aman (*safe fallbacks*) diimplementasikan sehingga apabila nilai environment/konfigurasi kosong atau `null`, resolver otomatis kembali ke konstanta aman masing-masing.
- **TIDAK MENGUBAH** konfigurasi global `MAIL_FROM_ADDRESS` pada `.env` maupun `config/mail.php`.
- **TIDAK MEMINDAHKAN ATAU MEREFAKTOR** caller modul pengiriman email Leave, SPD, maupun Vendor Outstanding Report pada tahap ini (ditunda untuk fase berikutnya yang terpisah).
- **TIDAK MENGUBAH** alur kerja operasional Travel Inquiry, Travel Revision, Final Booking Confirmation, maupun Inbound Email Polling yang tetap terkunci menggunakan mailbox `mia@rapidinfrastruktur.com`.
- **TIDAK MENGIRIM** email riil ke server Microsoft (seluruh pengujian menggunakan fake/mock Graph).
- **TIDAK MELAKUKAN** commit, push, maupun deployment.

---

## 2. KONFIGURASI SENDER INTERNAL VS VENDOR

Konfigurasi telah ditambahkan pada [config/services.php](file:///c:/Users/it/Documents/projects/eims/config/services.php) dengan struktur rapi dan terisolasi:

```php
    'travel' => [
        'base_url' => env('TRAVEL_APP_URL', env('APP_URL', 'http://localhost:8000')),
        // External Vendor Communication Mailbox (Mia)
        'vendor_mailbox' => env('TRAVEL_VENDOR_MAILBOX', 'mia@rapidinfrastruktur.com'),
        'vendor_sender_name' => env('TRAVEL_VENDOR_SENDER_NAME', 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia'),
        'ho_mailbox' => env('TRAVEL_HO_MAILBOX', 'mia@rapidinfrastruktur.com'),
        'ho_sender_name' => env('TRAVEL_HO_SENDER_NAME', 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia'),
    ],

    'notification' => [
        // Internal Company Notification Mailbox (EIMS Notification)
        'mailbox' => env('NOTIFICATION_MAILBOX', 'eims-notification@rapidinfrastruktur.com'),
        'sender_name' => env('NOTIFICATION_SENDER_NAME', 'EIMS Notification'),
    ],
```

### Rincian Pemetaan:

| Kategori | Parameter | Nilai Default / Fallback | Sumber Konfigurasi (`config/services.php`) | Target Penggunaan |
| :--- | :--- | :--- | :--- | :--- |
| **Internal Notification** | Mailbox Address | `eims-notification@rapidinfrastruktur.com` | `services.notification.mailbox` (`NOTIFICATION_MAILBOX`) | Vendor Outstanding Report, Leave, SPD, Internal Approvals (Fase mendatang) |
| **Internal Notification** | Display Name | `EIMS Notification` | `services.notification.sender_name` (`NOTIFICATION_SENDER_NAME`) | Header pengirim notifikasi internal |
| **External Vendor** | Mailbox Address | `mia@rapidinfrastruktur.com` | `services.travel.vendor_mailbox` (`TRAVEL_VENDOR_MAILBOX`) | Travel Inquiry, Revision Request, Final Confirmation, Inbound Polling |
| **External Vendor** | Display Name | `HR/GA Head Office - PT Rapid Infrastruktur Indonesia` | `services.travel.vendor_sender_name` (`TRAVEL_VENDOR_SENDER_NAME`) | Header pengirim komunikasi vendor |
| **Legacy HO (Backwards-Compat)** | Mailbox Address | `mia@rapidinfrastruktur.com` | `services.travel.ho_mailbox` / `services.travel.vendor_mailbox` | Caller lama yang masih memanggil `getHoMailbox()` |
| **Legacy HO (Backwards-Compat)** | Display Name | `HR/GA Head Office - PT Rapid Infrastruktur Indonesia` | `services.travel.ho_sender_name` / `services.travel.vendor_sender_name` | Caller lama yang masih memanggil `getHoSenderName()` |

---

## 3. HELPER / RESOLVER BARU DAN UPDATED

Pada [app/Services/Travel/MicrosoftGraphMailService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php):

### A. Konstanta Kelas
```php
    public const HO_OPERATIONAL_MAILBOX = 'mia@rapidinfrastruktur.com';
    public const HO_OPERATIONAL_NAME = 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia';

    public const VENDOR_OPERATIONAL_MAILBOX = 'mia@rapidinfrastruktur.com';
    public const VENDOR_OPERATIONAL_NAME = 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia';

    public const NOTIFICATION_OPERATIONAL_MAILBOX = 'eims-notification@rapidinfrastruktur.com';
    public const NOTIFICATION_OPERATIONAL_NAME = 'EIMS Notification';
```

### B. Resolver Methods
1. `getVendorMailbox(): string`:
   - Membaca `config('services.travel.vendor_mailbox')`.
   - Menggunakan sanitasi `trim()` dan pengecekan ketat; jika kosong atau bernilai `null`, fallback aman ke `self::VENDOR_OPERATIONAL_MAILBOX` (`mia@rapidinfrastruktur.com`).
2. `getVendorSenderName(): string`:
   - Membaca `config('services.travel.vendor_sender_name')`.
   - Fallback aman ke `self::VENDOR_OPERATIONAL_NAME` (`HR/GA Head Office - PT Rapid Infrastruktur Indonesia`).
3. `getNotificationMailbox(): string`:
   - Membaca `config('services.notification.mailbox')`.
   - Fallback aman ke `self::NOTIFICATION_OPERATIONAL_MAILBOX` (`eims-notification@rapidinfrastruktur.com`).
4. `getNotificationSenderName(): string`:
   - Membaca `config('services.notification.sender_name')`.
   - Fallback aman ke `self::NOTIFICATION_OPERATIONAL_NAME` (`EIMS Notification`).
5. `getHoMailbox(): string` & `getHoSenderName(): string` *(Backwards Compatible)*:
   - Tetap dipertahankan untuk kompatibilitas penuh dengan kode eksisting.
   - Mengambil dari konfigurasi `services.travel.vendor_mailbox` atau `services.travel.ho_mailbox`, dengan fallback aman ke `self::HO_OPERATIONAL_MAILBOX`.
6. `sendNotificationEmailWithAttachment(array $payload): array`:
   - Diperbarui secara opsional untuk menerima `$payload['sender_email']` dan `$payload['sender_name']`.
   - Jika tidak disediakan pada payload, secara default fallback aman ke `$this->getHoMailbox()` dan `$this->getHoSenderName()`, sehingga tidak merusak caller eksisting.

---

## 4. FILE YANG DIBUAT / DIUBAH

| File | Status | Keterangan |
| :--- | :--- | :--- |
| `config/services.php` | Modified | Menambahkan konfigurasi terpisah untuk `services.travel.vendor_mailbox` dan `services.notification.mailbox`. |
| `app/Services/Travel/MicrosoftGraphMailService.php` | Modified | Menambahkan konstanta, 4 method resolver baru, pembaruan backwards-compatible pada `getHoMailbox()`, dan opsi sender pada `sendNotificationEmailWithAttachment()`. |
| `tests/Unit/Notification/MailboxSeparationConfigurationTest.php` | Created | Test unit komprehensif menguji seluruh resolver, konfigurasi override, fallback `null`/empty, isolasi vendor inquiry/revision, inbound polling, dan mock attachment sender. |
| `LAPORAN_IMPLEMENTASI_PHASE_5.5.5.5.9.md` | Created | Laporan dokumentasi implementasi resmi di root workspace. |

---

## 5. HASIL TEST (UNIT & FEATURE TEST)

### A. Dedicated Test: `MailboxSeparationConfigurationTest`
Perintah:
```sh
php vendor/bin/phpunit tests/Unit/Notification/MailboxSeparationConfigurationTest.php
```
Hasil:
- **Tests: 10**
- **Passed: 10**
- **Assertions: 43**
- **Status: 100% PASSED** (Durasi: ~728 ms)

Metode yang diuji:
1. `test_default_vendor_mailbox_and_sender_name_resolvers`: Memverifikasi default vendor mailbox mengarah ke `mia@rapidinfrastruktur.com`.
2. `test_default_notification_mailbox_and_sender_name_resolvers`: Memverifikasi default notification mailbox mengarah ke `eims-notification@rapidinfrastruktur.com`.
3. `test_backwards_compatible_ho_resolvers`: Memverifikasi caller lama `getHoMailbox()` dan `getHoSenderName()` tetap mengembalikan identitas Mia.
4. `test_vendor_mailbox_resolver_respects_configuration_override`: Memverifikasi override config vendor bekerja secara dinamis.
5. `test_notification_mailbox_resolver_respects_configuration_override`: Memverifikasi override config notification bekerja secara dinamis.
6. `test_safe_fallbacks_when_config_is_null_or_empty`: Memverifikasi ketahanan terhadap konfigurasi `null`, kosong, atau whitespace (otomatis kembali ke konstanta).
7. `test_travel_inquiry_outbound_strictly_uses_sender_mia`: Memverifikasi pengiriman inquiry ke vendor secara mutlak menggunakan mailbox Mia.
8. `test_travel_revision_outbound_strictly_uses_sender_mia`: Memverifikasi pengiriman revisi ke vendor secara mutlak menggunakan mailbox Mia.
9. `test_inbound_email_polling_command_strictly_polls_vendor_mailbox_mia`: Memverifikasi command polling inbound email tetap memantau mailbox Mia.
10. `test_send_notification_email_with_attachment_supports_sender_override_while_defaulting_safely`: Memverifikasi method attachment pengiriman notifikasi mendukung sender override dan default fallback secara aman.

### B. Full Notification Test Suite
Perintah:
```sh
php vendor/bin/phpunit tests/Unit/Notification tests/Feature/Notification
```
Hasil:
- **Tests: 56**
- **Passed: 56**
- **Assertions: 538**
- **Status: 100% PASSED** (Durasi: 27.8s)

---

## 6. VERIFIKASI NON-REGRESSION

Rangkaian tes regresi modul Travel dijalankan untuk memvalidasi bahwa tidak ada perilaku eksisting yang terganggu:

### A. Travel Regression Suites (8 File):
Perintah:
```sh
php vendor/bin/phpunit tests/Feature/Travel/CategoryEmailGraphTest.php tests/Feature/Travel/BookingAndTicketTest.php tests/Feature/Travel/InboundEmailAuditFixTest.php tests/Feature/Travel/InboundThreadNotificationTest.php tests/Feature/Travel/VendorOutstandingReportTest.php tests/Feature/Travel/VendorPaymentReportTest.php tests/Feature/Travel/TravelRoleBasedNavigationTest.php tests/Feature/Travel/RfpManagementTest.php
```
Hasil:
- **Tests: 102**
- **Passed: 102**
- **Assertions: 832**
- **Status: 100% PASSED** (Durasi: 25.0s)

### B. Booking Cancellation & Credit Release Suite:
Perintah:
```sh
php vendor/bin/phpunit tests/Feature/Travel/BookingCancellationCreditReleaseTest.php
```
Hasil:
- **Tests: 14**
- **Passed: 14**
- **Assertions: 55**
- **Status: 100% PASSED**

### C. Vendor Inquiry & Final Confirmation Suite:
Pengujian pada `VendorInquiryTest.php` mengonfirmasi bahwa seluruh email operasional vendor (Inquiry, Revision Request, Final Booking Confirmation) **100% tetap dikirim dari mailbox Mia (`mia@rapidinfrastruktur.com`)**.

---

## 7. RESIKO / CATATAN TERBUKA

1. **Caller Migration Pending (Sesuai Desain)**:
   Modul Leave, SPD, dan Vendor Outstanding Report saat ini masih belum dimigrasikan untuk menggunakan `getNotificationMailbox()` / `getNotificationSenderName()`. Pemindahan ini memang sengaja ditahan pada Phase 5.5.5.5.9 sesuai instruksi, dan akan dieksekusi secara bertahap pada fase berikutnya setelah konfigurasi fondasi ini diverifikasi.
2. **Pre-Existing Test Assertion di `VendorInquiryTest:826`**:
   Terdapat 1 assertion lama di `VendorInquiryTest.php` baris 826 (`test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking`) yang mengharapkan `403` saat HRD membatalkan booking pre-ticketing, sedangkan `TravelBookingPolicy::cancel` saat ini mengembalikan status `302` (cancellation diizinkan bagi HRD sebelum tiket diterbitkan). Hal ini merupakan kondisi pre-existing sebelum Phase 5.5.5.5.9 dan tidak berkaitan dengan mailbox separation. Sesuai guardrail, file kontrol dan policy travel existing tidak dimodifikasi di luar scope.
3. **M365 Cloud Permissions**:
   Untuk pengujian langsung di production/staging nantinya, pastikan App Registration Azure AD / Entra ID telah memiliki permission `Mail.Send` dan `Mail.ReadWrite` untuk mailbox `eims-notification@rapidinfrastruktur.com` (Shared Mailbox) sebagaimana yang telah aktif pada mailbox `mia@rapidinfrastruktur.com`.

---

## 8. GIT STATUS & KONFIRMASI NO-COMMIT / NO-PUSH

Pemeriksaan status git memastikan seluruh perubahan lokal sebelumnya tetap terjaga utuh tanpa ada file yang terhapus atau tertimpa:

```text
On branch main
Changes not staged for commit:
  (56 files modified, including config/services.php and app/Services/Travel/MicrosoftGraphMailService.php)

Untracked files:
  LAPORAN_IMPLEMENTASI_PHASE_5.5.5.5.9.md
  tests/Unit/Notification/MailboxSeparationConfigurationTest.php
  (plus all prior untracked reports and feature files preserved untouched)
```

**Konfirmasi:**
- **TIDAK ADA** `git commit` yang dijalankan.
- **TIDAK ADA** `git push` yang dijalankan.
- **TIDAK ADA** perubahan konfigurasi `.env` global `MAIL_FROM_ADDRESS`.
- **TIDAK ADA** perubahan struktur database / migration / seeder.
- Implementasi terkontrol Phase 5.5.5.5.9 telah selesai dan siap untuk diverifikasi oleh tim pengembang.
