# LAPORAN IMPLEMENTASI
## PHASE 5.5.2 — STEP 2: FINANCE DASHBOARD SERVICE & KPI CALCULATION
### EIMS Travel Management — Finance Dashboard Integration

---

### 1. Executive Summary

Implementasi **Phase 5.5.2 Step 2: Finance Dashboard Service & KPI Calculation** telah selesai dilaksanakan sesuai arahan prompt dan batasan teknis yang ditetapkan.

Fokus Step 2 berhasil membangun lapisan servis komputasi finansial yang presisi, performan, dan aman, yang mengintegrasikan 5 Key Performance Indicators (KPI) ke dalam Dashboard utama EIMS (`/`):
1. **Total Invoiced Expenses** (berdasarkan `rfp_date`, status `unpaid` dan `paid`, mengecualikan `cancelled`).
2. **Paid Expenses** (berdasarkan `paid_at`, status `paid`, mengecualikan `unpaid` dan `cancelled`).
3. **Current Outstanding Payables** (menghitung seluruh RFP berstatus `unpaid` saat ini, tidak terpengaruh filter periode).
4. **Historical Outstanding Payables** (menghitung kewajiban belum dibayar per cut-off akhir periode filter: `rfp_date <= period_end` dan `(status = 'unpaid' OR (status = 'paid' AND paid_at > period_end_eod))`).
5. **Total VAT (PPN)** (dihitung satu kali per header RFP, berdasarkan `rfp_date` dan filter periode).

Seluruh perhitungan dilakukan menggunakan **SQL Server-side Aggregation** langsung pada tabel header `travel_rfps`, sehingga query runtime berkisar antara 1–3 ms tanpa N+1 query.

---

### 2. File Baru dan Berubah

| Status | File Path | Keterangan |
|---|---|---|
| **Baru** | `app/Services/Travel/TravelFinanceDashboardService.php` | Service kalkulasi 5 KPI keuangan dan validasi filter periode |
| **Baru** | `tests/Feature/Travel/TravelFinanceDashboardKpiTest.php` | Suite automated test lengkap pengujian formula 5 KPI dan filter periode (8 tests, 22 assertions) |
| **Berubah** | `app/Http/Controllers/DashboardController.php` | Injeksi `TravelFinanceDashboardService`, ekstraksi query parameter filter periode, proteksi otorisasi dan fallback jika filter tidak valid |
| **Berubah** | `resources/views/dashboard/_finance_section.blade.php` | UI 5 KPI cards lengkap dengan format Rupiah standar EIMS, filter button group periode, dan form tanggal kustom |
| **Berubah** | `tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php` | Pembaruan assertion test integritas struktur 5 KPI cards pada Dashboard utama (10 tests, 61 assertions) |

---

### 3. Formula Setiap KPI

Semua query dieksekusi dengan isolasi data dan agregasi database murni:

#### A. KPI 1 – Total Invoiced Expenses
- **Formula**: `SUM(travel_rfps.total_expenses)`
- **Kondisi**:
  - `status IN ('unpaid', 'paid')`
  - `rfp_date BETWEEN ? AND ?` (mengikuti rentang tanggal periode)
  - `status = 'cancelled'` secara otomatis tereliminasi

#### B. KPI 2 – Paid Expenses
- **Formula**: `SUM(travel_rfps.total_expenses)`
- **Kondisi**:
  - `status = 'paid'`
  - `paid_at BETWEEN ? AND ?` (berdasarkan timestamp pelunasan oleh Finance, bukan tanggal RFP)
  - RFP yang belum dibayar atau dibatalkan dikecualikan

#### C. KPI 3 – Current Outstanding Payables
- **Formula**: `SUM(travel_rfps.total_expenses)`
- **Kondisi**:
  - `status = 'unpaid'`
  - **Sifat**: Real-time snapshot kewajiban perusahaan saat ini (tidak terpengaruh oleh filter periode yang dipilih user)

#### D. KPI 4 – Historical Outstanding Payables (Cut-off Periode)
- **Formula**: `SUM(travel_rfps.total_expenses)`
- **Kondisi**:
  - `rfp_date <= period_end` (hanya RFP yang sudah diterbitkan sebelum atau pada akhir periode)
  - `status != 'cancelled'`
  - `(status = 'unpaid' OR (status = 'paid' AND paid_at > period_end_eod))`
- **Penjelasan Logika Bisnis**:
  - RFP yang saat ini masih `unpaid` dan sudah ada pada tanggal cut-off dihitung sebagai outstanding.
  - RFP yang pada tanggal cut-off belum dibayar, tetapi baru dibayar di kemudian hari (`paid_at > period_end`), pada saat tanggal cut-off tersebut posisinya **tetap merupakan hutang**, sehingga wajib dihitung.
  - RFP yang sudah dibayar sebelum atau tepat pada akhir periode (`paid_at <= period_end`) tidak lagi menjadi hutang pada tanggal cut-off, sehingga tidak dihitung.
  - RFP yang baru terbit setelah akhir periode tidak dihitung.

#### E. KPI 5 – Total VAT (PPN)
- **Formula**: `SUM(travel_rfps.vat_amount)`
- **Kondisi**:
  - `status IN ('unpaid', 'paid')`
  - `rfp_date BETWEEN ? AND ?`
  - Dihitung satu kali dari kolom `vat_amount` pada header RFP (mencegah duplikasi).

---

### 4. Implementasi Filter Periode

`TravelFinanceDashboardService::resolvePeriod()` mendukung 6 preset periode dengan validasi ketat:

1. **Bulan Berjalan (`this_month`) [Default]**:
   - `start_date`: Tanggal 1 bulan ini (`startOfMonth()`)
   - `end_date`: Tanggal terakhir bulan ini (`endOfMonth()`)
2. **Bulan Lalu (`last_month`)**:
   - `start_date`: Tanggal 1 bulan lalu
   - `end_date`: Tanggal terakhir bulan lalu
3. **3 Bulan Terakhir (`last_3_months`)**:
   - `start_date`: 2 bulan ke belakang dari tanggal 1 bulan ini
   - `end_date`: Tanggal terakhir bulan ini
4. **6 Bulan Terakhir (`last_6_months`)**:
   - `start_date`: 5 bulan ke belakang dari tanggal 1 bulan ini
   - `end_date`: Tanggal terakhir bulan ini
5. **Tahun Berjalan (`this_year`)**:
   - `start_date`: 1 Januari tahun ini
   - `end_date`: 31 Desember tahun ini
6. **Kustom (`custom`)**:
   - Memvalidasi format `YYYY-MM-DD` untuk `start_date` dan `end_date`.
   - Memvalidasi aturan `start_date <= end_date`.
   - Jika validasi gagal, melempar `Illuminate\Validation\ValidationException` yang ditangkap secara elegan oleh `DashboardController` untuk fallback ke `this_month` dengan pesan peringatan di UI.

---

### 5. Penanganan Historical Outstanding & Keterbatasan Rekonstruksi

Berdasarkan audit teknis terhadap tabel `travel_rfps` dan `travel_rfp_status_histories`:
- Transisi lifecycle RFP di `TravelRfpService` adalah one-way: `unpaid` -> `paid` (dicatat melalui `markAsPaid()`) atau `cancelled` (melalui pembatalan sebelum rfp paid).
- Tidak ada fitur reversal status dari `paid` kembali ke `unpaid` di kode repository aktual.
- Kolom `paid_at` mencatat timestamp persis kapan invoice dilunasi oleh tim Finance.
- **Keterbatasan yang Didokumentasikan**: Jika terjadi pembatalan manual atau koreksi database secara langsung tanpa riwayat rollback, rekonstruksi historis bergantung pada integritas timestamp `paid_at`. Formula saat ini merekonstruksi keadaan cut-off historis secara deterministik berdasarkan data aktual yang tercatat di database.

---

### 6. Validasi Timezone

- Aplikasi menggunakan konfigurasi timezone standar Laravel (`config('app.timezone')`).
- Pemrosesan tanggal cut-off harian untuk filter menggunakan `Carbon::parse($endDate)->endOfDay()`, memastikan pencocokan timestamp `paid_at` mencakup seluruh jam dalam hari penutupan periode (`23:59:59`).

---

### 7. Query Performance

- **Zero N+1 Query**: Komputasi 5 KPI dilakukan melalui 4 query SQL murni:
  1. `SELECT COALESCE(SUM(total_expenses), 0) as total_invoiced, COALESCE(SUM(vat_amount), 0) as total_vat FROM travel_rfps WHERE status IN ('unpaid', 'paid') AND rfp_date BETWEEN ? AND ?`
  2. `SELECT COALESCE(SUM(total_expenses), 0) as total_paid FROM travel_rfps WHERE status = 'paid' AND paid_at BETWEEN ? AND ?`
  3. `SELECT COALESCE(SUM(total_expenses), 0) as total_outstanding FROM travel_rfps WHERE status = 'unpaid'`
  4. `SELECT COALESCE(SUM(total_historical_outstanding), 0) as total_historical_outstanding FROM travel_rfps WHERE rfp_date <= ? AND status != 'cancelled' AND (status = 'unpaid' OR (status = 'paid' AND paid_at > ?))`
- **Rekomendasi Indexing (Dokumentasi Masa Depan)**:
  - Indeks komposit `(status, rfp_date)` dan `(status, paid_at)` pada tabel `travel_rfps` sangat direkomendasikan jika volume data RFP telah mencapai puluhan ribu transaksi. Pada tahap ini, migration tidak dibuat sesuai batasan instruksi.

---

### 8. Hasil Automated Test

#### A. Suite `TravelFinanceDashboardKpiTest`
File: `tests/Feature/Travel/TravelFinanceDashboardKpiTest.php`  
Hasil: **8 passed, 22 assertions (1,536 ms) — 100% PASS**

1. `test_total_invoiced_sums_unpaid_and_paid_and_excludes_cancelled`: Memverifikasi penjumlahan unpaid + paid dan pengecualian cancelled.
2. `test_paid_expenses_relies_strictly_on_paid_at_not_rfp_date`: Memverifikasi Paid Expenses menggunakan `paid_at` dan mengabaikan `rfp_date`.
3. `test_current_outstanding_sums_all_unpaid_rfps_regardless_of_filter_period`: Memverifikasi Current Outstanding tidak terpengaruh filter periode.
4. `test_historical_outstanding_rules_at_cut_off_date`: Menguji 4 aturan cut-off historis (unpaid yang sudah ada, dibayar setelah cut-off, dibayar sebelum cut-off, dibuat setelah cut-off).
5. `test_total_vat_is_summed_once_per_rfp_header`: Memverifikasi VAT dihitung satu kali per RFP.
6. `test_period_filter_presets_and_custom_range`: Menguji 5 preset periode dan custom range.
7. `test_custom_period_invalid_date_format_throws_validation_exception`: Validasi format tanggal tidak valid.
8. `test_custom_period_start_date_after_end_date_throws_validation_exception`: Validasi tanggal awal lebih besar dari tanggal akhir.

#### B. Suite `MainDashboardFinanceIntegrationTest`
File: `tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php`  
Hasil: **10 passed, 61 assertions (2,280 ms) — 100% PASS**

- Verifikasi role Finance dan BOD menerima 5 KPI terstruktur dan data ditampilkan di Blade.
- Verifikasi System Administrator, GA HO, HRD HO, Site, dan Employee tidak mendapatkan akses/data finance.
- Verifikasi dashboard umum tetap berfungsi normal.

---

### 9. Hasil Pengujian Regresi

Untuk memastikan Step 2 tidak menimbulkan efek samping terhadap modul-modul yang sudah ada:

1. **Vendor Credit Limit Test Suite**:
   - `vendor\bin\phpunit tests/Feature/Travel/VendorCreditLimitManagementTest.php`
   - **Hasil: 31 passed, 129 assertions (5,616 ms) — PASS**
2. **Travel RFP Lifecycle & UI Alerts Test Suite**:
   - `vendor\bin\phpunit tests/Feature/Travel/FinanceRfpMonitoringTest.php tests/Feature/Travel/RfpManagementTest.php tests/Feature/Travel/TravelRfpDetailUiTest.php tests/Feature/Travel/BookingUiGuidanceAndOperatorAlertsTest.php`
   - **Hasil: 47 passed, 420 assertions (9,363 ms) — PASS**
3. **Travel Role-Based Navigation Test Suite**:
   - `vendor\bin\phpunit tests/Feature/Travel/TravelRoleBasedNavigationTest.php`
   - **Hasil: 5 passed, 52 assertions (1,454 ms) — PASS**

**Total Test Suite Keseluruhan**: **101 passed tests, 684 assertions, 0 failure.**

---

### 10. Git Diff Summary

- Modifikasi lokal sebelumnya tetap dipertahankan (*untouched*).
- File baru Step 2:
  - `app/Services/Travel/TravelFinanceDashboardService.php`
  - `tests/Feature/Travel/TravelFinanceDashboardKpiTest.php`
- File diubah Step 2:
  - `app/Http/Controllers/DashboardController.php` (menghubungkan service dan query parameter)
  - `resources/views/dashboard/_finance_section.blade.php` (tampilan 5 KPI cards dan filter periode)
  - `tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php` (assertion 5 KPI cards)
- **Komitmen Keamanan**:
  - `git commit`: **TIDAK DILAKUKAN**
  - `git push`: **TIDAK DILAKUKAN**
  - `deployment`: **TIDAK DILAKUKAN**

---

### 11. Risiko dan Keterbatasan

1. **Expense Trend & Cost Center Breakdown Belum Terisi**: Bagian grafik tren 6 bulan dan tabel Cost Center breakdown masih berupa placeholder yang aman dan bersih (akan dikerjakan pada Step 3).
2. **Indexing Rekomendasi**: Saat volume data RFP bertambah besar di lingkungan produksi, perlu ditambahkan composite index pada tabel `travel_rfps`.

---

### 12. Rekomendasi Langkah Selanjutnya (Step 3)

Setelah Step 2 disetujui:
1. Implementasi **6-Month Expense Trend** (perbandingan Invoiced vs Paid per bulan).
2. Implementasi **Cost Center Breakdown** (distribusi DPP per Project / HO).
3. Integrasi script Chart.js secara aman di partial Blade dengan guard `@can('travel.finance-dashboard-view')`.

---

**STATUS: STEP 2 COMPLETED & STOP. Menunggu review dan persetujuan pengguna sebelum melanjutkan ke Step 3.**
