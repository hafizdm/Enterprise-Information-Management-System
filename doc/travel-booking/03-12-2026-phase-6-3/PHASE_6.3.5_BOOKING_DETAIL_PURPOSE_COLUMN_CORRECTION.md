# CORRECTION — PHASE 6.3.5
## Pisahkan Kolom Travel Purpose dari Passenger pada Detail Booking

**Tanggal:** 3 Desember 2026  
**Halaman Target:** `/travel/bookings/{id}`  
**File View:** `resources/views/travel/bookings/show.blade.php`  
**Status:** Selesai & Terverifikasi via PHPUnit

---

## 1. Masalah yang Dikoreksi

Sebelumnya, badge `Travel Purpose` masih dirender di dalam sel kolom `Penumpang` tepat di sebelah nama penumpang. Sesuai permintaan pengguna, `Travel Purpose` harus berdiri sebagai kolom tersendiri di antara `Penumpang` dan `NIK`.

---

## 2. Perubahan yang Dilakukan

1. **`resources/views/travel/bookings/show.blade.php`**
   - Pada tabel **Daftar Layanan** (seluruh 5 variasi `<thead>`: `$isHotelTable`, `$isFlightTable`, `$isTransportRouteTable`, `$isRentalOrOtherTable`, dan `@else`), ditambahkan header `<th class="text-nowrap" style="min-width: 140px;">Travel Purpose</th>` tepat di antara `<th>Penumpang</th>` dan `<th>NIK</th>`.
   - Pada kolom **Penumpang** (`<tbody>`), badge `Travel Purpose` dihapus sehingga kolom `Penumpang` hanya menampilkan nama penumpang (`$pax->passenger_name`) atau *Belum dipetakan*.
   - Ditambahkan sel kolom tersendiri **Travel Purpose** tepat setelah kolom **Penumpang** dan sebelum kolom **NIK**, memanggil `$pax->resolveTravelPurposeLabelForSegment($effectiveSegment)` per baris penumpang (sejajar per baris dengan nama dan NIK), serta menampilkan `-` untuk data `NULL`/kosong.
   - Pada baris `@empty`, atribut `colspan` diperbarui dari `11` menjadi `12` agar konsisten dengan jumlah kolom header (`12` kolom).
   - Wrapper `.booking-services-scroll-wrapper` (`overflow-x: auto; overflow-y: auto`) dan seluruh kolom lainnya tetap dipertahankan tanpa perubahan.

2. **`tests/Feature/Travel/PassengerTravelPurposeTest.php`**
   - Memperkuat `test_booking_show_displays_segment_aware_travel_purpose_and_handles_legacy_null` untuk memverifikasi urutan header (`Penumpang` -> `Travel Purpose` -> `NIK`) dan memastikan sel kolom `Penumpang` tidak lagi mengandung badge `Travel Purpose`.

---

## 3. Hasil Pengujian PHPUnit

Perintah:
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/PassengerTravelPurposeTest.php tests/Feature/Travel/BookingAndTicketTest.php tests/Feature/Travel/BookingUiGuidanceAndOperatorAlertsTest.php tests/Feature/Travel/CategoryBookingSeparationTest.php
```

Hasil: **`34 tests, 34 passed, 219 assertions, 0 failures, 0 errors`** (durasi `10109 ms`).

---

## 4. Konfirmasi Ruang Lingkup & Keamanan

- Tidak ada perubahan pada sumber data maupun perhitungan `Travel Purpose` (`resolveTravelPurposeForSegment` / `resolveTravelPurposeLabelForSegment`).
- Tidak ada perubahan pada proses Booking, Ticket, Travel Order, Finance, SPD, atau Notification Engine.
- Tidak menjalankan migration/seeder, tidak mengubah `.env` atau `PRD.md`, tidak mengakses Production, dan tidak melakukan commit/push/deploy.
