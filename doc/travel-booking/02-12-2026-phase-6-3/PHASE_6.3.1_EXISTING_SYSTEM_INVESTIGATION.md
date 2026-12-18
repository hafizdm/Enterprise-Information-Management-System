# PHASE 6.3.1 — EXISTING SYSTEM INVESTIGATION REPORT
## Passenger Travel Purpose — EIMS Travel Management

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.1 (Existing System Investigation & Business Mapping)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Mode Kerja:** **STRICTLY READ-ONLY INVESTIGATION** *(0 perubahan kode aplikasi, 0 migration, 0 perubahan database)*  
**Status Akhir:** **INVESTIGATION COMPLETED WITH OPEN QUESTIONS**

---

## 1. Ringkasan Eksekutif

Investigasi menyeluruh telah dilakukan terhadap kode sumber aktual, seluruh 48 file migrasi database, dokumen kebutuhan produk ([PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md)), dokumen blueprint awal (`EIMS_DATABASE_DESIGN_P0.2.md` & `P0.3.md`), modul HR (`Employee`, `LeaveRequest`, `Spd`), modul `Travel Management` (`TravelRequest`, `TravelRequestPassenger`, `TravelInquiry`, `VendorQuotation`, `TravelBooking`, `TravelTicket`, `TravelOrder`, `TravelRfp`, `VendorCreditLimit`), serta mesin notifikasi Phase 6.1–6.2.

**Temuan Utama berbasis Bukti Kode Aktual:**
1. **Belum Ada Field Terstruktur `Travel Purpose` di Database Aktual:**
   - Pada dokumen awal [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L91-L94) (Keputusan Bisnis `D-02`, baris 92, 200, dan 260), sempat disebutkan 4 kategori perjalanan pada *Project Travel Request*: `Rotation On`, `Rotation Off`, `Mobilization`, dan `Demobilization` (tanpa menyebutkan `Visit On` maupun `Visit Off`, dan tanpa definisi bisnis rinci).
   - Pada rancangan pra-implementasi [EIMS_DATABASE_DESIGN_P0.3.md](file:///c:/Users/it/Documents/projects/eims/EIMS_DATABASE_DESIGN_P0.3.md#L211), kolom `travel_requests.travel_category` sempat dirancang sebagai `ENUM('spd', 'rotation_on', 'rotation_off', 'mobilization', 'demobilization')`.
   - **Namun pada implementasi aktual** ([2026_11_10_000003_create_travel_requests_and_passengers_tables.php](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_10_000003_create_travel_requests_and_passengers_tables.php#L20)), kolom `travel_requests.travel_category` diimplementasikan sebagai **`ENUM('domestic', 'international')`** (cakupan geografis perjalanan, menyerupai `spds.travel_type`). Akibatnya, keenam kategori tujuan perjalanan (`ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF`) **sama sekali belum tersedia** di tabel mana pun saat ini.
2. **Struktur Aktual `TravelRequestPassenger` Bersifat *Per-Request & Per-Service-Row*:**
   - Penumpang disimpan pada tabel tersendiri `travel_request_passengers` ([TravelRequestPassenger.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelRequestPassenger.php)), **bukan** tabel master global, dengan `employee_id` bersifat `NULLABLE` sehingga mendukung penuh karyawan internal maupun tamu eksternal/non-employee (konsultan, kontraktor, tamu).
   - **Temuan Arsitektural Kritis:** Dalam satu `TravelRequest`, **1 orang yang membutuhkan lebih dari 1 jenis layanan (misal Pesawat + Hotel) direpresentasikan sebagai 2 baris terpisah** di `travel_request_passengers` (1 baris `ticket_booking_plan = 'pp'/'one_way'` dan 1 baris `ticket_booking_plan = 'hotel'`), baik pada jalur *Project Travel* ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L555-L599)) maupun jalur *SPD Sync* ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L675-L776)).
3. **Satu `TravelRequest` Dapat Berisi Banyak Penumpang dengan Konteks Berbeda:**
   - Jalur *Project Travel* mendukung multi-penumpang dengan rute, tanggal, dan rencana tiket (`PP` / `One Way`) mandiri per baris ([create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/create.blade.php#L75-L290)).
   - Jalur *SPD* mendukung penggabungan beberapa SPD (*Merge SPDs*) lintas karyawan, lintas proyek, lintas rute, dan lintas rencana tiket ke dalam satu `TravelRequest` melalui tabel pivot `travel_request_spds` ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L97-L252)).
4. **Isolasi Penuh Perhitungan Finance & Credit Limit:**
   - Perhitungan *Reserved Credit*, *Used Credit*, `TravelOrder`, `TravelRfp`, *Vendor Outstanding Report*, dan *Vendor Payment Report* bekerja murni berdasarkan nominal layanan (`actual_cost`) dan tagihan (`total_dpp`, `vat_amount`, `total_expenses`), sehingga penambahan klasifikasi *Passenger Travel Purpose* tidak akan mengubah angka finansial selama invarian perhitungan dipertahankan.

---

## 2. Investigasi Area A — Passenger dan Employee

### 2.1 Model `TravelRequestPassenger` vs `Employee`
- **Model `Employee`:** [employee.php](file:///c:/Users/it/Documents/projects/eims/app/Models/employee.php) *(nama file huruf kecil di disk, class `App\Models\Employee`)* menyimpan data master SDM internal PT RII (`nik`, `full_name`, `email`, `phone_number`, `nik_ktp`, `gender`, `division_id`, `position_id`, `project_id`, `cost_level_id`, `report_to`, `spd_limit`, `total_annual_leave`, `SoftDeletes`).
- **Model `TravelRequestPassenger`:** [TravelRequestPassenger.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelRequestPassenger.php) merupakan **tabel transaksional tersendiri** (`travel_request_passengers`), bukan sekadar pivot atau view dari `employees`.
- **Relasi pada `TravelRequestPassenger`:**
  - `travelRequest()` → `BelongsTo(TravelRequest::class, 'travel_request_id')` (`NOT NULL`, `cascadeOnDelete`).
  - `employee()` → `BelongsTo(Employee::class, 'employee_id')` (`NULLABLE`, `nullOnDelete`).
  - `spd()` → `BelongsTo(Spd::class, 'spd_id')` (`NULLABLE`, `nullOnDelete`).
  - `project()` → `BelongsTo(Project::class, 'project_id')` (`NULLABLE`, `nullOnDelete`).
  - `quotationServices()` → `BelongsToMany(VendorQuotationService::class, 'vendor_quotation_service_passengers')`.
  - `bookingServices()` → `BelongsToMany(TravelBookingService::class, 'travel_booking_service_passengers')`.

### 2.2 Dukungan External Guest / Non-Employee
- **Project Travel (`source_type = 'project'`):** Mendukung penuh tamu eksternal/non-employee sesuai `PRD.md` Keputusan `D-07`. Kolom `employee_id` bernilai `NULL` apabila penumpang bukan karyawan EIMS. Bahkan pada UI pembuatan *Project Travel* saat ini ([resources/views/travel/requests/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/create.blade.php#L108-L139)), seluruh identitas peserta (`passenger_name`, `id_card_type`, `id_card_number`, `gender`, `phone_number`, `specific_needs`) diisi secara manual tanpa dropdown `employee_id` di form UI (meskipun backend [TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php#L184) dan [TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L273) sudah mendukung `passengers.*.employee_id` opsional).
- **SPD Travel (`source_type = 'spd'`):** Tidak mendukung external guest karena `spds.employee_id` bersifat `NOT NULL` (`restrictOnDelete` ke `employees.id`). Setiap penumpang hasil sinkronisasi SPD selalu terikat ke `employee_id` dan `spd_id`.

---

## 3. Investigasi Area B — SPD (Surat Perjalanan Dinas)

1. **Model & Tabel:** [Spd.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Spd.php) pada tabel `spds`. Memiliki kolom `purpose` bertipe `TEXT NOT NULL` ([2026_10_02_031315_create_spds_table.php](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_10_02_031315_create_spds_table.php#L90)) yang menampung **narasi kalimat bebas** maksud perjalanan dinas, bukan kode kategori terstruktur.
2. **Pembuatan & Pengajuan SPD:** Dilakukan melalui [SpdController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdController.php#L75-L497) (`store()`). Memvalidasi `employee_id`, `project_id`, `travel_type` (`domestic`/`international`), `from`, `destination`, `date_departure`, `date_return`, `transportation` (`car`/`plane`/`ship`/`other`), `preferred_airline`, `preferred_hotel`, `ticket_booking_plan` (`pp`/`one_way`), `advance_payment`, `purpose` (string bebas), memotong kuota `employee->spd_limit` sebesar `1`, menetapkan status awal `pending_manager`, dan mengirim `SpdApprovalResultNotification` ke Manager.
3. **Alur Approval 2 Tahap:** Dilakukan melalui [SpdApprovalController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php):
   - Tahap 1 (`pending_manager` → `pending_document`): Disetujui oleh `spd->manager_id`.
   - Tahap 2 (`pending_document` → `approved`): Disetujui oleh Cost Control proyek (`spd->approval_document_id` dari `projects.approval_employee_id`).
   - Saat ini `SpdController` **tidak memiliki fitur `edit`/`update`** setelah SPD dibuat (hanya `index`, `create`, `store`, `show`, `pdf`, dan `destroy` khusus saat masih `pending_manager`).
4. **Sinkronisasi Otomatis SPD → Travel Request & Passenger:**
   - Saat status SPD berubah menjadi `approved`, [SpdObserver.php](file:///c:/Users/it/Documents/projects/eims/app/Observers/SpdObserver.php#L14-L33) men-dispatch `SyncApprovedSpdToTravelJob` pasca-commit.
   - `TravelRequestService::syncFromApprovedSpd()` membuat 1 `TravelRequest` (`source_type = 'spd'`, `is_auto_synced = true`, `notes = "Auto-synced from SPD #{$spd->spd_number}. Purpose: {$spd->purpose}"`), menautkan pivot `travel_request_spds`, dan memanggil `syncPassengerFromEmployee()`.
5. **Pengaruh Pembacaan Ulang SPD terhadap Passenger Tersinkronisasi:**
   - Setiap kali halaman `TravelRequestController::show()` dibuka untuk `source_type === 'spd'` ([TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php#L420-L422)), sistem memanggil `syncPassengersForRequest()` → `syncPassengerFromEmployee()`, yang meng-update `origin`, `destination`, `departure_date`, `return_date`, `ticket_booking_plan`, `preferred_airline`, dan `preferred_hotel` dari record `Spd`, sambil mempertahankan `id_card_number`, `phone_number`, dan `gender` apabila sudah terisi.

---

## 4. Investigasi Area C — Travel Request

1. **Dual-Track Architecture (`travel_requests`):**
   - `source_type = 'spd'`: Berasal dari auto-sync 1 SPD (`is_auto_synced = true`) atau hasil penggabungan manual beberapa SPD Approved oleh HR/GA HO (`mergeApprovedSpds()`, `is_auto_synced = false`).
   - `source_type = 'project'`: Dibuat langsung oleh `HR/GA Site` (`travel.site-request`) atau `HRD` (`travel.manage`) melalui `TravelRequestController::create()` / `store()`.
2. **Mekanisme Penambahan, Pengubahan, dan Penghapusan Passenger Aktual:**
   - **Penambahan:** Dilakukan secara dinamis (multi-row JavaScript) hanya pada saat pembuatan `Project Travel Request` (`store()`), atau otomatis saat `syncFromApprovedSpd()` / `mergeApprovedSpds()`.
   - **Pengubahan & Penghapusan Individual Passenger:** **TIDAK TERSEDIA** pada route maupun controller saat ini. Route `travel.requests.*` ([routes/web.php](file:///c:/Users/it/Documents/projects/eims/routes/web.php#L264-L285)) tidak memiliki endpoint `edit` atau `update` untuk `TravelRequest` maupun `TravelRequestPassenger`. Bahkan fitur `requestRevision()` hanya menambahkan catatan revisi ke kolom `notes` dan mengirim notifikasi ke pemohon tanpa menyediakan form edit penumpang! Satu-satunya mutasi kolom penumpang pasca-create adalah pengisian otomatis `return_date` ketika HR/GA HO membuat *Return Booking* untuk penumpang *One Way* ([TravelBookingController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelBookingController.php#L724-L727)).
   - **Penghapusan Request (`destroy`):** Hanya diizinkan apabila `status === 'pending'` dan belum memiliki `TravelInquiry`, `TravelBooking`, maupun `TravelOrder` ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L786-L850)).
3. **Otorisasi (`TravelRequestPolicy`):**
   - [TravelRequestPolicy.php](file:///c:/Users/it/Documents/projects/eims/app/Policies/Travel/TravelRequestPolicy.php) membatasi `HR/GA Site` hanya dapat membuat dan melihat `TravelRequest` bertipe `project` buatannya sendiri (tidak pernah bisa melihat `source_type = 'spd'`). `HRD` (`travel.manage`) mengelola seluruh antrean, `mergeSpds`, `approve`, `requestRevision`, dan `cancel`.

---

## 5. Investigasi Area D — Travel Booking & Credit Limit

1. **Struktur & Relasi ke Passenger:**
   - `TravelBooking` ([TravelBooking.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelBooking.php)) terhubung ke `TravelRequest` (`travel_request_id`) dan dipisahkan per kategori layanan (`flight`, `hotel`, `ground_transport`, `other`).
   - Detail item layanan disimpan pada `TravelBookingService` (`travel_booking_services`) yang terhubung ke `TravelRequestPassenger` melalui tabel pivot **`travel_booking_service_passengers`** (`cascadeOnDelete`).
   - Layanan bersifat **individual** (`flight`, `train`, `bus`, `ferry` — 1 penumpang per baris service) atau **bersama/shared** (`hotel`, `car_rental`, `other` — banyak penumpang dalam 1 baris service).
   - `TravelTicket` (`travel_tickets`) menyimpan berkas e-ticket/voucher privat dengan FK opsional `travel_request_passenger_id` (`nullOnDelete`) dan `travel_booking_service_id`.
2. **Siklus Hidup Booking, Pembatalan & Penguncian:**
   - Booking dibuat melalui pemilihan paket kuotasi vendor (`VendorQuotationController`), *Manual Booking* (`storeManualBooking`), atau *Return Booking* (`storeReturnBooking`) dengan status awal `confirmed`.
   - Selama belum memiliki tiket terverifikasi atau `TravelOrder` (`!$booking->hasVerifiedTicketsOrOrders()`), HR/GA HO masih dapat mengedit layanan/penumpang pada booking (`TravelBookingController::update()`) atau membatalkan booking (`TravelBookingController::cancel()`).
   - Begitu tiket diverifikasi (`verifyTicket` / `issueTicket`), `TravelOrderService::createOrUpdateFromVerifiedTicket()` menerbitkan dokumen resmi `TravelOrder` (`ORD-YYYYMM-XXXX`), dan booking terkunci dari pembatalan/pengeditan biasa.
3. **Mekanisme Pelepasan Reserved Credit Vendor:**
   - Berdasarkan [VendorCreditLimitService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/VendorCreditLimitService.php#L32-L61), *Reserved Credit* dihitung secara *real-time* (tanpa kolom saldo statis yang rawan selisih) dari `SUM(travel_booking_services.actual_cost)` untuk booking berstatus aktif (`confirmed`, `partially_issued`, `ticket_issued`, `verified`, `completed`) yang belum masuk ke `TravelRfp` aktif. Saat booking atau `TravelRequest` dibatalkan (`status = 'cancelled'`), *Reserved Credit* otomatis terlepas seketika dalam transaksi ber-lock `Vendor::lockForUpdate()`.

---

## 6. Investigasi Area E — Finance (Travel Order, RFP, Outstanding & Payment)

1. **Rantai Data Menuju Finance:**
   `TravelRequest` → `TravelBooking` → `TravelBookingService` (+ pivot `travel_booking_service_passengers`) → `TravelTicket` (`is_verified = true`) → `TravelOrder` (`amount`, `cost_center` dari `projects.cost_center`) → `TravelRfpOrder` (`dpp_amount`) → `TravelRfp` (`total_dpp`, `vat_rate`, `vat_amount`, `total_expenses`, `status = unpaid/paid/cancelled`).
2. **Keterkaitan Passenger dengan Perhitungan Finance:**
   - Pada `TravelBookingController::storeManualBooking()` (baris 1013), jumlah penumpang (`count($passenger_ids)`) hanya dipakai saat mengalikan harga satuan ke dalam `TravelBookingService.actual_cost` untuk layanan individual (1 baris service per 1 penumpang).
   - Setelah `TravelBookingService` tersimpan, seluruh perhitungan hilir (`TravelOrder.amount`, `TravelRfpOrder.dpp_amount`, `TravelRfp.total_dpp`, PPN `TravelTaxConfigService`, *Reserved Credit*, *Used Credit*, *Vendor Outstanding Report*, dan *Vendor Payment Report*) **sama sekali tidak membaca atribut kategori/tujuan perjalanan penumpang**.
3. **Invarian Data Finance yang TIDAK BOLEH Berubah Akibat Penambahan Travel Purpose:**
   - Rumus *Reserved Credit*, *Used Credit*, dan *Available Credit* pada `VendorCreditLimitService`.
   - Penomoran dan nilai `amount` / `cost_center` pada `TravelOrder`.
   - Perhitungan `total_dpp`, `vat_amount`, dan `total_expenses` pada `TravelRfp`.
   - Query agregasi header anti-*double-counting* pada `VendorOutstandingReportService` dan `VendorPaymentReportService`.

---

## 7. Investigasi Area F — UI, Filter, Export, dan Laporan

Daftar halaman, email, dan laporan aktual yang menampilkan data `Passenger` / `TravelRequest` beserta identifikasi potensi penempatan **Travel Purpose**:

| Area / File View & Service | Kondisi Saat Ini | Potensi Kebutuhan Penambahan Travel Purpose |
|---|---|---|
| **Form Create Project Travel**<br>[resources/views/travel/requests/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/create.blade.php) | Menampilkan `travel_category` (`Domestik`/`Internasional`) di header dan kartu peserta manual per layanan (`passenger_name`, `id_card_type`, `id_card_number`, `gender`, `phone_number`, `specific_needs`, `service_type`, rute/jadwal). | **UTAMA (Wajib):** Input dropdown `Travel Purpose` per peserta (serta opsi default di header form untuk mempercepat pengisian seragam). |
| **Form Create & Detail SPD**<br>[resources/views/hr/spds/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/create.blade.php), [show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/show.blade.php), [pdf.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/pdf.blade.php) | Hanya memiliki textarea bebas `purpose` dan `travel_type` (`domestic`/`international`). | **BERGANTUNG KEPUTUSAN USER:** Apakah SPD juga memilih salah satu dari 6 Travel Purpose atau tetap khusus perjalanan dinas/SPD? |
| **Antrean Travel Request (Index)**<br>[resources/views/travel/requests/index.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/index.blade.php) | Filter: `status`, `source_type`, `project_id`, `search`. Tabel menampilkan `No. Permintaan`, `Project`, `Requestor`, `Jenis Pengajuan`, `Penumpang`, `Layanan`, `Status`. | **TINGGI:** Filter dropdown `Travel Purpose` & badge ringkasan tujuan perjalanan pada kolom `Jenis Pengajuan` / `Penumpang`. |
| **Detail Travel Request**<br>[resources/views/travel/requests/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/show.blade.php) | Menampilkan tabel `Daftar Penumpang Pesawat/Transportasi` dan `Daftar Tamu Hotel`, serta modal *Manual Booking* & *Return Booking*. | **UTAMA (Wajib):** Kolom badge `Travel Purpose` pada tabel penumpang (dan kontrol koreksi bagi HR/GA HO sebelum terkunci bila diizinkan). |
| **Inquiry & Quotation Internal UI**<br>[inquiries/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/inquiries/create.blade.php), [inquiries/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/inquiries/show.blade.php), [quotations/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/quotations/create.blade.php), [quotations/review.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/quotations/review.blade.php) | Menampilkan daftar peserta yang dicakup layanan agar HR/GA HO & Site tahu konteks tiket (`PP`/`One Way`). | **SEDANG (Direkomendasikan):** Badge read-only `Travel Purpose` di samping nama peserta untuk membantu verifikasi kelayakan `One Way` vs `PP`. |
| **Detail Travel Booking**<br>[resources/views/travel/bookings/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/bookings/show.blade.php) | Menampilkan rincian layanan, nama penumpang terhubung, dan daftar tiket. | **SEDANG:** Badge read-only `Travel Purpose` pada daftar penumpang internal. |
| **Register & Detail Travel Order**<br>[resources/views/travel/orders/index.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/orders/index.blade.php), [show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/orders/show.blade.php) | Kolom `Passenger / Employee` menampilkan nama penumpang dari `bookingService.passengers`. | **OPSIONAL (Konfirmasi User):** Badge kecil atau filter analitik biaya per `Travel Purpose` bila dibutuhkan Management/Finance. |
| **Detail RFP & Laporan Finance (VOR / Payment Report / XLSX / PDF)**<br>[rfps/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/rfps/show.blade.php), [finance/rfps/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/rfps/show.blade.php), `VendorOutstandingReportController`, `VendorPaymentReportController` | Berbasis agregasi tagihan vendor (`TravelRfp` & `TravelOrder`). Laporan XLSX/PDF VOR dan Payment Report hanya memuat level header `RFP` & `Vendor` (tidak memuat daftar penumpang). | **RENDAH / TIDAK PERLU DIUBAH:** Laporan utang/pembayaran vendor tidak menampilkan level penumpang; menjaga format VOR/Payment tetap utuh menghindari regresi Finance. |
| **Email Outbound ke Vendor (`mia@rapidinfrastruktur.com`)**<br>[emails/travel/inquiry.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/emails/travel/inquiry.blade.php), [final-booking-confirmation.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/emails/travel/final-booking-confirmation.blade.php) | Mengirim nama sesuai KTP/Paspor, gender, rute, tanggal, dan `specific_needs` ke vendor eksternal. | **TIDAK DIREKOMENDASIKAN TAMPIL:** Status kepegawaian/tujuan internal (`ROTA ON`, `DEMOBILIZATION`, dll.) merupakan informasi internal perusahaan dan tidak relevan bagi agen tiket eksternal. |

---

## 8. Daftar Lengkap File yang Diperiksa (Read-Only)

1. **Dokumen Spesifikasi & Arsitektur:**
   - [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md)
   - [EIMS_DATABASE_DESIGN_P0.2.md](file:///c:/Users/it/Documents/projects/eims/EIMS_DATABASE_DESIGN_P0.2.md)
   - [EIMS_DATABASE_DESIGN_P0.3.md](file:///c:/Users/it/Documents/projects/eims/EIMS_DATABASE_DESIGN_P0.3.md)
   - [EIMS_PRD_REPOSITORY_REVIEW.md](file:///c:/Users/it/Documents/projects/eims/EIMS_PRD_REPOSITORY_REVIEW.md)
   - [EIMS_REPOSITORY_AUDIT.md](file:///c:/Users/it/Documents/projects/eims/EIMS_REPOSITORY_AUDIT.md)
2. **Models (`app/Models/`):**
   - [employee.php](file:///c:/Users/it/Documents/projects/eims/app/Models/employee.php), [User.php](file:///c:/Users/it/Documents/projects/eims/app/Models/User.php), [Project.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Project.php), [Spd.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Spd.php), [SpdReport.php](file:///c:/Users/it/Documents/projects/eims/app/Models/SpdReport.php)
   - [TravelRequest.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelRequest.php), [TravelRequestPassenger.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelRequestPassenger.php), [TravelBooking.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelBooking.php), [TravelBookingService.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelBookingService.php), [TravelTicket.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelTicket.php), [TravelOrder.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelOrder.php)
3. **Controllers, Policies, Jobs & Observers:**
   - [LeaveRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php), [SpdController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdController.php), [SpdApprovalController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php)
   - [TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php), [TravelBookingController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelBookingController.php), [TravelOrderController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelOrderController.php)
   - [TravelRequestPolicy.php](file:///c:/Users/it/Documents/projects/eims/app/Policies/Travel/TravelRequestPolicy.php), [SpdObserver.php](file:///c:/Users/it/Documents/projects/eims/app/Observers/SpdObserver.php), [SyncApprovedSpdToTravelJob.php](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SyncApprovedSpdToTravelJob.php)
4. **Services:**
   - [TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php), [VendorCreditLimitService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/VendorCreditLimitService.php), [TravelOrderService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelOrderService.php), [TravelRfpService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRfpService.php), [VendorOutstandingReportService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/VendorOutstandingReportService.php), [VendorPaymentReportService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/VendorPaymentReportService.php)
   - [TravelRequestNotificationService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/TravelRequestNotificationService.php), [NotificationTypeRegistry.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/NotificationTypeRegistry.php), [SystemActivityLogger.php](file:///c:/Users/it/Documents/projects/eims/app/Services/SystemActivityLogger.php)
5. **Migrations & Views:**
   - Seluruh migrasi relevan (`2026_09_26_143621`, `2026_09_28_045314`, `2026_10_02_031315`, `2026_11_10_000003` s/d `2026_12_01_000029`), [routes/web.php](file:///c:/Users/it/Documents/projects/eims/routes/web.php), serta Blade views pada `resources/views/hr/`, `resources/views/travel/`, dan `resources/views/emails/travel/`.
