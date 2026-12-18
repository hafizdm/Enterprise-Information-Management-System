# Payment Report Table UI Redesign — EIMS (UNSLOP)

**Tanggal:** 09 Desember 2026  
**Target URL:** `/travel/finance/payment-report` (`VendorPaymentReportController@index`)  
**Pendekatan:** UNSLOP Design Principles & EIMS Enterprise Design System  

---

## 1. Ringkasan Perubahan UI & Typography

1. **Header & Action Toolbar:**
   - Menambahkan breadcrumb `Dashboard / Finance Monitoring RFP / Vendor Payment Report`, judul `Vendor Payment Report` (`24px`, `700`, `#142B4A`), chip `Finance Report`, chip basis tanggal (`.vpr-basis-chip` yang responsif membungkus rapi di mobile `390px`), serta tombol `Export Excel (.xlsx)` dan `Export PDF` dengan tinggi seragam `36px`.
2. **4 Summary KPI Cards (`Total Payment`, `Total Paid RFP`, `Total DPP Paid`, `Total VAT Paid`):**
   - Menyeragamkan tinggi kartu, label sentence-case 1 baris (`12px`), ikon box netral `30×30px` (`#F8FAFC`, border `#E2E8F0`), dan angka `JetBrains Mono` (`tabular-nums`, `19px`, `600`).
3. **Filter Toolbar (Disamakan dengan `/travel/finance/rfps`):**
   - Menggunakan CSS Grid responsif (`.vpr-filter-grid`, pola yang sama dengan `.ef-filter-grid` di `travel/finance/rfps/index.blade.php`): 5 kolom di desktop (`>=1200px`), 2 kolom di tablet (`>=768px`), dan 1 kolom di mobile (`<768px`).
   - Urutan kontrol: `Pencarian` (icon search di kiri dalam `.input-group`, label di atas input), `Vendor`, `Payment Status`, `Date Basis` (`Payment Date (paid_at)` / `RFP Date (rfp_date)`), dan `Date Range (Start – End)` dengan dua input tanggal serta pemisah `s/d` yang sejajar pada tinggi `36px`, radius `8px`, border `#CBD5E1`, dan font `13px`.
   - Footer filter (`.vpr-filter-footer`) menempatkan catatan Date Basis di kiri dan tombol `Reset` serta `Apply Filter` rata kanan pada baris yang sama di desktop (`1440px` dan `1366px`).
4. **Tabel Pembayaran Vendor (12 Kolom):**
   - Menghapus `table-bordered` yang padat dan menggantinya dengan separator horizontal tipis `#F1F5F9` serta header netral `#F8FAFC` (`11.5px`, `600`).
   - Memperbaiki proporsi lebar minimum tabel dari `1440px` menjadi `1120px` dan menerapkan sticky `Action` column (`.vpr-col-sticky-action` sticky di desktop/tablet, `position: static` di mobile `<= 575.98px`).
   - Menggunakan tipografi terstruktur: `Inter` (`13px`, `500`) untuk nama vendor dan `JetBrains Mono` (`tabular-nums`) untuk nomor urut, tanggal, kode vendor, nomor RFP, nomor invoice, serta seluruh nominal Rupiah rata kanan (`DPP`, `VAT`, `Payment Amount` `#142B4A` `600`).
   - Mengganti badge status solid mencolok menjadi `.vpr-status-pill` ber-dot semantik 6px (`Paid`, `Unpaid`, `Cancelled`).
5. **Pagination Footer:**
   - Mempertahankan `Showing X–Y of Z records`, selector `#vpr_per_page_select` (`5 / 10 / 25 / 50 / 100`) dengan panah native tunggal yang bersih, serta pagination ellipsis tunggal tanpa bingkai (`ed-page-ellipsis`).

---

## 2. Daftar File yang Diubah

| File | Perubahan |
| :--- | :--- |
| [vendor_payments.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_payments.blade.php) | Redesign lengkap tampilan halaman, 4 KPI cards, filter toolbar, tabel 12 kolom, status pills, sticky Action column, dan pagination ellipsis. |

*(Tidak ada perubahan pada `VendorPaymentReportController`, `VendorPaymentReportService`, query, perhitungan, export Excel/PDF, maupun database.)*

---

## 3. Hasil Pengujian Fungsional

1. **PHP Lint (`php -l`):** `resources/views/travel/finance/reports/vendor_payments.blade.php` lulus tanpa syntax error.
2. **Automated Test (`VendorPaymentReportTest`):**
   - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/VendorPaymentReportTest.php`
   - **Hasil:** **PASSED** (`10 tests, 177 assertions`).
   - Memverifikasi seluruh filter (`date_basis`, `date_from`, `date_to`, `vendor_id`, `status`, `search`), sorting, pagination (`per_page`), summary KPIs, export Excel/PDF, dan kontrol akses role.

---

## 4. Hasil Pemeriksaan Visual & Responsive

Diverifikasi melalui browser preview lokal (`http://127.0.0.1:8113/after.html`) pada **1440x900**, **1366x768**, **768x1024**, dan **390x844**:
- `0` console error, `0` failed network request, dan `0px` page-level horizontal overflow di seluruh 4 ukuran viewport (termasuk setelah perbaikan `.vpr-basis-chip` pada `390x844`).
- Seluruh 4 KPI card memiliki tinggi seragam per baris (`116.79px` @ 1440/768/390, `132.88px` @ 1366).
- Tabel 12 kolom tampil bersih dengan sticky `Action` di desktop/tablet dan scroll independen di `.vpr-table-wrap` tanpa melebarkan halaman.
- Footer menampilkan `Showing 1–5 of 65 records`, dropdown `#vpr_per_page_select` yang rapi, dan pagination `[Previous] [1] [2] [3] [4] [5] ... [7] [Next]`.

### Bukti Screenshot (Host-Verified)
- Before (`1440x900`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/202b2647-7768-4e4a-b8f8-2ee27dc082bb/final_step_6.png`
- After Filter Alignment (`1366x768`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/075de865-f18f-4686-8643-5a1236f8c971/final_step_24.png`

---

## 5. Kendala / Temuan Minor

- Pada `webview_browser` headless Windows, ketiga `<select>` pada filter toolbar tetap memunculkan panah native kecil di bawah teks selain chevron kanan `.form-select`, sedangkan `#vpr_per_page_select` tampil dengan satu panah tunggal yang bersih. Seluruh fungsi filter, lebar grid (`0px` overflow di `1440px`, `1366px`, `768px`, `390px`), dan alignment tombol (`Reset` & `Apply Filter` rata kanan) berjalan normal.
