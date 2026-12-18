# PHASE 6.3.5 — TRAVEL PURPOSE COLUMN ON TRAVEL ORDERS REGISTER
## Laporan Implementasi & Pengujian

**Tanggal:** 3 Desember 2026  
**Target Halaman:** `/travel/orders` (`resources/views/travel/orders/index.blade.php`)  
**Status:** Selesai & Terverifikasi via PHPUnit

---

## 1. File yang Diubah

1. `app/Models/Travel/TravelOrder.php`
   - Mengekstrak helper relasi `resolvePassengers(): Collection` (digunakan bersama oleh `getPassengerNamesAttribute()` agar tidak ada duplikasi resolusi relasi penumpang).
   - Menambahkan accessor `getTravelPurposeDisplayAttribute(): string` yang menyelesaikan `effectiveSegment` (`$this->trip_segment`, fallback ke `$this->bookingService?->trip_segment`, `$this->bookingService?->quotationService?->trip_segment`, atau `$this->booking?->booking_type === 'return' ? 'return' : null`) dan memanggil `$pax->resolveTravelPurposeLabelForSegment($effectiveSegment)` pada setiap `TravelRequestPassenger` terkait.
2. `app/Http/Controllers/Travel/TravelOrderController.php`
   - Menambahkan eager loading `'travelRequest.passengers'` dan `'activeTicket.passenger'` pada `index()` untuk mencegah N+1 query saat merender register.
3. `resources/views/travel/orders/index.blade.php`
   - Menambahkan kolom header `<th>Travel Purpose</th>` berdiri sendiri di antara `<th>Passenger / Employee</th>` dan `<th>Project / Cost Center</th>`.
   - Menampilkan badge `$order->travel_purpose_display` (atau `-` jika bernilai `'-'`).
   - Memperbarui `colspan="16"` menjadi `colspan="17"` pada baris `@empty`.
4. `tests/Feature/Travel/TravelOrderRegisterUiTest.php`
   - Menambahkan test `test_travel_order_register_displays_standalone_travel_purpose_column_and_segment_mapping`.

---

## 2. Posisi Kolom Baru

Pada tabel **Register Dokumen Travel Order** (`/travel/orders`), kolom baru ditempatkan secara terpisah (tidak digabung dengan `Passenger / Employee`):

`| ... | Passenger / Employee | Travel Purpose | Project / Cost Center | ... |`

---

## 3. Sumber Data & Pemetaan Segmen

- **Relasi Penumpang (tanpa pencocokan nama):** Menggunakan `TravelOrder::resolvePassengers()` melalui relasi `bookingService->passengers`, fallback ke `bookingService->quotationService->passengers`, `activeTicket->passenger`, atau `travelRequest->passengers`.
- **Pemetaan Label & Segmen:** Memanggil `TravelRequestPassenger::resolveTravelPurposeLabelForSegment($effectiveSegment)` (yang memanggil `resolveTravelPurposeForSegment()` dan `PassengerTravelPurpose::labelFor()`), tanpa membuat pemetaan duplikat:
  - **Project Travel:** Mengambil `travel_purpose` passenger (`ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF`).
  - **SPD PP:** Segmen `departure` menampilkan `VISIT ON`; segmen `return` menampilkan `VISIT OFF`.
  - **SPD One Way:** Menampilkan `VISIT ON`.
  - **Data historis `NULL` / kosong:** Menampilkan `-`.

---

## 4. Hasil Pengujian PHPUnit

Perintah:
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/TravelOrderRegisterUiTest.php tests/Feature/Travel/TravelOrderFoundationTest.php tests/Feature/Travel/TravelOrderRouteDisplayTest.php tests/Feature/Travel/TravelOrderStage4BIntegrationTest.php tests/Feature/Travel/TravelOrderStatusConsistencyTest.php tests/Feature/Travel/PassengerTravelPurposeTest.php
```

Hasil: **`54 tests, 54 passed, 348 assertions, 0 failures, 0 errors`** (durasi `18752 ms`).

Cakupan verifikasi yang lulus:
1. Project Travel dengan `travel_purpose` terisi (`rota_on`) menampilkan `ROTA ON` dan posisi kolom `Travel Purpose` berada di antara `Passenger / Employee` dan `Project / Cost Center`.
2. SPD PP segmen `departure` menampilkan `VISIT ON`.
3. SPD PP segmen `return` menampilkan `VISIT OFF`.
4. SPD One Way menampilkan `VISIT ON`.
5. Data historis dengan `travel_purpose = NULL` menampilkan `-`.
6. Filter pencarian (`search`) dan pagination (`per_page` / page links) tetap berjalan normal.
7. Kolom `Passenger / Employee` dan kolom lainnya tetap berfungsi seperti semula.

---

## 5. Konfirmasi Ruang Lingkup & Keamanan

- Tidak ada perubahan pada proses penerbitan Travel Order (`TravelOrderService`), Booking & Ticket, SPD approval & Central Travel Queue, Finance/RFP/Payment/Vendor Credit Limit, perhitungan biaya/status Travel Order, Notification Engine, `.env`, maupun `PRD.md`.
- Tidak ada migration baru atau perubahan database, tidak menjalankan seeder, tidak mengakses Production, dan tidak melakukan commit/push/deploy.
