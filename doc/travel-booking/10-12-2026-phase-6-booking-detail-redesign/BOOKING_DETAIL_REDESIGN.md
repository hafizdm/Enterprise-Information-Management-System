# Phase 6 — Travel Booking Detail UI/UX Redesign (UNSLOP)

- **Target Halaman:** `/travel/bookings/{id}` (`resources/views/travel/bookings/show.blade.php`)
- **Tanggal:** 10 Desember 2026
- **Status:** Completed & Verified

---

## 1. Ringkasan Perubahan Visual

Redesign dilakukan secara terisolasi pada `resources/views/travel/bookings/show.blade.php` menggunakan scope `.booking-detail-shell` agar selaras dengan **EIMS Enterprise Design System** dan prinsip **UNSLOP**, tanpa mengubah controller, service, route, database, business logic, maupun modul/halaman lain.

### Perubahan Utama:
1. **Page Header & Breadcrumb**
   - Menyeragamkan breadcrumb (`Travel Management / Booking & Tiket / {booking_number}`) dan hierarki judul halaman dengan tipografi `Inter` + `JetBrains Mono` (`tabular-nums`).
   - Mengganti pill solid biru duplikat pada header menjadi `.ed-meta-chip` netral untuk kategori layanan dan `.ed-status-pill` dengan dot semantik 6px untuk status booking.
   - Merapikan toolbar tombol aksi (`.ed-header-actions`) dengan sistem tombol `.ed-btn`, `.ed-btn-primary`, `.ed-btn-outline-danger`, dan `.ed-btn-outline-warning`.
2. **Rincian Booking & Plafon Kredit Rekanan**
   - Menata ulang card `Rincian Booking & Rekanan` (`.ed-card`) dengan grid label/nilai yang rapi (`.ed-field-label` dan `.ed-field-value`).
   - Menghilangkan border kiri tebal pada card `Status Plafon Kredit Rekanan`, menggantinya dengan `.ed-credit-tile` yang seragam serta progress bar yang proporsional. Seluruh ID elemen (`#vendorCreditLimitSection`, `#creditLimitDisplay`, `#reservedCreditDisplay`, `#usedCreditDisplay`, `#availableCreditDisplay`) tetap dipertahankan.
3. **Tabel Layanan Dipesan (Fokus Utama)**
   - Menghapus `table-bordered` yang menyebabkan tabel melebar berlebih (`1720.3px` pada kondisi sebelum redesign) dan menggantinya dengan garis pemisah horizontal tipis (`#F1F5F9`) serta hover state halus (`#F8FAFC`).
   - Menambahkan wrapper `.booking-services-scroll-wrapper` (`max-height: 440px; overflow-x: auto; overflow-y: auto;`) dan sticky header (`position: sticky; top: 0; z-index: 2;`) pada `.booking-services-table` (`min-width: 1140px`) sehingga horizontal scrolling terisolasi di container tabel dan header tetap terlihat saat scroll.
   - Menyelaraskan chip jenis layanan (`.ed-type-chip`), arah perjalanan (`.ed-seg-chip`), travel purpose (`.ed-purpose-chip`), biaya rata kanan dengan `JetBrains Mono` (`tabular-nums`), serta status pill semantik.
4. **Riwayat Komunikasi Email, Berkas Tiket / Voucher Terbit, & Form Unggah**
   - Merapikan tampilan `Riwayat Komunikasi Email Konfirmasi & Tiket`.
   - Menyeragamkan tabel `Berkas Tiket / Voucher Terbit` dengan `.ed-table` dan tombol aksi satu baris (`.ed-btn-row` untuk `Unduh`, `Revisi`, dan `Verifikasi`).
   - Merapikan form `Unggah Berkas Tiket / Voucher dari Rekanan Vendor` dengan `.form-control` dan `.form-select` (`height: 36px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;`) agar tidak membungkus dua baris dan tidak bertabrakan dengan helper text pada layar sempit.

---

## 2. File yang Diubah

- [`resources/views/travel/bookings/show.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/bookings/show.blade.php)

*(Tidak ada perubahan pada controller, route, service, email template, database, migration, seeder, `.env`, maupun halaman EIMS lainnya.)*

---

## 3. Hasil Pengujian & Verifikasi

### A. Syntax & Regression Tests
- `php -l resources/views/travel/bookings/show.blade.php`: **No syntax errors detected**
- `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/BookingUiGuidanceAndOperatorAlertsTest.php tests/Feature/Travel/PassengerTravelPurposeTest.php tests/Feature/Travel/QuotationPassengerMappingTest.php tests/Feature/Travel/SenderMailboxCcExclusionTest.php`:
  - **Passed:** `35 tests, 35 passed, 296 assertions`

### B. Verifikasi Visual Browser (`http://127.0.0.1:8116/after.html`)
Diperiksa pada 4 viewport: `1440x900`, `1366x768`, `768x1024`, dan `390x844`.
- **Console Errors:** `0` di seluruh viewport.
- **Page-Level Horizontal Overflow:** `0` di seluruh viewport (`html` width = `1425px` @1440, `1351px` @1366, `753px` @768, `375px` @390).
- **Tabel Layanan Dipesan:** Horizontal scroll terisolasi di dalam `.booking-services-scroll-wrapper`, sticky header aktif, seluruh kolom kanan (`Jadwal Keberangkatan`, `Booking Reference / PNR`, `Biaya`, `Status`) terbaca jelas tanpa overlap.
- **Tabel Berkas Tiket:** Tombol `Unduh` tampil rapi satu baris pada seluruh viewport.
- **Catatan Observasi Minor (Webview Native Select):** Pada webview Chromium headless yang digunakan untuk preview, elemen `<select class="form-select">` bawaan masih menampilkan ikon panah kecil di sudut kiri bawah (sudah ada sejak baseline sebelum redesign) dan opsi teks panjang pada lebar sempit (`390px`/`768px`) terpotong tanpa ellipsis visual di dekat chevron kanan, namun tinggi kontrol tetap konsisten `36px` tanpa menabrak helper text.

### C. Bukti Screenshot
- **Before (Baseline):** `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/c01f4343-d22b-4304-9075-9ff1328c998b/final_step_10.png`
- **After (Layanan Dipesan & Email History @1440x900):** `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/d19dc488-f875-4147-a403-165894be40e5/final_step_47.png`
- **After (Berkas Tiket & Upload Form @1440x900):** `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/d19dc488-f875-4147-a403-165894be40e5/final_step_66.png`
