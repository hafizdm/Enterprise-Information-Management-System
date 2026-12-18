# PHASE 6.3.2 — CROSS-MODULE IMPACT & RISK ANALYSIS (ALIGNED 6.3.2.4)
## Travel Purpose for Project Travel Request & SPD

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2 (Final Design Alignment 6.3.2.4 — Strictly Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)

---

## 1. Matriks Dampak Lintas Modul

| No | Area / Modul | Dampak | Keterangan |
|---|---|---|---|
| 1 | **Project Travel Request** (`create.blade.php`, `TravelRequestController::store()`, `createProjectTravelRequest()`) | **Additive** | Menambahkan dropdown `passengers[i][travel_purpose]` per kartu Passenger dan menyimpannya ke `travel_request_passengers.travel_purpose`. |
| 2 | **SPD Creation & Approval** (`SpdController`, `SpdApprovalController`, `spds/create.blade.php`) | **Tidak Diubah** | Workflow pembuatan, approval 2 tahap, `spds.purpose`, dan `spd_limit` tetap utuh. |
| 3 | **SPD Auto-Sync** (`TravelRequestService::syncPassengerFromEmployee()`) | **Additive Minimal** | Menetapkan `travel_purpose` (`'visit_on'`) & `return_travel_purpose` (`'visit_off'` khusus `'pp'`, `null` untuk `'one_way'`) secara eksplisit dari `ticket_booking_plan`. |
| 4 | **Central Travel Queue & `+ SPD Request Travel`** (`index.blade.php`, `#mergeSpdsModal`, `mergeApprovedSpds()`, `ReconcileSpdRequestsCommand`) | **Tidak Diubah** | Antrean dan penggabungan SPD tetap berjalan sesuai kode eksisting. |
| 5 | **Detail Travel Request & Booking** (`show.blade.php`, `bookings/show.blade.php`) | **Additive Read-Only** | Menampilkan badge `Travel Purpose` tanpa fitur edit SPD. |
| 6 | **Vendor Inquiry & Quotation** (`TravelInquiryController`, `VendorQuotationController`, `emails/travel/*`) | **Tidak Diubah** | Email vendor `mia@rapidinfrastruktur.com` tidak diubah dan tidak menampilkan `Travel Purpose`. |
| 7 | **Booking, Ticket Verification & Travel Order** (`TravelBookingController`, `TravelOrderService`) | **Tidak Diubah** | Tidak ada perubahan logika booking, tiket, maupun penerbitan `TravelOrder`. |
| 8 | **Finance, RFP, Credit Limit & Payment** (`TravelRfpService`, `VendorCreditLimitService`, VOR, Payment Report) | **Tidak Diubah** | Kalkulasi finansial dan laporan keuangan tetap 100% utuh. |
| 9 | **Notification Engine Phase 6.1 & 6.2** | **Tidak Diubah** | Pengiriman via `eims-notification@rapidinfrastruktur.com` tidak diubah. |

---

## 2. Risiko & Mitigasi Teknis

| ID | Risiko | Mitigasi |
|---|---|---|
| **R-01** | Asumsi keliru apabila nilai `ticket_booking_plan` bukan `'one_way'` langsung dianggap `'pp'`. | Menggunakan `match ($normalizedPlan)` eksplisit untuk `'pp'` dan `'one_way'` (selain itu `null`). |
| **R-02** | Payload test Travel existing (`TravelRequestTest`, `TravelRiiImplementationTest`, dll.) tidak mengirim `travel_purpose`. | Kolom DB dibuat `NULLABLE`; validasi controller disesuaikan dengan mode form UI atau fixture test diperbarui secara terkontrol saat implementasi. |
| **R-03** | Data historis bernilai `NULL` memicu error `ValueError` saat rendering enum. | Selalu gunakan `PassengerTravelPurpose::tryFrom((string) $val)` dengan fallback `-`. |
