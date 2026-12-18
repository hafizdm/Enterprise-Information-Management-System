# PHASE 6.3.1 — BUSINESS PROCESS & TRAVEL PURPOSE MAPPING
## Passenger Travel Purpose — EIMS Travel Management

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.1 (Business Process Mapping & Impact Analysis — Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)

---

## 1. Investigasi Berbasis Bukti atas Enam Kategori Travel Purpose

> [!IMPORTANT]
> Sesuai prinsip ketelitian analisis sistem, **tidak ada definisi bisnis yang dikarang dari nama kategori**. Setiap baris di bawah ini memisahkan fakta yang benar-benar ditemukan pada kode/dokumen repository dari aturan bisnis yang **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**.

### Ringkasan Bukti Dokumen & Kode yang Ditemukan di Repository
1. **[PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L91-L94) (Bagian 4 `D-02` baris 92, Bagian 6.1.B baris 200, Bagian 7 `FR-02` baris 260):** Menyebutkan empat nama kategori pada alur *Project Travel Request* oleh `HR/GA Site`: `Rotation On`, `Rotation Off`, `Mobilization`, dan `Demobilization`, **tanpa** definisi operasional rinci per kategori dan **tanpa** menyebutkan `Visit On` / `Visit Off`.
2. **[EIMS_DATABASE_DESIGN_P0.3.md](file:///c:/Users/it/Documents/projects/eims/EIMS_DATABASE_DESIGN_P0.3.md#L211):** Rancangan awal pra-implementasi sempat mencantumkan `travel_category ENUM('spd', 'rotation_on', 'rotation_off', 'mobilization', 'demobilization')` pada tabel `travel_requests`, namun pada migrasi aktual [2026_11_10_000003_create_travel_requests_and_passengers_tables.php](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_10_000003_create_travel_requests_and_passengers_tables.php#L20) kolom tersebut diimplementasikan menjadi `ENUM('domestic', 'international')`.
3. **[LeaveRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L59) & [resources/views/hr/leave_requests/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/leave_requests/create.blade.php#L66-L71):** Modul Cuti HR memiliki opsi `leave_type = 'site'` (*Site Leave*) dan `'demobilization'` (*Demobilization Leave*), namun saat ini **tidak terhubung** ke `spds`, `travel_requests`, maupun `travel_request_passengers`.
4. **`VISIT ON` dan `VISIT OFF`:** Tidak ditemukan satu kali pun di seluruh file kode, migrasi, test, maupun dokumen Markdown historis di repository.

---

### 3.1 Analisis Kategori 1 — `ROTA ON`

| Aspek | Hasil Investigasi |
|---|---|
| Definisi bisnis | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** *(Catatan fakta dokumen: [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L92) mencantumkan istilah `Rotation On` sebagai salah satu kategori *Project Travel Request*, tetapi tidak mendefinisikan arti operasional, arah rute, maupun syarat cuti site terkait).* |
| Aktor terkait | Berdasarkan [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L199-L203) (`6.1.B`), `HR/GA Site` disebutkan memilih kategori saat membuat *Project Travel Request*; wewenang `HRD` (HR/GA HO) untuk menetapkan/mengubahnya **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**. |
| Kapan ditentukan | Pada rancangan `PRD.md` (`6.1.B`), dipilih saat pembuatan *Project Travel Request*. Di kode aktual ([create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/create.blade.php)), input ini **belum tersedia**. |
| Berlaku untuk | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER** *(apakah khusus karyawan internal proyek atau juga berlaku bagi kontraktor/non-employee pada `travel_request_passengers`)*. |
| Hubungan dengan SPD | **Tidak ada di kode aktual.** Di `EIMS_DATABASE_DESIGN_P0.3.md` baris 211, `'spd'` dan `'rotation_on'` sempat diposisikan terpisah. Apakah SPD dapat memiliki tujuan `ROTA ON` **MEMERLUKAN KONFIRMASI USER**. |
| Hubungan dengan Travel Request | Disebutkan di `PRD.md` (`D-02` & `FR-02`) sebagai kategori pada *Project Travel Request*, namun belum terimplementasi di model/tabel `travel_requests` maupun `travel_request_passengers`. |
| Hubungan dengan Booking | **Tidak ada di kode aktual.** Apakah `ROTA ON` mewajibkan tiket `One Way` atau mengizinkan `PP` / `Hotel` **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**. |
| Pengaruh Finance | **Tidak ada di kode aktual.** `VendorCreditLimitService`, `TravelOrderService`, dan `TravelRfpService` tidak memiliki logika pembeda berdasarkan kategori perjalanan. |
| Validasi | **Belum tersedia** di kode maupun database. |
| Bukti | [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L92) (baris 92, 200, 260 — tertulis `Rotation On`); [EIMS_DATABASE_DESIGN_P0.3.md](file:///c:/Users/it/Documents/projects/eims/EIMS_DATABASE_DESIGN_P0.3.md#L211); [2026_11_10_000003_create_travel_requests_and_passengers_tables.php](file:///c:/Users/it/Documents/projects/eims/database/migrations/2026_11_10_000003_create_travel_requests_and_passengers_tables.php#L20). |

---

### 3.2 Analisis Kategori 2 — `ROTA OFF`

| Aspek | Hasil Investigasi |
|---|---|
| Definisi bisnis | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** *(Catatan fakta dokumen: [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L92) mencantumkan istilah `Rotation Off` tanpa definisi aturan bisnis; modul HR memiliki `leave_type = 'site'` / *Site Leave* pada [LeaveRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L59), namun keterkaitannya belum pernah didefinisikan).* |
| Aktor terkait | Berdasarkan [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L199-L203), `HR/GA Site` saat membuat *Project Travel Request*; peran `HRD` (HR/GA HO) dalam mengubah/mengoreksi **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**. |
| Kapan ditentukan | Disebutkan di `PRD.md` saat pembuatan *Project Travel Request*; **belum diimplementasikan** di kode aktual. |
| Berlaku untuk | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER** *(apakah khusus Employee atau juga non-employee, serta apakah wajib memiliki `Site Leave` yang disetujui atau tidak)*. |
| Hubungan dengan SPD | **Tidak ada di kode aktual.** Apakah SPD dapat dikategorikan `ROTA OFF` **MEMERLUKAN KONFIRMASI USER**. |
| Hubungan dengan Travel Request | Disebutkan di `PRD.md` (`D-02` & `FR-02`) untuk *Project Travel Request*, namun belum tersedia pada tabel `travel_requests` / `travel_request_passengers`. |
| Hubungan dengan Booking | **Tidak ada di kode aktual.** Apakah `ROTA OFF` berhubungan dengan tiket `PP` (pulang-pergi cuti rotasi) atau `One Way` **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**. |
| Pengaruh Finance | **Tidak ada di kode aktual.** |
| Validasi | **Belum tersedia** di kode maupun database. |
| Bukti | [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L92) (baris 92, 200, 260 — tertulis `Rotation Off`); [LeaveRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L59) (`site`). |

---

### 3.3 Analisis Kategori 3 — `MOBILIZATION`

| Aspek | Hasil Investigasi |
|---|---|
| Definisi bisnis | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** *(Catatan fakta dokumen: [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L92) mencantumkan istilah `Mobilization` pada *Project Travel Request*, tetapi tidak memuat definisi formal maupun batasan operasionalnya).* |
| Aktor terkait | Berdasarkan [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L199-L203), `HR/GA Site` saat pengajuan *Project Travel Request*; hak ubah oleh `HRD` **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**. |
| Kapan ditentukan | Disebutkan di `PRD.md` saat pembuatan *Project Travel Request*; **belum tersedia** di kode aktual. |
| Berlaku untuk | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER** *(apakah berlaku bagi karyawan baru/mutasi proyek dan tenaga kontraktor non-employee)*. |
| Hubungan dengan SPD | **Tidak ada di kode aktual.** Apakah perjalanan `MOBILIZATION` pernah diajukan melalui SPD atau selalu melalui *Project Travel Request* **MEMERLUKAN KONFIRMASI USER**. |
| Hubungan dengan Travel Request | Tercantum di `PRD.md` (`D-02`, `FR-02`), belum diimplementasikan di database/aplikasi. |
| Hubungan dengan Booking | **Tidak ada di kode aktual.** Apakah `MOBILIZATION` wajib `One Way` (tanpa tanggal pulang) atau boleh `PP` **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**. |
| Pengaruh Finance | **Tidak ada di kode aktual.** Beban proyek mengikuti `project_id` → `projects.cost_center` pada `TravelOrder`. |
| Validasi | **Belum tersedia** di kode maupun database. |
| Bukti | [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L92) (baris 92, 200, 260); [EIMS_DATABASE_DESIGN_P0.3.md](file:///c:/Users/it/Documents/projects/eims/EIMS_DATABASE_DESIGN_P0.3.md#L211). |

---

### 3.4 Analisis Kategori 4 — `DEMOBILIZATION`

| Aspek | Hasil Investigasi |
|---|---|
| Definisi bisnis | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** *(Catatan fakta kode & dokumen: Tercantum di [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L92) sebagai `Demobilization`, dan modul Cuti HR di [LeaveRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L59) memiliki `leave_type = 'demobilization'` / *Demobilization Leave* pada [create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/leave_requests/create.blade.php#L70-L71), namun definisi bisnisnya di modul Travel belum dirumuskan).* |
| Aktor terkait | Berdasarkan [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L199-L203), `HR/GA Site` saat membuat *Project Travel Request*; kewenangan `HRD` **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**. |
| Kapan ditentukan | Disebutkan di `PRD.md` saat pembuatan *Project Travel Request*; **belum tersedia** di kode modul Travel. |
| Berlaku untuk | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER** *(apakah berlaku bagi Employee maupun kontraktor/non-employee, serta apakah bergantung pada dokumen `Demobilization Leave` atau tidak)*. |
| Hubungan dengan SPD | **Tidak ada di kode aktual.** Konfirmasi penggunaan pada SPD **MEMERLUKAN KONFIRMASI USER**. |
| Hubungan dengan Travel Request | Tercantum di `PRD.md` (`D-02`, `FR-02`), belum diimplementasikan di tabel `travel_requests` / `travel_request_passengers`. |
| Hubungan dengan Booking | **Tidak ada di kode aktual.** Apakah `DEMOBILIZATION` wajib `One Way` **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER**. |
| Pengaruh Finance | **Tidak ada di kode aktual.** |
| Validasi | **Belum tersedia** pada modul Travel (validasi `'in:...,demobilization'` saat ini hanya ada di `LeaveRequestController::store()` untuk pengajuan cuti). |
| Bukti | [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md#L92) (baris 92, 200, 260); [LeaveRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/LeaveRequestController.php#L59); [resources/views/hr/leave_requests/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/leave_requests/create.blade.php#L70-L71). |

---

### 3.5 Analisis Kategori 5 — `VISIT ON`

| Aspek | Hasil Investigasi |
|---|---|
| Definisi bisnis | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** *(Istilah `VISIT ON` sama sekali belum pernah muncul di `PRD.md`, migrasi, kode sumber, maupun dokumentasi fase sebelumnya).* |
| Aktor terkait | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** |
| Kapan ditentukan | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** |
| Berlaku untuk | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER** *(apakah ditujukan untuk kunjungan manajemen/HO, konsultan/tamu eksternal, karyawan SPD, atau keduanya)*. |
| Hubungan dengan SPD | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER** *(perlu kejelasan apakah kunjungan dinas ke site melalui SPD termasuk `VISIT ON` atau khusus Project Travel/tamu)*. |
| Hubungan dengan Travel Request | **Belum ada di kode maupun dokumen.** |
| Hubungan dengan Booking | **Belum ada di kode maupun dokumen.** |
| Pengaruh Finance | **Tidak ada di kode aktual.** |
| Validasi | **Belum tersedia.** |
| Bukti | Hasil pencarian menyeluruh (`Select-String`) pada `app/`, `database/`, `resources/`, `PRD.md`, dan `doc/` menghasilkan **0 kemunculan** untuk `VISIT ON` / `visit_on`. |

---

### 3.6 Analisis Kategori 6 — `VISIT OFF`

| Aspek | Hasil Investigasi |
|---|---|
| Definisi bisnis | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** *(Istilah `VISIT OFF` sama sekali belum pernah muncul di `PRD.md`, migrasi, kode sumber, maupun dokumentasi fase sebelumnya).* |
| Aktor terkait | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** |
| Kapan ditentukan | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** |
| Berlaku untuk | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** |
| Hubungan dengan SPD | **BELUM DITEMUKAN — MEMERLUKAN KONFIRMASI USER.** |
| Hubungan dengan Travel Request | **Belum ada di kode maupun dokumen.** |
| Hubungan dengan Booking | **Belum ada di kode maupun dokumen.** |
| Pengaruh Finance | **Tidak ada di kode aktual.** |
| Validasi | **Belum tersedia.** |
| Bukti | Hasil pencarian menyeluruh (`Select-String`) pada `app/`, `database/`, `resources/`, `PRD.md`, dan `doc/` menghasilkan **0 kemunculan** untuk `VISIT OFF` / `visit_off`. |

---

## 2. Diagram Alur Proses Bisnis Aktual & Titik Penentuan Travel Purpose

```mermaid
flowchart TD
    subgraph TrackA["Jalur A — SPD (Existing)"]
        S1["1. Pembuat SPD mengisi Form SPD\n(employee_id, project_id, travel_type,\npurpose teks bebas, PP/One Way)"]
        S2["2. Approval 2 Tahap:\nManager (pending_manager) ->\nCost Control (pending_document -> approved)"]
        S3["3. SpdObserver -> SyncApprovedSpdToTravelJob\n-> TravelRequestService::syncFromApprovedSpd()"]
        S4A["4A. TravelRequest (source_type='spd') +\nTravelRequestPassenger otomatis dibuat\n(atau digabung via mergeApprovedSpds)"]
        S1 --> S2 --> S3 --> S4A
    end

    subgraph TrackB["Jalur B — Project Travel (Existing)"]
        P1["4B. HR/GA Site / HRD mengisi\nForm Project Travel Request\n(project_id, travel_category=Domestik/Intl,\nMulti-Passenger manual per layanan)"]
        P2["TravelRequestService::createProjectTravelRequest()\nmembentuk TravelRequest (source_type='project')\n+ baris TravelRequestPassenger"]
        P1 --> P2
    end

    subgraph HoOps["5 & 6. Proses Operasional HR/GA HO & Booking (Existing)"]
        H1["5. HR/GA HO meninjau Travel Queue:\nApprove / Request Revision / Cancel"]
        H2["6A. Inquiry ke Vendor -> Quotation ->\nSite Selection -> Final Booking Confirmation\n(atau Manual Booking / Return Booking)"]
        H3["6B. Upload E-Ticket/Voucher ->\nHR/GA HO Verify Ticket ->\nTerbit TravelOrder otomatis (ORD-YYYYMM-XXXX)"]
        H1 --> H2 --> H3
    end

    subgraph FinOps["7. Proses Finance (Existing)"]
        F1["7A. Pembuatan TravelRfp dari TravelOrder\n(Validasi 1 Vendor + Credit Limit Gate)"]
        F2["7B. Monitoring RFP Unpaid (VOR) &\nPelunasan Paid (Payment Report)"]
        F1 --> F2
    end

    S4A --> H1
    P2 --> H1
    H3 --> F1
```

### Pemisahan Tegas: Existing Process vs Gap vs Usulan Perbaikan

#### A. Existing Process (Kondisi Saat Ini)
1. **Tahap 1–4A (Jalur SPD):** Pemohon membuat SPD hanya dengan kolom narasi bebas `spds.purpose`. Setelah disetujui Manager & Cost Control, `syncFromApprovedSpd()` membuat `TravelRequest` dan baris `TravelRequestPassenger` tanpa kode klasifikasi Travel Purpose.
2. **Tahap 4B (Jalur Project Travel):** `HR/GA Site` mengisi daftar peserta manual per jenis layanan. Field `travel_category` di form hanya berisi `Domestik` / `Internasional`. Tidak ada tempat untuk memilih `ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, atau `VISIT OFF`.
3. **Tahap 5 (Review HR/GA HO):** HR/GA HO memeriksa kelengkapan pengajuan di `travel.requests.show`. Tidak ada fitur edit `TravelRequest` / `TravelRequestPassenger` apabila ada kekeliruan data peserta.
4. **Tahap 6 (Booking & Ticketing):** Layanan kuotasi/booking ditautkan ke `travel_request_passengers.id`. Setelah tiket diverifikasi (`is_verified = true`), `TravelOrder` diterbitkan dan booking dikunci (`hasVerifiedTicketsOrOrders()`).
5. **Tahap 7 (Finance RFP & Pembayaran):** Finance memproses tagihan berdasarkan `TravelOrder` dan `TravelRfp` tanpa ketergantungan pada tujuan perjalanan penumpang.

#### B. Gap yang Ditemukan
1. **Gap-01 (Ketiadaan Kolom Klasifikasi):** Tidak ada kolom terstruktur untuk menampung 6 kategori Travel Purpose pada `travel_request_passengers` maupun `spds`.
2. **Gap-02 (Divergensi PRD vs Skema Aktual):** `PRD.md` mengamanatkan pemilihan kategori perjalanan pada *Project Travel Request*, tetapi `travel_requests.travel_category` dipakai untuk `domestic`/`international` dan daftar kategori kini berkembang menjadi 6 item (+ `VISIT ON` & `VISIT OFF`) yang definisi resminya belum terdokumentasi.
3. **Gap-03 (Multi-Row Peserta Multi-Layanan):** Karena 1 orang dengan kebutuhan Pesawat + Hotel menghasilkan 2 baris di `travel_request_passengers`, pengisian manual tanpa sinkronisasi antar-baris berisiko menghasilkan 1 orang yang sama memiliki tujuan berbeda antara baris tiket dan baris hotel pada perjalanan yang sama.
4. **Gap-04 (Ketiadaan Mekanisme Koreksi Pra-Booking):** Belum ada endpoint/kontrol bagi pemohon (saat revisi) atau HR/GA HO (saat review antrean) untuk mengoreksi atribut penumpang tanpa membatalkan dan membuat ulang seluruh `TravelRequest`.

#### C. Titik Logis Penentuan Travel Purpose & Usulan Perbaikan
Berdasarkan bukti alur sistem aktual, titik penentuan yang paling logis dan minim friksi adalah:
1. **Pada Jalur Project Travel (Tahap 4B):** Ditentukan langsung oleh **`HR/GA Site` / pembuat request** pada setiap peserta saat mengisi form `travel.requests.create` (dilengkapi pintasan opsional *"Set Default Purpose untuk Semua Peserta"* agar pengajuan rombongan seragam tetap cepat).
2. **Pada Jalur SPD (Tahap 1 atau Tahap 5 — Menunggu Konfirmasi User):**
   - Jika ke-6 kategori juga berlaku untuk SPD: dipilih saat pembuatan SPD (`spds.create`) dan otomatis disalin ke `travel_request_passengers` saat `syncPassengerFromEmployee()`.
   - Jika ke-6 kategori **khusus Project Travel** (atau opsional pada SPD): baris penumpang asal SPD dapat bernilai `NULL` (ditampilkan sebagai badge `SPD / Dinas` di UI) atau diklasifikasikan oleh `HR/GA HO` pada Tahap 5 bila diperlukan.
3. **Koreksi Terkontrol pada Tahap 5 (Sebelum Booking Terkunci):** `HR/GA HO` dapat mengoreksi `travel_purpose` penumpang pada halaman detail `TravelRequest` selama belum ada tiket terverifikasi / `TravelOrder`, dengan pencatatan jejak audit ke `SystemActivityLogger`.

---

## 3. Analisis Dampak terhadap 12 Fitur Eksisting (Impact & Risk Matrix)

| No | Fitur Eksisting | Potensi Risiko Jika Travel Purpose Ditambahkan | Tingkat Risiko | Mitigasi Teknis yang Wajib Diterapkan |
|---|---|---|---|---|
| 1 | **SPD Approval** | Perubahan validasi pada `SpdController` dapat memengaruhi pembuatan SPD atau halaman approval Manager/Cost Control bila kolom dibuat wajib tanpa kesiapan UI. | Rendah–Sedang | Jangan menyentuh `SpdApprovalController` dan alur 2-tahap; jika SPD tidak memakai ke-6 kategori, tabel `spds` tidak perlu diubah sama sekali. |
| 2 | **SPD Auto-Sync** (`SpdObserver` → `SyncApprovedSpdToTravelJob`) | Kegagalan job asinkron apabila kolom baru di `travel_request_passengers` dibuat `NOT NULL` tanpa nilai default saat auto-sync berjalan. | **Tinggi (bila `NOT NULL`)** | Kolom `travel_purpose` di database **wajib `NULLABLE`** agar auto-sync SPD dan data historis tidak pernah gagal `SQLSTATE[23000]`. |
| 3 | **Passenger Synchronization** (`syncPassengersForRequest` / `syncPassengerFromEmployee`) | Dipanggil setiap kali `TravelRequestController::show()` dibuka untuk `source_type = 'spd'`. Jika array `$flightData` / `$hotelData` menimpa `travel_purpose` dengan `null`, nilai yang sudah diisi HR/GA HO akan hilang! | **Tinggi** | Ikuti pola proteksi `id_card_number` pada `syncPassengerFromEmployee()` (baris 701–709): jangan pernah menimpa `travel_purpose` yang sudah terisi dengan `null`. |
| 4 | **Travel Request Approval / Revision / Cancellation** | Validasi atau query tambahan merusak transaksi `approve()`, `requestRevision()`, atau `cancel()`. | Rendah | Biarkan logika status, `lockForUpdate()`, dan cascade pembatalan `TravelRequestController` tetap utuh. |
| 5 | **Ticket Booking (Flight)** | Perubahan struktur input `createProjectTravelRequest()` mematahkan mode legacy test payload yang tidak mengirim `travel_purpose`. | Sedang | Pastikan kompatibilitas payload pada `TravelRequestController::store()` dan `TravelRequestService` tetap terjaga. |
| 6 | **Hotel Booking** | Satu peserta yang memesan Flight + Hotel memiliki 2 baris `travel_request_passengers`; ketidakcocokan `travel_purpose` antara baris Flight dan baris Hotel membingungkan operator. | Sedang | Sediakan sinkronisasi konsistensi pada `syncPassengerFromEmployee()` dan bantuan UI pada `create.blade.php`. |
| 7 | **Transport Booking** (Kereta, Bus, Kapal, Rental) | Prefix `[train]`, `[bus]`, `[ferry]`, `[car_rental]` pada `preferred_airline` dan `ticket_booking_plan` tidak boleh terganggu. | Rendah | Simpan `travel_purpose` pada kolom terpisah yang independen dari `ticket_booking_plan` dan `preferred_airline`. |
| 8 | **Booking Cancellation** | Pembatalan booking (`TravelBookingController::cancel()`) mewajibkan status `confirmed` dan `!hasVerifiedTicketsOrOrders()`. | Nol | `travel_purpose` bersifat deskriptif pada penumpang dan tidak boleh mengubah syarat pembatalan booking. |
| 9 | **Vendor Credit Reservation / Release** (`VendorCreditLimitService`) | Perubahan query *Reserved Credit* / *Used Credit* dapat mengacaukan blokir plafon kredit vendor. | Nol | **Dilarang mengubah** `VendorCreditLimitService` karena eksposur kredit murni berbasis `actual_cost` dan `total_dpp`. |
| 10 | **RFP Generation** (`TravelRfpService`) | Validasi satu vendor, keunikan `TravelOrder`, dan perhitungan PPN (`TravelTaxConfigService`). | Nol | **Dilarang mengubah** `TravelRfpService` dan `TravelOrderService` (kecuali tampilan read-only bila diminta user). |
| 11 | **Finance Reporting** (VOR & Payment Report XLSX/PDF) | Penambahan join ke `travel_request_passengers` pada query `travel_rfps` berisiko memicu **double-counting** nominal tagihan apabila 1 RFP memuat banyak penumpang! | **Tinggi (bila salah join)** | Pertahankan aturan emas `VendorPaymentReportService` (baris 116): **jangan pernah melakukan `JOIN` ke tabel anak/penumpang pada query agregasi header `travel_rfps`**. |
| 12 | **Notification Engine Phase 6.1 & Phase 6.2** | Perubahan pada model `TravelRequest` / `TravelRequestPassenger` memengaruhi pengiriman email internal. | Sangat Rendah | Seluruh 5 event Phase 6.2 dan VOR Phase 6.1 membaca atribut yang sudah ada; penambahan placeholder `travel_purpose` bersifat murni opsional/additive di masa depan. |
