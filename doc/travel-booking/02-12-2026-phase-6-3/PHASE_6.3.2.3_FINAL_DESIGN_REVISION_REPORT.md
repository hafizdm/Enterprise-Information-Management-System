# PHASE 6.3.2.3 — FINAL DESIGN REVISION REPORT
## Travel Purpose for Project Travel Request & SPD

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2.3 (Final Design Revision — Strictly Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Status:** **DESIGN REVISED — WAITING FOR USER APPROVAL BEFORE IMPLEMENTATION PLANNING**

---

## 1. Executive Summary

Revisi desain **Phase 6.3.2.3** telah diselesaikan secara menyeluruh terhadap seluruh lima dokumen desain Phase 6.3.2 sesuai arah keputusan bisnis terbaru dari User. Ruang lingkup desain kini **dipersempit dan disederhanakan secara tegas** menjadi hanya:
1. Penambahan **`Travel Purpose`** manual per Passenger pada **Project Travel Request** (`/travel/requests/create`).
2. Penambahan **`Travel Purpose`** otomatis dan tetap (immutable) pada **SPD** berdasarkan `ticket_booking_plan` (`pp` → `VISIT ON` / `VISIT OFF`; `one_way` → `VISIT ON`).

Seluruh rancangan pemisahan SPD `PP` menjadi dua pilihan antrean independen pada Central Travel Queue / Modal `#mergeSpdsModal` dari Phase 6.3.2–6.3.2.2 telah **dikeluarkan dan dinyatakan tidak berlaku**, sehingga alur Central Travel Queue, `+ SPD Request Travel`, SPD Approval, Booking, Ticketing, Travel Order, Finance/RFP, Vendor Credit Limit, dan Notification Engine Phase 6.1–6.2 tetap utuh 100%.

---

## 2. Ruang Lingkup Final Phase 6.3

| Item | Masuk Scope Phase 6.3? | Keterangan |
|---|---|---|
| Input manual `Travel Purpose` per Passenger pada Project Travel Request (`6` kategori resmi) | **YA** | Dropdown per kartu `.passenger-item`, wajib diisi HRD Site, tanpa field global. |
| Penetapan otomatis `Travel Purpose` SPD (`pp` = `visit_on`/`visit_off`, `one_way` = `visit_on`) | **YA** | Diisi otomatis saat `syncPassengerFromEmployee()`, tidak dapat diedit HRD/HRD HO. |
| Pemisahan SPD `PP` di Central Travel Queue / Modal `#mergeSpdsModal` | **TIDAK (Dikeluarkan)** | Dihapus dari scope; Central Travel Queue tetap seperti kondisi eksisting. |
| Perubahan alur `SpdController`, `SpdApprovalController`, `Booking`, `Ticket`, `TravelOrder`, `Finance`, `Notification` | **TIDAK** | Tetap utuh 100% sesuai kode aktual. |

---

## 3. Keputusan Bisnis Final

1. **Project Travel Request:** HRD Site memilih manual per Passenger (`rota_on`, `rota_off`, `mobilization`, `demobilization`, `visit_on`, `visit_off`); tidak ada field global di header; satu request boleh berisi beragam tujuan; tidak menggunakan pencocokan nama untuk identitas Passenger.
2. **SPD:** Otomatis & tetap berdasarkan `ticket_booking_plan` (`pp` → Outbound `visit_on`, Inbound `visit_off`; `one_way` → Outbound `visit_on`); tidak ada pilihan manual di `/spds/create`; tidak dapat diubah HRD/HRD HO; `spds.purpose` (narasi bebas) dan approval 2 tahap tetap utuh.

---

## 4. Hasil Investigasi Repository Aktual (Menjawab 7 Pertanyaan Validasi Khusus)

1. **Bagaimana Travel Purpose Project Travel disimpan per Passenger ketika satu orang memiliki beberapa layanan?**
   - Pada [create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/create.blade.php#L75-L291) dan `TravelRequestService::createProjectTravelRequest()`, setiap baris `.passenger-item` (baik Flight, Hotel, maupun Transportasi) disimpan sebagai 1 baris mandiri pada `travel_request_passengers`, dan form UI pengisian manual tidak mengisi `employee_id` (`NULL`). Karena pencocokan berdasarkan nama dilarang dan tidak ada master tabel passenger terpisah, nilai `travel_purpose` disimpan per baris `travel_request_passengers` melalui `passengers[i][travel_purpose]`.
2. **Bagaimana sistem menentukan `VISIT ON` dan `VISIT OFF` pada SPD `PP` tanpa mengubah alur antrean?**
   - Investigasi membuktikan 1 SPD `PP` hanya menghasilkan **1 baris Flight** di `travel_request_passengers` (`ticket_booking_plan = 'pp'`), sedangkan pemisahan arah perjalanan sudah tersedia di hilir pada `VendorQuotationService.trip_segment`, `TravelBookingService.trip_segment` (`'departure'` vs `'return'`), `TravelTicket.trip_direction`, dan `TravelOrder.trip_segment`.
   - Solusi minimal: menyimpan **`travel_purpose = 'visit_on'`** dan **`return_travel_purpose = 'visit_off'`** pada `travel_request_passengers` (ketika `ticket_booking_plan = 'pp'`), lalu menyediakan helper `resolveTravelPurposeForSegment(?string $tripSegment)` untuk memetakan `'departure'` → `VISIT ON` dan `'return'` → `VISIT OFF`.
3. **Pada tahap mana nilai Travel Purpose SPD diteruskan ke Travel Request Passenger?**
   - Diteruskan otomatis pada `TravelRequestService::syncPassengerFromEmployee()` ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L646-L779)), yang dipanggil oleh `syncFromApprovedSpd()`, `mergeApprovedSpds()`, dan `syncPassengersForRequest()`.
4. **Bagaimana memastikan HRD/HRD HO tidak dapat mengubah Travel Purpose SPD?**
   - Tidak ada input `travel_purpose` pada `/spds/create`, tidak ada input pada `#mergeSpdsModal`, tidak ada UI/endpoint edit pada `travel.requests.show` untuk SPD, dan `syncPassengerFromEmployee()` selalu menurunkan nilai secara deterministik dari `$spd->ticket_booking_plan`.
5. **Bagaimana menangani SPD historis yang belum memiliki Travel Purpose?**
   - Kedua kolom baru bersifat `NULLABLE`. Data historis tetap `NULL` (ditampilkan aman sebagai `-`) atau untuk SPD historis dapat diturunkan deterministik dari `spds.ticket_booking_plan` saat `syncPassengersForRequest()` berjalan tanpa risiko menebak.
6. **Apakah perubahan database benar-benar diperlukan?**
   - **YA, perubahan minimal hanya 2 kolom `NULLABLE` pada `travel_request_passengers`:** `travel_purpose VARCHAR(30) NULL` (index `idx_trp_travel_purpose`) dan `return_travel_purpose VARCHAR(30) NULL`. Tabel `spds`, `travel_requests`, dan `travel_request_spds` **tidak perlu diubah**.
7. **Bagaimana menjaga agar Finance, RFP, booking, ticketing, dan laporan yang sudah berjalan tidak terganggu?**
   - Tidak menyentuh `VendorCreditLimitService`, `TravelOrderService`, `TravelRfpService`, `VendorOutstandingReportService`, `VendorPaymentReportService`, `TravelBookingController`, `VendorQuotationController`, maupun email vendor `mia@rapidinfrastruktur.com`.

---

## 5. Perubahan pada Masing-Masing dari 5 Dokumen Desain

| Dokumen | Ringkasan Revisi 6.3.2.3 |
|---|---|
| [PHASE_6.3.2_BUSINESS_RULES.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_BUSINESS_RULES.md) | Menghapus aturan pemisahan SPD PP & koreksi HRD HO; menetapkan BR-01..BR-04 (manual Project Travel per Passenger; otomatis & tetap `visit_on`/`visit_off` untuk SPD); mencatat BR-08 sebagai *Superseded*. |
| [PHASE_6.3.2_TECHNICAL_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_TECHNICAL_DESIGN.md) | Menjelaskan investigasi `trip_segment` aktual, desain `travel_purpose` + `return_travel_purpose` + `resolveTravelPurposeForSegment()`, penerusan di `syncPassengerFromEmployee()`, dan jaminan immutability SPD. |
| [PHASE_6.3.2_DATABASE_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_DATABASE_DESIGN.md) | Menghapus seluruh perubahan pada `spds`, `travel_request_spds`, dan `journey_direction`; hanya menambah `travel_purpose` & `return_travel_purpose` (`VARCHAR(30) NULL`) pada `travel_request_passengers`. |
| [PHASE_6.3.2_UI_UX_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_UI_UX_DESIGN.md) | Mempertahankan `/spds/create` dan `#mergeSpdsModal` 100% utuh; hanya menambah dropdown wajib per `.passenger-item` pada `/travel/requests/create` dan tampilan read-only pada `show.blade.php` / booking. |
| [PHASE_6.3.2_IMPACT_AND_RISK_ANALYSIS.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_IMPACT_AND_RISK_ANALYSIS.md) | Memperbarui matriks dampak (hanya Project Travel, `syncPassengerFromEmployee()`, dan tampilan read-only) serta mitigasi risiko backward compatibility test lama. |

---

## 6. Matriks Konsistensi Lintas Dokumen

| Aspek | Business Rules | Technical Design | Database Design | UI/UX Design | Impact Analysis | Status |
|---|---|---|---|---|---|---|
| Project Travel manual per Passenger | Ya (`BR-02`) | `store()` + `createProjectTravelRequest()` | `travel_purpose VARCHAR(30) NULL` | Dropdown per `.passenger-item` | Terdaftar (Additive) | **KONSISTEN** |
| SPD otomatis (`pp`=`visit_on`/`visit_off`, `one_way`=`visit_on`) | Ya (`BR-03`) | `syncPassengerFromEmployee()` + `resolveTravelPurposeForSegment()` | `travel_purpose` + `return_travel_purpose` | Tidak ada input di SPD/Modal | Terdaftar (Minimal) | **KONSISTEN** |
| SPD Purpose tidak dapat diubah | Ya (`BR-03.3`) | Immutability guard | Tidak ada kolom edit SPD | Tidak ada tombol edit SPD | Terjaga | **KONSISTEN** |
| Central Travel Queue & Modal `+ SPD Request Travel` utuh | Ya (`BR-04`) | Tidak diubah | `travel_request_spds` tidak diubah | `#mergeSpdsModal` tidak diubah | Tidak berubah | **KONSISTEN** |

---

## 7. Daftar Desain Lama yang Dinyatakan Tidak Berlaku

1. Pemisahan SPD `PP` menjadi dua pilihan baris terpisah (`outbound` & `inbound`) pada Central Travel Queue / Modal `#mergeSpdsModal`.
2. Penambahan checkbox outbound/inbound dan dropdown `Travel Purpose` manual pada Modal `#mergeSpdsModal`.
3. Penambahan field `Travel Purpose` manual pada form `/spds/create` (`spds.travel_purpose`).
4. Pengubahan/koreksi `Travel Purpose` SPD oleh HRD HO dan aturan penguncian koreksi SPD (`travel_purpose_source`, `isTravelPurposeLocked()`).
5. Perubahan struktur pivot `travel_request_spds` (`journey_direction`, `uk_tr_spds_req_spd_dir`), `travel_requests.spd_id = NULL`, dan perubahan `ReconcileSpdRequestsCommand`.
6. Perubahan alur pembatalan SPD (`BR-08`) — tetap tercatat dalam histori dokumentasi Phase 6.3.2.2, namun tidak menjadi bagian dari implementasi Phase 6.3 karena pemisahan segmen antrean SPD telah dikeluarkan.

---

## 8. Risiko & Pertanyaan Bisnis yang Masih Terbuka

- **Risiko Utama:** Payload unit test Project Travel existing yang tidak mengirim `travel_purpose` akan gagal bila validasi dibuat `required` tanpa memperbarui test fixture atau menjaga kompatibilitas mode legacy.
- **Pertanyaan Terbuka (Menunggu Konfirmasi User):**
  1. Definisi operasional resmi 6 kategori (`ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF`).
  2. Aturan wajib `One Way` vs `PP` berdasarkan kategori pada Project Travel.
  3. Keterkaitan dengan `LeaveRequest`.
  4. Nilai `Travel Purpose` untuk baris tamu **Hotel** (`ticket_booking_plan = 'hotel'`) yang terbentuk dari SPD `PP` (`visit_on` atau `NULL`).
  5. Kebutuhan tampilan kolom/filter pada `Travel Order Register` dan ringkasan email internal Phase 6.2.

---

## 9. Konfirmasi Read-Only

Dikonfirmasi bahwa **0 file source code PHP/Blade/JS diubah**, **0 migration/seeder dibuat atau dijalankan**, serta **database, `.env`, dan `PRD.md` tidak disentuh**.

---

## 10. Rekomendasi Kesiapan Implementation Planning

Desain **Phase 6.3.2.3** sudah **sangat ramping, non-invasif, konsisten di kelima dokumen, dan SIAP masuk tahap Implementation Planning (Phase 6.3.3)** begitu User menyetujui revisi desain ini (dan mengonfirmasi perlakuan baris Hotel SPD `PP` serta visibilitas di `Travel Order Register` / notifikasi Phase 6.2).
