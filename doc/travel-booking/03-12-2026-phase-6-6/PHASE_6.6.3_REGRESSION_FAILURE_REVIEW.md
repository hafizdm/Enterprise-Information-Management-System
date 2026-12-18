# PHASE 6.6.3 — TARGETED REGRESSION FAILURE REVIEW

**Tanggal:** 2026-12-03
**Test yang Diperiksa:** `Tests\Feature\Travel\ManualBookingCreditLimitGateTest::test_travel_request_behavior_remains_unchanged`
**File Test:** `tests/Feature/Travel/ManualBookingCreditLimitGateTest.php` (baris 528–550)
**Route Target:** `travel.requests.store` (`POST /travel/requests` → `App\Http\Controllers\Travel\TravelRequestController::store`)
**Sifat Pemeriksaan:** Read-Only Investigation (tanpa perubahan source code, database, konfigurasi, atau test)

---

## 1. Ringkasan Eksekutif

Kegagalan `ManualBookingCreditLimitGateTest::test_travel_request_behavior_remains_unchanged` merupakan **masalah existing (pre-existing)** dan **bukan** dampak langsung maupun tidak langsung dari implementasi **Phase 6.6.3 (Vendor Credit Limit Warning)**.

Penyebab teknisnya adalah validasi wajib `passengers.*.travel_purpose` pada `TravelRequestController::store()` yang ditambahkan pada fitur sebelumnya (`2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table`), sedangkan payload test pada `ManualBookingCreditLimitGateTest.php` belum menyertakan field `travel_purpose`.

---

## 2. Hasil Eksekusi Terpisah (Isolated Run)

Perintah yang dijalankan:
```sh
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Travel/ManualBookingCreditLimitGateTest.php --filter test_travel_request_behavior_remains_unchanged --testdox
```

Output aktual:
- **Status:** `FAILURES! Tests: 1, Assertions: 3, Failures: 1.` (durasi `00:00.776`)
- **Assertion yang gagal:**
  ```
  Failed asserting that null is not null.
  C:\Users\it\Documents\projects\eims\tests\Feature\Travel\ManualBookingCreditLimitGateTest.php:548
  ```
- **Perilaku assertion:**
  - Baris 546 (`$response->assertStatus(302);`) **lulus** karena `POST travel.requests.store` mengembalikan HTTP `302` (redirect back akibat `ValidationException`).
  - Baris 548 (`$this->assertNotNull($newTr);`) **gagal** karena tidak ada record `TravelRequest` baru yang tersimpan di database (`$newTr` bernilai `null`).

---

## 3. Analisis Teknis (`travel.requests.store`)

1. **Routing (`routes/web.php:268-269`):**
   Route `travel.requests.store` diarahkan langsung ke `TravelRequestController::store(Request $request)`.
2. **Validasi Controller (`app/Http/Controllers/Travel/TravelRequestController.php:170-291`):**
   - Ketika payload `passengers` menyertakan `service_type`, controller masuk ke `$isUnifiedMode = true` (baris 171–173).
   - Pada baris 194, aturan validasi mewajibkan `travel_purpose`:
     ```php
     'passengers.*.travel_purpose' => ['required', \Illuminate\Validation\Rule::enum(PassengerTravelPurpose::class)],
     ```
   - Baris 291 memanggil `$validated = $validator->validate();`. Jika `passengers.0.travel_purpose` kosong, Laravel melempar `ValidationException` dan melakukan redirect `302` kembali ke halaman sebelumnya tanpa menyimpan `TravelRequest`.
3. **Payload Test (`tests/Feature/Travel/ManualBookingCreditLimitGateTest.php:528-544`):**
   - Payload pada `test_travel_request_behavior_remains_unchanged` mengirimkan `passengers[0]` dengan `passenger_name`, `id_card_type`, `id_card_number`, `service_type`, `ticket_booking_plan`, `origin`, `destination`, dan `departure_date`, **tanpa** menyertakan `travel_purpose`.
   - Pencarian di `ManualBookingCreditLimitGateTest.php` mengonfirmasi kata kunci `travel_purpose` tidak terdapat sama sekali di file test tersebut.

---

## 4. Perbandingan dengan Cakupan Perubahan Phase 6.6.3

Implementasi **Phase 6.6.3** hanya menyentuh file berikut:
- `app/Services/Notification/NotificationTypeRegistry.php`
- `app/Services/Notification/ThresholdEpisodeService.php`
- `app/Services/Travel/VendorCreditLimitService.php`
- `app/Services/Travel/TravelRfpService.php`
- `app/Http/Controllers/Travel/VendorQuotationController.php`
- `app/Http/Controllers/Travel/TravelBookingController.php`
- `tests/Feature/Notification/VendorCreditLimitWarningTest.php`
- `tests/Unit/Notification/Phase61DynamicNotificationUnitTest.php`

Phase 6.6.3 **tidak mengubah** `TravelRequestController.php`, `TravelRequestService.php`, `TravelRequest.php`, `TravelRequestPassenger.php`, `PassengerTravelPurpose`, maupun `routes/web.php`. Penambahan kolom dan validasi wajib `travel_purpose` berasal dari fase sebelumnya (`database/migrations/2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table.php`).

---

## 5. Kesimpulan

1. **Exception & Assertion yang Gagal:** `Failed asserting that null is not null.` pada `tests/Feature/Travel/ManualBookingCreditLimitGateTest.php:548` setelah `$response->assertStatus(302)` lulus karena redirect validasi.
2. **Penyebab Teknis:** Payload test `test_travel_request_behavior_remains_unchanged` tidak menyertakan field wajib `passengers.*.travel_purpose` yang divalidasi oleh `TravelRequestController::store()` (baris 194).
3. **Keterkaitan dengan Phase 6.6.3:** **Tidak berkaitan** sama sekali dengan implementasi Phase 6.6.3.
4. **Status & Rekomendasi:** Merupakan **masalah existing** pada fixture test lama (`ManualBookingCreditLimitGateTest.php`) sejak validasi `travel_purpose` diberlakukan pada `TravelRequestController::store()`. Tidak memerlukan perbaikan pada kode Phase 6.6.3; penyesuaian payload test dapat dilakukan terpisah apabila ingin memutakhirkan test suite `ManualBookingCreditLimitGateTest.php`.
