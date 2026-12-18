# LAPORAN INVESTIGASI TEKNIS (READ-ONLY)
## PHASE 5.5.4 – VENDOR PAYMENT REPORT
### EIMS Travel Management – Finance

**Mode:** READ-ONLY REPOSITORY INVESTIGATION  
**Tanggal Investigasi:** 2026-11-23  
**Proyek:** EIMS – Rapid Infrastruktur Indonesia  

---

### 1. Executive Summary

Investigasi teknis menyeluruh secara **READ-ONLY** telah dilakukan terhadap repository aktual EIMS Travel Management untuk memetakan kesiapan implementasi **Phase 5.5.4 – Vendor Payment Report**.

**Kesimpulan Kesiapan:** **READY WITH CONDITIONS (Siap Diimplementasikan dengan Persetujuan Keputusan Bisnis)**

1. **Kesiapan Skema Data & Pembayaran (100% Tersedia)**:
   - Seluruh data pembayaran vendor sudah tersedia secara lengkap dan terstruktur pada tabel `travel_rfps`, dengan relasi langsung ke `vendors` (`vendor_id`) dan `users` / `employees` (`paid_by` $\rightarrow$ `users.employee_id` $\rightarrow$ `employees.full_name`).
   - Proses pelunasan pada `TravelRfpService::markAsPaid()` selalu dilakukan secara utuh (100% per RFP, tanpa pembayaran parsial) dan secara atomik mencatat `status = 'paid'`, `paid_at = now()`, `paid_by = $user->id`, serta jejak audit di `travel_rfp_status_histories`.
   - Sumber nominal pembayaran yang sah dan terverifikasi adalah **`travel_rfps.total_expenses`** (`total_dpp + vat_amount`).
2. **Kesiapan Fasilitas Export**:
   - **PDF Export**: Sudah tersedia library **`barryvdh/laravel-dompdf` (`^3.1`)** di `composer.json` dan telah aktif digunakan pada fitur PDF SPD, Leave, dan Business Card.
   - **CSV Export**: Dapat diimplementasikan langsung secara native menggunakan `Symfony\Component\HttpFoundation\StreamedResponse` (`response()->streamDownload()` dengan `fputcsv()`) tanpa perlu menginstal package baru.
   - **Excel (`.xlsx`) Export**: Package `maatwebsite/excel` atau `phpoffice/phpspreadsheet` **belum terinstal** di `composer.json`.
3. **Keputusan Bisnis yang Perlu Disepakati Sebelum Implementasi**:
   - Penentuan lokasi halaman/menu laporan (apakah terintegrasi dengan `/travel/finance/rfps` atau sebagai halaman/menu laporan tersendiri `/travel/finance/reports/vendor-payments`).
   - Penentuan cakupan status default pada Vendor Payment Report (apakah default hanya menampilkan `paid` dengan opsi filter `unpaid`/`cancelled`, dan bagaimana filter tanggal memperlakukan `paid_at` vs `rfp_date`).
   - Penentuan hak akses role (apakah hanya **Finance**, ataukah **Board of Director** juga diberikan akses melihat/mengunduh Vendor Payment Report).

---

### 2. Kondisi Repository dan Git Status

Pemeriksaan `git status -s` dilakukan sebelum investigasi dimulai:
- Seluruh perubahan lokal yang belum di-commit dari tahap-tahap sebelumnya (Phase 5.2 s/d Phase 5.5.3) tercatat utuh di working tree.
- Selama investigasi ini, **tidak ada satu pun file aplikasi, migration, seeder, controller, model, service, route, Blade, atau test yang diubah**.
- Tidak ada perintah commit, push, stash, reset, atau deployment yang dijalankan.

#### Daftar File yang Diperiksa (READ-ONLY):
1. `composer.json`
2. `routes/web.php`
3. `database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php`
4. `database/migrations/2026_11_19_000024_create_travel_rfp_status_histories_table.php`
5. `database/seeders/RolePermissionSeeder.php`
6. `app/Models/Travel/TravelRfp.php`
7. `app/Models/Travel/TravelRfpOrder.php`
8. `app/Models/Travel/TravelRfpStatusHistory.php`
9. `app/Models/Travel/TravelOrder.php`
10. `app/Models/Travel/Vendor.php`
11. `app/Models/User.php`
12. `app/Services/Travel/TravelRfpService.php`
13. `app/Services/Travel/TravelFinanceDashboardService.php`
14. `app/Http/Controllers/Travel/TravelFinanceRfpController.php`
15. `app/Http/Controllers/Travel/TravelRfpController.php`
16. `app/Policies/Travel/TravelRfpPolicy.php`
17. `resources/views/layouts/app.blade.php`
18. `resources/views/travel/finance/rfps/index.blade.php`
19. `resources/views/travel/finance/rfps/show.blade.php`

---

### 3. Database Schema & Relationship Mapping

#### A. Struktur Tabel `travel_rfps`
Sumber: `database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php` (baris 15–38) & `app/Models/Travel/TravelRfp.php` (baris 15–45).

| No. | Kebutuhan Data | Tabel & Kolom Aktual | Tipe Data & Cast | Relasi / Keterangan |
|---|---|---|---|---|
| 1 | **Vendor pada RFP** | `travel_rfps.vendor_id` | `BIGINT UNSIGNED` (FK ke `vendors.id`) | Relasi `TravelRfp::vendor()` (`BelongsTo(Vendor::class, 'vendor_id')`). Nama vendor: `$rfp->vendor->name`, kode: `$rfp->vendor->code`. |
| 2 | **Nomor RFP & Nomor Invoice** | `travel_rfps.rfp_number`, `travel_rfps.invoice_number` | `VARCHAR(100)` (`rfp_number` UNIQUE) | Diinput saat pembuatan RFP oleh GA HO. |
| 3 | **Tanggal RFP & Tanggal Invoice** | `travel_rfps.rfp_date` | `DATE` (cast `'date'`) | Diisi dengan `now()->toDateString()` saat RFP dibuat (`TravelRfpService::createRfp()` baris 115). **Catatan Fakta**: Tidak terdapat kolom `invoice_date` terpisah di tabel `travel_rfps`; tanggal tagihan mengacu pada `rfp_date`. |
| 4 | **Nilai DPP** | `travel_rfps.total_dpp` | `DECIMAL(15,2)` (cast `'decimal:2'`) | Hasil penjumlahan `SUM(travel_rfp_orders.dpp_amount)` dari seluruh Travel Order di dalam RFP tersebut. |
| 5 | **Nilai PPN (VAT)** | `travel_rfps.vat_amount` | `DECIMAL(15,2)` (cast `'decimal:2'`) | Dihitung pada level header RFP: `round($totalDpp * $vatRate, 2)`. |
| 6 | **Total Tagihan / Biaya** | `travel_rfps.total_expenses` | `DECIMAL(15,2)` (cast `'decimal:2'`) | Dihitung pada level header RFP: `round($totalDpp + $vatAmount, 2)`. |
| 7 | **Status Pembayaran** | `travel_rfps.status` | `ENUM('unpaid','paid','cancelled')` | Default `'unpaid'`. |
| 8 | **Tanggal Pembayaran** | `travel_rfps.paid_at` | `TIMESTAMP NULL` (cast `'datetime'`) | Diisi dengan `now()` saat `TravelRfpService::markAsPaid()` dieksekusi. |
| 9 | **Pengonfirmasi Pembayaran** | `travel_rfps.paid_by` | `BIGINT UNSIGNED NULL` (FK ke `users.id`) | Relasi `TravelRfp::paidBy()` (`BelongsTo(User::class, 'paid_by')`). |
| 10 | **Nama Lengkap Pengonfirmasi** | `users.employee_id` $\rightarrow$ `employees.full_name` | `VARCHAR` | Diakses melalui `$rfp->paidBy?->employee?->full_name` (atau accessor `$rfp->paidBy?->full_name` pada `app/Models/User.php` baris 58–61). |

#### B. Struktur Tabel Pendukung
1. **`travel_rfp_orders`** (`app/Models/Travel/TravelRfpOrder.php`):
   - Kolom: `id`, `travel_rfp_id`, `travel_order_id` (UNIQUE), `dpp_amount` (`DECIMAL(15,2)`).
   - Menghubungkan 1 RFP dengan banyak `TravelOrder` (relasi $1:N$ dari `travel_rfps` ke `travel_rfp_orders`).
2. **`travel_rfp_status_histories`** (`app/Models/Travel/TravelRfpStatusHistory.php`):
   - Kolom: `id`, `travel_rfp_id`, `from_status`, `to_status`, `changed_by` (FK `users.id`), `payment_date` (`DATE NULL`), `notes` (`TEXT NULL`), `created_at`, `updated_at`.
3. **`vendors`** (`app/Models/Travel/Vendor.php`):
   - Menyimpan master vendor termasuk informasi rekening pembayaran: `code`, `name`, `bank_name`, `bank_account_number`, `bank_account_holder`, `is_active`.

---

### 4. Payment Workflow Analysis

Berdasarkan audit pada `app/Services/Travel/TravelRfpService.php` (`createRfp()` baris 40–176 dan `markAsPaid()` baris 228–267) serta `app/Http/Controllers/Travel/TravelFinanceRfpController.php`:

1. **Apakah pembayaran dilakukan pada tingkat RFP?**
   - **Fakta Terverifikasi**: **YA**. Pembayaran dikonfirmasi pada tingkat header `TravelRfp` (`POST /travel/finance/rfps/{rfp}/mark-as-paid`).
2. **Apakah sistem mendukung pembayaran parsial?**
   - **Fakta Terverifikasi**: **TIDAK**. Tidak ada kolom `paid_amount` atau tabel cicilan pembayaran. Ketika suatu RFP ditandai sebagai `paid` melalui `markAsPaid()`, seluruh nilai `travel_rfps.total_expenses` dinyatakan lunas (100% full settlement).
3. **Apakah satu RFP dapat mencakup beberapa Travel Order?**
   - **Fakta Terverifikasi**: **YA**. Method `TravelRfpService::createRfp()` menerima array `travel_order_ids` (minimal 1 order, dari vendor yang sama), membuat baris pivot di `travel_rfp_orders` untuk masing-masing order, dan menjumlahkan `dpp_amount` ke `travel_rfps.total_dpp`.
4. **Apakah `paid_at` dan `paid_by` dicatat secara konsisten?**
   - **Fakta Terverifikasi**: **YA**. Di dalam `TravelRfpService::markAsPaid()` (baris 247–263), pembaruan `status = 'paid'`, `paid_at = $now`, `paid_by = $user->id`, dan pembuatan record `TravelRfpStatusHistory` dieksekusi dalam satu blok `DB::transaction()` dengan `lockForUpdate()`.
5. **Bagaimana sistem menangani RFP berstatus `unpaid`, `paid`, dan `cancelled`?**
   - `unpaid`: Status awal saat RFP dibuat oleh GA HO. Memakai kuota *Used Credit* vendor (berdasarkan `total_dpp`) dan masuk ke *Current Outstanding Payables*.
   - `paid`: Status setelah dikonfirmasi lunas oleh Finance. Melepaskan *Used Credit* vendor dan masuk ke *Paid Expenses* berdasarkan `paid_at`.
   - `cancelled`: Status yang tersedia pada enum schema database. RFP berstatus `cancelled` tidak dapat ditandai `paid` (`markAsPaid()` baris 240–244 menolak dengan `ValidationException`) dan selalu dikecualikan dari seluruh perhitungan biaya.
6. **Apakah ada mekanisme pembatalan atau pembalikan status `paid`?**
   - **Fakta Terverifikasi**: **TIDAK ADA**. Di seluruh repository tidak terdapat method atau endpoint untuk mengubah RFP yang sudah `paid` kembali menjadi `unpaid` atau `cancelled`.
7. **Apakah riwayat status (`travel_rfp_status_histories`) dapat digunakan untuk merekonstruksi riwayat pembayaran?**
   - **Fakta Terverifikasi**: Tabel `travel_rfp_status_histories` mencatat setiap aksi `markAsPaid()` beserta `changed_by`, `payment_date`, `notes`, dan `created_at`. Namun, untuk query laporan utama, kolom `travel_rfps.paid_at` dan `travel_rfps.paid_by` pada header `travel_rfps` sudah 100% sinkron dan lebih efisien untuk di-query serta di-filter langsung, sedangkan `statusHistories` berguna untuk mengambil `notes` pembayaran terakhir jika diperlukan.

---

### 5. Payment Report Data Mapping

Evaluasi kesiapan setiap kolom yang dibutuhkan pada **Vendor Payment Report**:

| Kolom Laporan | Sumber Tabel & Field Aktual | Kesiapan & Aturan Pemetaan |
|---|---|---|
| **Payment Date** | `travel_rfps.paid_at` | **SIAP (100%)**. Format `d/m/Y H:i` (atau `d/m/Y`) jika `status === 'paid' && paid_at !== null`. Jika `status !== 'paid'`, tampilkan `-`. Jika `status === 'paid'` namun `paid_at === null` (data legacy), tampilkan `Data tidak tersedia`. |
| **Vendor** | `vendors.name` & `vendors.code` (via `travel_rfps.vendor_id`) | **SIAP (100%)**. Diakses melalui `$rfp->vendor->name` dan `$rfp->vendor->code`. |
| **RFP Number** | `travel_rfps.rfp_number` | **SIAP (100%)**. Dapat diberi link ke halaman detail RFP (`travel.finance.rfps.show`). |
| **Invoice Number** | `travel_rfps.invoice_number` | **SIAP (100%)**. Tersedia langsung pada header `travel_rfps`. |
| **DPP** | `travel_rfps.total_dpp` | **SIAP (100%)**. Nilai Dasar Pengenaan Pajak sebelum PPN pada header RFP. |
| **VAT** | `travel_rfps.vat_amount` | **SIAP (100%)**. Nilai PPN pada header RFP. |
| **Payment Amount** | `travel_rfps.total_expenses` | **SIAP (100%)**. Karena pembayaran dilakukan secara penuh per RFP (`total_dpp + vat_amount`), `total_expenses` adalah nominal tagihan sekaligus nominal pembayaran aktual ketika status `paid`. |
| **Payment Status** | `travel_rfps.status` | **SIAP (100%)**. Nilai enum: `'paid'`, `'unpaid'`, `'cancelled'`. |
| **Confirmed By** | `travel_rfps.paid_by` $\rightarrow$ `users.employee_id` $\rightarrow$ `employees.full_name` | **SIAP (100%)**. Resolusi: `$rfp->paidBy?->employee?->full_name ?: ($rfp->paidBy?->full_name ?: ($rfp->paidBy?->username ?? 'Finance'))` saat `status === 'paid'`, atau `-` saat `unpaid`/`cancelled`. |

*(Informasi tambahan opsional yang juga tersedia tanpa perubahan skema: `RFP Date` dari `travel_rfps.rfp_date`, `Cost Center` dari `$rfp->cost_center_display`, `Bank Info` dari `$rfp->vendor->bank_name` / `bank_account_number`, dan `Payment Notes` dari relasi `statusHistories`).*

---

### 6. Filter & Search Readiness

Berdasarkan pemeriksaan pola filter di `TravelFinanceRfpController::index()` (baris 35–59) dan `TravelFinanceDashboardService`:

1. **Filter Vendor (`vendor_id`)**:
   - **Siap**: Query `where('vendor_id', $vendorId)` dengan dropdown daftar vendor dari `Vendor::orderBy('name')->get()`.
2. **Filter Status Pembayaran (`status`)**:
   - **Siap**: Pada halaman monitoring `/travel/finance/rfps`, dropdown status saat ini menyediakan `Semua Status`, `UNPAID`, dan `PAID`.
   - Untuk **Vendor Payment Report**, perlu ditentukan apakah default tampilan adalah **`paid` saja** (karena judulnya *Vendor Payment Report* / Laporan Pembayaran Vendor) atau **`Semua Status` (`paid` & `unpaid`)**.
3. **Pencarian Nomor RFP & Nomor Invoice (`search`)**:
   - **Siap**: Pola existing pada `TravelFinanceRfpController::index()` baris 35–40 sudah mendukung pencarian simultan `rfp_number LIKE %search%` atau `invoice_number LIKE %search%`. Dapat diperluas untuk mencakup nama/kode vendor via `orWhereHas('vendor', ...)`.
4. **Filter Periode Tanggal (Perbedaan Krusial `paid_at` vs `rfp_date`)**:
   - **Kondisi Existing di `/travel/finance/rfps`**: Input `date_from` dan `date_to` saat ini memfilter berdasarkan **`rfp_date`** (`whereDate('rfp_date', '>=', $dateFrom)`).
   - **Analisis untuk Vendor Payment Report**:
     * Apabila pengguna memfilter berdasarkan **Periode Tanggal Pembayaran (`paid_at`)**, maka otomatis hanya RFP yang memiliki `paid_at` (yakni berstatus `paid`) yang cocok dengan rentang tanggal tersebut. RFP `unpaid` dan `cancelled` memiliki `paid_at = NULL`, sehingga tidak akan muncul jika difilter dengan `WHERE paid_at BETWEEN ...`.
     * **Rekomendasi Perilaku Filter yang Paling Konsisten**:
       - Sediakan opsi atau pemisahan jelas antara **Periode Tanggal Pembayaran (`paid_at`)** dan **Periode Tanggal RFP (`rfp_date`)**, ATAU:
       - Jika laporan menampilkan khusus transaksi yang sudah dibayar (`status = 'paid'`), filter tanggal menggunakan `paid_at`. Jika pengguna memilih status `unpaid` atau `all`, filter tanggal dapat diterapkan pada `rfp_date` atau memiliki dua filter terpisah (`Periode RFP` dan `Periode Bayar`).

---

### 7. Export Capability

Pemeriksaan terhadap `composer.json` dan seluruh direktori `app/`:

1. **Export PDF (`barryvdh/laravel-dompdf`)**:
   - **Status**: **TERSEDIA & AKTIF DIGUNAKAN**.
   - Terdaftar di `composer.json` baris 10: `"barryvdh/laravel-dompdf": "^3.1"`.
   - Digunakan dengan facade `Barryvdh\DomPDF\Facade\Pdf::loadView(...)` pada `DigitalBusinessCardService`, `SpdReportNotification`, `LeaveApprovedEmployeeNotification`, dll.
2. **Export CSV (Native Laravel / Symfony StreamedResponse)**:
   - **Status**: **TERSEDIA SECARA NATIVE (Tanpa Library Tambahan)**.
   - Laravel `response()->streamDownload(function () { ... fputcsv($handle, ...); }, 'filename.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])` dapat langsung digunakan dan kompatibel penuh dengan Microsoft Excel (dengan penambahan UTF-8 BOM `\xEF\xBB\xBF`).
3. **Export Excel `.xlsx`**:
   - **Status**: **BELUM TERSEDIA**.
   - Tidak ada `maatwebsite/excel`, `phpoffice/phpspreadsheet`, atau `openspout/openspout` di dalam `composer.json`.
4. **Permission Export di Seeder**:
   - Di `database/seeders/RolePermissionSeeder.php` (baris 219–220 & 285–286), role **`Finance`**, **`HRD`**, **`Document Control`**, **`Board of Director`**, dan **`System Administrator`** sudah memiliki permission umum `report.view` dan `report.export`.
   - Namun pada modul Travel Management, permission dibuat spesifik dengan prefix `travel.*` (seperti `travel.rfp-monitor`, `travel.finance-dashboard-view`).
5. **Rekomendasi Format Export**:
   - Gunakan **CSV (Excel-compatible UTF-8 BOM)** dan/atau **PDF (`barryvdh/laravel-dompdf`)** karena keduanya dapat dibangun dengan **0 dependency baru** dan bekerja sangat cepat serta stabil.

---

### 8. Authorization & Navigation

#### A. Kondisi Authorization Saat Ini
1. **Finance RFP Monitoring (`/travel/finance/rfps`)**:
   - Dikontrol oleh `TravelRfpPolicy::monitor(User $user)` (`app/Policies/Travel/TravelRfpPolicy.php` baris 145–165).
   - **Hanya mengizinkan role `Finance`** (atau user dengan permission `travel.rfp-monitor`).
   - Menolak secara eksplisit: `System Administrator`, `Super Admin`, `Admin`, `Management`, `GA HO`, `HRD`, `HR/GA Site`, `Board of Director`, dan `Employee`.
2. **Finance Dashboard (`/`)**:
   - Dikontrol oleh permission `travel.finance-dashboard-view`.
   - Mengizinkan role **`Finance`** dan **`Board of Director`**, serta menolak `System Administrator` dan role lainnya.

#### B. Kondisi Sidebar Navigation (`resources/views/layouts/app.blade.php`)
- Pada section sidebar **Travel Management** (baris 894–903):
  ```blade
  <!-- Finance RFP & Invoice Monitoring (Finance only - Strictly NOT for GA HO, HRD, Site, or Admin) -->
  @if(!$isAdmin && !$isGaHo && !$isHrd && !$isSite && ($isFinance || $user->can('travel.rfp-monitor')))
      <a
          href="{{ route('travel.finance.rfps.index') }}"
          class="nav-link {{ request()->is('travel/finance*') ? 'active' : '' }}"
      >
          <i class="bi bi-cash-coin"></i>
          Monitoring RFP &amp; Invoice
      </a>
  @endif
  ```
- Pada baris 1265–1267 terdapat komentar placeholder `<!-- REPORTS (TEMPORARILY HIDDEN) -->`.

---

### 9. Data Accuracy & Reconciliation Risks

Analisis risiko akurasi perhitungan dan strategi pencegahannya:

| No. | Risiko | Analisis & Bukti Teknis di Repository | Rekomendasi Pencegahan Query |
|---|---|---|---|
| 1 | **Satu RFP memiliki banyak Travel Order (Risiko Double Counting akibat JOIN)** | Satu baris `travel_rfps` berelasi $1:N$ ke `travel_rfp_orders` dan `travel_orders`. Jika query laporan melakukan `JOIN travel_orders` lalu menghitung `SUM(travel_rfps.total_expenses)`, maka RFP yang memiliki 3 Travel Order akan terhitung $3 \times$ lipat. | **WAJIB** melakukan query utama dan agregasi summary (`SUM(total_dpp)`, `SUM(vat_amount)`, `SUM(total_expenses)`) murni pada tabel header **`travel_rfps`** tanpa `JOIN` ke `travel_rfp_orders` / `travel_orders`. Gunakan Eloquent `with(['vendor', 'paidBy.employee', 'travelOrders.travelRequest.project'])` (eager loading terpisah) jika ingin menampilkan daftar Cost Center per baris. |
| 2 | **Perbedaan `total_expenses` vs `total_dpp` & Pencegahan Duplikasi VAT** | `total_dpp` adalah murni DPP; `vat_amount` adalah PPN pada header RFP; `total_expenses` sudah merupakan `total_dpp + vat_amount`. | Jangan pernah menjumlahkan `total_expenses + vat_amount`. Gunakan tiga kolom terpisah dari header `travel_rfps`: `DPP = total_dpp`, `VAT = vat_amount`, dan `Payment Amount = total_expenses`. |
| 3 | **Cancelled RFP tidak boleh dihitung sebagai pembayaran** | `travel_rfps.status` dapat bernilai `'cancelled'`. | Selalu kecualikan `status = 'cancelled'` dari total ringkasan pembayaran (`where('status', '!=', 'cancelled')` atau `where('status', 'paid')` untuk total yang sudah dibayar). |
| 4 | **Unpaid RFP tidak boleh diklaim sebagai pembayaran yang sudah terjadi** | `unpaid` adalah tagihan yang belum dibayar (Outstanding Payables). | Jika laporan menampilkan semua status (`paid` & `unpaid`), pisahkan dengan tegas antara **Total Paid Amount** (`status = 'paid'`) dan **Total Outstanding / Unpaid Amount** (`status = 'unpaid'`), atau pada kolom `Payment Amount` / `Payment Date` hanya isi nilai pembayaran aktual untuk baris berstatus `paid`. |
| 5 | **Rekonsiliasi dengan Finance Dashboard (`/`)** | Pada Finance Dashboard (`TravelFinanceDashboardService`), KPI **Paid Expenses** dihitung dari `SUM(travel_rfps.total_expenses) WHERE status = 'paid' AND paid_at BETWEEN start AND end`. | Dengan menggunakan `travel_rfps.total_expenses`, `status = 'paid'`, dan filter `paid_at` pada Vendor Payment Report, total pembayaran pada laporan akan **100% klop (reconciled)** sampai ke satuan Rupiah dengan KPI **Paid Expenses** di Finance Dashboard. |
| 6 | **`paid_at` kosong pada data legacy / test** | Di alur normal `markAsPaid()`, `paid_at` selalu terisi. Namun pada fixture test manual, `paid_at` bisa `null`. | Gunakan null-safe rendering `$rfp->paid_at ? $rfp->paid_at->format('d/m/Y H:i') : 'Data tidak tersedia'` dan jangan pernah menggantinya dengan `rfp_date`. |

---

### 10. Identified Gaps

Berdasarkan kondisi repository saat ini, berikut adalah komponen yang **belum ada** untuk fitur **Vendor Payment Report**:

1. **GAP-VPR-01 (Route & Controller Action / Halaman Laporan)**:
   - Belum ada route atau method khusus untuk **Vendor Payment Report** (saat ini hanya ada `/travel/finance/rfps` untuk daftar Monitoring RFP & konfirmasi pembayaran).
2. **GAP-VPR-02 (Filter Berdasarkan Tanggal Pembayaran `paid_at`)**:
   - Halaman `/travel/finance/rfps` saat ini hanya memiliki filter `Periode Tanggal RFP` (`rfp_date`), belum memiliki filter berdasarkan **`Periode Tanggal Pembayaran` (`paid_at`)**.
3. **GAP-VPR-03 (Summary / Total Ringkasan Pembayaran Vendor)**:
   - Pada halaman `/travel/finance/rfps` belum terdapat baris/kartu ringkasan agregasi total nilai hasil filter (Total DPP, Total VAT, Total Paid / Payment Amount).
4. **GAP-VPR-04 (Fasilitas Export Laporan Pembayaran Vendor)**:
   - Belum terdapat endpoint export (CSV / PDF) untuk mengunduh laporan pembayaran vendor sesuai filter yang dipilih.

---

### 11. Recommended Technical Approach

Terdapat dua opsi arsitektur yang bersih dan berisiko regresi sangat rendah:

#### Opsi Arsitektur 1: Halaman Dedicated Vendor Payment Report (`/travel/finance/reports/vendor-payments` atau `/travel/finance/payments`)
- Membuat halaman laporan khusus read-only di bawah menu Travel Management (misal: menu **"Vendor Payment Report"** di bawah **"Monitoring RFP & Invoice"** pada sidebar Finance).
- Menyediakan:
  1. Ringkasan 3 kartu agregasi sesuai filter aktif: **Total DPP**, **Total VAT (PPN)**, dan **Total Payment Amount (`total_expenses`)**.
  2. Filter: **Periode Tanggal Pembayaran (`paid_at`)** (atau opsi basis tanggal), **Vendor**, **Payment Status** (default `paid` atau `all`), dan **Pencarian (`rfp_number` / `invoice_number`)**.
  3. Tabel 9 kolom sesuai spesifikasi: `Payment Date`, `Vendor`, `RFP Number`, `Invoice Number`, `DPP`, `VAT`, `Payment Amount`, `Payment Status`, `Confirmed By`.
  4. Tombol **Export CSV** dan/atau **Export PDF** (menggunakan `StreamedResponse` / `DomPDF` yang sudah ada).
- **Keunggulan**: Memisahkan dengan rapi antara halaman kerja operasional (*Monitoring & Mark as Paid*) dan halaman pelaporan/rekapitulasi (*Vendor Payment Report*), serta menjaga halaman `/travel/finance/rfps` tetap ringan dan tidak berubah perilakunya.

#### Opsi Arsitektur 2: Memperkaya Halaman `/travel/finance/rfps` yang Sudah Ada
- Menambahkan filter `Periode Tanggal Pembayaran`, ringkasan total, dan tombol export langsung di `/travel/finance/rfps`.
- **Kelemahan**: Mencampur fitur antrean operasional (`Mark as Paid`) dengan fitur laporan historis dalam satu halaman yang sama.

*(Rekomendasi Teknis: **Opsi Arsitektur 1** lebih bersih, modular, dan memiliki risiko regresi 0% terhadap test `FinanceRfpMonitoringTest` yang sudah ada).*

---

### 12. Open Business Decisions (Perlu Persetujuan User Sebelum Implementasi)

Sebelum melangkah ke tahap desain final dan implementasi Phase 5.5.4, mohon konfirmasi atas **5 keputusan bisnis** berikut:

1. **Penempatan Halaman**:
   - Apakah **Vendor Payment Report** dibuat sebagai halaman & menu tersendiri (misal `/travel/finance/payment-report` di sidebar Travel Management), atau digabungkan ke halaman `/travel/finance/rfps`?
2. **Cakupan Status Default & Nilai `Payment Amount` untuk Unpaid/Cancelled**:
   - Apakah pada saat halaman dibuka pertama kali, laporan menampilkan **hanya RFP yang sudah `PAID`**, atau menampilkan **semua status (`PAID`, `UNPAID`, `CANCELLED`)**?
   - Jika baris `UNPAID` atau `CANCELLED` ditampilkan, apakah kolom `Payment Amount` menampilkan nominal tagihan (`total_expenses`) atau `Rp 0` / `-` (mengingat pembayaran aktual belum terjadi)?
3. **Perilaku Filter Tanggal**:
   - Apakah filter tanggal pada laporan ini memfilter berdasarkan **Tanggal Pembayaran (`paid_at`)** saja, atau menyediakan dua filter / pilihan basis tanggal (`Tanggal Pembayaran` vs `Tanggal RFP`) agar baris `UNPAID` (yang `paid_at`-nya `NULL`) tetap dapat difilter berdasarkan periode?
4. **Hak Akses Role**:
   - Apakah Vendor Payment Report ini **hanya untuk role `Finance`** (mengikuti permission `travel.rfp-monitor`), ataukah role **`Board of Director (BOD)`** juga perlu diberikan akses read-only?
5. **Kebutuhan Export**:
   - Apakah pada Phase 5.5.4 ini diperlukan tombol **Export** (misalnya **CSV** dan/atau **PDF** menggunakan fasilitas native & DomPDF yang sudah tersedia), atau cukup tampilan laporan web terlebih dahulu?

---

### 13. Kesimpulan Akhir

- **Status Kesiapan Repository**: **READY WITH CONDITIONS**
- Seluruh fondasi database (`travel_rfps`, `vendors`, `users`, `employees`, `travel_rfp_status_histories`), model Eloquent, relasi, dan integritas timestamp `paid_at` / `paid_by` telah tersedia 100% dan terbukti akurat tanpa memerlukan perubahan skema database (0 migration).
- Implementasi dapat segera dimulai setelah kelima keputusan bisnis pada Bagian 12 dikonfirmasi.

---

**STATUS: READ-ONLY INVESTIGATION COMPLETE & STOP. Tidak ada file proyek yang dimodifikasi. Menunggu arahan dan keputusan bisnis dari user.**
