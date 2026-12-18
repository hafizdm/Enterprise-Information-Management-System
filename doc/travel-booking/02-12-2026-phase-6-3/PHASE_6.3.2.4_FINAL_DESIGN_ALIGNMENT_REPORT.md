# PHASE 6.3.2.4 — FINAL DESIGN ALIGNMENT REPORT
## Passenger Travel Purpose — EIMS Travel Management

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2.4 (Final Design Alignment — Strictly Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Status:** **DESIGN ALIGNED & CONSISTENT — READY FOR FINAL REVIEW BEFORE IMPLEMENTATION**

---

## 1. Dokumen yang Direvisi & Diselaraskan
Seluruh file pada `doc/travel-booking/02-12-2026-phase-6-3/`:
1. [PHASE_6.3.2_BUSINESS_RULES.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_BUSINESS_RULES.md)
2. [PHASE_6.3.2_TECHNICAL_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_TECHNICAL_DESIGN.md)
3. [PHASE_6.3.2_DATABASE_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_DATABASE_DESIGN.md)
4. [PHASE_6.3.2_UI_UX_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_UI_UX_DESIGN.md)
5. [PHASE_6.3.2_IMPACT_AND_RISK_ANALYSIS.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_IMPACT_AND_RISK_ANALYSIS.md)
6. Dokumen laporan ini: [PHASE_6.3.2.4_FINAL_DESIGN_ALIGNMENT_REPORT.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2.4_FINAL_DESIGN_ALIGNMENT_REPORT.md)

---

## 2. Keputusan Bisnis Final yang Diterapkan
- **Project Travel Request:** HRD Site mengisi manual `Travel Purpose` (`rota_on`, `rota_off`, `mobilization`, `demobilization`, `visit_on`, `visit_off`) pada masing-masing kartu Passenger (`.passenger-item`), tanpa field global di header, tanpa pencocokan identitas antar-kartu, dan tanpa sinkronisasi otomatis antar-kartu (termasuk ketika satu orang memiliki kartu Flight dan kartu Hotel terpisah).
- **SPD:** `Travel Purpose` ditentukan otomatis dan tetap dari `ticket_booking_plan` menggunakan pemetaan eksplisit (`pp`: Keberangkatan = `VISIT ON` / `visit_on`, Kepulangan = `VISIT OFF` / `visit_off`; `one_way`: Keberangkatan = `VISIT ON` / `visit_on`; nilai lain tidak diasumsikan sebagai `pp`). HRD dan HRD HO tidak dapat mengubah `Travel Purpose` SPD, dan `spds.purpose` tetap sebagai keterangan bebas.

---

## 3. Rancangan Database Final
- **Hanya menambah 2 kolom `NULLABLE` pada tabel `travel_request_passengers`:**
  - `travel_purpose VARCHAR(30) NULL` (ber-index `idx_trp_travel_purpose`)
  - `return_travel_purpose VARCHAR(30) NULL`
- **Tidak ada perubahan** pada tabel `spds`, `travel_requests`, `travel_request_spds`, `travel_bookings`, `travel_orders`, atau `travel_rfps`.
- **Tidak ada master table atau seeder baru** (6 pilihan dikelola via PHP Backed Enum `App\Enums\Travel\PassengerTravelPurpose`).
- **Data historis** tetap `NULL` tanpa backfill asumtif.

---

## 4. Cara Kerja Travel Purpose (Project Travel & SPD)
- **Project Travel:** `create.blade.php` menampilkan dropdown `passengers[i][travel_purpose]` per kartu `.passenger-item` (reset ke opsi kosong saat klon baris baru) dan disimpan oleh `TravelRequestService::createProjectTravelRequest()` langsung ke baris `travel_request_passengers` masing-masing (`return_travel_purpose = null`).
- **SPD:** `TravelRequestService::syncPassengerFromEmployee()` mengisi otomatis `travel_purpose` (`'visit_on'`) dan `return_travel_purpose` (`'visit_off'` khusus `'pp'`, `null` untuk `'one_way'`) via `match ($normalizedPlan)` eksplisit. Pada UI detail/booking, helper `TravelRequestPassenger::resolveTravelPurposeForSegment($tripSegment)` menampilkan `VISIT ON` untuk segmen `departure` dan `VISIT OFF` untuk segmen `return`.

---

## 5. Business Process Lama yang Secara Eksplisit Dipertahankan
Seluruh alur eksisting dipertahankan 100% tanpa refactoring: Central Travel Queue, `+ SPD Request Travel` (`#mergeSpdsModal`), pembuatan & approval 2 tahap SPD, SPD auto-sync (selain pengisian 2 kolom `Travel Purpose`), Project Travel flow, Vendor Inquiry & Quotation, Booking & Ticket Verification, Travel Order, Finance/RFP/Credit Limit/Payment, Notification Engine Phase 6.1–6.2, dan email vendor (`mia@rapidinfrastruktur.com`).

---

## 6. Rancangan Lama yang Dinyatakan Superseded
Catatan historis tetap terjaga pada dokumen sebelumnya, dengan status **SUPERSEDED (Di Luar Scope Phase 6.3 Saat Ini)**:
- Pemisahan SPD `PP` menjadi dua baris pada Central Travel Queue / `#mergeSpdsModal`.
- `journey_direction` dan perubahan pivot `travel_request_spds` (`uk_tr_spds_req_spd_dir`).
- Perubahan `travel_requests.spd_id = NULL` dan `ReconcileSpdRequestsCommand`.
- **BR-08** (pembatalan parsial per segmen SPD), input manual `spds.travel_purpose`, dan fitur koreksi HRD HO terhadap `Travel Purpose` SPD.

---

## 7. Hasil Pemeriksaan Konsistensi Lintas Dokumen
Kelima dokumen (`BUSINESS_RULES`, `TECHNICAL_DESIGN`, `DATABASE_DESIGN`, `UI_UX_DESIGN`, dan `IMPACT_AND_RISK_ANALYSIS`) telah diperiksa dan **100% KONSISTEN** tanpa pernyataan yang saling bertentangan.

---

## 8. Konfirmasi Read-Only
Dikonfirmasi bahwa **tidak ada perubahan source code, database, migration, seeder, `.env`, `PRD.md`, maupun akses ke Production**. Pekerjaan berhenti di tahap dokumentasi desain untuk menunggu final review dan persetujuan implementasi dari User.
