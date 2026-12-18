# REDESIGN EMPLOYEE DIRECTORY UI — EIMS

**Tanggal:** 7 Desember 2026  
**Target Halaman:** `/employees` (`resources/views/hr/employees/index.blade.php`)  
**Pendekatan:** UNSLOP UI/UX Design + EIMS Enterprise Design System

---

## 1. Ringkasan Perubahan UI

1. **Page Header & Breadcrumb (`.ed-breadcrumb`, `.ed-page-header`):**
   - Menambahkan breadcrumb `HR Management / Employee Directory`.
   - Judul `Employee Directory` (`24px`, `font-weight: 600`, `#142B4A`), chip jumlah karyawan proporsional (`{{ $employees->total() }} Employees` dalam `JetBrains Mono`), dan subjudul ringkas.
   - Menyesuaikan tombol `Add Employee` (`@can('employee.create')`) ke button system EIMS (`#2563EB`, `height: 36px`, `border-radius: 8px`).
2. **Search Employee (`.ed-search-form`):**
   - Input pencarian (`height: 36px`) dengan ikon search, tombol `Search` (`.ed-btn-primary`), dan tombol `Reset` (`.ed-btn-quiet`) saat `$search` aktif, mempertahankan pencarian berdasarkan NIK, nama, maupun email.
3. **Employee Directory Table (`.ed-table`):**
   - Mempertahankan seluruh 9 kolom (`Employee Name`, `NIK`, `Email`, `Division`, `Position`, `Project`, `Status`, `Account`, `Action`) dan hak akses (`@can('update', $employee)`).
   - Menyeragamkan typography (`Inter` + `JetBrains Mono` `tabular-nums` untuk `NIK`), header tabel netral (`#F8FAFC`), hover subtle, serta mengganti badge dekoratif dengan semantic status pill `.ed-pill` ber-dot 7px (`Permanent`/`Active` hijau, `Contract` amber, `No Account` slate).
   - Memungkinkan *word-wrap* alami pada `Position`, `Division`, `Employee Name`, dan `Project` agar teks jabatan panjang tidak terpotong.
   - Mengoptimalkan lebar kolom agar seluruh 9 kolom muat penuh pada Desktop `1440px` (`1080px` tanpa horizontal scroll), sementara pada layar lebih sempit (`1366px`, `768px`, `390px`) horizontal scroll aktif di dalam `.ed-table-wrap` dengan kolom `Action` sticky di kanan dan indikator `.ed-scroll-hint`.
4. **Pagination & Empty State:**
   - Footer pagination selaras dengan EIMS (`Showing X–Y of Z employees`, `32px` tombol halaman `#2563EB` aktif, `:focus-visible` ring).

---

## 2. File yang Diubah

- `resources/views/hr/employees/index.blade.php`

*(Tidak ada perubahan pada controller, model, route, permission, database, migration, `.env`, maupun modul lain.)*

---

## 3. Prinsip Desain UNSLOP yang Diterapkan

- **Quiet Chrome & Token Konsisten:** Menggunakan palet netral + satu warna aksen (`#2563EB`) serta warna semantik terbatas, tanpa gradient, glow, atau animasi catch-all (`transition: all` dihilangkan).
- **Spacing 4px Grid & Alignment:** Tinggi input dan tombol utama seragam `36px`, tombol aksi tabel `30px`, padding card `16px 20px`.
- **Hierarchy via Size & Color:** Nama karyawan, metadata NIK/email, dan status dibedakan lewat ukuran & kontras warna tanpa badge berlebihan.
- **Zero Emoji / Decorative Icons:** Seluruh status badge memakai dot indikator 7px yang tenang dan konsisten dengan halaman Travel RFP & Finance RFP.

---

## 4. Hasil Pengujian Fungsi & Regression Test

- **Blade/PHP Syntax Check (`php -l resources/views/hr/employees/index.blade.php`):** `No syntax errors detected`.
- **Employee Feature Tests (`EmployeeBusinessCardIntegrationTest` & `EmployeeBusinessCardTest`):**
  - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/BusinessCard/EmployeeBusinessCardIntegrationTest.php tests/Feature/BusinessCard/EmployeeBusinessCardTest.php`
  - **Hasil:** **PASS** (`33 tests, 33 passed, 113 assertions`, `4765 ms`).

---

## 5. Hasil Visual Verification (Desktop & Responsive)

Verifikasi dilakukan melalui browser pada preview HTML hasil render `hr.employees.index` (lengkap dengan layout & sidebar EIMS `layouts.app`):
- **Desktop `1440x900`:** Seluruh 9 kolom (`Employee Name` s/d `Action`, termasuk `No Account` dan `View`) muat penuh dalam `1080px` (`tableFitsWrap: true`), `#employeeScrollHint` otomatis tersembunyi, `Position` panjang ter-wrap rapi, 0 horizontal overflow, 0 console error.
- **Laptop `1366x768`, Tablet `768x1024`, Mobile `390x844`:** Tidak ada overflow di level halaman (`html`/`body` sesuai lebar viewport), sidebar collapse rapi pada `< 992px`, tabel melakukan horizontal scroll bersih di dalam `#employeeTableWrap` dengan kolom `Action` sticky di kanan.
- **Bukti Visual:**
  - Before (`/employees` di `127.0.0.1:8000` mengarah ke `/login` karena `AUTH_REQUIRED`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/051a4e22-4ff3-4dcd-9d52-f414ccaab839/final_step_2.png`
  - After Desktop `1440x900` (Host-Verified): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/b4749436-beeb-416f-9ee3-3d069b664d5e/final_step_39.png`

---

## 6. Temuan yang Belum Terselesaikan

- Akses langsung `http://127.0.0.1:8000/employees` pada sesi browser subagent terhenti di halaman `/login` (`AUTH_REQUIRED`) karena tidak ada kredensial sesi aktif, sehingga verifikasi visual langsung terhadap data live DB `/employees` dilakukan melalui preview render `hr.employees.index` lokal.
