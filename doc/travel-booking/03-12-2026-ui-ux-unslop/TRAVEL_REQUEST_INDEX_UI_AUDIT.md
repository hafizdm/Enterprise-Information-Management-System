# UI/UX UNSLOP AUDIT — TRAVEL REQUEST INDEX (`/travel/requests`)

**Tanggal:** 2026-12-03
**Target Halaman:** `/travel/requests` — Central Travel Queue (`Antrean Permintaan Perjalanan`)
**Metodologi:** Skill **Unslop** (`.agents/skills/unslop/SKILL.md` & `references/signs.md`, `references/tokens.md`, oleh Damir Sokolovsky `@heydamir`, CC BY 4.0)
**Karakter Desain Target:** **Enterprise Operations Interface** (*Calm, Exact, Operational*)
**Status Tahap:** **AUDIT & REKOMENDASI ONLY** (belum ada perubahan kode, route, filter logic, atau business logic)

---

## 1. File dan Komponen yang Diperiksa

1. **Blade View Utama:**
   - `resources/views/travel/requests/index.blade.php` (385 baris — mencakup page header, action bar `SPD Available` / `+ SPD Request Travel` / `+ Travel Project`, filter card, data table 8 kolom, dynamic pagination footer, serta modal `#mergeSpdsModal`).
2. **Layout Global:**
   - `resources/views/layouts/app.blade.php` (Bootstrap `5.3.3` CDN, Bootstrap Icons `1.11.3` CDN, sidebar & top navbar).
3. **Controller & Query/Filter Logic:**
   - `app/Http/Controllers/Travel/TravelRequestController.php` (`index()`, baris 35–141 — scoping role `HO` vs `HR/GA Site`, filter `status`, `source_type`, `project_id`, `search`, `per_page`, dan `$mergeableSpds` / `$availableSpdCount`).
4. **Pengujian Visual Aktual (`http://127.0.0.1:8099/travel/requests`, akun `HO20221212`):**
   - Desktop `1440x1900` (`step_108_shot_1.png`)
   - Desktop `1280x800` (`step_108_shot_2.png`, `step_108_shot_3.png`)
   - Mobile `390x844` (`step_108_shot_4.png`, `step_108_shot_5.png`, `step_119_shot_1_mobile_bottom.png`)

---

## 2. Temuan Visual (Berdasarkan Render Aktual & Kode)

### A. Badge Berlebihan ("Badge Soup") & Warna Status Tidak Konsisten
- **4–5 badge per baris tabel (`index.blade.php:158-195`):** Setiap baris menumpuk badge berwarna untuk `Jenis Pengajuan` (`SPD` `bg-info` / `Proyek` `bg-secondary`), `Penumpang` (`bg-light border` + icon), `Layanan` (`bg-primary` `Pesawat`, `bg-success` `Hotel`, `bg-warning` `Transport`), dan `Status` (`bg-warning`, `bg-primary`, `bg-info`, `bg-success`, `bg-danger`).
- **Tabrakan warna status (`index.blade.php:126-135`):** `in_inquiry` dan `booked` sama-sama memakai `bg-primary` (biru solid), sedangkan `approved` dan `ticket_issued` sama-sama memakai `bg-success` (hijau solid), sehingga status operasional sulit dibedakan secara visual.
- **Label status ALL CAPS:** `{{ strtoupper(str_replace('_', ' ', $tr->status)) }}` menghasilkan `PENDING`, `IN INQUIRY`, `TICKET ISSUED`, `CANCELLED` dengan kontras keras.
- **`0 SPD Available` terlalu mencolok (`index.blade.php:16-18`):** Memakai `badge rounded-pill fs-6 shadow-sm` dengan warna biru primary sehingga bersaing dengan tombol utama `+ SPD Request Travel`.

### B. Typography, Ikonografi & Legacy Class
- **Legacy Bootstrap 4 class (`index.blade.php:9`):** Menggunakan `text-gray-800` yang tidak didefinisikan di Bootstrap 5.3, serta `h3 fw-bold` (700) yang terlalu berat.
- **Nomor permintaan & angka tanpa `tabular-nums` / monospace:** `TR-202612-0004` memakai `fw-bold` proporsional tanpa `tabular-nums`.
- **Ketidakkonsistenan ikon & label tombol:**
  - `+ SPD Request Travel` dan `+ Travel Project` memakai karakter teks `+` alih-alih ikon Bootstrap Icons yang seragam (`bi-plus-lg`), sedangkan `0 SPD Available`, `Detail`, `Hapus`, dan badge `Penumpang`/`Layanan` memakai `bi-*`.
  - Tombol `Filter` tidak memakai ikon atau pasangan aksi `Reset`.

### C. Card, Border & Elevation
- Filter card dan table card memakai `border-0 shadow-sm` (`index.blade.php:54, 101`) tanpa border hairline `1px`, serta `shadow-sm` pada badge dan tombol header (`index.blade.php:16, 19, 24`).

---

## 3. Masalah Usability dan Responsive

### A. Horizontal Overflow & Clipping Kolom `Aksi` pada Desktop (`1440px` & `1280px`)
- **Penyebab (`index.blade.php:107-115`):** Kedelapan kolom tabel memiliki `min-width` eksplisit (`150 + 170 + 160 + 130 + 120 + 140 + 120 + 90` + padding sel = total lebar aktual **`1163.1px`**).
- **Dampak pada `1440x1900` (`1082px` wrapper → overflow `81.1px`):**
  - Pada baris 1 (`TR-202612-0004`), tombol `Detail` masih terlihat namun tombol `Hapus` terpotong keluar batas kanan.
  - Pada baris 2–10 (`TR-202612-0003` s/d `TR-202611-0004`), tombol **`Detail` terdorong 100% keluar layar** di sebelah kanan sehingga kolom `Aksi` tampak kosong jika pengguna tidak melakukan scroll horizontal.
- **Dampak pada `1280x800` (`907px` wrapper → overflow `256.1px`):**
  - Kolom `Status` terpotong di tengah badge (`PE...`, `BO...`, `IN...`, `TI...`, `CA...`) dan seluruh kolom `Aksi` tidak terlihat sama sekali.

### B. Kerusakan Layout Filter Card (`1280px` & `1440px`)
- **Tombol `Filter` pecah kata di `1280px`:** `col-md-1` hanya mendapat lebar `58.2px`, sehingga teks tombol `Filter` patah menjadi **`Filte` / `r`** dalam 2 baris dan memanjang vertikal menjadi `62px`.
- **Kolom `Sumber` terlalu sempit di `1280px`:** `col-md-2` (`132.5px`) membuat `"Semua Sumber"` terbungkus menjadi 2 baris.
- **Glitch `<select>` tinggi `62px` (semua viewport):** Seluruh `<select>` (`Status`, `Sumber`, `Proyek`, serta `Show 10` di footer pagination yang tingginya `52px`) menampilkan indikator panah ganda (`⌄` kanan + `▼` terbungkus ke baris kedua), menyebabkan input `Cari` (`38px`, top-aligned) tidak sejajar dengan `<select>` (`62px`) dan tombol `Filter` (bottom-aligned).

### C. Responsive Mobile (`390x844`)
- Header, tombol aksi, dan filter card menumpuk vertikal dengan rapi tanpa overflow halaman (`390px`), namun `<select>` pada filter dan `Show` pagination masih mewarisi tinggi `62px`/`52px` akibat panah ganda, serta tabel memerlukan scroll horizontal internal.

---

## 4. Lima Baris Unslop Design Direction

- **Product:** EIMS Travel Operations — Antrean terpusat bagi tim HR/GA untuk memantau, memfilter, menggabungkan SPD, dan menindaklanjuti seluruh permintaan perjalanan dinas.
- **Character:** Calm, Exact, Operational.
- **World:** Enterprise operations interface, neutral surfaces, disciplined blue accents.
- **Moments:** Travel Request Actions (header toolbar yang tegas antara SPD merge & Project request), Filtering (baris filter presisi satu ketinggian), serta Request Status & Data Table (fokus utama halaman dengan status terukur).
- **Signature:** Consistent status indicators (8px status dot + sentence-case status label), precise typography (`Inter` + `JetBrains Mono` tabular), and restrained operational colors.

---

## 5. Rekomendasi Desain (Enterprise Operations Interface)

1. **Tabel Utama Bebas Clipping di `1280px` & `1440px`:**
   - Hapus `min-width` kaku (`150px–170px`) pada header kolom (`index.blade.php:107-114`).
   - Padatkan tampilan kolom agar seluruh 8 kolom (`No. Permintaan`, `Project/Departemen`, `Requestor`, `Jenis`, `Penumpang`, `Layanan`, `Status`, `Aksi`) masuk nyaman di dalam `900px–1080px`:
     - `No. Permintaan`: monospace `tabular-nums`, link biru EIMS `#2563eb`.
     - `Jenis Pengajuan` & `Penumpang`: ubah dari badge solid/box besar menjadi teks netral ringkas (`SPD` / `Proyek`, `2 orang` dengan `tabular-nums`) atau pill hairline tenang tanpa warna mencolok.
     - `Layanan`: tampilkan sebagai tag teks hairline netral (`Pesawat`, `Hotel`, `Transport`) dengan ikon `14px` muted, bukan badge solid warna-warni (`bg-primary`/`bg-success`/`bg-warning`) yang mencuri fokus dari kolom `Status`.
     - `Status`: gunakan **status dot `8px` + pill lembut** dengan sentence case (`Pending`, `In Inquiry`, `Quoted`, `Approved`, `Booked`, `Ticket Issued`, `Completed`, `Cancelled`) dan bedakan warna tiap fase operasional secara semantik.
     - `Aksi`: tombol kompak satu baris (`Detail` + tombol ikon/teks `Hapus` ber-kontras tenang) yang selalu terlihat utuh.
2. **Perapian Filter Bar Satu Ketinggian (`38px` / `34px`):**
   - Atur ulang proporsi grid filter (mis. `col-6 col-md-2` `Status`, `col-6 col-md-2` `Sumber`, `col-12 col-md-3` `Proyek`, `col-12 col-md-3` `Cari`, `col-12 col-md-2` tombol `Filter` + tombol `Reset` opsional saat filter aktif) agar `Filter` tidak pernah terpotong menjadi `Filte` / `r`.
   - Samakan tinggi seluruh input, `<select>`, dan tombol filter (`34px` atau `36px`, `align-items-end`).
3. **Header & Button Hierarchy:**
   - Sejajarkan judul + deskripsi di kiri dan action bar di kanan pada layar lebar (`flex-lg-row`), dengan `0 SPD Available` sebagai status counter hairline tenang (bukan `rounded-pill fs-6 shadow-sm`), `+ SPD Request Travel` sebagai primary CTA (`btn-primary` dengan `bi-plus-lg`), dan `+ Travel Project` sebagai secondary outline (`btn-outline-secondary` atau `btn-outline-primary` tanpa `shadow-sm`).
4. **Card & Surface Tokens:**
   - Gunakan hairline `1px solid #e2e8f0`, radius `12px` pada card dan `8px` pada kontrol, menggantikan `border-0 shadow-sm`.

---

## 6. Rencana Implementasi

1. Tambahkan blok `@push('styles')` scoped `.travel-queue-shell` pada `resources/views/travel/requests/index.blade.php` (konsisten dengan token Enterprise Operations pada halaman Notification Settings).
2. Perbaiki header & action bar (hierarki tombol + status counter `SPD Available` tenang).
3. Perbaiki proporsi kolom filter (`col-md-1` → `col-md-2` untuk aksi Filter/Reset, normalisasi tinggi kontrol).
4. Optimalkan lebar dan tipografi 8 kolom tabel serta pagination footer agar 0% clipping di `1440px` dan `1280px`, dan tetap nyaman di mobile `390px`.
5. Pertahankan seluruh atribut `name`, `route(...)`, `@can(...)`, modal `#mergeSpdsModal`, dan pagination query string.
6. Verifikasi ulang via PHPUnit (`TravelRequestTest`, `SpdTravelRequestSeparationTest`, `TravelRoleBasedNavigationTest`, `TravelUiRbacAndDocumentTest`) serta screenshot `1440px`, `1280px`, dan `390px`.

---

## 7. Risiko terhadap Fungsi Existing & Mitigasi

| Risiko | Mitigasi |
|--------|----------|
| **Perubahan perilaku filter / pagination** | Pertahankan persis seluruh `name="status"`, `name="source_type"`, `name="project_id"`, `name="search"`, `name="per_page"`, serta hidden inputs pagination tanpa menyentuh `TravelRequestController::index()`. |
| **Putusnya modal Merge SPD (`#mergeSpdsModal`)** | Pertahankan trigger `data-bs-toggle="modal" data-bs-target="#mergeSpdsModal"`, form `travel.requests.merge-spds`, dan checkbox `spd_ids[]`. |
| **Regresi RBAC / Policy (`@can`)** | Pertahankan seluruh directive `@can('mergeSpds', ...)`, `@can('create', ...)`, dan `@can('delete', $tr)`. |
| **Kegagalan automated feature tests** | Pertahankan label teks penting (`Antrean Permintaan Perjalanan`, `SPD Available`, `SPD Request Travel`, `Travel Project`, `Detail`, `Hapus`) dan jalankan test suite Travel setelah implementasi. |

---

*Audit selesai secara read-only. Menunggu persetujuan sebelum masuk ke tahap implementasi.*
