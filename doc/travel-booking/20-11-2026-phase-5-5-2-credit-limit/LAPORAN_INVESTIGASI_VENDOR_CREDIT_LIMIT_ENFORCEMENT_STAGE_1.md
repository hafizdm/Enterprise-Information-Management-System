# LAPORAN INVESTIGASI TEKNIS: VENDOR CREDIT LIMIT ENFORCEMENT (STAGE 1)
**Project:** EIMS — Rapid Infrastruktur Indonesia  
**Modul:** Travel Management & Finance Integration  
**Fase:** Phase 5.5.2 (Vendor Credit Limit Enforcement — Stage 1)  
**Peran:** Senior Laravel Software Architect & Senior Backend Engineer  
**Tanggal Investigasi:** 20 November 2026  
**Status Task:** READ-ONLY TECHNICAL INVESTIGATION COMPLETED  

---

## DAFTAR ISI

1. [Executive Summary](#1-executive-summary)
2. [Existing Vendor Credit Limit Architecture](#2-existing-vendor-credit-limit-architecture)
3. [Quotation Lifecycle Mapping](#3-quotation-lifecycle-mapping)
4. [Booking Confirmation Lifecycle Mapping](#4-booking-confirmation-lifecycle-mapping)
5. [Travel Order Lifecycle Mapping](#5-travel-order-lifecycle-mapping)
6. [RFP Lifecycle Mapping](#6-rfp-lifecycle-mapping)
7. [Payment Lifecycle Mapping](#7-payment-lifecycle-mapping)
8. [Existing Credit Limit Calculation](#8-existing-credit-limit-calculation)
9. [Reserved Credit Feasibility Analysis](#9-reserved-credit-feasibility-analysis)
10. [Proposed Credit Conversion Flow](#10-proposed-credit-conversion-flow)
11. [Cancellation and Edge Case Analysis](#11-cancellation-and-edge-case-analysis)
12. [Concurrency and Transaction Safety](#12-concurrency-and-transaction-safety)
13. [Access Control and Information Visibility](#13-access-control-and-information-visibility)
14. [Gap Analysis](#14-gap-analysis)
15. [Recommended Implementation Architecture](#15-recommended-implementation-architecture)
16. [Recommended Implementation Sequence](#16-recommended-implementation-sequence)
17. [Regression Test Recommendations](#17-regression-test-recommendations)
18. [Final Conclusions](#18-final-conclusions)

---

## 1. EXECUTIVE SUMMARY

### 1.1 Konteks & Tujuan Investigasi
Investigasi teknis mendalam (read-only) ini dilakukan untuk memetakan seluruh siklus hidup (*lifecycle*) pengelolaan dan penegakan batas kredit vendor (*Vendor Credit Limit Enforcement*) pada sistem EIMS Travel Management. Fokus utama investigasi adalah merancang perluasan sistem dari fase 5.5.1 (di mana proteksi kredit hanya aktif saat pembentukan RFP) menuju fase 5.5.2 (penegakan kredit di hulu pada tahap *Quotation Selection* dan *Booking Confirmation* melalui konsep *Reserved Credit*).

### 1.2 Temuan Inti Arsitektural
1. **Titik Hulu Reservasi Kredit (Quotation Selection):**
   Pada saat GA HO menyetujui paket kuotasi (`VendorQuotationController::select()`), sistem secara otomatis langsung membuat entitas `TravelBooking` dengan status `confirmed` dan `TravelBookingService` dengan status `booked`. Di titik inilah komitmen finansial pertama kali terjadi kepada vendor tertentu.
2. **Ketiadaan Travel Order di Tahap Awal:**
   Entitas `travel_orders` **belum ada** saat kuotasi dipilih maupun saat booking dibuat. `travel_orders` baru terbentuk setelah tiket fisik diunggah dan diverifikasi (`TravelBookingController::issueTicket()` $\rightarrow$ `TravelOrderService::createOrUpdateFromVerifiedTicket()`). Oleh karena itu, *Reserved Credit* **tidak dapat** dihitung hanya berbasis tabel `travel_orders`, melainkan harus memperhitungkan layer `travel_booking_services` / `travel_bookings`.
3. **Basis Pajak yang Konsisten (DPP / Exclude VAT):**
   Nominal pada kuotasi (`estimated_cost`), booking (`actual_cost`), dan order (`travel_orders.amount`) adalah harga bersih tiket/layanan (*DPP basis*). Pajak Pertambahan Nilai (PPN 1.1%) baru dihitung ketika GA HO membuat RFP (`TravelTaxConfigService::calculateVat`). Ini membuktikan bahwa basis perhitungan *Reserved Credit* dan *Used Credit* sudah seragam, yaitu **bersih sebelum PPN (DPP)**.
4. **Kesiapan Concurrency Locking:**
   Sistem eksisting telah menerapkan pola transaksi tangguh menggunakan `DB::transaction(..., 3)` dan `lockForUpdate()` pada entitas vendor dan RFP. Pola ini dapat diperluas secara mulus ke proses pemilihan kuotasi dan pembatalan booking untuk mencegah *race condition* dan *over-limit credit*.

---

## 2. EXISTING VENDOR CREDIT LIMIT ARCHITECTURE

### 2.1 Struktur Data & Model Eksisting
- **Tabel:** `vendor_credit_limits`  
  **Migration:** `database/migrations/2026_11_20_000025_create_vendor_credit_limits_and_histories_tables.php` (`VERIFIED`)  
  **Kolom:** `id`, `vendor_id`, `credit_limit` (decimal 15,2), `is_unlimited` (boolean), `is_active` (boolean), `timestamps`.
- **Tabel:** `vendor_credit_limit_histories`  
  **Kolom:** `id`, `vendor_id`, `old_limit`, `new_limit`, `old_unlimited`, `new_unlimited`, `reason`, `changed_by`, `timestamps`.
- **Model:** `App\Models\Travel\VendorCreditLimit` (`VERIFIED`)  
  Relasi: `belongsTo(Vendor::class, 'vendor_id')`.
- **Model:** `App\Models\Travel\VendorCreditLimitHistory` (`VERIFIED`)  
  Relasi: `belongsTo(Vendor::class)`, `belongsTo(User::class, 'changed_by')`.
- **Model:** `App\Models\Travel\Vendor` (`VERIFIED`)  
  Relasi: `hasOne(VendorCreditLimit::class, 'vendor_id')`, `hasMany(VendorCreditLimitHistory::class, 'vendor_id')`, `hasMany(TravelRfp::class, 'vendor_id')`, `hasMany(TravelOrder::class, 'vendor_id')`.

### 2.2 Service & Logika Perhitungan Saat Ini
- **File:** `app/Services/Travel/VendorCreditLimitService.php` (`VERIFIED`)
  - **Method `getCreditSummary(Vendor $vendor): array` (Lines 22–72):**
    - `credit_limit` diambil dari record `vendor_credit_limits`.
    - `used_credit`:
      ```php
      $usedCredit = (float) TravelRfp::where('vendor_id', $vendor->id)
          ->where('status', 'unpaid')
          ->sum('total_dpp');
      ```
    - `available_credit = max(0, $creditLimit - $usedCredit)`.
    - **Fakta Aktual:** Saat ini perhitungan `used_credit` murni hanya menghitung RFP berstatus `unpaid`. Sistem belum memperhitungkan booking yang belum masuk RFP (*Reserved Credit* belum dihitung).
  - **Method `validateRfpCreditLimit(Vendor $vendor, float $newRfpTotalDpp): void` (Lines 77–102):**
    - Memeriksa ketersediaan limit saat pembuatan RFP.
    - Jika `newRfpTotalDpp > available_credit`, melempar `ValidationException::withMessages(['credit_limit' => ...])`.
    - Berfungsi sebagai **Hard Block** pada pembuatan RFP.
  - **Method `setCreditLimit(...)` (Lines 107–152):**
    - Menggunakan `DB::transaction()` dan `$lockedVendor = Vendor::lockForUpdate()->find($vendor->id)`.
    - Mencatat histori ke `vendor_credit_limit_histories`.

### 2.3 Hak Akses & Controller
- **File:** `app/Http/Controllers/Travel/VendorCreditLimitController.php` (`VERIFIED`)
  - Mengelola endpoint `POST /travel/vendors/{vendor}/credit-limit`.
  - Dilindungi otorisasi `can:travel.vendor-credit-limit-manage` (hanya System Administrator).
  - Matriks hak akses view: Administrator, HRD HO, GA HO, Finance memiliki izin `travel.vendor-credit-limit-view`.

---

## 3. QUOTATION LIFECYCLE MAPPING

### 3.1 Alur Aktual Pemilihan Kuotasi
- **File:** `app/Http/Controllers/Travel/VendorQuotationController.php` (`VERIFIED`)  
  **Method:** `select(Request $request, $id)` (Lines 290–431)  
  **Route:** `POST /travel/quotations/{id}/select` (`travel.quotations.select`)  
  **Status Otorisasi:** Dilindungi policy `VendorQuotationPolicy::select` (hanya GA HO).

### 3.2 Detail Operasi & Perilaku Database
1. **Kunci Transaksional:**
   - Dijalankan di dalam `DB::transaction(function () use ($id) { ... }, 3)`.
   - Mengunci paket terpilih: `$lockedPackage = VendorQuotationPackage::lockForUpdate()->find($id);` (Line 294).
2. **Sumber Vendor & Nominal:**
   - **Vendor ID:** Berasal dari `$lockedPackage->vendor_id` (Tabel: `vendor_quotation_packages.vendor_id`).
   - **Nominal Estimasi Paket:** `$lockedPackage->total_estimated_amount` (Tabel: `vendor_quotation_packages.total_estimated_amount`).
   - **Nominal Per Service:** `$svc->estimated_cost` pada relasi `vendor_quotation_services` (Tabel: `vendor_quotation_services.estimated_cost`).
3. **Efek Terhadap Status & Booking:**
   - Paket kompetitor pada inquiry yang sama ditolak: `status = 'rejected'`.
   - Paket terpilih diset: `status = 'selected'`.
   - Layanan dipilah berdasarkan `service_category` (`flight`, `hotel`, `ground_transport`, `other`).
   - Untuk setiap kategori, dibuat satu record `TravelBooking`:
     - `status = 'confirmed'` (Line 353).
     - `vendor_id = $lockedPackage->vendor_id` (Line 351).
     - `total_actual_amount = $services->sum('estimated_cost')` (Line 356).
     - `is_quotation_based = true`.
   - Dibuat record `TravelBookingService` untuk setiap layanan:
     - `actual_cost = $svc->estimated_cost` (Line 380).
     - `status = 'booked'`.
   - `TravelRequest` diperbarui menjadi `status = 'booked'`.

### 3.3 Evaluasi Pemeriksaan Credit Limit
- **Temuan:** Saat ini method `select()` sama sekali **belum** memanggil `VendorCreditLimitService`.
- **Interpretasi Teknis:** Titik ini merupakan lokasi paling ideal untuk meletakkan **Quotation Credit Limit Validation Gate**. Nilai yang diperiksa adalah total estimasi paket yang dipilih terhadap `available_credit` milik vendor paket tersebut.

---

## 4. BOOKING CONFIRMATION LIFECYCLE MAPPING

### 4.1 Alur Pembuatan Booking
Ada 2 jalur pembentukan booking dalam sistem:
1. **Quotation-Based Booking:** Melalui `VendorQuotationController::select()`, langsung dibuat dengan `status = 'confirmed'`.
2. **Manual Booking:** Melalui `TravelBookingController::storeManualBooking()` (Lines 703–1080) (`VERIFIED`):
   - Dibuat langsung dengan `status = 'confirmed'`.
   - Menggunakan `vendor_id` yang dipilih user (atau fallback ke primary vendor).
   - `total_actual_amount = sum(actual_cost)`.

### 4.2 Status Siklus Hidup Booking
Enum kolom `travel_bookings.status` (`VERIFIED`):
`confirmed` $\rightarrow$ `partially_issued` $\rightarrow$ `ticket_issued` $\rightarrow$ `verified` $\rightarrow$ `completed` / `cancelled`.

### 4.3 Analisis Titik Awal Konfirmasi (Point of Confirmation)
- **Fakta Aktual:** Baik melalui kuotasi maupun manual, **tidak ada fase draft** yang menunggu konfirmasi terpisah. Record `travel_bookings` langsung dibuat dengan status `confirmed`.
- **Status Layanan:** `travel_booking_services.status` bernilai `booked` atau `ticketed`.

### 4.4 Analisis Sumber Nominal Booking
- `travel_bookings.total_actual_amount`: Nilai total pada header booking.
- `travel_booking_services.actual_cost`: Nilai individual per layanan/segmen perjalanan.
- **Hubungan:** `total_actual_amount` = $\sum$ `actual_cost`. Nilai ini merupakan harga tiket bersih (*DPP*) tanpa komponen PPN.

---

## 5. TRAVEL ORDER LIFECYCLE MAPPING

### 5.1 Kapan Travel Order Terbentuk?
- **File:** `app/Services/Travel/TravelOrderService.php` (`VERIFIED`)  
  **Method:** `createOrUpdateFromVerifiedTicket(TravelBookingService $bookingService, TravelTicket $ticket)` (Lines 34–98)  
  **Trigger:** Dipanggil saat GA HO mengunggah dan memverifikasi tiket fisik di `TravelBookingController::issueTicket()` (Lines 449–516).

### 5.2 Hubungan Relasional & Karakteristik Data
1. **Kardinalitas 1-to-1 dengan Booking Service:**
   Tabel `travel_orders` memiliki constraint unik:
   `$table->unique('travel_booking_service_id', 'uk_to_booking_service');` (`VERIFIED` pada migration `2026_11_17_000022`).
   Artinya, setiap 1 record `travel_booking_services` yang tiketnya terbit tepat memiliki 1 record `travel_orders`.
2. **Pewarisan Data:**
   - `vendor_id`: Diambil dari `$bookingService->booking->vendor_id`.
   - `amount`: Diambil dari `$ticket->final_price` atau `$bookingService->actual_cost`.
   - `travel_rfp_id`: Awalnya bernilai `NULL`.
   - `status`: Bernilai `'draft'`.

### 5.3 Karakteristik Kolom `travel_orders.amount`
- Nilai `travel_orders.amount` mencerminkan harga tiket final aktual yang terverifikasi.
- Bersifat bersih (*DPP basis*, exclude PPN).
- **Temuan Kritis:** Jika sistem hanya menghitung *Reserved Credit* dari `travel_orders`, maka semua booking yang baru dikonfirmasi (tetapi tiketnya belum terbit/diverifikasi) akan **lolos tanpa reservasi kredit** (*unreserved window gap*).

---

## 6. RFP LIFECYCLE MAPPING

### 6.1 Alur Pembuatan RFP oleh GA HO
- **File:** `app/Services/Travel/TravelRfpService.php` (`VERIFIED`)  
  **Method:** `createRfp(array $data, User $creator): TravelRfp` (Lines 40–181)  
  **Route:** `POST /travel/rfps` (`travel.rfps.store`)

### 6.2 Tahapan Transaksional & Validasi Eksisting
1. **Database Transaction:**
   Dijalankan di dalam `DB::transaction(function () use ($data, $creator) { ... })`.
2. **Pessimistic Locking:**
   - Mengunci vendor: `$vendor = Vendor::lockForUpdate()->find($vendorId);` (Line 59).
   - Mengunci seluruh Travel Order yang dipilih:
     `$orders = TravelOrder::whereIn('id', $orderIds)->lockForUpdate()->get();` (Line 66).
3. **Validasi Single Vendor & Unassigned Order:**
   - Memastikan seluruh order yang digabung memiliki `vendor_id` yang sama persis dengan vendor RFP.
   - Memastikan seluruh order belum pernah masuk ke RFP lain (`travel_rfp_id IS NULL`).
4. **Perhitungan DPP Aktual:**
   - Nilai DPP diinput per order: `$dppAmount = $dppAmounts[$order->id] ?? $order->amount;`.
   - `$totalDpp = array_sum($dppAmounts);`.
5. **Hard Block Credit Limit (Phase 5.5.1):**
   - `$this->creditLimitService->validateRfpCreditLimit($vendor, $totalDpp);` (Lines 90–95).
6. **Perhitungan Pajak & Pembentukan Record:**
   - Memanggil `TravelTaxConfigService::calculateVat($totalDpp)`: menghasilkan `vat_rate` (0.011 / 1.1%), `vat_amount`, dan `total_expenses`.
   - Membuat `TravelRfp`: `status = 'unpaid'`.
   - Membuat pivot `TravelRfpOrder`: menyimpan `travel_order_id` dan `dpp_amount`.
   - Mengaitkan `TravelOrder`: `$order->update(['travel_rfp_id' => $rfp->id]);`.

### 6.3 Momen Konversi Kredit
Saat transaksi pembuatan RFP selesai di-*commit*:
- `travel_orders.travel_rfp_id` terisi nilai `$rfp->id`.
- RFP berstatus `'unpaid'` terbentuk dengan nilai `total_dpp`.
- **Pada titik inilah dana yang sebelumnya berstatus "Reserved" resmi berpindah menjadi "Used Credit".**

---

## 7. PAYMENT LIFECYCLE MAPPING

### 7.1 Alur Pembayaran Finance (Mark as Paid)
- **File:** `app/Http/Controllers/Travel/TravelFinanceRfpController.php` (`VERIFIED`)  
  **Method:** `markAsPaid(Request $request, $id)` (Lines 94–120)  
  **Route:** `POST /travel/finance/rfps/{id}/pay`  
  **Otorisasi:** Dilindungi role `Finance` / `System Administrator` (`can:travel.finance-rfp-confirm-payment`).

### 7.2 Eksekusi Service & Audit Trail
- **File:** `app/Services/Travel/TravelRfpService.php` (`VERIFIED`)  
  **Method:** `markAsPaid(TravelRfp $rfp, User $user, ?string $notes = null): TravelRfp` (Lines 228–267)
  - `TravelRfp::lockForUpdate()->find($rfp->id);`.
  - Memvalidasi status saat ini adalah `'unpaid'`.
  - Mengubah `status = 'paid'`, `paid_at = now()`, `paid_by = $user->id`.
  - Mencatat riwayat ke tabel `travel_rfp_status_histories`.

### 7.3 Dampak Terhadap Credit Limit
Karena `VendorCreditLimitService::getCreditSummary()` menghitung Used Credit dengan query:
`TravelRfp::where('vendor_id', $vendor->id)->where('status', 'unpaid')->sum('total_dpp')`
Maka ketika status RFP berubah dari `'unpaid'` menjadi `'paid'`, record tersebut secara otomatis **keluar dari sum Used Credit**, sehingga ketersediaan limit vendor (*Available Credit*) langsung pulih/bertambah sebesar DPP yang dibayarkan.

---

## 8. EXISTING CREDIT LIMIT CALCULATION

### 8.1 Rumus Perhitungan Saat Ini (Phase 5.5.1)
$$Used\ Credit = \sum (travel\_rfps.total\_dpp \mid vendor\_id = X \land status = 'unpaid')$$
$$Available\ Credit = \max(0, Credit\ Limit - Used\ Credit)$$

### 8.2 Batasan Arsitektural Saat Ini
1. **Blind Spot Komitmen Awal:**
   Vendor travel sering kali telah menerbitkan tiket pesawat/voucher hotel senilai ratusan juta rupiah berdasarkan pesanan GA HO, tetapi karena GA HO belum menggabungkan pesanan tersebut ke dalam RFP, sistem menganggap `Used Credit = 0`.
2. **Ketiadaan Komponen Reserved Credit:**
   Variabel `Reserved Credit` belum eksis dalam `VendorCreditLimitService`, sehingga ada risiko GA HO terus memesan tiket melebihi batas plafon vendor sebelum tagihan resmi diproses ke Finance.

---

## 9. RESERVED CREDIT FEASIBILITY ANALYSIS

### 9.1 Evaluasi Sumber Data Nominal Reserved Credit
Kami melakukan perbandingan komparatif terhadap 3 kandidat entitas sumber nilai:

| Entitas & Kolom | Kelebihan | Kekurangan | Kesimpulan Kelayakan |
|---|---|---|---|
| **Option A:** `travel_bookings.total_actual_amount` | Mengikat langsung pada header booking saat kuotasi disetujui. | Sulit menangani pembatalan parsial per tiket/layanan; tidak memiliki relasi langsung ke `travel_rfps`. | Kurang presisi jika ada tiket dalam 1 booking yang ditagih terpisah. |
| **Option B:** `travel_booking_services.actual_cost` | Sangat granular (per rute/hotel); relasi 1-to-1 dengan `travel_orders`; langsung mencatat biaya tiket DPP. | Perlu query join ke `travel_bookings` untuk memfilter vendor dan status. | **SANGAT LAYAK (Paling Direkomendasikan)** |
| **Option C:** `travel_orders.amount` | Memiliki pointer langsung `travel_rfp_id` (mudah membedakan mana yang sudah RFP). | **Belum terbentuk** saat kuotasi disetujui / booking baru dibuat. Ada jeda waktu (tiket belum terbit) di mana kredit tidak ter-reserve. | Tidak layak jika berdiri sendiri tanpa layer booking. |

### 9.2 Arsitektur Sumber Nominal Gabungan (Hybrid / Service-Centric)
Berdasarkan fakta bahwa `travel_orders.travel_booking_service_id` adalah **1-to-1 unique foreign key**, model penghitungan paling akurat dan bebas celah adalah:

> **Reserved Service:** Setiap entitas `travel_booking_services` milik booking aktif (`travel_bookings.status != 'cancelled'`) yang **BELUM** terhubung ke RFP yang valid (`travel_rfp_orders`).

Rumus query teknis:
```sql
SELECT COALESCE(SUM(tbs.actual_cost), 0)
FROM travel_booking_services tbs
JOIN travel_bookings tb ON tb.id = tbs.travel_booking_id
LEFT JOIN travel_orders to_ord ON to_ord.travel_booking_service_id = tbs.id
LEFT JOIN travel_rfps tr ON tr.id = to_ord.travel_rfp_id AND tr.status != 'cancelled'
WHERE tb.vendor_id = :vendor_id
  AND tb.status != 'cancelled'
  AND tbs.status != 'cancelled'
  AND tr.id IS NULL;
```

### 9.3 Keselarasan Basis Pajak (Tax Base Alignment)
- `tbs.actual_cost` adalah harga dasar tiket/layanan (**DPP**).
- `travel_rfp_orders.dpp_amount` adalah dasar pengenaan pajak invoice (**DPP**).
- `travel_rfps.total_dpp` adalah total invoice sebelum PPN (**DPP**).
- PPN 1.1% (`vat_amount`) dihitung secara terpisah pada level dokumen RFP dan **tidak memakan plafon kredit vendor**.
- **Kesimpulan:** Basis pajak antara Reserved Credit dan Used Credit adalah **100% identik dan konsisten (DPP basis)**.

---

## 10. PROPOSED CREDIT CONVERSION FLOW

### 10.1 Siklus Hidup Konversi Kredit
```mermaid
stateDiagram-v2
    [*] --> QuotationSelected: GA HO Memilih Kuotasi
    QuotationSelected --> BookingConfirmed: Booking & Service Terbentuk
    note right of BookingConfirmed
        RESERVED CREDIT AKTIF
        Nominal = sum(service.actual_cost)
    end note
    
    BookingConfirmed --> TicketIssued: Tiket Diunggah & Terverifikasi
    TicketIssued --> TravelOrderCreated: TravelOrder Terbentuk (travel_rfp_id = null)
    note right of TravelOrderCreated
        TETAP RESERVED CREDIT
        (Belum masuk RFP)
    end note

    TravelOrderCreated --> RfpCreated: GA HO Submit RFP
    note right of RfpCreated
        ATOMIC CONVERSION:
        Reserved Credit Lepas (-actual_cost)
        Used Credit Naik (+invoice_dpp)
    end note

    RfpCreated --> RfpPaid: Finance Mark as Paid
    note right of RfpPaid
        CREDIT RELEASED:
        Used Credit Berkurang (-total_dpp)
        Available Credit Pulih
    end note
    
    RfpPaid --> [*]
    BookingConfirmed --> BookingCancelled: Batal Booking
    BookingCancelled --> [*]: Reserved Credit Lepas
```

### 10.2 Mekanisme Transisi Atomik saat Pembuatan RFP
Untuk menjamin tidak terjadi *double counting* maupun *credit gap* (kredit hilang sesaat):
1. Transaksi `TravelRfpService::createRfp()` mengunci vendor dengan `Vendor::lockForUpdate()`.
2. Validasi limit memastikan:
   $$Available\ Credit = Limit - Reserved - Used \ge \Delta DPP$$
   Di mana $\Delta DPP = New\ RFP\ DPP - Released\ Reserved\ Amount$.
3. Saat `travel_orders.travel_rfp_id = $rfp->id` tersimpan, secara otomatis query Reserved Credit tidak lagi menghitung service tersebut, dan pada saat bersamaan `travel_rfps` tersimpan dengan status `unpaid` (menaikkan Used Credit).
4. Karena keduanya terjadi dalam satu blok `DB::transaction()`, transisi bersifat **100% atomik (ACID Compliant)**.

---

## 11. CANCELLATION AND EDGE CASE ANALYSIS

### 11.1 Booking Dibatalkan Sebelum RFP
- **Perilaku Aktual:** `TravelBookingController::cancel()` mengubah `travel_bookings.status = 'cancelled'` dan seluruh relasi `travel_booking_services.status = 'cancelled'`.
- **Dampak Kredit:** Layanan yang dibatalkan langsung dikeluarkan dari klausa `WHERE tb.status != 'cancelled'`, sehingga Reserved Credit seketika lepas.

### 11.2 Booking Dibatalkan Setelah Tiket Terbit (Ada Travel Order)
- Jika Travel Order dibatalkan (`travel_orders.status = 'cancelled'`), relasi ke RFP tidak akan pernah terjadi.
- **Rekomendasi:** Filter query Reserved Credit juga harus mengecualikan order berstatus `'cancelled'`.

### 11.3 Selisih Antara Harga Booking dan DPP Invoice
- **Kasus Riil:** Tiket dibooking seharga Rp 1.500.000 (Reserved = Rp 1.500.000). Saat tagihan invoice masuk dari vendor, tercantum DPP Rp 1.515.000 karena ada penyesuaian airport tax atau fee admin.
- **Penanganan:** Saat RFP dibuat, sistem melepaskan Reserved sebesar Rp 1.500.000 dan mencatat Used Credit sebesar Rp 1.515.000. Selisih Rp 15.000 langsung mengurangi sisa Available Credit vendor. Validasi limit pada `createRfp()` tetap menjamin selisih tersebut tidak melampaui plafon kredit.

### 11.4 Multi-Service dan Multi-Vendor dalam 1 Travel Request
- Dalam 1 `TravelRequest`, penumpang dapat memesan Tiket Pesawat (Vendor A) dan Hotel (Vendor B).
- **Perilaku Aktual:** Pemilihan kuotasi memecah pemesanan menjadi beberapa `TravelBooking` berbeda berdasarkan vendor dan kategori layanan.
- **Kesesuaian:** Reserved Credit dihitung secara ketat mengelompokkan `tb.vendor_id = :vendor_id`. Vendor A hanya terpotong limit tiket pesawat, dan Vendor B hanya terpotong limit hotel.

### 11.5 RFP Dibatalkan (RFP Cancellation)
- Jika RFP berstatus `cancelled`, record `travel_orders.travel_rfp_id` dilepas kembali menjadi `NULL` (atau RFP berstatus `cancelled` diabaikan dalam query).
- Dana kembali berstatus Reserved sampai order tersebut diproses ulang atau dibatalkan.

---

## 12. CONCURRENCY AND TRANSACTION SAFETY

### 12.1 Analisis Risiko Concurrency
1. **Concurrent Quotation Selection:** Dua GA HO secara bersamaan memilih kuotasi dari vendor yang sama untuk dua request berbeda di mana limit vendor hanya cukup untuk satu request.
2. **Concurrent Booking & RFP Submission:** Satu GA HO sedang memilih kuotasi sementara GA HO lain sedang men-submit RFP untuk vendor yang sama.

### 12.2 Pola Penguncian (Locking Pattern) yang Diwajibkan
Untuk mencegah *race condition*, urutan penguncian (*Lock Ordering*) harus konsisten di seluruh kode sistem:
1. **Lock Vendor Terlebih Dahulu:**
   ```php
   $lockedVendor = Vendor::lockForUpdate()->find($vendorId);
   ```
2. **Kalkulasi Summary Kredit:**
   Hitung `Reserved Credit`, `Used Credit`, dan `Available Credit` setelah vendor terkunci.
3. **Validasi Ketersediaan:**
   Pastikan nilai transaksi $\le$ `available_credit`.
4. **Tulis / Perbarui Transaksi:**
   Simpan Booking / RFP.
5. **Commit Transaksi.**

Urutan penguncian yang seragam (selalu kunci `Vendor` sebelum entitas anak) menjamin sistem terbebas dari risiko **Deadlock**.

---

## 13. ACCESS CONTROL AND INFORMATION VISIBILITY

### 13.1 Travel Request Creation
- **Fakta Aktual:** Formulir pembuatan Travel Request (`resources/views/travel/requests/create.blade.php`) dan controller (`TravelRequestController::store()`) diakses oleh pemohon, HR GA Site, dan HRD HO.
- **Verifikasi Business Rule:** Pada tahap ini **TIDAK ADA** dan **TIDAK BOLEH DITAMBAHKAN** validasi maupun visualisasi Credit Limit Vendor. Informasi limit vendor adalah data rahasia komersial GA HO & Finance.

### 13.2 Visualisasi Data Credit Limit (RBAC Matriks)
- **GA HO & Finance:** Berhak melihat informasi Available Credit pada ringkasan vendor dan halaman review kuotasi untuk pengambilan keputusan operasional.
- **Requester / Site Personnel:** Sama sekali tidak memiliki izin melihat menu, card, maupun indikator credit limit vendor.

---

## 14. GAP ANALYSIS

| Aspek | Kondisi Saat Ini (Phase 5.5.1) | Kebutuhan Target (Phase 5.5.2) | Status Gap |
|---|---|---|---|
| **Pengecekan di Quotation** | Tidak ada pengecekan limit saat GA HO memilih kuotasi. | Wajib validasi Available Credit sebelum kuotasi disetujui (`select`). | **GAP TINGGI (Harus Diimplementasikan)** |
| **Reserved Credit di Service** | `VendorCreditLimitService` hanya mengenal `used_credit` (RFP unpaid). | Service harus menyediakan `reserved_credit` dan memperhitungkannya dalam `available_credit`. | **GAP TINGGI (Harus Diimplementasikan)** |
| **Manual Booking Check** | Pembuatan booking manual belum memvalidasi limit vendor. | Validasi limit vendor saat manual booking disimpan. | **GAP SEDANG (Harus Diimplementasikan)** |
| **Pelepasan Reservasi saat RFP** | Validasi RFP membandingkan total DPP dengan limit minus used (tanpa memperhitungkan bahwa sebagian order sudah di-reserve). | Validasi RFP harus memperhitungkan konversi: pesanan yang masuk RFP melepaskan reservasi dirinya sendiri. | **GAP KRITIS (Pencegahan False Block)** |
| **Database Schema** | Kolom limit dan relasi vendor sudah lengkap. | Tidak memerlukan penambahan kolom database baru; struktur data eksisting sudah memadai. | **NO GAP (Siap Pakai)** |

---

## 15. RECOMMENDED IMPLEMENTATION ARCHITECTURE

### 15.1 Pembaruan pada `VendorCreditLimitService`
Tambahkan method dan logic berikut:
1. `getReservedCredit(Vendor $vendor): float`  
   Menghitung akumulasi biaya layanan booking terkonfirmasi yang belum masuk ke RFP non-cancelled.
2. Update `getCreditSummary(Vendor $vendor): array`  
   Mengembalikan array lengkap:
   - `credit_limit`
   - `reserved_credit`
   - `used_credit`
   - `available_credit = max(0, credit_limit - reserved_credit - used_credit)`
3. `validateQuotationCreditLimit(Vendor $vendor, float $requiredAmount): void`  
   Melempar `ValidationException` dengan pesan formal ramah bisnis jika limit tidak mencukupi.
4. Refactor `validateRfpCreditLimit(Vendor $vendor, float $newRfpTotalDpp, array $orderIds = []): void`  
   Menyesuaikan perhitungan ketersediaan kredit agar tidak terjadi *double deduction* dari order yang sedang dikonversi ke RFP.

### 15.2 Integrasi pada Controller
1. **`VendorQuotationController::select()`:**
   Tambahkan `$creditLimitService->validateQuotationCreditLimit($vendor, $package->total_estimated_amount)` di dalam transaksi dengan `Vendor::lockForUpdate()`.
2. **`TravelBookingController::storeManualBooking()`:**
   Tambahkan validasi ketersediaan limit sebelum manual booking disimpan.

---

## 16. RECOMMENDED IMPLEMENTATION SEQUENCE

Pelaksanaan implementasi Stage 2 direkomendasikan mengikuti urutan bertahap (inkremental) berikut:

```
[Langkah 1] Unit Logic Extension:
            Pembaruan VendorCreditLimitService untuk mendukung getReservedCredit()
            dan rekalkulasi Available Credit.
     │
     ▼
[Langkah 2] Unit & Integration Testing Service:
            Verifikasi perhitungan Reserved Credit, Used Credit, dan Available Credit.
     │
     ▼
[Langkah 3] Quotation Gate Implementation:
            Integrasi validasi credit limit pada VendorQuotationController::select()
            lengkap dengan transaksional lockForUpdate().
     │
     ▼
[Langkah 4] Manual Booking Gate Implementation:
            Integrasi validasi pada TravelBookingController::storeManualBooking().
     │
     ▼
[Langkah 5] RFP Atomic Conversion Adjustment:
            Penyesuaian validateRfpCreditLimit() pada TravelRfpService::createRfp()
            untuk memperhitungkan pelepasan Reserved Credit dari order terkait.
     │
     ▼
[Langkah 6] UI/UX Notification Enhancement:
            Penampilan pesan error informatif pada Blade GA HO ketika kuotasi diblokir
            akibat limit tidak mencukupi.
     │
     ▼
[Langkah 7] Comprehensive Feature Testing & Regression Suite:
            Menjalankan seluruh skenario pengujian unit & fitur.
```

---

## 17. REGRESSION TEST RECOMMENDATIONS

Sebelum dan sesudah implementasi Stage 2, pastikan seluruh test suite berikut berjalan 100% lulus:
1. `tests/Feature/Travel/VendorCreditLimitManagementTest.php`  
   Memastikan pengaturan limit dan matriks RBAC tidak terganggu.
2. `tests/Feature/Travel/RfpManagementTest.php`  
   Memastikan pembuatan RFP, perhitungan PPN 1.1%, dan hard block RFP tetap berfungsi.
3. `tests/Feature/Travel/FinanceRfpMonitoringTest.php`  
   Memastikan alur Mark as Paid oleh Finance tetap melepaskan Used Credit secara benar.
4. `tests/Feature/Travel/VendorInquiryTest.php`  
   Memastikan proses pemilihan kuotasi tetap berjalan lancar saat kredit mencukupi.
5. **New Feature Test (Akan Dibuat di Stage 2):**  
   - `test_quotation_selection_blocked_when_vendor_credit_limit_insufficient()`
   - `test_reserved_credit_increases_after_quotation_selection()`
   - `test_reserved_credit_released_upon_booking_cancellation()`
   - `test_atomic_conversion_from_reserved_to_used_credit_during_rfp_creation()`
   - `test_concurrent_quotation_selection_prevents_credit_limit_breach()`

---

## 18. FINAL CONCLUSIONS

1. **Kelayakan Arsitektur:** Struktur database aktual (termasuk relasi antara `TravelBooking`, `TravelBookingService`, `TravelOrder`, dan `TravelRfp`) **sangat mendukung** implementasi *Reserved Credit* dan penegakan limit di tingkat kuotasi tanpa memerlukan migrasi tabel baru.
2. **Keamanan Transaksional:** Mekanisme penguncian database pesimistik (`lockForUpdate()`) yang sudah diterapkan pada Phase 5.5.1 dapat diadopsi secara langsung pada `VendorQuotationController::select()` untuk menjamin integritas data dalam kondisi beban konkuren tinggi.
3. **Kepatuhan Terhadap Aturan Bisnis:** Seluruh alur yang dipetakan menjamin bahwa Travel Request creation tetap bersih dari validasi vendor credit, pemohon tidak melihat informasi finansial vendor, dan GA HO memperoleh kontrol preventif sebelum komitmen pemesanan tiket diterbitkan.
4. **Kesiapan Melangkah ke Stage 2:** Tahap investigasi teknis read-only telah tuntas secara menyeluruh dengan bukti kode faktual. Sistem siap memasuki tahap implementasi kode setelah mendapat konfirmasi dan persetujuan dari stakeholder / user.
