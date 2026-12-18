# UI/UX UNSLOP AUDIT — TRAVEL BOOKINGS INDEX (`/travel/bookings`)

**Tanggal:** 2026-12-03
**Target Halaman:** `/travel/bookings` — Daftar Booking Perjalanan (`Confirmed Bookings`)
**Metodologi:** Skill **Unslop** (`.agents/skills/unslop/SKILL.md` & `references/signs.md`, `references/tokens.md`, oleh Damir Sokolovsky `@heydamir`, CC BY 4.0)
**Karakter Desain Target:** **Enterprise Operations Interface** (*Calm, Exact, Operational*)
**Status Tahap:** **AUDIT & REKOMENDASI ONLY** (belum ada perubahan kode, route, query, atau business logic)

---

## 1. File dan Komponen yang Diperiksa

1. **Blade View Utama:**
   - `resources/views/travel/bookings/index.blade.php` (236 baris — header + tombol `Antrean Travel`, filter card `Status Booking` & `Cari`, tabel 10 kolom, dan dynamic server-side pagination footer).
2. **Controller & Query Index:**
   - `app/Http/Controllers/Travel/TravelBookingController.php` (`index()`, baris 30–91 — authorization `viewAny`, eager-loading `travelRequest`, `vendor`, `tickets`, scoping role `HR/GA Site`, filter `status` & `search`, serta pagination `per_page`).
3. **Layout Global:**
   - `resources/views/layouts/app.blade.php` (Bootstrap `5.3.3` CDN, Bootstrap Icons `1.11.3` CDN, sidebar & navbar).
4. **Pengujian Visual Aktual (`http://127.0.0.1:8099/travel/bookings`, akun `HO20221212`, 8 records):**
   - Desktop `1440x1900` (`step_156_shot_1_bookings_1440_full.png`)
   - Desktop `1280x800` (`step_156_shot_2_bookings_1280_top.png`, `step_156_shot_3_bookings_1280_bottom.png`, `step_168_shot_1_bookings_1280_table_right.png`)
   - Mobile `390x844` (`step_156_shot_4_bookings_390_top.png`, `step_156_shot_5_bookings_390_table.png`, `step_168_shot_2_bookings_390_table_right.png`, `step_156_shot_6_bookings_390_bottom.png`)

---

## 2. Temuan Visual dan Usability

### A. Table Overflow & Clipping Parah di Desktop (`1440px` & `1280px`)
- **Lebar tabel aktual `1455.55px` (`index.blade.php:64-73`):** 10 kolom diberi `min-width` kaku (`150 + 140 + 150 + 130 + 160 + 140 + 110 + 130 + 120 + 140`).
- **Dampak pada `1440x1900` (`1082px` container → overflow `373.55px`):**
  - Kolom `Total Biaya` terpotong tepat di tengah nominal (`Total B` / `Rp 5.8`, `Rp 5.4`, `Rp 6.3`, `Rp 2.1`).
  - Kolom **`Status`, jumlah `berkas` dokumen, dan `Aksi` (`Detail & Verifikasi`) 100% tersembunyi di luar layar kanan** tanpa scroll horizontal.
- **Dampak pada `1280x800` (`907px` container → overflow `548.55px`):**
  - Hanya 6 kolom awal (`No. Booking` s/d `Vendor`) yang terlihat; **`Penumpang`, `Total Biaya`, `Status`, `berkas`, dan `Detail & Verifikasi` 100% hilang dari tampilan awal**.

### B. Nominal Biaya, Vendor Wrapping & Badge Overload
- **Alignment & gaya `Total Biaya` (`index.blade.php:121-123`):** Nominal rupiah (`Rp 5.850.000`) diratakan kiri (`text-start`) dengan warna biru tebal `fw-bold text-primary` tanpa `tabular-nums`, padahal angka keuangan operasional seharusnya rata kanan (`text-end`) dengan `tabular-nums` dalam warna teks utama.
- **Vendor wrapping (`index.blade.php:115-117`):** Nama vendor `BPW Duta Pelangi` terbungkus menjadi 2 baris pada setiap row di kolom `140px`, membuat tinggi setiap baris membengkak (`~70px`).
- **4 Badge per Baris ("Badge Soup") (`index.blade.php:106-134`):** Setiap row menampilkan badge solid `Proyek`/`SPD`, pill `X orang`, badge solid ALL CAPS `PARTIALLY ISSUED`/`VERIFIED`, serta pill `[doc] X berkas` (`font-size: 0.72rem` inline).
- **Mapping warna status tidak mencakup `partially_issued` (`index.blade.php:85-91`):** `partially_issued` jatuh ke `bg-secondary` abu-abu (sama dengan `completed`), sedangkan opsi filter `<select>` ditulis ALL CAPS (`CONFIRMED`, `TICKET ISSUED`, `VERIFIED`, `COMPLETED`, `CANCELLED`).

### C. Filter Bar Misalignment & `<select>` Double-Caret
- **Perbedaan tinggi & step vertikal (`index.blade.php:31-53`):** `<select>` `Status Booking` merender tinggi `62px` (karena bug panah ganda `▼` terbungkus ke baris ke-2), `Cari` setinggi `38px` menempel di atas (`top-aligned`), sementara tombol `Filter` (`38px`) menempel di bawah (`bottom-aligned`), menciptakan jarak janggal `24px` antara `Cari` dan `Filter`.
- **Tombol `Filter` kurang jelas (`btn-secondary`)** dan `Show 10` di pagination juga memiliki tinggi `52px` dengan panah ganda `▼`.

### D. Typography & Legacy Class
- `index.blade.php:9` memakai class legacy Bootstrap 4 `text-gray-800` tanpa font system terstruktur (`Inter` / `JetBrains Mono` / `tabular-nums`), serta `No. Booking` dan `Tanggal Booking` memakai font proporsional biasa.

---

## 3. Masalah Responsive (`390x844`)

1. **Tabrakan Header di Mobile (`step_156_shot_4_bookings_390_top.png`):**
   - Header memakai `d-flex justify-content-between align-items-center` (`index.blade.php:7`) tanpa stacking responsif. Akibatnya pada `390px`, judul `Daftar Booking Perjalanan (Confirmed Bookings)` terjepit di `236px` (3 baris) dan bersentuhan (`0px` gap) dengan tombol `← Antrean Travel` yang tergencet menjadi 3 baris (`←` / `Antrean` / `Travel`, lebar `66.9px`, tinggi `73px`).
2. **Input `Cari` & `<select>`:** Placeholder `Cari` terpotong, `<select>` tetap setinggi `62px`/`52px`, dan tabel memerlukan scroll horizontal `1152px`.

---

## 4. Lima Baris Unslop Design Direction

- **Product:** EIMS Travel Booking Operations — Daftar terpusat booking perjalanan terkonfirmasi untuk pemantauan vendor, nominal biaya, kelengkapan tiket/voucher, dan verifikasi.
- **Character:** Calm, Exact, Operational.
- **World:** Enterprise Operations Interface, neutral surfaces, disciplined blue accents.
- **Moments:** Booking Overview, Booking Filters, Booking Data Table, Booking Status.
- **Signature:** Consistent status indicators (`8px` status dot + sentence-case status label), precise typography (`Inter` + `JetBrains Mono` tabular), and restrained operational colors.

---

## 5. Rekomendasi Desain (Enterprise Operations Interface)

1. **Padatkan 10 Informasi ke dalam Struktur Kolom yang Muat Penuh di Desktop (`1440px` & `1280px`):**
   - Pertahankan **seluruh informasi** (`No. Booking`, `Tanggal Booking`, `No. Permintaan`, `Jenis Pengajuan`, `Requestor`, `Vendor`, `Penumpang`, `Total Biaya`, `Status` + `berkas`, `Aksi`) tanpa menghapus data apa pun, sambil menghilangkan `min-width` kaku (`1455px` → muat di `905px`–`1080px`):
     - Gabungkan secara bersih informasi meta sekunder yang berpasangan di dalam sel terstruktur (atau kurangi kolom ber-badge lebar) — misalnya:
       - **Booking & Tanggal:** `BKG-202612-0001-FLT` (`JetBrains Mono`) + tanggal `03/12/2026 02:13` (`12px` muted `tabular-nums`) di bawahnya, **atau** rapikan lebar 8–9 kolom dengan padding efisien (`8px–10px`).
       - **Permintaan & Sumber:** Link `TR-202612-0003` (`JetBrains Mono`) + tag ringkas `Proyek` / `SPD`.
       - **Requestor & Penumpang:** Nama requestor + info ringkas `3 orang` (`tabular-nums`), atau kolom terpisah yang ringkas.
       - **Vendor:** `BPW Duta Pelangi` dengan ruang cukup agar tidak pecah 2 baris di setiap row.
       - **Total Biaya:** **Rata kanan (`text-end`)** dengan `JetBrains Mono` / `tabular-nums` (`Rp 5.850.000`) berwarna teks utama (`#0f172a`, bobot `600`).
       - **Status & Dokumen:** **8px status dot + sentence-case** (`Confirmed`, `Partially Issued`, `Ticket Issued`, `Verified`, `Completed`, `Cancelled`) dengan warna semantik berbeda, disertai teks/chip dokumen tenang (`2 berkas`) tepat di bawahnya.
       - **Aksi:** Tombol ringkas `Detail & Verifikasi` (atau `Detail`) rata kanan, selalu terlihat penuh di `1440px` dan `1280px`.
2. **Header Responsif:** Gunakan `flex-column flex-sm-row align-items-sm-center gap-3` agar judul dan tombol `Antrean Travel` (`white-space: nowrap`) tidak pernah bertabrakan di `390px` mobile.
3. **Filter Bar Sejajar (`36px`):** Normalisasi tinggi `<select>`, input `Cari`, tombol `Filter`, dan tombol `Reset`, dengan teks opsi status dalam format sentence-case yang rapi (`Confirmed`, `Ticket Issued`, `Verified`, `Completed`, `Cancelled`).
4. **Pagination & Tokens:** Gunakan hairline `1px solid #e2e8f0`, radius `12px`/`8px`, `Inter` + `JetBrains Mono`, dan normalisasi `#per_page_select` (`30px` tinggi).

---

## 6. Rencana Implementasi

1. Tambahkan `@push('styles')` scoped `.travel-bookings-shell` (memuat `Inter` & `JetBrains Mono` serta token netral EIMS) pada `resources/views/travel/bookings/index.blade.php`.
2. Perbaiki header responsif agar judul dan `Antrean Travel` tidak bertabrakan di mobile `390px`.
3. Perbaiki filter bar (`Status Booking`, `Cari`, `Filter`, `Reset`) agar sejajar satu ketinggian (`36px`).
4. Tata ulang struktur kolom tabel agar **seluruh informasi** (`No. Booking`, `Tanggal Booking`, `No. Permintaan`, `Jenis Pengajuan`, `Requestor`, `Vendor`, `Penumpang`, `Total Biaya` rata kanan, `Status` + `berkas`, `Detail & Verifikasi`) muat **0px horizontal overflow** pada desktop `1440px` dan `1280px`.
5. Perbaiki pagination footer dan pertahankan seluruh atribut `name`, `route`, query string, dan authorization.
6. Verifikasi ulang via PHPUnit (`BookingAndTicketTest`, `TravelUiRbacAndDocumentTest`, `ManualBookingTest`, `CategoryBookingSeparationTest`) serta screenshot `1440px`, `1280px`, dan `390px`.

---

## 7. Risiko terhadap Fungsi Existing & Mitigasi

| Risiko | Mitigasi |
|--------|----------|
| **Putusnya filter `status` / `search` / `per_page`** | Pertahankan persis `name="status"`, `name="search"`, `name="per_page"`, dan hidden query params tanpa menyentuh `TravelBookingController::index()`. |
| **Hilangnya informasi penting operasional** | Pastikan seluruh data (Nomor Booking, Tanggal, Nomor TR, Sumber SPD/Proyek, Requestor, Vendor, Jumlah Penumpang, Nominal `total_actual_amount`, Status, Jumlah `tickets`, serta link `Detail & Verifikasi`) tetap ditampilkan jelas. |
| **Kegagalan automated feature tests** | Pertahankan teks kunci (`Daftar Booking Perjalanan`, `Detail & Verifikasi`, `Antrean Travel`, `Belum ada booking perjalanan terkonfirmasi.`) dan jalankan test suite Travel Booking setelah implementasi. |

---

*Audit selesai secara read-only. Menunggu persetujuan sebelum masuk ke tahap implementasi.*
