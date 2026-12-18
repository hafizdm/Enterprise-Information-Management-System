# Administrator Dashboard Redesign — EIMS (UNSLOP)

**Tanggal:** 09 Desember 2026  
**Scope:** System Administrator / Authorization & User Management (`/` untuk `System Administrator` & `/admin/dashboard`)  
**Pendekatan:** UNSLOP Design Principles & EIMS Enterprise Design System  

---

## 1. Hasil Audit & Struktur Administrator Dashboard

1. **Dashboard Khusus Administrator (`/` & `/admin/dashboard`):**
   - `System Administrator` melihat halaman khusus **Administrator Dashboard** (`_admin_section.blade.php`).
   - Widget umum lama (`Total Employees 248`, `Recent Activities` beserta tombol `View all`, dan `Quick Actions`: `Create New Project`, `Add Division`, `Add Position`, `Create Request`) disembunyikan sepenuhnya untuk `System Administrator` melalui guard `@unless(auth()->user()?->hasRole('System Administrator'))` di `dashboard.blade.php`, tanpa mengubah landing page role lain.
2. **Layout Dua Kolom Baris Bawah:**
   - **Kolom Kiri (`col-12 col-xl-6`)**: **Recent User Accounts** — menampilkan 6 user terbaru (`User`, `Username`, `Roles`, `Status`) dengan link `All Users` menuju `route('users.index')`.
   - **Kolom Kanan (`col-12 col-xl-6`)**: **Recent System Activity Log** — menampilkan 6 aktivitas terbaru dari `App\Models\SystemActivityLog` (sumber data yang sama dengan halaman System Activity Log), diurutkan terbaru terlebih dahulu (`orderByDesc('created_at')->orderByDesc('id')`), menampilkan `Actor`, `Module`, `Action`, `Description`, `Timestamp`, serta tautan **View All** menuju `route('admin.system-activity-logs.index')`.
   - Pada tablet (`768px`) dan mobile (`390px`), kedua panel tersusun vertikal secara otomatis.

---

## 2. Dasar & Sumber Setiap Metrik Dashboard

| Komponen / Metrik | Sumber Query Aktual (`AdminDashboardService`) |
| :--- | :--- |
| **Total Users** | `User::count()` beserta rincian `Active` (`is_active = true`) dan `Inactive` (`is_active = false`). |
| **Active Accounts** | `User::where('is_active', true)->count()`, persentase aktif (`active_rate`), dan jumlah akun dengan `must_change_password = true`. |
| **Total Roles** | `Role::where('guard_name', 'web')->count()` dan jumlah role yang ter-assign ke user (`roles_with_users`). |
| **Total Permissions** | `Permission::where('guard_name', 'web')->count()` dan jumlah grup modul prefix permission (`permission_groups_count`). |
| **Users by Role (Chart.js)** | `Role::where('guard_name', 'web')->withCount(['users', 'permissions'])->orderByDesc('users_count')->orderBy('name')->get()`. |
| **Role & Permission Coverage** | Tabel distribusi `users_count` dan `permissions_count` per role pada `guard_name = 'web'`. |
| **Recent User Accounts** | `User::with(['employee', 'roles'])->latest()->limit(6)->get()`. |
| **Recent System Activity Log** | `SystemActivityLog::with('user.employee')->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get()`. |

---

## 3. Daftar File yang Diubah / Ditambahkan

| File | Perubahan |
| :--- | :--- |
| [AdminDashboardService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Admin/AdminDashboardService.php) | Mengagregasi metrik Users, Roles, Permissions, `recent_users`, dan `recent_system_logs` dari `SystemActivityLog`. |
| [DashboardController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/DashboardController.php) | Mengisi `$adminData` khusus `System Administrator` dan menambahkan `adminDashboard()` dengan guard `403`. |
| [web.php](file:///c:/Users/it/Documents/projects/eims/routes/web.php) | Menambahkan route `GET /admin/dashboard` (`admin.dashboard`) di dalam middleware `role:System Administrator`. |
| [_admin_section.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/dashboard/_admin_section.blade.php) | Partial Administrator Dashboard dengan 2-kolom Row 3 (`Recent User Accounts` di kiri, `Recent System Activity Log` di kanan dengan `View All`). |
| [dashboard.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/dashboard.blade.php) | Merender `_admin_section` untuk `System Administrator` dan menyembunyikan seluruh section dummy lama termasuk `Recent Activities` dan `Quick Actions`. |
| [AdminDashboardTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Admin/AdminDashboardTest.php) | Feature test akses Administrator vs non-Administrator, akurasi metrik, urutan terbaru `Recent System Activity Log`, tautan `View All`, dan ketidakhadiran `Recent Activities` / `Quick Actions`. |

---

## 4. Hasil Pengujian Role, Permission & Regresi

1. **PHP Lint (`php -l`):** Seluruh file yang diubah lulus tanpa syntax error.
2. **Focused Test (`AdminDashboardTest`):**
   - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Admin/AdminDashboardTest.php`
   - **Hasil:** **PASSED** (`2 tests, 26 assertions`).
3. **Admin Regression (`tests/Feature/Admin`):**
   - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Admin`
   - **Hasil:** **PASSED** (`13 tests, 260 assertions`).

---

## 5. Hasil Pemeriksaan Visual & Responsive

Diverifikasi melalui browser preview lokal (`http://127.0.0.1:8111/index.html`) pada **1440x900**, **1366x768**, **768x1024**, dan **390x844**:
- Pada `1440x900` (`549.5px` + `549.5px`) dan `1366x768` (`512.5px` + `512.5px`), **Recent User Accounts** (kiri) dan **Recent System Activity Log** (kanan) tampil berdampingan dengan jarak dan tinggi seimbang.
- Pada `768x1024` dan `390x844`, kedua panel tersusun vertikal dengan rapi.
- Tautan `View All` mengarah ke `/admin/system-activity-logs`.
- `0` console error, `0` failed network request, dan `0` page-level horizontal overflow di seluruh 4 ukuran viewport.

### Bukti Screenshot (Host-Verified)
- Mobile `390x844` (`Recent System Activity Log`): `C:/Users/it/.gemini/antigravity/brain/512e17bc-3ad5-4e60-bdd8-49766607b846/browser_evidence/baf84fde-bfc4-4995-9ebf-736991c2681f/final_step_53.png`
