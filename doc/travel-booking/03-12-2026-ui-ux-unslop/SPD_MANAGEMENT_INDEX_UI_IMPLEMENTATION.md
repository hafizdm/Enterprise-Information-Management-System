# Implementasi Redesign UI/UX — SPD Management Index (`/spds`)

**Tanggal:** 4 Desember 2026  
**Halaman:** `/spds` (route `spds.index`, view `hr.spds.index`)  
**Sampel Verifikasi:** `http://127.0.0.1:8099/spds` (3 data SPD)  
**Design Standard:** Enterprise Operations Interface (konsisten dengan `Notification Settings`, `/travel/requests`, `/travel/requests/{id}`, `/travel/bookings`, `/travel/orders`, `/travel/orders/{id}`, `/travel/inquiries/{id}`, `/travel/requests/create`, dan `/spds/{id}`).

---

## 1. File yang Berubah

- [`resources/views/hr/spds/index.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/index.blade.php) — Satu-satunya file yang diubah; CSS di-scope di `.spd-index-shell` via `@push('styles')`.
- Tidak ada perubahan pada controller (`HR/SpdController.php`), model, service, policy, route, database, maupun sidebar/navbar.

---

## 2. Ringkasan Redesign

1. **Page Header (`.si-page-header`)**
   - Judul `SPD Management` (`21px`, `600`, `-0.02em`) + subjudul `Manage employee business trip requests` (`#64748b`).
   - Tombol `+ Create SPD` menggunakan standar tombol primary EIMS (`.si-btn.si-btn-primary`, `36px`, radius `8px`, state hover/active/focus-visible); pada mobile (`< 576px`) tombol otomatis full-width satu baris sehingga tidak lagi terbungkus menjadi 2 baris.

2. **Informasi Jumlah SPD & Scroll Hint (`.si-card-header`)**
   - Header card `Business Trip Requests` dilengkapi chip jumlah bermonospace (`3 SPD requests` dalam `.si-count-chip`) dan petunjuk scroll horizontal (`Scroll table horizontally to view all columns`) yang muncul otomatis saat lebar tabel melebihi container (`wrap.scrollWidth > wrap.clientWidth`).

3. **SPD Data Table — Seluruh 13 Kolom & Sticky Action**
   - Mempertahankan 100% dari 13 kolom: `#`, `No. SPD`, `Employee`, `NIK`, `Cost Center`, `From`, `Destination`, `Departure`, `Return`, `Days`, `Balance Received`, `Status`, dan `Action`.
   - `No. SPD` kini berupa link langsung (`si-spd-link`) ke Detail SPD (`route('spds.show', $spd)`) dengan `JetBrains Mono` (`tabular-nums`).
   - Menghapus `text-nowrap` global dari tabel sehingga kolom teks panjang (`Employee`, `Cost Center`, `From`, `Destination`) dapat wrap secara teratur tanpa memperlebar tabel secara ekstrem, sementara kolom teknis (`#`, `No. SPD`, `NIK`, `Departure`, `Return`, `Days`, `Balance Received`, `Status`, `Action`) tetap rapi satu baris.
   - Kolom `Action` (tombol `View SPD`, `Download PDF`, dan `Delete SPD` kondisional) dibuat **sticky di sisi kanan** (`.si-col-sticky-action`) agar aksi selalu mudah diakses pada desktop dan mobile.
   - Status SPD menggunakan pill `8px` status dot (`.si-pill` / `.si-dot`), durasi menggunakan chip `.si-days-chip`, dan tombol aksi menggunakan `.si-action-btn` (`30x30px`, radius `7px`).

4. **Empty State & Pagination**
   - Empty state `No SPD requests found` menggunakan ikon container netral `.si-empty-icon` (`44x44px`, `#f8fafc`, border `#e2e8f0`).
   - Pagination footer memakai `JetBrains Mono` (`tabular-nums`) dan tombol halaman radius `7px` dengan aksen biru `#2563eb`.

---

## 3. Business Flow yang Dipastikan Tidak Berubah

- Query dan pagination `SpdController::index()` (`paginate(10)`, `latest()`).
- Hak akses `@can('spd.create')` pada `Create SPD` dan `@can('spd.delete')` + kondisi `$spd->status === 'pending_manager'` + konfirmasi `onsubmit` pada `Delete SPD`.
- Format tanggal (`d M Y`), durasi (`day`/`days`), nominal `Rp` (`number_format(..., 0, ',', '.')`), dan seluruh pemetaan status (`pending_manager`, `pending_document`, `approved`, `rejected`).
- Rute `spds.show`, `spds.create`, `spds.pdf`, dan `spds.destroy`.

---

## 4. Screenshot Sebelum dan Sesudah

- **Before (`1440x900`, `1280x800`, `390x844`):**
  - `step_187_shot_1_spds_index_before_1440_top.png`, `step_187_shot_2_spds_index_before_1440_bottom_right.png`
  - `step_191_shot_1_spds_index_before_1280_clean.png`
  - `step_191_shot_2_spds_index_before_390_top.png`, `step_191_shot_3_spds_index_before_390_lower.png`
- **After (`1440x900`, `1280x800`, `390x844`):**
  - `step_200_shot_1_spds_index_after_1440_initial.png`, `step_200_shot_2_spds_index_after_1440_scrolled_right.png`
  - `step_200_shot_3_spds_index_after_1280.png`
  - `step_204_shot_1_spds_index_after_390_initial.png`, `step_204_shot_2_spds_index_after_390_scrolled_right.png`

---

## 5. Hasil Responsive Check

| Viewport | `html` vs `body` width | Overflow Halaman | Sticky `Action` & Scroll Hint | Tombol `Create SPD` | Console Errors |
|---|---|---|---|---|---|
| `1440 x 900` | `1440 / 1440` | Tidak ada (`0px`) | Sticky di kanan (`x=1317`); hint tampil | Satu baris (`36px`) | `0` |
| `1280 x 800` | `1280 / 1280` | Tidak ada (`0px`) | Sticky di kanan (`x=1157`); hint tampil | Satu baris (`36px`) | `0` |
| `390 x 844` | `390 / 390` | Tidak ada (`0px`) | Sticky di kanan (`x=285`); hint tampil | Full-width satu baris (`36px`) | `0` |

---

## 6. Hasil Pemeriksaan Seluruh Kolom Tabel

- Seluruh **13 kolom** (`#`, `No. SPD`, `Employee`, `NIK`, `Cost Center`, `From`, `Destination`, `Departure`, `Return`, `Days`, `Balance Received`, `Status`, `Action`) terverifikasi hadir pada `<thead>` dan `<tbody>`, dengan tabel (`1471.14px`) berada rapi di dalam `.si-table-wrap` (`overflow-x: auto`) tanpa menyebabkan overflow pada halaman.
- *(Catatan: Saat tabel di-scroll horizontal di posisi tengah, kolom `Action` yang bersifat sticky di kanan menumpang di atas kolom yang sedang melintas di bawahnya, dan kembali sejajar tanpa menutupi `Status` ketika di-scroll penuh ke ujung kanan.)*

---

## 7. Hasil Browser Subagent

- Verifikasi dilakukan pada `http://127.0.0.1:8099/spds` menggunakan sesi login `HO20221212` tanpa menjalankan aksi Delete maupun submit Create SPD.
- Klik link `RII/HC-SPD/12/2026/003` menavigasi dengan benar ke `/spds/33` (`SPD Detail`), lalu kembali ke `/spds`.
- Klik tombol `Create SPD` menavigasi dengan benar ke `/spds/create` (`Create SPD`), lalu kembali ke `/spds` tanpa menyimpan data.

---

## 8. Regression Test dan Hasilnya

- Pengecekan sintaks Blade: `php -l resources/views/hr/spds/index.blade.php` -> `No syntax errors detected`.
- PHPUnit pada test suite SPD terkait (`tests/Feature/Notification/Phase62TravelProjectSpdNotificationTest.php` dan `tests/Feature/Travel/SpdTravelRequestSeparationTest.php`):
  `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Notification/Phase62TravelProjectSpdNotificationTest.php tests/Feature/Travel/SpdTravelRequestSeparationTest.php`
  - **Hasil:** **16 tests, 297 assertions lulus (0 failures)**.

---

## 9. Temuan yang Membutuhkan Persetujuan

- Tidak ada temuan business logic yang perlu diubah atau memerlukan persetujuan tambahan.
