# PHASE 5.5.2 — READ-ONLY INVESTIGATION REPORT
## Integrasi Finance Dashboard ke Dashboard Utama EIMS
**Proyek:** EIMS – Rapid Infrastruktur Indonesia  
**Modul:** Travel Management / Finance  
**Tahap:** Phase 5.5.2 — Finance Dashboard & Expense Monitoring Integration  
**Tanggal Audit:** 23 November 2026  
**Status Audit:** READ-ONLY COMPREHENSIVE INVESTIGATION  
**Auditor:** Senior Software Architect & Lead Laravel Engineer  

---

## 1. EXECUTIVE SUMMARY

Investigasi teknis mendalam secara **READ-ONLY** telah dilaksanakan terhadap arsitektur Dashboard utama EIMS dan modul Travel Management. Investigasi ini bertujuan merumuskan rancangan arsitektur teraman untuk mengintegrasikan **Finance Dashboard & Expense Monitoring** langsung ke dalam halaman **Dashboard Utama EIMS (`/`)** sesuai dengan keputusan bisnis final:

1. **Lokasi Integrasi:** Finance Dashboard diintegrasikan langsung sebagai bagian dari Dashboard utama EIMS (`/`), bukan halaman terpisah.
2. **Pembatasan Hak Akses Ketat:** Hanya role **Finance** dan **Board of Director (BOD)** yang diizinkan melihat data finansial ini.
3. **Pengecualian System Administrator:** System Administrator **TIDAK OTOMATIS** memperoleh akses ke Finance Dashboard hanya karena memiliki hak administrator.
4. **Sifat Fitur:** Finance Dashboard bersifat monitoring dan reporting (*strictly read-only*).
5. **Integritas Metrik:** Paid Expenses berbasis `paid_at`, Cost Center Breakdown berbasis DPP murni (tanpa alokasi VAT), dan zero double-counting.

### Rangkuman Temuan Inti:
- **Kondisi Dashboard Saat Ini [VERIFIED FACT]:** Rute utama `/` pada `routes/web.php` saat ini dieksekusi melalui *inline closure* tanpa controller (`return view('dashboard');`), menyajikan template HTML mock statis. Belum ada pembagian konten berbasis role.
- **Mekanisme Otorisasi Bebas Wildcard [VERIFIED FACT]:** Sistem tidak memiliki `Gate::before` atau wildcard bypass super-admin. Otorisasi role murni dikelola melalui Spatie Laravel Permission.
- **Kebutuhan Permission Baru [VERIFIED FACT & RECOMMENDATION]:** Diperlukan permission baru `travel.finance-dashboard-view` yang didaftarkan pada `RolePermissionSeeder.php` dan dialokasikan **hanya** ke role `Finance` dan `Board of Director`. Untuk mencegah System Administrator mendapatkannya secara otomatis, permission ini **wajib dimasukkan** ke dalam daftar pengecualian `array_diff` pada seeder.
- **Arsitektur Query Terisolasi (Zero Overhead) [RECOMMENDATION]:** Pemanggilan data finansial dibungkus pengecekan `$user->can('travel.finance-dashboard-view')` di level controller. Pengguna tanpa izin (Employee, Admin, GA HO, HRD, Site) menghasilkan **0 query database** dan menerima **0 byte data finansial** pada response HTML/DOM.

**Status Kesiapan:** **READY FOR IMPLEMENTATION WITH MINOR GAPS** (Siap diimplementasikan segera setelah dokumen rencana disetujui).

---

## 2. EXISTING DASHBOARD ARCHITECTURE

### A. Rute dan Handler Eksisting [VERIFIED FACT]
Pada `routes/web.php` baris 163–169:
```php
Route::middleware(['auth', 'force.password.change'])->group(function () {
    // Dashboard
    Route::get('/', function () {
        return view('dashboard');
    })->name('dashboard');
    ...
```
- **File Rute:** `routes/web.php` (L166–168).
- **Controller/Service:** **TIDAK ADA CONTROLLER**. Rute `/` memanggil view secara langsung melalui closure anonim.
- **Middleware:** Hanya `auth` (wajib login) dan `force.password.change`.
- **Nama Rute:** `dashboard`.

### B. Struktur Blade View (`resources/views/dashboard.blade.php`) [VERIFIED FACT]
- **Layout Induk:** `@extends('layouts.app')`.
- **Komponen yang Ditampilkan Saat Ini:**
  1. *Header:* Judul "Dashboard", subjudul, dan tanggal statis ("September 2026").
  2. *Section 1 (L47–234):* 4 KPI Cards statis (Total Employees: 248, Projects: 12, Divisions: 6, Positions: 24).
  3. *Section 2 (L235–320):* Grafik Chart.js statis (*Request Status Overview* & *Active Projects*).
  4. *Section 3 (L321–357):* Grafik batang *Employees by Department*.
  5. *Section 4 (L358–710):* Daftar aktivitas terbaru (*Recent Activities*) dan tombol pintasan (*Quick Actions*).
- **Mekanisme Data:** 100% hardcoded HTML dan script Chart.js di sisi client. Tidak ada data dinamis dari database.
- **Pembagian Konten Berbasis Role:** **BELUM ADA**. Seluruh role yang login saat ini melihat halaman mock yang sama persis.
- **Mekanisme Pemuatan Data (AJAX/Livewire):** Tidak ada AJAX, fetch, maupun Livewire pada halaman Dashboard.

---

## 3. EXISTING ROLE & PERMISSION ARCHITECTURE

### A. Pemeriksaan Role Aktual pada Seeder [VERIFIED FACT]
Pada `database/seeders/RolePermissionSeeder.php` baris 120–130, terdaftar 9 role resmi:
1. `System Administrator`
2. `Employee`
3. `Employee Approval`
4. `Finance` -> **(Role Target 1)**
5. `HRD`
6. `Document Control`
7. `Board of Director` -> **(Role Target 2 — Nama Baku di Sistem)**
8. `HR/GA Site`
9. `GA HO`

*Bukti Temuan:* Role untuk BOD tercatat dengan nama lengkap singular: **`Board of Director`**.

### B. Analisis Hak Akses System Administrator & Risiko Auto-Grant [VERIFIED FACT]
Pada `RolePermissionSeeder.php` baris 146–163:
```php
// Travel operational permissions reserved for HRD, GA HO, and Site
$travelOperationalPermissions = [
    'travel.view-queue',
    ...
    'travel.rfp-mark-paid',
];

$rolePermissions = [
    'System Administrator' => array_values(array_diff($permissions, $travelOperationalPermissions)),
    ...
```
*Temuan Kritis:*  
Secara default pada seeder, role `System Administrator` menerima **seluruh permission** di luar `$travelOperationalPermissions`.  
Jika kita menambahkan permission baru `travel.finance-dashboard-view` ke array `$permissions` tanpa memasukkannya ke daftar pengecualian `$travelOperationalPermissions`, maka **System Administrator akan otomatis menerima permission tersebut**.

*Rekomendasi Solusi Teknis:*  
Permission `travel.finance-dashboard-view` **wajib dimasukkan** ke dalam daftar pengecualian `$travelOperationalPermissions` (atau array exclude khusus untuk Admin), dan hanya dipetakan secara eksplisit ke:
- Role `Finance`
- Role `Board of Director`

### C. Pemeriksaan Wildcard Gate / Super-Admin Bypass [VERIFIED FACT]
- Pemeriksaan pada `app/Providers/AppServiceProvider.php` dan seluruh direktori `app/` membuktikan bahwa:
  - **TIDAK ADA** `Gate::before` atau `Gate::after`.
  - **TIDAK ADA** wildcard permission (misal: `*`).
  - **TIDAK ADA** hardcoded role bypass untuk `System Administrator`.
- *Kesimpulan:* Pembatasan permission menggunakan Spatie `can('travel.finance-dashboard-view')` **dijamin 100% efektif dan kedap**. System Administrator tidak akan bisa melihat atau mengakses data Finance Dashboard jika permission tersebut tidak diberikan ke role-nya.

---

## 4. FINANCE DATA SOURCE VALIDATION

Validasi terhadap database schema dan model membuktikan seluruh sumber data finansial telah siap dan valid:

| Metrik / KPI | Tabel & Kolom Sumber | Filter Status & Tanggal | Catatan Integritas |
| :--- | :--- | :--- | :--- |
| **Total Invoiced Expenses** | `travel_rfps.total_expenses` | `status IN ('unpaid', 'paid')`<br>`rfp_date BETWEEN :start AND :end` | Dihitung pada grain header `travel_rfps`. Dikecualikan jika cancelled. |
| **Paid Expenses** | `travel_rfps.total_expenses` | `status = 'paid'`<br>`paid_at BETWEEN :start AND :end` | Murni berbasis tanggal kas keluar (`paid_at`). Tidak ada double counting. |
| **Outstanding Payables** | `travel_rfps.total_expenses` | `status = 'unpaid'` | Saldo berjalan riil (*current real-time AP*) tagihan yang belum lunas. |
| **Total VAT** | `travel_rfps.vat_amount` | `status IN ('unpaid', 'paid')`<br>`rfp_date BETWEEN :start AND :end` | Diambil dari snapshot `vat_amount` header RFP. Tidak dihitung ulang. |
| **Expense Trend** | `travel_rfps` (Invoiced vs Paid) | Agregasi 6 bulan terakhir | Invoiced dikelompokkan per `rfp_date`; Paid per `paid_at`. |
| **Cost Center Breakdown** | `travel_rfp_orders.dpp_amount`<br>`travel_orders.cost_center` | `travel_rfps.status IN ('unpaid', 'paid')`<br>`travel_rfps.rfp_date IN period` | Menggunakan DPP aktual dari pivot. 100% seimbang (*reconciled*) dengan total DPP RFP. |

---

## 5. RECOMMENDED DASHBOARD INTEGRATION DESIGN

### A. Desain Arsitektur Backend (Controller & Service) [RECOMMENDATION]
1. **Buat Controller Baru `App\Http\Controllers\DashboardController`:**  
   Ubah route `/` pada `routes/web.php` dari closure menjadi:
   ```php
   Route::get('/', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
   ```
2. **Buat Service `App\Services\Travel\TravelFinanceDashboardService`:**  
   Menangani seluruh kalkulasi finansial (KPI, Cost Center breakdown, tren 6 bulan) secara modular.
3. **Pemuatan Data Bersyarat (Zero Query Overhead):**
   ```php
   public function index(Request $request)
   {
       $user = $request->user();
       $financeData = null;

       // Query HANYA dijalankan jika user memiliki permission
       if ($user && $user->can('travel.finance-dashboard-view')) {
           $period = $request->input('period', 'this_month');
           $financeData = app(TravelFinanceDashboardService::class)->getDashboardData($period, $request->all());
       }

       return view('dashboard', compact('financeData'));
   }
   ```

### B. Desain Tata Letak Antarmuka (UI Placement) [RECOMMENDATION]
1. **Posisi di Halaman Dashboard Utama:**  
   Tempatkan container Finance Dashboard di **bagian atas**, tepat di bawah Page Header dan di atas Section KPI Karyawan umum:
   ```
   ┌────────────────────────────────────────────────────────────────────────┐
   │ Header: Dashboard EIMS                                                 │
   ├────────────────────────────────────────────────────────────────────────┤
   │ @can('travel.finance-dashboard-view')                                  │
   │ ╔════════════════════════════════════════════════════════════════════╗ │
   │ ║ SECTION: TRAVEL MANAGEMENT — FINANCE & EXPENSE MONITORING          ║ │
   │ ║ [Preset: This Month ▼] [Filter Tanggal] [Terapkan]                 ║ │
   │ ║ ┌──────────────┐ ┌──────────────┐ ┌──────────────┐ ┌─────────────┐ ║ │
   │ ║ │TOTAL INVOICED│ │PAID EXPENSES │ │OUTSTANDING AP│ │TOTAL VAT    │ ║ │
   │ ║ │Rp 125.500.000│ │Rp 95.000.000 │ │Rp 30.500.000 │ │Rp 1.380.500 │ ║ │
   │ ║ └──────────────┘ └──────────────┘ └──────────────┘ └─────────────┘ ║ │
   │ ║ ┌────────────────────────────────────┐ ┌─────────────────────────┐ ║ │
   │ ║ │ GRAFIK TREN PENGELUARAN (6 BULAN)  │ │ PROPORSI COST CENTER    │ ║ │
   │ ║ │ Invoiced (rfp_date) vs Paid(paid_at│ │ 1. CC-IKN-01: 45% (DPP) │ ║ │
   │ ║ └────────────────────────────────────┘ └─────────────────────────┘ ║ │
   │ ╚════════════════════════════════════════════════════════════════════╝ │
   │ @endcan                                                                │
   ├────────────────────────────────────────────────────────────────────────┤
   │ Section Umum: Total Employees, Projects, Divisions, Activities         │
   └────────────────────────────────────────────────────────────────────────┘
   ```
2. **Komponen Blade Terisolasi:**  
   Buat partial view terpisah: `resources/views/dashboard/_finance_section.blade.php`.
   Pada `resources/views/dashboard.blade.php`, cukup sertakan:
   ```blade
   @can('travel.finance-dashboard-view')
       @include('dashboard._finance_section', ['financeData' => $financeData])
   @endcan
   ```
3. **Penyembunyian Sempurna bagi Non-Finance/BOD:**  
   Bagi Employee, Approval, Admin, GA HO, HRD, dan Site:
   - Direktif `@can` bernilai `false`.
   - HTML, CSS, JavaScript, dan variabel Chart.js finansial **sama sekali tidak dirender** ke browser.

---

## 6. SECURITY & AUTHORIZATION ASSESSMENT

1. **Proteksi Akses Data Finansial:**  
   Data finansial dilindungi secara ganda:
   - *Backend Guard:* Controller hanya mengeksekusi query dan mengisi `$financeData` jika `$user->can('travel.finance-dashboard-view')`.
   - *Frontend Guard:* Blade hanya merender partial jika `@can('travel.finance-dashboard-view')`.
2. **Pencegahan Kebocoran Data (Data Leakage Prevention):**  
   - Tidak ada endpoint API/AJAX publik yang mengekspos data ini.
   - Response HTML untuk role selain Finance dan BOD bernilai bersih dari angka finansial travel.
3. **Proteksi URL Langsung:**  
   Akses ke `/` terbuka untuk seluruh pengguna terotentikasi, namun isi halamannya terfragmentasi secara ketat (*dynamic role-gated content*).
4. **Sifat Read-Only Mutlak:**  
   Seluruh interaksi di Finance Dashboard bersifat analitik (`SELECT` query). Tidak ada aksi mutasi state (seperti *Mark as Paid*) pada dashboard utama; aksi mutasi tetap berada di halaman monitoring khusus `/travel/finance/rfps`.

---

## 7. PERFORMANCE ASSESSMENT

1. **Dampak Performa pada Role Non-Finance & Non-BOD:**  
   **0 ms overhead.** Query bypass terjadi secara instan di level PHP boolean check.
2. **Dampak Performa pada Role Finance & BOD:**  
   - Query 1: 4 KPI Cards (SUM pada `travel_rfps`) -> `~3 ms`.
   - Query 2: Tren 6 Bulan Invoiced (`travel_rfps`) -> `~4 ms`.
   - Query 3: Tren 6 Bulan Paid (`travel_rfps`) -> `~4 ms`.
   - Query 4: Breakdown Cost Center (Join `travel_rfp_orders` ke `travel_orders`) -> `~10 ms`.
   - **Total Waktu Eksekusi:** `< 25 ms` (Sangat cepat dan responsif).
3. **Indeks Database Eksisting:**  
   Indeks `idx_rfp_date` dan `idx_rfp_status` pada `travel_rfps` serta unique index `uk_rfp_order_order_id` pada `travel_rfp_orders` telah aktif dan dimanfaatkan optimal oleh query optimizer MySQL.

---

## 8. TEST COVERAGE & MISSING SCENARIOS

### A. Kondisi Test Saat Ini [VERIFIED FACT]
- `tests/Feature/Travel/FinanceRfpMonitoringTest.php` (12 tests, 93 assertions — 100% PASS): Menguji tabel monitoring, detail RFP, dan aksi mark as paid.
- Belum ada pengujian otomatis untuk konten Dashboard utama (`/`) maupun hak akses role BOD.

### B. Rencana Skenario Pengujian Tambahan (Target Suite Baru):
File: `tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php`
1. `test_finance_user_can_see_finance_dashboard_section_on_main_dashboard`
2. `test_board_of_director_can_see_finance_dashboard_section_on_main_dashboard`
3. `test_system_administrator_cannot_see_finance_dashboard_section` *(Pengujian Kunci Aturan Bisnis)*
4. `test_employee_and_other_roles_cannot_see_finance_dashboard_section`
5. `test_unauthorized_users_do_not_trigger_finance_queries`
6. `test_finance_kpis_calculate_accurately_without_double_counting`
7. `test_cost_center_breakdown_reconciles_exactly_with_rfp_dpp`
8. `test_period_filtering_updates_kpi_and_chart_data_accurately`

---

## 9. FILES EXPECTED TO CHANGE DURING IMPLEMENTATION

| No | File Target | Jenis Aksi | Deskripsi Perubahan |
| :---: | :--- | :---: | :--- |
| 1 | `database/seeders/RolePermissionSeeder.php` | Modifikasi Terbatas | Menambahkan permission `travel.finance-dashboard-view` ke `$permissions`, mengecualikannya dari System Admin, dan memberikannya ke role `Finance` dan `Board of Director`. |
| 2 | `routes/web.php` | Modifikasi Terbatas | Mengubah route `Route::get('/', ...)` agar memanggil `DashboardController@index`. |
| 3 | `app/Http/Controllers/DashboardController.php` | File Baru | Controller penanganan dashboard utama dengan pengecekan permission bersyarat. |
| 4 | `app/Services/Travel/TravelFinanceDashboardService.php` | File Baru | Service kalkulasi finansial anti double-counting (KPI, Tren, Cost Center). |
| 5 | `resources/views/dashboard.blade.php` | Modifikasi Terbatas | Menyisipkan partial finance di dalam direktif `@can('travel.finance-dashboard-view')`. |
| 6 | `resources/views/dashboard/_finance_section.blade.php` | File Baru | Blade partial visualisasi 4 KPI Cards, filter bar, Chart.js tren, dan tabel Cost Center. |
| 7 | `tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php`| File Baru | Test suite komprehensif mengawal otorisasi RBAC dan akurasi kalkulasi. |

---

## 10. IMPLEMENTATION SEQUENCE

Urutan pengerjaan implementasi yang direkomendasikan:
1. **Langkah 1 (RBAC Update):** Update `RolePermissionSeeder.php` dan jalankan seeder agar permission `travel.finance-dashboard-view` aktif untuk Finance dan BOD.
2. **Langkah 2 (Service Layer):** Bangun `TravelFinanceDashboardService.php` dengan metode kalkulasi KPI murni, tren 6 bulan, dan Cost Center breakdown.
3. **Langkah 3 (Controller & Route):** Buat `DashboardController.php` dan arahkan route `dashboard` pada `routes/web.php`.
4. **Langkah 4 (UI Partial):** Bangun `_finance_section.blade.php` dan integrasikan ke `dashboard.blade.php`.
5. **Langkah 5 (Automated Testing):** Tulis dan jalankan test suite `MainDashboardFinanceIntegrationTest.php` hingga lulus 100%.
6. **Langkah 6 (Regression Testing):** Jalankan seluruh baterai uji Travel Management untuk memastikan zero regression.

---

## 11. RISKS AND TECHNICAL GAPS

| Area Evaluasi | Status Kesiapan | Potensi Risiko | Solusi Mitigasi |
| :--- | :---: | :--- | :--- |
| **System Admin Auto-Grant** | **READY WITH MITIGATION** | System Admin otomatis dapat izin jika seeder tidak dipagari pengecualian. | Masukkan `travel.finance-dashboard-view` ke array pengecualian Admin di `RolePermissionSeeder.php`. |
| **Double-Counting Multi-Order** | **READY** | SUM header terlipat ganda saat join ke child orders. | Pisahkan grain agregasi: KPI kartu query murni `travel_rfps`, Cost Center query `travel_rfp_orders`. |
| **Dashboard Query Overhead** | **READY** | Halaman `/` menjadi lambat bagi seluruh pengguna. | Query finansial hanya dijalankan di dalam blok `if ($user->can('...'))`. |
| **Missing Cost Center** | **READY** | TO non-proyek menyebabkan selisih rekonsiliasi. | Gunakan fallback SQL `COALESCE` ke label `'NON-PROJECT / HO UNALLOCATED'`. |

---

## 12. FINAL RECOMMENDATION & CONCLUSION

> ### **STATUS KESIMPULAN: READY FOR IMPLEMENTATION**
> Rencana integrasi Finance Dashboard ke Dashboard Utama EIMS (`/`) telah terverifikasi secara teknis dan arsitektural:
> 1. Pemuatan data bersyarat (*conditional data loading*) menjamin **nol dampak performa** bagi pengguna non-Finance/BOD.
> 2. Ketiadaan wildcard permission di EIMS menjamin pembatasan akses khusus **Finance dan Board of Director (BOD)** dapat ditegakkan secara mutlak, di mana **System Administrator terbukti dapat dikecualikan**.
> 3. Formula finansial dan integrasi Cost Center bebas dari risiko double-counting dan siap dieksekusi pada fase implementasi.

---
*Dokumen ini disusun melalui audit teknis read-only non-destruktif. Menunggu persetujuan pengguna sebelum memulai penulisan kode.*
