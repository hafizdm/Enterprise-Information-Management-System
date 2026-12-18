# Implementation Report: Exclude Sender Mailbox from Automatic CC Recipients

**Date:** 2026-12-09
**Reference Investigation:** `doc/travel-booking/09-12-2026-final-booking-confirmation-sender-cc-investigation/INVESTIGATION_SENDER_EMAIL_IN_CC.md`
**Status:** Implemented & Verified

---

## 1. Root Cause

`MicrosoftGraphMailService::resolveRequesterCcRecipients(TravelRequest $tr)` mengumpulkan daftar alamat email pemohon/employee (termasuk `creator` dari `TravelRequest` dan `SPD`) untuk ditampilkan pada UI modal/form serta digunakan sebagai CC internal, namun sebelumnya **tidak mengecualikan** mailbox pengirim (`$this->getHoMailbox()`, yaitu `mia@rapidinfrastruktur.com`).

Akibatnya, saat akun employee Mia Agustina menjadi `creator` atau bagian dari `TravelRequest`/`SPD`, alamat `mia@rapidinfrastruktur.com` muncul pada daftar *Penerima Tembusan (CC Otomatis)* di UI (`bookings/show`, `inquiries/create`, `inquiries/show`), meskipun pada payload akhir ke Microsoft Graph sudah disaring oleh `mergeCategoryCcRecipients()`.

---

## 2. Implementasi

Pada `app/Services/Travel/MicrosoftGraphMailService.php` di dalam method `resolveRequesterCcRecipients()` (baris 174–187):
- Mengambil `$senderMailbox = strtolower(trim($this->getHoMailbox()));`.
- Menambahkan kondisi `$email !== $senderMailbox` pada closure `$addRecipient` setelah normalisasi `strtolower(trim((string) $rawEmail))`.
- Mempertahankan mekanisme deduplication (`!isset($recipients[$email])`), validasi email (`filter_var`), `STATIC_CC_MAILBOX` (`iwan.krisnawan@rapidinfrastruktur.com`), dan seluruh sumber penerima CC employee/passenger lainnya.
- Tidak mengubah database, migration, `.env`, `MAIL_FROM_ADDRESS`, `sendInboundThreadNotification()`, Sent Items Reconciliation, Thread Matching, maupun internal notification engine.

---

## 3. File yang Berubah

| File | Jenis Perubahan | Ringkasan |
| --- | --- | --- |
| `app/Services/Travel/MicrosoftGraphMailService.php` | Modified | Mengecualikan `$this->getHoMailbox()` (case-insensitive & trimmed) di `resolveRequesterCcRecipients()`. |
| `tests/Feature/Travel/SenderMailboxCcExclusionTest.php` | Added | Automated tests untuk verifikasi pengecualian sender mailbox (case-insensitive + whitespace), deduplication, static CC Iwan, konsistensi UI (`bookings.show`, `inquiries.create`, `inquiries.show`), dan payload Graph dengan `Mail::fake()` & `Http::fake()`. |

---

## 4. Hasil Pengujian & Verifikasi

- **PHP Syntax Check (`php -l app/Services/Travel/MicrosoftGraphMailService.php`):** Lolos tanpa syntax error.
- **Focused Test (`tests/Feature/Travel/SenderMailboxCcExclusionTest.php`):**
  - `2 tests, 11 assertions — PASSED`.
  - Memverifikasi pengecualian `  MIA@RapidInfrastruktur.COM  `, deduplication `andi.pratama@rapidinfrastruktur.com`, tetap sertanya `iwan.krisnawan@rapidinfrastruktur.com`, serta konsistensi antara `ccRecipients` di UI (`travel.inquiries.create`, `travel.inquiries.show`, `travel.bookings.show`) dan `ccRecipients` pada payload Microsoft Graph `sendFinalBookingConfirmation()`.
- **Regression Tests (`SenderMailboxCcExclusionTest`, `CategoryEmailGraphTest`, `VendorEmailPassengerBirthInfoTest`, `InboundThreadNotificationTest`, `VendorInquiryTest`):**
  - `89 tests, 475 assertions — PASSED` (`16683ms`).
- **Konfirmasi Pengiriman Email:** Tidak ada email sungguhan yang dikirim; seluruh pengujian menggunakan `Mail::fake()` dan `Http::fake()`.
