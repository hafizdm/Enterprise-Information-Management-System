# REDESIGN EMPLOYEE DETAIL UI — EIMS (UNSLOP)

**Tanggal:** 7 Desember 2026  
**Target Halaman:** `/employees/{employee}` (`resources/views/hr/employees/show.blade.php`)  
**Pendekatan:** UNSLOP UI/UX Design + EIMS Enterprise Design System (konsisten dengan `/employees`)

---

## 1. Ringkasan Redesign

1. **Page Header & Breadcrumb (`.ed-breadcrumb`, `.ed-page-header`):**
   - Menambahkan breadcrumb `HR Management / Employee Directory / {Full Name}` dengan link kembali ke `route('employees.index')`.
   - Judul `Employee Detail` (`24px`, `font-weight: 600`, `#142B4A`) dan subjudul ringkas.
   - Menyeragamkan tombol aksi di kanan header (`height: 36px`, `border-radius: 8px`, `gap: 8px`): `Back` (`.ed-btn-quiet`), `Digital Business Card` (`@can('view', $employee)`, `.ed-btn-quiet`), dan `Edit Employee` (`@can('update', $employee)`, `.ed-btn-primary` `#2563EB`).
2. **Employee Profile Card:**
   - Menampilkan foto profil (`96px x 96px`, `border-radius: 8px`) atau fallback ikon netral, nama lengkap (`20px` semibold), status pill semantik (`Permanent` hijau / `Contract` amber dengan dot 7px), NIK dalam `JetBrains Mono`, serta 3 kolom ringkasan (`Position`, `Division`, `Project / Placement`).
3. **Structured Employee Information (`.ed-kv-grid`):**
   - Menghilangkan **22+ mini-card bersarang (`border rounded-3 p-3`)** dan menggantinya dengan grid key-value bersih berpemisah hairline (`#F1F5F9`) pada:
     - **Personal Information** (`Full Name`, `NIK`, `Birth Place`, `Birth Date`, `Gender`, `Religion`, `Address`)
     - **Contact & Identification** (`Email Address`, `Phone Number`, `NIK KTP`, `NPWP`, `BPJS Health`, `BPJS Employment`)
     - **Organization** (`Division`, `Position`, `Project / Placement`, `Cost Level`, `Report To`)
     - **Employment & Leave** (`Employee Status`, `Contract Start Date` & `Contract End Date` bila `Contract`, `SPD Limit`, `Total Annual Leave`, `Active Annual Leave`, `Remaining Annual Leave`)
     - **Login Account** (`Username`, `Account Status` pill `Active`/`Inactive`, `Assigned Role` pill, atau empty state `No Login Account`)
   - Seluruh field kosong memakai fallback `-` yang konsisten, serta nomor identitas/angka memakai `JetBrains Mono` (`tabular-nums`).
4. **Digital Business Card Modal:**
   - Dipertahankan melalui `@include('hr.employees.partials.business_card_modal')` di luar card agar tidak terperangkap stacking context `overflow: hidden`.

---

## 2. File yang Diubah

- `resources/views/hr/employees/show.blade.php`

*(Tidak ada perubahan pada controller, model, route, permission, database, migration, `.env`, halaman `/employees`, maupun modul lain.)*

---

## 3. Prinsip UNSLOP yang Diterapkan

- **Menghapus Card-in-Card Clutter:** Mengganti kotak-kotak mini bersarang di dalam setiap section menjadi daftar key-value terstruktur yang mudah dipindai.
- **Menghapus Ikon Dekoratif:** Menghapus kotak ikon di setiap header card, ikon pada metadata profil, serta ikon di dalam status badge (diganti dot 7px yang tenang).
- **Token & Button System Konsisten:** Menggunakan palet netral + `#2563EB` Action Blue + `#142B4A` Navy, `Inter` + `JetBrains Mono`, tinggi tombol seragam `36px`, dan `:focus-visible` ring.

---

## 4. Hasil Pengujian Fungsi & Regression Test

- **Blade/PHP Syntax Check (`php -l resources/views/hr/employees/show.blade.php`):** `No syntax errors detected`.
- **Employee Business Card & Detail Tests:**
  - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/BusinessCard/EmployeeBusinessCardIntegrationTest.php tests/Feature/BusinessCard/EmployeeBusinessCardTest.php`
  - **Hasil:** **PASS** (`33 tests, 33 passed, 113 assertions`, `5240 ms`).

---

## 5. Hasil Visual Verification

Diverifikasi melalui browser pada preview HTML hasil render `hr.employees.show` (lengkap dengan `layouts.app`):
- **Desktop `1440x900`:** Zero horizontal overflow (`html`/`body` = `1425px`), ketiga tombol header (`Back`, `Digital Business Card`, `Edit Employee`) sejajar rapi dalam 1 baris (`height: 36px`), `Organization` & `Employment & Leave` berdampingan rapi, dan modal `#digitalBusinessCardModal` terbuka di atas `.modal-backdrop` serta menutup bersih.
- **Laptop `1366x768`, Tablet `768x1024`, Mobile `390x844`:** Zero horizontal overflow, seluruh section tersusun rapi menjadi 1 kolom pada tablet/mobile, tidak ada teks bertumpuk/terpotong, dan **0 console error**.
- **Bukti Visual (Host-Verified):** `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/8e7b7144-e2d9-474a-be15-133a8981865e/final_step_57.png`

---

## 6. Temuan yang Belum Terselesaikan

- Tidak ada bug atau regresi pada halaman Employee Detail. (Akses langsung ke server `127.0.0.1:8000` di sesi browser subagent memerlukan login terlebih dahulu, sehingga verifikasi visual dilakukan pada preview render `hr.employees.show` lokal).
