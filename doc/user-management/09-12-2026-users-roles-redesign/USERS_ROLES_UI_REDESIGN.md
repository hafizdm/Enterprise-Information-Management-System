# Users & Roles (`/users`) UI/UX Redesign — EIMS

**Date:** 2026-12-09
**Target URL:** `/users` (`users.index` -> `UserController@index`)
**Modified Files:**
- `app/Http/Controllers/Admin/UserController.php`
- `resources/views/admin/users/index.blade.php`
- `tests/Feature/Admin/UsersIndexPaginationTest.php` (added)

**Design Methodology:** UNSLOP UI/UX Design + EIMS Enterprise Design System

---

## 1. Audit Tampilan Existing (Before)

1. **Header & Hierarki:** Menggunakan `h1.h3.fw-bold` bertuliskan `User Management` tanpa breadcrumb, tanpa count chip total user, dan tanpa permission guard `@can('create', \App\Models\User::class)` pada tombol `Add User`.
2. **Search Card:** Menggunakan `card border-0 shadow-sm`, menyisakan ruang kosong lebar di sisi kanan.
3. **Tabel & Badges:**
   - Nama employee memakai `fw-semibold` sementara role memakai `badge rounded-pill bg-primary-subtle text-primary` yang terlalu mencolok ketika user memiliki banyak role.
   - Status `Active`/`Inactive` memakai pill besar `px-3 py-2` dengan ikon.
   - Tombol aksi hanya berupa ikon kecil tanpa label teks dan tanpa `@can('view'/'update', $user)`.
4. **Pagination:**
   - Backend `UserController::index()` meng-hardcode `->paginate(10)` tanpa opsi dynamic `per_page`.
   - Footer menampilkan dua ringkasan duplikat (`Showing 1 to 4 of 26 users` di kiri dan `Showing 1 to 4 of 26 results` bawaan `pagination::bootstrap-5` di kanan).

---

## 2. Ringkasan Redesign & Prinsip UNSLOP yang Diterapkan

- **Tokens & Typography:** Menggunakan `Inter` dan `JetBrains Mono` (`tabular-nums`), `--ed-navy: #142B4A`, `--ed-action: #2563EB`, border `#E2E8F0`, radius `10px` (kartu) dan `8px` (input/tombol).
- **Breadcrumb & Header:** `System Administration / Users & Roles`, judul `Users & Roles`, chip total user (`{{ $users->total() }} Users`), subtitle ringkas, dan tombol `+ Add User` dengan `@can('create', \App\Models\User::class)`.
- **Kolom Identitas, Username, Roles, Status, Action:**
  - **Employee:** Nama employee normal weight (`font-weight: 400`) + `NIK` monospace, atau `No employee linked` (muted italic) bila tidak terhubung ke data employee.
  - **Username:** Monospace `.ed-mono` (`font-weight: 500`).
  - **Roles:** Neutral `.ed-role-chip` (`#F8FAFC`, border `#E2E8F0`) dengan `flex-wrap: wrap` sehingga banyak role tetap terbaca rapi tanpa membanjiri warna.
  - **Status:** `.ed-pill` dengan dot indikator (`Active` hijau, `Inactive` merah).
  - **Action:** `.ed-col-sticky-action` (sticky di desktop/tablet, `static` di mobile `<= 575.98px`) dengan tombol `View` dan `Edit` berlabel jelas beserta `@can('view', $user)` dan `@can('update', $user)`.
- **Dynamic Server-Side Pagination (`10 / 25 / 50 / 100`):**
  - `UserController::index()` mendukung `per_page` whitelist `[10, 25, 50, 100]` (default `10`), mempertahankan `search` lewat `withQueryString()`, dan melakukan clamping ke `lastPage()` apabila halaman saat ini melebihi jumlah halaman setelah perubahan `per_page`.
  - Footer menampilkan satu ringkasan `Showing X–Y of Z users` dan pagination ringkas dengan single frameless ellipsis (`[1] [2] [3] [4] [5] ... [N]`).

---

## 3. Hasil Pengujian & Verifikasi

- **`php -l`:** `UserController.php` dan `users/index.blade.php` lolos tanpa syntax error.
- **Automated Test (`tests/Feature/Admin/UsersIndexPaginationTest.php`):** `1 test, 25 assertions — PASSED`, menguji `per_page` `10`, `25`, `50`, `100`, fallback `10` untuk nilai invalid (`999`), persistensi `search` + `per_page` lintas halaman, clamping `page=99` ke halaman terakhir, dan single frameless ellipsis `.ed-page-ellipsis`.
- **Browser Verification (`before.html` & `after.html`):**
  - Diverifikasi pada `1440x900`, `1366x768`, `768x1024`, dan `390x844` dengan `0` console error dan `0` page-level horizontal overflow.
  - Catatan minor yang ditemukan saat verifikasi (`appearance` arrow pada `<select id="usersPerPage">`) telah diperbaiki dengan menambahkan `appearance: none` dan `background-position: right 8px center`.
  - **Screenshot Before (`1440x900`):** `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/105c230e-cb14-4876-a69b-ab6e4184d237/final_step_4.png`
  - **Screenshot After (`390x844`):** `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/7d7ea730-c25d-41de-9d12-c895dd317bbb/final_step_10.png`
