# LAPORAN IMPLEMENTASI
## PHASE 5.5.2 — STEP 3: EXPENSE ANALYTICS & COST CENTER BREAKDOWN
### EIMS Travel Management — Finance Dashboard Integration

---

### 1. Executive Summary

Implementasi **Phase 5.5.2 Step 3: Expense Analytics & Cost Center Breakdown** telah selesai dilaksanakan sesuai persetujuan desain investigasi dan seluruh batasan keselamatan teknis.

Dua komponen analitik utama kini telah terpasang secara mulus pada Dashboard utama EIMS (`/`):
1. **Expense Trend (Grafik Tren Bulanan 6 Bulan)**:
   - Menggunakan **Pendekatan A (Dual Financial Perspective)**.
   - Seri **Paid Expenses** dikelompokkan berdasarkan bulan `travel_rfps.paid_at` (status `paid`).
   - Seri **Unpaid Expenses** dikelompokkan berdasarkan bulan `travel_rfps.rfp_date` (status `unpaid`).
   - Pengecualian mutlak untuk status `cancelled`.
   - Menggunakan nominal `total_expenses` (termasuk PPN).
   - Label seri eksplisit: `Paid – Payment Date` dan `Unpaid – Invoice Date`.
   - Dilengkapi catatan transparan di UI bahwa kedua seri menggunakan basis tanggal berbeda sehingga jumlah keduanya tidak merepresentasikan total invoice yang terbit per bulan.
2. **Cost Center Breakdown (Distribusi Biaya per Project / HO)**:
   - Sumber nominal: `travel_rfp_orders.dpp_amount` (DPP murni, tanpa alokasi VAT).
   - Relasi: `travel_rfp_orders` di-join ke `travel_rfps` dan `travel_orders`.
   - Filter tanggal berdasarkan `travel_rfps.rfp_date` periode filter dashboard.
   - Menyertakan status `paid` dan `unpaid`, mengecualikan `cancelled`.
   - Cost Center kosong/null/spasi dipetakan ke `'NON-PROJECT / HO UNALLOCATED'`.
   - Dilengkapi nominal Rupiah, progress bar porsi, persentase kontribusi, serta rekonsiliasi matematis terhadap total DPP header `travel_rfps`.

---

### 2. Formula dan Date Basis yang Digunakan

#### A. Expense Trend (6 Bulan Kalender)
- **Rentang Waktu**: 6 bulan kalender yang berujung pada bulan akhir periode filter (`end_date`).
- **Paid Series**:
  ```sql
  SELECT DATE_FORMAT(paid_at, '%Y-%m') as ym, COALESCE(SUM(total_expenses), 0) as total
  FROM travel_rfps
  WHERE status = 'paid'
    AND paid_at BETWEEN :start_of_6_months AND :end_of_period_eod
  GROUP BY ym
  ```
- **Unpaid Series**:
  ```sql
  SELECT DATE_FORMAT(rfp_date, '%Y-%m') as ym, COALESCE(SUM(total_expenses), 0) as total
  FROM travel_rfps
  WHERE status = 'unpaid'
    AND rfp_date BETWEEN :start_of_6_months AND :end_of_period
  GROUP BY ym
  ```
- **Pencegahan Ambiguitas Portabilitas Database**: Kode service mendukung fungsi tanggal baik untuk MySQL (`DATE_FORMAT`) maupun SQLite testing (`strftime`).

#### B. Cost Center Breakdown (DPP Murni)
- **Kueri Agregasi Server-Side**:
  ```sql
  SELECT 
      COALESCE(NULLIF(TRIM(travel_orders.cost_center), ''), 'NON-PROJECT / HO UNALLOCATED') as cost_center,
      COALESCE(SUM(travel_rfp_orders.dpp_amount), 0) as total_dpp
  FROM travel_rfp_orders
  INNER JOIN travel_rfps ON travel_rfps.id = travel_rfp_orders.travel_rfp_id
  LEFT JOIN travel_orders ON travel_orders.id = travel_rfp_orders.travel_order_id
  WHERE travel_rfps.status IN ('unpaid', 'paid')
    AND travel_rfps.rfp_date BETWEEN :start_date AND :end_date
  GROUP BY cost_center
  ORDER BY total_dpp DESC
  ```
- **Rekonsiliasi Total DPP**:
  - `header_dpp` = `SELECT COALESCE(SUM(total_dpp), 0) FROM travel_rfps WHERE status IN ('unpaid', 'paid') AND rfp_date BETWEEN :start_date AND :end_date`
  - `discrepancy` = `header_dpp - SUM(total_dpp_allocated)`
  - Jika terdapat RFP yang belum/tidak memiliki item `travel_rfp_orders`, selisih tersebut terdeteksi otomatis dan ditampilkan sebagai peringatan unallocated di footer tabel.

---

### 3. File yang Berubah dan Dibuat

| Status | File Path | Keterangan |
|---|---|---|
| **Berubah** | `app/Services/Travel/TravelFinanceDashboardService.php` | Penambahan method `getExpenseTrend()` dan `getCostCenterBreakdown()`, serta integrasi data analitik pada `getDashboardData()` |
| **Berubah** | `resources/views/dashboard/_finance_section.blade.php` | Penggantian placeholder trend chart dengan `<canvas id="travelFinanceExpenseTrendChart">`, tabel interaktif Cost Center breakdown dengan progress bar persentase, dan inisialisasi Chart.js |
| **Baru** | `tests/Feature/Travel/TravelFinanceDashboardAnalyticsTest.php` | Suite automated test analitik (3 tests, 30 assertions) |

---

### 4. Hasil Pengujian Aktual

#### A. Suite Analitik Baru (`TravelFinanceDashboardAnalyticsTest`)
File: `tests/Feature/Travel/TravelFinanceDashboardAnalyticsTest.php`  
Hasil: **3 passed, 30 assertions (972 ms) — 100% PASS**
1. `test_expense_trend_dual_date_basis_and_cancelled_exclusion`: Memverifikasi Paid menggunakan `paid_at`, Unpaid menggunakan `rfp_date`, RFP cancelled dikecualikan, dan slot 6 bulan tersusun tepat.
2. `test_cost_center_breakdown_dpp_aggregation_and_reconciliation`: Memverifikasi sumber nominal `travel_rfp_orders.dpp_amount`, pengelompokan cost center, mapping null ke `NON-PROJECT / HO UNALLOCATED`, ketiadaan alokasi VAT, dan rekonsiliasi total DPP.
3. `test_get_dashboard_data_includes_trend_and_cost_center_breakdown`: Memverifikasi struktur data analitik lengkap yang dikirimkan service ke view.

#### B. Suite Gabungan Finance Dashboard
- `TravelFinanceDashboardKpiTest` + `MainDashboardFinanceIntegrationTest` + `TravelFinanceDashboardAnalyticsTest`:
  - **Hasil: 21 passed, 113 assertions (3,881 ms) — 100% PASS**

#### C. Suite Regresi Lengkap
1. **Vendor Credit Limit Test Suite**:
   - `vendor\bin\phpunit tests/Feature/Travel/VendorCreditLimitManagementTest.php`
   - **Hasil: 31 passed, 129 assertions (5,661 ms) — PASS**
2. **Travel RFP Lifecycle & UI Alerts Test Suite**:
   - `vendor\bin\phpunit tests/Feature/Travel/FinanceRfpMonitoringTest.php tests/Feature/Travel/RfpManagementTest.php tests/Feature/Travel/TravelRfpDetailUiTest.php tests/Feature/Travel/BookingUiGuidanceAndOperatorAlertsTest.php`
   - **Hasil: 47 passed, 420 assertions (8,991 ms) — PASS**
3. **Travel Role-Based Navigation Test Suite**:
   - `vendor\bin\phpunit tests/Feature/Travel/TravelRoleBasedNavigationTest.php`
   - **Hasil: 5 passed, 52 assertions (1,519 ms) — PASS**

**Total Test Suite Keseluruhan**: **104 passed tests, 714 assertions, 0 failure.**

---

### 5. Hasil Pemeriksaan Git Diff

- Seluruh perubahan lama dan file lokal yang belum di-commit tetap utuh.
- Tidak ada modifikasi skema database atau migration baru.
- Tidak ada modifikasi workflow transaksi RFP atau payment.
- Rute tetap berada pada Dashboard utama `/` dengan pengamanan `@can('travel.finance-dashboard-view')`.
- **Komitmen Keamanan**:
  - `git commit`: **TIDAK DILAKUKAN**
  - `git push`: **TIDAK DILAKUKAN**
  - `deployment`: **TIDAK DILAKUKAN**

---

### 6. Temuan dan Catatan Akhir

1. **Integritas Relasi**: Rekonsiliasi matematis antara header `travel_rfps.total_dpp` dengan jumlah `travel_rfp_orders.dpp_amount` terbukti klop (discrepancy = 0) pada seluruh transaksi normal yang dibuat melalui alur Travel RFP.
2. **Keterbatasan Chart.js**: Chart.js di-render secara dinamis di dalam browser. Jika pengguna login tanpa permission `travel.finance-dashboard-view`, blok Blade `@can` mencegah seluruh canvas dan script grafik terkirim ke klien, menjaga keamanan data finansial 100%.

---

**STATUS: PHASE 5.5.2 STEP 3 SELESAI.**
Semua fungsionalitas Finance Dashboard & Expense Monitoring kini telah terpasang lengkap, aman, dan teruji di Dashboard utama EIMS.
