# Finance Dashboard UI/UX Redesign — EIMS (UNSLOP)

**Tanggal:** 09 Desember 2026  
**Scope:** Travel Finance Dashboard (`/` untuk role dengan permission `travel.finance-dashboard-view`)  
**Pendekatan:** UNSLOP Design Principles & EIMS Enterprise Design System  

---

## 1. Ringkasan Perubahan UI

1. **Header Dashboard & Filter Periode:**
   - Merapikan header `Dashboard` di `dashboard.blade.php` (mengganti teks statis `September 2026` dengan `now()->format('F Y')` serta menambahkan pembatas tipis `#E2E8F0`).
   - Menyusun ulang header `Travel Finance Dashboard` + chip `Finance & Executive Access`, date range aktif (`dd M Y – dd M Y`), dan dropdown filter periode (`All`, `This Year`, `Monthly`, `Weekly`, `Daily`) agar sejajar di desktop dan tersusun rapi tanpa overflow di tablet/mobile.
   - Merapikan sub-form filter (`Monthly`, `Weekly`, `Daily`) dengan card ber-border tipis `#E2E8F0` dan radius `10px`.
2. **5 KPI Summary Cards:**
   - Mempertahankan seluruh 5 KPI dan formula perhitungan tanpa perubahan (`Total Invoiced`, `Paid Expenses`, `Current Outstanding`, `Outstanding (Cut-off)`, `Total VAT (PPN)`).
   - Mengganti label uppercase yang sebelumnya membungkus menjadi 2 baris pada `Current Outstanding` & `Outstanding (Cut-off)` menjadi label sentence-case 1 baris (`12px`, `white-space: nowrap`) sehingga seluruh 5 kartu memiliki tinggi (`115.49px`) dan ritme vertikal yang seragam.
   - Menggunakan tipografi `JetBrains Mono` (`tabular-nums`) untuk seluruh nominal Rupiah dan ikon box netral `30×30px` (`#F8FAFC`, border `#E2E8F0`) dengan warna semantik yang konsisten.
3. **Expense Trend & Cost Center Breakdown:**
   - Menyamakan tinggi kedua panel pada baris tengah (`h-100`, `423.39px` pada `1440px` dan `456.64px` pada `1366px`) agar sejajar bottom-to-bottom.
   - Mempertahankan basis tanggal Chart.js `Expense Trend` (`Paid – Payment Date (paid_at)` vs `Unpaid – Invoice Date (rfp_date)`), agregasi, legend, tooltip, dan catatan penjelasan.
   - Memperbaiki bug pemotongan/horizontal overflow pada tabel **Cost Center Breakdown** (`min-width: 0` di desktop/tablet dan `min-width: 400px` khusus pada `@media (max-width: 575.98px)`) sehingga kolom `Cost Center`, `Total DPP`, `Porsi`, progress bar, dan `Total Terdistribusi` (`100.00%`) tampil penuh tanpa terpotong di desktop/tablet, serta tetap dapat di-scroll independen di dalam `.fd-cc-scroll` pada mobile.
4. **Komponen Lain:**
   - Menyesuaikan styling card `Recent Activities` di `dashboard.blade.php` dengan border tipis `#E2E8F0` dan radius `10px`.

---

## 2. Daftar File yang Diubah

| File | Perubahan |
| :--- | :--- |
| [_finance_section.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/dashboard/_finance_section.blade.php) | Redesign UNSLOP untuk header, filter periode, 5 KPI cards, panel Expense Trend, dan perbaikan layout/overflow tabel Cost Center Breakdown. |
| [dashboard.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/dashboard.blade.php) | Merapikan header `Dashboard` (`now()->format('F Y')`) dan border card `Recent Activities`. |
| [MainDashboardFinanceIntegrationTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php) | Menyesuaikan 1 assertion pada `test_system_administrator_can_open_dashboard_but_cannot_see_travel_finance_section` dari `Total Employees` menjadi `Administrator Dashboard`. |

---

## 3. Hasil Pengujian KPI, Filter & Regresi

1. **PHP Lint (`php -l`):** `_finance_section.blade.php` dan `dashboard.blade.php` lulus tanpa syntax error.
2. **Finance Dashboard Test Suite (4 File):**
   - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/FinanceDashboardRedesignTest.php tests/Feature/Travel/TravelFinanceDashboardKpiTest.php tests/Feature/Travel/TravelFinanceDashboardAnalyticsTest.php tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php`
   - **Hasil:** **PASSED** (`27 tests, 190 assertions`).
   - Memverifikasi seluruh filter periode (`all`, `this_year`, `monthly`, `weekly`, `daily`), akurasi KPI (`Total Invoiced`, `Paid Expenses`, `Current Outstanding`, `Outstanding (Cut-off)`, `Total VAT`), Expense Trend, Cost Center Breakdown, format `Rp&nbsp;...`, dan kontrol akses role.

---

## 4. Hasil Pengujian Visual & Responsive

Diverifikasi melalui browser preview lokal (`http://127.0.0.1:8112`) pada resolusi **1440x900**, **1366x768**, **768x1024**, dan **390x844**:
- `0` console error, `0` failed network request, dan `0` page-level horizontal overflow di seluruh 4 ukuran viewport.
- Seluruh 5 KPI card memiliki judul 1 baris (`15.59px`) dan tinggi kartu identik (`115.49px`).
- Panel `Expense Trend` dan `Cost Center Breakdown` sejajar bottom-to-bottom di desktop (`1440px` & `1366px`).
- Tabel `Cost Center Breakdown` tampil lengkap tanpa pemotongan persentase (`37.80%`–`100.00%`) maupun horizontal scrollbar di `1440x900`, `1366x768`, dan `768x1024`, serta dapat di-scroll independen di dalam `.fd-cc-scroll` pada `390x844`.

### Bukti Screenshot (Host-Verified)
- Before (`1440x900`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/45a32e14-e434-4375-a32d-10ec77626a46/final_step_12.png`
- After (`390x844`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/6806709d-4ff8-4158-aac6-ffb3ad7f71c5/final_step_18.png`

---

## 5. Kendala / Temuan

- Tidak ada kendala atau regresi pada perhitungan KPI, filter periode, grafik Expense Trend, maupun Cost Center Breakdown.
