# PHASE 6.3.1 — DATABASE SCHEMA & ENTITY RELATIONSHIP MAPPING
## Passenger Travel Purpose — EIMS Travel Management

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.1 (Database Mapping — Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Catatan Keselamatan:** Dokumen ini memetakan kondisi skema aktual berdasarkan file migrasi resmi `database/migrations/` tanpa menjalankan atau membuat migration baru.

---

## 1. Diagram Relasi Entitas (ERD) Aktual Terkait Passenger

```mermaid
erDiagram
    EMPLOYEES ||--o{ SPDS : "employee_id (RESTRICT)"
    EMPLOYEES ||--o{ TRAVEL_REQUEST_PASSENGERS : "employee_id (NULLABLE, SET NULL)"
    PROJECTS ||--o{ SPDS : "project_id (RESTRICT)"
    PROJECTS ||--o{ TRAVEL_REQUESTS : "project_id (NULLABLE, SET NULL)"
    PROJECTS ||--o{ TRAVEL_REQUEST_PASSENGERS : "project_id (NULLABLE, SET NULL)"
    USERS ||--o{ TRAVEL_REQUESTS : "created_by (RESTRICT)"

    SPDS ||--o| TRAVEL_REQUESTS : "spd_id (NULLABLE, UNIQUE, SET NULL)"
    SPDS }o--o{ TRAVEL_REQUESTS : "travel_request_spds (CASCADE)"
    SPDS ||--o{ TRAVEL_REQUEST_PASSENGERS : "spd_id (NULLABLE, SET NULL)"

    TRAVEL_REQUESTS ||--o{ TRAVEL_REQUEST_PASSENGERS : "travel_request_id (CASCADE)"
    TRAVEL_REQUESTS ||--o{ TRAVEL_INQUIRIES : "travel_request_id (CASCADE)"
    TRAVEL_REQUESTS ||--o{ TRAVEL_BOOKINGS : "travel_request_id (CASCADE)"
    TRAVEL_REQUESTS ||--o{ TRAVEL_ORDERS : "travel_request_id"

    VENDOR_QUOTATION_SERVICES }o--o{ TRAVEL_REQUEST_PASSENGERS : "vendor_quotation_service_passengers (CASCADE)"
    TRAVEL_BOOKING_SERVICES }o--o{ TRAVEL_REQUEST_PASSENGERS : "travel_booking_service_passengers (CASCADE)"
    TRAVEL_REQUEST_PASSENGERS ||--o{ TRAVEL_TICKETS : "travel_request_passenger_id (NULLABLE, SET NULL)"
    TRAVEL_BOOKING_SERVICES ||--o| TRAVEL_ORDERS : "travel_booking_service_id (UNIQUE)"
    TRAVEL_ORDERS }o--o{ TRAVEL_RFPS : "travel_rfp_orders"
```

---

## 2. Pemetaan Detail Tabel, Kolom, Foreign Key, dan Index Aktual

### 2.1 Tabel `travel_request_passengers`
Dibentuk melalui migrasi `000003`, `000007`, `000013`, dan `000015`:

| Kolom | Tipe Data Aktual | Nullable | Default | Foreign Key / Index / Constraint | Keterangan Aktual |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | Auto | `PRIMARY KEY` | ID unik baris layanan penumpang |
| `travel_request_id` | `BIGINT UNSIGNED` | NO | — | FK → `travel_requests.id` (`ON DELETE CASCADE`) | Induk Travel Request |
| `spd_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `spds.id` (`ON DELETE SET NULL`) | Terisi jika berasal dari SPD tunggal/gabungan |
| `employee_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `employees.id` (`ON DELETE SET NULL`) | `NULL` untuk external guest / non-employee |
| `project_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `projects.id` (`ON DELETE SET NULL`) | Proyek beban biaya peserta |
| `passenger_name` | `VARCHAR(255)` | NO | — | `INDEX (passenger_name)` | Nama sesuai KTP/Paspor |
| `id_card_type` | `ENUM('ktp','passport')` | NO | `'ktp'` | — | Jenis identitas |
| `id_card_number` | `VARCHAR(50)` | YES | `NULL` | — | Nomor KTP (`employees.nik_ktp`) atau Paspor |
| `phone_number` | `VARCHAR(50)` | YES | `NULL` | — | Nomor telepon / WhatsApp |
| `gender` | `ENUM('male','female')` | YES | `NULL` | — | Jenis kelamin |
| `specific_needs` | `TEXT` | YES | `NULL` | — | Catatan khusus operasional (bagasi, kursi roda, kamar, atau `spd.note` pada hotel) |
| `origin` | `VARCHAR(255)` | YES | `NULL` | — | Kota/stasiun keberangkatan (`NULL` untuk baris hotel) |
| `destination` | `VARCHAR(255)` | YES | `NULL` | — | Kota tujuan / lokasi hotel |
| `departure_date` | `DATE` | YES | `NULL` | — | Tanggal berangkat / check-in hotel |
| `departure_time_window` | `VARCHAR(100)` | YES | `NULL` | — | Preferensi jam berangkat |
| `return_date` | `DATE` | YES | `NULL` | — | Tanggal pulang / check-out hotel (`NULL` bila `one_way`) |
| `return_time_window` | `VARCHAR(100)` | YES | `NULL` | — | Preferensi jam pulang *(atau jumlah kamar string `'1'` pada baris `hotel`!)* |
| `ticket_booking_plan` | `VARCHAR(20)` | NO | `'pp'` | — | Menyimpan `'pp'`, `'one_way'`, `'hotel'`, `'car_rental'`, atau `'other'` |
| `preferred_airline` | `VARCHAR(100)` | YES | `NULL` | — | Maskapai atau prefix moda `[train]`, `[bus]`, `[ferry]`, `[car_rental]` |
| `preferred_hotel` | `VARCHAR(100)` | YES | `NULL` | — | Preferensi nama hotel |
| `created_at`, `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Timestamps (tidak memakai `SoftDeletes`) |

### 2.2 Tabel `travel_requests`
Dibentuk melalui migrasi `000003`, `000012`, `000013`, dan `000015`:

| Kolom Relevan | Tipe Data Aktual | Nullable | Keterangan Penting terkait Travel Purpose |
|---|---|---|---|
| `source_type` | `ENUM('spd','project')` | NO | Membedakan sumber SPD vs Project Travel |
| `spd_id` | `BIGINT UNSIGNED` | YES | `UNIQUE`, FK → `spds.id` (`SET NULL`); dipakai untuk SPD tunggal atau SPD pertama pada merge |
| `project_id` | `BIGINT UNSIGNED` | YES | FK → `projects.id` (`SET NULL`) |
| `travel_category` | `ENUM('domestic','international')` | NO | **PERHATIAN:** Sudah terpakai untuk cakupan geografis (`Domestik`/`Internasional`), **BUKAN** Travel Purpose! |
| `ticket_booking_plan` | `VARCHAR(20)` | NO | `'pp'`, `'one_way'`, `'mixed'`, atau `'hotel'` |
| `is_auto_synced` | `TINYINT(1)` | NO | `1` untuk auto-sync SPD tunggal; `0` untuk merge SPD & Project Travel |
| `notes` | `TEXT` | YES | Menyimpan catatan bebas, hasil auto-sync `spd.purpose`, catatan revisi HR/GA HO, dan catatan pembatalan |
| `deleted_at` | `TIMESTAMP` | YES | Menggunakan `SoftDeletes` |

### 2.3 Tabel `spds` dan Tabel Hilir (`Pivot`, `Booking`, `Order`, `RFP`)
- **`spds`:** Memiliki `travel_type ENUM('domestic','international')`, `ticket_booking_plan VARCHAR(20) DEFAULT 'pp'`, `purpose TEXT NOT NULL` (narasi bebas maksud perjalanan dinas), dan `note TEXT NULL`. **Tidak memiliki kolom kode klasifikasi Travel Purpose.**
- **`travel_request_spds`:** Pivot many-to-many (`UNIQUE(travel_request_id, spd_id)`) yang memungkinkan beberapa SPD digabung ke dalam 1 `TravelRequest`.
- **`vendor_quotation_service_passengers` & `travel_booking_service_passengers`:** Pivot many-to-many yang menghubungkan item layanan kuotasi/booking langsung ke `travel_request_passengers.id` (`ON DELETE CASCADE`).
- **`travel_tickets`:** Memiliki `travel_request_passenger_id` (`NULLABLE`, `ON DELETE SET NULL`).
- **`travel_orders` & `travel_rfps`:** Berelasi ke `travel_booking_service_id`, `travel_booking_id`, `travel_request_id`, dan `vendor_id`. Tidak memiliki foreign key langsung ke `travel_request_passengers`, melainkan menelusuri penumpang melalui `bookingService->passengers`.

---

## 3. Evaluasi Ketersediaan Field Eksisting untuk Menampung Travel Purpose

Apakah sudah ada kolom yang dapat langsung dipakai untuk menampung Travel Purpose? **TIDAK ADA.**

| Kandidat Kolom Eksisting | Mengapa TIDAK Boleh Dipakai Ulang (Overload) |
|---|---|
| `travel_requests.travel_category` | Sudah berjenis `ENUM('domestic', 'international')` dan digunakan aktif pada validasi controller, template email vendor, serta template notifikasi Phase 6.2. |
| `travel_request_passengers.specific_needs` | Digunakan untuk instruksi akomodasi/maskapai (kursi roda, bagasi ekstra, makanan) yang **dikirimkan keluar ke email vendor** (`inquiry.blade.php` & `final-booking-confirmation.blade.php`), serta diisi dari `spd.note` pada baris hotel. Mencampur kode internal perusahaan di kolom ini akan merusak data dan membocorkan istilah internal ke vendor. |
| `spds.purpose` / `travel_requests.notes` | Berupa teks bebas (`TEXT`) untuk deskripsi kegiatan bisnis dan log catatan revisi/pembatalan; tidak dapat divalidasi, difilter, atau diagregasi secara deterministik. |
| `travel_request_passengers.ticket_booking_plan` / `preferred_airline` | Sudah di-*overload* untuk membedakan jenis layanan (`'pp'`, `'one_way'`, `'hotel'`, `'car_rental'`, `'[train]'`, `'[bus]'`, `'[ferry]'`). Menambah beban semantik baru pada kolom ini sangat berbahaya dan berisiko merusak logika booking. |

---

## 4. Jawaban Teknis atas 6 Pertanyaan Granularitas Database

Berdasarkan bukti skema dan relasi aktual di atas:

1. **Apakah klasifikasi harus berada pada level `Passenger` (`travel_request_passengers`)?**
   - **YA — WAJIB berada pada level `travel_request_passengers`.** Karena `TravelRequest` mendukung multi-penumpang (*Project Travel*) dan penggabungan multi-SPD (*Merged SPDs*), tujuan perjalanan merupakan atribut spesifik partisipasi seorang penumpang pada suatu perjalanan.
   - **Catatan Penting Konsistensi Multi-Layanan:** Karena 1 orang yang memesan Pesawat + Hotel pada 1 `TravelRequest` memiliki 2 baris di `travel_request_passengers`, aplikasi wajib memastikan nilai `travel_purpose` tersimpan konsisten pada seluruh baris layanan milik peserta yang sama dalam request tersebut (atau diinput per baris dengan bantuan auto-copy di UI).
2. **Apakah klasifikasi harus berada pada level `Travel Request` (`travel_requests`)?**
   - **TIDAK sebagai sumber kebenaran tunggal**, karena akan menghalangi penggabungan penumpang dengan tujuan berbeda dalam satu pengajuan proyek (misalnya 1 peserta `MOBILIZATION` berangkat bersama 1 peserta `ROTA ON`, atau 1 konsultan `VISIT ON`). Pada level form UI `TravelRequest`, dropdown opsional hanya relevan sebagai *helper "Terapkan ke Semua Peserta"* bila seluruh peserta kebetulan memiliki tujuan yang sama.
3. **Apakah klasifikasi harus berada pada level `SPD` (`spds`)?**
   - **BERGANTUNG KONFIRMASI BISNIS USER:**
     - Apabila secara bisnis ke-6 kategori hanya berlaku untuk `Project Travel` sedangkan semua perjalanan dari SPD diklasifikasikan sebagai perjalanan dinas biasa (atau `NULL` / `BUSINESS_TRIP`), maka tabel `spds` **tidak perlu diubah sama sekali**.
     - Sebaliknya, apabila pemohon SPD wajib memilih salah satu dari ke-6 kategori (misal karyawan mengajukan SPD untuk `VISIT ON`), maka `spds` memerlukan kolom `travel_purpose` agar `TravelRequestService::syncPassengerFromEmployee()` dapat menyalinnya otomatis ke `travel_request_passengers.travel_purpose`.
4. **Apakah satu Passenger (orang/karyawan yang sama) dapat memiliki kategori berbeda pada perjalanan berbeda?**
   - **YA, PASTI.** Siklus alami karyawan lapangan adalah `MOBILIZATION` pada awal penugasan proyek, diikuti siklus berkala `ROTA OFF` → `ROTA ON`, dan diakhiri `DEMOBILIZATION` saat proyek selesai. Karena setiap perjalanan baru membuat baris baru di `travel_request_passengers` (bukan mengubah tabel `employees`), histori tujuan perjalanan di masa lalu secara alami **tidak akan pernah tertimpa** oleh perjalanan berikutnya.
5. **Apakah satu `Travel Request` dapat berisi Passenger dengan kategori berbeda?**
   - **YA secara struktur sistem aktual.** Form `create.blade.php` dan `createProjectTravelRequest()` sudah dirancang agar setiap baris peserta bersifat mandiri (rute, tanggal, dan rencana `PP`/`One Way` masing-masing), serta `mergeApprovedSpds()` menggabungkan beberapa SPD berbeda ke dalam 1 `TravelRequest`.
6. **Apakah dibutuhkan histori perubahan (`Audit History`)?**
   - Apabila perubahan `travel_purpose` diizinkan sebelum booking terkunci (misalnya dikoreksi oleh HR/GA HO saat review antrean), pencatatan perubahan **sangat direkomendasikan** dan dapat memanfaatkan tabel terpusat yang sudah ada yaitu **`system_activity_logs`** (`SystemActivityLogger` dari Phase 6.1.2 dengan `old_values` dan `new_values` JSON) tanpa perlu membangun tabel histori khusus baru, kecuali user menginginkan tabel histori relasional tersendiri.
