# HRD Dashboard Redesign (UNSLOP) — EIMS

- **Tanggal:** 14 Desember 2026
- **Scope:** Dashboard khusus pengguna dengan role **HRD** (`/`)
- **Status:** Completed & Verified

---

## 1. Hasil Investigasi Dashboard Sebelumnya

1. **Mekanisme Penentuan Role di Dashboard:**
   - Route `/` (`route('dashboard')`) ditangani oleh `App\Http\Controllers\DashboardController@index`.
   - Sebelumnya, hanya **System Administrator** (`$adminData` -> `dashboard._admin_section`) dan pengguna dengan permission **`travel.finance-dashboard-view`** (`$financeData` -> `dashboard._finance_section`) yang memiliki dashboard khusus.
   - Pengguna dengan role **HRD** sebelumnya jatuh ke tampilan dashboard umum di `resources/views/dashboard.blade.php` yang berisi angka dan aktivitas statis/dummy (*Total Employees 248*, *Active Projects 36*, *Pending Requests 42*, *Total Documents 1,284*, serta aktivitas generik seperti *Purchase Request approved*).
2. **Sumber Data Aktual yang Relevan & Diizinkan untuk HRD:**
   - `employees` (`App\Models\Employee`) & `divisions` (`App\Models\Division`): total karyawan, status kepegawaian (`employee_status`), akun user aktif (`users.is_active`), dan distribusi divisi.
   - `leave_requests` (`App\Models\LeaveRequest`): pengajuan cuti (`pending_manager`, `pending_hr`, `approved`, `rejected`).
   - `spds` (`App\Models\Spd`) & `spd_reports` (`App\Models\SpdReport`): ringkasan SPD dan laporan realisasi SPD (`status_report = 'approved'`).
   - `travel_requests` (`App\Models\Travel\TravelRequest`) & `travel_bookings` (`App\Models\Travel\TravelBooking`): antrean travel (`pending`, `in_inquiry`, `quoted`, `waiting_confirmation`, `booked`, `ticket_issued`) dan booking yang menunggu tiket/verifikasi (`draft`, `confirmed`, `verified`), tanpa menampilkan data Finance (RFP, VAT/PPN, maupun plafon kredit/pembayaran vendor).

---

## 2. Konsep, Komponen, & Sumber Data Dashboard HRD

Seluruh komponen dibangun di atas **EIMS Enterprise Design System** (`.ed-kpi-card`, `.ed-card`, `.ed-table`, `.ed-status-pill`, `.ed-activity-item`, `Inter` + `JetBrains Mono` `tabular-nums`) dengan prinsip **UNSLOP**:

1. **Header & Quick Navigation:**
   - Breadcrumb `HR Management / Dashboard`, judul `HRD Dashboard`, serta tombol akses cepat ke `Leave Monitoring`, `Antrean Travel`, dan `Employee Directory`.
2. **Row 1 — 4 KPI Summary Cards (100% Data Aktual Database):**
   - **Total Employees:** `Employee::count()` + rincian `Permanent` dan akun user aktif (`whereHas('user', ...)`).
   - **Leave Requests:** `LeaveRequest::count()` + rincian `Pending`, `Disetujui`, dan `Ditolak`.
   - **Antrean Travel:** `TravelRequest` yang masih perlu diproses (`pending`, `in_inquiry`, `quoted`, `waiting_confirmation`) + rincian `Booked` dan `Ticket Issued`.
   - **SPD & Laporan:** `Spd::count()` + rincian `SPD Disetujui` dan `SpdReport` berstatus `approved`.
3. **Row 2 — Distribusi Karyawan & Ringkasan Status Operasional:**
   - **Distribusi Karyawan per Divisi:** Horizontal bar chart Chart.js (`#hrdDivisionChart`) dari hasil agregasi `Employee` per `Division`, dilengkapi pemotongan label responsif di layar sempit (`…`) agar tidak terpotong di mobile.
   - **Ringkasan Status Operasional:** 5 baris status terstruktur yang dapat diklik langsung menuju halaman `Leave Monitoring`, `Antrean Travel`, `Booking & Tiket`, `SPD`, dan `SPD Report Monitoring`.
4. **Row 3 — Pending Actions & Recent HRD Activities:**
   - **Pending Actions:** Daftar item aktual yang memerlukan tindak lanjut HRD (`TravelRequest` aktif, `TravelBooking` `draft`/`confirmed`, `LeaveRequest` `pending_manager`/`pending_hr`, `Spd` pending) dengan tautan langsung ke halaman detail masing-masing.
   - **Recent HRD Activities:** Pembaruan terbaru dari `LeaveRequest`, `Spd`, `TravelRequest`, dan `TravelBooking` (tanpa membuka `SystemActivityLog` milik System Administrator).
5. **Row 4 — Informasi Karyawan Terbaru:**
   - Tabel ringkas `.ed-table` yang menampilkan 5 karyawan terbaru (`Nama Karyawan`, `NIK`, `Divisi`, `Jabatan`, `Status`, `Detail`).

---

## 3. Daftar File yang Berubah

- **Baru:** [`app/Services/HR/HrdDashboardService.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/HR/HrdDashboardService.php)
- **Diubah:** [`app/Http/Controllers/DashboardController.php`](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/DashboardController.php)
- **Baru:** [`resources/views/dashboard/_hrd_section.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/dashboard/_hrd_section.blade.php)
- **Diubah:** [`resources/views/dashboard.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/dashboard.blade.php)
- **Baru (Test):** [`tests/Feature/HR/HrdDashboardTest.php`](file:///c:/Users/it/Documents/projects/eims/tests/Feature/HR/HrdDashboardTest.php)

*(Tidak ada perubahan pada layout global/sidebar, halaman Index/Detail/Create lain, dashboard Finance, dashboard Admin, route, permission, database, migration, maupun `.env`.)*

---

## 4. Hasil Pengujian

### A. Lint & Automated Tests (PHPUnit)
- `php -l` pada seluruh file PHP/Blade terkait: **No syntax errors detected**.
- PHPUnit (`HrdDashboardTest`, `AdminDashboardTest`, `FinanceDashboardRedesignTest`, `MainDashboardFinanceIntegrationTest`):
  - **Passed:** `20 tests, 20 passed, 178 assertions`.
  - Memastikan role **HRD** menerima `$hrdData` dari database aktual tanpa kebocoran data Finance/Admin, sementara **System Administrator**, **Finance**, dan **Employee** tetap menggunakan dashboard masing-masing tanpa regresi.

### B. Verifikasi Visual & Responsive Browser
Diperiksa pada `1440x900` (Sidebar Expanded `250px` & Collapsed `76px`), `1366x768`, `768x1024`, dan `390x844`:
- **0 JavaScript console errors** di seluruh viewport.
- **0 horizontal page overflow** di seluruh viewport (`html` width `1425px` @1440, `1351px` @1366, `753px` @768, `375px` @390; tabel `Informasi Karyawan Terbaru` scroll rapi di dalam `.table-responsive`).
- Saat sidebar di-collapse (`76px`), area konten `#hrd-dashboard-section` dan grafik `#hrdDivisionChart` melebar mulus dari `508.4px` menjadi `703.3px`.
- Pada mobile `390x844`, label divisi panjang pada grafik terpotong rapi dengan `…` (`Strategic Marketi…`).

---

## 5. Bukti Screenshot

- **Desktop Expanded (`1440x900`):** [`screenshots/hrd-1440-expanded-top.png`](file:///c:/Users/it/Documents/projects/eims/doc/dashboard/14-12-2026-hrd-dashboard-redesign/screenshots/hrd-1440-expanded-top.png)
- **Desktop Sidebar Collapsed (`1440x900`):** [`screenshots/hrd-1440-collapsed-top.png`](file:///c:/Users/it/Documents/projects/eims/doc/dashboard/14-12-2026-hrd-dashboard-redesign/screenshots/hrd-1440-collapsed-top.png)
- **Desktop Clean Bottom / No Generic Cards (`1440x900`):** [`screenshots/hrd-1440-clean-after-fix.png`](file:///c:/Users/it/Documents/projects/eims/doc/dashboard/14-12-2026-hrd-dashboard-redesign/screenshots/hrd-1440-clean-after-fix.png)
- **Mobile Chart Responsive Truncation (`390x844`):** [`screenshots/hrd-390-mobile-chart.png`](file:///c:/Users/it/Documents/projects/eims/doc/dashboard/14-12-2026-hrd-dashboard-redesign/screenshots/hrd-390-mobile-chart.png)

---

## 6. Catatan Ketersediaan Data

- Pada data lokal saat ini, `LeaveRequest` yang berstatus `pending_manager`/`pending_hr`, `Spd` yang masih pending, dan `SpdReport` berstatus `approved` masing-masing berjumlah `0`, sehingga kartu menampilkan angka `0` secara akurat sesuai kondisi database aktual (tanpa angka dummy).
