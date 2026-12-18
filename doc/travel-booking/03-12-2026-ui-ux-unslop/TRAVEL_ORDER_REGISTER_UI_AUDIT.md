# UI/UX UNSLOP AUDIT — TRAVEL ORDER REGISTER (`/travel/orders`)

**Tanggal:** 2026-12-03
**Target Halaman:** `/travel/orders` — Travel Order Register (`Register Dokumen Travel Order`)
**Metodologi:** Skill **Unslop** (`.agents/skills/unslop/SKILL.md` & `references/signs.md`, `references/tokens.md`, oleh Damir Sokolovsky `@heydamir`, CC BY 4.0)
**Karakter Desain Target:** **Enterprise Document Register** (*Calm, Exact, Operational*)
**Status Tahap:** **AUDIT & REKOMENDASI ONLY** (belum ada perubahan kode, route, filter query, atau business logic)

---

## 1. File dan Komponen yang Diperiksa

1. **Blade View Utama:**
   - `resources/views/travel/orders/index.blade.php` (309 baris — breadcrumb, header + tombol navigasi, filter card 5 field + Reset/Terapkan Filter, tabel register 17 kolom `min-width: 1750px`, dan pagination footer).
2. **Controller & Query Index:**
   - `app/Http/Controllers/Travel/TravelOrderController.php` (`index()`, baris 22–150 — authorization `viewAny`, eager loading `booking`, `travelRequest`, `vendor`, `rfp`, `rfpOrder`, `bookingService`, `activeTicket`, scoping role `HR/GA Site`, filter `search`, `vendor_id`, `service_category`, `status`, `project_id`, `date_from`, `date_to`, dan pagination `per_page`).
3. **Layout Global:**
   - `resources/views/layouts/app.blade.php` (Bootstrap `5.3.3` CDN, Bootstrap Icons `1.11.3` CDN, sidebar & navbar).
4. **Pengujian Visual Aktual (`http://127.0.0.1:8099/travel/orders`, akun `HO20221212`, 14 records, 10 per halaman):**
   - Desktop `1440x1900` (`step_207_shot_1_orders_1440_full.png`)
   - Desktop `1280x800` (`step_207_shot_2_orders_1280_top.png`, `step_207_shot_3_orders_1280_table_right.png`)
   - Mobile `390x844` (`step_207_shot_4_orders_390_top.png`, `step_207_shot_5_orders_390_table.png`, `step_207_shot_6_orders_390_bottom.png`)

---

## 2. Temuan Visual dan Usability

### A. Filter Card: Tinggi Input Tidak Rata & Clipping (`1440px` & `1280px`)
- **Bug panah ganda `<select>` (`index.blade.php:49, 60, 72`):** Ketiga dropdown (`Kategori Layanan`, `Vendor Rekanan`, `Status Order`) merender segitiga `▼` terbungkus ke baris ke-2 di bawah label:
  - Pada **`1440x1900`:** `<select>` setinggi **`52px`**, sedangkan input `Pencarian Umum` dan tanggal `date_from`/`date_to` setinggi **`31px`** (selisih vertikal `21px` pada satu baris).
  - Pada **`1280x800`:** `Kategori Layanan` terbungkus menjadi **3 baris (`73px` tinggi: `Semua` / `Kategori` / `▼`)**, `Vendor Rekanan` & `Status Order` **`52px`**, dan input teks/tanggal **`31px`** — menghasilkan tiga ketinggian berbeda dalam satu baris filter.
- **Clipping placeholder input pada `1280px` (`index.blade.php:43, 86, 88`):**
  - `date_from` dan `date_to` hanya selebar `88.55px` sehingga `"mm/dd/yyyy"` terpotong menjadi `"mm/dd/yyy"`.
  - Placeholder `Pencarian Umum` terpotong menjadi `"Cari No. Order / Booking /"` (`1280px`) dan `"Cari No. Order / Booking / Layana"` (`1440px`).

### B. Tabel Register 17 Kolom (`min-width: 1750px` → `2230.01px` Aktual)
- **Overflow ekstrem di desktop (`index.blade.php:114`):**
  - **`1440x1900`** (`wrapper = 1106px`, `table = 2230.01px` → overflow **`1124.01px`**): Hanya kolom `0–8` (`No.` s/d `Rekanan Vendor`) yang terlihat; `Kode Vendor`, `Passenger / Employee`, `Travel Purpose`, `Project / Cost Center`, `Tanggal Layanan`, **`Order Amount`, `Status Order`, dan `Aksi` (`Detail`) 100% tersembunyi** di balik scrollbar horizontal.
  - **`1280x800`** (`wrapper = 931px`, `table = 2230.01px` → overflow **`1299.01px`**): Hanya kolom `0–6` (`No.` s/d `Trip Type`) yang terlihat utuh; `Provider / Layanan` terpotong (`Provider / Layan`), sedangkan kolom `8–16` (`Rekanan Vendor` s/d `Detail`) tersembunyi.
- **Kolom `Aksi` (`Detail`) tidak sticky:** Tidak ada `position: sticky; right: 0;`, sehingga tombol `Detail` tidak langsung terlihat pada layar awal di seluruh viewport.
- **Kebisingan grid & badge:**
  - Memakai `table-bordered` penuh di 17 kolom yang membuat tabel terasa seperti spreadsheet padat.
  - Badge solid ALL CAPS (`FLIGHT` `bg-primary`, `HOTEL` `bg-info`, `UNPAID` `bg-warning`, `PAID` `bg-success`, `ROTA OFF` `bg-primary-subtle`) mendominasi perhatian visual.

### C. Typography, Header & Pagination Footer
- **Header (`index.blade.php:16-18`):** Memakai legacy Bootstrap 4 `text-gray-800` dan ikon dekoratif `bi-receipt` di dalam `<h1>`.
- **Pagination Footer (`index.blade.php:229-253`):**
  - Tag `<form>` `Show [10] entries` berada di dalam `<div class="text-muted small">` yang membungkus teks `Showing 1–10 of 14 records`, menyebabkan teks `"records Show"` menempel rapat tanpa jarak yang jelas (`step_207_shot_1_orders_1440_full.png`).
  - `<select id="per_page_select">` setinggi **`52px`** (panah ganda `▼`), jauh lebih tinggi dari tombol pagination (`31px`).

---

## 3. Masalah Responsive (`390x844`)

1. **Tabel horizontal overflow `1903.01px`:** Dari 17 kolom (`2230.01px`), hanya `No.`, `No. Travel Order`, dan `Travel Order Dat` terpotong yang terlihat di `327px` wrapper; tombol `Detail` tidak sticky di kanan.
2. **`<select>` filter & `Show`:** Tetap setinggi `52px` akibat panah ganda `▼`.
3. **Header card:** `"Register Dokumen Travel Order"` terbungkus 2 baris di samping `"Total: 14 order"`, namun halaman secara keseluruhan tetap bersih tanpa body overflow (`bodyBox.width = 375px`).

---

## 4. Lima Baris Unslop Design Direction

- **Product:** EIMS Travel Order Register — Register dokumen resmi layanan perjalanan (pesawat, hotel, transport) untuk penelusuran, verifikasi operasional, dan integrasi RFP Finance.
- **Character:** Calm, Exact, Operational.
- **World:** Enterprise Document Register, neutral surfaces, disciplined blue accents.
- **Moments:** Document Search & Filtering, Travel Order Identification, Register Data Table.
- **Signature:** Consistent document identifiers (`JetBrains Mono` `tabular-nums` untuk `No. Travel Order`, `No. TR`, `Booking Code`, `Kode Vendor`), precise typography (`Inter`), and restrained category/status indicators (`8px` status dot + sentence-case).

---

## 5. Rekomendasi Desain (Enterprise Document Register)

1. **Tata Ulang Struktur Kolom Register Tanpa Menghilangkan Informasi:**
   - Pertahankan seluruh informasi operasional (17 poin data), namun kelompokkan pasangan data yang berhubungan erat atau persempit spacing agar register lebih mudah dipindai dan `Aksi` (`Detail`) + `Status Order` + `Order Amount` lebih mudah dijangkau:
     - **Opsi A (Sticky Right `Status` + `Aksi`, atau Pengelompokan Sel Bersih):** Pertahankan seluruh kolom dengan menghilangkan `min-width: 1750px` kaku, mengganti `table-bordered` penuh menjadi hairline horizontal bersih (`border-bottom: 1px solid #e2e8f0`), **atau** pasangkan `Provider / Layanan` + `Trip Type`, `Rekanan Vendor` + `Kode Vendor` (`mono`), dan `No. TR` + `Booking Code` secara vertikal rapi di dalam sel sehingga lebar register menyusut drastis (dari `2230px` menjadi `~1150–1250px` atau muat penuh di `1440px`!), **serta** jadikan kolom `Aksi` (`Detail`) `position: sticky; right: 0;` agar selalu terlihat di semua viewport (`1440px`, `1280px`, `390px`).
     - *(Catatan: Pastikan header teks atau data kunci yang diuji di automated test tetap dipertahankan!)*
2. **Perapian Filter Bar & Kontrol `<select>`:**
   - Gunakan grid 2 baris yang proporsional atau 12-column grid seimbang (`col-12 col-md-4` Pencarian, `col-6 col-md-2` Kategori, `col-6 col-md-3` Vendor, `col-6 col-md-3` Status; baris ke-2: `Periode Tanggal Terbit` `col-12 col-md-5` agar `mm/dd/yyyy` tidak terpotong di `1280px` + `Reset Filter` & `Terapkan Filter` di kanan).
   - Tambahkan `select::picker-icon { display: none; content: none; }` dan samakan tinggi semua input/select/tombol (`36px`).
3. **Kategori, Status Order & Typography:**
   - Ganti badge ALL-CAPS solid (`FLIGHT`, `HOTEL`, `UNPAID`, `PAID`) menjadi hairline tag tenang untuk `Kategori` & `Travel Purpose`, serta **8px status dot + sentence-case** untuk `Status Order`.
   - Gunakan `Inter` untuk teks UI dan `JetBrains Mono` `tabular-nums` untuk `No. Travel Order`, `No. TR`, `Booking Code`, `Kode Vendor`, tanggal, dan `Order Amount` (rata kanan).
4. **Pagination Footer:**
   - Pisahkan `Showing X–Y of Z records` dan form `Show [10] entries` ke dalam `d-flex align-items-center gap-3` yang bersih, serta normalkan tinggi `#per_page_select` (`30px`).

---

## 6. Rencana Implementasi

1. Periksa automated tests (`TravelOrderFoundationTest`, `TravelOrderRegisterUiTest`, `TravelOrderRouteDisplayTest`, `TravelOrderStatusConsistencyTest`, `TravelOrderStage4BIntegrationTest`) untuk mencatat seluruh assertion teks/kolom yang wajib dipertahankan.
2. Tambahkan `@push('styles')` scoped `.travel-orders-shell` (`Inter` & `JetBrains Mono`, hairline borders, `select::picker-icon` fix, sticky `Aksi` column) pada `resources/views/travel/orders/index.blade.php`.
3. Perbaiki layout filter card (`Pencarian Umum`, `Kategori Layanan`, `Vendor Rekanan`, `Status Order`, `Periode Tanggal Terbit` agar bebas clipping `mm/dd/yyyy` di `1280px`).
4. Rapikan register table (hapus `min-width: 1750px` & `table-bordered`, terapkan typography & status/category indicators, sticky `Aksi` `Detail`), dan perbaiki HTML footer pagination.
5. Verifikasi ulang via browser (`1440px`, `1280px`, `390px`, filter & detail link) serta jalankan seluruh regression test Travel Order.

---

## 7. Risiko terhadap Fungsi Existing & Mitigasi

| Risiko | Mitigasi |
|--------|----------|
| **Kegagalan test kolom/teks pada `TravelOrderRegisterUiTest`** | Periksa seluruh assertion `assertSee` pada `TravelOrderRegisterUiTest.php` sebelum mengedit header/badge agar seluruh label kolom dan status yang diuji tetap hadir di HTML. |
| **Putusnya filter `search`, `service_category`, `vendor_id`, `status`, `date_from`, `date_to`, `per_page`** | Pertahankan persis semua atribut `name`, `id="orderFilterForm"`, `id="per_page_select"`, dan hidden query params tanpa menyentuh `TravelOrderController::index()`. |
| **Regresi navigasi & RBAC (`@can('viewAny', TravelRfp::class)`)** | Pertahankan seluruh directive `@can` dan route links (`travel.orders.show`, `travel.bookings.index`, `travel.rfps.index`). |

---

*Audit selesai secara read-only. Menunggu persetujuan sebelum masuk ke tahap implementasi.*
