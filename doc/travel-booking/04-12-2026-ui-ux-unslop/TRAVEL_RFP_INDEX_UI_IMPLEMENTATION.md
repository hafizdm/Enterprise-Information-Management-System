# Implementasi Redesign UI/UX — Travel RFP & Invoice Index (`/travel/rfps`)

**Tanggal:** 4 Desember 2026  
**Halaman:** `/travel/rfps` (`GA HO RFP & Invoice Management`)  
**Sampel Verifikasi:** `http://127.0.0.1:8099/travel/rfps` (`Total: 8 RFP`)  
**Design Standard:** Enterprise Operations Interface (konsisten dengan `/travel/bookings`, `/travel/orders`, `/travel/orders/{id}`, `/travel/requests`, `/travel/requests/{id}`, `/travel/inquiries/{id}`, `/travel/requests/create`, `/spds`, dan `/spds/{id}`).

---

## 1. File yang Berubah

- [`resources/views/travel/rfps/index.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/rfps/index.blade.php) — Satu-satunya file yang diubah; CSS di-scope pada `.travel-rfp-index-shell` melalui `@push('styles')`.
- Tidak ada perubahan pada controller (`TravelRfpController.php`), model (`TravelRfp.php`), service, policy, route, permission, maupun struktur database.

---

## 2. Perubahan UI/UX yang Diterapkan

1. **Typography & Font (`Inter` + `JetBrains Mono`)**
   - Memuat `Inter` (`400`, `500`, `600`, `700`) dan `JetBrains Mono` (`400`, `500`, `600`) di `@push('styles')`.
   - Menggunakan `JetBrains Mono` (`tabular-nums`) untuk nomor urut, `No. RFP`, `RFP Date`, `Due Date`, `Invoice Number`, `Kode Vendor`, `Total DPP`, `VAT / PPN`, `Total Expenses`, input tanggal filter, serta info & nomor halaman pagination.
   - Menghilangkan bold berlebihan dan warna biru mencolok pada `Total Expenses` (kini `#0f172a` `font-weight: 600`).

2. **Breadcrumb & Page Header (`.ri-breadcrumb`, `.ri-page-header`)**
   - Breadcrumb bersih tanpa garis bawah default Bootstrap (`Travel Management / Travel Orders / RFP & Invoice`).
   - Judul `GA HO RFP & Invoice Management` (`21px`, `600`, `-0.02em`) tanpa ikon dekoratif besar, disertai deskripsi ringkas (`#64748b`).
   - Tombol `Ke Travel Orders` (`.ri-btn-quiet`) dan `Add RFP` (`.ri-btn-primary`) diseragamkan pada tinggi `36px`, radius `8px`, lengkap dengan state `:hover`, `:active`, `:focus-visible`, dan stack full-width rapi di mobile (`< 576px`).

3. **Filter Section (`.ri-filter-grid`)**
   - Mengatasi double caret `<select>` dengan `select::picker-icon { display: none !important; content: none !important; }` dan `appearance: none !important;`.
   - Seluruh kontrol filter (`Pencarian`, `Vendor Rekanan`, `Status Pembayaran`, `Periode Tanggal RFP`) diseragamkan pada tinggi `36px`, radius `8px`, border `1px solid #cbd5e1`, dan focus ring biru `#2563eb`.
   - Menggunakan CSS grid `.ri-filter-grid` pada `>= 1200px` agar `Status Pembayaran` (`"Semua Status"`) tetap satu baris dan tidak terbungkus di viewport `1280px`.
   - Tombol `Reset` (`.ri-btn-quiet`) dan `Terapkan Filter` (`.ri-btn-primary`) sejajar rapi (`36px`).

4. **RFP & Invoice Table — 14 Kolom & Sticky `Aksi`**
   - Mempertahankan seluruh 14 kolom: `No.`, `No. RFP`, `RFP Date`, `Due Date`, `Invoice Number`, `Upload Invoice`, `Rekanan Vendor`, `Kode Vendor`, `Jumlah Order`, `Total DPP`, `VAT / PPN`, `Total Expenses`, `Status`, dan `Aksi`.
   - Menghapus grid border berat `table-bordered`, menggantinya dengan separator baris hairline `#f1f5f9`, header `#f8fafc` (`11.5px`, `600`, `#475569`), dan padding nyaman (`11px 12px`).
   - Menambahkan scroll hint (`Geser tabel ke kanan untuk melihat seluruh kolom`) yang otomatis tampil saat tabel melebihi lebar container, serta membuat kolom `Aksi` (`Detail`) **sticky di sisi kanan** (`.ri-col-sticky-action`) agar tombol `Detail` selalu terlihat pada `1440px`, `1280px`, dan `390px`.
   - Menyelaraskan seluruh badge (`UNPAID`, `PAID`, `CANCELLED`, `Upcoming`, `Overdue`, `Due Today`, `No Due Date`, `TERLAMPIR`, `TIDAK TERLAMPIR`) menjadi pill `8px` status dot (`.ri-pill` / `.ri-dot`) dan `Jumlah Order` menjadi chip `.ri-count-chip`.

5. **Pagination Footer (`.ri-card-footer`)**
   - `#per_page_select` (`Show [10] entries`) diperbaiki menjadi `32px` single-chevron tanpa double caret, dan tombol pagination memakai `JetBrains Mono` radius `7px` dengan aksen aktif `#2563eb`.

---

## 3. Hasil Pemeriksaan Responsive

| Viewport | `html` vs `body` width | Overflow Halaman | Double Caret `<select>` | Sticky `Aksi` (`Detail`) & Scroll Hint | Console Errors |
|---|---|---|---|---|---|
| `1440 x 900` | `1425 / 1425` | Tidak ada (`0px`) | Tidak ada (single chevron) | Sticky di kanan (`x=1279.42`); hint tampil | `0` |
| `1280 x 800` | `1265 / 1265` | Tidak ada (`0px`) | Tidak ada (single chevron; `"Semua Status"` 1 baris) | Sticky di kanan (`x=1119.42`); hint tampil | `0` |
| `390 x 844` | `375 / 375` | Tidak ada (`0px`) | Tidak ada (single chevron) | Sticky di kanan (`x=255.42`); hint tampil | `0` |

---

## 4. Hasil Browser Verification

Verifikasi dilakukan menggunakan Browser Subagent pada `http://127.0.0.1:8099/travel/rfps` (sesi login `HO20220621`, `Total: 8 RFP`) tanpa klik submit `Add RFP` maupun aksi ubah status pembayaran:
- **Filter & Reset:** Memilih `Status Pembayaran = unpaid` -> klik `Terapkan Filter` menampilkan 4 RFP sesuai query parameter -> klik `Reset` mengembalikan halaman ke `/travel/rfps` (8 RFP).
- **Pagination:** Mengubah `#per_page_select` ke `5` menampilkan 5 baris + navigasi halaman `2`, lalu mengembalikan ke `10`.
- **Navigasi Aman:** Klik `RFP/FN-RII/12/26/1001` menuju `/travel/rfps/8` dan klik `Add RFP` menuju `/travel/rfps/create` berjalan normal tanpa error konsol.
- **Screenshot:**
  - *Before:* `step_219_shot_1_rfps_before_1440_top.png`, `step_219_shot_2_rfps_before_1440_bottom_right.png`, `step_234_shot_1_rfps_before_1440_bottom_pagination.png`, `step_219_shot_3_rfps_before_1280.png`, `step_223_shot_1_rfps_before_390_top.png`, `step_223_shot_2_rfps_before_390_lower.png`.
  - *After:* `step_242_shot_1_rfps_after_1440_top.png`, `step_242_shot_2_rfps_after_1440_bottom_right.png`, `step_259_shot_1_rfps_after_1280_status_fix.png`, `step_245_shot_2_rfps_after_390_top.png`, `step_245_shot_3_rfps_after_390_lower.png`.

---

## 5. Regression Test yang Dijalankan

Perintah dijalankan setelah edit final pada `resources/views/travel/rfps/index.blade.php`:

```powershell
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/RfpManagementTest.php tests/Feature/Travel/FinanceRfpMonitoringTest.php tests/Feature/Travel/TravelRoleBasedNavigationTest.php
```

- **Hasil:** **Lulus seluruhnya** (`42 tests`, `398 assertions`, `0 failures`).

---

## 6. Temuan atau Kendala yang Belum Terselesaikan

- Tidak ada kendala visual, responsive, maupun business logic yang tersisa pada halaman `/travel/rfps`.
