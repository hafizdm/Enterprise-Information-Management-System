# PHASE 6.3.2 — TECHNICAL DESIGN SPECIFICATION (ALIGNED 6.3.2.4)
## Passenger Travel Purpose for Project Travel Request & SPD

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2 (Final Design Alignment 6.3.2.4 — Strictly Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Status:** **FINAL DESIGN ALIGNED — READY FOR IMPLEMENTATION REVIEW**

---

## 1. Desain Penyimpanan & Pemetaan Nilai

### 1.1 Enum Resmi (`App\Enums\Travel\PassengerTravelPurpose`)
Menggunakan PHP 8.1+ Backed Enum (`string`) dengan 6 case resmi:
- `ROTA_ON = 'rota_on'` (`ROTA ON`)
- `ROTA_OFF = 'rota_off'` (`ROTA OFF`)
- `MOBILIZATION = 'mobilization'` (`MOBILIZATION`)
- `DEMOBILIZATION = 'demobilization'` (`DEMOBILIZATION`)
- `VISIT_ON = 'visit_on'` (`VISIT ON`)
- `VISIT_OFF = 'visit_off'` (`VISIT OFF`)

### 1.2 Project Travel Request (`TravelRequestController::store()` & `TravelRequestService::createProjectTravelRequest()`)
- Setiap kartu `.passenger-item` pada `/travel/requests/create` mengirim `passengers[i][travel_purpose]`.
- **Tanpa pencocokan identitas & tanpa sinkronisasi antar-kartu:** Setiap kartu disimpan langsung ke baris `travel_request_passengers` masing-masing (`travel_purpose` = input HRD Site, `return_travel_purpose = null`).
- Tidak ada field `Travel Purpose` di header `travel_requests`.
- Pada `TravelRequestController::store()`, validasi `passengers.*.travel_purpose` ditambahkan pada mode form UI (`Rule::enum(PassengerTravelPurpose::class)`), sambil menjaga kompatibilitas test payload lama bila diperlukan.

### 1.3 SPD Otomatis (`TravelRequestService::syncPassengerFromEmployee()`)
- Form `/spds/create`, `SpdController`, dan `SpdApprovalController` **tidak diubah**.
- Ketika `syncPassengerFromEmployee(TravelRequest $travelRequest, Spd $spd)` berjalan (dipanggil oleh `syncFromApprovedSpd()`, `mergeApprovedSpds()`, dan `syncPassengersForRequest()`), sistem menentukan `Travel Purpose` secara **eksplisit** berdasarkan `$spd->ticket_booking_plan`:

```php
$normalizedPlan = strtolower(trim((string) ($spd->ticket_booking_plan ?? '')));

$travelPurpose = match ($normalizedPlan) {
    'pp', 'one_way' => PassengerTravelPurpose::VISIT_ON->value,
    default => null,
};

$returnTravelPurpose = match ($normalizedPlan) {
    'pp' => PassengerTravelPurpose::VISIT_OFF->value,
    'one_way' => null,
    default => null,
};
```

> [!IMPORTANT]
> **Pemetaan Eksplisit:** Sistem **tidak pernah** menganggap semua nilai selain `'one_way'` sebagai `'pp'`. Hanya `'pp'` yang mendapat `return_travel_purpose = 'visit_off'`, dan hanya `'pp'` atau `'one_way'` yang mendapat `travel_purpose = 'visit_on'`.

- Nilai tersebut ditulis ke baris `TravelRequestPassenger` SPD:
  - Pada `$flightData` (ketika `needsFlight` atau fallback non-plane/non-hotel): `'travel_purpose' => $travelPurpose`, `'return_travel_purpose' => $returnTravelPurpose`.
  - Pada `$hotelData` (ketika `needsHotel`): `'travel_purpose' => $travelPurpose`, `'return_travel_purpose' => null`.
- **Immutability SPD:** Tidak ada endpoint/UI edit untuk `Travel Purpose` SPD. HRD maupun HRD HO tidak dapat mengubah nilainya.

### 1.4 Helper Resolusi Segmen (`TravelRequestPassenger::resolveTravelPurposeForSegment()`)
Untuk menampilkan tujuan perjalanan pada segmen keberangkatan (`'departure'`) vs kepulangan (`'return'`) di detail booking/order SPD `PP`:
```php
public function resolveTravelPurposeForSegment(?string $tripSegment = null): ?string
{
    if ($tripSegment === 'return' && $this->return_travel_purpose !== null) {
        return $this->return_travel_purpose;
    }

    return $this->travel_purpose;
}
```
- `trip_segment = 'departure'` (atau `null`): mengembalikan `'visit_on'` (`VISIT ON`) pada SPD `pp`/`one_way`, atau nilai manual HRD Site pada Project Travel.
- `trip_segment = 'return'`: mengembalikan `'visit_off'` (`VISIT OFF`) pada SPD `pp`, atau nilai manual HRD Site pada Project Travel (`return_travel_purpose = null`).

---

## 2. Desain Lama yang Dinyatakan Superseded (Di Luar Scope)

Seluruh rancangan dari 6.3.2–6.3.2.2 terkait pemisahan SPD `PP` di Central Travel Queue (`journey_direction`, perubahan pivot `travel_request_spds`, `travel_requests.spd_id = NULL`, perubahan `ReconcileSpdRequestsCommand`, pembatalan parsial segmen **BR-08**, input manual SPD, dan koreksi HRD HO) **dinyatakan tidak berlaku dan tidak menjadi bagian dari implementasi Phase 6.3 saat ini**.
