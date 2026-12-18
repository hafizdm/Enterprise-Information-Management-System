# PHASE 6.3.3 — IMPLEMENTATION REPORT
## Passenger Travel Purpose — Project Travel Request & SPD

**Tanggal:** 2 Desember 2026  
**Project:** EIMS — PT Rapid Infrastruktur Indonesia  
**Status:** Implementasi Selesai & Terverifikasi via PHPUnit (Migrasi Lokal Pending Sesuai Instruksi)

---

## 1. Ringkasan Eksekutif

Phase 6.3.3 mengimplementasikan fitur **Passenger Travel Purpose** pada dua jalur pengajuan perjalanan:

1. **Project Travel Request (`/travel/requests/create`):** HR/GA Site memilih `Travel Purpose` secara manual per kartu penumpang/layanan (`.passenger-item`) dengan 6 pilihan resmi (`ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF`). Tidak ada field global pada header request, tidak ada pencocokan identitas antar-kartu, dan tidak ada auto-sync antar-kartu.
2. **SPD Auto-Sync:** `TravelRequestService::syncPassengerFromEmployee()` memetakan `spds.ticket_booking_plan` secara eksplisit:
   - `'pp'` -> baris Flight/transport mendapat `travel_purpose = 'visit_on'` dan `return_travel_purpose = 'visit_off'`; baris Hotel (jika ada) mendapat `travel_purpose = 'visit_on'` dan `return_travel_purpose = null`.
   - `'one_way'` -> baris Flight/transport mendapat `travel_purpose = 'visit_on'` dan `return_travel_purpose = null`; baris Hotel mendapat `travel_purpose = 'visit_on'` dan `return_travel_purpose = null`.
   - Nilai lain / kosong -> `travel_purpose = null` dan `return_travel_purpose = null` (tanpa fallback ke `'pp'`).
   - Form `/spds/create` dan `spds.purpose` tidak diubah, dan tidak ada UI/route edit manual Travel Purpose untuk SPD.

---

## 2. Daftar File yang Dibuat & Dimodifikasi

### File Baru
1. `app/Enums/Travel/PassengerTravelPurpose.php` — Backed string Enum (`rota_on`, `rota_off`, `mobilization`, `demobilization`, `visit_on`, `visit_off`) beserta helper `label()`, `options()`, dan `labelFor(?string)`.
2. `database/migrations/2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table.php` — Migrasi additive untuk kolom `travel_purpose` (`string(30)->nullable()`, index `idx_trp_travel_purpose`) dan `return_travel_purpose` (`string(30)->nullable()`) pada `travel_request_passengers`.
3. `tests/Feature/Travel/PassengerTravelPurposeTest.php` — Feature test khusus Phase 6.3.3 (8 test case).
4. `doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.3_IMPLEMENTATION_REPORT.md` — Laporan implementasi ini.

### File Dimodifikasi
1. `app/Models/Travel/TravelRequestPassenger.php` — Menambahkan `'travel_purpose'` dan `'return_travel_purpose'` ke `$fillable`, serta helper `resolveTravelPurposeForSegment(?string $tripSegment = null)`, `resolveTravelPurposeLabelForSegment(?string $tripSegment = null)`, `getTravelPurposeLabelAttribute()`, dan `getReturnTravelPurposeLabelAttribute()`.
2. `app/Http/Controllers/Travel/TravelRequestController.php` — Validasi `passengers.*.travel_purpose` menggunakan `Rule::enum(PassengerTravelPurpose::class)` (`required` pada unified form, `nullable` pada legacy cards mode beserta `hotel_guests.*.travel_purpose`).
3. `app/Services/Travel/TravelRequestService.php` — Persistensi `travel_purpose` dan `return_travel_purpose` di `createProjectTravelRequest()` (4 mode unified + legacy mode) serta pemetaan eksplisit `ticket_booking_plan` di `syncPassengerFromEmployee()`.
4. `resources/views/travel/requests/create.blade.php` — Menambahkan dropdown wajib `passengers[0][travel_purpose]` (`pax-purpose-select`) di dalam `.passenger-item` bagian *Identitas Peserta*; clone JS mereset dropdown ke indeks 0 (`-- Pilih Travel Purpose --`).
5. `resources/views/travel/requests/show.blade.php` — Menampilkan kolom read-only `Travel Purpose` pada tabel penumpang Flight/Transport (termasuk badge `Berangkat` dan `Pulang` bila `return_travel_purpose` terisi) dan tabel Tamu Hotel.
6. `resources/views/travel/bookings/show.blade.php` — Menampilkan badge read-only `Travel Purpose` per penumpang di tabel *Daftar Layanan* menggunakan `$pax->resolveTravelPurposeLabelForSegment($effectiveSegment)`.
7. `tests/Feature/Travel/TravelRequestTest.php` — Memperbarui payload test unified form (`test_batch_4f_*`) agar menyertakan field wajib `travel_purpose` (`'rota_on'`).

---

## 3. Detail Implementasi

### A. Enum & Helper (`PassengerTravelPurpose` & `TravelRequestPassenger`)
- `App\Enums\Travel\PassengerTravelPurpose` mendefinisikan 6 case resmi: `ROTA_ON` (`rota_on` / `ROTA ON`), `ROTA_OFF` (`rota_off` / `ROTA OFF`), `MOBILIZATION` (`mobilization` / `MOBILIZATION`), `DEMOBILIZATION` (`demobilization` / `DEMOBILIZATION`), `VISIT_ON` (`visit_on` / `VISIT ON`), dan `VISIT_OFF` (`visit_off` / `VISIT OFF`).
- `TravelRequestPassenger::resolveTravelPurposeForSegment(?string $tripSegment = null)` mengembalikan `$this->return_travel_purpose` bila `$tripSegment === 'return'` dan `return_travel_purpose` terisi; selain itu mengembalikan `$this->travel_purpose`.
- `resolveTravelPurposeLabelForSegment(?string $tripSegment = null)` menerjemahkan kode enum via `PassengerTravelPurpose::labelFor(...)` dan mengembalikan `null` untuk data legacy yang bernilai `null`.

### B. Database Migration (Status: Pending Lokal)
- File `database/migrations/2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table.php` menambahkan kolom nullable `travel_purpose` (`VARCHAR(30)`, index `idx_trp_travel_purpose`) setelah `specific_needs`, dan `return_travel_purpose` (`VARCHAR(30)`) setelah `travel_purpose`.
- Method `down()` menghapus index `idx_trp_travel_purpose` dan kedua kolom tersebut.
- Verifikasi `php artisan migrate:status` menunjukkan:
  `2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table .. Pending`
  (Migrasi **tidak** dijalankan pada database MySQL lokal sesuai instruksi keamanan).

### C. Project Travel Request (`create`, `store`, `show`)
- Pada `resources/views/travel/requests/create.blade.php`, setiap kartu `.passenger-item` memiliki `<select name="passengers[0][travel_purpose]" class="form-select form-select-sm pax-purpose-select" required>` dengan placeholder `-- Pilih Travel Purpose --`.
- Logika JS clone kartu sudah mereset seluruh `<select>` (`sel.selectedIndex = 0;`) dan menomori ulang atribut `name` sehingga kartu baru selalu mulai dalam keadaan kosong.
- `TravelRequestController::store()` memvalidasi `passengers.*.travel_purpose` dengan `['required', Rule::enum(PassengerTravelPurpose::class)]` pada mode unified.
- `TravelRequestService::createProjectTravelRequest()` menyimpan `travel_purpose` ke masing-masing baris `travel_request_passengers` secara independen dengan `return_travel_purpose = null`.

### D. SPD Auto-Sync
- `TravelRequestService::syncPassengerFromEmployee()` memeriksa `strtolower(trim((string) ($spd->ticket_booking_plan ?? '')))`:
  - `'pp'` -> `$spdTravelPurpose = 'visit_on'`, `$spdReturnTravelPurpose = 'visit_off'`
  - `'one_way'` -> `$spdTravelPurpose = 'visit_on'`, `$spdReturnTravelPurpose = null`
  - lainnya/kosong -> `$spdTravelPurpose = null`, `$spdReturnTravelPurpose = null`
- Baris Flight/transport mendapat kedua kolom tersebut; baris Hotel (`needsHotel`) mendapat `travel_purpose = $spdTravelPurpose` dan `return_travel_purpose = null`.
- Sinkronisasi ulang (`syncPassengersForRequest`) memperbarui/mempertahankan kolom tanpa menghapus data penumpang maupun mengubah jumlah baris.

---

## 4. Hasil Pengujian PHPUnit

### A. Test Suite Khusus Phase 6.3.3
Perintah:
```sh
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Travel/PassengerTravelPurposeTest.php
```
Hasil: **8 tests, 8 passed, 57 assertions, 0 failures, 0 errors.**

Cakupan pengujian:
1. Form `/travel/requests/create` menampilkan dropdown `passengers[0][travel_purpose]`, 6 opsi resmi, tanpa field header global, dan JS clone mereset `selectedIndex = 0`.
2. Validasi unified `POST /travel/requests` menolak `travel_purpose` kosong maupun nilai tidak valid.
3. Unified `POST /travel/requests` menyimpan 2 kartu dengan `travel_purpose` berbeda (`rota_on` dan `mobilization`) secara independen (`return_travel_purpose = null`) dan tampil read-only di `travel.requests.show`.
4. SPD `ticket_booking_plan = 'pp'` auto-sync mengisi Flight (`visit_on` / `visit_off`) dan Hotel (`visit_on` / `null`), serta idempoten saat `syncPassengersForRequest()` dijalankan ulang.
5. SPD `ticket_booking_plan = 'one_way'` auto-sync mengisi `visit_on` dan `return_travel_purpose = null`.
6. SPD dengan `ticket_booking_plan` tidak dikenal menghasilkan `travel_purpose = null` dan `return_travel_purpose = null`.
7. Form `/spds/create` tidak menampilkan input `travel_purpose` atau `return_travel_purpose`.
8. Detail booking (`travel.bookings.show`) menampilkan `VISIT OFF` untuk layanan segmen `return` via `resolveTravelPurposeLabelForSegment()`, serta data legacy `NULL` tampil bersih tanpa error.

### B. Suite Regresi Travel & Notification
Perintah:
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/PassengerTravelPurposeTest.php tests/Feature/Travel/TravelRequestTest.php tests/Feature/Travel/SpdTravelRequestSeparationTest.php tests/Feature/Travel/TravelRiiImplementationTest.php tests/Feature/Travel/BookingAndTicketTest.php tests/Feature/Travel/DeleteTravelRequestQueueTest.php tests/Feature/Travel/VendorInquiryTest.php tests/Feature/Notification/Phase62TravelProjectSpdNotificationTest.php
```
Hasil: **121 tests, 121 passed, 1304 assertions, 0 failures, 0 errors.**

---

## 5. Konfirmasi Kepatuhan Ruang Lingkup & Keamanan

- **Business Process Tetap Utuh:** Tidak ada perubahan pada Central Travel Queue, `#mergeSpdsModal`, SPD approval, `SpdController`, `SpdObserver`, `SyncApprovedSpdToTravelJob`, Booking/Ticket logic, Travel Order, Finance/RFP/Credit Limit, maupun Notification Engine.
- **Keamanan Lingkungan:**
  - Tidak mengubah `.env` maupun `PRD.md`.
  - Tidak menjalankan `php artisan migrate` ataupun `db:seed` pada database lokal maupun Production.
  - Tidak mengirim email sungguhan (pengujian menggunakan `Mail::fake()` dan `Queue::fake()`).
  - Tidak menjalankan perintah git destruktif.

---

## 6. Catatan Tindak Lanjut Deployment / Lokal

Sebelum menggunakan fitur ini pada environment lokal maupun staging/production, jalankan migrasi yang masih berstatus **Pending**:
```sh
php artisan migrate
```
untuk menambahkan kolom `travel_purpose` dan `return_travel_purpose` pada tabel `travel_request_passengers`.
