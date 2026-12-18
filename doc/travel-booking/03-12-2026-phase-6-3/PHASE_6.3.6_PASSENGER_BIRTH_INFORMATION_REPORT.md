# PHASE 6.3.6 — PASSENGER PLACE & DATE OF BIRTH
## Laporan Implementasi & Pengujian — Project Travel Request

**Tanggal:** 3 Desember 2026  
**Project:** EIMS — PT Rapid Infrastruktur Indonesia  
**Status:** Implementasi Lokal & Pengujian Selesai (Migration Lokal Pending Sesuai Aturan)

---

## 1. File yang Dibuat & Dimodifikasi

### File Baru
1. `database/migrations/2026_12_03_000031_add_birth_fields_to_travel_request_passengers_table.php` — Migration additive untuk `place_of_birth` (`VARCHAR(255) NULL`) dan `date_of_birth` (`DATE NULL`) pada `travel_request_passengers`.
2. `tests/Feature/Travel/PassengerBirthInformationTest.php` — Feature test khusus Phase 6.3.6 (4 test case).
3. `doc/travel-booking/03-12-2026-phase-6-3/PHASE_6.3.6_PASSENGER_BIRTH_INFORMATION_REPORT.md` — Laporan ini.

### File Dimodifikasi
1. `app/Models/Travel/TravelRequestPassenger.php` — Menambahkan `'place_of_birth'` dan `'date_of_birth'` ke `$fillable`, serta `'date_of_birth' => 'date'` pada `casts()`.
2. `app/Http/Controllers/Travel/TravelRequestController.php` — Menambahkan validasi opsional `'nullable|string|max:255'` (`place_of_birth`) dan `'nullable|date'` (`date_of_birth`) pada `store()` (mode unified dan legacy).
3. `app/Services/Travel/TravelRequestService.php` — Menerima dan menyimpan `place_of_birth` dan `date_of_birth` (bernilai `NULL` jika kosong) pada `createProjectTravelRequest()` untuk seluruh tipe layanan dan kedua `TravelRequestPassenger::create(...)`.
4. `resources/views/travel/requests/create.blade.php` — Menambahkan input opsional `Tempat Lahir` dan `Tanggal Lahir` pada bagian *Identitas Peserta* di setiap `.passenger-item`, serta memastikan JS clone membiarkan `pax-dob-input` kosong (`!input.classList.contains('pax-dob-input')`).
5. `resources/views/travel/requests/show.blade.php` — Menambahkan kolom read-only `Tempat Lahir` dan `Tanggal Lahir` (format `d/m/Y`, atau `-` jika `NULL`) pada tabel Daftar Penumpang Pesawat/Transportasi (`colspan` diperbarui ke `16`) dan tabel Daftar Tamu Hotel.

---

## 2. Perubahan Form (`/travel/requests/create`)

- Ditambahkan di dalam `.passenger-item` bagian *Identitas Peserta* (tidak ada field header global):
  - **Tempat Lahir (Opsional):** `name="passengers[0][place_of_birth]"`, placeholder `Contoh: Jakarta`, tanpa atribut `required`.
  - **Tanggal Lahir (Opsional):** `type="date"`, `name="passengers[0][date_of_birth]"`, placeholder `dd/mm/yyyy`, class `pax-dob-input`, tanpa atribut `required`.
- Saat tombol *Tambah Peserta* diklik, JS clone mereset input teks menjadi `''` dan mengecualikan `.pax-dob-input` dari pengisian tanggal hari ini sehingga kedua field pada kartu baru selalu kosong.

---

## 3. Perubahan Database / Migration

- Migration `2026_12_03_000031_add_birth_fields_to_travel_request_passengers_table.php`:
  - `up()` menambahkan `place_of_birth` (`string(..., 255)->nullable()->after('gender')`) dan `date_of_birth` (`date()->nullable()->after('place_of_birth')`) pada `travel_request_passengers` dengan guard `Schema::hasColumn()`.
  - `down()` menghapus kedua kolom tersebut dengan guard `Schema::hasColumn()`.
- Tidak mengubah tabel lain, tidak menyentuh kolom `travel_purpose` / `return_travel_purpose`, dan tidak melakukan backfill data lama.

---

## 4. Penyimpanan Data Passenger

- `TravelRequestController::store()` memvalidasi `place_of_birth` (`nullable|string|max:255`) dan `date_of_birth` (`nullable|date`) tanpa menjadikannya wajib.
- `TravelRequestService::createProjectTravelRequest()` menyimpan nilai string yang sudah di-trim (`null` jika kosong) untuk `place_of_birth` dan nilai tanggal (`null` jika kosong) untuk `date_of_birth` ke masing-masing record `travel_request_passengers`.

---

## 5. Perubahan Tampilan Detail (`/travel/requests/{id}`)

- Halaman `resources/views/travel/requests/show.blade.php` menampilkan kolom read-only **Tempat Lahir** dan **Tanggal Lahir** pada tabel penumpang Flight/Transport maupun Tamu Hotel (`$passenger->place_of_birth ?: '-'` dan `$passenger->date_of_birth ? $passenger->date_of_birth->format('d/m/Y') : '-'`).
- Tidak ditambahkan ke email vendor, Notification Engine, Detail Booking, maupun Travel Order.

---

## 6. Hasil Pengujian & Regression

Perintah:
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/PassengerBirthInformationTest.php tests/Feature/Travel/PassengerTravelPurposeTest.php tests/Feature/Travel/TravelRequestTest.php tests/Feature/Travel/SpdTravelRequestSeparationTest.php tests/Feature/Travel/TravelRiiImplementationTest.php tests/Feature/Travel/TravelOrderRegisterUiTest.php
```

Hasil: **`69 tests, 69 passed, 916 assertions, 0 failures, 0 errors`** (durasi `18933 ms`, menggunakan `Mail::fake()` dan `Queue::fake()`).

---

## 7. Konfirmasi Opsionalitas, Business Process & Keamanan

1. **Kedua Field Opsional:** Terverifikasi di form (`required` tidak ada), controller (`nullable`), dan test (`test_project_travel_allows_empty_birth_fields_and_saves_null`).
2. **Business Process Lama Utuh:** Central Travel Queue, pembuatan/approval SPD, SPD auto-sync, Travel Purpose & pemetaan SPD, Booking & Ticket, Travel Order, Finance/RFP/Payment/Credit Limit, Notification Engine, dan email vendor tidak diubah.
3. **Migration Lokal Belum Dijalankan & Production Tidak Disentuh:** `php artisan migrate:status` menunjukkan `2026_12_03_000031_add_birth_fields_to_travel_request_passengers_table .. Pending`. Tidak ada perubahan pada `.env` atau `PRD.md`, dan tidak ada akses ke Production.
