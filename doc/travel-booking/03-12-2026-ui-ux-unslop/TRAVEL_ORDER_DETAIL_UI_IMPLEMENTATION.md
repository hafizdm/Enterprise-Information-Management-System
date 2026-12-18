# Implementasi Redesign UI/UX — Travel Order Detail (`/travel/orders/{id}`)

**Tanggal:** 3 Desember 2026  
**Halaman:** `/travel/orders/{id}` (`Detail Travel Order`)  
**Sampel Verifikasi Aktual:** `http://127.0.0.1:8099/travel/orders/16` (`ORD-202611-0011`)  
**Design Standard:** Enterprise Operations Interface (konsisten dengan `Notification Settings`, `/travel/requests`, `/travel/requests/{id}`, `/travel/bookings`, `/travel/orders`, `/travel/inquiries/{id}`, dan `/travel/requests/create`).

---

## 1. File yang Berubah

- [`resources/views/travel/orders/show.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/orders/show.blade.php) — Redesign UI/UX scoped di `.travel-order-detail-shell` menggunakan `@push('styles')`.
- Tidak ada perubahan pada controller (`TravelOrderController.php`), model (`TravelOrder.php`), service, policy, route, maupun database.

---

## 2. Ringkasan Redesign

1. **Page Header & Breadcrumb (`.tod-breadcrumb`, `.tod-page-header`)**
   - Breadcrumb tanpa garis bawah default Bootstrap, dengan item aktif `ORD-202611-0011` berfont `JetBrains Mono`.
   - Judul `ORD-202611-0011` (`22px`, `600`, `JetBrains Mono` `tabular-nums`) didampingi pill kategori (`Flight`) dan status (`UNPAID`) berdesain `8px` status dot (`.tod-pill`, `.tod-dot`), menggantikan badge solid mencolok `bg-primary` / `bg-warning`.
   - Tombol header `Kembali ke Register` (`.tod-btn-quiet`) dan `Lihat Booking #BKG-202611-0007-FLT` (`.tod-btn-outline-blue`) setinggi `36px`, radius `8px`, dan stack full-width satu baris di mobile (`< 576px`) sehingga tidak lagi terpotong 2 baris.

2. **Informasi Layanan & Pemesanan (`.tod-card`)**
   - Surface `#ffffff` dengan hairline border `1px solid #e2e8f0`, radius `12px`, dan shadow minimal.
   - Grid key-value rapi dengan label `#64748b` (`12px`), nilai `#0f172a` (`13.5px`), `JetBrains Mono` (`tabular-nums`) untuk kode order, booking, travel request, cost center chip, jadwal layanan, serta PNR.
   - Box `Keterangan / Detail Layanan` memakai surface netral `.tod-detail-box` (`#f8fafc`, `1px solid #e2e8f0`).

3. **Berkas Tiket & Dokumen Terkait (`.tod-table-wrap`, `.tod-table`, `.tod-col-sticky-action`)**
   - Mempertahankan seluruh 7 kolom (`No Tiket / Kode Booking`, `Jenis Layanan`, `Passenger`, `Status Dokumen`, `Tanggal Diverifikasi`, `Pengunggah`, `Aksi`) serta aturan `min-width: 850px` dan `overflow-x: auto`.
   - Menjadikan kolom `Aksi` (tombol `Unduh`) **sticky di sisi kanan** (`.tod-col-sticky-action`) sehingga tombol `Unduh` selalu terlihat dan dapat diklik langsung pada desktop `1440px`, `1280px`, maupun mobile `390px` tanpa perlu scroll horizontal terlebih dahulu.
   - Mengganti badge solid `Dokumen Aktif`, `Riwayat / Versi Lain`, `Diverifikasi`, dan `Menunggu Verifikasi` menjadi pill `8px` status dot (`.tod-pill-green`, `.tod-pill-amber`, `.tod-pill-slate`).

4. **Sidebar Kanan (`Rincian Nilai Pesanan`, `Rekanan Vendor`, `Manifes Penumpang`, `Status Travel Order`)**
   - **Rincian Nilai Pesanan:** Nominal `Rp 1.200.000` menggunakan `JetBrains Mono` `24px` `600` (`tabular-nums`, `#0f172a`) agar proporsional dan presisi, serta kotak catatan netral `.tod-note-box` untuk *Layanan Bersama*.
   - **Rekanan Vendor:** Nama vendor, chip kode (`Kode: BPW-001`), serta tautan email/telepon yang rapi.
   - **Manifes Penumpang:** Header dengan chip jumlah (`1 Orang`) dan daftar baris ber-hairline `#f1f5f9` dengan nomor identitas dan kontak berfont `JetBrains Mono`.
   - **Status Travel Order:** Menampilkan pill `$order->effective_status` dengan `8px` status dot serta box ringkasan RFP (`.tod-rfp-box`) untuk `No. RFP`, `No. Invoice`, `Status Pembayaran RFP`, dan `Tanggal Pembayaran`.

---

## 3. Business Flow yang Dipastikan Tidak Berubah

- Relasi `TravelOrder` -> `TravelBooking`, `TravelRequest`, `Vendor`, `TravelBookingService`, `TravelTicket`, dan `TravelRfp` (`resolveRelatedRfp()`).
- Logika `$order->effective_status` (`PAID`, `UNPAID`, `RFP CREATED`, `READY FOR FINANCE`, `SUBMITTED TO FINANCE`, `RECEIVED BY FINANCE`, dll.).
- Mekanisme unduh berkas aman melalui `route('travel.orders.tickets.download', [$order, $ticket])`.
- Tampilan catatan *Layanan Bersama* (`$svcPax->count() > 1`) dan tampilan data pengunggah (`full_name`).

---

## 4. Screenshot Sebelum dan Sesudah

- **Before (`1440x900`, `1280x800`, `390x844`):**
  - `step_122_shot_1_orders16_before_1440_top.png` & `step_122_shot_2_orders16_before_1440_lower.png`
  - `step_122_shot_3_orders16_before_1280.png`
  - `step_126_shot_1_orders16_before_390_top.png`, `step_126_shot_2_orders16_before_390_mid.png`, `step_126_shot_3_orders16_before_390_bottom.png`
- **After (`1440x900`, `1280x800`, `390x844`):**
  - `step_142_shot_1_orders16_after_1440_top.png` & `step_142_shot_2_orders16_after_1440_lower.png`
  - `step_142_shot_3_orders16_after_1280.png`
  - `step_144_shot_1_orders16_after_390_top.png`, `step_144_shot_2_orders16_after_390_mid.png`, `step_144_shot_3_orders16_after_390_bottom.png`

---

## 5. Hasil Responsive Check

| Viewport | Horizontal Overflow Halaman | Kolom Sticky `Unduh` | Tombol Header | Console Errors |
|---|---|---|---|---|
| `1440 x 900` | `0px` (`htmlW === bodyW = 1425px`) | Terlihat & sticky di kanan (`x=898..1006`) | Satu baris sejajar (`36px`) | `0` |
| `1280 x 800` | `0px` (`htmlW === bodyW = 1265px`) | Terlihat & sticky di kanan (`x=792..900`) | Satu baris sejajar (`36px`) | `0` |
| `390 x 844` | `0px` (`htmlW === bodyW = 375px`) | Terlihat & sticky di kanan (`x=238..346`) | Stack full-width satu baris (`36px`) | `0` |

---

## 6. Hasil Browser Subagent

- Verifikasi dilakukan pada `http://127.0.0.1:8099/travel/orders/16` menggunakan sesi terautentikasi (`HO20221212`) tanpa aksi destruktif/ubah status.
- Uji navigasi aman pada `Kembali ke Register` (`/travel/orders`) dan `Lihat Booking #BKG-202611-0007-FLT` (`/travel/bookings/26`), verifikasi atribut `href` tombol `Unduh` (`/travel/orders/16/tickets/26/download`), info vendor, manifes penumpang, dan status RFP berhasil tanpa error konsol.

---

## 7. Regression Test dan Hasilnya

Perintah yang dijalankan setelah edit final pada `resources/views/travel/orders/show.blade.php`:

```powershell
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/TravelOrderRegisterUiTest.php tests/Feature/Travel/TravelOrderStatusConsistencyTest.php tests/Feature/Travel/FinanceRfpMonitoringTest.php tests/Feature/Travel/RfpManagementTest.php tests/Feature/Travel/TravelRoleBasedNavigationTest.php
```

- **Hasil:** **Lulus seluruhnya** (`58 tests`, `577 assertions`, `0 failures`).

---

## 8. Temuan yang Memerlukan Persetujuan

- Tidak ada temuan business logic yang perlu diubah atau memerlukan persetujuan tambahan.
