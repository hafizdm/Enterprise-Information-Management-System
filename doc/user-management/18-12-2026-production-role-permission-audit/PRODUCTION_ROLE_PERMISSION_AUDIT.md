# EIMS — Production Role & Permission Synchronization Audit

**Tanggal Audit:** 18 Desember 2026  
**Commit Target:** `c2f6f03` (`main`)  
**Scope:** READ-ONLY Audit (Source Code Lokal & Persiapan Verifikasi MariaDB Production)  
**Status:** Menunggu eksekusi query `SELECT` pada MariaDB production dan persetujuan user sebelum sinkronisasi.

---

## 1. Executive Summary

Berdasarkan pemeriksaan READ-ONLY terhadap source code EIMS pada commit `c2f6f03`:

1. **Menu `Notification Settings` tidak muncul pada `System Administrator` di production** bukan karena bug kode atau missing migration, melainkan karena **sinkronisasi role & permission (`RolePermissionSeeder`) belum dijalankan di database production** (atau cache Spatie Permission `spatie.permission.cache` belum di-reset). Di kode (`routes/web.php`, `app.blade.php`, `NotificationSettingController.php`), menu dan endpoint tersebut mewajibkan role `System Administrator` **sekaligus** permission `notification-setting.view`.
2. **Role `HRD Site` dan `HR GA` tidak ada di aplikasi EIMS.** Kedua nama tersebut tidak ditemukan di `RolePermissionSeeder.php`, policy, controller, route, maupun Blade view. Nama role resmi yang sebenarnya digunakan aplikasi untuk fungsi tersebut adalah:
   - **`HR/GA Site`** — operasional travel site/project (`travel.view-queue`, `travel.site-request`, `travel.select-quotation`).
   - **`HRD`** — operasional HR/GA Head Office termasuk antrean travel terpusat & booking (`travel.view-queue`, `travel.manage`, `travel.inquiry`, `travel.review-quotation`, `travel.final-booking`, `travel.verify-ticket`, dll.).
   - **`GA HO`** — pengelolaan RFP & invoice travel Head Office (`travel.rfp-view`, `travel.rfp-create`, `travel.rfp-manage`, `travel.vendor-credit-limit-view`).
3. **Dampak `RolePermissionSeeder`:** Seeder menggunakan `Role::firstOrCreate()`, `Permission::firstOrCreate()`, dan `$role->syncPermissions($permissionNames)` untuk 9 role resmi, serta menghapus role deprecated `Travel Vendor` dan 3 permission deprecated (`travel.vendor-portal`, `travel.vendor-quotation-submit`, `travel.vendor-ticket-upload`). Seeder **tidak** mengubah atau menghapus tabel `users`, namun `syncPermissions()` akan me-replace permission milik 9 role resmi jika ada permission custom yang ditambahkan manual di production.

> [!IMPORTANT]
> Kondisi aktual tabel `roles`, `permissions`, `role_has_permissions`, dan `model_has_roles` di **MariaDB production** belum dapat dibaca langsung dari environment lokal. Gunakan kumpulan query **READ-ONLY `SELECT`** pada Bagian 8 sebelum mengambil tindakan sinkronisasi.

---

## 2. Daftar Role Resmi Aplikasi (`RolePermissionSeeder.php` & Referensi Codebase)

`database/seeders/DatabaseSeeder.php` hanya memanggil `RolePermissionSeeder::class`. Pada `database/seeders/RolePermissionSeeder.php` (baris 128–138), terdapat tepat **9 role resmi** (`guard_name = 'web'`):

| No | Nama Role Resmi | Jumlah Permission di Seeder | Referensi Aktif di Codebase (`routes/web.php`, `app.blade.php`, `Policies`) |
|---|---|---|---|
| 1 | `System Administrator` | Semua permission non-travel-operational (`array_diff($permissions, $travelOperationalPermissions)`) | `routes/web.php` (`role:System Administrator`), `app.blade.php` (`hasRole('System Administrator')`), `NotificationSettingController::authorizeAdmin()` |
| 2 | `Employee` | 12 | `app.blade.php`, `EmployeePolicy`, `SpdPolicy`, `LeavePolicy` |
| 3 | `Employee Approval` | 10 | `SpdPolicy`, `SpdReportPolicy`, `LeavePolicy` |
| 4 | `Finance` | 17 | `app.blade.php` (`$isFinance`), `TravelRfpPolicy`, Finance dashboard & payment reports |
| 5 | `HRD` | 21 | `app.blade.php` (`$isHrd`), `TravelRequestPolicy::viewAny()`, `TravelBookingPolicy::viewAny()`, HRD dashboard |
| 6 | `Document Control` | 6 | `RolePermissionSeeder.php` |
| 7 | `Board of Director` | 5 | `RolePermissionSeeder.php` (`travel.finance-dashboard-view`, `report.view`, `report.export`, `employee.view-any`, `dashboard.view`) |
| 8 | `HR/GA Site` | 5 | `app.blade.php` (`$isSite = $user->hasRole('HR/GA Site')`), travel site request & quotation selection |
| 9 | `GA HO` | 7 | `app.blade.php` (`$isGaHo = $user->hasRole('GA HO')`), `TravelRfpPolicy`, RFP lifecycle |

### Role Legacy / Alias Defensif di Policy & Blade (Tidak Di-seed)

Di beberapa file policy dan `resources/views/layouts/app.blade.php` (baris 1157), ditemukan pengecekan defensif terhadap nama role legacy berikut:
- `'Super Admin'`, `'Admin'`, `'Management'` (misalnya pada `app.blade.php:1157`, `TravelRequestPolicy.php`, `TravelBookingPolicy.php`, `TravelOrderPolicy.php`, `TravelRfpPolicy.php`).

Ketiga nama tersebut **tidak** didefinisikan pada `RolePermissionSeeder.php` dan tidak akan dibuat oleh seeder.

---

## 3. Perbandingan Role: Lokal vs Production

- **Kondisi Lokal (Terverifikasi di Database Lokal pada Audit Sebelumnya):**
  - Tabel `roles` memiliki tepat 9 role resmi di atas.
  - Role deprecated `Travel Vendor` sudah tidak ada.
  - Permission deprecated (`travel.vendor-portal`, `travel.vendor-quotation-submit`, `travel.vendor-ticket-upload`) berjumlah `0`.
  - `System Administrator` memiliki permission `notification-setting.view` dan `notification-setting.manage`.
- **Kondisi Production (Perlu Verifikasi via SQL `SELECT` Bagian 8):**
  - Gejala yang dilaporkan di production:
    1. Menu `Notification Settings` tidak muncul pada `System Administrator`.
    2. Role `HR/GA Site` dan `GA HO` kemungkinan belum ada di tabel `roles` production jika `RolePermissionSeeder` belum dijalankan setelah penambahan fitur travel management / notification settings.
    3. Kemungkinan masih ada role deprecated `Travel Vendor` atau custom role lama di tabel `roles` production.

---

## 4. Klarifikasi Perbedaan Nama Role (`HRD Site`, `HR GA`, `HR/GA Site`, `GA HO`, `HRD`)

Hasil pencarian `Select-String` di seluruh `app/**/*.php`, `routes/*.php`, `resources/views/**/*.blade.php`, dan `database/seeders/*.php` membuktikan:

| Nama yang Dicari | Ada di Source Code? | Penjelasan Teknis |
|---|---|---|
| `HRD Site` | **Tidak Ada** | Bukan nama role resmi di EIMS. Kemungkinan penyebutan informal untuk role **`HR/GA Site`**. |
| `HR GA` / `HRD GA` | **Tidak Ada** | Bukan nama role resmi di EIMS. Fungsi HR/GA di EIMS dibagi menjadi **`HRD`** (antrean travel & booking HO), **`GA HO`** (RFP & invoice travel HO), dan **`HR/GA Site`** (permintaan travel site). |
| `HR/GA Site` | **Ada (Resmi)** | Didefinisikan di `RolePermissionSeeder.php`, dicek di `app.blade.php` (`$isSite = $user->hasRole('HR/GA Site')`). |
| `GA HO` | **Ada (Resmi)** | Didefinisikan di `RolePermissionSeeder.php`, dicek di `app.blade.php` (`$isGaHo = $user->hasRole('GA HO')`). |
| `HRD` | **Ada (Resmi)** | Didefinisikan di `RolePermissionSeeder.php`, dicek di `app.blade.php` (`$isHrd`), `TravelRequestPolicy::viewAny()`, dan `TravelBookingPolicy::viewAny()`. |

**Kesimpulan:** Jangan membuat role baru bernama `HRD Site` atau `HR GA` karena tidak dikenali oleh middleware, policy, maupun sidebar EIMS. Gunakan role resmi `HR/GA Site`, `GA HO`, dan `HRD`.

---

## 5. Audit Menu & Akses `Notification Settings`

### A. Sidebar (`resources/views/layouts/app.blade.php`)
- Baris 1655: Blok menu System Administration hanya dirender jika:
  ```blade
  @if(auth()->user()->hasRole('System Administrator'))
  ```
- Baris 1689: Link menu **Notification Settings** (`route('admin.notification-settings.index')`) hanya dirender jika user memiliki permission:
  ```blade
  @can('notification-setting.view')
  ```

### B. Route & Middleware (`routes/web.php`)
- Baris 398–405: Seluruh route `admin/notification-settings` berada di dalam grup:
  - `Route::middleware('role:System Administrator')`
  - Endpoint read (`index`, `show`) dilindungi `middleware('permission:notification-setting.view')`
  - Endpoint mutasi (`update`, `toggle`, `test`, dll.) dilindungi `middleware('permission:notification-setting.manage')`

### C. Controller (`app/Http/Controllers/Admin/NotificationSettingController.php`)
- `index()` (baris 27) dan `show()` (baris 93) memanggil `$this->authorizeAdmin($request, 'notification-setting.view')`.
- Method mutasi (baris 151–354) memanggil `$this->authorizeAdmin($request, 'notification-setting.manage')`.
- `authorizeAdmin()` (baris 366–370) memvalidasi:
  ```php
  $user !== null && $user->hasRole('System Administrator') && $user->can($permission)
  ```

### D. Seeder (`database/seeders/RolePermissionSeeder.php`)
- Baris 109–112 mendefinisikan permission:
  - `notification-setting.view`
  - `notification-setting.manage`
  - `system-activity-log.view`
- Baris 154–171 mendefinisikan `$travelOperationalPermissions` (ketiga permission di atas **tidak** termasuk di dalamnya).
- Baris 174 memberikan seluruh `$permissions` selain `$travelOperationalPermissions` kepada `System Administrator`.

### E. Penyebab Menu Tidak Tampil di Production
1. Migration notification settings (`2026_11_26_000026`, `2026_12_01_000028`, `2026_12_01_000029`) memang sudah berstatus `Ran`, tetapi migration tersebut hanya membuat/mengubah tabel konfigurasi notifikasi, **bukan** mengisi tabel Spatie `permissions` / `role_has_permissions`.
2. Karena `RolePermissionSeeder` belum dijalankan di production (atau `spatie.permission.cache` belum di-clear), `System Administrator` di production belum memiliki `notification-setting.view` sehingga `@can('notification-setting.view')` bernilai `false`.

---

## 6. Audit Permission per Role (`RolePermissionSeeder.php`)

Berikut matriks lengkap permission resmi per role pada commit `c2f6f03` yang menjadi acuan pembanding terhadap database production:

| Role | Daftar Permission Resmi di `RolePermissionSeeder.php` |
|---|---|
| **System Administrator** | Seluruh permission di `$permissions` **kecuali** 16 `$travelOperationalPermissions` (`travel.view-queue`, `travel.site-request`, `travel.select-quotation`, `travel.manage`, `travel.inquiry`, `travel.review-quotation`, `travel.final-booking`, `travel.verify-ticket`, `travel.rfp-view`, `travel.rfp-create`, `travel.rfp-manage`, `travel.rfp-monitor`, `travel.rfp-mark-paid`, `travel.finance-dashboard-view`, `travel.vendor-payment-report-view`, `travel.vendor-outstanding-report-view`). Termasuk `notification-setting.view`, `notification-setting.manage`, `system-activity-log.view`. |
| **Employee** (12) | `dashboard.view`, `employee.view-own`, `employee.update-own`, `spd.view-own`, `spd-report.view-own`, `spd-report.create`, `ca.view-own`, `ca.create`, `rfp.view-own`, `rfp.create`, `leave.view-own`, `leave.create` |
| **Employee Approval** (10) | `dashboard.view`, `employee.view-any`, `spd.view-own`, `spd.approve`, `spd-report.view-approval`, `spd-report.approve`, `spd-report.reject`, `ca.approve`, `rfp.approve`, `leave.approve` |
| **Finance** (17) | `dashboard.view`, `employee.view-own`, `employee.update-own`, `spd.view-own`, `ca.view-own`, `ca.approve`, `rfp.view-own`, `rfp.approve`, `report.view`, `report.export`, `travel.rfp-view`, `travel.rfp-monitor`, `travel.rfp-mark-paid`, `travel.vendor-credit-limit-view`, `travel.finance-dashboard-view`, `travel.vendor-payment-report-view`, `travel.vendor-outstanding-report-view` |
| **HRD** (21) | `dashboard.view`, `employee.view-any`, `employee.create`, `employee.update-any`, `employee.delete`, `spd.view-any`, `spd.create`, `spd.delete`, `spd-report.view-any`, `leave.view-any`, `report.view`, `report.export`, `travel.view-queue`, `travel.manage`, `travel.inquiry`, `travel.review-quotation`, `travel.final-booking`, `travel.verify-ticket`, `travel.site-request`, `travel.select-quotation`, `travel.vendor-credit-limit-view` |
| **GA HO** (7) | `dashboard.view`, `employee.view-own`, `spd.view-own`, `travel.rfp-view`, `travel.rfp-create`, `travel.rfp-manage`, `travel.vendor-credit-limit-view` |
| **Document Control** (6) | `dashboard.view`, `employee.view-any`, `rfp.view-own`, `rfp.approve`, `report.view`, `report.export` |
| **Board of Director** (5) | `dashboard.view`, `employee.view-any`, `report.view`, `report.export`, `travel.finance-dashboard-view` |
| **HR/GA Site** (5) | `dashboard.view`, `spd.view-own`, `travel.view-queue`, `travel.site-request`, `travel.select-quotation` |

---

## 7. Analisis Dampak Menjalankan `RolePermissionSeeder`

Mekanisme `RolePermissionSeeder::run()` pada `database/seeders/RolePermissionSeeder.php`:

1. **Permission baru dibuat secara idempoten:** Menggunakan `Permission::firstOrCreate(['name' => ..., 'guard_name' => 'web'])`. Permission lama di tabel `permissions` (selain 3 permission deprecated) tidak dihapus dari tabel `permissions`.
2. **Role baru dibuat secara idempoten:** Menggunakan `Role::firstOrCreate(['name' => ..., 'guard_name' => 'web'])` untuk 9 role resmi. Jika `HR/GA Site` atau `GA HO` belum ada di production, keduanya akan dibuat.
3. **Pembersihan role & permission deprecated (baris 315–318):**
   - `Role::where('name', 'Travel Vendor')->delete();`
   - `Permission::whereIn('name', ['travel.vendor-portal', 'travel.vendor-quotation-submit', 'travel.vendor-ticket-upload'])->delete();`
   - *Risiko:* Jika di production masih ada user yang memegang role `Travel Vendor`, relasinya di `model_has_roles` akan ikut terhapus saat role tersebut dihapus. Cek Query #6 di Bagian 8 sebelum menjalankan seeder.
4. **Sinkronisasi via `syncPermissions()` (baris 322–330):**
   - Untuk 9 role resmi, `$role->syncPermissions($permissionNames)` akan **menambahkan** permission yang belum ada (termasuk `notification-setting.view` dan `notification-setting.manage` ke `System Administrator`) dan **melepas (`detach`)** permission apa pun yang saat ini menempel pada salah satu dari 9 role tersebut jika tidak tercantum di `$rolePermissions`.
   - Custom role di luar 9 role resmi (dan di luar `Travel Vendor`) **tidak** disentuh oleh seeder, namun sebaiknya tetap diaudit dengan Query #7.
5. **Data User (`users` & `model_has_roles`):**
   - Seeder **tidak** mengubah, menambah, atau menghapus baris di tabel `users`, dan tidak mengubah assignment role milik user untuk 9 role resmi.
6. **Permission Cache:**
   - Spatie menggunakan cache key `spatie.permission.cache` (`config/permission.php`, durasi 24 jam). `syncPermissions()` memanggil forget cache secara internal, namun di production disarankan tetap menjalankan `php artisan permission:cache-reset` setelah seeder.

---

## 8. SQL `SELECT` Aman (READ-ONLY) untuk MariaDB Production

Jalankan seluruh query berikut di MariaDB production (tidak ada `INSERT`, `UPDATE`, `DELETE`, `ALTER`, atau `DROP`):

```sql
-- 1. Semua role yang saat ini ada di database production
SELECT id, name, guard_name, created_at, updated_at
FROM roles
ORDER BY id;

-- 2. Semua permission yang saat ini terdaftar di database production
SELECT id, name, guard_name, created_at
FROM permissions
ORDER BY name;

-- 3. Semua user beserta role yang dimiliki (catatan: tabel users memakai username & relasi employee_id)
SELECT
    u.id AS user_id,
    u.username,
    e.nik,
    e.name AS employee_name,
    u.is_active,
    GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS assigned_roles
FROM users u
LEFT JOIN employees e ON e.id = u.employee_id
LEFT JOIN model_has_roles mhr
    ON mhr.model_id = u.id
    AND mhr.model_type = 'App\\Models\\User'
LEFT JOIN roles r ON r.id = mhr.role_id
GROUP BY u.id, u.username, e.nik, e.name, u.is_active
ORDER BY u.id;

-- 4. Cek khusus permission Notification Settings pada System Administrator
SELECT
    r.name AS role_name,
    p.name AS permission_name
FROM roles r
LEFT JOIN role_has_permissions rhp ON rhp.role_id = r.id
LEFT JOIN permissions p ON p.id = rhp.permission_id
WHERE r.name = 'System Administrator'
  AND (p.name LIKE 'notification-setting.%' OR p.name = 'system-activity-log.view' OR p.name IS NULL);

-- 5. Seluruh relasi role_has_permissions untuk 9 role resmi
SELECT
    r.name AS role_name,
    COUNT(p.id) AS total_permissions,
    GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ', ') AS permissions
FROM roles r
LEFT JOIN role_has_permissions rhp ON rhp.role_id = r.id
LEFT JOIN permissions p ON p.id = rhp.permission_id
WHERE r.name IN (
    'System Administrator', 'Employee', 'Employee Approval',
    'Finance', 'HRD', 'Document Control',
    'Board of Director', 'HR/GA Site', 'GA HO'
)
GROUP BY r.id, r.name
ORDER BY r.name;

-- 6. Cek role deprecated 'Travel Vendor', user yang masih memakainya, dan 3 permission deprecated
SELECT
    r.id AS role_id,
    r.name AS role_name,
    COUNT(mhr.model_id) AS assigned_users
FROM roles r
LEFT JOIN model_has_roles mhr
    ON mhr.role_id = r.id
    AND mhr.model_type = 'App\\Models\\User'
WHERE r.name = 'Travel Vendor'
GROUP BY r.id, r.name;

SELECT id, name, guard_name
FROM permissions
WHERE name IN (
    'travel.vendor-portal',
    'travel.vendor-quotation-submit',
    'travel.vendor-ticket-upload'
);

-- 7. Cek custom role atau legacy role di luar 9 role resmi + dampak user
SELECT
    r.id AS role_id,
    r.name AS role_name,
    COUNT(mhr.model_id) AS assigned_users
FROM roles r
LEFT JOIN model_has_roles mhr
    ON mhr.role_id = r.id
    AND mhr.model_type = 'App\\Models\\User'
WHERE r.name NOT IN (
    'System Administrator', 'Employee', 'Employee Approval',
    'Finance', 'HRD', 'Document Control',
    'Board of Director', 'HR/GA Site', 'GA HO'
)
GROUP BY r.id, r.name
ORDER BY r.name;

-- 8. Cek role resmi yang belum ada di tabel roles production
SELECT expected.role_name AS missing_official_role
FROM (
    SELECT 'System Administrator' AS role_name
    UNION ALL SELECT 'Employee'
    UNION ALL SELECT 'Employee Approval'
    UNION ALL SELECT 'Finance'
    UNION ALL SELECT 'HRD'
    UNION ALL SELECT 'Document Control'
    UNION ALL SELECT 'Board of Director'
    UNION ALL SELECT 'HR/GA Site'
    UNION ALL SELECT 'GA HO'
) AS expected
LEFT JOIN roles r ON r.name = expected.role_name
WHERE r.id IS NULL;
```

---

## 9. Rencana Tindak Lanjut yang Paling Aman (Menunggu Persetujuan User)

1. **Jalankan Query READ-ONLY (Bagian 8)** di MariaDB production dan simpan/kirim outputnya untuk memastikan:
   - Apakah ada permission tambahan manual pada 9 role resmi yang berisiko terlepas oleh `syncPermissions()`.
   - Apakah masih ada user aktif yang memegang role deprecated `Travel Vendor` atau custom/legacy role (`Super Admin`, `Admin`, `Management`).
2. **Setelah hasil query diverifikasi aman** (dan backup database production dipastikan tersedia):
   - Jalankan sinkronisasi terarah hanya untuk `RolePermissionSeeder` (bukan full `db:seed` jika tidak diperlukan, meskipun `DatabaseSeeder` saat ini hanya memanggil `RolePermissionSeeder`):
     ```bash
     php artisan db:seed --class=RolePermissionSeeder --force
     php artisan permission:cache-reset
     ```
3. **Verifikasi Pasca-Sinkronisasi di Production:**
   - Login sebagai `System Administrator` dan pastikan menu **Notification Settings** muncul serta dapat diakses.
   - Buka halaman **Users & Roles** (`/users`) dan pastikan 9 role resmi (termasuk `HR/GA Site`, `GA HO`, `HRD`) tersedia untuk di-assign ke user terkait sesuai struktur organisasi.
   - Pastikan user `HRD` dapat mengakses `/travel/requests` dan `/travel/bookings` tanpa HTTP 403.
