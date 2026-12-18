# UI/UX REDESIGN IMPLEMENTATION REPORT — DETAIL TRAVEL REQUEST (`/travel/requests/{id}`)

**Tanggal:** 2026-12-03
**Target Halaman:** `/travel/requests/{id}` (`resources/views/travel/requests/show.blade.php`)
**Standar Desain:** Enterprise Operations Interface (konsisten dengan Notification Settings, `/travel/requests`, `/travel/bookings`, dan `/travel/orders`)

---

## 1. File yang Berubah

| No | File | Jenis Perubahan |
|----|------|-----------------|
| 1 | `resources/views/travel/requests/show.blade.php` | Redesign UI/UX melalui `@push('styles')` scoped `.travel-request-detail-shell` (Google Fonts `Inter` & `JetBrains Mono`) dan penyesuaian markup HTML presentasional. |
| 2 | `doc/travel-booking/03-12-2026-ui-ux-unslop/TRAVEL_REQUEST_DETAIL_UI_IMPLEMENTATION.md` | Laporan implementasi, ringkasan desain, verifikasi business flow, responsive check, dan hasil PHPUnit. |

*(Tidak ada perubahan pada controller, service, model, policy, route, database, migration, seeder, `.env`, maupun halaman Index/Booking/Orders/Layout global.)*

---

## 2. Ringkasan Perubahan Desain

1. **Page Header & Action Bar:**
   - Breadcrumb (`Antrean Travel / TR-...`) dan tombol `← Kembali ke Antrean` (`.trd-btn.trd-btn-quiet`, tinggi `36px`, radius `8px`) ditata pada baris atas.
   - Header card menampilkan `request_number` dalam `JetBrains Mono` (`22px`, `600`), **8px status dot + sentence-case status pill** (`.trd-status-pill`), meta tanggal & nama Requestor (`tabular-nums`), serta seluruh tombol aksi (`Setujui Permintaan`, `Minta Revisi` dengan style `.trd-btn-amber` kontras nyaman, `Batalkan`, `Hapus Permintaan`, `Buat Inquiry ke Vendor`, `Buat Booking Tiket Pulang`, `Catat Booking Manual`) dengan tinggi seragam `36px` dan radius `8px`.
2. **Rincian Perjalanan:**
   - Card ber-hairline (`1px solid #e2e8f0`, radius `12px`) dengan label sentence-case `12px` (`.trd-meta-label`), tag hairline tenang untuk `Sumber Permintaan`, `Rencana Tiket`, dan `Kebutuhan Layanan` (`Pesawat`, `Hotel`, `Transportasi`), serta sub-box `.trd-subbox` untuk `Preferensi Perjalanan` dan `Catatan`.
3. **Tahapan Alur Perjalanan:**
   - Mengganti `list-group-flush` menjadi **vertical stepper timeline** (`.trd-stepper`) 5 langkah dengan garis penghubung vertikal, marker centang hijau (`22px`) untuk langkah selesai + pill `Selesai`, dan marker angka `tabular-nums` untuk langkah `Menunggu`.
4. **Daftar Penumpang (Pesawat/Transportasi & Hotel):**
   - Menghilangkan grid `table-bordered` yang padat dan menggantinya dengan hairline horizontal bersih (`.trd-table`).
   - Mempertahankan seluruh 16 kolom penumpang pesawat dan 11 kolom tamu hotel, dengan `JetBrains Mono` `tabular-nums` pada `Nomor Identitas (KTP/Paspor)`, `No. HP`, `SPD: ...`, dan tanggal, serta tag hairline tenang untuk `Travel Purpose` (`Berangkat:` / `Pulang:`), `Jenis Identitas`, `Kategori Peserta`, dan `Rencana Tiket`.
5. **Riwayat Terkait (`Inquiry Vendor`, `Booking & E-Ticket`, `Lampiran Vendor`):**
   - Kartu sub-item `.trd-subbox` dengan nomor `INQ-...` / `BKG-...` monospace, kategori hairline, dan status dot pill (`Confirmed`, `Partially issued`, `Ticket issued`, `Verified`, `Completed`, `Cancelled`).
   - Kondisi kosong (`Belum ada inquiry dikirim ke vendor`, `Belum ada booking konfirmasi`) menggunakan kotak dashed `.trd-empty` ber-ikon.
   - Baris unduhan `Berkas Tiket / Voucher` dan `Lampiran Vendor` (`.trd-file-row`) ditata bertumpuk 2 baris (`filename` dengan `text-truncate` di baris 1, tag `Berangkat`/`Pulang` + `Diverifikasi` di baris 2) sehingga **0px horizontal overflow** di seluruh viewport.

---

## 3. Bagian Business Flow yang Dipastikan Tidak Berubah

1. **Controller & Query (`TravelRequestController::show()`):** Eager loading relasi (`spd`, `spds`, `project`, `passengers`, `inquiries`, `bookings`, `tickets`), `syncPassengersForRequest()`, dan `$activeVendor` tidak diubah.
2. **Hak Akses & Kondisi Status Tombol:** Seluruh guard `@if` status (`pending`, `in_inquiry`, `approved`, `quoted`, `booked`, `ticket_issued`, `completed`) dan `@can` (`approve`, `requestRevision`, `cancel`, `delete`, `travel.inquiry`, `createReturnBooking`, `createManualBooking`) dipertahankan 100%.
3. **Modals & JavaScript:** `#revisionRequestModal`, `#returnBookingModal`, `#manualBookingModal` (beserta seluruh ID/class JS seperti `#addServiceRowBtn`, `#servicesContainer`, `.svc-type-select`, `.pax-single-wrapper`, `.pax-multi-wrapper`, dan skrip dinamisnya) tidak diubah.
4. **Perhitungan & Integrasi:** Perhitungan `Travel Purpose` (`resolveTravelPurposeLabelForSegment`), tahapan alur 5 langkah, pengelompokan `$flightPassengers` vs `$hotelGuests`, serta link ke Inquiry, Booking, dan E-Ticket download tidak diubah.

---

## 4. Hasil Responsive Check (`1440px`, `1280px`, `390px`)

Diverifikasi pada `/travel/requests/40` (`Pending`) dan `/travel/requests/36` (`Ticket Issued` dengan Inquiry + Booking + 3 E-Ticket), tanpa melakukan aksi approve/revision/cancel/delete:

| Viewport | `/travel/requests/40` | `/travel/requests/36` |
|----------|-----------------------|-----------------------|
| **Desktop `1440x1900`** | **PASS** — `html/body width = 1440px` (`0px` overflow), 4 tombol header sejajar 1 baris, stepper & tabel rapi (`overflow-x: auto` internal pada tabel 16 kolom). | **PASS** — `html/body width = 1440px` (`0px` overflow), `.trd-file-row` `264.66px` muat penuh di dalam card `Riwayat Terkait` (`344.66px`), tag `Berangkat`/`Pulang` + `Diverifikasi` terbaca jelas. |
| **Desktop `1280x800`** | **PASS** — `html/body width = 1265px` (`0px` overflow), tombol aksi terbungkus rapi (`3 + 1`), seluruh kartu proporsional. | **PASS** — `html/body width = 1265px` (`0px` overflow), `.trd-file-row` `206.33px` muat di dalam card `286.33px`. |
| **Mobile `390x844`** | **PASS** — `html/body width = 375px` (`0px` overflow), `Kembali ke Antrean` & 4 tombol aksi stack rapi (`36px` tinggi), `Rincian Perjalanan` 1 kolom, tabel penumpang scroll horizontal internal. | **PASS** — `html/body width = 375px` (`0px` overflow), `.trd-file-row` `239px` muat di dalam card `319px` tanpa horizontal scrollbar pada halaman. |

### Referensi Screenshot
- `/40`: `step_8_shot_1.png` (`1440px`), `step_10_shot_1.png` (`1280px`), `step_10_shot_2.png` & `step_10_shot_4.png` (`390px`).
- `/36`: `step_28_shot_1.png` (`1440px`), `step_28_shot_2.png` (`1280px`), `step_28_shot_3.png` & `step_28_shot_4.png` (`390px`).
*(Tersimpan pada `C:\Users\it\.gemini\antigravity\brain\499a855c-7638-40be-8a6c-36e01e714cce\browser_sandbox\screenshots\`.)*

---

## 5. Test yang Dijalankan & Hasilnya

Perintah yang dijalankan setelah edit terakhir pada `resources/views/travel/requests/show.blade.php`:
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/TravelRequestTest.php tests/Feature/Travel/SpdTravelRequestSeparationTest.php tests/Feature/Travel/PassengerTravelPurposeTest.php tests/Feature/Travel/PassengerBirthInformationTest.php tests/Feature/Travel/ManualBookingTest.php
```
- **Hasil:** **PASS** — `67 tests, 67 passed, 554 assertions, 0 failures` (durasi `23429 ms`).

---

## 6. Temuan yang Membutuhkan Persetujuan (Di Luar Ruang Lingkup)

- **Tidak ada** perubahan kode di luar `resources/views/travel/requests/show.blade.php` yang diperlukan.
- *(Catatan opsional untuk tahap terpisah bila diinginkan)*: Komponen modal (`#revisionRequestModal`, `#returnBookingModal`, `#manualBookingModal`) di bagian bawah `show.blade.php` masih menggunakan styling Bootstrap standar (`bg-light`, `btn-secondary`) agar seluruh ID/selector JavaScript dan test tetap tidak tersentuh. Penyelarasan visual internal modal dapat dilakukan terpisah bila disetujui.
