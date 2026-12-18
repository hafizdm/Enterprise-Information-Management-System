# PHASE 5.5.2 — FINANCE DASHBOARD & EXPENSE MONITORING
## READ-ONLY INVESTIGATION & BUSINESS DATA MAPPING REPORT
**Proyek:** EIMS – Rapid Infrastruktur Indonesia  
**Modul:** Travel Management – Finance  
**Tahap:** Phase 5.5.2 — Finance Dashboard & Expense Monitoring  
**Tanggal Audit:** 23 November 2026  
**Status Audit:** READ-ONLY TECHNICAL INVESTIGATION  
**Auditor:** Senior Software Architect & Lead Laravel Engineer  

---

## 1. EXECUTIVE SUMMARY

Investigasi teknis mendalam secara **STRICTLY READ-ONLY** telah dilakukan terhadap arsitektur data finansial modul Travel Management EIMS. Tujuan investigasi ini adalah memetakan sumber data aktual, memverifikasi konsistensi formula finansial (DPP, PPN/VAT, Total Expenses), menelusuri atribusi Cost Center, menganalisis basis penyaringan tanggal, mengaudit risiko hitung ganda (*double-counting*), serta merumuskan proposal 4 KPI finansial utama sebelum melangkah ke tahap implementasi.

### Rangkuman Temuan Inti:
1. **Status Finance Dashboard Saat Ini [VERIFIED FACT]:**  
   **BELUM TERSEDIA** halaman *Finance Dashboard & Expense Monitoring* yang memuat widget KPI, visualisasi grafik, maupun agregasi metrik pengeluaran. Yang saat ini tersedia di rute `travel.finance.rfps.index` adalah halaman **Finance Monitoring RFP & Invoice** berbasis tabel tabular biasa untuk operasional verifikasi dan penandaan *Mark as Paid*.
2. **Integritas Formula Finansial [VERIFIED FACT & BUSINESS RULE]:**  
   Formula perhitungan DPP, PPN/VAT, dan Total Expenses pada sistem terbukti matematis dan konsisten:
   $$\text{Total DPP} = \sum (\text{travel\_rfp\_orders.dpp\_amount})$$
   $$\text{VAT Amount} = \text{round}(\text{Total DPP} \times \text{vat\_rate}, 2)$$
   $$\text{Total Expenses} = \text{Total DPP} + \text{VAT Amount}$$
   Nilai asli estimasi booking `travel_orders.amount` tetap dipertahankan dan tidak pernah ditimpa oleh nilai aktual invoice pada pivot `travel_rfp_orders.dpp_amount`.
3. **Atribusi Cost Center [VERIFIED FACT]:**  
   Cost Center tersimpan permanen pada kolom `travel_orders.cost_center` saat order diterbitkan. Tidak ada pembagian biaya (*cost splitting*) pada level satu Travel Order (1 TO = 1 Cost Center). DPP dapat diatribusikan secara presisi per Cost Center via `travel_rfp_orders.dpp_amount`.
4. **Risiko Kritis Double-Counting [VERIFIED FACT & RECOMMENDATION]:**  
   Karena 1 RFP dapat menggabungkan banyak Travel Order ($1:N$), query agregasi KPI pengeluaran **HARUS** dihitung pada *grain* tabel `travel_rfps` murni. Melakukan `SUM(travel_rfps.total_expenses)` dengan men-join tabel `travel_orders` akan menggelembungkan angka pengeluaran hingga ratusan persen akibat duplikasi baris.
5. **Proposal 4 KPI Utama [RECOMMENDATION]:**  
   Direkomendasikan 4 KPI berbasis data riil:
   - **KPI 1: Total Invoiced Expenses** (Total Tagihan Masuk: Unpaid + Paid).
   - **KPI 2: Paid Expenses** (Realisasi Pembayaran Kas Lunas).
   - **KPI 3: Outstanding Payables** (Hutang Tagihan Berjalan: Unpaid).
   - **KPI 4: Total Value Added Tax (VAT)** (Akumulasi PPN Masukan Perjalanan).

---

## 2. EXISTING FINANCE DASHBOARD

### A. Evaluasi Rute & Controller Eksisting [VERIFIED FACT]
- Pada `routes/web.php` line 167:
  ```php
  Route::get('/dashboard', function () {
      return view('dashboard');
  })->name('dashboard');
  ```
  *Fakta:* Halaman `/dashboard` adalah mock template umum statis organisasi (menampilkan angka statis 248 Total Employees, proyek umum, dsb.) dan tidak terhubung ke controller modul Travel Management.
- Pada `routes/web.php` line 370–376:
  ```php
  // Finance RFP & Invoice Monitoring (Finance & Admin)
  Route::get('finance/rfps', [\App\Http\Controllers\Travel\TravelFinanceRfpController::class, 'index'])
      ->name('finance.rfps.index');
  Route::get('finance/rfps/{rfp}', [\App\Http\Controllers\Travel\TravelFinanceRfpController::class, 'show'])
      ->name('finance.rfps.show');
  Route::post('finance/rfps/{rfp}/mark-as-paid', [\App\Http\Controllers\Travel\TravelFinanceRfpController::class, 'markAsPaid'])
      ->name('finance.rfps.mark-as-paid');
  ```
  *Fakta:* Controller `TravelFinanceRfpController` menangani pemantauan daftar RFP dan aksi konfirmasi *Mark as Paid*.

### B. Evaluasi Tampilan Blade Eksisting [VERIFIED FACT]
- File `resources/views/travel/finance/rfps/index.blade.php`:
  - Menyajikan form filter: Search (No. RFP / Invoice), Vendor dropdown, Payment Status (Semua, Unpaid, Paid), dan Periode Tanggal RFP (`date_from` s/d `date_to`).
  - Menyajikan tabel data: No. RFP, RFP Date, Invoice Number, Cost Center (`$rfp->cost_center_display`), Vendor, Total DPP, VAT / PPN, Total Invoice, Payment Status, Action (`Detail`, `Paid`).
  - **Ketiadaan Komponen Dashboard:** Tidak ditemukan ringkasan KPI (*metric cards*), grafik distribusi pengeluaran (*expense charts*), visualisasi bulanan/mingguan, maupun breakdown per Cost Center.
- **Kesimpulan:** **Finance Dashboard & Expense Monitoring BELUM ADA**. Yang ada saat ini adalah **Finance RFP Monitoring Table**. Komponen query filter dan struktur modal *Mark as Paid* yang ada dapat digunakan kembali (*reusable*) untuk melengkapi dashboard baru.

---

## 3. FINANCIAL DATA SOURCE MAPPING

Pemetaan menyeluruh terhadap tabel dan kolom database aktual di repositori:

| Nama Tabel | Nama Kolom Kunci | Tipe Data & Relasi | Sifat Data | Fungsi Bisnis Finansial |
| :--- | :--- | :--- | :---: | :--- |
| **`travel_rfps`** | `id` | `bigint unsigned`, PK | Original | Primary Key entitas tagihan / RFP. |
| | `rfp_number` | `varchar(100)`, UNIQUE | Original | Nomor register pengajuan pembayaran Finance. |
| | `rfp_date` | `date` | Original | Tanggal dokumen RFP / tanggal pengakuan beban. |
| | `vendor_id` | `bigint unsigned`, FK ke `vendors.id` | Snapshot | Rekanan vendor penerima pembayaran. |
| | `invoice_number` | `varchar(100)` | Original | Nomor faktur / invoice resmi dari vendor. |
| | `invoice_file_path` | `varchar(500)`, Nullable | Original | Lokasi penyimpanan berkas PDF invoice. |
| | `total_dpp` | `decimal(15, 2)` | Derived / Aggregated | Akumulasi Dasar Pengenaan Pajak (DPP) seluruh TO. |
| | `vat_rate` | `decimal(8, 4)` | Snapshot | Tarif PPN yang berlaku saat RFP dibuat (misal: 0.0110). |
| | `vat_amount` | `decimal(15, 2)` | Derived | Nominal PPN masukan yang dihitung pada level RFP. |
| | `total_expenses` | `decimal(15, 2)` | Derived | Total tagihan invoice (`total_dpp + vat_amount`). |
| | `tax_config_snapshot`| `json`, Nullable | Snapshot | Salinan konfigurasi pajak lengkap saat transaksi dibuat. |
| | `status` | `enum('unpaid','paid','cancelled')` | State | Status pelunasan kas (`unpaid` = hutang, `paid` = lunas). |
| | `paid_at` | `timestamp`, Nullable | Timestamp | Waktu konfirmasi pembayaran lunas oleh Finance. |
| | `paid_by` | `bigint unsigned`, FK ke `users.id` | Snapshot | ID staf Finance yang melakukan eksekusi pembayaran. |
| **`travel_rfp_orders`**| `id` | `bigint unsigned`, PK | Original | Primary key pivot relasi RFP dan Travel Order. |
| | `travel_rfp_id` | `bigint unsigned`, FK ke `travel_rfps.id` | Relasional | ID header RFP induk. |
| | `travel_order_id` | `bigint unsigned`, FK, UNIQUE | Relasional | ID Travel Order terkait (Unik: 1 TO hanya 1 RFP aktif). |
| | `dpp_amount` | `decimal(15, 2)` | Actual | **Actual DPP per Travel Order** sesuai verifikasi invoice. |
| **`travel_orders`** | `id` | `bigint unsigned`, PK | Original | Primary key dokumen Travel Order. |
| | `order_number` | `varchar(50)`, UNIQUE | Original | Nomor unik Travel Order (`ORD-YYYYMM-XXXX`). |
| | `travel_booking_service_id` | `bigint unsigned`, FK ke `travel_booking_services.id` | Relasional | ID layanan pemesanan tiket asal. |
| | `travel_request_id` | `bigint unsigned`, FK ke `travel_requests.id` | Relasional | ID permohonan perjalanan dinas. |
| | `vendor_id` | `bigint unsigned`, FK ke `vendors.id` | Relasional | Rekanan penyedia layanan tiket. |
| | `travel_rfp_id` | `bigint unsigned`, FK, Nullable | Relasional | Pointer ke header RFP (sinkron dengan pivot). |
| | `service_category` | `enum('flight','hotel','ground_transport','other')` | Snapshot | Kategori moda perjalanan. |
| | `amount` | `decimal(15, 2)` | Original | **Nominal estimasi booking asli** (tidak ditimpa). |
| | `cost_center` | `varchar(100)`, Nullable | Snapshot | Kode Cost Center proyek/divisi pembebanan biaya. |
| | `status` | `enum('draft','ready_for_finance','submitted_to_finance','received_by_finance')` | State | Status tahapan operasional dokumen Travel Order. |
| **`projects`** | `id` | `bigint unsigned`, PK | Original | Primary key master proyek. |
| | `name` | `varchar(255)` | Original | Nama proyek penugasan. |
| | `cost_center` | `varchar(255)` | Original | Kode Cost Center master (contoh: `CC-IKN-01`). |
| **`vendors`** | `id` | `bigint unsigned`, PK | Original | Primary key rekanan vendor. |
| | `code` | `varchar(50)`, UNIQUE | Original | Kode unik vendor travel. |
| | `name` | `varchar(255)` | Original | Nama legal / komersial biro perjalanan. |
| **`travel_rfp_status_histories`** | `id` | `bigint unsigned`, PK | Original | Primary key riwayat status RFP. |
| | `travel_rfp_id` | `bigint unsigned`, FK ke `travel_rfps.id` | Relasional | ID RFP yang statusnya berubah. |
| | `from_status` / `to_status` | `varchar(50)` | Snapshot | Perubahan status (misal: `unpaid` -> `paid`). |
| | `payment_date` | `date`, Nullable | Original | Tanggal pembayaran perbankan yang diinput Finance. |
| | `changed_by` | `bigint unsigned`, FK ke `users.id` | Snapshot | Aktor pengubah status. |

---

## 4. DPP, VAT, DAN TOTAL EXPENSES CALCULATION

### A. Penelusuran Logika Aktual pada Repositori [VERIFIED FACT]
Pada `app/Services/Travel/TravelRfpService.php` (baris 96–178):
1. **Actual DPP per Travel Order:**  
   Diambil dari input invoice aktual `$data['dpp_amounts'][$order->id]` (atau fallback ke `travel_orders.amount` jika tidak ada selisih harga). Disimpan ke tabel `travel_rfp_orders.dpp_amount`.
2. **Total DPP Header:**  
   $$\text{total\_dpp} = \sum_{i=1}^{n} \text{order\_dpp}_i$$
   Dibulatkan 2 desimal (`round($totalDpp, 2)`).
3. **VAT & Total Expenses:**  
   Dihitung melalui `TravelTaxConfigService::calculateVat($totalDpp)`:
   - Nilai tarif `vat_rate` diambil dari `config('travel.vat.rate')` (default: 0.011 / 1.1%).
   - `vat_amount = round(total_dpp * vat_rate, 2)`
   - `total_expenses = round(total_dpp + vat_amount, 2)`
   - Seluruh konfigurasi pajak dibekukan dalam format JSON ke `tax_config_snapshot`.
4. **Preservasi Nilai Asli:**  
   Kolom `travel_orders.amount` tetap menyimpan nilai booking awal. Selisih antara harga tiket booking dan harga invoice vendor dapat ditelusuri melalui perbandingan:
   $$\text{Price Variance} = \text{travel\_rfp\_orders.dpp\_amount} - \text{travel\_orders.amount}$$

### B. Simulasi Perhitungan Kasus Multi-Order [VERIFIED FACT SIMULATION]

Berdasarkan struktur data aktual, berikut adalah contoh perhitungan sebuah RFP yang memuat 3 Travel Order:

**RFP Nomor: `RFP-202611-001` (Tarif Snapshot VAT: 1.1% / 0.011)**
- `TO-001`: DPP = Rp 5.000.000,00 (`travel_rfp_orders.dpp_amount`)
- `TO-002`: DPP = Rp 3.000.000,00 (`travel_rfp_orders.dpp_amount`)
- `TO-003`: DPP = Rp 2.000.000,00 (`travel_rfp_orders.dpp_amount`)

**Hasil Agregasi pada Header `travel_rfps`:**
- **Total DPP:** $\text{Rp } 5.000.000 + \text{Rp } 3.000.000 + \text{Rp } 2.000.000 = \mathbf{\text{Rp } 10.000.000,00}$
- **VAT Amount (1.1%):** $\text{round}(10.000.000 \times 0.011, 2) = \mathbf{\text{Rp } 110.000,00}$ *(dihitung 1 kali pada level total DPP)*
- **Total Expenses:** $\text{Rp } 10.000.000 + \text{Rp } 110.000 = \mathbf{\text{Rp } 10.110.000,00}$

**Kaidah Dashboard:**
- Dashboard menampilkan Total DPP = Rp 10.000.000,00.
- Dashboard menampilkan Total VAT = Rp 110.000,00 (bukan penjumlahan PPN yang dihitung berulang).
- Dashboard menampilkan Total Expenses = Rp 10.110.000,00.

---

## 5. COST CENTER ALLOCATION ANALYSIS

### A. Penelusuran Arsitektur Penyimpanan Cost Center [VERIFIED FACT]
1. **Penyimpanan Primer:**  
   Disimpan langsung pada kolom `travel_orders.cost_center` (`varchar(100)`). Saat penerbitan Travel Order di `TravelOrderService::generateForService()`, sistem mengambil snapshot dari:
   ```php
   'cost_center' => $booking->travelRequest?->project?->cost_center
   ```
2. **Ketiadaan Cost Center di Header RFP:**  
   Tabel `travel_rfps` **TIDAK MEMILIKI** kolom `cost_center`. Hal ini dirancang secara sengaja karena satu RFP dapat menggabungkan beberapa Travel Order dari proyek/Cost Center yang berbeda.
3. **Jumlah Cost Center per Travel Order:**  
   Satu Travel Order **hanya memiliki 1 Cost Center**. Tidak ada mekanisme pembagian biaya (*cost splitting*) pada satu baris Travel Order.
4. **Dampak Perubahan Master Data Proyek:**  
   Karena `travel_orders.cost_center` menyimpan nilai string snapshot saat pembuatan, perubahan data pada tabel master `projects` di masa depan **tidak mengubah** Cost Center historis pada Travel Order yang sudah diterbitkan.

### B. Simulasi Alokasi Pengeluaran per Cost Center [VERIFIED FACT]

Sesuai kasus pada Bagian 4.B, apabila Travel Order memiliki Cost Center berbeda:

| No. RFP | No. Travel Order | Actual DPP (`travel_rfp_orders`) | Cost Center (`travel_orders`) |
| :--- | :--- | :---: | :--- |
| `RFP-202611-001` | `TO-001` | Rp 5.000.000,00 | `CC-IKN-01` |
| `RFP-202611-001` | `TO-002` | Rp 3.000.000,00 | `CC-SUMATERA-02` |
| `RFP-202611-001` | `TO-003` | Rp 2.000.000,00 | `CC-IKN-01` |

**Agregasi DPP per Cost Center pada Dashboard:**
- **`CC-IKN-01`:** $\text{Rp } 5.000.000 + \text{Rp } 2.000.000 = \mathbf{\text{Rp } 7.000.000,00}$ (70.0%)
- **`CC-SUMATERA-02`:** $\mathbf{\text{Rp } 3.000.000,00}$ (30.0%)
- **Total DPP:** $\mathbf{\text{Rp } 10.000.000,00}$ (100.0%)

### C. Analisis Alokasi PPN (VAT) per Cost Center [OPEN BUSINESS DECISION]
- **Temuan Teknis:** Tabel `travel_rfp_orders` hanya memuat kolom `dpp_amount`. Tidak ada kolom `vat_amount` pada level Travel Order maupun relasi pivot.
- **Konsekuensi:** PPN (Rp 110.000) melekat pada level header RFP.
- **Rekomendasi Keputusan Bisnis:**  
  Breakdown pengeluaran per Cost Center direkomendasikan disajikan **berbasis DPP murni**. Jika pengguna mewajibkan pelaporan Total Expenses (DPP + PPN) per Cost Center, sistem harus menerapkan metode alokasi proporsional (*pro-rata*):
  $$\text{Allocated VAT}_i = \text{round} \left( \frac{\text{DPP}_i}{\text{Total DPP RFP}} \times \text{VAT RFP}, 2 \right)$$

---

## 6. DATE & TIME FILTERING ANALYSIS

### A. Inventarisasi Kolom Tanggal Aktual [VERIFIED FACT]

| Kolom Tanggal | Tabel | Tipe | Definisi Bisnis |
| :--- | :--- | :---: | :--- |
| `travel_rfps.rfp_date` | `travel_rfps` | `date` | **Tanggal Pengakuan Beban Akrual (Accrual / Invoice Date).** Tanggal resmi dokumen RFP dibuat oleh operator berdasarkan invoice vendor. |
| `travel_rfps.created_at` | `travel_rfps` | `timestamp` | Tanggal dan jam sistem ketika record RFP pertama kali diinput ke database. |
| `travel_rfps.paid_at` | `travel_rfps` | `timestamp` | **Tanggal Realisasi Kas Keluar (Disbursement / Cash Outflow).** Waktu staf Finance menekan tombol konfirmasi pembayaran lunas. |
| `travel_rfp_status_histories.payment_date`| `travel_rfp_status_histories` | `date` | Tanggal transaksi bank yang dicatat pada riwayat pembayaran Finance. |
| `travel_orders.created_at`| `travel_orders` | `timestamp` | Tanggal diterbitkannya Travel Order dari booking yang terkonfirmasi. |
| `travel_booking_services.service_date` | `travel_booking_services` | `datetime` | Tanggal pelaksanaan perjalanan (jadwal penerbangan / check-in hotel). |

### B. Evaluasi Basis Tanggal untuk Filter Laporan [RECOMMENDATION]

Perbedaan antara tanggal transaksi, tanggal invoice, dan tanggal pembayaran kas dapat menimbulkan deviasi rekonsiliasi jika tidak didefinisikan secara tegas:

```
[28 Okt 2026]              [05 Nov 2026]                     [02 Des 2026]
Keberangkatan Tiket        RFP / Invoice Dibuat              Pembayaran Lunas
(service_date)             (travel_rfps.rfp_date)            (travel_rfps.paid_at)
      │                            │                                 │
      ▼                            ▼                                 ▼
Biaya Operasional          Beban Akrual Finance              Realisasi Kas Keluar
(Operational View)         (Invoiced / AP View)              (Cash Outflow View)
```

1. **Rekomendasi Basis Tanggal Utama Dashboard:**  
   Gunakan **`travel_rfps.rfp_date`** sebagai filter periode standar (Mingguan, Bulanan, Custom Date Range). Hal ini menjamin konsistensi antara nilai total tagihan masuk (*Invoiced Expenses*), beban berjalan (*Accounts Payable*), dan akumulasi PPN.
2. **Pengecualian untuk Realisasi Pembayaran Kas (Paid Expenses):**  
   Untuk KPI "Paid Expenses", sistem dapat menyediakan opsi toggle atau menampilkan dua perspektif:
   - *Perspektif Invoiced-Paid:* RFP bertanggal periode ini yang sudah berstatus `paid`.
   - *Perspektif Cash-Outflow:* RFP yang dieksekusi pembayarannya (`paid_at`) pada periode ini.

---

## 7. FOUR PRIMARY KPI PROPOSAL

Berdasarkan data aktual pada tabel `travel_rfps` dan `travel_rfp_orders`, berikut usulan 4 KPI utama:

### KPI 1: Total Invoiced Expenses (Total Beban Tagihan Perjalanan)
- **Kategori:** [A. Dapat Dihitung Langsung]
- **Tujuan Bisnis:** Mengukur total liabilitas biaya perjalanan dinas yang telah ditagihkan oleh seluruh rekanan vendor (DPP + PPN).
- **Formula:**
  $$\text{Total Invoiced Expenses} = \sum (\text{travel\_rfps.total\_expenses}) \quad \text{WHERE status} \in (\text{'unpaid'}, \text{'paid'})$$
- **Tabel & Kolom Sumber:** `travel_rfps.total_expenses`.
- **Filter Tanggal:** `travel_rfps.rfp_date` berada dalam rentang tanggal yang dipilih.
- **Risiko Double-Counting:** 0% (dihitung langsung pada tabel header `travel_rfps`).

### KPI 2: Paid Expenses (Beban Terbayar / Realisasi Kas)
- **Kategori:** [B. Membutuhkan Keputusan Basis Tanggal]
- **Tujuan Bisnis:** Mengetahui total nominal tagihan vendor yang telah dibayarkan lunas oleh Finance.
- **Formula:**
  $$\text{Paid Expenses} = \sum (\text{travel\_rfps.total\_expenses}) \quad \text{WHERE status} = \text{'paid'}$$
- **Tabel & Kolom Sumber:** `travel_rfps.total_expenses`.
- **Filter Tanggal:** `travel_rfps.rfp_date` (atau opsi `travel_rfps.paid_at`).
- **Risiko Double-Counting:** 0% (filter eksplisit `status = 'paid'`).

### KPI 3: Outstanding Payables (Hutang Tagihan Berjalan / Unpaid)
- **Kategori:** [A. Dapat Dihitung Langsung]
- **Tujuan Bisnis:** Memantau kewajiban pembayaran yang belum diselesaikan oleh Finance untuk manajemen arus kas (*cash flow*).
- **Formula:**
  $$\text{Outstanding Payables} = \sum (\text{travel\_rfps.total\_expenses}) \quad \text{WHERE status} = \text{'unpaid'}$$
- **Tabel & Kolom Sumber:** `travel_rfps.total_expenses`.
- **Filter Tanggal:** `travel_rfps.rfp_date` (atau total kumulatif berjalan tanpa batas tanggal awal).
- **Risiko Double-Counting:** 0% (filter eksplisit `status = 'unpaid'`).

### KPI 4: Total Value Added Tax (Total PPN Masukan)
- **Kategori:** [A. Dapat Dihitung Langsung]
- **Tujuan Bisnis:** Menyajikan akumulasi pajak masukan (VAT) untuk rekonsiliasi dan pelaporan SPT Masa PPN tim Finance.
- **Formula:**
  $$\text{Total VAT} = \sum (\text{travel\_rfps.vat\_amount}) \quad \text{WHERE status} \in (\text{'unpaid'}, \text{'paid'})$$
- **Tabel & Kolom Sumber:** `travel_rfps.vat_amount`.
- **Filter Tanggal:** `travel_rfps.rfp_date` berada dalam rentang tanggal yang dipilih.
- **Risiko Double-Counting:** 0% (dihitung dari kolom `vat_amount` pada header `travel_rfps`).

---

## 8. DOUBLE-COUNTING & DATA INTEGRITY AUDIT

### A. Identifikasi Risiko Integritas Kritis [VERIFIED FACT & RECOMMENDATION]

| Potensi Risiko | Dampak Finansial | Akar Penyebab Teknis | Solusi Pencegahan Query (Safe Implementation) |
| :--- | :--- | :--- | :--- |
| **1. Multi-Order Join Duplication** | Total biaya menggelembung 200%–500% (FATAL). | Melakukan `JOIN travel_orders` saat menghitung SUM kolom header `travel_rfps.total_expenses`. | **Pemisahan Grain:** Hitung seluruh KPI Header langsung dari tabel `travel_rfps` tanpa join ke child orders. |
| **2. VAT Summing Duplication** | PPN terhitung berlipat ganda sesuai jumlah TO. | Menjumlahkan `vat_amount` saat join dengan relasi order. | PPN hanya boleh diambil dari `travel_rfps.vat_amount` pada agregasi level RFP. |
| **3. Estimated vs Actual Amount Drift** | Salah saji nominal pengeluaran. | Menjumlahkan `travel_orders.amount` alih-alih `travel_rfp_orders.dpp_amount`. | Untuk breakdown TO/Cost Center, wajib menggunakan `travel_rfp_orders.dpp_amount`. |
| **4. Duplicate Join Pivot & Foreign Key** | Perkalian baris relasional (*Cartesian Product*). | Menggabungkan tabel `travel_orders` via FK `travel_rfp_id` DAN via pivot `travel_rfp_orders` secara simultan. | Gunakan salah satu jalur relasi yang konsisten (direkomendasikan via pivot `travel_rfp_orders`). |
| **5. Cancelled RFP Leakage** | Beban yang dibatalkan tetap dihitung sebagai biaya. | Lupa menambahkan filter status `status != 'cancelled'`. | Seluruh query wajib menyertakan filter `whereIn('status', ['unpaid', 'paid'])`. |
| **6. Unbilled Orders Contamination** | Mencampur transaksi yang belum ada invoice dengan transaksi bertagihan. | Query melibatkan Travel Order yang belum memiliki relasi RFP. | Dashboard Pengeluaran (Expense Monitoring) hanya mengagregasi order yang memiliki `travel_rfp_orders`. |

### B. Contoh Query Aman Lintas Grain (Safe Query Pseudocode)

#### 1. Query KPI Utama (Grain: RFP Header Level)
```php
// Aman dari duplikasi multi-order
$kpi = DB::table('travel_rfps')
    ->whereBetween('rfp_date', [$startDate, $endDate])
    ->whereIn('status', ['unpaid', 'paid'])
    ->selectRaw("
        SUM(total_expenses) as total_invoiced,
        SUM(CASE WHEN status = 'paid' THEN total_expenses ELSE 0 END) as total_paid,
        SUM(CASE WHEN status = 'unpaid' THEN total_expenses ELSE 0 END) as total_unpaid,
        SUM(vat_amount) as total_vat,
        SUM(total_dpp) as total_dpp,
        COUNT(id) as total_rfp_count
    ")
    ->first();
```

#### 2. Query Breakdown per Cost Center (Grain: Travel Order Pivot Level)
```php
// Aman dari duplikasi header dan presisi per Cost Center
$costCenterBreakdown = DB::table('travel_rfp_orders')
    ->join('travel_rfps', 'travel_rfp_orders.travel_rfp_id', '=', 'travel_rfps.id')
    ->join('travel_orders', 'travel_rfp_orders.travel_order_id', '=', 'travel_orders.id')
    ->whereBetween('travel_rfps.rfp_date', [$startDate, $endDate])
    ->whereIn('travel_rfps.status', ['unpaid', 'paid'])
    ->select(
        DB::raw("COALESCE(NULLIF(TRIM(travel_orders.cost_center), ''), 'NON-PROJECT / HO') as cost_center_name"),
        DB::raw("SUM(travel_rfp_orders.dpp_amount) as total_dpp"),
        DB::raw("COUNT(travel_orders.id) as order_count")
    )
    ->groupBy('cost_center_name')
    ->orderByDesc('total_dpp')
    ->get();
```

---

## 9. EXISTING TEST COVERAGE

### A. Pengujian Eksisting yang Terverifikasi [VERIFIED FACT]
1. **`tests/Feature/Travel/FinanceRfpMonitoringTest.php` (12 tests, 93 assertions — PASS):**
   - Menguji otorisasi halaman monitoring untuk role Finance.
   - Menguji detail RFP (kolom No. RFP, Vendor, DPP, VAT, Total Expenses).
   - Menguji alur *Mark as Paid* dan pencatatan riwayat pembayaran.
   - Menguji filter dasar (Search, Vendor, Status, Date Range) pada tabel monitoring.
2. **`tests/Feature/Travel/RfpManagementTest.php` (21 tests, 224 assertions — PASS):**
   - Menguji kalkulasi matematis DPP, VAT, dan Total Expenses saat pembuatan RFP.
   - Menguji pembuatan pivot `travel_rfp_orders` dengan `dpp_amount`.
   - Menguji keutuhan nilai `travel_orders.amount`.

### B. Kesenjangan Uji (Test Gaps) yang Perlu Dibuat pada Tahap Implementasi:
- Belum ada pengujian otomatis untuk agregasi metrik KPI Dashboard (Total Invoiced, Paid, Unpaid, VAT).
- Belum ada pengujian otomatis untuk pengelompokan biaya per Cost Center.
- Belum ada pengujian otomatis yang memverifikasi pencegahan double-counting ketika satu RFP memiliki $\ge 2$ Travel Order.
- Belum ada pengujian otomatis untuk filter periode mingguan/bulanan.

---

## 10. TECHNICAL GAP ANALYSIS

| Aspek Arsitektur | Kondisi Repositori Saat Ini | Kebutuhan Finance Dashboard | Gap / Tindak Lanjut Teknis |
| :--- | :--- | :--- | :--- |
| **Halaman Dashboard** | Hanya ada tabel listing RFP (`travel.finance.rfps.index`). | Halaman visual dengan 4 KPI Cards, grafik tren, dan breakdown tabel Cost Center. | Perlu implementasi view dashboard atau penambahan komponen metrik di atas tabel listing. |
| **Controller Dashboard** | `TravelFinanceRfpController` hanya menjalankan query paginasi tabel biasa. | Controller yang mengeksekusi kalkulasi agregasi KPI dan query chart. | Perlu method baru (e.g. `dashboard()`) atau service pendukung agregasi finansial. |
| **Filter Periode** | Hanya ada input manual `date_from` dan `date_to`. | Shortcut filter: *This Week*, *This Month*, *Last Month*, *This Year*, *Custom Range*. | Perlu penambahan helper date parsing pada controller dan UI button presets. |
| **Visualisasi Grafik** | Tidak ada chart library yang aktif di view Finance. | Grafik tren bulanan pengeluaran dan pie chart proporsi Cost Center / Vendor. | Gunakan Chart.js atau visualisasi berbasis CSS/SVG Bootstrap yang ringan. |

---

## 11. OPEN BUSINESS DECISIONS

Berikut adalah daftar keputusan bisnis yang memerlukan konfirmasi/persetujuan dari pengguna sebelum implementasi:

1. **Basis Tanggal KPI "Paid Expenses" (Realisasi Pembayaran):**
   - *Opsi A:* Mengikuti `rfp_date` (RFP periode ini yang sudah dibayar).
   - *Opsi B (Rekomendasi Akuntansi):* Mengikuti `paid_at` (uang kas yang keluar pada periode ini, terlepas dari tanggal RFP-nya).
2. **Penyajian PPN pada Breakdown Cost Center:**
   - *Opsi A (Rekomendasi Teknis):* Cost Center disajikan berbasis **DPP Murni** karena PPN dicatat terpusat di level perusahaan.
   - *Opsi B:* PPN dialokasikan secara proporsional (*pro-rata*) ke masing-masing Cost Center.
3. **Penempatan UI Dashboard:**
   - *Opsi A (Terintegrasi):* Menempatkan 4 KPI Cards dan mini-chart di bagian atas halaman `travel.finance.rfps.index`.
   - *Opsi B (Dedicated Dashboard):* Membuat rute dan halaman tersendiri (`travel.finance.dashboard`) khusus visualisasi dan analitik.

---

## 12. RECOMMENDED DASHBOARD STRUCTURE

Rancangan struktur layout Finance Dashboard yang direkomendasikan:

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ Finance Dashboard & Expense Monitoring — EIMS                                    │
│ [Filter: This Month ▼] [Vendor: All ▼] [Cost Center: All ▼] [Apply Filter]      │
├──────────────────────────────────────────────────────────────────────────────────┤
│ ┌───────────────────┐ ┌───────────────────┐ ┌───────────────────┐ ┌────────────┐ │
│ │ TOTAL INVOICED    │ │ PAID EXPENSES     │ │ OUTSTANDING (AP)  │ │ TOTAL VAT  │ │
│ │ Rp 125.500.000    │ │ Rp 95.000.000     │ │ Rp 30.500.000     │ │ Rp 1.380.500│ │
│ │ 15 RFPs Invoiced  │ │ 11 RFPs Paid      │ │ 4 RFPs Pending    │ │ Masukan    │ │
│ └───────────────────┘ └───────────────────┘ └───────────────────┘ └────────────┘ │
├──────────────────────────────────────────────────┬───────────────────────────────┤
│ GRAFIK TREN PENGELUARAN BULANAN (6 BULAN)        │ PROPORSI PER COST CENTER      │
│ [ Bar Chart: Invoiced vs Paid per Bulan ]        │ 1. CC-IKN-01       : 45% (DPP)│
│                                                  │ 2. CC-SUMATERA-02  : 30% (DPP)│
│                                                  │ 3. HO / OPERATIONS : 25% (DPP)│
├──────────────────────────────────────────────────┴───────────────────────────────┤
│ TABEL MONITORING RFP TERAKHIR (Daftar Tagihan Berjalan & Aksi Pembayaran)        │
└──────────────────────────────────────────────────────────────────────────────────┘
```

---

## 13. IMPLEMENTATION RECOMMENDATION

1. **Buat Dedicated Service untuk Agregasi Finansial:**  
   Buat service class (misalnya `TravelFinanceDashboardService`) agar logika query agregasi terpisah dari controller, mudah diuji via unit test, dan terbebas dari duplikasi logika.
2. **Terapkan Strict Grain Separation:**  
   Patuhi aturan pemisahan grain query: KPI kartu dihitung dari `travel_rfps`, sedangkan breakdown per kategori dan Cost Center dihitung dari `travel_rfp_orders`.
3. **Pertahankan Backward Compatibility:**  
   Seluruh fitur monitoring RFP yang sudah lulus uji pada Phase 5.5.1 tidak boleh terganggu.

---

## 14. CONCLUSION

Investigasi Phase 5.5.2 membuktikan bahwa:
- Repositori EIMS memiliki struktur data finansial yang solid, presisi, dan konsisten.
- Seluruh kebutuhan data untuk 4 KPI utama, filter waktu, dan breakdown Cost Center telah tersedia di database (`travel_rfps`, `travel_rfp_orders`, `travel_orders`, `projects`).
- Tidak ditemukan anomali atau korupsi data historis.
- Desain query yang aman (*anti double-counting*) telah dirumuskan dan siap diimplementasikan setelah keputusan bisnis pada Bagian 11 disahkan.

---
*Laporan investigasi ini disusun secara independen dan objektif melalui audit teknis read-only.*
