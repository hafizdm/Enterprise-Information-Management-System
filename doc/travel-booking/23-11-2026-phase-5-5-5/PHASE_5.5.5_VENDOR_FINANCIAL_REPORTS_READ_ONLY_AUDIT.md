# PHASE 5.5.5 – VENDOR FINANCIAL REPORTS: READ-ONLY REPOSITORY AUDIT

**Project:** EIMS – Rapid Infrastruktur Indonesia  
**Module:** Travel Management – Finance  
**Phase:** 5.5.5 – Vendor Financial Reports (Vendor Outstanding Report & Navigation Integration)  
**Mode:** STRICT READ-ONLY AUDIT (Zero Changes to Code, Database, Config, Seeders, or Permissions)  
**Date:** 23 November 2026  
**Status Audit:** COMPLETED  
**Penulis:** Senior Laravel Software Architect  

---

## 1. EXECUTIVE SUMMARY

Audit READ-ONLY ini dilakukan terhadap repository aktual Laravel EIMS untuk memvalidasi kesiapan arsitektur sistem dalam menyatukan navigasi **Vendor Financial Reports** dan mempersiapkan implementasi **Vendor Outstanding Report** tanpa menimbulkan dampak regresi sedikit pun terhadap fitur **Vendor Payment Report** yang sudah selesai dan teruji pada Phase 5.5.4.

### Ringkasan Status Temuan:
1. **Vendor Payment Report (Kondisi Aktual vs PRD v1.3 Bagian 10):**
   - **Status:** **Tersedia sebagian** terhadap visi PRD v1.3.
   - **Kenyataan Sistem:** Vendor Payment Report diimplementasikan secara dinamis (*on-demand query/filter report*) berbasis transaksi `travel_rfps` berstatus `paid`, dilengkapi 4 Summary Cards, filter multi-kriteria, serta ekspor XLSX dan PDF berlogo resmi RAPID.
   - **Gap Arsitektur:** PRD v1.3 Bagian 10 mengusulkan sistem *saved report snapshot* berbasis *unbatched pool* dengan tabel snapshot tersendiri. Namun sistem aktual **tidak memiliki** tabel snapshot (`vendor_payment_reports` / items) melainkan live operational reporting query.
2. **Kebutuhan Menu Induk "Vendor Financial Reports":**
   - **Status:** **Belum tersedia** (Struktur menu saat ini masih memposisikan *Vendor Payment Report* sebagai item menu mandiri).
   - Telah disetujui keputusan bisnis bahwa Finance akan memiliki menu induk:
     - **Vendor Financial Reports** (Group Parent)
       - *Payment Report (RFP PAID)* -> route: `travel.finance.payment-report.index` (100% dipertahankan)
       - *Outstanding Report (RFP UNPAID)* -> route: `travel.finance.outstanding-report.index` (akan dibangun)
3. **Vendor Outstanding Report (Data Mapping & Aging):**
   - **Status Data RFP:** **Sudah tersedia** (`travel_rfps` dengan kolom `total_expenses`, `total_dpp`, `vat_amount`, `rfp_date`, `status = 'unpaid'`).
   - **Status Sumber Nilai:** Wajib menggunakan `total_expenses` (DPP + PPN) untuk mencerminkan total utang tagihan kas perusahaan, konsisten dengan KPI 3 Dashboard Finance (`TravelFinanceDashboardService`).
   - **Status Due Date & Overdue Aging:** **Belum tersedia**. Seluruh 44 migration database **tidak memiliki** kolom `due_date` pada `travel_rfps` maupun `payment_terms` pada `vendors`.
   - **Solusi Aging Teruji:** Menggunakan **Invoice / RFP Age** berbasis `rfp_date` (`today - rfp_date`) dengan interval bucket `0–30 hari`, `31–60 hari`, `61–90 hari`, dan `> 90 hari` yang dapat langsung diimplementasikan tanpa migration database.
4. **Email Notification & Microsoft Graph:**
   - **Status:** **Tersedia sebagian**. Sistem memiliki `MicrosoftGraphMailService` dengan mailbox HO (`mia@rapidinfrastruktur.com`) dan queue `database`.
   - **Batasan Kritis:** Tabel `vendor_email_messages` tidak dapat dipakai karena kolom `travel_inquiry_id` bersifat `NOT NULL`. Selain itu, kontak vendor di `vendor_category_contacts` hanya untuk PIC operasional tiket (`flight`, `hotel`, dll.), bukan PIC Finance/Billing.

---

## 2. KONDISI AKTUAL VENDOR PAYMENT REPORT

Implementasi Phase 5.5.4 Vendor Payment Report telah diaudit menyeluruh dan dinyatakan **100% stabil, fungsional, dan lulus 118 unit & feature tests (993 assertions)**.

### A. Komponen Teknis yang Sudah Berjalan
1. **Route Web:**
   - `GET /travel/finance/payment-report` (`travel.finance.payment-report.index`)
   - `GET /travel/finance/payment-report/export/excel` (`travel.finance.payment-report.export.excel`)
   - `GET /travel/finance/payment-report/export/pdf` (`travel.finance.payment-report.export.pdf`)
   - Lokasi file: [`routes/web.php`](file:///c:/Users/it/Documents/projects/eims/routes/web.php) (L251–255).
2. **Controller & Service:**
   - Controller: [`app/Http/Controllers/Travel/VendorPaymentReportController.php`](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/VendorPaymentReportController.php)
   - Service: [`app/Services/Travel/VendorPaymentReportService.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/VendorPaymentReportService.php)
   - Mengambil data dari `travel_rfps` dengan relasi `vendor`, `creator`, dan `paidBy`.
3. **UI Blade View:**
   - Lokasi file: [`resources/views/travel/finance/reports/vendor_payments.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_payments.blade.php)
   - Menampilkan:
     - **4 Summary Cards:** Total Paid Amount, Total Paid Transactions, Total DPP Paid, Total VAT Paid (selalu mengevaluasi status `PAID`).
     - **Filter Bar:** Date Basis (`paid_at` vs `rfp_date`), Date Range (Start Date & End Date), Vendor Select, Payment Status (`PAID`, `UNPAID`, `CANCELLED`, `ALL`), dan Search Query.
     - **Tabel 12 Kolom:** Nomor, RFP Number (terpisah), RFP Date (terpisah), Vendor Name & Code (terpisah 2 baris), Invoice Number, Payment Date (`paid_at`), Status Badge, DPP, VAT, Total Expenses (Nominal Pembayaran), Paid By, dan Action Detail Modal.
4. **Export Engine:**
   - Excel: [`app/Services/Travel/SimpleXlsxExporter.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/SimpleXlsxExporter.php) (OpenXML streaming dengan tipe sel numerik `t="n"` dan embed gambar resmi RAPID Logo).
   - PDF: View [`resources/views/travel/finance/reports/vendor_payments_pdf.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_payments_pdf.blade.php) via `barryvdh/laravel-dompdf` A4 Landscape dengan logo resmi perusahaan.
5. **Authorization:**
   - Guarded oleh permission: `travel.vendor-payment-report-view`.
   - Policy: [`app/Policies/Travel/TravelRfpPolicy.php`](file:///c:/Users/it/Documents/projects/eims/app/Policies/Travel/TravelRfpPolicy.php) method `viewVendorPaymentReport(User $user)`.
   - Hanya dapat diakses oleh role `Finance` (termasuk multi-role `Finance + BOD`). Ditolak tegas (`403`) untuk role `BOD` murni, `System Administrator`, `GA HO`, `HRD`, `Site`, dan `Employee`.

---

## 3. GAP ANALYSIS TERHADAP PRD V1.3 BAGIAN 10 (VENDOR PAYMENT REPORT)

Berdasarkan peninjauan dokumen perancangan [`docs/travel-booking/PRD_Travel_Management_v1.3_DRAFT.md`](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/20-11-2026-travel-management-prd/PRD_Travel_Management_v1.3_DRAFT.md) (L200–250):

| Dimensi PRD v1.3 Bagian 10 | Konsep PRD v1.3 | Implementasi Sistem Aktual | Analisis Kesenjangan (Gap) | Rekomendasi Tindakan |
| :--- | :--- | :--- | :--- | :--- |
| **Pola Laporan (Report Pattern)** | **Saved Report Snapshot:** Finance memilih RFP dari *Unbatched Pool*, memberi nomor laporan, menyimpan snapshot permanen. | **Live Dynamic Operational Filter:** Menampilkan data live dari `travel_rfps` dengan filter date basis, vendor, dan status. | **Tersedia sebagian.** Database tidak memiliki tabel `vendor_payment_reports` / snapshot items. | **Pertahankan live report.** Live report lebih fleksibel, real-time, dan tidak membebani storage dengan data snapshot berulang. |
| **Pencegahan Duplikasi (Anti-Duplication)** | RFP yang sudah masuk dalam satu saved report ditandai agar tidak muncul di saved report berikutnya. | Live query dengan filter periode & status. Data bersifat idempotent secara query. | **Berbeda konsep.** Karena bukan saved batch, tidak ada flag "batched" pada RFP. | Tidak perlu diubah karena laporan pembayaran berfungsi sebagai register transaksi pelunasan. |
| **Filter Status & Default** | Hanya RFP berstatus `PAID` yang dapat dimasukkan ke laporan. | Default halaman memfilter status `PAID`. Disediakan filter `UNPAID`, `CANCELLED`, dan `ALL`. Summary cards selalu membatasi kalkulasi hanya untuk `PAID`. | **Sudah tersedia & sesuai.** Sesuai dengan persetujuan bisnis Phase 5.5.4. | **Pertahankan.** |
| **Struktur Kolom & Data Pajak** | Menampilkan Vendor, RFP Number, Invoice, DPP, PPN, Total Tagihan, Tanggal Bayar. | Menampilkan 12 kolom lengkap termasuk pemisahan DPP, VAT, dan Total Expenses. | **Sudah tersedia.** Format tabel sangat rapi dan informatif. | **Pertahankan.** |
| **Fitur Ekspor** | Ekspor Excel dan PDF. | Ekspor XLSX (OpenXML murni) dan PDF (DomPDF landscape) lengkap dengan logo resmi RAPID. | **Sudah tersedia & melebihi ekspektasi.** | **Pertahankan.** |

---

## 4. PEMETAAN DATA VENDOR OUTSTANDING REPORT

Analisis ketersediaan elemen data untuk membangun Vendor Outstanding Report berdasarkan schema tabel dan model Eloquent aktual:

### A. Matriks Ketersediaan Elemen Data

| No | Elemen Data | Status di Repository | Tabel & Kolom Acuan | Keterangan Arsitektur |
| :---: | :--- | :---: | :--- | :--- |
| 1 | **Nomor RFP** | **Sudah tersedia** | `travel_rfps.rfp_number` | Unique identifier dokumen RFP. |
| 2 | **Tanggal RFP** | **Sudah tersedia** | `travel_rfps.rfp_date` | Tanggal penerbitan RFP oleh GA HO (Indexed). |
| 3 | **Vendor ID & Nama** | **Sudah tersedia** | `travel_rfps.vendor_id`, `vendors.name` | Terhubung via foreign key `vendor_id`. |
| 4 | **Kode Vendor** | **Sudah tersedia** | `vendors.code` | Unique vendor code. |
| 5 | **Nomor Invoice Vendor** | **Sudah tersedia** | `travel_rfps.invoice_number` | Dokumen tagihan fisik vendor. |
| 6 | **Berkas Invoice** | **Sudah tersedia** | `travel_rfps.invoice_file_path` | Dokumen pendukung PDF/gambar invoice. |
| 7 | **DPP Tagihan** | **Sudah tersedia** | `travel_rfps.total_dpp` | Dasar Pengenaan Pajak (`DECIMAL(15,2)`). |
| 8 | **Tarif & Nilai PPN/VAT** | **Sudah tersedia** | `travel_rfps.vat_rate`, `travel_rfps.vat_amount` | Nilai PPN (`DECIMAL(15,2)`). |
| 9 | **Total Nilai Tagihan (Outstanding)** | **Sudah tersedia** | `travel_rfps.total_expenses` | Total kewajiban kas yang belum dibayar (`total_dpp + vat_amount`). |
| 10 | **Status RFP** | **Sudah tersedia** | `travel_rfps.status` | Enum `'unpaid'`, `'paid'`, `'cancelled'`. Outstanding = filter `'unpaid'`. |
| 11 | **Plafon Kredit Vendor (Credit Limit)** | **Sudah tersedia** | `vendor_credit_limits.credit_limit` | Plafon kredit yang ditetapkan Finance (`DECIMAL(15,2)`). |
| 12 | **Kredit Terpakai (Used Credit)** | **Sudah tersedia** | Kalkulasi `VendorCreditLimitService` | $\sum \text{total\_dpp}$ untuk RFP `unpaid`. |
| 13 | **Sisa Plafon (Available Credit)** | **Sudah tersedia** | Kalkulasi `VendorCreditLimitService` | $\text{credit\_limit} - \text{used\_credit}$. |
| 14 | **Rekening Bank Vendor** | **Sudah tersedia** | `vendors.bank_name`, `bank_account_number`, `bank_account_holder` | Tersimpan di tabel `vendors` (Nullable). |
| 15 | **Tanggal Jatuh Tempo (Due Date)** | **Belum tersedia** | — | **Tidak ada kolom `due_date`** di seluruh database. |
| 16 | **Termin Pembayaran (TOP)** | **Belum tersedia** | — | **Tidak ada kolom `payment_terms` / `top_days`** di `vendors` maupun `travel_rfps`. |
| 17 | **Email PIC Finance Vendor** | **Belum tersedia** | — | `vendors.email` bersifat umum/nullable. `vendor_category_contacts` hanya memiliki kategori `flight`, `hotel`, `ground_transport`, `other` (operasional booking). |

---

## 5. REKOMENDASI STRUKTUR HALAMAN DAN NAVIGASI

### A. Struktur Menu Sidebar Finance
Berdasarkan arahan bisnis yang disetujui, navigasi Finance pada sidebar `resources/views/layouts/app.blade.php` harus distrukturkan ulang secara bersih:

```text
FINANCE MENU:
├── 1. Finance Dashboard (/travel/finance/dashboard)
├── 2. Monitoring RFP & Invoice (/travel/finance/rfps)
└── 3. Vendor Financial Reports (Parent Group / Dropdown)
    ├── Payment Report (RFP PAID) (/travel/finance/payment-report)
    └── Outstanding Report (RFP UNPAID) (/travel/finance/outstanding-report)
```

### B. Desain Navigasi Blade Tanpa Regresi
Saat ini, di `resources/views/layouts/app.blade.php` (L889–908), menu `Vendor Payment Report` berdiri sendiri. Untuk menyatukannya:
1. Bungkus kedua laporan dalam collapsible item atau nav-group bertajuk **"Vendor Financial Reports"**.
2. Gunakan logic active state:
   - Parent group aktif jika request route mencakup `travel.finance.payment-report.*` ATAU `travel.finance.outstanding-report.*`.
3. Menu `Payment Report` mengarah langsung ke route yang sudah ada (`travel.finance.payment-report.index`) sehingga tidak mengubah URL, controller, maupun test suite yang ada.
4. Menu `Outstanding Report` mengarah ke route baru: `travel.finance.outstanding-report.index`.
5. Hak akses parent dan child dijaga ketat dengan permission Finance (`travel.vendor-payment-report-view` dan `travel.vendor-outstanding-report-view`), sehingga role BOD murni, SysAdmin, dan role operasional lainnya tidak melihat grup menu ini.

### C. Rancangan Layout Halaman Vendor Outstanding Report
Meniru standar UI dari `vendor_payments.blade.php` yang terbukti bersih dan responsif:
1. **Header Halaman:**
   - Judul: "Vendor Outstanding Report"
   - Subtitle: "Laporan monitoring tagihan RFP vendor yang belum dibayar (Unpaid Payables) dan evaluasi plafon kredit."
   - Action Buttons: `Export Excel (.xlsx)` dan `Export PDF`.
2. **4 Summary Cards:**
   - Card 1: **Total Outstanding Payables** (`SUM(travel_rfps.total_expenses)` di mana `status = 'unpaid'`).
   - Card 2: **Total Unpaid RFPs** (`COUNT(travel_rfps.id)` di mana `status = 'unpaid'`).
   - Card 3: **Total Outstanding DPP** (`SUM(travel_rfps.total_dpp)` di mana `status = 'unpaid'`).
   - Card 4: **Total Outstanding VAT** (`SUM(travel_rfps.vat_amount)` di mana `status = 'unpaid'`).
3. **Filter Panel:**
   - Filter Vendor (Dropdown select master vendor aktif).
   - Filter Aging Bucket (`All`, `0–30 Days`, `31–60 Days`, `61–90 Days`, `> 90 Days`).
   - Filter RFP Date Range (Start Date s/d End Date).
   - Search Box (Mencari nomor RFP atau nomor invoice).
4. **Tampilan Data Tabular (Dual Table View):**
   - **Tabel 1 (Vendor Outstanding Summary):** Rekapitulasi per vendor yang memiliki utang berjalan. Menampilkan: Vendor Name & Code, Credit Limit, Used Credit, Available Credit, Jumlah Unpaid RFP, Total Outstanding (`total_expenses`), Rekening Bank, dan Oldest RFP Date.
   - **Tabel 2 (Detailed Unpaid RFPs):** Rincian baris RFP belum lunas. Menampilkan: No, RFP Number, RFP Date, Age (Days), Aging Bucket Badge, Vendor Name & Code, Invoice Number, DPP, VAT, Total Outstanding (`total_expenses`), Created By (GA HO), dan Action Link ke Detail RFP Monitoring.

---

## 6. RANCANGAN PERHITUNGAN OUTSTANDING DAN AGING

### A. Sumber Nilai Outstanding & Proteksi Anti-Double Counting
1. **Formula Utama:**
   $$\text{Outstanding Amount} = \sum_{\text{status = 'unpaid'}} \text{travel\_rfps.total\_expenses}$$
   - **Alasan:** Nilai kas riil yang wajib dibayar Finance ke vendor mencakup DPP + PPN. Hal ini sinkron 100% dengan formula KPI 3 (`current_outstanding`) pada `TravelFinanceDashboardService`.
2. **Pencegahan Double Counting:**
   - Tabel `travel_rfps` memiliki relasi 1:N ke `travel_rfp_orders` dan `travel_orders`.
   - **Aturan Mutlak:** Seluruh agregasi nominal (`SUM(total_expenses)`, `SUM(total_dpp)`, `SUM(vat_amount)`) **HANYA BOLEH** dilakukan langsung pada tabel `travel_rfps`.
   - **DILARANG** melakukan `JOIN` ke `travel_rfp_orders` atau `travel_orders` saat melakukan agregasi. Jika jumlah order perlu ditampilkan, gunakan `withCount('travelOrders')`.

### B. Perhitungan Aging (Umur Tagihan) Tanpa Database Migration
Karena database **tidak memiliki** kolom `due_date`, umur tagihan dihitung dari tanggal penerbitan RFP (`rfp_date`) terhadap tanggal hari ini (`today`):

$$\text{RFP Age (Days)} = \text{DATEDIFF}(\text{CURRENT\_DATE}(), \text{travel\_rfps.rfp\_date})$$

**Pengelompokan Aging Buckets:**
- **Current (0–30 Hari):** Tagihan baru dalam batas wajar penagihan (`age <= 30`).
- **Overdue Level 1 (31–60 Hari):** Tagihan tertahan 1–2 bulan (`age BETWEEN 31 AND 60`).
- **Overdue Level 2 (61–90 Hari):** Tagihan tertahan 2–3 bulan (`age BETWEEN 61 AND 90`).
- **Critical (> 90 Hari):** Tagihan macet lebih dari 3 bulan (`age > 90`).

*Catatan Bisnis:* Jika pengguna menghendaki tanggal jatuh tempo riil, sistem dapat mengadopsi konfigurasi TOP virtual di `config/travel.php` (misalnya `default_payment_term_days = 30`), sehingga $\text{Calculated Due Date} = \text{rfp\_date} + 30\text{ hari}$.

---

## 7. ANALISIS INTEGRASI MICROSOFT GRAPH DAN QUEUE

### A. Ketersediaan Komponen Email Saat Ini
1. **Microsoft Graph Service:**
   - File: [`app/Services/Travel/MicrosoftGraphMailService.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php)
   - Status: **Sudah tersedia**. Menggunakan REST API endpoint Microsoft Graph (`v1.0/users/{sender}/sendMail`) dengan token OAuth2 client credentials (`tenant_id`, `client_id`, `client_secret`).
   - Mailbox Pengirim: Default hardcoded ke `mia@rapidinfrastruktur.com` (HR/GA HO Operational Mailbox).
2. **Queue Driver:**
   - Driver: `database` (tabel `jobs`, `failed_jobs`).
   - Job Eksisting: [`app/Jobs/Travel/SendTravelInquiryEmailJob.php`](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SendTravelInquiryEmailJob.php) memiliki `$tries = 3`, `$backoff = [15, 60, 180]`, dan pembersihan pesan error.
3. **Console Scheduler:**
   - File: [`routes/console.php`](file:///c:/Users/it/Documents/projects/eims/routes/console.php)
   - Status: Hanya terdapat schedule `travel:poll-inbound` (setiap 5 menit). Belum ada cron pengiriman email berkala.

### B. Hambatan Teknis & Risiko Kritis Pengiriman Email Outstanding
1. **Ketiadaan Tabel Log Email untuk RFP:**
   - Tabel `vendor_email_messages` saat ini memiliki foreign key `travel_inquiry_id` yang bersifat **`NOT NULL`**.
   - **Implikasi:** Sistem **tidak dapat** mencatat riwayat email pengingat outstanding pada tabel tersebut tanpa membuat migration tabel baru atau merelaksasi foreign key tersebut.
2. **Target Penerima Email (Internal Finance vs Vendor):**
   - **Vendor Email:** Kolom `vendors.email` bersifat `nullable`. Kontak pada `vendor_category_contacts` hanya diperuntukkan bagi PIC pemesanan tiket/hotel, **bukan kontak bagian penagihan/keuangan vendor**. Mengirimkan email pengingat tagihan belum dibayar ke PIC reservasi tiket sangat berisiko merusak relasi dan salah sasaran.
   - **Internal Finance Email:** Lebih aman dan tepat sasaran jika email pengingat outstanding dikirimkan ke tim internal Finance (dan tembusan GA HO) sebagai *internal payment reminder*.
3. **Pencegahan Email Duplikat (Idempotency Guard):**
   - Tanpa mekanisme lock atau logging (misal Laravel Cache Lock berbasis `vendor_id` dan `date`), memicu pengiriman email baik melalui tombol UI maupun cron job berisiko melakukan pengiriman berulang-ulang (*spamming*) kepada penerima.

---

## 8. ANALISIS HAK AKSES DAN PERMISSION

### A. Matriks Hak Akses Terverifikasi

| Role Pengguna | Vendor Payment Report | Vendor Outstanding Report (Rekomendasi) | Finance Dashboard | Monitoring RFP | Keterangan Akses |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **Finance** | **ALLOW** | **ALLOW** | **ALLOW** | **ALLOW** | Pemegang kontrol penuh keuangan & pelaporan. |
| **Finance + BOD (Multi-role)** | **ALLOW** | **ALLOW** | **ALLOW** | **ALLOW** | Mendapat hak akses Finance karena memiliki role Finance. |
| **Board of Director (Murni)** | **DENY (403)** | **DENY (403)** | **ALLOW** | **DENY (403)** | BOD murni hanya memonitor ringkasan di Dashboard. |
| **GA HO** | **DENY (403)** | **DENY (403)** | **DENY (403)** | **DENY (403)** | Hanya pembuat RFP operasional. |
| **System Administrator** | **DENY (403)** | **DENY (403)** | **DENY (403)** | **DENY (403)** | Mengelola user/role teknis, tidak mengakses laporan keuangan operasional. |
| **HRD / Site / Employee** | **DENY (403)** | **DENY (403)** | **DENY (403)** | **DENY (403)** | Tidak memiliki akses ke seluruh modul Finance. |

### B. Permission & Policy Baru yang Dibutuhkan
1. **Permission Baru:** `travel.vendor-outstanding-report-view`
   - Didaftarkan di `RolePermissionSeeder.php` dan di-assign khusus ke role `Finance`.
2. **Policy Baru pada `TravelRfpPolicy`:**
   - Method: `viewVendorOutstandingReport(User $user)`
   - Rule: `$user->hasRole('Finance') || $user->can('travel.vendor-outstanding-report-view')`.

---

## 9. DAFTAR FILE YANG AKAN DIUBAH / DIBUAT PADA TAHAP IMPLEMENTASI BERIKUTNYA

### A. File Baru yang Akan Dibuat
1. `app/Services/Travel/VendorOutstandingReportService.php` (Business logic, agregasi vendor, kalkulasi limit, data tabel, dan klasifikasi aging).
2. `app/Http/Controllers/Travel/VendorOutstandingReportController.php` (Controller halaman index, export excel, export pdf).
3. `resources/views/travel/finance/reports/vendor_outstandings.blade.php` (Tampilan UI dual table, filter, dan summary cards).
4. `resources/views/travel/finance/reports/vendor_outstandings_pdf.blade.php` (Template PDF landscape resmi berlogo RAPID).
5. `tests/Feature/Travel/VendorOutstandingReportTest.php` (Comprehensive feature test suite).

### B. File yang Perlu Dimodifikasi (Secara Terbatas & Terisolasi)
1. [`routes/web.php`](file:///c:/Users/it/Documents/projects/eims/routes/web.php): Menambahkan 3 route `travel.finance.outstanding-report.*` di dalam group middleware finance yang sudah ada.
2. [`resources/views/layouts/app.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/layouts/app.blade.php): Menambahkan parent menu "Vendor Financial Reports" yang membawahi Payment Report dan Outstanding Report.
3. [`app/Policies/Travel/TravelRfpPolicy.php`](file:///c:/Users/it/Documents/projects/eims/app/Policies/Travel/TravelRfpPolicy.php): Menambahkan policy method `viewVendorOutstandingReport`.
4. [`database/seeders/RolePermissionSeeder.php`](file:///c:/Users/it/Documents/projects/eims/database/seeders/RolePermissionSeeder.php): Mendaftarkan permission `travel.vendor-outstanding-report-view`.
5. [`app/Services/Travel/SimpleXlsxExporter.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/SimpleXlsxExporter.php): Menambahkan method helper untuk format export Outstanding Report (jika diperlukan variasi kolom).

---

## 10. RISIKO REGRESI DAN MITIGASINYA

| No | Potensi Risiko Regresi | Tingkat Risiko | Dampak ke Sistem | Strategi Mitigasi Arsitektur |
| :---: | :--- | :---: | :--- | :--- |
| 1 | **Kerusakan Route / URL Vendor Payment Report** | **CRITICAL** | Link existing, bookmark user, atau test suite Payment Report menjadi error 404. | **Zero URL Changes:** URL `/travel/finance/payment-report` dan nama route `travel.finance.payment-report.*` tidak boleh diubah sedikit pun. Menu baru hanya menata struktur visual navigasi. |
| 2 | **Double Counting Nilai Utang Tagihan** | **HIGH** | Angka total utang di summary card dan tabel melonjak tinggi melebihi utang aktual. | **Agregasi Header Murni:** Melarang keras relasi `JOIN` ke `travel_rfp_orders` / `travel_orders` saat kalkulasi `SUM(total_expenses)`. |
| 3 | **Perbedaan Angka dengan Finance Dashboard** | **HIGH** | Terjadi perdebatan data antara Dashboard Finance dan Outstanding Report. | **Konsistensi Formula:** Menyamakan formula Outstanding dengan KPI 3 Dashboard (`where status = 'unpaid'` menjumlahkan `total_expenses`). |
| 4 | **Regresi Hak Akses Multi-Role BOD + Finance** | **HIGH** | Akun Finance + BOD kehilangan akses, atau BOD murni tidak sengaja mendapatkan akses laporan rahasia. | Menjaga aturan otorisasi berbasis permission dan policy method yang identik dengan `viewVendorPaymentReport`. |
| 5 | **Pengiriman Email Liar ke Vendor** | **CRITICAL** | Email penagihan terkirim ke alamat email pemesanan tiket vendor atau kredensial Graph ditolak. | Memisahkan fitur email ke tahap tersendiri, mewajibkan konfirmasi bisnis penerima, dan menerapkan mekanisme preview/manual trigger sebelum scheduler aktif. |

---

## 11. TAHAPAN IMPLEMENTASI YANG DIREKOMENDASIKAN

Untuk menjamin kelancaran implementasi tanpa risiko kegagalan, pekerjaan dibagi ke dalam 4 langkah bertahap:

```mermaid
flowchart LR
    A["Step 1: Backend & Permission"] --> B["Step 2: UI & Navigation Integration"]
    B --> C["Step 3: Export XLSX & PDF (RAPID Logo)"]
    C --> D["Step 4: Email Notification & Final Audit"]
```

1. **Step 1 – Backend Service & Authorization:**
   - Membangun `VendorOutstandingReportService` (kalkulasi summary `unpaid`, rekap vendor, perhitungan aging `0–30, 31–60, 61–90, >90`, dan integrasi credit limit).
   - Menambahkan permission `travel.vendor-outstanding-report-view` dan policy di `TravelRfpPolicy`.
   - Menguji unit testing backend service.
2. **Step 2 – UI Implementation & Navigation Grouping:**
   - Menata ulang sidebar `resources/views/layouts/app.blade.php` dengan menu grup "Vendor Financial Reports".
   - Membuat view `resources/views/travel/finance/reports/vendor_outstandings.blade.php`.
   - Menghubungkan controller dan routing.
3. **Step 3 – Export Engine (Excel & PDF Berlogo RAPID):**
   - Menyiapkan generator export XLSX via `SimpleXlsxExporter` dengan styling sel numerik dan header logo RAPID.
   - Menyiapkan view PDF A4 Landscape (`vendor_outstandings_pdf.blade.php`) dengan logo resmi RAPID (`public/images/company-logo.png`).
4. **Step 4 – Email Notification & Final Regression Testing:**
   - Mengimplementasikan pengiriman email (setelah keputusan bisnis disetujui).
   - Menjalankan seluruh test suite regresi (Payment Report, Outstanding Report, Finance Dashboard, RFP Monitoring).

---

## 12. DAFTAR KEPUTUSAN BISNIS YANG MEMBUTUHKAN PERSETUJUAN

Sebelum melanjutkan ke tahap implementasi kode, mohon persetujuan pengguna untuk 4 poin keputusan bisnis berikut:

1. **Metode Perhitungan Aging (Umur Tagihan):**
   - *Rekomendasi Arsitek:* Karena database tidak memiliki kolom `due_date`, Aging dihitung berdasarkan **RFP Age (hari sejak `rfp_date` diterbitkan hingga hari ini)** dengan interval bucket:
     - `0–30 Hari`
     - `31–60 Hari`
     - `61–90 Hari`
     - `> 90 Hari`
   - *Pertanyaan:* Apakah pendekatan **RFP Age** ini disetujui, ataukah ada aturan Termin Jatuh Tempo (misal diasumsikan Net 30 dari tanggal RFP)?
2. **Format Tampilan Tabel Laporan:**
   - *Rekomendasi Arsitek:* Menampilkan **dua tabel pada satu halaman**:
     - Tabel Atas: **Rekapitulasi per Vendor** (Total Unpaid RFP, Total Outstanding, Info Credit Limit, Sisa Plafon, Rekening Bank).
     - Tabel Bawah: **Daftar Rincian Seluruh RFP Unpaid** (Nomor RFP, Tanggal, Aging Days, Vendor, Invoice, DPP, VAT, Total Expenses).
   - *Pertanyaan:* Apakah susunan dual-table ini disetujui?
3. **Sasaran Penerima Email Notification:**
   - *Rekomendasi Arsitek:* Pengingat tagihan belum dibayar ditujukan kepada **Tim Internal Finance** (dan tembusan GA HO pembuat RFP), **BUKAN** kepada vendor luar (karena kontak email yang tersimpan di sistem adalah PIC operasional pemesanan tiket penerbangan/hotel, bukan bagian penagihan/piutang vendor).
   - *Pertanyaan:* Apakah pengiriman email disetujui khusus untuk internal Finance / GA HO?
4. **Mekanisme Pemicu Email:**
   - *Rekomendasi Arsitek:* Fitur email disediakan berupa **Tombol Manual Trigger dengan Modal Konfirmasi Preview** pada halaman laporan (bukan pengiriman otomatis background scheduler tanpa kontrol).
   - *Pertanyaan:* Apakah Anda menyetujui pendekatan manual trigger terlebih dahulu?
