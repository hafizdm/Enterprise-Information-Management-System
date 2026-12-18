# LAPORAN INVESTIGASI TEKNIS (READ-ONLY) — PHASE 5.5.2 STAGE 2.4.1
## Audit Lifecycle Pembatalan (Cancellation), Perubahan Harga (Price Adjustment), dan Perubahan Vendor (Vendor Change) Terhadap Vendor Credit Limit Enforcement

**Project:** EIMS Travel Management — Rapid Infrastruktur Indonesia  
**Phase:** 5.5.2 — Stage 2.4.1  
**Tipe Audit:** Technical Read-Only Investigation  
**Tanggal:** 21 November 2026  
**Status:** SELESAI (Investigation Only — Tanpa Perubahan Kode)

---

## 1. EXECUTIVE SUMMARY

Investigasi teknis mendalam telah dilakukan terhadap seluruh alur kerja (*lifecycle*) pembatalan booking, pembatalan layanan, penyesuaian harga, dan perubahan vendor pada repository aktual EIMS Travel Management.

### Temuan Utama:
1. **Pembatalan Booking Terkunci Secara Total (*Hard-Blocked*)**:
   Method `TravelBookingController::cancel()` dan policy `TravelBookingPolicy::cancel()` memiliki *guard condition* yang menolak pembatalan untuk status:
   `['confirmed', 'ticket_issued', 'verified', 'completed', 'cancelled']`.
   Karena seluruh `TravelBooking` di sistem EIMS selalu langsung berstatus `confirmed` sejak pertama kali dibuat (baik via Quotation Selection maupun Manual Booking), **secara operasional tidak ada satupun booking yang dapat dibatalkan melalui UI/alur kerja saat ini**.
2. **Tidak Ada Fitur Pembatalan Parsial per Layanan atau per Penumpang**:
   Tidak tersedia route, controller, maupun service untuk membatalkan satu `TravelBookingService` tertentu tanpa membatalkan seluruh booking.
3. **Celah Keamanan Plafon Kredit pada Perubahan Harga (*Price Adjustment*)**:
   Method `TravelBookingController::update()` mengizinkan pengubahan `actual_cost` selama booking belum memiliki tiket terverifikasi atau Travel Order (`!hasVerifiedTicketsOrOrders()`). Namun, **method ini sama sekali TIDAK memvalidasi ketersediaan Credit Limit Vendor dan TIDAK melakukan penguncian pesimis (*pessimistic lock*) pada vendor**. Operator dapat menaikkan harga booking melebihi sisa Available Credit tanpa ada penolakan (*uncontrolled over-limit*).
4. **Perubahan Harga Pasca-Tiket/Order Memerlukan "Proses Koreksi Khusus" yang Belum Ada**:
   Jika tiket telah diverifikasi atau Travel Order telah terbit, perubahan harga diblokir dengan pesan:  
   *"Perubahan membutuhkan proses koreksi khusus."*  
   Modul koreksi khusus tersebut **belum diimplementasikan**.
5. **Penyesuaian Harga pada Tahap RFP Diizinkan**:
   Pada saat pembuatan RFP (`TravelRfpService::createRfp`), operator dapat menginput nominal DPP baru (`dpp_amounts`) yang berbeda dari `travel_orders.amount`. Nominal baru ini divalidasi terhadap Credit Limit dan dicatat pada `travel_rfp_orders.dpp_amount`.
6. **Perubahan Vendor Sama Sekali Belum Didukung (*Not Supported*)**:
   Tidak ada mekanisme untuk mengganti vendor pada booking yang sudah dikonfirmasi, travel order, maupun RFP.
7. **Tidak Ada Entitas Keuangan untuk Denda/Biaya Pembatalan (*Cancellation Fee*) dan Pengembalian Dana (*Refund*)**:
   Skema database saat ini tidak memiliki tabel atau kolom untuk mencatat *cancellation fee*, penalti pembatalan, maupun *refund* dari maskapai/hotel.

---

## 2. EXISTING CANCELLATION WORKFLOW

### A. Pembatalan Seluruh TravelBooking
- **Route:** `POST /travel/bookings/{booking}/cancel` (nama route: `travel.bookings.cancel`).
- **Controller:** `App\Http\Controllers\Travel\TravelBookingController::cancel()`.
- **Policy:** `App\Policies\Travel\TravelBookingPolicy::cancel()`.
- **Kondisi Aktual di Lapangan:**
  Di dalam controller:
  ```php
  Gate::authorize('cancel', $booking);

  if (in_array($booking->status, ['confirmed', 'ticket_issued', 'verified', 'completed', 'cancelled'], true)) {
      return redirect()->route('travel.bookings.show', $booking)
          ->with('error', 'Booking berstatus ' . $booking->status . ' tidak dapat dibatalkan melalui pembatalan biasa karena telah dikonfirmasi ke rekanan vendor.');
  }
  ```
  Di dalam policy:
  ```php
  public function cancel(User $user, TravelBooking $booking): bool
  {
      if (in_array($booking->status, ['confirmed', 'ticket_issued', 'verified', 'completed', 'cancelled'], true)) {
          return false;
      }
      return $user->can('travel.final-booking') || $user->can('travel.manage') || $user->hasRole('HRD');
  }
  ```
  **Fakta:** Booking yang baru terbentuk selalu memiliki status `confirmed`. Oleh karena itu, user yang menekan tombol batalkan akan menerima respons `403 This action is unauthorized` dari Policy, atau jika lolos policy, akan di-redirect dengan pesan error bahwa booking tidak dapat dibatalkan melalui pembatalan biasa.
- **Logika Internal (Jika Guard Tersebut Dilewati):**
  ```php
  DB::transaction(function () use ($booking, $validated, $request) {
      $booking->update([
          'status' => 'cancelled',
          'notes' => ($booking->notes ? $booking->notes . "\n" : '') . "[Dibatalkan oleh ...]: " . $validated['cancellation_reason'],
      ]);
      $booking->services()->update(['status' => 'cancelled']);
      $booking->travelRequest->update(['status' => 'cancelled']);
  });
  ```
  Jika logika ini berjalan:
  1. `travel_bookings.status` menjadi `'cancelled'`.
  2. Seluruh `travel_booking_services.status` menjadi `'cancelled'`.
  3. `travel_requests.status` menjadi `'cancelled'`.
  4. Kolom `actual_cost` **tidak diubah (tetap bernilai nominal asli)**.
  5. Nilai `Reserved Credit` pada vendor otomatis turun (karena query `getReservedCredit()` memfilter `where('status', '!=', 'cancelled')`).
  6. **Celah:** Logika ini tidak memeriksa apakah sudah ada `TravelOrder` atau `TravelRfp` yang terlanjur terbit.

### B. Pembatalan Satu Layanan (TravelBookingService) Tertentu
- **Status:** **TIDAK DIDUKUNG / TIDAK TERSEDIA**.
- Tidak ada route, controller method, maupun API endpoint untuk membatalkan satu `TravelBookingService`.
- Pada `TravelBookingController::update()`, jika user menghapus baris layanan dari input form, sistem hanya mengabaikannya; record `travel_booking_services` lama yang tidak disertakan di form **tidak dihapus dan tidak diubah statusnya menjadi cancelled**.

### C. Pembatalan Pasca-Penerbitan Tiket & Pasca-Travel Order
- **Status:** **DIBLOKIR TOTAL**.
- Method `hasVerifiedTicketsOrOrders()` mengembalikan `true` apabila:
  1. Status booking adalah `'verified'`, `'partially_issued'`, atau `'completed'`.
  2. Ada layanan berstatus `'ticketed'`.
  3. Ada tiket dengan `is_verified = true`.
  4. Ada relasi `travelOrders` yang terbentuk.
- Bila kondisi ini terpenuhi, form update/koreksi memblokir dengan alert:
  *"Perubahan tidak diizinkan: Booking ini sudah memiliki tiket terverifikasi atau Travel Order yang telah diterbitkan. Perubahan membutuhkan proses koreksi khusus."*

### D. Pembatalan Pasca-Travel Order Masuk RFP
- **Status:** **TIDAK DIDUKUNG**.
- Tidak ada fitur untuk membatalkan Travel Order yang sudah memiliki `travel_rfp_id`.
- Tidak ada route untuk membatalkan `TravelRfp` (tidak ada `rfps.cancel`).

### E. Pembatalan Travel Request (Parent)
- **Route:** `POST /travel/requests/{travelRequest}/cancel` (`TravelRequestController::cancel`).
- **Policy:** Mengizinkan jika user memiliki `travel.manage` dan status TR bukan `'completed'` atau `'cancelled'`.
- **Dampak ke Booking:**  
  Method `TravelRequestController::cancel()` **HANYA** mengupdate baris `travel_requests.status = 'cancelled'`. Method ini **TIDAK** mengupdate `travel_bookings` maupun `travel_booking_services`.
  Akibatnya, jika TR dibatalkan setelah booking terbentuk, booking tetap berstatus `confirmed`, dan Reserved Credit vendor **tetap terpotong / tertahan**!

---

## 3. EXISTING PRICE ADJUSTMENT WORKFLOW

### A. Perubahan `estimated_cost` Sebelum Quotation Dipilih
- **Workflow:**  
  Vendor mengirimkan penawaran awal melalui paket kuotasi (`VendorQuotationPackage`).
- **Modifikasi Paket Existing:** **TIDAK ADA**. Tidak ada fitur edit kuotasi yang sudah disimpan.
- **Mekanisme Resmi:**
  1. Jika harga berubah sebelum disetujui, vendor/operator membuat paket kuotasi baru (`POST /travel/inquiries/{inquiry}/quotations`) dengan harga terkini.
  2. Atau operator meminta revisi via `POST /travel/inquiries/{inquiry}/revision`.
- **Dampak ke Credit Limit:**  
  Nol (0). Paket kuotasi yang belum dipilih tidak memotong Reserved Credit maupun Used Credit.

### B. Perubahan `actual_cost` Setelah Booking Dikonfirmasi
- **Route:** `PUT /travel/bookings/{booking}` (`TravelBookingController::update`).
- **Prasyarat:** Hanya dapat dilakukan jika booking **belum** memiliki tiket terverifikasi atau Travel Order (`!$booking->hasVerifiedTicketsOrOrders()`).
- **Eksekusi:**
  - Operator GA HO mengubah angka pada input `services.*.actual_cost`.
  - Sistem melakukan loop update:
    ```php
    $targetService->update($payloadData); // actual_cost diperbarui
    $totalAmount += $unitCost;
    ...
    $booking->update(['total_actual_amount' => $totalAmount]);
    ```
- **Analisis Dampak & Celah Keamanan:**
  1. **TIDAK ADA VALIDASI CREDIT LIMIT**: Controller tidak memanggil `VendorCreditLimitService::validateCreditAvailability()`.
  2. **TIDAK ADA PESSIMISTIC LOCK PADA VENDOR**: Controller tidak menjalankan `Vendor::lockForUpdate()`.
  3. **Over-Limit Risk**: Jika operator menaikkan harga dari Rp 5.000.000 menjadi Rp 50.000.000 sementara sisa Available Credit hanya Rp 2.000.000, transaksi tetap berhasil disimpan.
  4. **Dampak Otomatis di Runtime**: Karena `VendorCreditLimitService::getReservedCredit()` menghitung `SUM(actual_cost)`, Reserved Credit langsung naik menjadi Rp 50.000.000 dan Available Credit menjadi Rp 0 (bahkan bisa defisit jika limit terlampaui).

### C. Perubahan Harga Setelah Tiket Terbit & Travel Order Terbentuk
- **Status:** **DIBLOKIR**.
- Ditolak oleh `$booking->hasVerifiedTicketsOrOrders()`.

### D. Perubahan Harga Saat Travel Order Masuk RFP (Tahap Invoice Vendor)
- **Workflow:** `POST /travel/rfps` (`TravelRfpService::createRfp`).
- **Mekanisme:**
  Pada saat GA HO membuat RFP dari sekumpulan Travel Order yang telah terbit, GA HO dapat memasukkan nominal DPP aktual invoice (`dpp_amounts[$orderId]`).
- **Eksekusi Kode:**
  ```php
  $rawDpp = $hasCustomDpp ? $dppInputMap[$order->id] : $order->amount;
  ...
  $this->creditLimitService->validateRfpCreditLimit($vendor, $totalDpp);
  ...
  TravelRfpOrder::create([
      'travel_rfp_id' => $rfp->id,
      'travel_order_id' => $order->id,
      'dpp_amount' => number_format($actualDpp, 2, '.', ''),
  ]);
  ```
- **Karakteristik Finansial:**
  - `travel_orders.amount` asli **dipertahankan (tidak diubah)**.
  - `travel_booking_services.actual_cost` asli **dipertahankan (tidak diubah)**.
  - Nominal penyesuaian dicatat di pivot `travel_rfp_orders.dpp_amount` dan header `travel_rfps.total_dpp`.
  - Pengecekan limit dilakukan melalui `validateRfpCreditLimit()`.
  - Penguncian vendor dilakukan melalui `Vendor::where('id', $vendorId)->lockForUpdate()->firstOrFail()`.

### E. Penambahan Biaya, Denda Pembatalan, dan Refund
- **Penambahan Biaya Tambahan (Add-on/Reschedule):**  
  Tidak ada field khusus. Saat ini hanya dapat dimasukkan sebagai baris layanan baru bertipe `other` pada saat form booking manual atau form booking update.
- **Cancellation Fee & Refund:**  
  **TIDAK DIDUKUNG**. Tidak ada skema database maupun logika aplikasi yang mendukung pencatatan cancellation fee atau potongan refund.

---

## 4. EXISTING VENDOR CHANGE WORKFLOW

| Kondisi Lifecycle | Dukungan Workflow | Fakta Teknis di Repository |
|:---|:---:|:---|
| Booking baru dikonfirmasi | **TIDAK ADA** | Kolom `vendor_id` pada `travel_bookings` tidak ada dalam rule validasi `TravelBookingController::update()` dan tidak disertakan dalam `$headerUpdates`. |
| Sebelum tiket terbit | **TIDAK ADA** | Tidak ada tombol, controller, atau service untuk memindahkan booking ke vendor lain. |
| Setelah tiket terbit | **TIDAK ADA** | Dilarang oleh policy dan integritas dokumen vendor. |
| Setelah masuk Travel Order / RFP | **TIDAK ADA** | `travel_orders.vendor_id` dan `travel_rfps.vendor_id` terkunci permanen. |

> [!WARNING]
> Jangan pernah mengubah `travel_bookings.vendor_id` secara langsung via query SQL! Mengubah `vendor_id` tanpa migrasi relasi akan merusak konsistensi `VendorCategoryContact`, riwayat komunikasi email Graph API (`VendorEmailMessage`), `travel_orders`, dan query agregasi `VendorCreditLimitService`.

---

## 5. DATABASE FIELD & RELATIONSHIP MAPPING

Berikut adalah pemetaan entitas dan relasi database yang memengaruhi pembatalan dan penyesuaian harga:

```
[ travel_requests ]
  ├── id (PK)
  ├── status ('pending', 'approved', 'booked', 'ticket_issued', 'cancelled', ...)
  │
  └── hasMany ──> [ travel_bookings ]
                    ├── id (PK)
                    ├── travel_request_id (FK)
                    ├── vendor_id (FK -> vendors.id)
                    ├── status ('confirmed', 'ticket_issued', 'verified', 'cancelled', ...)
                    ├── total_actual_amount (DECIMAL 14,2)
                    │
                    ├── hasMany ──> [ travel_booking_services ]
                    │                 ├── id (PK)
                    │                 ├── travel_booking_id (FK)
                    │                 ├── service_type ('flight', 'hotel', ...)
                    │                 ├── status ('booked', 'ticketed', 'cancelled')
                    │                 ├── actual_cost (DECIMAL 14,2)
                    │                 │
                    │                 └── hasOne ──> [ travel_orders ]
                    │                                  ├── id (PK)
                    │                                  ├── travel_booking_service_id (FK)
                    │                                  ├── travel_booking_id (FK)
                    │                                  ├── vendor_id (FK)
                    │                                  ├── travel_rfp_id (FK nullable -> travel_rfps.id)
                    │                                  ├── amount (DECIMAL 14,2)
                    │                                  ├── status ('draft', 'issued', 'cancelled')
                    │                                  │
                    │                                  └── hasOne ──> [ travel_rfp_orders ] (Pivot)
                    │                                                   ├── travel_rfp_id (FK)
                    │                                                   ├── travel_order_id (FK)
                    │                                                   └── dpp_amount (DECIMAL 14,2)
                    │
                    └── hasMany ──> [ travel_rfps ]
                                      ├── id (PK)
                                      ├── vendor_id (FK)
                                      ├── status ('unpaid', 'paid', 'cancelled')
                                      ├── total_dpp (DECIMAL 14,2)
                                      ├── vat_amount (DECIMAL 14,2)
                                      └── total_expenses (DECIMAL 14,2)
```

### Relasi Status Agregasi (Cascade Effect):
1. Jika seluruh `travel_booking_services.status = 'cancelled'`, method `TravelBooking::evaluateStatusAggregation()` otomatis mengubah `travel_bookings.status = 'cancelled'`.
2. Jika seluruh `travel_bookings.status = 'cancelled'`, method `TravelRequest::evaluateStatusAggregation()` otomatis mengubah `travel_requests.status = 'cancelled'`.

---

## 6. RESERVED CREDIT IMPACT MATRIX

Menggunakan formula resmi Phase 5.5.2 Stage 2.1:
$$\text{Available Credit} = \max(0, \text{Credit Limit} - \text{Reserved Credit} - \text{Used Credit})$$

Asumsi dasar:
- Plafon Vendor: **Rp 50.000.000**.
- Booking Awal: **Rp 10.000.000** (2 service @ Rp 5.000.000).
- Kondisi Awal: Reserved Credit = Rp 10.000.000, Used Credit = Rp 0, Available Credit = Rp 40.000.000.

| Skenario | Status di Sistem Saat Ini | Reserved Credit (Sebelum -> Sesudah) | Used Credit (Sebelum -> Sesudah) | Available Credit (Sebelum -> Sesudah) | Dampak Bisnis & Integritas Data |
|:---|:---:|:---:|:---:|:---:|:---|
| **1. Booking dibatalkan seluruhnya** (sebelum tiket) | **Terkunci** (Guard Controller/Policy menolak) | Rp 10M $\rightarrow$ Rp 0 | Rp 0 $\rightarrow$ Rp 0 | Rp 40M $\rightarrow$ Rp 50M | Jika guard dibuka, plafon langsung pulih Rp 10M secara utuh. |
| **2. Satu service dibatalkan** (Service 1 Rp 5M) | **Belum Didukung** (Tidak ada endpoint) | Rp 10M $\rightarrow$ Rp 5M | Rp 0 $\rightarrow$ Rp 0 | Rp 40M $\rightarrow$ Rp 45M | Service 2 tetap booked. Plafon pulih sebesar nominal service 1 (Rp 5M). |
| **3. Booking dibatalkan setelah tiket terbit** | **Ditolak Total** (`hasVerifiedTicketsOrOrders`) | Rp 10M $\rightarrow$ N/A | Rp 0 $\rightarrow$ N/A | Rp 40M $\rightarrow$ N/A | Vendor sudah issue tiket. Pembatalan memerlukan perhitungan *cancellation fee/refund*. |
| **4. Harga booking naik** (Rp 10M $\rightarrow$ Rp 15M) | **Didukung di `update()`**, tapi **TANPA VALIDASI LIMIT** | Rp 10M $\rightarrow$ Rp 15M | Rp 0 $\rightarrow$ Rp 0 | Rp 40M $\rightarrow$ Rp 35M | **Risiko Tinggi**: Jika kenaikan melebihi Available Credit, sistem tidak memblokir! |
| **5. Harga booking turun** (Rp 10M $\rightarrow$ Rp 7M) | **Didukung di `update()`** | Rp 10M $\rightarrow$ Rp 7M | Rp 0 $\rightarrow$ Rp 0 | Rp 40M $\rightarrow$ Rp 43M | Selisih Rp 3M otomatis kembali menjadi Available Credit secara proporsional. |
| **6. Booking berpindah vendor** | **Tidak Didukung** | Vendor A: Rp 10M $\rightarrow$ N/A<br>Vendor B: Rp 0 $\rightarrow$ N/A | Rp 0 $\rightarrow$ N/A | Vendor A: Rp 40M<br>Vendor B: Sesuai limit B | Pemindahan vendor memerlukan mekanisme pembatalan di Vendor A dan reservasi baru di Vendor B. |
| **7. Booking sudah masuk RFP lalu dibatalkan** | **Tidak Didukung** | Rp 0 $\rightarrow$ Rp 0 (sudah keluar dr Reserved) | Rp 10M $\rightarrow$ N/A | Rp 40M $\rightarrow$ N/A | Travel Order sudah mengikat invoice. Pembatalan pada level ini memerlukan pembatalan RFP & nota retur. |

---

## 7. CONCURRENCY & FINANCIAL INTEGRITY RISKS

Dari penelusuran kode aktual, ditemukan 5 risiko konkurensi dan integritas finansial:

### Risiko 1: Celah Over-Limit pada `TravelBookingController::update()` (Severity: HIGH)
- **Fakta:** Pada method `update()`, GA HO dapat menaikkan `actual_cost` baris layanan sesuka hati.
- **Masalah:** Tidak ada pemanggilan `$creditLimitService->validateCreditAvailability()` dan tidak ada `Vendor::lockForUpdate()`.
- **Dampak:** Plafon kredit vendor dapat terlampaui tanpa disadari (*silent credit limit breach*).

### Risiko 2: Ketidakkonsistenan Pembatalan Parent TravelRequest (Severity: HIGH)
- **Fakta:** `TravelRequestController::cancel()` hanya mengubah `travel_requests.status = 'cancelled'`.
- **Masalah:** Relasi `travel_bookings` dan `travel_booking_services` di bawahnya tetap berstatus `'confirmed'` dan `'booked'`.
- **Dampak:** Plafon kredit vendor tetap terpotong pada `Reserved Credit` meskipun Travel Request-nya telah dinyatakan batal oleh user.

### Risiko 3: Deadlock / Orphaned Active Services pada Form Update (Severity: MEDIUM)
- **Fakta:** `TravelBookingController::update()` mencocokkan input dengan `$existingActiveServices` berdasarkan index array atau service ID.
- **Masalah:** Jika operator mengurangi jumlah baris layanan pada form (misal dari 2 layanan menjadi 1 layanan), baris kedua tidak dibatalkan di database. Namun `$totalAmount` pada header hanya menjumlahkan 1 layanan.
- **Dampak:** Terdapat perbedaan antara `travel_bookings.total_actual_amount` (Rp 5M) dengan `SUM(travel_booking_services.actual_cost)` (Rp 10M). Query `getReservedCredit()` yang menghitung langsung dari `travel_booking_services` akan menghitung Rp 10M, bukan Rp 5M!

### Risiko 4: Selisih Nominal antara Booking Service, TravelOrder, dan RFP (Severity: LOW-MEDIUM)
- **Fakta:**
  - `TravelBookingService.actual_cost` = Rp 5.000.000 (saat booking).
  - `TravelOrder.amount` = Rp 5.000.000 (saat tiket diverifikasi).
  - `TravelRfpOrder.dpp_amount` = Rp 5.200.000 (diinput oleh GA HO saat invoice vendor datang).
- **Integritas:**
  Pada saat masuk RFP, `getReservedCredit()` melepaskan service ini (-Rp 5.000.000) dan `calculateUsedCredit()` memasukkan RFP baru (+Rp 5.200.000).
  Perbedaan Rp 200.000 ini sudah divalidasi oleh `validateRfpCreditLimit()`, sehingga dari sisi limit aman. Namun terjadi perbedaan nominal historis antara booking dan invoice yang perlu diaudit secara transparan.

### Risiko 5: Ketiadaan Transaksi pada `TravelRequestController::cancel()` (Severity: LOW)
- **Fakta:** Method `cancel()` pada `TravelRequestController` tidak dibungkus `DB::transaction()`.

---

## 8. EXISTING FEATURE TEST COVERAGE

Berikut adalah hasil pengecekan cakupan pengujian otomatis (*feature tests*) terkait pembatalan dan penyesuaian harga:

1. **`tests/Feature/Travel/ManualBookingTest.php`**:
   - Menguji pembuatan booking manual, upload tiket, verifikasi tiket, dan method `update()`.
   - Menguji bahwa `$booking->hasVerifiedTicketsOrOrders()` memblokir `update()` jika tiket sudah diverifikasi.
   - **Belum menguji** apakah `update()` mematuhi Vendor Credit Limit.
2. **`tests/Feature/Travel/BookingAndTicketTest.php`**:
   - Menguji lifecycle booking standard, ticketing, dan status aggregation.
   - Terdapat pengujian dasar method `cancel()` pada skenario lama, namun terbukti bahwa guard `in_array(status, ['confirmed', ...])` memblokir pembatalan booking berstatus confirmed.
3. **`tests/Feature/Travel/RfpManagementTest.php`**:
   - Menguji pembuatan RFP dengan custom DPP (`dpp_amounts`).
   - Menguji penolakan jika Travel Order berstatus `cancelled`.
   - Menguji penolakan jika Travel Order berasal dari vendor berbeda.
4. **`tests/Feature/Travel/QuotationCreditLimitGateTest.php` & `ManualBookingCreditLimitGateTest.php`**:
   - Menguji secara ketat penolakan over-limit saat pemilihan kuotasi dan pembuatan manual booking baru.
   - **Belum menguji** penyesuaian harga pada booking existing.

---

## 9. GAP ANALYSIS

| Fitur / Kebutuhan Bisnis | Ekspektasi Bisnis Travel Management | Kondisi Aktual Repository | Kategori Gap |
|:---|:---|:---|:---:|
| **Pembatalan Booking (Pre-Ticketing)** | GA HO dapat membatalkan booking sebelum tiket diterbitkan, dan plafon kredit otomatis kembali utuh. | **DIBLOKIR** oleh guard status `confirmed` pada controller & policy. | **Fungsional & Otorisasi** |
| **Pembatalan Permintaan (TR Cancel)** | Jika TR dibatalkan, seluruh booking di bawahnya otomatis batal dan kredit kembali. | TR batal, tapi booking dan booking services tetap `confirmed`. Kredit tetap tertahan. | **Integritas Relasi Data** |
| **Pemeriksaan Limit saat Update Harga** | Jika GA HO menaikkan harga pada form update booking, sistem wajib memvalidasi sisa limit. | Update berjalan tanpa validasi limit sama sekali. Over-limit dapat terjadi. | **Keamanan Finansial (CRITICAL)** |
| **Pembatalan Parsial per Layanan** | GA HO dapat membatalkan 1 dari 3 tiket/layanan jika 1 pax batal berangkat. | Tidak ada endpoint/mekanisme pembatalan parsial. | **Fitur Belum Tersedia** |
| **Pembatalan Pasca-Tiket (Refund/Void)** | Pembatalan tiket yang sudah terbit dengan memperhitungkan biaya pembatalan vendor (*penalty fee*). | Ditolak total dengan pesan "butuh proses koreksi khusus" yang belum dibuat. | **Fitur Belum Tersedia** |
| **Perubahan Vendor pada Booking** | Dapat memindahkan pesanan dari Vendor A ke Vendor B secara resmi. | Tidak tersedia workflow. Kolom `vendor_id` tidak dapat diubah. | **Fitur Belum Tersedia** |

---

## 10. REKOMENDASI BUSINESS RULES

Berdasarkan temuan audit teknis, direkomendasikan perumusan aturan bisnis baku berikut sebelum implementasi berikutnya:

1. **Aturan Pembatalan Booking Mandiri (Pre-Ticketing / Pre-Order)**:
   - Pembatalan HANYA boleh dilakukan jika booking **belum memiliki tiket terverifikasi dan belum memiliki Travel Order** (`!$booking->hasVerifiedTicketsOrOrders()`).
   - Jika syarat terpenuhi:
     - `travel_bookings.status` diubah menjadi `'cancelled'`.
     - Seluruh `travel_booking_services.status` diubah menjadi `'cancelled'`.
     - Reserved Credit vendor terkait otomatis pulih 100% sebesar nominal yang dibatalkan.
     - Pembatalan wajib dicatat dalam log/notes dengan menyertakan alasan pembatalan dan nama user operator.
2. **Aturan Sinkronisasi Pembatalan Travel Request**:
   - Jika Site HR/GA atau GA HO membatalkan `TravelRequest`, sistem wajib secara berjenjang (*cascading*) membatalkan seluruh `travel_bookings` yang belum memiliki tiket terverifikasi/Travel Order, sehingga Reserved Credit vendor tidak menjadi *orphaned/stuck*.
3. **Aturan Validasi Credit Limit pada Perubahan Harga (`update()`)**:
   - Jika nominal baru > nominal lama (terjadi kenaikan harga):
     - Hitung selisih kenaikan: $\Delta = \text{Nominal Baru} - \text{Nominal Lama}$.
     - Kunci vendor dengan `Vendor::lockForUpdate()`.
     - Validasi apakah $\Delta \le \text{Available Credit}$.
     - Jika tidak cukup, tolak update dengan pesan: *"Credit Limit Tidak Mencukupi untuk penambahan biaya sebesar Rp ..."*.
   - Jika nominal baru < nominal lama (terjadi penurunan harga):
     - Izinkan perubahan; selisih penurunan otomatis menambah Available Credit.
4. **Aturan Status Pasca-Tiket & Pasca-Order**:
   - Booking yang sudah memiliki tiket terverifikasi atau Travel Order **TETAP TIDAK BOLEH DIBATALKAN ATAU DIUBAH HARGA-NYA** melalui form standar.
   - Setiap perbedaan harga pasca-tiket diselesaikan secara resmi pada tahap invoice RFP melalui field penyesuaian DPP (`dpp_amounts`).

---

## 11. REKOMENDASI URUTAN IMPLEMENTASI BERIKUTNYA

Agar pengembangan modul Phase 5.5.2 tetap terkontrol, aman, dan *backward-compatible*, disarankan urutan tahapan implementasi sebagai berikut:

```
[ Stage 2.4.1: Audit & Investigasi Lifecycle ] (SELESAI - Current)
                     │
                     ▼
[ Stage 2.4.2: Booking Update Price Adjustment Credit Limit Gate ]
  • Terapkan pessimistic lock dan validasi delta kenaikan harga pada TravelBookingController::update()
  • Feature test penolakan jika kenaikan harga melebihi Available Credit
                     │
                     ▼
[ Stage 2.4.3: Controlled Pre-Ticketing Cancellation & Credit Release ]
  • Perbaiki TravelBookingPolicy & Controller guard agar mengizinkan pembatalan booking berstatus 'confirmed'
    yang BELUM memiliki verified ticket / Travel Order
  • Pastikan TravelBookingServices ikut cancelled dan Reserved Credit pulih 100%
  • Sinkronisasikan pembatalan pada TravelRequestController::cancel()
                     │
                     ▼
[ Stage 2.4.4: UI Guidance & Operator Alerts ]
  • Tampilkan indikator kredit pada form edit booking dan modal konfirmasi pembatalan
```

---

## 12. KONFIRMASI INTEGRITAS SISTEM (STOP CONDITION)

Sesuai instruksi tugas:
- **TIDAK ADA** kode aplikasi yang diubah pada turn ini.
- **TIDAK ADA** migration yang dibuat atau dijalankan.
- **TIDAK ADA** perubahan struktur database maupun data database.
- **TIDAK ADA** test yang diubah.
- Seluruh investigasi bersifat **READ-ONLY**.

Tim saat ini **BERHENTI (STOP)** untuk menunggu evaluasi, konfirmasi, dan persetujuan dari Software Architect / User sebelum melanjutkan ke tahapan berikutnya.
