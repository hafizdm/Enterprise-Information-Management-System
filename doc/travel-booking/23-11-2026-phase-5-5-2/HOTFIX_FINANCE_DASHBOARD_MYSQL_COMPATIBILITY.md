# LAPORAN HOTFIX
## FINANCE DASHBOARD EXPENSE TREND MYSQL COMPATIBILITY
### Phase 5.5.2 — Travel Management

---

### 1. Penyebab Teknis (Root Cause)

Pada implementasi Step 3 sebelumnya, query agregasi bulanan untuk seri **Paid Expenses** pada method `getExpenseTrend()` di `app/Services/Travel/TravelFinanceDashboardService.php` awalnya mengeksekusi ekspresi `strftime('%Y-%m', paid_at)` sebelum memeriksa kondisi fallback `if (DB::getDriverName() === 'mysql')`.

Akibatnya, ketika dijalankan pada koneksi MySQL riil di runtime web `/`:
1. Query pertama dengan fungsi SQLite `strftime()` langsung dieksekusi oleh query builder ke server database MySQL.
2. MySQL merespons dengan exception:
   `SQLSTATE[42000]: Syntax error or access violation: 1305 FUNCTION eims.strftime does not exist`
3. Hal ini memicu HTTP 500 error saat halaman Dashboard utama EIMS dibuka oleh role Finance atau Board of Director.

---

### 2. Query Sebelum dan Sesudah

#### Sebelum Perbaikan:
```php
// 2. Query Paid Series by paid_at (status = 'paid')
$paidResults = TravelRfp::query()
    ->where('status', 'paid')
    ->whereBetween('paid_at', [$startCarbon->startOfDay(), $trendEnd])
    ->selectRaw("strftime('%Y-%m', paid_at) as ym, COALESCE(SUM(total_expenses), 0) as total")
    ->groupBy('ym')
    ->get(); // <-- Terpicu error MySQL di sini!

if (DB::getDriverName() === 'mysql') {
    $paidResults = TravelRfp::query()
        ->where('status', 'paid')
        ->whereBetween('paid_at', [$startCarbon->startOfDay(), $trendEnd])
        ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as ym, COALESCE(SUM(total_expenses), 0) as total")
        ->groupBy('ym')
        ->get();
}
```

#### Sesudah Perbaikan (Driver-Aware Pre-Resolution):
```php
$trendStart = $startCarbon->format('Y-m-d');
$trendEnd = $endCarbon->endOfDay();

$isMysql = DB::connection()->getDriverName() === 'mysql';
$paidExpr = $isMysql ? "DATE_FORMAT(paid_at, '%Y-%m')" : "strftime('%Y-%m', paid_at)";
$unpaidExpr = $isMysql ? "DATE_FORMAT(rfp_date, '%Y-%m')" : "strftime('%Y-%m', rfp_date)";

// 2. Query Paid Series by paid_at (status = 'paid')
$paidResults = TravelRfp::query()
    ->where('status', 'paid')
    ->whereBetween('paid_at', [$startCarbon->startOfDay(), $trendEnd])
    ->selectRaw("{$paidExpr} as ym, COALESCE(SUM(total_expenses), 0) as total")
    ->groupBy('ym')
    ->get();

// 3. Query Unpaid Series by rfp_date (status = 'unpaid')
$unpaidResults = TravelRfp::query()
    ->where('status', 'unpaid')
    ->whereBetween('rfp_date', [$trendStart, $endCarbon->format('Y-m-d')])
    ->selectRaw("{$unpaidExpr} as ym, COALESCE(SUM(total_expenses), 0) as total")
    ->groupBy('ym')
    ->get();
```

---

### 3. File yang Diubah

- `app/Services/Travel/TravelFinanceDashboardService.php`:
  - Mengubah penentuan ekspresi SQL formatting tanggal menjadi driver-aware sebelum query di-compile/dieksekusi, menggunakan `DATE_FORMAT(column, '%Y-%m')` pada MySQL dan `strftime('%Y-%m', column)` pada SQLite.

---

### 4. Database Driver yang Digunakan

1. **MySQL (Production / Local Runtime)**:
   - Driver: `mysql`
   - Terverifikasi langsung via koneksi MySQL aktif aplikasi.
   - Query `DATE_FORMAT(paid_at, '%Y-%m')` dan `DATE_FORMAT(rfp_date, '%Y-%m')` berhasil dieksekusi 100% tanpa syntax error.
2. **SQLite In-Memory (Automated Testing)**:
   - Driver: `sqlite`
   - Terverifikasi langsung via automated test suite PHPUnit.
   - Query `strftime('%Y-%m', ...)` berhasil dieksekusi 100% tanpa syntax error.

---

### 5. Hasil Pengujian Aktual

#### A. Pengujian Langsung terhadap Koneksi MySQL
Verifikasi langsung via runtime bootstrap Laravel terhadap koneksi database MySQL:
```
Current DB Connection Driver: mysql
SUCCESS: Expense Trend executed without error!
Labels: Jun 2026, Jul 2026, Aug 2026, Sep 2026, Oct 2026, Nov 2026
Paid Series: [0,0,0,0,0,12835655.99]
Unpaid Series: [0,0,0,0,0,0]
SUCCESS: Full Dashboard Data executed without error!
Total Invoiced: 12835655.99
Cost Center items count: 3
```

#### B. Pengujian Automated Feature Tests (SQLite In-Memory)
- **`TravelFinanceDashboardAnalyticsTest`**: **3 passed, 30 assertions (972 ms) — PASS**
- **`TravelFinanceDashboardKpiTest`**: **8 passed, 22 assertions (1,536 ms) — PASS**
- **`MainDashboardFinanceIntegrationTest`**: **10 passed, 61 assertions (2,280 ms) — PASS**
- **Total Finance Dashboard Suite**: **21 passed, 113 assertions — PASS**

#### C. Pengujian Regresi Terkait
- **`VendorCreditLimitManagementTest`**: **31 passed, 129 assertions — PASS**
- **`FinanceRfpMonitoringTest` + `RfpManagementTest`**: **33 passed, 317 assertions — PASS**
- **`TravelRoleBasedNavigationTest`**: **5 passed, 52 assertions — PASS**
- **Total Regresi**: **69 passed, 498 assertions — 0 Failure**.

---

### 6. Git Diff Summary

- Perubahan hanya terbatas pada baris 173–225 di `app/Services/Travel/TravelFinanceDashboardService.php`.
- Tidak ada modifikasi skema database.
- Tidak ada commit, push, atau deployment. Semua perubahan lokal tersimpan di working directory lokal.

---

**STATUS: HOTFIX SELESAI & TERVERIFIKASI PADA MYSQL & SQLITE.**
Halaman utama `/` kini dapat dibuka dengan normal dan lancar oleh role Finance dan Board of Director tanpa HTTP 500 error.
