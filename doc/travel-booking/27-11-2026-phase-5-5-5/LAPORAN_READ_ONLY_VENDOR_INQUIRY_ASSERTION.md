# LAPORAN INVESTIGASI READ-ONLY
## Phase 5.5.5.5.9 — Audit Assertion `VendorInquiryTest` Baris 826

**Project:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Modul:** Travel Management – Vendor Inquiry & Booking Cancellation  
**File Target:** `tests/Feature/Travel/VendorInquiryTest.php` (Baris 826)  
**Tipe Pemeriksaan:** READ-ONLY Deep Technical Audit  
**Tanggal:** 27 November 2026  
**Status:** SELESAI (NO-CODE CHANGE, READ-ONLY GUARDRAILS MAINTAINED)

---

## 1. LATAR BELAKANG INVESTIGASI

Pada saat verifikasi non-regresi Phase 5.5.5.5.9 (Mailbox Configuration & Separation), baterai pengujian Travel Management dijalankan. Dari total 149 test pada suite Travel, 148 test dinyatakan lulus 100%, namun ditemukan 1 kegagalan pengujian pada:
- **File:** `tests/Feature/Travel/VendorInquiryTest.php`
- **Method:** `test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking`
- **Baris:** 826
- **Pesan Kegagalan:** `Expected response status code [403] but received 302. Failed asserting that 302 is identical to 403.`

Investigasi READ-ONLY ini dilakukan untuk mengaudit akar penyebab perbedaan status HTTP tersebut, menganalisis kebijakan otorisasi, membandingkan dengan aturan bisnis dan suite test lainnya, serta menentukan apakah hasil HTTP 302 merupakan perilaku yang diharapkan (*intended business behavior*) atau indikasi bug.

---

## 2. BUKTI TEKNIS & ANALISIS KODE AKTUAL

### A. Pengujian Target pada `VendorInquiryTest.php`
Lokasi: [tests/Feature/Travel/VendorInquiryTest.php:765-830](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/VendorInquiryTest.php#L765-L830)

```php
    /**
     * 14. HRD bertanggung jawab atas Final Booking Confirmation dan pembatalan booking.
     */
    public function test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking(): void
    {
        $this->fakeGraphEndpoints();

        // [Inquiry & Quotation Package disiapkan] ...

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0020',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $pkg->id,
            'status' => 'confirmed',
            'total_actual_amount' => 2500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-582',
            'actual_cost' => 2500000,
            'status' => 'booked',
        ]);

        // HRD sends Final Confirmation to vendor
        $response = $this->actingAs($this->hrdUser)->post(route('travel.bookings.send-final-confirmation', $booking), [
            'notes' => 'Tolong pastikan bagasi 20kg sudah termasuk.',
        ]);
        $response->assertStatus(302); // LULUS

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_booking_id' => $booking->id,
            'direction' => 'outbound',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'subject' => "[EIMS] Final Booking Confirmation BKG-202611-0020 - Ref Inquiry INQ-202611-0020",
        ]); // LULUS

        // Ordinary cancellation is rejected after booking is confirmed and final confirmation is sent
        $cancelResponse = $this->actingAs($this->hrdUser)->post(route('travel.bookings.cancel', $booking), [
            'cancellation_reason' => 'Perjalanan dinas dibatalkan oleh Project Manager.',
        ]);
        $cancelResponse->assertStatus(403); // <--- GAGAL: Diterima 302, Diharapkan 403

        $this->assertEquals('confirmed', $booking->fresh()->status);
        $this->assertNotEquals('cancelled', $this->travelRequest->fresh()->status);
    }
```

### B. Otorisasi pada `TravelBookingPolicy::cancel`
Lokasi: [app/Policies/Travel/TravelBookingPolicy.php:92-108](file:///c:/Users/it/Documents/projects/eims/app/Policies/Travel/TravelBookingPolicy.php#L92-L108)

```php
    public function cancel(User $user, TravelBooking $booking): bool
    {
        // Booking cancelled tidak boleh dibatalkan ulang
        if ($booking->status === 'cancelled') {
            return false;
        }

        // Booking hanya boleh dibatalkan jika berstatus confirmed dan belum memiliki tiket terverifikasi atau Travel Order
        if ($booking->status !== 'confirmed' || $booking->hasVerifiedTicketsOrOrders()) {
            return false;
        }

        return $user->can('travel.final-booking') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD') ||
            $user->hasRole(['GA HO', 'Super Admin', 'Admin', 'System Administrator']);
    }
```

**Temuan Teknis Kebijakan Otorisasi:**
1. `TravelBookingPolicy::cancel` **TIDAK PERNAH** memeriksa apakah email Final Booking Confirmation telah dikirim (`$booking->emailMessages()->where(...)->exists()`).
2. Pemeriksaan kelayakan pembatalan hanya didasarkan pada:
   - Status booking wajib `confirmed` (bukan `cancelled`).
   - Booking belum memiliki tiket terverifikasi atau Travel Order (`!$booking->hasVerifiedTicketsOrOrders()`).
   - Aktor yang melakukan aksi memiliki peran berwenang: `HRD`, `GA HO`, `Super Admin`, `Admin`, `System Administrator`, atau permission `travel.final-booking` / `travel.manage`.
3. Dalam kasus test di atas:
   - `$booking->status` adalah `'confirmed'`.
   - `$booking->hasVerifiedTicketsOrOrders()` bernilai `false` (tiket belum diupload/diverifikasi, Travel Order belum diterbitkan).
   - `$this->hrdUser` memiliki role `'HRD'`.
   - **Hasil Evaluasi Policy:** `true` (DIIZINKAN). Policy tidak melempar `403 Forbidden`.

### C. Alur Eksekusi pada `TravelBookingController::cancel`
Lokasi: [app/Http/Controllers/Travel/TravelBookingController.php:529-582](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelBookingController.php#L529-L582)

```php
    public function cancel(Request $request, TravelBooking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:1000',
        ]);

        try {
            DB::transaction(function () use ($booking, $validated, $request) {
                // 1. Kunci vendor terkait
                // 2. Kunci baris booking
                // 3. Validasi status === 'confirmed' && !hasVerifiedTicketsOrOrders()
                // 4. Update status booking menjadi 'cancelled'
                $lockedBooking->update([
                    'status' => 'cancelled',
                    'notes' => ($lockedBooking->notes ? $lockedBooking->notes . "\n" : '') . "[Dibatalkan oleh " . $request->user()->username . " pada " . now()->format('d/m/Y H:i') . "]: " . $validated['cancellation_reason'],
                ]);
                // 5. Update seluruh child services menjadi 'cancelled'
                // 6. Sinkronisasi status parent Travel Request
            });
        } catch (\DomainException $e) {
            return redirect()->route('travel.bookings.show', $booking)->with('error', $e->getMessage());
        }

        return redirect()->route('travel.bookings.show', $booking)
            ->with('success', "Booking #{$booking->booking_number} telah dibatalkan.");
    }
```

Karena `Gate::authorize('cancel', $booking)` mengembalikan `true`, transaksi pembatalan dieksekusi dengan sukses:
- Status booking diubah menjadi `cancelled`.
- Child services diubah menjadi `cancelled`.
- Response yang dihasilkan adalah `RedirectResponse` ke `travel.bookings.show` dengan status **HTTP 302** dan session `success`.

---

## 3. ATURAN BISNIS: PEMBATALAN BOOKING PRE-TICKETING OLEH HRD

Dalam arsitektur bisnis Travel Management PT Rapid Infrastruktur Indonesia:

1. **Siklus Pre-Ticketing:**
   - Setelah penawaran disetujui, HRD mengirim *Final Booking Confirmation* ke vendor via email operasional HO (`mia@rapidinfrastruktur.com`).
   - Pada tahap ini, status booking adalah `confirmed`.
   - Nominal booking telah mengunci plafon vendor sebagai **Reserved Credit**.
   - Vendor memerlukan jeda waktu operasional (beberapa jam hingga hari kerja) untuk menerbitkan tiket fisik/elektronik dan voucher hotel.
2. **Kebutuhan Pembatalan Mendadak (*Pre-Ticketing Cancellation*):**
   - Jika terjadi perubahan rencana proyek (misalnya rapat ditunda, penugasan darurat dibatalkan oleh Project Manager / Direksi), HRD / GA HO **harus dapat membatalkan booking** sebelum tiket terverifikasi diterbitkan oleh rekanan.
   - Pembatalan ini krusial secara finansial karena melepaskan **Reserved Credit** kembali menjadi **Available Credit** pada limit kredit vendor.
3. **Kondisi Blokir Pembatalan (*Cancellation Lock*):**
   - Pembatalan booking melalui rute biasa **hanya diblokir** apabila:
     a. Tiket telah diterbitkan dan diverifikasi oleh HR/GA HO (`status = verified` atau ada record `TravelTicket` verified).
     b. Dokumen penagihan / Surat Perintah Kerja / Travel Order telah diterbitkan ke sistem keuangan (`TravelOrder` exists).
   - Hal ini divalidasi oleh fungsi `hasVerifiedTicketsOrOrders()` pada [app/Models/Travel/TravelBooking.php:209-215](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelBooking.php#L209-L215).

---

## 4. AUDIT RIWAYAT PERUBAHAN & ASAL-USUL ASSERTION

### A. Kondisi Commit Git Terakhir (HEAD)
- Commit terakhir pada git repository adalah `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4` (*"checkpoint: Card Business Barcode"*).
- Pada commit `247cd03`, file `VendorInquiryTest.php` **hanya memiliki 150 baris** (hanya berisi 3 test awal inquiry). Method `test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking` belum ada di repository committed.

### B. Perubahan Lokal Uncommitted Terdahulu
- Penambahan baris 151 sampai 2379 pada `VendorInquiryTest.php` merupakan hasil pengerjaan milestone P5 terdahulu yang masih berada di working copy lokal.
- Di milestone P5 tersebut, pengembang awal membuat kerangka test method `test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking`.
- Perhatikan kontradiksi semantik pada test tersebut:
  - **Judul Method:** `test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking`  
    *(HRD dapat mengirim konfirmasi final DAN membatalkan booking)*.
  - **Isi Komentar & Assertion:**  
    `// Ordinary cancellation is rejected after booking is confirmed and final confirmation is sent`  
    `$cancelResponse->assertStatus(403);`  
    `$this->assertEquals('confirmed', $booking->fresh()->status);`
  - Terlihat bahwa pengembang awal memiliki asumsi parsial: setelah instruksi final dikirim, pembatalan biasa tidak boleh dilakukan (merujuk pada draft catatan PRD: *"perubahan setelah instruksi final harus melalui proses koreksi"*).

### C. Evolusi Arsitektur pada Phase 5.5.2 & Stage 2.5.1
- Pada fase berikutnya (Phase 5.5.2 — Vendor Credit Limit & RFP Stage 4/5), arsitektur pembatalan diformalkan dan diuji secara komprehensif pada:
  [tests/Feature/Travel/BookingCancellationCreditReleaseTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/BookingCancellationCreditReleaseTest.php).
- Pada suite tersebut, diputuskan secara formal bahwa:
  - Pembatalan booking pre-ticketing berstatus `confirmed` **DIIZINKAN** dan mengembalikan status **HTTP 302** serta session `success`.
  - Pembatalan hanya mengembalikan **403 Forbidden** jika user tidak berwenang (misalnya karyawan biasa).
- Namun, file `VendorInquiryTest.php` baris 826 tidak diselaraskan (*legacy test misalignment*) pada saat Stage 2.5.1 karena Stage 2.5.1 saat itu hanya mencakup 7 test suite manajemen limit kredit.

### D. Dampak Phase 5.5.5.5.9
- Phase 5.5.5.5.9 hanya menambahkan konfigurasi modular pada `config/services.php`, resolver pada `MicrosoftGraphMailService.php`, dan unit test `MailboxSeparationConfigurationTest.php`.
- Phase 5.5.5.5.9 sama sekali tidak menyentuh `TravelBookingPolicy.php`, `TravelBookingController.php`, maupun baris logika pembatalan.
- **Kesimpulan:** Kegagalan assertion baris 826 di `VendorInquiryTest.php` **telah ada (*pre-existing*) sebelum Phase 5.5.5.5.9 dimulai**.

---

## 5. KONFLIK EKSPEKTASI ANTAR TEST SUITE

Pemeriksaan silang (*cross-suite audit*) menunjukkan kontradiksi langsung antara dua suite pengujian:

| Dimensi Evaluasi | `tests/Feature/Travel/VendorInquiryTest.php` (Baris 822-830) | `tests/Feature/Travel/BookingCancellationCreditReleaseTest.php` (Baris 211-226) |
| :--- | :--- | :--- |
| **Skenario** | HRD membatalkan booking `confirmed` yang telah dikirimi Final Booking Confirmation | GA HO / HRD membatalkan booking `confirmed` pre-ticketing |
| **Status Tiket / Order** | Belum ada tiket terverifikasi, belum ada Travel Order | Belum ada tiket terverifikasi, belum ada Travel Order |
| **Ekspektasi HTTP Status** | **403 Forbidden** | **302 Redirect (Session Success)** |
| **Ekspektasi Status Booking** | Tetap `'confirmed'` | Berubah menjadi `'cancelled'` |
| **Ekspektasi Child Services** | Tidak dibatalkan | Berubah menjadi `'cancelled'` |
| **Ekspektasi Dampak Kredit** | Tidak diuji | Reserved Credit dilepaskan, Available Credit bertambah |
| **Status Suite Aktual** | **FAILED** (Gagal pada assertion baris 826) | **PASSED (100%)** (14 dari 14 tests lulus sempurna) |

---

## 6. KESIMPULAN AUDIT

1. **HTTP 302 adalah Perilaku Bisnis yang Benar (*Intended Behavior*):**
   - Hasil HTTP 302 yang dihasilkan oleh `TravelBookingController::cancel` adalah perilaku yang memang dirancang secara sengaja pada arsitektur sistem EIMS.
   - HRD dan GA HO memang memiliki kewenangan penuh untuk membatalkan booking pre-ticketing yang belum memiliki tiket terverifikasi atau Travel Order, agar kewajiban plafon kredit (*Reserved Credit*) segera terlepas kembali.
2. **Assertion Baris 826 pada `VendorInquiryTest.php` adalah *Stale Test Expectation*:**
   - Assertion `$cancelResponse->assertStatus(403)` dan `$this->assertEquals('confirmed', $booking->fresh()->status)` merupakan sisa artefak tes lama (*stale assertion*) yang tidak diperbarui saat aturan rilis kredit dan pembatalan pre-ticketing diresmikan pada Phase 5.5.2.
   - Judul method test: `test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking` mengonfirmasi bahwa niat fungsional awal method tersebut sebenarnya adalah memastikan HRD dapat membatalkan booking.
3. **Bukan Regresi Phase 5.5.5.5.9:**
   - Masalah ini 100% independen dari pemisahan mailbox Microsoft Graph (`eims-notification` vs `mia`). Bagian pengiriman email Final Confirmation pada test tersebut (baris 810–820) terbukti lulus sempurna dan tetap menggunakan sender `mia@rapidinfrastruktur.com`.

---

## 7. REKOMENDASI TINDAKAN (UNTUK FASE MENDATANG)

Sesuai guardrail READ-ONLY, tidak ada perubahan kode atau test yang dilakukan saat ini. Rekomendasi teknis yang disarankan untuk ditinjau oleh pengembang pada tahap pemeliharaan test (*test alignment*):

### Opsi A (Direkomendasikan: Selaraskan Test dengan Arsitektur Aktual)
Perbarui baris 822–830 pada `tests/Feature/Travel/VendorInquiryTest.php` agar selaras dengan `BookingCancellationCreditReleaseTest.php` dan `TravelBookingPolicy`:
```php
        // HRD cancels the pre-ticketing booking successfully
        $cancelResponse = $this->actingAs($this->hrdUser)->post(route('travel.bookings.cancel', $booking), [
            'cancellation_reason' => 'Perjalanan dinas dibatalkan oleh Project Manager.',
        ]);
        $cancelResponse->assertStatus(302);
        $cancelResponse->assertSessionHas('success');

        $this->assertEquals('cancelled', $booking->fresh()->status);
        $this->assertEquals('cancelled', $this->travelRequest->fresh()->status);
```
*Dampak:* Suite `VendorInquiryTest.php` akan lulus 100% (47 dari 47 tests passed) tanpa mengubah production code apapun.

### Opsi B (Jika Bisnis Ingin Mengunci Pembatalan Setelah Final Confirmation)
Jika manajemen secara eksplisit menghendaki bahwa pengiriman Final Confirmation benar-benar mengunci booking dari pembatalan ordinary:
1. Tambahkan kondisi pada `TravelBookingPolicy::cancel`:
   ```php
   if ($booking->emailMessages()->where('direction', 'outbound')->where('subject', 'LIKE', '%Final Booking Confirmation%')->exists()) {
       return false;
   }
   ```
2. *Peringatan:* Opsi ini akan mematahkan alur operasional rilis Reserved Credit pre-ticketing dan akan menyebabkan sejumlah pengujian pada `BookingCancellationCreditReleaseTest.php` gagal. Oleh karena itu, Opsi B **tidak direkomendasikan** kecuali ada perubahan SOP bisnis resmi dari manajemen operasional PT Rapid Infrastruktur Indonesia.
