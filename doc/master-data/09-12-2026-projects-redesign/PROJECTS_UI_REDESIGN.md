# Projects (`/projects`) UI/UX Redesign — EIMS

**Date:** 2026-12-09
**Target URLs:**
- `/projects` (`projects.index` -> `ProjectController@index`)
- `/projects/create` (`projects.create` -> `ProjectController@create`)
- `/projects/{project}/edit` (`projects.edit` -> `ProjectController@edit`)

**Modified Files:**
- `app/Http/Controllers/Master/ProjectController.php`
- `resources/views/master/projects/index.blade.php`
- `resources/views/master/projects/create.blade.php`
- `resources/views/master/projects/edit.blade.php`
- `tests/Feature/Master/ProjectPaginationTest.php` (added)

**Design Methodology:** UNSLOP UI/UX Design + EIMS Enterprise Design System

---

## 1. Audit Tampilan Existing (Before)

1. **Header & Container:** Tidak memakai padding `.container-fluid` standar; `h4` polos bertuliskan `Project` tanpa breadcrumb maupun count chip total data.
2. **Tabel:** `card border-0 shadow-sm`, `table-light`, nama project pakai `<strong>`, `Cost Center` dan `#` belum monospace, serta tombol aksi memakai `btn-outline-info`, `btn-outline-warning`, `btn-outline-danger` tanpa label teks.
3. **Bug Pagination Tailwind (`{{ $projects->links() }}`):** Karena halaman tidak memuat Tailwind CSS, `<svg class="w-5 h-5">` pada template pagination default Laravel membesar menjadi **`1083x1083px`**, menyebabkan tinggi halaman membengkak hingga **`2797.8px`**.
4. **Pagination Dinamis:** `ProjectController::index()` masih meng-hardcode `->paginate(10)` tanpa opsi `per_page`.
5. **Create & Edit Forms:** Menggunakan `h4` polos dan `card border-0 shadow-sm` tanpa breadcrumb, tanpa tombol `Back to Projects`, dan tanpa tanda wajib `*`.

---

## 2. Ringkasan Redesign & Prinsip UNSLOP

- **Tokens & Typography:** Menggunakan `Inter` + `JetBrains Mono` (`tabular-nums`), `--ed-navy: #142B4A`, `--ed-action: #2563EB`, border `#E2E8F0`, radius `10px` (kartu) dan `8px` / `6px` (tombol/kontrol).
- **Header & Breadcrumb (`/projects`):** `Master Data / Projects`, judul `Projects`, count chip `{{ $projects->total() }} Projects`, subtitle ringkas, dan tombol `+ Add Project`.
- **Tabel Project Directory:**
  - Kolom `#` dan `Cost Center` (`.ed-cost-center-chip.ed-mono`) memakai monospace `tabular-nums`.
  - Seluruh 6 kolom (`#`, `Project Name`, `Location`, `Cost Center`, `Approval Document`, `Action`) muat di `1080px` pada `1440x900` tanpa horizontal scrollbar maupun tumpang tindih.
  - Tombol `View`, `Edit`, `Delete` memakai `.ed-btn-sm` berlabel jelas di dalam `.ed-col-sticky-action` (sticky di desktop/tablet, `static` di mobile `<= 575.98px`).
- **Dynamic Server-Side Pagination (`10 / 25 / 50 / 100`):**
  - `ProjectController::index()` mendukung `per_page` whitelist `[10, 25, 50, 100]` (default `10`), `withQueryString()`, dan clamping otomatis ke `lastPage()` apabila `currentPage > lastPage`.
  - Footer menampilkan `Showing X–Y of Z projects` dan pagination EIMS dengan single frameless ellipsis (`.ed-page-ellipsis`), sekaligus menghilangkan bug SVG Tailwind raksasa.
- **Create & Edit Forms (`create.blade.php`, `edit.blade.php`):**
  - Breadcrumb `Master Data / Projects / Add Project` (atau `Edit Project`), tombol `Back to Projects`, `max-width: 820px` card terstruktur, grid 2 kolom responsif untuk 4 field (`name`, `cost_center`, `location`, `approval_employee_id`), tanda `*` (`required`), `@error(...) is-invalid` + `.invalid-feedback`, `old(...)` preservation, serta tombol `Cancel` & `Save Project` / `Update`.

---

## 3. Hasil Pengujian & Verifikasi

- **`php -l`:** `ProjectController.php`, `index.blade.php`, `create.blade.php`, dan `edit.blade.php` lolos tanpa syntax error.
- **Automated Test (`tests/Feature/Master/ProjectPaginationTest.php`):** `2 tests, 32 assertions — PASSED`, memverifikasi `per_page` (`10`, `25`, `50`, `100`), fallback `10` untuk nilai invalid (`999`), clamping `page=99`, single frameless ellipsis, serta render & validasi `create`/`edit`.
- **Browser Verification (`before.html`, `after.html`, `create.html`, `edit.html`):**
  - Diuji pada `1440x900`, `1366x768`, `768x1024`, dan `390x844` dengan `0` console error dan `0` page-level horizontal overflow.
  - Pada `after.html` (`1440x900`), `.ed-table` dan `.ed-table-wrap` tepat `1080px` tanpa horizontal scrollbar, `0` `<svg>`, dropdown `Show 10` menampilkan 1 panah bersih.
  - Catatan perbaikan pada `create.blade.php` & `edit.blade.php`: mengganti `class="form-select"` pada `#approval_employee_id` menjadi `class="form-control"` (`padding: 0 10px`) untuk menghilangkan segitiga ganda pada WebView Chromium (terverifikasi `php -l` dan PHPUnit setelah edit).
  - **Screenshot Before (`1440x900`):** `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/5e5164d2-4b46-475e-8ac7-4fd99eda4465/final_step_6.png`
  - **Screenshot Edit (`1440x900`):** `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/71bdb515-1357-446c-8ae3-58e34754301a/final_step_12.png`
