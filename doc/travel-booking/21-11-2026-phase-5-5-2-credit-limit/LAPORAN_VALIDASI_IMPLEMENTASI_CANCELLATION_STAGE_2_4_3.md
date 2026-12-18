# LAPORAN VALIDASI TEKNIS & PERSIAPAN IMPLEMENTASI
## EIMS Travel Management — Phase 5.5.2
### Stage 2.4.3: Controlled Pre-Ticketing Cancellation & Credit Release

**Dokumen:** Laporan Audit & Validasi Teknis Pre-Ticketing Cancellation & Credit Release  
**Status:** READ-ONLY INVESTIGATION & DESIGN SPECIFICATION COMPLETE  
**Tanggal:** 21 November 2026  
**Penulis:** Senior Laravel Software Architect & Backend Engineer  
**Target File Output:** `docs/travel-booking/LAPORAN_VALIDASI_IMPLEMENTASI_CANCELLATION_STAGE_2_4_3.md`  

---

## DAFTAR ISI
1. [Kondisi Aktual Cancellation Booking (`TravelBookingController::cancel` & `TravelBookingPolicy::cancel`)](#1-kondisi-aktual-cancellation-booking)
2. [Kondisi Aktual Cancellation Travel Request (`TravelRequestController::cancel`)](#2-kondisi-aktual-cancellation-travel-request)
3. [Status dan Relasi Database yang Relevan](#3-status-dan-relasi-database-yang-relevan)
4. [Dampak Pembatalan terhadap Reserved Credit & Used Credit](#4-dampak-pembatalan-terhadap-reserved-credit--used-credit)
5. [Analisis Concurrency dan Database Locking](#5-analisis-concurrency-dan-database-locking)
6. [Rekomendasi Aturan Pembatalan Parent-Child (Travel Request vs Bookings)](#6-rekomendasi-aturan-pembatalan-parent-child)
7. [Daftar File yang Perlu Diubah pada Tahap Implementasi](#7-daftar-file-yang-perlu-diubah-pada-tahap-implementasi)
8. [Rencana Feature Test Komprehensif (13 Skenario Uji)](#8-rencana-feature-test-komprehensif)
9. [Analisis Risiko dan Mitigasi](#9-analisis-risiko-dan-mitigasi)
10. [Konfirmasi Integritas Sistem](#10-konfirmasi-integritas-sistem)

---

## 1. KONDISI AKTUAL CANCELLATION BOOKING

### 1.1. Pemeriksaan `TravelBookingPolicy::cancel()`
Berdasarkan inspeksi langsung pada `app/Policies/TravelBookingPolicy.php`:

```php
// app/Policies/TravelBookingPolicy.php:73-86
public function cancel(User $user, TravelBooking $booking): bool
{
    // Hanya GA HO atau Admin yang bisa membatalkan booking
    if (!in_array($user->role, ['ga_ho', 'admin', 'superadmin'], true)) {
        return false;
    }

    // Tidak bisa membatalkan booking yang sudah confirmed, ticket_issued, verified, atau completed
    if (in_array($booking->status, ['confirmed', 'ticket_issued', 'verified', 'completed', 'cancelled'], true)) {
        return false;
    }

    return true;
}
```

#### Temuan Arsitektural:
1. **Total Blockade terhadap Seluruh Booking:**  
   Pada arsitektur EIMS Travel Management, setiap `TravelBooking` yang terbentuk—baik melalui Quotation Selection (`VendorQuotationController::select`) maupun Manual Booking (`TravelBookingController::storeManualBooking`)—langsung diinisialisasi dengan status `'confirmed'`.  
   Karena `'confirmed'` dimasukkan ke dalam daftar status terlarang pada baris 81 di atas, method `TravelBookingPolicy::cancel()` **selalu mengembalikan `false` (403 Forbidden)** untuk setiap booking normal yang ada di sistem.
2. **Kondisi Kontradiktif:**  
   Tidak ada status `'pending'` atau `'draft'` pada lifecycle `TravelBooking`. Akibatnya, method `cancel()` pada policy tersebut sebelumnya tidak pernah dapat dieksekusi secara legal oleh GA HO maupun Admin.

### 1.2. Pemeriksaan `TravelBookingController::cancel()`
Berdasarkan inspeksi pada `app/Http/Controllers/Travel/TravelBookingController.php`:

```php
// app/Http/Controllers/Travel/TravelBookingController.php:384-406
public function cancel(Request $request, TravelBooking $booking)
{
    $this->authorize('cancel', $booking);

    if (in_array($booking->status, ['confirmed', 'ticket_issued', 'verified', 'completed', 'cancelled'], true)) {
        return back()->with('error', 'Booking tidak dapat dibatalkan pada status saat ini.');
    }

    $request->validate([
        'cancellation_reason' => 'required|string|max:500',
    ]);

    $booking->update([
        'status' => 'cancelled',
        'cancellation_reason' => $request->cancellation_reason,
        'cancelled_at' => now(),
        'cancelled_by' => auth()->id(),
    ]);

    return redirect()->route('travel.bookings.show', $booking)
        ->with('success', 'Booking berhasil dibatalkan.');
}
```

#### Celah dan Keterbatasan:
1. **Duplikasi Guard yang Mengunci:**  
   Controller memiliki validasi duplikat `in_array($booking->status, ['confirmed', ...])` yang juga memblokir pembatalan booking berstatus `confirmed`.
2. **Tidak Ada Pembatalan Layanan Anak (`TravelBookingService`):**  
   Jika booking berhasil diubah statusnya menjadi `'cancelled'`, controller saat ini **hanya meng-update tabel `travel_bookings`**. Baris-baris pada tabel anak `travel_booking_services` dibiarkan berstatus `'booked'`!  
   *Catatan Kritis:* Karena `VendorCreditLimitService::getReservedCredit()` memfilter `travel_bookings.status != 'cancelled' AND travel_booking_services.status != 'cancelled'`, membatalkan booking header memang mengeluarkan service dari perhitungan via header join, namun secara konsistensi data relational child services berstatus `'booked'` di dalam booking `'cancelled'` adalah *state anomaly*. Child services wajib disinkronkan ke status `'cancelled'`.
3. **Absennya Database Transaction dan Pessimistic Lock:**  
   Tidak ada `DB::transaction()` dan tidak ada `lockForUpdate()` pada entitas `Vendor` terkait untuk mencegah race condition pelepasan credit limit saat pembatalan dilakukan bersamaan dengan transaksi booking lain.
4. **Tidak Mengupdate Status Parent Travel Request:**  
   Ketika booking dibatalkan, status `TravelRequest` tidak dievaluasi ulang.

### 1.3. Kondisi Blade UI (`resources/views/travel/bookings/show.blade.php`)
Pada baris 82 dan baris 931:
```blade
@if(!in_array($booking->status, ['confirmed', 'ticket_issued', 'verified', 'completed', 'cancelled']))
    {{-- Tombol dan Modal Batalkan Booking --}}
@endif
```
Kondisi Blade di atas menyembunyikan tombol "Batalkan Booking" dan modal `#cancelBookingModal` secara total dari tampilan GA HO karena booking berstatus `confirmed`.

---

## 2. KONDISI AKTUAL CANCELLATION TRAVEL REQUEST

### 2.1. Pemeriksaan `TravelRequestPolicy::cancel()`
Berdasarkan inspeksi pada `app/Policies/TravelRequestPolicy.php`:

```php
// app/Policies/TravelRequestPolicy.php:127-147
public function cancel(User $user, TravelRequest $travelRequest): bool
{
    // Hanya pemohon, GA HO, atau Admin yang bisa membatalkan
    $canCancel = $travelRequest->user_id === $user->id
        || in_array($user->role, ['ga_ho', 'admin', 'superadmin'], true);

    if (!$canCancel) {
        return false;
    }

    // Tidak bisa membatalkan jika sudah completed atau cancelled
    if (in_array($travelRequest->status, ['completed', 'cancelled'], true)) {
        return false;
    }

    return true;
}
```

### 2.2. Pemeriksaan `TravelRequestController::cancel()`
Berdasarkan inspeksi pada `app/Http/Controllers/Travel/TravelRequestController.php`:

```php
// app/Http/Controllers/Travel/TravelRequestController.php:337-362
public function cancel(Request $request, TravelRequest $travelRequest)
{
    $this->authorize('cancel', $travelRequest);

    $request->validate([
        'cancellation_reason' => 'required|string|max:500',
    ]);

    $travelRequest->update([
        'status' => 'cancelled',
        'cancellation_reason' => $request->cancellation_reason,
        'cancelled_at' => now(),
        'cancelled_by' => auth()->id(),
    ]);

    // Update status SPD jika ada
    if ($travelRequest->spd) {
        $travelRequest->spd->update(['status' => 'cancelled']);
    }

    return redirect()->route('travel.requests.show', $travelRequest)
        ->with('success', 'Travel Request berhasil dibatalkan.');
}
```

#### Celah Kritis (Orphaned Booking & Stuck Credit):
1. **Tidak Ada Sinkronisasi ke Child Bookings:**  
   Ketika pemohon, GA HO, atau Admin membatalkan `TravelRequest` yang telah memiliki booking confirmed, `TravelRequestController::cancel()` **sama sekali tidak menyentuh `travel_bookings` maupun `travel_booking_services`**.
2. **Akibat Fatal pada Credit Limit:**  
   Booking anak tetap berstatus `'confirmed'` dan child services tetap berstatus `'booked'`. Akibatnya, `VendorCreditLimitService::getReservedCredit()` tetap menganggap booking tersebut aktif dan **Reserved Credit vendor tetap terkunci (stuck)** untuk perjalanan yang sebenarnya sudah dibatalkan!
3. **Absennya Proteksi Terhadap Tiket/Order:**  
   Jika tiket sudah terbit (`ticketed`/`verified`) atau Travel Order sudah dibuat, `TravelRequestController::cancel()` saat ini tetap mengizinkan pembatalan Travel Request tanpa memeriksa apakah child booking sudah memiliki konsekuensi finansial legal.

---

## 3. STATUS DAN RELASI DATABASE YANG RELEVAN

Berdasarkan migration aktual:
- `2026_11_10_000001_create_travel_requests_table.php`
- `2026_11_10_000006_create_travel_bookings_and_tickets_tables.php`

### 3.1. Validitas Nilai ENUM
| Kolom Database | Definisi Enum Aktual pada Schema Migration | Status `'cancelled'` Valid? |
|---|---|:---:|
| `travel_bookings.status` | `'confirmed'`, `'ticket_issued'`, `'verified'`, `'completed'`, `'cancelled'` | **YA (Native Enum)** |
| `travel_booking_services.status` | `'booked'`, `'ticketed'`, `'cancelled'` | **YA (Native Enum)** |
| `travel_requests.status` | `'draft'`, `'submitted'`, `'pending_approval'`, `'approved'`, `'rejected'`, `'in_inquiry'`, `'quoted'`, `'booked'`, `'ticketed'`, `'in_travel'`, `'completed'`, `'cancelled'` | **YA (Native Enum)** |

> **Kesimpulan Skema:** Nilai `'cancelled'` telah terdefinisi secara sah di seluruh tabel terkait sejak migration awal. **Sama sekali tidak memerlukan migration skema baru.**

### 3.2. Kolom Pendukung Pembatalan
- Pada tabel `travel_bookings`:
  - `status` (string/enum)
  - `cancellation_reason` (text, nullable)
  - `cancelled_at` (timestamp, nullable)
  - `cancelled_by` (foreign key ke `users.id`, nullable)
- Pada tabel `travel_booking_services`:
  - `status` (string/enum: `'booked'`, `'ticketed'`, `'cancelled'`)
  - `notes` (text, nullable)
- Pada tabel `travel_requests`:
  - `status` (string/enum)
  - `cancellation_reason` (text, nullable)
  - `cancelled_at` (timestamp, nullable)
  - `cancelled_by` (foreign key ke `users.id`, nullable)

### 3.3. Method Pengaman Eksisting: `hasVerifiedTicketsOrOrders()`
Model `TravelBooking` (`app/Models/TravelBooking.php:123-138`) telah memiliki method proteksi:
```php
public function hasVerifiedTicketsOrOrders(): bool
{
    // Cek apakah ada tiket berstatus verified
    $hasVerifiedTickets = $this->tickets()
        ->where('status', 'verified')
        ->exists();

    if ($hasVerifiedTickets) {
        return true;
    }

    // Cek apakah ada travel order
    return $this->travelOrders()->exists();
}
```
Metode ini adalah *ground truth* untuk memvalidasi apakah booking sudah memasuki fase post-ticketing atau penagihan finansial.

---

## 4. DAMPAK PEMBATALAN TERHADAP RESERVED CREDIT & USED CREDIT

### 4.1. Formula Perhitungan Kredit
Berdasarkan implementasi Stage 2.1 pada `VendorCreditLimitService.php`:
$$\text{Available Credit} = \text{Credit Limit} - \text{Reserved Credit} - \text{Used Credit}$$

Dimana `Reserved Credit` dihitung oleh method:
```php
public function getReservedCredit(Vendor|int $vendor): float
{
    // ...
    return (float) TravelBookingService::query()
        ->whereHas('travelBooking', function ($query) use ($vendorId) {
            $query->where('vendor_id', $vendorId)
                ->where('status', 'confirmed') // <--- HANYA CONFIRMED
                ->where('status', '!=', 'cancelled')
                ->whereDoesntHave('travelOrders');
        })
        ->where('status', 'booked')            // <--- HANYA BOOKED
        ->where('status', '!=', 'cancelled')
        ->sum('actual_cost');
}
```

### 4.2. Mekanisme Pelepasan Kredit Otomatis (Real-Time Release)
Ketika booking pre-ticketing dibatalkan:
1. `travel_bookings.status` diubah menjadi `'cancelled'`.
2. Seluruh `travel_booking_services.status` diubah menjadi `'cancelled'`.
3. Sesuai query `getReservedCredit()` di atas:
   - Header booking tidak lagi memenuhi syarat `where('status', 'confirmed')`.
   - Child services tidak lagi memenuhi syarat `where('status', 'booked')`.
4. Nilai `actual_cost` dari booking tersebut **secara instan (0 detik)** keluar dari perhitungan `getReservedCredit()`.
5. `Available Credit` vendor otomatis naik sebesar total nominal booking yang dibatalkan tanpa perlu batch job, observer tambahan, atau field saldo denormalisasi.
6. `Used Credit` sama sekali tidak terpengaruh karena booking belum pernah dibuatkan Travel Order maupun RFP.

---

## 5. ANALISIS CONCURRENCY DAN DATABASE LOCKING

### 5.1. Skenario Balapan (Race Condition)
Pelepasan kredit terjadi saat transaksi lain (seperti GA HO lain yang sedang memilih quotation atau membuat manual booking) juga membaca Available Credit vendor yang sama.

Jika pembatalan dan pemesanan baru berjalan serentak tanpa lock:
- Thread A (Pembatalan Booking) membaca vendor.
- Thread B (Pemilihan Quotation) membaca Available Credit vendor sebelum Thread A selesai commit, sehingga Thread B mungkin ditolak secara keliru karena kredit dianggap belum cukup.
- Atau sebaliknya, dua pembatalan concurrent dapat menyebabkan inkonsistensi status.

### 5.2. Pola Pessimistic Locking Terstandarisasi
Konsisten dengan Stage 2.2, Stage 2.3, dan Stage 2.4.2:
```php
DB::transaction(function () use ($booking, $reason, $user) {
    // 1. Kunci baris vendor untuk serialisasi transaksi kredit
    $vendor = Vendor::where('id', $booking->vendor_id)
        ->lockForUpdate()
        ->firstOrFail();

    // 2. Kunci baris booking
    $booking = TravelBooking::where('id', $booking->id)
        ->lockForUpdate()
        ->firstOrFail();

    // 3. Validasi ulang status di dalam lock
    if ($booking->status === 'cancelled') {
        throw new \DomainException('Booking sudah dibatalkan sebelumnya.');
    }

    if ($booking->status !== 'confirmed' || $booking->hasVerifiedTicketsOrOrders()) {
        throw new \DomainException('Booking tidak dapat dibatalkan karena sudah memiliki tiket/travel order atau berada pada status yang tidak diizinkan.');
    }

    // 4. Update status booking dan services
    $booking->update([
        'status' => 'cancelled',
        'cancellation_reason' => $reason,
        'cancelled_at' => now(),
        'cancelled_by' => $user->id,
    ]);

    $booking->bookingServices()->update([
        'status' => 'cancelled',
    ]);
});
```

### 5.3. Pencegahan Deadlock pada Pembatalan Parent Travel Request
Ketika parent `TravelRequest` dibatalkan dan memiliki beberapa booking dengan vendor berbeda:
- **Aturan Pengurutan Kunci (Lock Ordering):**  
  Untuk mencegah circular wait (deadlock), ambil seluruh ID vendor unik yang terkait dengan child bookings, lalu urutkan secara menaik (`sort()`) sebelum melakukan `lockForUpdate()`:
  ```php
  $vendorIds = $travelRequest->bookings()->pluck('vendor_id')->unique()->sort()->values();
  Vendor::whereIn('id', $vendorIds)->lockForUpdate()->get();
  ```

---

## 6. REKOMENDASI ATURAN PEMBATALAN PARENT-CHILD (TRAVEL REQUEST VS BOOKINGS)

### 6.1. Matriks Integritas Lifecycle Pembatalan

| Kondisi Travel Request | Keberadaan Child Bookings | Status Tiket / Travel Order | Tindakan Sistem |
|---|---|---|---|
| **Submitted / Pending Approval / Approved / In Inquiry** | Tidak ada booking | Tidak ada | **Izinkan Pembatalan TR.** Ubah status TR menjadi `'cancelled'`. Batalkan SPD jika ada. |
| **Quoted / Booked** | Ada booking berstatus `'confirmed'` | **TIDAK ADA** tiket terverifikasi atau Travel Order (`hasVerifiedTicketsOrOrders() === false`) | **Izinkan Pembatalan TR.** Secara atomik (`DB::transaction`):<br>1. Batalkan seluruh child bookings (`status = 'cancelled'`).<br>2. Batalkan seluruh child services (`status = 'cancelled'`).<br>3. Batalkan parent TR (`status = 'cancelled'`).<br>4. Batalkan SPD jika ada.<br>5. Reserved Credit seluruh vendor otomatis terlepas. |
| **Booked / Ticketed / In Travel** | Ada booking yang **MEMILIKI** tiket terverifikasi atau Travel Order (`hasVerifiedTicketsOrOrders() === true`) | **ADA** tiket terverifikasi atau Travel Order aktif | **TOLAK PEMBATALAN TR.** Sistem menampilkan flash error:<br>*"Travel Request tidak dapat dibatalkan karena Booking #{number} telah memiliki tiket terverifikasi atau Travel Order. Hubungi Finance/GA HO untuk prosedur pembatalan khusus/koreksi invoice."* |

### 6.2. Status Aggregation Synchronization
Setelah sebuah booking dibatalkan secara parsial (misal TR memiliki 2 booking, 1 dibatalkan, 1 masih aktif):
- Method `evaluateStatusAggregation()` pada `TravelRequest` harus dipanggil untuk mengevaluasi apakah status TR tetap `'booked'`, `'quoted'`, atau disesuaikan.
- Jika seluruh child bookings pada TR dibatalkan melalui booking cancel, TR dapat kembali ke status evaluasi yang sesuai atau tetap mempertahankan riwayat inquiry.

---

## 7. DAFTAR FILE YANG PERLU DIUBAH PADA TAHAP IMPLEMENTASI

### 7.1. Backend Policies & Controllers
1. **`app/Policies/TravelBookingPolicy.php`**
   - Perbarui method `cancel()`:
     - Izinkan pembatalan jika role adalah `ga_ho`, `admin`, atau `superadmin`.
     - Tolak jika `$booking->status === 'cancelled'`.
     - Izinkan jika status adalah `'confirmed'` **DAN** `!$booking->hasVerifiedTicketsOrOrders()`.
     - Tolak jika `$booking->hasVerifiedTicketsOrOrders()` bernilai `true` atau status sudah `ticket_issued`, `verified`, `completed`.

2. **`app/Http/Controllers/Travel/TravelBookingController.php`**
   - Perbarui method `cancel()`:
     - Pertahankan `$this->authorize('cancel', $booking)`.
     - Lakukan penguncian vendor dan booking di dalam `DB::transaction()`.
     - Validasi `$booking->hasVerifiedTicketsOrOrders()`.
     - Update booking ke status `'cancelled'` beserta metadata pembatalan.
     - Update relasi `$booking->bookingServices()->update(['status' => 'cancelled'])`.
     - Panggil `$booking->travelRequest?->evaluateStatusAggregation()`.

3. **`app/Policies/TravelRequestPolicy.php`**
   - Perbarui method `cancel()`:
     - Periksa apakah terdapat child booking yang `hasVerifiedTicketsOrOrders() === true`. Jika ada, return `false`.

4. **`app/Http/Controllers/Travel/TravelRequestController.php`**
   - Perbarui method `cancel()`:
     - Lakukan validasi pre-check: jika ada booking dengan `hasVerifiedTicketsOrOrders() === true`, redirect back dengan flash error informatif.
     - Bungkus proses dalam `DB::transaction()`.
     - Kunci seluruh vendor terkait (`Vendor::whereIn('id', $vendorIds)->lockForUpdate()`).
     - Kunci dan batalkan seluruh child booking aktif (`status = 'confirmed'`) dan child services (`status = 'booked'`).
     - Update status Travel Request menjadi `'cancelled'` beserta metadata pembatalan.
     - Update SPD terkait menjadi `'cancelled'`.

### 7.2. Frontend Views (Blade)
5. **`resources/views/travel/bookings/show.blade.php`**
   - Perbarui kondisi pengecekan visibilitas tombol "Batalkan Booking" dan `#cancelBookingModal`:
     - Tampilkan tombol jika user berhak (`@can('cancel', $booking)`) dan `$booking->status === 'confirmed'` serta `!$booking->hasVerifiedTicketsOrOrders()`.
     - Sembunyikan jika status `'cancelled'` atau sudah memiliki tiket/order.
6. **`resources/views/travel/requests/show.blade.php`**
   - Perbarui tampilan tombol pembatalan Travel Request agar memberikan peringatan jika terdapat child booking aktif yang akan ikut dibatalkan, atau menonaktifkan tombol jika terdapat tiket terverifikasi/travel order.

---

## 8. RENCANA FEATURE TEST KOMPREHENSIF

Akan dibuat suite feature test baru yang berdedikasi:  
**`tests/Feature/Travel/BookingCancellationCreditReleaseTest.php`**  
Mencakup **13 skenario uji komprehensif**:

1. **`test_ga_ho_can_cancel_confirmed_booking_without_tickets_or_orders`**  
   Memverifikasi bahwa GA HO dapat membatalkan booking berstatus `confirmed` yang belum memiliki tiket atau travel order.
2. **`test_cancellation_marks_all_child_booking_services_as_cancelled`**  
   Memverifikasi bahwa seluruh baris pada `travel_booking_services` yang terkait berubah status menjadi `'cancelled'`.
3. **`test_reserved_credit_is_automatically_released_after_booking_cancellation`**  
   Memverifikasi bahwa `VendorCreditLimitService::getReservedCredit()` berkurang sebesar nilai booking yang dibatalkan dan `Available Credit` meningkat secara tepat.
4. **`test_cancellation_is_rejected_if_booking_has_verified_tickets`**  
   Memverifikasi bahwa booking yang telah memiliki tiket berstatus `verified` ditolak untuk dibatalkan (HTTP 403 / redirect error).
5. **`test_cancellation_is_rejected_if_booking_has_travel_order`**  
   Memverifikasi bahwa booking yang sudah memiliki relasi `TravelOrder` ditolak untuk dibatalkan.
6. **`test_cancellation_is_rejected_if_booking_already_cancelled`**  
   Memverifikasi bahwa pembatalan berulang pada booking yang sudah berstatus `cancelled` ditolak (idempotency & error handling).
7. **`test_unauthorized_roles_cannot_cancel_booking`**  
   Memverifikasi bahwa user non-otoritas (User pemohon biasa, Finance tanpa hak GA, Vendor) ditolak dengan HTTP 403 saat mencoba membatalkan booking.
8. **`test_cancelling_travel_request_cascades_cancellation_to_all_pre_ticketing_child_bookings`**  
   Memverifikasi bahwa membatalkan Travel Request secara otomatis membatalkan seluruh child booking berstatus `confirmed` dan child services terkait.
9. **`test_cancelling_travel_request_releases_reserved_credit_for_all_affected_vendors`**  
   Memverifikasi bahwa Reserved Credit dari beberapa vendor berbeda yang terkait dengan satu Travel Request terlepas secara simultan.
10. **`test_cancelling_travel_request_is_blocked_if_any_child_booking_has_verified_tickets_or_orders`**  
    Memverifikasi bahwa jika satu dari child booking pada Travel Request sudah memiliki tiket terverifikasi / Travel Order, pembatalan Travel Request diblokir secara total dan data tidak berubah.
11. **`test_cancellation_requires_cancellation_reason`**  
    Memverifikasi validasi form bahwa `cancellation_reason` wajib diisi (string, max 500).
12. **`test_pessimistic_locking_prevents_race_condition_during_cancellation`**  
    Memverifikasi bahwa pembatalan booking mengeksekusi locking vendor dan integritas data terjaga dalam transaksi.
13. **`test_ui_cancellation_button_visibility_rules`**  
    Memverifikasi render tampilan Blade pada `travel.bookings.show` menampilkan tombol pembatalan hanya untuk booking yang memenuhi syarat pra-ticketing.

---

## 9. ANALISIS RISIKO DAN MITIGASI

### 9.1. Evaluasi Test Eksisting: `VendorInquiryTest::test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking()`
Pada `tests/Feature/Travel/VendorInquiryTest.php` baris 822-830:
```php
// Ordinary cancellation is rejected after booking is confirmed and final confirmation is sent
$cancelResponse = $this->actingAs($this->hrdUser)->post(route('travel.bookings.cancel', $booking), [
    'cancellation_reason' => 'Perjalanan dinas dibatalkan oleh Project Manager.',
]);
$cancelResponse->assertStatus(403);
```
- **Analisis Dampak:**  
  Dalam test di atas, `$this->hrdUser` berperan sebagai HRD (`role = 'hrd'`).  
  Berdasarkan `TravelBookingPolicy::cancel()`, role yang memiliki wewenang membatalkan booking adalah `ga_ho`, `admin`, dan `superadmin`. User HRD **bukanlah** role yang berhak membatalkan booking.  
  Oleh karena itu, panggilan di atas **akan tetap menghasilkan status 403 Forbidden** karena faktor otorisasi role (`hrdUser` tidak diizinkan membatalkan booking).  
- **Mitigasi:**  
  Logika otorisasi role tetap terjaga. Test eksisting ini tidak akan mengalami regresi tak terduga karena kegagalan 403-nya tetap dijamin oleh pemeriksaan peran pengguna (`!in_array($user->role, ['ga_ho', 'admin', 'superadmin'])`).

### 9.2. Risiko Inkonsistensi Parsial Child Service
- **Risiko:** Pemanggilan update hanya pada `TravelBooking` tanpa mengupdate `TravelBookingService` menyebabkan status service tetap `booked`.
- **Mitigasi:** Wajibkan update massal `$booking->bookingServices()->update(['status' => 'cancelled'])` di dalam transaksi database yang sama.

### 9.3. Risiko Orphaned SPD pada Pembatalan Travel Request
- **Risiko:** Travel Request dibatalkan namun status SPD tetap aktif.
- **Mitigasi:** Pertahankan dan perkuat sinkronisasi `$travelRequest->spd?->update(['status' => 'cancelled'])` di dalam transaksi pembatalan TR.

---

## 10. KONFIRMASI INTEGRITAS SISTEM

1. **Read-Only Compliance:**  
   Pemeriksaan ini dilakukan murni secara **READ-ONLY**.  
   - Tidak ada file aplikasi, policy, controller, model, migration, seeder, maupun Blade yang dimodifikasi.  
   - Tidak ada migration yang dijalankan.  
   - Database schema dan data tetap 100% utuh dan tidak tersentuh.
2. **Kesiapan Implementasi:**  
   Seluruh premis bisnis, relasi database, logika pelepasan kredit, serta kebutuhan proteksi concurrency telah divalidasi dan siap untuk diimplementasikan pada langkah Stage 2.4.3 berikutnya setelah persetujuan laporan ini.
