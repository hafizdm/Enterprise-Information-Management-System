# LAPORAN INVESTIGASI TEKNIS & ANALISIS GAP
## PHASE 5.5.3 – RFP MONITORING IMPROVEMENT
### EIMS Travel Management – Finance (`/travel/finance/rfps`)

**Mode:** READ-ONLY INVESTIGATION ONLY  
**Tanggal Investigasi:** 2026-11-23  
**Proyek:** EIMS – Rapid Infrastruktur Indonesia  

---

### 1. Executive Summary

Investigasi teknis secara **READ-ONLY** telah dilakukan terhadap modul **Finance RFP Monitoring (`/travel/finance/rfps`)** dan seluruh komponen lintas modul yang terkait (`TravelRfp`, `TravelFinanceRfpController`, `TravelRfpService`, `TravelRfpPolicy`, view Finance Monitoring & Detail, Finance Dashboard `/`, GA HO RFP Detail, serta HRD HO Travel Order Detail).

**Kesimpulan Utama:**
1. **Penyimpanan Data Pembayaran di Backend (`paid_at` & `paid_by`) SUDAH AKURAT 100%**:
   - Pada saat Finance melakukan konfirmasi pembayaran melalui `TravelRfpService::markAsPaid()`, sistem secara atomik dalam satu transaksi database (`DB::transaction` dengan `lockForUpdate()`) mengisi `status = 'paid'`, `paid_at = now()`, dan `paid_by = $user->id`, serta mencatat audit trail pada `travel_rfp_status_histories`.
2. **GAP UTAMA PADA UI TABEL MONITORING (`/travel/finance/rfps`)**:
   - Walaupun `TravelFinanceRfpController::index()` **sudah** melakukan eager loading relasi `paidBy` (`TravelRfp::with(['vendor', 'creator', 'paidBy', ...])` pada baris 27–32), tabel di `resources/views/travel/finance/rfps/index.blade.php` **sama sekali belum memiliki kolom Tanggal Pembayaran (`paid_at`)** dan tidak menampilkan informasi tanggal bayar maupun pembayar pada baris RFP yang sudah `PAID`. Tabel saat ini hanya menampilkan kolom `RFP Date` (`rfp_date`) dan `Payment Status`.
3. **GAP KEDUA PADA CARD DETAIL & LINTAS MODUL**:
   - Pada halaman **Finance RFP Detail** (`resources/views/travel/finance/rfps/show.blade.php`), `paid_at` dan `paidBy` sudah ditampilkan pada *alert banner* hijau di atas halaman ketika `status === 'paid'`, namun belum dicantumkan sebagai field terstruktur di dalam card **"Informasi Pengajuan RFP & Tagihan Invoice"**.
   - Pada halaman **GA HO RFP Detail** (`resources/views/travel/rfps/show.blade.php` baris 71), nama pembayar pada alert banner memanggil `$rfp->paidBy->username ?? $rfp->paidBy->name` (bukan nama lengkap Employee `$rfp->paidBy?->employee?->full_name`), dan tabel `travel/rfps/index.blade.php` juga belum menampilkan tanggal pembayaran.
   - Pada halaman **HRD HO Travel Order Detail** (`resources/views/travel/orders/show.blade.php` baris 311–316), bagian Status Travel Order menampilkan `No. RFP`, `No. Invoice`, dan `Status Pembayaran RFP`, tetapi belum menampilkan `Tanggal Pembayaran (paid_at)` ketika RFP sudah `paid`.

---

### 2. Git Status & Repository Baseline

Pemeriksaan `git status -s` dilakukan sebelum investigasi dimulai:
- Seluruh perubahan lokal dari tahapan sebelumnya (Phase 5.2–5.5.2) tetap utuh dan tidak disentuh.
- Tidak ada file kode, migration, seeder, atau konfigurasi yang diubah selama investigasi ini.
- Tidak ada operasi database, commit, stash, maupun push yang dijalankan.

---

### 3. Route & Controller Mapping

#### A. Definisi Route (`routes/web.php`, baris 368–375)
Seluruh route berada di dalam grup middleware `['auth', 'force.password.change']` dan prefix `travel` (`name('travel.')`):

| URI | HTTP Method | Route Name | Controller & Method | Tujuan |
|---|---|---|---|---|
| `/travel/finance/rfps` | `GET` | `travel.finance.rfps.index` | `TravelFinanceRfpController@index` | Halaman tabel Finance RFP Monitoring |
| `/travel/finance/rfps/{rfp}` | `GET` | `travel.finance.rfps.show` | `TravelFinanceRfpController@show` | Halaman detail RFP khusus Finance |
| `/travel/finance/rfps/{rfp}/mark-as-paid` | `POST` | `travel.finance.rfps.mark-as-paid` | `TravelFinanceRfpController@markAsPaid` | Aksi konfirmasi pelunasan RFP oleh Finance |

#### B. Analisis `TravelFinanceRfpController` (`app/Http/Controllers/Travel/TravelFinanceRfpController.php`)
- **Constructor (baris 16–18)**: Menginjeksi `App\Services\Travel\TravelRfpService`.
- **`index(Request $request)` (baris 23–77)**:
  - **Authorization (baris 25)**: `Gate::authorize('monitor', TravelRfp::class);`
  - **Eager Loading (baris 27–32)**:
    ```php
    $query = TravelRfp::with([
        'vendor',
        'creator',
        'paidBy',
        'travelOrders.travelRequest.project',
    ])->latest('id');
    ```
  - **Filtering & Searching (baris 35–59)**:
    1. `search`: mencari `rfp_number LIKE %search%` atau `invoice_number LIKE %search%`.
    2. `vendor_id`: memfilter `vendor_id`.
    3. `status`: memfilter `status` (`unpaid` / `paid`).
    4. `date_from` & `date_to`: memfilter `whereDate('rfp_date', '>=', $dateFrom)` dan `whereDate('rfp_date', '<=', $dateTo)`.
  - **Pagination (baris 62–72)**: Whitelist `per_page` `[5, 10, 25, 50, 100]` dengan default `10`, dilengkapi out-of-range page redirect guard.

---

### 4. Database & Model Mapping

#### A. Skema Tabel `travel_rfps` (`database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php`, baris 15–38)

| Kolom | Tipe Data SQL | Nullable | Default | Keterangan & Index |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Non-Null | Auto Increment | Primary Key |
| `rfp_number` | `VARCHAR(100)` | Non-Null | - | Unique Index |
| `rfp_date` | `DATE` | Non-Null | - | Tanggal penerbitan RFP (`idx_rfp_date`) |
| `vendor_id` | `BIGINT UNSIGNED` | Non-Null | - | FK ke `vendors.id` (`idx_rfp_vendor`) |
| `invoice_number` | `VARCHAR(100)` | Non-Null | - | Nomor invoice vendor |
| `total_dpp` | `DECIMAL(15,2)` | Non-Null | `0.00` | Akumulasi DPP dari `travel_rfp_orders.dpp_amount` |
| `vat_rate` | `DECIMAL(8,4)` | Non-Null | `0.0000` | Tarif PPN |
| `vat_amount` | `DECIMAL(15,2)` | Non-Null | `0.00` | Nilai PPN pada level header RFP |
| `total_expenses` | `DECIMAL(15,2)` | Non-Null | `0.00` | `total_dpp + vat_amount` |
| `status` | `ENUM('unpaid','paid','cancelled')` | Non-Null | `'unpaid'` | Status pembayaran RFP (`idx_rfp_status`) |
| `created_by` | `BIGINT UNSIGNED` | Non-Null | - | FK ke `users.id` (Pembuat RFP / GA HO) |
| `paid_at` | `TIMESTAMP` | **Nullable** | `NULL` | Timestamp pembayaran aktual oleh Finance |
| `paid_by` | `BIGINT UNSIGNED` | **Nullable** | `NULL` | FK ke `users.id` (Eksekutor pembayaran Finance) |

#### B. Konfigurasi Model `App\Models\Travel\TravelRfp` (`app/Models/Travel/TravelRfp.php`)
- **`$fillable` (baris 15–32)**: Mencakup `rfp_date`, `status`, `paid_at`, `paid_by`, `total_dpp`, `vat_amount`, `total_expenses`, dll.
- **`casts()` (baris 34–45)**:
  - `'rfp_date' => 'date'` (Instance `Carbon`, dirender hanya tanggal).
  - `'paid_at' => 'datetime'` (Instance `Carbon`, menyimpan tanggal dan waktu penuh).
  - `'total_dpp' => 'decimal:2'`, `'vat_amount' => 'decimal:2'`, `'total_expenses' => 'decimal:2'`.
- **Relasi**:
  - `vendor()`: `BelongsTo(Vendor::class, 'vendor_id')`
  - `creator()`: `BelongsTo(User::class, 'created_by')`
  - `paidBy()`: `BelongsTo(User::class, 'paid_by')`
  - `statusHistories()`: `HasMany(TravelRfpStatusHistory::class, 'travel_rfp_id')->latest('id')`

---

### 5. Payment Lifecycle Analysis

Berdasarkan pemeriksaan `App\Services\Travel\TravelRfpService::markAsPaid()` (baris 228–267):

1. **Transaksi & Concurrency Control (baris 230–232)**:
   - Seluruh proses dibungkus dalam `DB::transaction()`.
   - Baris RFP dikunci dengan `TravelRfp::where('id', $rfp->id)->lockForUpdate()->firstOrFail()` untuk mencegah *race condition* atau pembayaran ganda.
2. **Validasi Status (baris 234–244)**:
   - Jika `$freshRfp->status === 'paid'`, melempar `ValidationException` ("RFP ini sudah berstatus PAID (lunas)...").
   - Jika `$freshRfp->status === 'cancelled'`, melempar `ValidationException` ("RFP yang telah dibatalkan tidak dapat dikonfirmasi pembayarannya.").
3. **Pembaruan Timestamp & Pelaku Pembayaran (baris 247–253)**:
   ```php
   $now = now();

   $freshRfp->update([
       'status' => 'paid',
       'paid_at' => $now,
       'paid_by' => $user->id,
   ]);
   ```
4. **Pencatatan Audit History (baris 256–263)**:
   - Mencatat baris baru di `travel_rfp_status_histories` dengan `from_status`, `to_status = 'paid'`, `changed_by = $user->id`, `payment_date = $now->toDateString()`, dan `notes`.
5. **Reversal / Pembatalan Pembayaran**:
   - **Verified Finding**: Tidak ada mekanisme *reversal* atau pengembalian status dari `paid` ke `unpaid` atau `cancelled` di dalam sistem. Status `paid` bersifat final.
6. **Kemungkinan `status = 'paid'` tetapi `paid_at = null`**:
   - **Verified Finding**: Melalui alur aplikasi normal (`TravelRfpService::markAsPaid()`), **tidak mungkin** RFP berstatus `paid` memiliki `paid_at = null`.
   - **Potential Risk**: Hanya dapat terjadi pada data fixture test lama yang membuat model `TravelRfp::create(['status' => 'paid'])` secara langsung tanpa mengisi `paid_at` (contoh: `FinanceRfpMonitoringTest.php` baris 490). Oleh karena itu, di level view Blade wajib tetap menggunakan null-safe check (`$rfp->paid_at ? $rfp->paid_at->format(...) : '-'`).

---

### 6. Existing RFP Monitoring UI Analysis

#### A. Tabel Utama (`resources/views/travel/finance/rfps/index.blade.php`, baris 107–245)
Tabel saat ini memiliki **11 kolom**:
1. `No.`
2. `No. RFP` (Link ke `travel.finance.rfps.show`)
3. `RFP Date` (`$rfp->rfp_date->format('d/m/Y')`)
4. `Invoice Number`
5. `Cost Center` (`$rfp->cost_center_display`)
6. `Vendor` (Nama & kode vendor)
7. `Total DPP`
8. `VAT / PPN`
9. `Total Invoice` (`$rfp->total_expenses`)
10. `Payment Status` (Badge `UNPAID` / `PAID` / `CANCELLED`)
11. `Action` (Tombol `Detail` dan tombol modal `Paid` jika status `unpaid`)

**Verified Finding (Technical Gap #1):**
- Tabel `/travel/finance/rfps` **tidak menampilkan kolom Tanggal Pembayaran (`Paid Date` / `paid_at`)**.
- Padahal controller (`TravelFinanceRfpController.php` baris 30) sudah men-query relasi `paidBy` dan kolom `paid_at` sudah tersedia di setiap instance `$rfp`.
- Akibatnya, tim Finance yang membuka daftar monitoring `/travel/finance/rfps` tidak dapat melihat kapan suatu RFP dibayar tanpa membuka halaman detail satu per satu.

#### B. Halaman Detail Finance RFP (`resources/views/travel/finance/rfps/show.blade.php`)
- **Alert Banner Atas (baris 72–81)**:
  - Saat `$rfp->status === 'paid'`, menampilkan:
    `Tagihan LUNAS (PAID) — Pembayaran telah dikonfirmasi pada {{ $rfp->paid_at ? $rfp->paid_at->format('d/m/Y H:i') : '-' }} oleh {{ $rfp->paidBy?->employee?->full_name ?: ... }}`
- **Card "Informasi Pengajuan RFP & Tagihan Invoice" (baris 86–128)**:
  - Menampilkan 6 field: `Nomor RFP`, `Tanggal RFP` (`rfp_date`), `Nomor Invoice Vendor`, `Rekanan Vendor`, `Cost Center Proyek`, dan `Status Pembayaran`.
  - **Verified Finding (Technical Gap #2)**: Card informasi utama ini belum menampilkan field **Tanggal Pembayaran (`paid_at`)** dan **Dikonfirmasi Oleh (`paid_by`)**, sehingga informasi metadata di dalam card terlihat kurang lengkap dibanding banner di atasnya.
- **Tabel "Riwayat Perubahan Status & Audit Pembayaran" (baris 365–415)**:
  - Menampilkan `hist->created_at->format('d/m/Y H:i:s')` dan `hist->payment_date->format('d/m/Y')`.

---

### 7. Paid Date Source Verification

Verifikasi pemisahan sumber data tanggal di seluruh kode yang diperiksa:

| Informasi | Sumber Kolom Database | Status di Repository Aktual |
|---|---|---|
| **Tanggal RFP** | `travel_rfps.rfp_date` | **Verified**: Digunakan secara konsisten untuk kolom `RFP Date` dan `Tanggal RFP`. Tidak pernah tertukar dengan `paid_at`. |
| **Tanggal Pembayaran** | `travel_rfps.paid_at` | **Verified**: Digunakan di `TravelFinanceDashboardService` (KPI Paid Expenses & Expense Trend Paid Series) dan di banner `travel/finance/rfps/show.blade.php`. **Gap**: Belum ditampilkan pada tabel `travel/finance/rfps/index.blade.php` dan card detail. |
| **Pembayar (Eksekutor)** | `travel_rfps.paid_by` (`paidBy`) | **Verified**: Diisi dengan `$user->id` saat `markAsPaid()`. Sudah di-eager load di `TravelFinanceRfpController@index`, namun belum ditampilkan di tabel index atau card detail. |

Tidak ditemukan kode yang menyalahgunakan `rfp_date` sebagai tanggal pembayaran.

---

### 8. Cross-Module Consistency

Perbandingan informasi RFP dan pembayaran lintas 5 halaman:

| Modul / Halaman | View File | Tanggal RFP (`rfp_date`) | Tanggal Bayar (`paid_at`) | Pembayar (`paid_by`) | Status & Nominal | Temuan Konsistensi |
|---|---|---|---|---|---|---|
| **1. Finance Dashboard (`/`)** | `resources/views/dashboard/_finance_section.blade.php` | Digunakan untuk Total Invoiced, Unpaid Trend, Cost Center | Digunakan untuk Paid Expenses & Paid Trend | Digunakan di Recent Activities (`changed_by`) | Konsisten (`total_expenses`, `total_dpp`, `vat_amount`) | **Konsisten 100%** |
| **2. Finance RFP Monitoring (`/travel/finance/rfps`)** | `resources/views/travel/finance/rfps/index.blade.php` | Ditampilkan (`d/m/Y`) | **TIDAK DITAMPILKAN** | **TIDAK DITAMPILKAN** | Status & nominal konsisten | **GAP**: Kolom `Paid Date` (`paid_at`) belum ada di tabel monitoring |
| **3. Finance RFP Detail (`/travel/finance/rfps/{rfp}`)** | `resources/views/travel/finance/rfps/show.blade.php` | Ditampilkan (`d/m/Y`) | Ditampilkan di banner atas (`d/m/Y H:i`) & tabel histori | Ditampilkan di banner atas (nama lengkap Employee) | Status & nominal konsisten | **Minor Gap**: Field `Tanggal Pembayaran` belum ada di dalam card ringkasan informasi RFP |
| **4. GA HO RFP List & Detail (`/travel/rfps`, `/travel/rfps/{rfp}`)** | `resources/views/travel/rfps/index.blade.php` & `show.blade.php` | Ditampilkan (`d/m/Y`) | Di `index`: tidak ada. Di `show` (baris 70): ada di banner (`d/m/Y H:i`) | Di `show` (baris 71): menggunakan `$rfp->paidBy->username ?? $rfp->paidBy->name` | Status & nominal konsisten | **Minor Gap**: Di `travel/rfps/show.blade.php` baris 71 belum menggunakan resolusi nama lengkap Employee `$rfp->paidBy?->employee?->full_name` seperti di halaman Finance |
| **5. HRD/GA Travel Order Detail (`/travel/orders/{order}`)** | `resources/views/travel/orders/show.blade.php` (baris 308–316) | - | **TIDAK DITAMPILKAN** | - | Menampilkan `No. RFP`, `No. Invoice`, dan `Status Pembayaran RFP` | **Minor Gap**: Saat RFP sudah `paid`, tanggal pembayaran (`$relRfp->paid_at`) belum ditampilkan di bawah Status Pembayaran RFP |

---

### 9. Filtering, Searching & Sorting Analysis

Pada `TravelFinanceRfpController::index()` dan `resources/views/travel/finance/rfps/index.blade.php`:

1. **Filter yang Sudah Tersedia**:
   - **Pencarian (`search`)**: Mencari berdasarkan `rfp_number` atau `invoice_number`. *(Catatan: Belum mencakup pencarian nama/kode vendor melalui teks search, karena vendor difilter lewat dropdown `vendor_id`).*
   - **Filter Vendor (`vendor_id`)**: Dropdown semua vendor aktif.
   - **Filter Payment Status (`status`)**: Dropdown `Semua Status`, `UNPAID`, `PAID`.
   - **Filter Periode Tanggal RFP (`date_from` s/d `date_to`)**: Memfilter berdasarkan `rfp_date`.
   - **Server-Side Pagination (`per_page`)**: `[5, 10, 25, 50, 100]` dengan default `10`.
2. **Sorting**:
   - Saat ini menggunakan urutan tetap `latest('id')` (RFP terbaru di atas).

---

### 10. Authorization & Security Review

Berdasarkan `RolePermissionSeeder.php` dan `TravelRfpPolicy.php`:

| Role | Permission RFP | Akses `/travel/finance/rfps` (`monitor`) | Akses `markAsPaid` | Akses `/travel/rfps` (GA HO) | Status Verifikasi |
|---|---|---|---|---|---|
| **Finance** | `travel.rfp-view`, `travel.rfp-monitor`, `travel.rfp-mark-paid` | **DIIZINKAN (200)** | **DIIZINKAN** (hanya saat `unpaid`) | Ditolak (403) | **PASS (Sesuai Aturan Bisnis)** |
| **GA HO** | `travel.rfp-view`, `travel.rfp-create`, `travel.rfp-manage` | Ditolak (403) | Ditolak (403) | **DIIZINKAN (200)** | **PASS (Sesuai Aturan Bisnis)** |
| **HRD HO** | Tidak memiliki permission RFP | Ditolak (403) | Ditolak (403) | Ditolak (403) | **PASS (Sesuai Aturan Bisnis)** |
| **HR/GA Site** | Tidak memiliki permission RFP | Ditolak (403) | Ditolak (403) | Ditolak (403) | **PASS (Sesuai Aturan Bisnis)** |
| **System Administrator** | Masuk daftar eksklusi `$travelOperationalPermissions` | Ditolak (403) | Ditolak (403) | Ditolak (403) | **PASS (Sesuai Aturan Bisnis)** |
| **Board of Director** | Hanya `travel.finance-dashboard-view` | Ditolak (403) | Ditolak (403) | Ditolak (403) | **PASS (BOD memonitor dari Dashboard `/`)** |

**Catatan Penting pada `TravelRfpController::markAsPaid()` (baris 216–228):**
- Terdapat route `POST /travel/rfps/{rfp}/mark-as-paid` (`travel.rfps.mark-as-paid`) yang memanggil `Gate::authorize('markAsPaid', $rfp)`. Karena `TravelRfpPolicy::markAsPaid()` hanya mengizinkan role `Finance` (atau pemegang `travel.rfp-mark-paid`), endpoint tersebut tetap aman dan menolak GA HO maupun Admin dengan HTTP 403.

---

### 11. Existing Test Coverage

Pemeriksaan terhadap file test yang ada:
1. **`tests/Feature/Travel/FinanceRfpMonitoringTest.php` (12 tests)**:
   - Menguji akses halaman monitoring oleh Finance (`200`) dan penolakan role lain (`403`).
   - Menguji tampilan detail RFP (`travel.finance.rfps.show`) beserta 10 kolom Travel Order.
   - Menguji aksi `markAsPaid` mencatat `status = 'paid'`, `paid_at != null`, `paid_by = financeUser->id`, dan `travel_rfp_status_histories`.
   - Menguji pencegahan pembayaran ganda (`test_cannot_mark_as_paid_twice`).
   - Menguji sinkronisasi `effective_status` pada Travel Order (`UNPAID` -> `PAID`).
   - Menguji filter dan pagination pada `/travel/finance/rfps`.
2. **Celah Pengujian (Missing Test Assertions)**:
   - Belum ada test yang memverifikasi bahwa halaman tabel `/travel/finance/rfps` menampilkan tanggal pembayaran aktual (`paid_at`) untuk RFP berstatus `paid`.
   - Belum ada test yang memastikan bahwa ketika `rfp_date` berbeda dengan tanggal `paid_at` (misal RFP diterbitkan `01/11/2026` dan dibayar `15/11/2026`), kolom tanggal pembayaran di tabel `/travel/finance/rfps` dan halaman detail menampilkan `15/11/2026` (bukan `01/11/2026`).
   - Belum ada test yang memastikan RFP berstatus `unpaid` menampilkan placeholder `-` (tidak menampilkan tanggal pembayaran) pada kolom Tanggal Pembayaran.

---

### 12. Identified Technical Gaps

Berikut ringkasan seluruh Technical Gap yang teridentifikasi beserta klasifikasinya:

| ID | Klasifikasi | Lokasi File & Baris | Kondisi Aktual | Masalah / Gap | Rekomendasi Perbaikan |
|---|---|---|---|---|---|
| **GAP-01** | **Verified Finding (Primary Gap)** | `resources/views/travel/finance/rfps/index.blade.php` (baris 109–166) | Tabel hanya memiliki kolom `RFP Date` (`rfp_date`) dan `Payment Status`. Tidak ada kolom `Paid Date` (`paid_at`). | Finance tidak dapat melihat tanggal pembayaran aktual (`paid_at`) pada daftar monitoring RFP. | Tambahkan kolom **`Paid Date`** (atau **`Tanggal Bayar`**) setelah kolom `Payment Status` yang menampilkan `$rfp->status === 'paid' && $rfp->paid_at ? $rfp->paid_at->format('d/m/Y H:i') : '-'` (beserta sub-teks nama pembayar jika tersedia). |
| **GAP-02** | **Verified Finding** | `resources/views/travel/finance/rfps/show.blade.php` (baris 92–126) | Card "Informasi Pengajuan RFP & Tagihan Invoice" hanya menampilkan `Tanggal RFP` dan `Status Pembayaran`, sedangkan `paid_at` hanya ada di alert banner atas. | Informasi tanggal pembayaran dan pembayar tidak tercantum di dalam grid atribut card utama RFP. | Tambahkan field **Tanggal Pembayaran (`paid_at`)** dan **Dikonfirmasi Oleh (`paid_by`)** di dalam card "Informasi Pengajuan RFP & Tagihan Invoice" (menampilkan tanggal & nama lengkap jika `status === 'paid'`, atau `-` jika `unpaid`). |
| **GAP-03** | **Verified Finding** | `resources/views/travel/rfps/show.blade.php` (baris 71) & `resources/views/travel/rfps/index.blade.php` (baris 114–195) | Pada halaman GA HO RFP Detail baris 71, nama pembayar memanggil `$rfp->paidBy->username ?? $rfp->paidBy->name ?? 'Finance'`. Pada tabel index GA HO juga belum tampak info `paid_at`. | Model `User` tidak memiliki kolom `name` (menggunakan relasi `employee->full_name`), sehingga di tampilan GA HO yang muncul adalah `username` (NIK), bukan nama lengkap pegawai Finance. | Gunakan resolusi nama lengkap `$rfp->paidBy?->employee?->full_name ?: ($rfp->paidBy?->full_name ?: ($rfp->paidBy?->username ?? 'Finance'))` di `travel/rfps/show.blade.php` dan tampilkan informasi `paid_at` secara konsisten. |
| **GAP-04** | **Verified Finding** | `resources/views/travel/orders/show.blade.php` (baris 311–316) | Menampilkan `No. RFP`, `No. Invoice`, dan `Status Pembayaran RFP`, tetapi tidak menampilkan kapan RFP tersebut dibayar. | Saat HRD HO / GA HO memeriksa detail Travel Order yang sudah `PAID`, tanggal pelunasan (`$relRfp->paid_at`) tidak terlihat. | Tambahkan baris `Tanggal Pembayaran: {{ $relRfp->paid_at->format('d/m/Y H:i') }}` ketika `$relRfp->status === 'paid' && $relRfp->paid_at`. |
| **GAP-05** | **Potential Risk** | `app/Http/Controllers/Travel/TravelFinanceRfpController.php` (baris 27–32) | Eager loading pada `index()` memuat `'paidBy'`, belum `'paidBy.employee'`. | Jika tabel monitoring menampilkan nama lengkap pembayar dari `$rfp->paidBy?->employee?->full_name`, akan memicu N+1 query ke tabel `employees`. | Ubah eager loading `'paidBy'` menjadi `'paidBy.employee'` di `TravelFinanceRfpController@index`. |

---

### 13. Recommended Implementation Scope

Agar perbaikan fokus, aman, dan berisiko regresi minimal, direkomendasikan cakupan implementasi berikut:

1. **`app/Http/Controllers/Travel/TravelFinanceRfpController.php`**:
   - Perbarui eager loading pada `index()` dari `'paidBy'` menjadi `'paidBy.employee'`.
2. **`resources/views/travel/finance/rfps/index.blade.php`**:
   - Tambahkan kolom **`Paid Date`** pada tabel daftar RFP Finance Monitoring.
   - Tampilkan `$rfp->paid_at->format('d/m/Y H:i')` (atau `d/m/Y` beserta jam) khusus ketika `$rfp->status === 'paid' && $rfp->paid_at`.
   - Untuk RFP berstatus `unpaid` atau `cancelled`, tampilkan `-` secara tegas (tidak pernah menampilkan tanggal pembayaran).
   - Sesuaikan `colspan` pada baris `@empty` dari `11` menjadi `12`.
3. **`resources/views/travel/finance/rfps/show.blade.php`**:
   - Tambahkan field **Tanggal Pembayaran** (`$rfp->status === 'paid' && $rfp->paid_at ? $rfp->paid_at->format('d/m/Y H:i') : '-'`) dan **Dikonfirmasi Oleh** pada card "Informasi Pengajuan RFP & Tagihan Invoice".
4. **Sinkronisasi Lintas Modul (`resources/views/travel/rfps/show.blade.php` & `resources/views/travel/orders/show.blade.php`)**:
   - Selaraskan tampilan nama lengkap pembayar (`paidBy?->employee?->full_name`) pada halaman detail RFP GA HO.
   - Tampilkan tanggal pembayaran (`$relRfp->paid_at->format('d/m/Y H:i')`) pada card Status Travel Order di halaman detail Travel Order apabila RFP berstatus `paid`.
5. **Automated Testing (`tests/Feature/Travel/FinanceRfpMonitoringTest.php`)**:
   - Tambahkan test verifikasi bahwa:
     * RFP `paid` menampilkan `paid_at` yang berbeda dari `rfp_date` pada tabel monitoring `/travel/finance/rfps` dan halaman detail.
     * RFP `unpaid` dan `cancelled` tidak menampilkan tanggal pembayaran.
     * Konsistensi tanggal pembayaran terjaga di halaman terkait.

---

### 14. Files Potentially Requiring Modification

1. `app/Http/Controllers/Travel/TravelFinanceRfpController.php`
2. `resources/views/travel/finance/rfps/index.blade.php`
3. `resources/views/travel/finance/rfps/show.blade.php`
4. `resources/views/travel/rfps/show.blade.php` *(opsional untuk konsistensi nama pembayar & detail)*
5. `resources/views/travel/orders/show.blade.php` *(opsional untuk konsistensi info tanggal bayar di Travel Order detail)*
6. `tests/Feature/Travel/FinanceRfpMonitoringTest.php`

*(Tidak ada migration baru, tidak ada perubahan service/formula keuangan, tidak ada perubahan route atau policy).*

---

### 15. Regression Risks

- **Risiko Regresi Perhitungan Keuangan & Credit Limit**: **NIHIL (0%)**, karena tidak menyentuh `TravelRfpService`, `VendorCreditLimitService`, maupun `TravelFinanceDashboardService`.
- **Risiko Regresi Layout Tabel**: Rendah; penambahan 1 kolom `Paid Date` pada tabel `resources/views/travel/finance/rfps/index.blade.php` aman karena tabel sudah dibungkus dalam `.table-responsive` dengan `overflow-x: auto`. Perlu memastikan `colspan` pada empty state disesuaikan dari `11` menjadi `12`.

---

### 16. Implementation & Verification Plan

Setelah user memberikan persetujuan implementasi:
1. Lakukan perubahan terarah pada controller dan view yang disetujui.
2. Tambahkan test case spesifik `paid_at` vs `rfp_date` pada `FinanceRfpMonitoringTest.php`.
3. Jalankan test suite:
   - `FinanceRfpMonitoringTest`
   - `RfpManagementTest`
   - `TravelRfpDetailUiTest`
   - `VendorCreditLimitManagementTest`
   - `MainDashboardFinanceIntegrationTest`
4. Laporkan hasil eksekusi test dan git diff.

---

**STATUS: READ-ONLY INVESTIGATION COMPLETE. Tidak ada kode aplikasi yang diubah. Menunggu persetujuan user sebelum melanjutkan ke tahap implementasi.**
