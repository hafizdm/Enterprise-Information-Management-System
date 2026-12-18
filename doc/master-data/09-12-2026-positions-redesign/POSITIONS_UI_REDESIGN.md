# Positions UI/UX Redesign — EIMS (UNSLOP)

**Tanggal:** 09 Desember 2026  
**Modul:** Master Data — Positions (`/positions`, `/positions/create`, `/positions/{position}/edit`)  
**Pendekatan:** UNSLOP UI/UX Design & EIMS Enterprise Design System  

---

## 1. Audit Tampilan Existing

Sebelum redesign, halaman Positions memiliki beberapa ketidakkonsistenan dengan design system EIMS:
1. **Page Header:** Tidak memiliki breadcrumb (`Master Data / Positions`), tidak ada badge jumlah total data, dan tombol `+ Add Position` belum menggunakan sistem tombol EIMS (`.ed-btn-primary`).
2. **Pagination & Page Size:** `PositionController::index()` masih melakukan hardcode `paginate(5)` tanpa opsi `per_page` dinamis (`10 / 25 / 50 / 100`), tanpa clamping halaman out-of-range, tanpa format ringkasan `Showing X–Y of Z positions`, dan tanpa ellipsis tunggal tanpa bingkai (`[1][2][3][4][5] ... [N]`).
3. **Tabel:** Kolom `Division` menggunakan pill biru dekoratif (`bg-primary-subtle`), tombol aksi hanya berupa ikon tanpa label jelas, serta belum ada penanganan responsif konsisten (`.ed-col-sticky-action` sticky di desktop/tablet dan static di mobile).
4. **Form Create & Edit:** Belum memiliki breadcrumb, tombol `Back to Positions`, penanda field wajib (`*`), dan `edit.blade.php` belum menampilkan `@error('description')`.

---

## 2. Ringkasan Redesign & Prinsip UNSLOP

1. **Konsistensi Design System EIMS:** Menggunakan palet warna `--ed-navy: #142B4A`, `--ed-action: #2563EB`, tipografi `Inter` untuk teks UI dan `JetBrains Mono` (`tabular-nums`) untuk angka/nomor urut/pagination.
2. **Hierarki & Chrome Tenang:** Menghapus pill warna-warni pada kolom `Division` dan menggantinya dengan `.ed-div-chip` netral, serta menyusun tabel 5 kolom (`No.`, `Position`, `Division`, `Description`, `Action`) dengan padding dan kontras yang terukur.
3. **Dynamic Server-Side Pagination:** Mendukung `per_page` `10`, `25`, `50`, `100` (default `10`), mempertahankan query string saat berpindah halaman, melakukan clamping jika `page > lastPage()`, menampilkan `Showing X–Y of Z positions`, dan menampilkan ellipsis tunggal tanpa bingkai (`ed-page-ellipsis`).
4. **Form Create & Edit:** Menggunakan container `.position-form-shell` (`max-width: 760px`), grid 2 kolom untuk `Division *` dan `Position Name *` (otomatis menjadi 1 kolom pada mobile), `Description` full-width, penanganan `@error` di dekat setiap field, serta `old()` input preservation.

---

## 3. Daftar File yang Diubah / Ditambahkan

| File | Perubahan |
| :--- | :--- |
| [PositionController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Master/PositionController.php) | Menambahkan `ALLOWED_PER_PAGE = [10, 25, 50, 100]`, `DEFAULT_PER_PAGE = 10`, validasi `per_page`, `withQueryString()`, dan out-of-range page clamping pada `index()`. |
| [index.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/master/positions/index.blade.php) | Redesign lengkap halaman daftar Positions, selector `Show 10/25/50/100`, tabel responsif dengan `.ed-col-sticky-action`, serta pagination ellipsis tunggal tanpa bingkai. |
| [create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/master/positions/create.blade.php) | Redesign form Add Position dengan breadcrumb, `Back to Positions`, grid 2 kolom responsif, penanda wajib `*`, dan preservation `old()`. |
| [edit.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/master/positions/edit.blade.php) | Redesign form Edit Position konsisten dengan Create, termasuk menambahkan `@error('description')`. |
| [PositionPaginationTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Master/PositionPaginationTest.php) | Feature test baru untuk pagination dinamis (`10/25/50/100`), fallback nilai invalid, clamping halaman, ellipsis, serta form Create/Edit dan validasi `old()`. |

---

## 4. Hasil Pengujian Fungsional & Regresi (PHPUnit)

1. **PHP Lint (`php -l`):** Seluruh file yang diubah (`PositionController.php`, `index.blade.php`, `create.blade.php`, `edit.blade.php`) lulus tanpa syntax error.
2. **Focused Test (`PositionPaginationTest`):**
   - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Master/PositionPaginationTest.php`
   - **Hasil:** **PASSED** (`2 tests, 36 assertions`).
3. **Master Data Regression (`tests/Feature/Master`):**
   - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Master`
   - **Hasil:** **PASSED** (`5 tests, 89 assertions`).

---

## 5. Hasil Visual & Responsive Verification (Browser Preview)

Verifikasi dilakukan menggunakan preview lokal (`http://127.0.0.1:8109`) pada viewport **1440x900**, **1366x768**, **768x1024**, dan **390x844**:

- **Positions Index (`after.html`):**
  - `0` console error dan `0` page-level horizontal overflow di seluruh 4 ukuran viewport.
  - Pada `1440x900` dan `1366x768`, tabel fit tanpa scroll horizontal (`1080px` dan `1006px`).
  - Pada `768x1024`, kolom `Action` tetap sticky di kanan saat tabel di-scroll; pada `390x844`, `.ed-col-sticky-action` berubah menjadi `position: static` agar tidak menutupi kolom data.
  - Dropdown `#positionsPerPage` (`Show 10`) menampilkan panah native tunggal yang bersih.
  - Footer menampilkan `Showing 1–10 of 65 positions` serta pagination `[Previous] [1] [2] [3] [4] [5] ... [7] [Next]` dengan ellipsis tunggal tanpa bingkai.
- **Create & Edit Position (`create.html`, `edit.html`):**
  - `0` console error dan `0` horizontal overflow pada `1440x900` dan `390x844`.
  - Grid 2 kolom (`Division *` dan `Position Name *`) terpecah rapi menjadi 1 kolom pada `390x844`.
  - Nilai prefilled pada halaman Edit tampil dengan benar.

### Bukti Screenshot (Host-Verified)
- Before (`1440x900`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/c23583f0-707d-45e2-a5e0-de2c473ee2b0/final_step_6.png`
- After (`edit.html`, `1440x900`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/9c720886-563a-4463-822e-cedbc447ee40/final_step_29.png`

---

## 6. Temuan yang Belum Terselesaikan

- Pada environment headless `webview_browser` di Windows, `<select id="division_id" class="form-select">` tetap menampilkan panah native kecil `▼` di sisi kiri bawah di bawah teks pilihan selain chevron kanan Bootstrap `.form-select`. Implementasi kode sudah menggunakan pola standar Bootstrap `.form-select` yang sama dengan halaman `/projects/create` dan `/projects/edit`.
