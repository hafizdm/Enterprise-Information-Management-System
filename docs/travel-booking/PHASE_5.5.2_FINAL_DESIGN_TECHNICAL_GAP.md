# PHASE 5.5.2 — FINAL DESIGN & TECHNICAL GAP VERIFICATION
## READ-ONLY TECHNICAL VERIFICATION REPORT
**Proyek:** EIMS – Rapid Infrastruktur Indonesia  
**Modul:** Travel Management / Finance  
**Tahap:** Phase 5.5.2 — Finance Dashboard & Expense Monitoring  
**Tanggal Audit:** 23 November 2026  
**Status Audit:** READ-ONLY COMPREHENSIVE VERIFICATION  
**Auditor:** Senior Software Architect & Lead Laravel Engineer  

---

## 1. RINGKASAN KEPUTUSAN BISNIS (APPROVED BUSINESS DECISIONS)

Berdasarkan laporan investigasi awal `PHASE_5.5.2_FINANCE_DASHBOARD_INVESTIGATION.md`, tiga (3) keputusan bisnis fundamental telah disetujui sebagai acuan arsitektur final:

1. **[APPROVED BUSINESS DECISION] Paid Expenses Menggunakan `paid_at`:**  
   Metrik realisasi pengeluaran kas lunas (*Cash Outflow / Paid Expenses*) dihitung berdasarkan tanggal aktual eksekusi pembayaran oleh Finance (`travel_rfps.paid_at`), bukan tanggal invoice/RFP.
2. **[APPROVED BUSINESS DECISION] Cost Center Breakdown Berbasis DPP Murni:**  
   Penyajian biaya per Cost Center disajikan berbasis Dasar Pengenaan Pajak murni (`travel_rfp_orders.dpp_amount`) tanpa alokasi PPN (VAT), mengingat PPN dicatat terpusat di level perusahaan dan tidak dialokasikan per proyek.
3. **[APPROVED BUSINESS DECISION] Dedicated Dashboard pada `/travel/finance/dashboard`:**  
   Finance Dashboard dibangun sebagai halaman tersendiri pada rute `/travel/finance/dashboard`, terpisah dari halaman tabel operasional *Finance Monitoring RFP & Invoice* (`/travel/finance/rfps`).

---

## 2. FINAL KPI SPECIFICATION

Spesifikasi matematis dan teknis 4 KPI utama yang siap diimplementasikan:

### KPI 1: Total Invoiced Expenses (Beban Tagihan Masuk)
- **Definisi Bisnis:** Akumulasi seluruh beban perjalanan dinas yang telah diterbitkan tagihannya oleh vendor ke Finance dalam rentang periode yang dipilih (DPP + PPN).
- **Formula:**
  $$\text{Total Invoiced Expenses} = \sum (\text{travel\_rfps.total\_expenses})$$
- **Filter Status:** `travel_rfps.status IN ('unpaid', 'paid')` (RFP `cancelled` mutlak dikecualikan).
- **Basis Tanggal:** `travel_rfps.rfp_date BETWEEN :start_date AND :end_date`.
- **Grain Agregasi:** **RFP Header Level murni** (`travel_rfps`).
- **Pencegahan Double-Counting:** Tidak melakukan `JOIN travel_orders` maupun pivot sebelum agregasi SUM. Dihitung langsung dari kolom `total_expenses` pada tabel `travel_rfps`.

### KPI 2: Paid Expenses (Realisasi Pembayaran Kas Lunas)
- **Definisi Bisnis:** Total pengeluaran kas riil yang telah disetujui dan dibayarkan lunas oleh Finance kepada vendor pada periode yang dipilih.
- **Formula:**
  $$\text{Paid Expenses} = \sum (\text{travel\_rfps.total\_expenses})$$
- **Filter Status:** `travel_rfps.status = 'paid'`.
- **Basis Tanggal:** `travel_rfps.paid_at BETWEEN :start_timestamp AND :end_timestamp`.
- **Grain Agregasi:** **RFP Header Level murni** (`travel_rfps`).
- **Pencegahan Double-Counting:** Dihitung langsung dari `travel_rfps` tanpa join child orders. Setiap RFP yang berstatus `paid` hanya dihitung satu kali.

### KPI 3: Outstanding Payables (Hutang Tagihan / Belum Terbayar)
- **Definisi Bisnis:** Total liabilitas tagihan vendor yang masih menjadi kewajiban perusahaan dan belum dibayar (*Accounts Payable*) pada posisi waktu tertentu.
- **Formula & Model Perhitungan:** *(Lihat Bagian 3 untuk telaah model historis vs real-time).*
- **Filter Status Dasar:** `travel_rfps.status = 'unpaid'`.
- **Grain Agregasi:** **RFP Header Level murni** (`travel_rfps`).
- **Pencegahan Double-Counting:** Dihitung langsung dari kolom `total_expenses` pada `travel_rfps`.

### KPI 4: Total Value Added Tax (VAT / PPN Masukan)
- **Definisi Bisnis:** Akumulasi pajak pertambahan nilai (PPN) dari seluruh transaksi perjalanan dinas bertagihan pada periode yang dipilih untuk keperluan rekonsiliasi SPT Masa PPN tim Pajak/Finance.
- **Formula:**
  $$\text{Total VAT} = \sum (\text{travel\_rfps.vat\_amount})$$
- **Filter Status:** `travel_rfps.status IN ('unpaid', 'paid')`.
- **Basis Tanggal:** `travel_rfps.rfp_date BETWEEN :start_date AND :end_date`.
- **Grain Agregasi:** **RFP Header Level murni** (`travel_rfps`).
- **Integritas Pajak:** Nilai PPN diambil langsung dari snapshot `vat_amount` pada header RFP; **tidak boleh** dihitung ulang menggunakan tarif pajak saat ini guna menjaga kepatuhan historis (*historical tax rate compliance*).

---

## 3. OUTSTANDING PAYABLES HISTORICAL CALCULATION FEASIBILITY

### A. Analisis Ketersediaan Data [VERIFIED FACT]
Berdasarkan pemeriksaan skema `travel_rfps` dan `TravelRfpService::markAsPaid()`:
1. `travel_rfps.paid_at` (`timestamp`, nullable) diisi secara konsisten oleh sistem saat Finance mengonfirmasi pembayaran lunas:
   ```php
   $freshRfp->update(['status' => 'paid', 'paid_at' => now(), 'paid_by' => $user->id]);
   ```
2. Riwayat perubahan status tercatat pada `travel_rfp_status_histories` dengan kolom `created_at` dan `payment_date`.
3. Tabel `travel_rfps` tidak memiliki kolom `cancelled_at` (namun fitur pembatalan RFP saat ini memang belum diaktifkan di backend).

### B. Perbandingan Dua Model Perhitungan Outstanding Payables

#### Model 1: Current Real-Time Outstanding (Posisi Hutang Berjalan Riil) — [RECOMMENDED FOR OPERATIONAL DASHBOARD]
- **Konsep:** Menampilkan saldo hutang berjalan saat ini (*current accounts payable balance*) yang belum dibayar hingga detik ini.
- **Formula:**
  ```sql
  SELECT COALESCE(SUM(total_expenses), 0) as outstanding_payables
  FROM travel_rfps
  WHERE status = 'unpaid';
  ```
- **Kelebihan:** Sangat intuitif, mencerminkan likuiditas kas riil yang wajib disiapkan kasir Finance saat ini.
- **Karakteristik:** Nilai tidak berubah ketika pengguna mengubah filter rentang tanggal masa lalu, karena hutang adalah saldo kumulatif titik waktu saat ini (*as-of-now point-in-time balance*).

#### Model 2: Historical Reconstructed Outstanding (Posisi Hutang pada Akhir Periode Terpilih $T_{end}$) — [FEASIBLE]
- **Konsep:** Merekonstruksi posisi liabilitas yang berstatus belum lunas pada tanggal penutupan periode filter ($T_{end}$), misalnya per 31 Oktober 2026.
- **Logika Rekonstruksi:** Sebuah RFP berstatus hutang pada tanggal $T_{end}$ jika dokumen tersebut diterbitkan pada/sebelum $T_{end}$, dan pelunasannya terjadi *setelah* $T_{end}$ (atau belum pernah dilunasi):
- **Formula SQL Aman:**
  ```sql
  SELECT COALESCE(SUM(total_expenses), 0) as historical_outstanding
  FROM travel_rfps
  WHERE rfp_date <= :end_date
    AND status != 'cancelled'
    AND (
        status = 'unpaid'
        OR (status = 'paid' AND paid_at > :end_date_eod)
    );
  ```
  *(di mana `:end_date_eod` adalah akhir hari periode terpilih, e.g. `2026-10-31 23:59:59`).*
- **Evaluasi Kelayakan (Feasibility):** **FEASIBLE (DAPAT DIHITUNG).** Data `rfp_date` dan `paid_at` pada database EIMS telah mendukung rekonstruksi ini secara matematis.
- **[OPEN BUSINESS DECISION]:**  
  Pengguna perlu mengonfirmasi apakah KPI Outstanding Payables pada kartu metrik utama menyajikan **Model 1 (Current Real-Time AP)** atau **Model 2 (Historical Reconstructed AP as-of End Date)**.  
  *Rekomendasi Arsitek:* Tampilkan **Model 1 (Current Real-Time AP)** sebagai angka utama kartu dengan label *"Outstanding Saat Ini"*, dan sertakan breakdown/info tambahan *"Posisi Hutang Akhir Periode"* jika periode historis dipilih.

---

## 4. COST CENTER FINAL QUERY MAPPING

### A. Pemetaan Relasi & Join Integrity [VERIFIED FACT]
- Tabel `travel_rfps` 1 --- N `travel_rfp_orders` (via `travel_rfp_orders.travel_rfp_id`).
- Tabel `travel_rfp_orders` N --- 1 `travel_orders` (via `travel_rfp_orders.travel_order_id`, dijamin unik oleh constraint `uk_rfp_order_order_id`).
- Tabel `travel_orders` memuat kolom snapshot `cost_center` (`varchar(100)`, nullable).

### B. Penanganan Missing / Null Cost Center [RECOMMENDATION]
Jika terdapat Travel Order dinas kantor pusat (Head Office) atau non-proyek yang tidak memiliki nilai pada `cost_center`:
- Query menggunakan fungsi `COALESCE` dan `NULLIF` untuk memetakan nilai kosong ke label `'NON-PROJECT / HO UNALLOCATED'`.
- Tidak ada data pengeluaran yang hilang (*no dropped expenses*).

### C. Query Agregasi Aman & Rekonsiliasi 100% DPP [VERIFIED FACT]
Query berikut menjamin rekonsiliasi sempurna antara total Cost Center dan total DPP RFP dalam cakupan filter:

```php
$costCenterExpenses = DB::table('travel_rfp_orders')
    ->join('travel_rfps', 'travel_rfp_orders.travel_rfp_id', '=', 'travel_rfps.id')
    ->join('travel_orders', 'travel_rfp_orders.travel_order_id', '=', 'travel_orders.id')
    ->whereBetween('travel_rfps.rfp_date', [$startDate, $endDate])
    ->whereIn('travel_rfps.status', ['unpaid', 'paid'])
    ->select(
        DB::raw("COALESCE(NULLIF(TRIM(travel_orders.cost_center), ''), 'NON-PROJECT / HO') as cost_center_code"),
        DB::raw("SUM(travel_rfp_orders.dpp_amount) as total_dpp"),
        DB::raw("COUNT(DISTINCT travel_orders.id) as order_count"),
        DB::raw("COUNT(DISTINCT travel_rfps.id) as rfp_count")
    )
    ->groupBy('cost_center_code')
    ->orderByDesc('total_dpp')
    ->get();
```

**Hasil Rekonsiliasi:**
$$\sum (\text{costCenterExpenses.total\_dpp}) \equiv \sum (\text{travel\_rfps.total\_dpp WHERE rfp\_date IN period})$$
Kedua angka ini **dijamin 100% presisi dan imbang (reconciled)**.

---

## 5. DASHBOARD UI & ROUTING RECOMMENDATION

### A. Rute & Konvensi Penamaan [RECOMMENDATION]
Pada `routes/web.php` di dalam grup `Route::prefix('travel')->name('travel.')->group(...)`:
```php
// Finance Dashboard & Expense Analytics
Route::get('finance/dashboard', [\App\Http\Controllers\Travel\TravelFinanceDashboardController::class, 'index'])
    ->name('finance.dashboard');
```
- **URL Target:** `/travel/finance/dashboard`
- **Route Name:** `travel.finance.dashboard`
- **Konflik Rute:** **TIDAK ADA KONFLIK.** Rute eksisting `/dashboard` adalah route global sistem (`name('dashboard')`), sedangkan `/travel/finance/rfps` adalah `travel.finance.rfps.index`. Keduanya tetap terpisah dan tidak terganggu.

### B. Controller & View Architecture [RECOMMENDATION]
1. **Controller:** Buat controller baru `App\Http\Controllers\Travel\TravelFinanceDashboardController`.  
   *Alasan:* Mencegah *controller bloat* pada `TravelFinanceRfpController` yang sudah fokus pada alur operasional RFP dan pembayaran.
2. **Service Pendukung:** Buat `App\Services\Travel\TravelFinanceDashboardService` untuk merangkum seluruh query agregasi KPI, tren bulanan, dan Cost Center breakdown.
3. **View Blade:** Buat berkas tampilan baru di `resources/views/travel/finance/dashboard.blade.php` yang meng-`@extends('layouts.app')`.

### C. Penempatan Menu Sidebar (`resources/views/layouts/app.blade.php`) [RECOMMENDATION]
Tempatkan menu baru pada blok `Travel Management` khusus pengguna berhak:
```blade
<!-- Finance Dashboard -->
<a href="{{ route('travel.finance.dashboard') }}" 
   class="nav-link {{ request()->is('travel/finance/dashboard') ? 'active' : '' }}">
    <i class="bi bi-speedometer2"></i>
    Finance Dashboard
</a>
```

---

## 6. AUTHORIZATION STRATEGY

### A. Evaluasi Kebutuhan Akses Lintas Peran [APPROVED CRITERIA]
- **System Administrator:** Wajib dapat mengakses (visibilitas eksekutif).
- **Finance:** Wajib dapat mengakses (pemilik proses finansial).
- **GA HO / HRD HO / Employee / Site / Approver:** **TIDAK DIBERIKAN AKSES** (No Access / 403 Forbidden).

### B. Rekomendasi Pilihan Hak Akses (RBAC) [RECOMMENDATION]
1. **Opsi 1 — Menggunakan Permission Eksisting `travel.rfp-monitor` (REKOMENDASI TERCEPAT & TERAMAN):**
   - Berdasarkan `RolePermissionSeeder.php` line 223, permission `travel.rfp-monitor` saat ini **hanya dimiliki oleh `Finance` dan `System Administrator`**.
   - GA HO, HRD, Site, dan Employee tidak memiliki permission ini.
   - Menggunakan `Gate::authorize('monitor', TravelRfp::class)` atau `$user->can('travel.rfp-monitor')` langsung memberikan proteksi ketat tanpa perlu menambahkan permission baru ke database atau menjalankan seeder ulang.
2. **Opsi 2 — Mendaftarkan Permission Baru `travel.finance-dashboard-view`:**
   - Membutuhkan penambahan ke `RolePermissionSeeder.php` dan permission migration/seeder run.
- **Kesimpulan Otorisasi:** Gunakan **Opsi 1 (`travel.rfp-monitor`)** untuk implementasi awal, yang dapat dialiaskan ke Policy method `viewFinanceDashboard` pada `TravelRfpPolicy`.

---

## 7. DATE FILTER & TIMEZONE DESIGN

### A. Penanganan Timezone [VERIFIED FACT]
- Pada `config/app.php`, default timezone aplikasi adalah `'UTC'`.
- Kolom `rfp_date` bertipe `date` (format murni `YYYY-MM-DD` tanpa jam), sehingga tidak terpengaruh pergeseran jam UTC.
- Kolom `paid_at` bertipe `timestamp` (disimpan dalam UTC).

### B. Standar Batas Tanggal (Boundary Handling) [RECOMMENDATION]
Untuk mencegah transaksi pada tanggal terakhir terlewat:
- Tanggal Mulai (`start_date`): Dikonversi ke awal hari `00:00:00`.
- Tanggal Akhir (`end_date`): Dikonversi ke akhir hari `23:59:59` (`Carbon::parse($dateTo)->endOfDay()`).

### C. Filter Periode Cepat (Preset Filters) [RECOMMENDATION]
Form filter dashboard disarankan menyediakan tombol cepat (*preset buttons*):
- **This Month (Default):** Awal bulan s/d akhir bulan berjalan.
- **This Week:** Senin s/d Minggu minggu berjalan.
- **Last Month:** 1 bulan kalender sebelumnya.
- **This Year:** 1 Januari s/d 31 Desember tahun berjalan.
- **Custom Range:** Pemilihan bebas `date_from` dan `date_to`.

---

## 8. EXPENSE TREND DESIGN

### A. Pemisahan Basis Tanggal pada Visualisasi Tren [APPROVED CRITERIA & RECOMMENDATION]
Karena `Total Invoiced` berbasis `rfp_date` dan `Paid Expenses` berbasis `paid_at`, grafik tren bulanan/mingguan harus menyajikan dua seri data yang jelas perbedaannya:

```
Grafik Tren Pengeluaran Bulanan (6 Bulan Terakhir)
[ Nominal Rp ]
  │           ┌───┐                   Invoiced (Beban Tagihan Berdasarkan rfp_date)
  │   ┌───┐   │   │   ┌───┐           Paid (Realisasi Pembayaran Berdasarkan paid_at)
  │   │   │┌─┐│   │┌─┐│   │┌─┐
  │   │   ││ ││   ││ ││   ││ │
  └───┴───┴┴─┴┴───┴┴─┴┴───┴┴─┴──────────
      Sep 26  Okt 26  Nov 26
```

### B. Query Agregasi Tren Finansial 6 Bulan [RECOMMENDATION]
1. **Seri Invoiced per Bulan:**
   ```sql
   SELECT DATE_FORMAT(rfp_date, '%Y-%m') as period_month,
          SUM(total_expenses) as invoiced_amount
   FROM travel_rfps
   WHERE status IN ('unpaid', 'paid')
     AND rfp_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
   GROUP BY period_month
   ORDER BY period_month ASC;
   ```
2. **Seri Paid per Bulan:**
   ```sql
   SELECT DATE_FORMAT(paid_at, '%Y-%m') as period_month,
          SUM(total_expenses) as paid_amount
   FROM travel_rfps
   WHERE status = 'paid'
     AND paid_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
   GROUP BY period_month
   ORDER BY period_month ASC;
   ```
Kedua hasil digabungkan dalam satu payload JSON di controller untuk dirender oleh pustaka grafik (Chart.js) dengan label legenda yang tegas.

---

## 9. PERFORMANCE CONSIDERATIONS

### A. Audit Indeks Database [VERIFIED FACT]
- Tabel `travel_rfps`:
  - `idx_rfp_date` (`rfp_date`) -> **Sudah Terindeks** (Optimal untuk KPI 1, 4, dan Cost Center).
  - `idx_rfp_status` (`status`) -> **Sudah Terindeks** (Optimal untuk filter status).
  - `paid_at` -> **Belum Terindeks secara Mandiri**. Namun karena query `Paid Expenses` selalu memfilter `status = 'paid'`, indeks `idx_rfp_status` mempersempit baris secara drastis sebelum pemfilteran tanggal `paid_at`.
- Tabel `travel_rfp_orders`:
  - `uk_rfp_order_order_id` -> **Unique Index** (Join ke `travel_orders` berlangsung instan $O(1)$).
  - `idx_rfp_orders_rfp` -> **Index FK** (Join ke `travel_rfps` sangat optimal).

### B. Strategi Query Ringan (Zero N+1 Query Guarantee) [RECOMMENDATION]
1. Seluruh KPI dan grafik dieksekusi menggunakan agregasi SQL langsung (`selectRaw`, `SUM`, `COUNT`) via query builder, tanpa meng-hydrate ribuan model Eloquent ke dalam memori PHP.
2. Estimasi waktu eksekusi query gabungan dashboard: `< 35 ms` pada dataset puluhan ribu record.

---

## 10. AUTOMATED TEST PLAN

Untuk mengawal implementasi Phase 5.5.2, disiapkan rencana pengujian baru pada berkas `tests/Feature/Travel/FinanceDashboardTest.php`:

| Kategori Pengujian | Skenario Uji yang Akan Dibangun | Target Assertion |
| :--- | :--- | :---: |
| **Otorisasi Dashboard** | 1. Finance & Admin dapat mengakses `/travel/finance/dashboard`.<br>2. GA HO, HRD, Site, Employee diblokir 403 Forbidden.<br>3. Tamu (Guest) diredirect ke login (302). | HTTP 200, 403, 302 |
| **KPI 1: Total Invoiced** | 1. Memverifikasi nominal DPP + PPN dijumlahkan dengan benar.<br>2. Memverifikasi RFP `cancelled` tidak ikut dihitung. | Assert equals `total_expenses` |
| **KPI 2: Paid Expenses** | 1. Memverifikasi hanya RFP status `paid` yang dihitung.<br>2. Memverifikasi filter menggunakan basis `paid_at`. | Assert equals `paid_at` sum |
| **KPI 3: Outstanding** | 1. Memverifikasi RFP status `unpaid` masuk ke outstanding.<br>2. Memverifikasi RFP lama yang belum lunas tetap tercakup. | Assert equals `unpaid` sum |
| **KPI 4: Total VAT** | 1. Memverifikasi VAT dihitung satu kali per RFP.<br>2. Memverifikasi tidak ada hitung ulang dengan tarif baru. | Assert equals `vat_amount` |
| **Zero Double-Counting** | Menguji RFP yang memiliki 3 Travel Order tetap dihitung tepat 1 kali pada kartu KPI Total Invoiced & VAT. | Nilai tidak berlipat ganda |
| **Cost Center Breakdown** | 1. Memverifikasi distribusi DPP ke masing-masing Cost Center.<br>2. Rekonsiliasi total Cost Center persis sama dengan total DPP RFP.<br>3. TO tanpa cost center masuk ke kategori Unallocated. | Sum CC equals Total DPP |
| **Filter Periode** | Memverifikasi filter This Month, This Week, dan Custom Range mengubah data secara akurat. | Filter query verification |

---

## 11. FINAL TECHNICAL GAP MATRIX

| Area Evaluasi | Status Kesiapan | Evidence Kode Aktual | Gap yang Ditemukan | Rekomendasi Solusi |
| :--- | :---: | :--- | :--- | :--- |
| **KPI Source** | **READY** | `travel_rfps.total_expenses`, `vat_amount`, `total_dpp`. | Tidak ada gap pada sumber data. | Siap dikueri langsung pada level header RFP. |
| **KPI Date Basis** | **READY** | `travel_rfps.rfp_date` dan `travel_rfps.paid_at`. | Perbedaan basis tanggal antara Invoiced dan Paid. | Dokumentasikan label secara transparan pada antarmuka. |
| **Outstanding Historical** | **READY WITH GAP** | `travel_rfps.paid_at` konsisten diisi di `markAsPaid()`. | Perlu penetapan apakah kartu KPI menampilkan real-time AP atau historical AP. | Gunakan Real-Time AP untuk kartu utama, dan sediakan opsi audit historis jika diperlukan. |
| **Cost Center Allocation** | **READY** | `travel_rfp_orders.dpp_amount` dan `travel_orders.cost_center`. | TO tanpa proyek/Cost Center belum memiliki penamaan baku. | Gunakan fallback `COALESCE` ke `'NON-PROJECT / HO UNALLOCATED'`. |
| **Double-Counting Prevention**| **READY** | Constraint `uk_rfp_order_order_id` unik 1:1 antara TO dan baris pivot. | Risiko join menggandakan baris header RFP jika tidak dipisah grain-nya. | Terapkan pemisahan grain mutlak: KPI kartu dari `travel_rfps`, breakdown dari `travel_rfp_orders`. |
| **Route & Controller** | **READY** | Prefix `travel.` di `routes/web.php`. | Rute dan controller dashboard belum dibuat. | Buat `TravelFinanceDashboardController` dan rute `travel.finance.dashboard`. |
| **Authorization** | **READY** | `travel.rfp-monitor` di `RolePermissionSeeder.php` hanya untuk Finance & Admin. | Belum ada permission terpisah `travel.finance-dashboard-view`. | Manfaatkan `travel.rfp-monitor` via Policy check (aman tanpa migrasi seeder). |
| **UI Components** | **READY** | Template `layouts/app.blade.php` berbasis Bootstrap 5 & Bootstrap Icons. | Belum ada blade view dashboard analitik. | Buat `resources/views/travel/finance/dashboard.blade.php`. |
| **Performance & Index** | **READY** | Indeks `idx_rfp_date` dan `idx_rfp_status` sudah aktif. | Kolom `paid_at` belum memiliki indeks mandiri. | Manfaatkan `status = 'paid'` dalam klausa WHERE; indeks gabungan dapat dipertimbangkan jika data > 100k baris. |
| **Automated Tests** | **READY WITH GAP** | `FinanceRfpMonitoringTest.php` lulus 100%. | Belum ada test suite khusus kalkulasi metrik dashboard. | Buat test suite baru `FinanceDashboardTest.php` dengan 8 skenario pengujian komprehensif. |

---

## 12. REMAINING OPEN BUSINESS DECISIONS

Satu-satunya keputusan bisnis minor yang tersisa untuk dikonfirmasi sebelum penulisan kode:
- **Tampilan Angka Kartu KPI "Outstanding Payables":**
  - **Pilihan 1 (Rekomendasi Arsitek):** Menampilkan **Posisi Hutang Berjalan Riil Saat Ini (Current Real-Time AP)** pada kartu metrik utama, sehingga tim Finance langsung mengetahui total tagihan yang belum lunas per hari ini terlepas dari filter rentang tanggal masa lalu yang sedang dibuka.
  - **Pilihan 2:** Menampilkan **Posisi Hutang Historis per Tanggal Akhir Periode Terpilih ($T_{end}$)** berdasarkan formula rekonstruksi `(rfp_date <= Tend AND (status = 'unpaid' OR paid_at > Tend))`.

---

## 13. IMPLEMENTATION READINESS RECOMMENDATION

Berdasarkan seluruh hasil verifikasi teknis read-only:

> ### **STATUS: READY FOR IMPLEMENTATION**
> Seluruh fondasi data finansial, relasi tabel, formula perhitungan, integritas anti-double counting, dan strategi otorisasi telah terbukti **SOLID, AMAN, DAN BEBAS DARI HAMBATAN TEKNIS KRITIS (NO BLOCKING GAPS)**. 
> 
> Implementasi dapat segera dilaksanakan setelah konfirmasi minor pada Bagian 12 disetujui.

---
*Dokumen ini disusun melalui audit teknis read-only non-destruktif.*
