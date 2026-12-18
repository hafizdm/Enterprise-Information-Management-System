# PHASE 6.7 — RESTORE VENDOR INQUIRY EMAIL VISUAL DESIGN

**Tanggal:** 10 Desember 2026  
**Target:** `resources/views/emails/travel/inquiry.blade.php` *(Vendor Inquiry Email only)*  
**Status:** **PASS** *(Desain visual awal 840px & logo Rapid dipulihkan; seluruh fungsi Phase 6.7 dipertahankan; Final Booking Confirmation dan halaman EIMS lainnya tidak diubah)*

---

## 1. Hasil Audit

1. **Perubahan Desain yang Teridentifikasi pada `inquiry.blade.php`:**
   - Pada Phase 6.7.2, lebar container luar email diubah dari desain awal `width="840"` (`max-width:840px`) menjadi `width="960"` (`max-width:960px`).
   - Pada tag `<img src="{{ asset('images/company-logo.png') }}" ...>`, `style="display:block; width:100%; max-width:240px; height:auto; border:0;"` berisiko melebar pada email client seperti Classic Outlook Desktop yang mengabaikan `max-width` dan membaca `width:100%`.
2. **Desain Awal yang Dipulihkan / Dipertahankan:**
   - Container luar dikembalikan ke `width="840"` dan `max-width:840px` (tetap mempertahankan `table-layout:fixed;` dari Phase 6.7.4 agar horizontal scroll tabel penumpang tetap terkunci di dalam wrapper tanpa melebarkan kartu email).
   - Logo `public/images/company-logo.png` (`alt="RAPID"`, `width="240"`) menggunakan `style="display:block; width:240px; max-width:100%; height:auto; border:0;"` sehingga tampil tepat `240px` di Outlook/Desktop dan responsif di mobile `390px`.
   - Font `Arial, Helvetica, sans-serif`, ukuran font (`20px`, `16px`, `14px`, `12px`, `11px`), warna (`#1769aa`, `#1e293b`, `#273444`, `#64748b`, `#f4f6f8`, `#f8fafc`), border header `3px solid #1769aa`, padding `28px 32px`, dan footer `16px 32px` dipertahankan sesuai desain awal.

---

## 2. File yang Diubah

| File | Perubahan |
| :--- | :--- |
| [inquiry.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/emails/travel/inquiry.blade.php) | Mengembalikan lebar container luar ke `width="840"` (`max-width:840px; table-layout:fixed;`) dan menyesuaikan style logo Rapid menjadi `width:240px; max-width:100%;` untuk kompatibilitas Outlook & mobile. |

*(Tidak ada perubahan pada `final-booking-confirmation.blade.php`, `MicrosoftGraphMailService.php`, controller, service, database, migration, `.env`, maupun halaman EIMS lainnya.)*

---

## 3. Fungsionalitas Phase 6.7 yang Dipertahankan

- Kolom `Place of Birth` dan `Date of Birth` (dengan fallback `-`) pada seluruh 4 kategori (`flight`, `hotel`, `ground_transport`, `other`).
- `Catatan Tambahan` bersumber dari `$travelRequest->requestor_notes` dan disembunyikan apabila kosong.
- Penghapusan informasi internal (`Project / Cost Center`, `Kategori Perjalanan`, dan `Rencana Tiket`).
- Subject email Vendor Inquiry yang sudah diperbarui (`TravelInquiry::buildVendorEmailSubject()`).

---

## 4. Hasil Pengujian Automated (`Mail::fake()` & `Http::fake()`)

- **PHP Lint (`php -l`):** `resources/views/emails/travel/inquiry.blade.php` lulus tanpa syntax error.
- **Automated Tests:**
  - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/VendorEmailPassengerBirthInfoTest.php tests/Feature/Travel/VendorInquiryTest.php tests/Feature/Travel/CategoryEmailGraphTest.php`
  - **Hasil:** **PASSED** (`78 tests, 424 assertions`).
  - Tidak ada email sungguhan yang dikirim selama pengujian.

---

## 5. Hasil Verifikasi Visual (4 Kategori Email)

Diverifikasi melalui preview lokal (`http://127.0.0.1:8114`) untuk `flight.html`, `hotel.html`, `ground_transport.html`, dan `other.html` pada viewport **1440x900**, **760x900**, dan **390x844**:
- Logo PT Rapid Infrastruktur Indonesia (`company-logo.png`) ter-render normal (`240 × 105.33 px`) dengan `0` console error.
- Lebar kartu email: `840px` di `1440x900`, `721px` di `760x900`, dan `351px` di `390x844` dengan `0px` page-level horizontal overflow.
- Tabel penumpang pada seluruh 4 kategori melakukan scroll horizontal bersih di dalam wrapper `div[style*="overflow-x:auto"]`.

### Bukti Screenshot (Host-Verified)
- `flight.html` (`1440x900`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/925f47bb-e33d-4253-80ca-edb8967a0d4e/final_step_9.png`
