# Divisions UI/UX Redesign — EIMS (UNSLOP)

**Tanggal:** 09 Desember 2026  
**Modul:** Master Data — Divisions (`/divisions`, `/divisions/create`, `/divisions/{division}`, `/divisions/{division}/edit`)  
**Pendekatan:** UNSLOP Design Principles & EIMS Enterprise Design System  

---

## 1. Audit Tampilan Existing

Sebelum redesign:
1. **Controller & Pagination:** `DivisionController::index()` menggunakan `Division::latest()->get()` tanpa server-side pagination dan tanpa selector `per_page` (`10 / 25 / 50 / 100`), meskipun view sudah menyiapkan pengecekan `method_exists($divisions, 'hasPages')`.
2. **Page Header & Hierarchy:** Halaman `/divisions` menampilkan judul `Master Division` tanpa breadcrumb (`Master Data / Divisions`) dan tanpa badge jumlah total data.
3. **Tabel & Badges:** Status menggunakan pill `bg-success-subtle` dengan ikon bawaan yang cukup tebal, serta tombol aksi (`View`, `Edit`, `Delete`) masih berupa tombol ikon-only tanpa penanganan `.ed-col-sticky-action` responsif.
4. **Form & Detail:** Halaman `create.blade.php`, `edit.blade.php`, dan `show.blade.php` masih menggunakan card Bootstrap generik (termasuk tombol kuning `btn-warning` pada `show.blade.php`), tanpa breadcrumb, tanpa tombol `Back to Divisions` yang seragam, dan tanpa penanda field wajib (`*`).

---

## 2. Ringkasan Perubahan UI & Prinsip UNSLOP

1. **Konsistensi Design System EIMS:** Menerapkan palet `--ed-navy: #142B4A`, `--ed-action: #2563EB`, tipografi `Inter` untuk label/teks dan `JetBrains Mono` (`tabular-nums`) untuk nomor urut, kode divisi (`.ed-code-chip`), angka count chip, dan pagination.
2. **Quiet Chrome & Semantic Status:** Mengganti badge status generik dengan `.ed-status-pill` ber-dot semantik 6px (`Active` hijau, `Inactive` abu-abu netral), serta menyusun ulang tombol aksi baris (`.ed-btn-row`) agar terbaca jelas dengan label dan ikon yang seragam.
3. **Dynamic Server-Side Pagination:** Mengupgrade `DivisionController::index(Request $request)` untuk mendukung `per_page` `10`, `25`, `50`, `100` (default `10`), `withQueryString()`, clamping halaman out-of-range, ringkasan `Showing X–Y of Z divisions`, dan pagination ellipsis tunggal tanpa bingkai (`ed-page-ellipsis`).
4. **Create, Edit & Detail:** Menyeragamkan `create.blade.php`, `edit.blade.php`, dan `show.blade.php` dengan container `max-width: 760px`, breadcrumb `Master Data / Divisions / ...`, tombol `Back to Divisions`, grid 2 kolom responsif, dan preservation `old()` input.

---

## 3. Daftar File yang Diubah / Ditambahkan

| File | Perubahan |
| :--- | :--- |
| [DivisionController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Master/DivisionController.php) | Menambahkan `ALLOWED_PER_PAGE = [10, 25, 50, 100]`, `DEFAULT_PER_PAGE = 10`, validasi `per_page`, `withQueryString()`, dan out-of-range page clamping di `index()`. |
| [index.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/master/divisions/index.blade.php) | Redesign lengkap halaman daftar Divisions, selector `Show 10/25/50/100`, 6 kolom tabel (`.ed-code-chip`, `.ed-status-pill`, `.ed-col-sticky-action`), serta pagination ellipsis tunggal tanpa bingkai. |
| [create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/master/divisions/create.blade.php) | Redesign form Add Division dengan breadcrumb, `Back to Divisions`, grid 2 kolom (`Division Code *`, `Division Name *`), `Description`, status box `is_active`, dan preservation `old()`. |
| [edit.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/master/divisions/edit.blade.php) | Redesign form Edit Division konsisten dengan Create dan mempertahankan seluruh field serta validasi existing. |
| [show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/master/divisions/show.blade.php) | Redesign halaman Division Detail dengan `.division-detail-shell`, breadcrumb, header action (`Back to Divisions`, `Edit Division`), dan grid detail yang terstruktur. |
| [DivisionPaginationTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Master/DivisionPaginationTest.php) | Feature test baru untuk dynamic pagination (`10/25/50/100`), fallback nilai invalid, clamping, ellipsis, serta akses dan validasi `create`/`show`/`edit`. |

---

## 4. Hasil Pengujian Fungsional & Regresi

1. **PHP Lint (`php -l`):** `DivisionController.php`, `index.blade.php`, `create.blade.php`, `edit.blade.php`, dan `show.blade.php` seluruhnya lulus tanpa syntax error.
2. **Focused Test (`DivisionPaginationTest`):**
   - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Master/DivisionPaginationTest.php`
   - **Hasil:** **PASSED** (`2 tests, 42 assertions`).
3. **Master Data Regression (`tests/Feature/Master`):**
   - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Master`
   - **Hasil:** **PASSED** (`7 tests, 131 assertions`).

---

## 5. Hasil Pemeriksaan Visual & Responsive (Browser Preview)

Diverifikasi melalui preview lokal (`http://127.0.0.1:8110`) pada resolusi **1440x900**, **1366x768**, **768x1024**, dan **390x844**:

- **Index (`after.html`):**
  - `0` console error dan `0` page-level horizontal overflow di seluruh 4 ukuran viewport.
  - Tabel fit penuh di `1440x900` (`1065px`) dan `1366x768` (`991px`) tanpa scroll horizontal.
  - `.ed-col-sticky-action` tetap sticky di kanan pada `768x1024` dan berubah menjadi `position: static` pada `390x844`.
  - `#divisionsPerPage` (`Show 10`) menampilkan panah dropdown native tunggal yang rapi.
  - Footer menampilkan `Showing 1–10 of 65 divisions` serta pagination `[Previous] [1] [2] [3] [4] [5] ... [7] [Next]` dengan ellipsis tunggal tanpa bingkai.
- **Create, Edit & Show (`create.html`, `edit.html`, `show.html`):**
  - `0` console error dan `0` horizontal overflow pada `1440x900` dan `390x844`.
  - Grid 2 kolom (`Division Code *` dan `Division Name *`) terpecah rapi menjadi 1 kolom pada `390x844`.
  - Nilai prefilled pada `edit.html` dan seluruh field detail pada `show.html` tampil bersih dan proporsional.

### Bukti Screenshot (Host-Verified)
- Before (`1440x900`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/a097a48c-d565-4e3a-bfc9-c8c32c79dd63/final_step_6.png`
- After (`show.html`, `390x844`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/98dbe986-48a0-4108-8e10-b0f0c91e9fa6/final_step_15.png`

---

## 6. Kendala / Temuan

- Tidak ada error atau regresi yang ditemukan pada halaman Divisions (`index`, `create`, `edit`, `show`) maupun modul Master Data lainnya.
