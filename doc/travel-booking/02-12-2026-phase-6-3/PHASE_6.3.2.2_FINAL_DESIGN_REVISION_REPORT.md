# PHASE 6.3.2.2 — FINAL BUSINESS & TECHNICAL DESIGN REVISION REPORT
## Passenger Travel Purpose & Independent SPD Journey Processing

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2.2 (Final Design Revision — Strictly Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Status:** **DESIGN REVISED — READY FOR FINAL REVIEW BEFORE IMPLEMENTATION**

---

## 1. Executive Summary

Revisi desain **Phase 6.3.2.2** telah diselesaikan secara menyeluruh terhadap seluruh lima dokumen desain Phase 6.3.2 (`BUSINESS_RULES`, `TECHNICAL_DESIGN`, `DATABASE_DESIGN`, `UI_UX_DESIGN`, dan `IMPACT_AND_RISK_ANALYSIS`) berdasarkan temuan audit kode aktual pada [PHASE_6.3.2.1_ARCHITECTURE_VALIDATION_REPORT.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2.1_ARCHITECTURE_VALIDATION_REPORT.md) serta keputusan bisnis resmi terbaru **BR-08** (*Pembatalan Travel Request Parsial SPD*).

Seluruh 5 temuan kritis dari audit 6.3.2.1 kini telah terselesaikan secara konsisten di seluruh dokumen desain tanpa mengubah source code, migrasi, database, maupun `PRD.md`.

---

## 2. Matriks Traceability Audit 6.3.2.1 → Revisi Desain 6.3.2.2

| No | Temuan Audit 6.3.2.1 | Revisi Desain yang Diterapkan | Dokumen yang Diperbarui | Status |
|---|---|---|---|---|
| 1 | **`ReconcileSpdRequestsCommand`** hanya mengecek `whereNotNull('spd_id')` sehingga berisiko menduplikasi SPD hasil Modal (`spd_id = NULL`). | Memperbarui desain command rekonsiliasi untuk mengecek `travelRequest` **dan** `travelRequests` via pivot `travel_request_spds`. | `TECHNICAL_DESIGN`, `IMPACT_AND_RISK_ANALYSIS` | **RESOLVED** |
| 2 | **`TravelRequestController::cancel()`** mengubah `spds.status = 'cancelled'` secara global saat `TR` dibatalkan. | Menerapkan keputusan final **BR-08**: menghapus mutasi pembatalan `Spd` dari `cancel()` sehingga `Spd` tetap `approved` dan hanya segmen terkait yang kembali tersedia. | `BUSINESS_RULES`, `TECHNICAL_DESIGN`, `IMPACT_AND_RISK_ANALYSIS` | **RESOLVED** |
| 3 | **Backfill `DEFAULT 'outbound'`** pada `travel_request_spds` berisiko memunculkan ulang data historis `PP`. | Mengubah default historis menjadi **`'full'`**, backfill `'one_way'` → `'outbound'`, `'pp'` → `'full'`, dan data ambigu tetap `'full'` tanpa menebak. | `DATABASE_DESIGN`, `TECHNICAL_DESIGN`, `IMPACT_AND_RISK_ANALYSIS` | **RESOLVED** |
| 4 | **Urutan DDL MySQL** berisiko error `Cannot drop index needed in a foreign key constraint`. | Menetapkan urutan DDL: buat `uk_tr_spds_req_spd_dir` (`travel_request_id`, `spd_id`, `journey_direction`) **terlebih dahulu** sebelum drop unique index lama. | `DATABASE_DESIGN`, `IMPACT_AND_RISK_ANALYSIS` | **RESOLVED** |
| 5 | **Konsumen `spd_id` / `$tr->spd`** (`show.blade.php`, `index.blade.php`, `TravelInquiryController::create()`, `TravelOrder`). | Menambahkan spesifikasi fallback wajib ke `$tr->spds` (termasuk kasus `spds->count() === 1` & `spd_id === NULL` di `show.blade.php`) sambil mempertahankan `spd()` untuk wrapper legacy. | `TECHNICAL_DESIGN`, `UI_UX_DESIGN`, `IMPACT_AND_RISK_ANALYSIS` | **RESOLVED** |
| 6 | **Penguncian Level Booking** (`TravelBooking::hasVerifiedTicketsOrOrders()`) ikut mengunci penumpang lain yang tiketnya belum terverifikasi. | Mengganti aturan penguncian menjadi **level `TravelRequestPassenger`** via `TravelRequestPassenger::isTravelPurposeLocked(): bool` berbasis `bookingServices` & `travel_tickets` milik penumpang tersebut. | `BUSINESS_RULES`, `TECHNICAL_DESIGN`, `UI_UX_DESIGN`, `IMPACT_AND_RISK_ANALYSIS` | **RESOLVED** |
| 7 | **`syncFromApprovedSpd()` Retry Saat Parsial** dapat menyinkronkan ulang `TR` Modal sebagai `PP` penuh. | Menetapkan `travel_request_spds` (`'full'`, `'outbound'`, `'inbound'`) sebagai *Single Source of Truth* dan melarang `syncFromApprovedSpd()` memodifikasi `TR` dengan `is_auto_synced = false` maupun membuat wrapper duplikat. | `BUSINESS_RULES`, `TECHNICAL_DESIGN` | **RESOLVED** |
| 8 | **Identitas Multi-Layanan Project Travel** (tidak boleh match nama karena `employee_id` nullable). | Menegaskan `travel_purpose` & `travel_purpose_source` disimpan dan dikelola per baris `TravelRequestPassenger` tanpa pencocokan nama. | `BUSINESS_RULES`, `TECHNICAL_DESIGN` | **RESOLVED** |

---

## 3. Ringkasan Implementasi BR-08 & Arsitektur Final

1. **Single Source of Truth (`travel_request_spds`):**
   - Pasangan `(spd_id, journey_direction)` dengan nilai `'full'`, `'outbound'`, `'inbound'` menentukan ketersediaan segmen secara atomik terhadap `TravelRequest` aktif (`deleted_at IS NULL AND status != 'cancelled'`).
   - State Transition Matrix 12 skenario telah dibakukan pada Seksi 1.2 [PHASE_6.3.2_TECHNICAL_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_TECHNICAL_DESIGN.md#L22-L37).
2. **Penerapan BR-08:**
   - Saat salah satu segmen (`TR-2` untuk `inbound`) dibatalkan via `TravelRequestController::cancel()`, `TR-2` menjadi `cancelled`, `Spd` asli tetap `approved`, `TR-1` (`outbound`) tetap aktif & terkunci, dan hanya `inbound` yang otomatis kembali tersedia di `#mergeSpdsModal`.
3. **Passenger-Level Locking & Audit Trail:**
   - `TravelRequestPassenger::isTravelPurposeLocked(): bool` hanya mengunci penumpang yang `TravelRequest`-nya `completed`/`cancelled` atau layanan/tiketnya sendiri sudah `ticketed` / `TravelOrder` / `is_verified = true`. Koreksi dilakukan dengan `lockForUpdate()` dan dicatat ke `system_activity_logs`.

---

## 4. Open Business Decisions & Risiko Tersisa

### 4.1 Open Business Decisions (5 Poin — Menunggu Konfirmasi User)
1. Definisi operasional resmi 6 kategori (`ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF`).
2. Aturan wajib `One Way` vs `PP` per kategori *(rekomendasi arsitektur: bebas memilih)*.
3. Keterkaitan `ROTA OFF` / `DEMOBILIZATION` dengan `LeaveRequest` *(rekomendasi arsitektur: independen)*.
4. Penempatan `spd.preferred_hotel` pada SPD `PP` yang dipisah *(rekomendasi arsitektur: ikut `outbound` saja)*.
5. Visibilitas `Travel Purpose` di `Travel Order Register` & ringkasan email internal Phase 6.2 *(terkonfirmasi tetap tidak masuk ke email vendor `mia@rapidinfrastruktur.com`)*.

### 4.2 Risiko Teknis yang Masih Tersisa
- **Tidak ada risiko blocker arsitektural tersisa.** Satu-satunya risiko operasional minor adalah apabila pada data historis Production terdapat inkonsistensi manual antara `spds.ticket_booking_plan` dan jumlah tiket yang sudah terbit; mitigasi migrasi dengan default aman `'full'` menjamin data lama tidak pernah muncul ulang secara salah di Modal.

---

## 5. Implementation Readiness Assessment

Desain **Phase 6.3.2 (Revisi 6.3.2.2)** dinyatakan **LAYAK DAN SIAP MASUK TAHAP FINAL REVIEW / IMPLEMENTATION PLANNING (Phase 6.3.3)** setelah User mengonfirmasi 5 *Open Business Questions* di atas (atau menyetujui rekomendasi arsitektur sementara untuk poin #2–#5).
