# PHASE 5.5.5 – STEP 1: READ-ONLY INVESTIGATION & BUSINESS PROCESS MAPPING
# VENDOR OUTSTANDING REPORT & EMAIL NOTIFICATION

**Project:** EIMS – Rapid Infrastruktur Indonesia  
**Module:** Travel Management – Finance  
**Phase:** 5.5.5 – Step 1 (Read-Only Investigation & Business Process Mapping)  
**Mode:** STRICT READ-ONLY INVESTIGATION (Zero Changes to Code, Config, DB, or Permissions)  
**Date:** 23 November 2026  
**Author:** Senior Laravel Software Architect

---

## 1. EXECUTIVE SUMMARY

Investigasi read-only terhadap repository aktual EIMS menunjukkan bahwa fondasi transaksi **RFP & Invoice (`travel_rfps`)**, **Master Vendor (`vendors` & `vendor_category_contacts`)**, **Vendor Credit Limit (`vendor_credit_limits`)**, serta **Vendor Payment Report (`VendorPaymentReportService`)** sudah tersedia dan stabil. Namun, untuk membangun **Phase 5.5.5 – Vendor Outstanding Report & Email Notification**, terdapat beberapa fakta teknis dan gap penting yang harus diputuskan terlebih dahulu:

1. **Sumber Nilai Outstanding Aktual (`total_expenses` vs `total_dpp`)**:
   - Pada `TravelFinanceDashboardService` (KPI 3: `current_outstanding`), nilai utang tagihan aktual dihitung dari `SUM(travel_rfps.total_expenses)` untuk RFP berstatus `unpaid` (karena nilai yang wajib dibayar Finance kepada vendor adalah **DPP + PPN/VAT = `total_expenses`**).
   - Sebaliknya, pada `VendorCreditLimitService::calculateUsedCredit()`, plafon kredit internal dihitung dari `SUM(travel_rfps.total_dpp)` untuk RFP berstatus `unpaid`.
   - Oleh karena itu, **Vendor Outstanding Report** wajib menggunakan `travel_rfps.total_expenses` sebagai **Outstanding Amount (Total Utang Tagihan)**, dengan tetap menampilkan rincian `total_dpp` (DPP) dan `vat_amount` (VAT/PPN) secara terpisah tanpa melakukan `JOIN` ke `travel_rfp_orders` / `travel_orders` (mencegah double counting).
2. **Ketiadaan Kolom `due_date` / `payment_terms` (Aging & Jatuh Tempo)**:
   - Berdasarkan pemeriksaan seluruh 44 file migration di `database/migrations/`, **tidak ada** kolom `due_date`, `invoice_date`, `payment_terms`, atau `credit_days` pada tabel `travel_rfps`, `vendors`, maupun `vendor_credit_limits`.
   - Satu-satunya tanggal tagihan yang tersimpan pada header RFP adalah `travel_rfps.rfp_date` (tanggal pembuatan RFP oleh GA HO).
   - Akibatnya, **Invoice Age (umur tagihan sejak `rfp_date`)** dapat langsung dihitung hari ini juga (`DATEDIFF(CURDATE(), rfp_date)`), sedangkan **Overdue Age (keterlambatan dari tanggal jatuh tempo)** **BELUM DAPAT DIHITUNG SECARA AKURAT** tanpa penambahan kolom `due_date` / `payment_terms` atau kesepakatan bisnis mengenai asumsi TOP (Term of Payment, misal Net 14 / Net 30 dari `rfp_date`).
3. **Arsitektur Email & Risiko Pengiriman Email Produksi**:
   - Sistem memiliki dua jalur pengiriman email:
     1. **Microsoft Graph REST API langsung (`MicrosoftGraphMailService`)**: Digunakan oleh modul Travel Booking (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, `sendInboundThreadNotification`) menggunakan OAuth2 Client Credentials (`MAIL_TENANT_ID`, `MAIL_CLIENT_ID`, `MAIL_CLIENT_SECRET`) dari mailbox operasional HR/GA HO (`mia@rapidinfrastruktur.com`).
     2. **Laravel Notification / Mailer (`config/mail.php`)**: Memiliki transport custom `microsoft_graph` (`Symfony\Component\Mailer\Bridge\MicrosoftGraph`) yang didaftarkan di `AppServiceProvider`, serta fallback `smtp` / `log`.
   - Tabel log email yang ada saat ini (`vendor_email_messages`) memiliki foreign key **`travel_inquiry_id` yang bersifat `NOT NULL`** (`constrained('travel_inquiries')->cascadeOnDelete()`). Artinya, `vendor_email_messages` **tidak dapat dipakai langsung** untuk menyimpan log email pengingat/notifikasi Outstanding RFP tanpa tabel log baru atau perubahan schema.
   - Selain itu, belum ada keputusan bisnis apakah penerima Email Notification Outstanding adalah **Internal (Finance / GA HO / BOD)** atau **Eksternal (Vendor)**, serta mailbox pengirim mana yang berwenang.

---

## 2. REPOSITORY & GIT STATUS

Pemeriksaan `git status -sb` pada awal dan akhir investigasi memastikan tidak ada perubahan apa pun yang dilakukan selama tahap ini:

- **Active Branch:** `main` (`## main...origin/main`)
- **Kondisi Working Tree:**
  - Terdapat perubahan lokal dari fase-fase sebelumnya (Phase 5.5.1 s/d Phase 5.5.4) yang belum di-commit.
  - Seluruh file lokal dijaga utuh 100% sesuai aturan non-regression.

---

## 3. DATABASE MAPPING

Berikut adalah pemetaan struktur tabel aktual berdasarkan migration dan model Eloquent di repository:

### A. Tabel `travel_rfps`
- **Sumber Bukti:** [`database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php`](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php) (L15–38) & [`app/Models/Travel/TravelRfp.php`](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelRfp.php) (L11–109).
- **Kolom Aktual:**
  - `id` (BIGINT, PK)
  - `rfp_number` (`VARCHAR(100)`, `UNIQUE`) — Nomor dokumen RFP
  - `rfp_date` (`DATE`, indexed `idx_rfp_date`) — Tanggal penerbitan RFP
  - `vendor_id` (`BIGINT UNSIGNED`, FK -> `vendors.id`, ` RESTRICT ON DELETE`, indexed `idx_rfp_vendor`)
  - `invoice_number` (`VARCHAR(100)`) — Nomor invoice tagihan vendor
  - `invoice_file_path` (`VARCHAR(500)`, nullable)
  - `invoice_file_name` (`VARCHAR(255)`, nullable)
  - `total_dpp` (`DECIMAL(15,2)`, default `0.00`) — Total Dasar Pengenaan Pajak pada header RFP
  - `vat_rate` (`DECIMAL(8,4)`, default `0.0000`) — Tarif PPN
  - `vat_amount` (`DECIMAL(15,2)`, default `0.00`) — Nominal PPN
  - `total_expenses` (`DECIMAL(15,2)`, default `0.00`) — Total tagihan aktual (`total_dpp + vat_amount`)
  - `tax_config_snapshot` (`JSON`, nullable)
  - `status` (`ENUM('unpaid', 'paid', 'cancelled')`, default `'unpaid'`, indexed `idx_rfp_status`)
  - `notes` (`TEXT`, nullable)
  - `created_by` (`BIGINT UNSIGNED`, FK -> `users.id`, `RESTRICT ON DELETE`)
  - `paid_at` (`TIMESTAMP`, nullable) — Waktu aktual konfirmasi pelunasan oleh Finance
  - `paid_by` (`BIGINT UNSIGNED`, nullable, FK -> `users.id`, `NULL ON DELETE`)
  - `created_at`, `updated_at`
- **Relasi Eloquent pada `TravelRfp`:**
  - `vendor()` -> `BelongsTo(Vendor::class, 'vendor_id')`
  - `creator()` -> `BelongsTo(User::class, 'created_by')`
  - `paidBy()` -> `BelongsTo(User::class, 'paid_by')`
  - `rfpOrders()` -> `HasMany(TravelRfpOrder::class, 'travel_rfp_id')`
  - `travelOrders()` -> `HasMany(TravelOrder::class, 'travel_rfp_id')`
  - `statusHistories()` -> `HasMany(TravelRfpStatusHistory::class, 'travel_rfp_id')`

### B. Tabel `travel_rfp_orders` (Pivot Header RFP ke Travel Order)
- **Sumber Bukti:** [`database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php`](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php) (L41–49).
- **Kolom Aktual:** `id`, `travel_rfp_id` (FK -> `travel_rfps.id`, cascadeOnDelete), `travel_order_id` (`UNIQUE` `uk_rfp_order_order_id`, FK -> `travel_orders.id`), `dpp_amount` (`DECIMAL(15,2)`), `timestamps`.
- **Implikasi Penting:** Satu `travel_rfps` dapat memiliki **1 hingga N** baris di `travel_rfp_orders` dan `travel_orders`. Melakukan `JOIN` langsung dari `travel_rfps` ke `travel_rfp_orders` atau `travel_orders` saat menjumlahkan `travel_rfps.total_expenses` akan menggandakan nilai header RFP sebanyak jumlah Travel Order (**double counting**).

### C. Tabel `travel_orders`
- **Sumber Bukti:** [`database/migrations/2026_11_17_000022_create_travel_orders_and_sequences_tables.php`](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_17_000022_create_travel_orders_and_sequences_tables.php) (L33–94) & migration `000023` (L52–60).
- **Kolom Kunci:** `id`, `order_number`, `travel_booking_service_id`, `travel_booking_id`, `travel_request_id`, `vendor_id`, `travel_rfp_id` (nullable FK -> `travel_rfps.id`), `service_category`, `amount`, `cost_center`, `rfp_number`, `invoice_number`, `status` (`ENUM('draft', 'ready_for_finance', 'submitted_to_finance', 'received_by_finance')`).

### D. Tabel `vendors`, `vendor_category_contacts`, & `vendor_credit_limits`
1. **`vendors`** ([`database/migrations/2026_11_10_000001_create_vendors_and_controls_tables.php`](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_10_000001_create_vendors_and_controls_tables.php) L11–25):
   - `id`, `code` (`VARCHAR(50)`, unique), `name` (`VARCHAR(255)`), `contact_person` (`VARCHAR(150)`, nullable), `phone` (`VARCHAR(50)`, nullable), `email` (`VARCHAR(255)`, nullable), `address` (`TEXT`, nullable), `bank_name` (`VARCHAR(100)`, nullable), `bank_account_number` (`VARCHAR(100)`, nullable), `bank_account_holder` (`VARCHAR(150)`, nullable), `is_active` (`BOOLEAN`), `notes` (`TEXT`, nullable), `timestamps`.
2. **`vendor_category_contacts`** ([`database/migrations/2026_11_16_000018_create_vendor_category_contacts_table.php`](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_16_000018_create_vendor_category_contacts_table.php) L14–25):
   - `id`, `vendor_id` (FK -> `vendors.id`), `service_category` (`ENUM('flight', 'hotel', 'ground_transport', 'other')`), `pic_name` (`VARCHAR(150)`, nullable), `email_to` (`VARCHAR(255)`), `email_cc` (`TEXT`, nullable), `notes` (`TEXT`, nullable), `timestamps`.
3. **`vendor_credit_limits`** ([`database/migrations/2026_11_20_000025_create_vendor_credit_limits_and_histories_tables.php`](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_20_000025_create_vendor_credit_limits_and_histories_tables.php) L15–30):
   - `id`, `vendor_id` (`UNIQUE`, FK -> `vendors.id`), `credit_limit` (`DECIMAL(15,2)`), `effective_date` (`DATE`), `notes` (`TEXT`, nullable), `updated_by` (FK -> `users.id`), `timestamps`.

### E. Tabel `travel_rfp_status_histories`
- **Sumber Bukti:** [`database/migrations/2026_11_19_000024_create_travel_rfp_status_histories_table.php`](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_19_000024_create_travel_rfp_status_histories_table.php) (L14–26).
- **Kolom Aktual:** `id`, `travel_rfp_id` (FK -> `travel_rfps.id`), `from_status` (`VARCHAR(50)`), `to_status` (`VARCHAR(50)`), `changed_by` (FK -> `users.id`), `payment_date` (`DATE`, nullable), `notes` (`TEXT`, nullable), `timestamps`.

### F. Tabel `users` & `employees`
- `users.employee_id` berelasi `BelongsTo(Employee::class, 'employee_id')`, di mana `employees.full_name` menyimpan nama lengkap karyawan dan `employees.email` menyimpan alamat email karyawan.

### G. Tabel Log Email (`vendor_email_messages`)
- **Sumber Bukti:** [`database/migrations/2026_11_10_000010_create_vendor_email_messages_and_attachments_tables.php`](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_10_000010_create_vendor_email_messages_and_attachments_tables.php) (L14–39).
- **Catatan Kritis:** Tabel `vendor_email_messages` memiliki `travel_inquiry_id` **NOT NULL** dan dirancang khusus untuk korespondensi kuotasi/booking Travel Inquiry. **Belum ada tabel khusus untuk log email reminder/notifikasi RFP atau Finance Outstanding.**

---

## 4. VENDOR CONTACT DATA AVAILABILITY

Verifikasi ketersediaan 10 elemen data vendor berdasarkan migration aktual:

| No | Elemen Data | Status di Database | Tabel & Kolom Aktual | Catatan Teknis |
| :--- | :--- | :---: | :--- | :--- |
| 1 | **Nama Vendor** | **TERSEDIA** | `vendors.name` (`NOT NULL`) | Selalu terisi. |
| 2 | **Kode Vendor** | **TERSEDIA** | `vendors.code` (`UNIQUE, NOT NULL`) | Selalu terisi. |
| 3 | **Alamat Vendor** | **TERSEDIA (Nullable)** | `vendors.address` | Opsional pada form Master Vendor. |
| 4 | **Email Resmi Vendor** | **TERSEDIA (Nullable)** | `vendors.email` | Opsional pada `vendors`, dan ada `vendor_category_contacts.email_to` per kategori layanan (`flight`, `hotel`, `ground_transport`, `other`). |
| 5 | **Nama Contact Person Vendor** | **TERSEDIA (Nullable)** | `vendors.contact_person` & `vendor_category_contacts.pic_name` | Tersedia di level umum vendor dan per kategori layanan. |
| 6 | **Email Contact Person** | **TERSEDIA (Nullable)** | `vendors.email` & `vendor_category_contacts.email_to` / `email_cc` | **TIDAK ADA** kontak khusus kategori `finance` / `billing` di `vendor_category_contacts` (enum hanya `flight`, `hotel`, `ground_transport`, `other`). |
| 7 | **Nomor Telepon Vendor** | **TERSEDIA (Nullable)** | `vendors.phone` | Opsional pada form Master Vendor. |
| 8 | **Informasi Termin Pembayaran (Payment Terms)** | **TIDAK TERSEDIA** | — | Tidak ada kolom `payment_terms` atau `top_days` di `vendors`, `vendor_credit_limits`, maupun `travel_rfps`. |
| 9 | **Informasi Jatuh Tempo Invoice (Due Date)** | **TIDAK TERSEDIA** | — | Tidak ada kolom `due_date` atau `invoice_due_date` di `travel_rfps`. |
| 10 | **Riwayat Perubahan Status Pembayaran** | **TERSEDIA** | `travel_rfp_status_histories` | Mencatat `from_status`, `to_status`, `changed_by`, `payment_date`, `notes`, `created_at`. |
| 11 | **Informasi Rekening Bank Vendor** *(Tambahan yang tersedia)* | **TERSEDIA (Nullable)** | `vendors.bank_name`, `bank_account_number`, `bank_account_holder` | Sangat berguna untuk laporan Outstanding Payment Finance. |

---

## 5. OUTSTANDING BUSINESS LOGIC

Berdasarkan pembacaan [`TravelRfpService.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRfpService.php), [`TravelFinanceDashboardService.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelFinanceDashboardService.php), dan [`VendorCreditLimitService.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/VendorCreditLimitService.php):

1. **Definisi Status RFP (`travel_rfps.status`)**:
   - Hanya ada **3 nilai status** pada enum `travel_rfps.status`: `'unpaid'`, `'paid'`, dan `'cancelled'`.
   - **`unpaid`**: Status awal saat GA HO menerbitkan RFP (`TravelRfpService::createRfp()`, L155). Merupakan tagihan aktif yang belum dibayar (**Outstanding**).
   - **`paid`**: Status setelah Finance melakukan konfirmasi pembayaran (`TravelRfpService::markAsPaid()`, L250), yang mengisi `paid_at = now()` dan `paid_by = $user->id`.
   - **`cancelled`**: Status RFP yang dibatalkan. Catatan penting hasil investigasi: meskipun nilai `'cancelled'` ada pada enum database dan diuji di test suite, saat ini **belum ada controller endpoint di UI untuk mengubah status RFP dari `unpaid` menjadi `cancelled`** (pembatalan hanya ada di level `TravelBooking::cancel()` sebelum tiket diverifikasi). Namun semua query tetap wajib memfilter `where('status', 'unpaid')` agar RFP `cancelled` dan `paid` otomatis dikecualikan.
2. **Pembayaran Parsial vs Pembayaran Penuh (100%)**:
   - Sistem saat ini **TIDAK mendukung pembayaran parsial (cicilan)**.
   - Setiap konfirmasi `markAsPaid()` langsung melunasi 100% nilai RFP (`status` berubah dari `'unpaid'` menjadi `'paid'`).
3. **Formula Nilai Outstanding**:
   - Pada setiap baris RFP:
     $$\text{Total Tagihan RFP} = \text{total\_expenses} = \text{total\_dpp} + \text{vat\_amount}$$
   - Untuk keseluruhan maupun per vendor:
     $$\text{Outstanding Amount} = \sum_{\text{status = 'unpaid'}} \text{travel\_rfps.total\_expenses}$$
     $$\text{Outstanding DPP} = \sum_{\text{status = 'unpaid'}} \text{travel\_rfps.total\_dpp}$$
     $$\text{Outstanding VAT} = \sum_{\text{status = 'unpaid'}} \text{travel\_rfps.vat\_amount}$$
   - **Konsistensi dengan Finance Dashboard:** Formula di atas **100% konsisten** dengan KPI 3 (`current_outstanding`) pada [`TravelFinanceDashboardService.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelFinanceDashboardService.php) L120–125:
     ```php
     $currentOutstandingAgg = TravelRfp::query()
         ->where('status', 'unpaid')
         ->selectRaw('COALESCE(SUM(total_expenses), 0) as total_outstanding')
         ->first();
     ```
   - **Perbedaan dengan `Used Credit` di `VendorCreditLimitService`:**
     - `VendorCreditLimitService::calculateUsedCredit()` (L76–85) menjumlahkan `total_dpp` (tanpa PPN) karena plafon kredit vendor dihitung berbasis DPP.
     - Pada **Vendor Outstanding Report**, fokus utama adalah **kewajiban pembayaran kas Finance kepada vendor (Hutang Usaha / Accounts Payable)**, sehingga angka utama Outstanding wajib menggunakan `total_expenses`, dengan tetap menyediakan kolom `total_dpp` dan `vat_amount` agar Finance dapat merekonsiliasi keduanya dengan mudah.

---

## 6. AGING & DUE DATE INVESTIGATION

### A. Fakta Repository Saat Ini
- Pencarian menyeluruh di `database/migrations/` dan `app/` untuk keyword `due_date`, `payment_term`, `credit_term`, `overdue`, dan `reminder` menghasilkan **0 kecocokan**.
- Saat GA HO membuat RFP di [`TravelRfpController::store()`](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRfpController.php) (L119–128) dan [`TravelRfpService::createRfp()`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRfpService.php) (L143–158):
  - `rfp_date` diisi otomatis dengan `now()->toDateString()`.
  - Tidak ada input `invoice_date` maupun `due_date`.

### B. Evaluasi Dua Pendekatan Aging

| Dimensi Perbandingan | Pendekatan A: **Invoice / RFP Age** (Berdasarkan `rfp_date`) | Pendekatan B: **Overdue Age** (Berdasarkan `due_date`) |
| :--- | :--- | :--- |
| **Definisi Bisnis** | Mengukur berapa hari tagihan RFP sudah mengendap (belum dibayar) sejak tanggal RFP diterbitkan (`rfp_date`) hingga hari ini (`today`). | Mengukur berapa hari tagihan sudah **melewati tanggal jatuh tempo pembayaran** (`due_date`) hingga hari ini. |
| **Rumus** | $\text{Age (Days)} = \max(0, \text{today} - \text{rfp\_date})$ | $\text{Overdue (Days)} = \text{today} - \text{due\_date}$ |
| **Kesiapan Data di Repository** | **100% SIAP TANPA MIGRATION** (`travel_rfps.rfp_date` selalu terisi dan `NOT NULL`). | **BELUM SIAP** (kolom `due_date` / `payment_terms` tidak ada di database). |
| **Bucket Aging yang Relevan** | • `0–7 Hari` (atau `0–30 Hari`)<br>• `8–14 Hari` / `1–30 Hari`<br>• `31–60 Hari`<br>• `61–90 Hari`<br>• `> 90 Hari` | • `Current / Belum Jatuh Tempo` ($\le 0$ hari)<br>• `Overdue 1–30 Hari`<br>• `Overdue 31–60 Hari`<br>• `Overdue 61–90 Hari`<br>• `Overdue > 90 Hari` |
| **Risiko & Keterbatasan** | Tidak membedakan apakah vendor memiliki TOP 14 hari atau 30 hari, tetapi langsung memberikan visibilitas akurat berapa lama RFP belum dilunasi sejak dibuat. | Jika dipaksakan tanpa kolom `due_date`, sistem harus mengasumsikan angka TOP statis (misal `rfp_date + 14 hari`), yang berisiko salah jika tiap vendor memiliki kontrak TOP berbeda. |

### C. Rekomendasi Arsitektur Aging
1. **Tanpa Perubahan Database (Non-Destructive / Zero Migration):** Gunakan **Pendekatan A (RFP / Invoice Age dari `rfp_date`)** dengan bucket standar:
   - `0–30 Hari` (atau dipisah `0–14 Hari` dan `15–30 Hari`)
   - `31–60 Hari`
   - `61–90 Hari`
   - `> 90 Hari`
2. **Jika Bisnis Menginginkan Overdue Aging & Due Date:** Diperlukan keputusan bisnis untuk:
   - **Opsi 1 (Tanpa Migration):** Menetapkan konfigurasi default Term of Payment di `config/travel.php` (misal `default_payment_term_days = 14` atau `30`), sehingga `Calculated Due Date = rfp_date + N days`.
   - **Opsi 2 (Dengan Migration Tambahan):** Menambahkan kolom `due_date` pada `travel_rfps` atau `payment_term_days` pada `vendors` / `vendor_credit_limits`.

---

## 7. EMAIL ARCHITECTURE INVESTIGATION

Berdasarkan pemeriksaan [`MicrosoftGraphMailService.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php), [`SendTravelInquiryEmailJob.php`](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SendTravelInquiryEmailJob.php), [`AppServiceProvider.php`](file:///c:/Users/it/Documents/projects/eims/app/Providers/AppServiceProvider.php), [`config/mail.php`](file:///c:/Users/it/Documents/projects/eims/config/mail.php), [`config/queue.php`](file:///c:/Users/it/Documents/projects/eims/config/queue.php), dan [`routes/console.php`](file:///c:/Users/it/Documents/projects/eims/routes/console.php):

1. **Bagaimana Email Dikirim Saat Ini?**
   - **Modul HR (Leave & SPD Report):** Menggunakan Laravel `Notification` (`LeaveSubmittedNotification`, `SpdReportNotification`, dll.) yang mengimplementasikan `ShouldQueue` dan mengirim via `Mail::default` (`MAIL_MAILER`, yang dapat dikonfigurasi ke `graph`, `smtp`, atau `log`).
   - **Modul Travel Booking (Inquiry, Revision, Final Confirmation, Inbound Thread Notification):** Menggunakan service khusus [`MicrosoftGraphMailService`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php) yang memanggil REST endpoint Microsoft Graph (`https://graph.microsoft.com/v1.0/users/{senderMailbox}/messages` dan `/sendMail`) menggunakan token OAuth 2.0 `client_credentials`.
2. **Apakah Email Menggunakan Microsoft Graph?**
   - **Ya.** Konfigurasi kredensial berada di `config/services.php` (`services.microsoft_graph.tenant_id`, `client_id`, `client_secret` dari env `MAIL_TENANT_ID`, `MAIL_CLIENT_ID`, `MAIL_CLIENT_SECRET`).
   - Mailbox pengirim operasional Travel yang di-hardcode sebagai default di `MicrosoftGraphMailService` adalah:
     - `HO_OPERATIONAL_MAILBOX = 'mia@rapidinfrastruktur.com'` (dapat di-override melalui `config('services.travel.ho_mailbox')`).
     - `STATIC_CC_MAILBOX = 'iwan.krisnawan@rapidinfrastruktur.com'`.
3. **Apakah Pengiriman Dilakukan Melalui Queue & Apakah Ada Retry?**
   - Untuk Travel Inquiry, pengiriman dibungkus dalam [`SendTravelInquiryEmailJob`](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SendTravelInquiryEmailJob.php) (`implements ShouldQueue`) dengan:
     - `$tries = 3`
     - `$backoff = [15, 60, 180]` (detik)
     - Sanitasi pesan error (`sanitizeErrorMessage()`) agar token/secret tidak pernah bocor ke database atau log.
   - Sedangkan `sendRevision()` dan `sendFinalBookingConfirmation()` saat ini dipanggil secara sinkron dari controller di dalam blok `try/catch`.
   - Default koneksi queue di `config/queue.php` adalah `database` (tabel `jobs` dan `failed_jobs`).
4. **Apakah Ada Pencatatan Email Berhasil/Gagal & Pencegahan Email Ganda (Idempotency)?**
   - Pada `TravelInquiry` dan `TravelBooking`, sistem menerapkan **3 lapis pencegahan duplikasi**:
     1. Pemeriksaan status & record di tabel `vendor_email_messages` (`direction = 'outbound'`).
     2. **Draft-to-Send Persistence**: Menyimpan `graph_message_id` draft ke database sebelum memanggil endpoint `/send`.
     3. **Exchange Sent Items Reconciliation**: Jika retry terjadi karena network timeout, sistem memeriksa folder `sentitems` di Microsoft Graph untuk memastikan email yang sama belum terkirim sebelum membuat draft baru.
   - **NAMUN untuk `TravelRfp` / Vendor Outstanding:**
     - Tabel `travel_rfps` **belum memiliki** kolom tracking email (seperti `last_reminder_sent_at`, `reminder_count`, `graph_message_id`).
     - Tabel `vendor_email_messages` **tidak dapat digunakan** untuk RFP karena kolom `travel_inquiry_id` bersifat `NOT NULL` (`constrained('travel_inquiries')`).
5. **Apakah Scheduler Sudah Digunakan?**
   - Di [`routes/console.php`](file:///c:/Users/it/Documents/projects/eims/routes/console.php) (L12–15), baru ada **1 scheduled command**:
     ```php
     Schedule::command('travel:poll-inbound')
         ->everyFiveMinutes()
         ->withoutOverlapping()
         ->runInBackground();
     ```
   - Belum ada scheduled command untuk pengingat pembayaran atau laporan outstanding berkala.
6. **Siapa Penerima Email yang Valid & Dapat Dipercaya (Internal vs Vendor)?**
   - **Data Email Internal (Finance / GA HO / BOD):** Setiap user internal berelasi ke `employees.email` dan `users.email`. Untuk pengingat pembayaran tagihan yang belum dibayar (*"Invoice vendor X belum dibayar oleh Finance"*), penerima bisnis yang paling logis adalah **Tim Finance internal** (dan opsional CC ke **GA HO** sebagai pembuat RFP).
   - **Data Email Vendor (`vendors.email` & `vendor_category_contacts`):**
     - Kolom `vendors.email` bersifat `nullable` di database.
     - Tabel `vendor_category_contacts` hanya memetakan PIC pemesanan tiket/hotel (`flight`, `hotel`, `ground_transport`, `other`), **bukan PIC Finance/Billing vendor**.
     - Mengirim email otomatis tentang *"Outstanding yang belum kami bayar"* ke email reservasi tiket vendor berisiko salah sasaran dan tidak lazim secara bisnis (biasanya pengingat jatuh tempo utang dikirim ke **Finance Internal**, sedangkan email ke **Vendor** hanya dikirim saat tagihan **sudah dibayar / Payment Advice / Remittance Advice**).
   - Hal ini wajib dikonfirmasi dalam **Open Business Decisions** sebelum fitur email diimplementasikan.

---

## 8. AUTHORIZATION MATRIX

### A. Pemetaan Permission & Role Saat Ini
Berdasarkan [`database/seeders/RolePermissionSeeder.php`](file:///c:/Users/it/Documents/projects/eims/database/seeders/RolePermissionSeeder.php) dan [`app/Policies/Travel/TravelRfpPolicy.php`](file:///c:/Users/it/Documents/projects/eims/app/Policies/Travel/TravelRfpPolicy.php):

| Role | `travel.finance-dashboard-view` | `travel.rfp-monitor` | `travel.rfp-mark-paid` | `travel.vendor-payment-report-view` | `travel.vendor-credit-limit-view` |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Finance** | Ya | Ya | Ya | Ya | Ya |
| **Finance + BOD** (Multi-role) | Ya | Ya | Ya | Ya | Ya |
| **Board of Director** (Murni) | Ya | Tidak | Tidak | Tidak | Tidak |
| **GA HO** | Tidak | Tidak | Tidak | Tidak | Ya |
| **HRD** | Tidak | Tidak | Tidak | Tidak | Ya |
| **System Administrator** | Tidak | Tidak | Tidak | Tidak | Ya (+ `manage`) |
| **HR/GA Site** | Tidak | Tidak | Tidak | Tidak | Tidak |
| **Employee** | Tidak | Tidak | Tidak | Tidak | Tidak |

### B. Rekomendasi Matriks Akses untuk Vendor Outstanding Report
Berbeda dengan *Vendor Payment Report* (riwayat pembayaran masa lalu yang dikhususkan untuk Finance), *Vendor Outstanding Report* berkaitan erat dengan kewajiban yang masih berjalan dan penggunaan plafon kredit. Terdapat **2 opsi kebijakan akses** yang perlu dipilih pengguna:

- **Opsi A (Strict Finance Only — Konsisten dengan Vendor Payment Report):**
  - Hanya role **Finance** (termasuk multi-role **Finance + BOD**) yang dapat melihat laporan, mengekspor XLSX/PDF, dan memicu email reminder.
  - Permission baru yang direkomendasikan: `travel.vendor-outstanding-report-view` (atau policy `TravelRfpPolicy::viewVendorOutstandingReport()`).
- **Opsi B (Finance Full Access + BOD / GA HO Read-Only):**
  - **Finance**: Akses penuh (View, Export XLSX/PDF, Trigger Reminder Email).
  - **GA HO** dan/atau **Board of Director**: Hanya View (atau tetap ditolak `403` jika laporan ini murni laporan operasional Finance).

*Catatan: Sesuai aturan investigasi, belum ada permission atau policy yang diubah pada tahap ini.*

---

## 9. UI & NAVIGATION MAPPING

Berdasarkan pemeriksaan [`resources/views/layouts/app.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/layouts/app.blade.php) (L827–930) dan [`resources/views/travel/finance/reports/vendor_payments.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_payments.blade.php):

1. **Struktur Menu Sidebar Travel Management Saat Ini untuk Finance:**
   - `Monitoring RFP & Invoice` (`/travel/finance/rfps`, icon `bi-cash-coin`)
   - `Vendor Payment Report` (`/travel/finance/payment-report`, icon `bi-file-earmark-spreadsheet`)
   - `Vendor Travel` (`/travel/vendors`, icon `bi-building`)
2. **Penempatan Lokasi Menu & Route Paling Konsisten untuk Phase 5.5.5:**
   - **Route yang Direkomendasikan:**
     - Halaman Utama: `GET /travel/finance/outstanding-report` (`travel.finance.outstanding-report.index`)
     - Export Excel: `GET /travel/finance/outstanding-report/export/excel` (`travel.finance.outstanding-report.export.excel`)
     - Export PDF: `GET /travel/finance/outstanding-report/export/pdf` (`travel.finance.outstanding-report.export.pdf`)
   - **Posisi di Sidebar:** Tepat di bawah `Vendor Payment Report` di dalam grup `Travel Management`, menggunakan icon `bi-exclamation-octagon` atau `bi-hourglass-split`, dengan label **`Vendor Outstanding Report`**.
3. **Referensi Desain UI (`vendor_payments.blade.php`):**
   - Halaman `Vendor Payment Report` (`resources/views/travel/finance/reports/vendor_payments.blade.php`) sangat ideal dijadikan referensi komponen desain (tanpa mengubah halaman tersebut):
     - **Summary Cards di Bagian Atas**:
       1. `Total Outstanding Amount` (`SUM(total_expenses)` untuk `status = 'unpaid'`)
       2. `Total Unpaid RFP` (`COUNT(id)` untuk `status = 'unpaid'`)
       3. `Total Outstanding DPP` (`SUM(total_dpp)` untuk `status = 'unpaid'`)
       4. `Total Outstanding VAT` (`SUM(vat_amount)` untuk `status = 'unpaid'`)
       5. *(Opsional)* `Vendors with Outstanding` (`COUNT(DISTINCT vendor_id)`) atau `Oldest Unpaid RFP Age (Days)`.
     - **Dua Tingkat Tampilan pada Satu Halaman Laporan**:
       1. **Rekapitulasi Outstanding per Vendor (Vendor Summary Table)**: Menampilkan `Vendor Name & Code`, `Credit Limit`, `Used Credit (DPP)`, `Available Credit`, `Jumlah RFP Unpaid`, `Total DPP Unpaid`, `Total VAT Unpaid`, `Total Outstanding (DPP + VAT)`, `Oldest RFP Date / Max Age (Days)`, serta breakdown Aging Bucket.
       2. **Daftar Rincian RFP Unpaid (Detailed Outstanding RFP Table)**: Menampilkan `No.`, `RFP Number`, `RFP Date`, `Age (Days) / Aging Bucket`, `Vendor (Name & Code terpisah)`, `Invoice Number`, `DPP`, `VAT`, `Outstanding Amount (total_expenses)`, `Created By (GA HO)`, dan `Action (Detail / Mark as Paid)`.

---

## 10. BUSINESS PROCESS FLOW

### A. Diagram Alur Proses End-to-End (RFP -> Outstanding -> Payment)

```mermaid
flowchart TD
    A["1. HRD memverifikasi Tiket Booking"] --> B["2. Sistem menerbitkan Travel Order (travel_orders)"]
    B --> C["3. GA HO membuat RFP & unggah Invoice Vendor (travel_rfps: status = 'unpaid')"]
    C --> D["4. Sistem memvalidasi Credit Limit Vendor (Used Credit += total_dpp)"]
    D --> E["5. Tagihan masuk ke Outstanding Payables (Outstanding += total_expenses)"]
    E --> F["6. Finance memonitor di Monitoring RFP & Vendor Outstanding Report"]
    F --> G{"7. Apakah sudah dibayar?"}
    G -- "Belum Dibayar (UNPAID)" --> H["8. Dihitung dalam Aging Outstanding & Trigger Email Notification (Jika Disetujui)"]
    H --> F
    G -- "Sudah Dibayar" --> I["9. Finance klik 'Mark as Paid' (status = 'paid', paid_at = now(), paid_by = user_id)"]
    I --> J["10. Sistem mencatat TravelRfpStatusHistory"]
    J --> K["11. Tagihan keluar dari Outstanding Report & Plafon Vendor (Available Credit) pulih otomatis"]
    K --> L["12. Transaksi masuk ke Vendor Payment Report (PAID)"]
```

### B. Pemetaan Aktor & Titik Proses

| Tahap | Aktor | Komponen Sistem Saat Ini | Status Dukungan Sistem |
| :--- | :--- | :--- | :---: |
| 1. Pembuatan RFP & Upload Invoice | **GA HO** | `TravelRfpController::store()`, `TravelRfpService::createRfp()` | **SUDAH DIDUKUNG** |
| 2. Penyimpanan Header Invoice & Pajak | **Sistem** | Tabel `travel_rfps` (`total_dpp`, `vat_amount`, `total_expenses`, `status='unpaid'`) | **SUDAH DIDUKUNG** |
| 3. Monitoring & Konfirmasi Pelunasan | **Finance** | `TravelFinanceRfpController::index()`, `markAsPaid()` | **SUDAH DIDUKUNG** |
| 4. Perhitungan KPI Total Outstanding | **Sistem** | `TravelFinanceDashboardService` (`current_outstanding`) | **SUDAH DIDUKUNG** |
| 5. Laporan Outstanding per Vendor & Aging | **Finance** | *Belum tersedia halaman khusus* | **BELUM TERSEDIA (Target Phase 5.5.5)** |
| 6. Export XLSX & PDF Outstanding Report | **Finance** | `SimpleXlsxExporter` & `DomPDF` sudah ada, tinggal diperluas | **BELUM TERSEDIA (Target Phase 5.5.5)** |
| 7. Pengiriman Email Notification / Reminder | **Finance / Scheduler** | `MicrosoftGraphMailService` / Laravel Notification ada, namun belum ada service/log khusus Outstanding RFP | **BELUM TERSEDIA (Target Phase 5.5.5)** |

---

## 11. GAP ANALYSIS

| Area | Fitur / Data yang Sudah Tersedia | Fitur / Data yang Belum Tersedia (Gap) |
| :--- | :--- | :--- |
| **Database & Model** | • `travel_rfps` (`rfp_number`, `rfp_date`, `invoice_number`, `total_dpp`, `vat_amount`, `total_expenses`, `status`, `vendor_id`)<br>• `vendors` (`name`, `code`, `email`, `phone`, `contact_person`, `bank_*`)<br>• `vendor_credit_limits` (`credit_limit`) | • **Tidak ada** kolom `due_date` pada `travel_rfps`.<br>• **Tidak ada** kolom `payment_terms` pada `vendors`.<br>• **Tidak ada** tabel log email khusus RFP/Finance (karena `vendor_email_messages.travel_inquiry_id` bersifat `NOT NULL`). |
| **Reporting Service** | • `VendorPaymentReportService` (khusus histori pembayaran)<br>• `VendorCreditLimitService` (perhitungan limit per vendor) | • Belum ada `VendorOutstandingReportService` yang menggabungkan agregasi `UNPAID` per vendor, perincian RFP `UNPAID`, dan pengelompokan Aging Bucket. |
| **Export XLSX & PDF** | • `SimpleXlsxExporter` (Native OpenXML + RAPID Logo)<br>• `barryvdh/laravel-dompdf` + template PDF berlogo RAPID | • Belum ada method generator worksheet XLSX dan template Blade PDF khusus untuk `Vendor Outstanding Report`. |
| **Email Notification** | • `MicrosoftGraphMailService` & Symfony `microsoft_graph` mailer transport<br>• Queue `database` (`jobs`, `failed_jobs`) | • Belum ada Mailable / Notification / Graph method untuk Outstanding Report.<br>• Belum ada mekanisme cooldown / deduplikasi pengiriman reminder RFP agar tidak mengirim email berulang-ulang di hari yang sama. |

---

## 12. RISK ASSESSMENT

1. **Risiko Salah Sumber Nominal (`total_dpp` vs `total_expenses`) — [HIGH RISK]**:
   - *Penjelasan:* Jika Outstanding Report menjumlahkan `total_dpp` saja, maka laporan utang Finance akan lebih kecil daripada tagihan invoice sebenarnya (karena PPN/`vat_amount` tidak terhitung), dan angkanya akan **berbeda** dengan kartu KPI `Current Outstanding Payables` di Finance Dashboard (`SUM(total_expenses)`).
   - *Mitigasi:* Gunakan `total_expenses` sebagai nilai utama **Outstanding Amount**, serta tampilkan `total_dpp` dan `vat_amount` di kolom pendamping.
2. **Risiko Double Counting Akibat JOIN ke `travel_rfp_orders` / `travel_orders` — [HIGH RISK]**:
   - *Penjelasan:* Satu RFP dapat menaungi banyak Travel Order. Melakukan `JOIN` ke detail order saat menghitung `SUM(travel_rfps.total_expenses)` akan melipatgandakan nilai utang.
   - *Mitigasi:* Seluruh agregasi header RFP dan agregasi per vendor wajib dilakukan langsung pada tabel `travel_rfps` (`WHERE status = 'unpaid'`). Jika perlu menampilkan jumlah Travel Order per RFP, gunakan `withCount('travelOrders')` atau eager loading `with('travelOrders')`.
3. **Risiko Salah Penerima Email (Internal Finance vs External Vendor) — [CRITICAL RISK]**:
   - *Penjelasan:* Mengirim email pengingat tagihan belum dibayar ke alamat email eksternal vendor (`vendors.email` atau `vendor_category_contacts.email_to` yang berisi PIC tiket) dapat menimbulkan kebingungan komersial dengan rekanan, atau gagal terkirim karena `vendors.email` bersifat `nullable`.
   - *Mitigasi:* Pastikan terlebih dahulu dalam keputusan bisnis apakah Email Notification ditujukan kepada **Internal Finance (dan/atau GA HO)** sebagai pengingat pembayaran internal, atau kepada **Vendor**, dan pastikan ada fitur **Manual Trigger dengan Preview Penerima** sebelum mengaktifkan pengiriman otomatis via Scheduler.
4. **Risiko Email Ganda (Duplicate Notification Spam) — [HIGH RISK]**:
   - *Penjelasan:* Tanpa pencatatan waktu pengiriman terakhir (atau cache lock / log database), tombol kirim email atau scheduler harian dapat mengirim email yang sama berkali-kali.
   - *Mitigasi:* Gunakan idempotency guard (misal Cache lock / database log per tanggal & vendor/RFP) dan batasi pengiriman.
5. **Risiko Ketergantungan Kredensial Email Production — [MEDIUM RISK]**:
   - *Penjelasan:* Pengiriman melalui Microsoft Graph bergantung pada izin aplikasi Azure AD (`Mail.Send`) untuk mailbox pengirim. Saat ini mailbox yang terdaftar di kode adalah `mia@rapidinfrastruktur.com` (HR/GA HO). Jika Finance menggunakan mailbox berbeda yang belum diberi izin di Exchange/Azure AD, pengiriman Graph akan ditolak (`403 ErrorAccessDenied`).
   - *Mitigasi:* Gunakan mailbox pengirim yang sudah terverifikasi di Azure AD (`config('services.travel.ho_mailbox')` atau `MAIL_FROM_ADDRESS`) dan bungkus dalam `try/catch` yang aman agar kegagalan email tidak pernah memutus transaksi web.

---

## 13. RECOMMENDED IMPLEMENTATION PLAN (STAGED & LOW-RISK)

Agar implementasi terkendali dan bebas regresi, disarankan membagi Phase 5.5.5 ke dalam tahapan terpisah:

- **Stage A — Backend Service & Authorization (`VendorOutstandingReportService`)**:
  - Membuat service read-only untuk menghitung summary kartu `UNPAID`, rekapitulasi outstanding per vendor (termasuk integrasi informasi Credit Limit & rekening bank vendor), daftar detail RFP `UNPAID`, serta perhitungan **Invoice/RFP Age (Days)** dan **Aging Buckets** (`0–30`, `31–60`, `61–90`, `> 90` hari dari `rfp_date`).
  - Menambahkan permission `travel.vendor-outstanding-report-view` dan policy method sesuai matriks akses yang disetujui.
- **Stage B — Vendor Outstanding Report UI & Sidebar Navigation**:
  - Membuat halaman `/travel/finance/outstanding-report` dengan 4 Summary Cards, Filter Panel (Vendor, Aging Bucket, RFP Date Range, Search), Tabel Rekapitulasi per Vendor, dan Tabel Detail RFP Unpaid.
  - Menambahkan menu **Vendor Outstanding Report** pada sidebar Finance.
- **Stage C — Export Excel (`.xlsx`) & PDF dengan Logo Resmi RAPID**:
  - Memperluas `SimpleXlsxExporter` dan membuat template DomPDF A4 Landscape (`vendor_outstanding_pdf.blade.php`) lengkap dengan logo resmi RAPID (`public/images/company-logo.png`) dan sel numerik (`t="n"`).
- **Stage D — Email Notification (Jika Disetujui & Setelah Keputusan Bisnis Ditetapkan)**:
  - Mengimplementasikan pengiriman email pengingat outstanding (manual trigger dengan konfirmasi / scheduled) sesuai keputusan penerima (Internal Finance vs Vendor) beserta pencegahan duplikasi.
- **Stage E — Comprehensive Regression Testing & Final Audit**:
  - Memastikan seluruh test suite (`VendorOutstandingReportTest`, `VendorPaymentReportTest`, `FinanceRfpMonitoringTest`, `MainDashboardFinanceIntegrationTest`, dll.) lulus 100%.

---

## 14. OPEN BUSINESS DECISIONS (PERLU KEPUTUSAN PENGGUNA)

Sebelum masuk ke tahap desain teknis dan implementasi Phase 5.5.5, mohon konfirmasi keputusan bisnis untuk 5 poin berikut:

1. **Dasar Perhitungan Aging (Umur Tagihan)**:
   - Karena database saat ini **tidak memiliki** kolom `due_date` maupun `payment_terms`, apakah Aging dihitung menggunakan **RFP Age (umur tagihan sejak `rfp_date`)** dengan bucket `0–30 Hari`, `31–60 Hari`, `61–90 Hari`, dan `> 90 Hari` (tanpa mengubah schema database)?
   - Ataukah Anda ingin menambahkan aturan termin jatuh tempo tertentu (misal default TOP 14/30 hari dari `rfp_date`, atau menambah kolom `due_date` baru via migration)?
2. **Struktur Tampilan Halaman Vendor Outstanding Report (`/travel/finance/outstanding-report`)**:
   - Apakah halaman laporan menampilkan **Rekapitulasi Outstanding per Vendor** (total RFP unpaid per vendor + total DPP/VAT/Outstanding + info Credit Limit/Bank) **sekaligus Tabel Rincian RFP Unpaid** di bawahnya?
3. **Hak Akses (Authorization Matrix)**:
   - Apakah halaman **Vendor Outstanding Report** (beserta Export XLSX & PDF) dikhususkan **HANYA untuk role `Finance` (termasuk multi-role `Finance + BOD`)** sama seperti *Vendor Payment Report*? Ataukah role lain (seperti `BOD` murni atau `GA HO`) diperbolehkan melihat dalam mode read-only?
4. **Cakupan & Tujuan Email Notification**:
   - Siapakah penerima Email Notification Outstanding ini?
     - **Opsi 1 (Internal Reminder):** Dikirim ke **Tim Finance Internal** (dan opsional CC ke **GA HO**) sebagai pengingat daftar RFP yang masih `UNPAID` / melewati umur tertentu.
     - **Opsi 2 (External / Vendor):** Dikirim ke email vendor (`vendors.email`).
     - **Opsi 3 (Ditunda / Hanya Manual Trigger di UI):** Menyediakan tombol *"Send Outstanding Summary Email"* secara manual di halaman laporan untuk dikirim ke email Finance tanpa background scheduler otomatis.
5. **Perubahan Schema Database**:
   - Apakah Phase 5.5.5 harus tetap mematuhi aturan **Zero Database Migration** (menggunakan tabel yang sudah ada), atau diizinkan membuat migration baru jika diperlukan untuk tracking/log email?
