# Phase 6.6.3 — Targeted Regression Failure Review

**Tanggal Investigasi:** 4 Desember 2026  
**Target Test:** `Tests\Feature\Travel\ManualBookingCreditLimitGateTest::test_travel_request_behavior_remains_unchanged`  
**Status:** Investigasi selesai (belum ada perubahan kode sesuai instruksi).

---

## 1. Error Aktual dan Assertion yang Gagal

Eksekusi terpisah:

```powershell
php -d memory_limit=1024M vendor/bin/phpunit --filter test_travel_request_behavior_remains_unchanged tests/Feature/Travel/ManualBookingCreditLimitGateTest.php
```

**Hasil:** `1 test, 3 assertions, 1 failure`
- **File:** `tests/Feature/Travel/ManualBookingCreditLimitGateTest.php`
- **Baris:** `548`
- **Pesan Error:** `Failed asserting that null is not null.`

---

## 2. Root Cause Berdasarkan Bukti Kode & Test

1. Pada [`app/Http/Controllers/Travel/TravelRequestController.php`](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php#L194) baris **194**, jalur pembuatan Project Travel Request (`project_id` terisi) mewajibkan field `travel_purpose` untuk setiap penumpang:
   ```php
   'passengers.*.travel_purpose' => ['required', \Illuminate\Validation\Rule::enum(PassengerTravelPurpose::class)],
   ```
2. Pada [`tests/Feature/Travel/ManualBookingCreditLimitGateTest.php`](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/ManualBookingCreditLimitGateTest.php#L528-L549) baris **528–544**, test mengirimkan `POST route('travel.requests.store')` dengan `project_id`, namun payload `passengers[0]` **tidak menyertakan `travel_purpose`**.
3. Validasi gagal pada `passengers.0.travel_purpose`, sehingga Laravel melakukan redirect `302` kembali dengan error validasi (membuat `$response->assertStatus(302)` di baris `546` tetap lolos), tetapi record `TravelRequest` baru tidak tersimpan ke database. Akibatnya `$newTr` di baris `547` bernilai `null` dan gagal pada `$this->assertNotNull($newTr)` di baris `548`.

---

## 3. Hubungan Kegagalan dengan Phase 6.6.3

- **Tidak disebabkan oleh Phase 6.6.3.**
- Kegagalan merupakan **pre-existing test payload mismatch / regression yang sudah ada sebelumnya** akibat penambahan rule `'required'` pada `passengers.*.travel_purpose` di `TravelRequestController::store()` yang belum diperbarui pada payload `ManualBookingCreditLimitGateTest::test_travel_request_behavior_remains_unchanged`.
- `TravelRequestController.php` tidak memiliki integrasi maupun pemanggilan `ThresholdEpisodeService` (Phase 6.6.3).

---

## 4. Dampak terhadap Tujuh Mutation Points Phase 6.6.3

Seluruh **7 mutation points** `ThresholdEpisodeService::evaluateVendorCreditLimitAfterCommit(...)` tetap terpasang dan sesuai desain (berjalan via `DB::afterCommit` dengan `try/catch` non-blocking, tanpa menyentuh `TravelRequestController::store()`):

1. `app/Http/Controllers/Travel/TravelBookingController.php:573-574` (update booking)
2. `app/Http/Controllers/Travel/TravelBookingController.php:1127-1128` (manual booking)
3. `app/Http/Controllers/Travel/TravelBookingController.php:1582-1583` (cancel booking)
4. `app/Http/Controllers/Travel/VendorQuotationController.php:449-450` (select quotation)
5. `app/Services/Travel/TravelRfpService.php:180-181` (create RFP)
6. `app/Services/Travel/TravelRfpService.php:279-280` (mark RFP as paid)
7. `app/Services/Travel/VendorCreditLimitService.php:288-289` (update credit limit)

---

## 5. Rekomendasi Perbaikan Paling Minimal

Tambahkan `'travel_purpose' => 'business_trip'` (atau nilai valid dari `App\Enums\Travel\PassengerTravelPurpose`, misalnya `'rota_on'`) pada array `passengers[0]` di [`tests/Feature/Travel/ManualBookingCreditLimitGateTest.php`](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/ManualBookingCreditLimitGateTest.php#L532-L543).  
Tidak diperlukan perubahan pada `TravelRequestController` maupun implementasi Phase 6.6.3.

---

## 6. Kesiapan Pengujian Operasional Phase 6.6

**Aman untuk melanjutkan pengujian operasional Phase 6.6.** Kegagalan test di atas murni berasal dari payload test lama `ManualBookingCreditLimitGateTest` yang belum menyertakan `travel_purpose`, dan tidak berkaitan dengan `ThresholdEpisodeService`, `VendorCreditLimitService`, maupun ketujuh mutation points Phase 6.6.3.
