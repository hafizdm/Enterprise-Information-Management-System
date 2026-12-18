# LAPORAN INVESTIGASI TEKNIS & PEMETAAN — PHASE 6.1.2 (READ-ONLY)
## System Activity Log & Centralized Notification Management

**Proyek:** EIMS – PT Rapid Infrastruktur Indonesia  
**Fase:** Phase 6.1.2 – Read-only Investigation & Technical Mapping  
**Mode:** **READ-ONLY INVESTIGATION ONLY** *(tidak ada perubahan kode, migrasi, seeder, `.env`, atau database)*  
**Tanggal:** 1 Desember 2026

---

## 1. Executive Summary

### Verified Findings
- **System Administration (`System`)** sudah ada di sidebar (`resources/views/layouts/app.blade.php` L1376–1424) khusus role `System Administrator`, berisi menu `Users & Roles` (`route('users.index')`) dan placeholder `Audit Log` (`href="#"`, bertanda `FUTURE`).
- **Notification Settings** saat ini berdiri sebagai section sidebar terpisah (`Notification Setting -> Travel Management`, L1320–1368) dengan permission `notification-setting.view` dan `notification-setting.manage`, yang dimiliki oleh **`System Administrator` dan `Finance`** (`database/seeders/RolePermissionSeeder.php` L173, L240–242).
- **Delivery Log** saat ini berada di submenu `Notification Setting -> Travel Management -> Delivery Log` (`TravelNotificationDeliveryLogController`) dan mengizinkan akses bagi user dengan `notification-setting.view` **atau** Gate `viewVendorOutstandingReport` pada `TravelRfp::class` (L153–161).
- **Belum ada mekanisme System Activity Log terpusat** (tidak ada paket seperti `spatie/laravel-activitylog` di `composer.json`, tidak ada tabel `system_activity_logs` atau `notification_setting_audit_logs`, dan tidak ada listener login/logout/failed login di `AuthController`).

### Recommendations
- Pindahkan & pusatkan **Notification Settings** ke bawah **System Administration** khusus `System Administrator` dengan arsitektur generik lintas modul.
- Kembangkan menu placeholder `Audit Log` menjadi **System Administration → System Activity Log** (khusus `System Administrator`) yang didukung tabel baru `system_activity_logs`, serta tambahkan `notification_setting_audit_logs` untuk audit perubahan konfigurasi notifikasi.
- Pertahankan `notification_delivery_logs` sebagai log teknis pengiriman email (tanpa duplikasi tabel dan tanpa menghapus histori lama), lalu tampilkan aktivitas ringkasnya di **System Activity Log** dengan tautan/drill-down ke detail teknis Delivery Log.

---

## 2. Repository Baseline

### Verified Findings
- **Branch aktif:** `main`
- **HEAD Commit:** `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`
- **Status Working Tree (`git status --short`):** **198** entri lokal (gabungan file termodifikasi dan untracked dari fase-fase sebelumnya hingga Phase 6.1.1, seluruhnya dipertahankan utuh).
- **Framework & Dependensi (`composer.json`):** PHP `^8.3`, Laravel `^13.17`, `spatie/laravel-permission` `^8.3`, `barryvdh/laravel-dompdf` `^3.1`, `symfony/microsoft-graph-mailer` `^8.1`. Tidak terdapat package activity/audit log eksternal.

---

## 3. Existing System Administration Architecture

### Verified Findings
- **Sidebar Navigation (`resources/views/layouts/app.blade.php` L1371–1424):**
  - Section `System` dibungkus `@if(auth()->user()->hasRole('System Administrator'))`.
  - Item aktif: `Users & Roles` (`@can('user.view')` -> `route('users.index')`).
  - Item placeholder: `Audit Log` (`href="#" class="nav-link text-muted"`, komentar `FUTURE`).
- **Nama Role Sebenarnya (`database/seeders/RolePermissionSeeder.php` L127–137):**
  - `'System Administrator'` (bukan `Super Admin` atau `Admin`, meskipun beberapa Policy lama seperti `TravelRfpPolicy` juga mengecek fallback `['System Administrator', 'Super Admin', 'Admin', 'Management']`).
- **Routes & Controller (`routes/web.php` L170–177, L249; `app/Http/Controllers/Admin/UserController.php`):**
  - Master Data (`divisions`, `positions`, `projects`, `cost-levels`) dibungkus `Route::middleware('role:System Administrator')`.
  - `Route::resource('users', UserController::class)` berada di dalam grup `auth` dan menggunakan `Gate::authorize(..., User::class)` (`UserPolicy`).
  - Tidak ditemukan controller khusus `RoleController` atau `PermissionController`; pengelolaan role user dilakukan melalui `UserController` menggunakan `Spatie\Permission\Models\Role`.

### Technical Assessment
- Struktur sidebar `System` sudah siap menerima dua menu baru (`Notification Settings` dan `System Activity Log` menggantikan placeholder `Audit Log`) di bawah guard `System Administrator`.

---

## 4. Existing Notification Settings Architecture

### Verified Findings
1. **Akses & Routes (`routes/web.php` L395–422):**
   - Prefix `notification-settings/travel/...` (`notification-settings.travel.*`):
     - `recipients.index` (`GET`, `permission:notification-setting.view`)
     - `recipients.store`, `recipients.update`, `recipients.toggle` (`POST/PUT/PATCH`, `permission:notification-setting.manage`)
     - `schedule.update`, `schedule.toggle` (`PUT/PATCH`, `permission:notification-setting.manage`)
   - Link akses di UI muncul pada sidebar (`app.blade.php` L1320–1368) dan modal Send Email pada `resources/views/travel/finance/reports/vendor_outstandings.blade.php` L617–623 & L726–730 (dibungkus `@can('notification-setting.view')`).
2. **Dukungan Multi-Modul:**
   - **Database & Service (`NotificationSetting`, `NotificationSettingService`):** Sudah mendukung kolom `module`, `notification_type`, `channel` dengan unique `(module, notification_type, channel)`.
   - **Controller & UI (`TravelNotificationSettingController`, `recipients.blade.php`):** Masih terkunci pada `MODULE_TRAVEL` + `TYPE_OUTSTANDING_REPORT` melalui `assertBelongsToTravelSetting()` (L224–233).
3. **Toggle `notification_settings.is_active`:**
   - `NotificationSettingService::setSettingActive()` (L142–157) tersedia, tetapi **belum ada route maupun tombol UI** untuk mengubah `notification_settings.is_active` (UI baru menyediakan toggle `recipient->is_active` dan `schedule->is_active`).
4. **Pengelolaan Recipient TO/CC & Schedule:**
   - Recipient TO/CC dikelola lewat `NotificationSettingService` (`addRecipient`, `updateRecipient`, `toggleRecipientActive`, `resolveRecipients`) dengan deduplikasi case-insensitive dan snapshot immutable.
   - Schedule dikelola lewat `NotificationScheduleCalculator` (`weekly`, `biweekly` anchor 14 hari, `monthly` tanggal/ordinal, timezone `Asia/Jakarta`) dan dieksekusi oleh `DispatchScheduledVendorOutstandingReportsCommand` (`routes/console.php` `everyMinute()`).
5. **Relasi ke Delivery Log & Route Lama:**
   - `NotificationDeliveryLog` berelasi `belongsTo(NotificationSetting)` (`notification_setting_id`).
   - Route lama `notification-settings.travel.*` direferensikan oleh `app.blade.php`, `vendor_outstandings.blade.php`, `recipients.blade.php`, `delivery_logs.blade.php`, serta test (`TravelNotificationSettingWebTest`, `VendorOutstandingManualSendAndLogUiTest`).

---

## 5. Existing Delivery Log Architecture

### Verified Findings
- **Tabel & Model:** `notification_delivery_logs` (`App\Models\Notification\NotificationDeliveryLog`).
- **Controller & Views:** `App\Http\Controllers\Notification\TravelNotificationDeliveryLogController` (`index`, `show`) dengan view `resources/views/notification_settings/travel/delivery_logs.blade.php` dan `delivery_log_show.blade.php`.
- **Routes (`routes/web.php` L398–401):** `notification-settings/travel/delivery-logs` dan `/{deliveryLog}` **tidak** memakai middleware `permission:notification-setting.view` di route, melainkan memanggil `$this->authorizeDeliveryLogAccess($request->user())` di controller.
- **Authorization & Gate (`TravelNotificationDeliveryLogController.php` L153–161):**
  - Mengizinkan user jika `$user->can('notification-setting.view') || Gate::forUser($user)->allows('viewVendorOutstandingReport', TravelRfp::class)`.
  - Akibatnya, `Finance` (yang memegang `travel.vendor-outstanding-report-view` dan `notification-setting.view`) dapat mengakses Delivery Log, sedangkan `TravelRfpPolicy::viewVendorOutstandingReport()` (`app/Policies/Travel/TravelRfpPolicy.php` L224–239) secara terpisah mengatur akses ke laporan Vendor Outstanding Report itu sendiri.
- **Status & Trigger Type Resmi (`NotificationDeliveryLog` L16–20, migrasi L113 & L125):**
  - `status` enum: `queued`, `processing`, `accepted_by_graph`, `skipped`, `failed`.
  - `trigger_type` enum: `manual`, `scheduled`.
  - Pencatatan dilakukan oleh `VendorOutstandingReportDeliveryService` (`createDeliveryRequest()`, `processDeliveryLog()`) dan `DispatchScheduledVendorOutstandingReportsCommand`, dengan redaksi token/secret via `sanitizeErrorMessage()`.

### Technical Assessment
- Memisahkan akses Delivery Log dari `viewVendorOutstandingReport` sangat aman: akses `Vendor Outstanding Report` (index, export Excel/PDF, manual `sendEmail`) tetap dikontrol oleh `TravelRfpPolicy::viewVendorOutstandingReport` untuk `Finance`, sedangkan UI audit Delivery Log dipindahkan ke **System Administration → System Activity Log** khusus `System Administrator`.

---

## 6. Existing Activity/Audit Logging Mechanism

### Verified Findings
Hasil penelusuran di `app/`, `database/migrations/`, `app/Observers/`, `app/Providers/AppServiceProvider.php`, dan `app/Http/Controllers/AuthController.php`:
1. **Tidak ada Activity Log / Audit Log terpusat** di database maupun package composer.
2. **File Logging (`Log::info/warning/error`):** Hanya digunakan secara sporadis di 8 file (terutama modul Travel & Graph Mail) ke `storage/logs/laravel.log`, bukan audit trail terstruktur yang dapat dicari di UI.
3. **Domain History Tables Khusus Travel:** Ditemukan 3 model histori parsial (`TravelRfpStatusHistory`, `VendorActiveHistory`, `VendorCreditLimitHistory`) yang hanya mencatat perubahan domain spesifik tersebut.
4. **Observer (`App\Observers\SpdObserver`):** Terdaftar di `AppServiceProvider.php` L52, namun **hanya** men-dispatch `SyncApprovedSpdToTravelJob` saat `Spd` berstatus `approved`, bukan mencatat audit log.
5. **Authentication (`AuthController.php`):** Login/logout/changePassword memakai `Auth::attempt` dan `RateLimiter`, **tanpa** mencatat event audit login/logout/failed login ke database.

---

## 7. Database Schema & Relationships

### Verified Findings (`2026_11_26_000026_create_notification_settings_tables.php`)
- **`notification_settings`:** PK `id`; Unique `(module, notification_type, channel)`; Index `(module, is_active)`; FK `created_by`, `updated_by` -> `users.id` (`nullOnDelete`); `is_active` boolean.
- **`notification_recipients`:** PK `id`; FK `notification_setting_id` -> `notification_settings.id` (`cascadeOnDelete`), `user_id` -> `users.id` (`nullOnDelete`), `employee_id` -> `employees.id` (`nullOnDelete`); Unique `(notification_setting_id, email, recipient_type)`; Index `(notification_setting_id, is_active, recipient_type)`.
- **`notification_schedules`:** PK `id`; FK `notification_setting_id` **UNIQUE** (`uk_nsched_setting_id`, `cascadeOnDelete`); enum `frequency_type` (`weekly`, `biweekly`, `monthly`), `monthly_type` (`day_of_month`, `day_pattern`), `monthly_week_ordinal` (`first`..`last`); Index `(is_active, next_run_at)`; nullable `day_of_week`, `anchor_date`, `day_of_month`, `monthly_week_ordinal`, `monthly_day_of_week`, `last_run_at`, `next_run_at`.
- **`notification_delivery_logs`:** PK `id`; FK `notification_setting_id` (`nullOnDelete`), `triggered_by` -> `users.id` (`nullOnDelete`); Unique `delivery_request_key`; enum `trigger_type` (`manual`, `scheduled`), `status` (`queued`, `processing`, `accepted_by_graph`, `skipped`, `failed`); JSON `recipients_to_snapshot`, `recipients_cc_snapshot`, `attachment_meta`; Index `(module, notification_type, created_at)`, `status`, `created_at`.
- **`notification_setting_audit_logs` & `system_activity_logs`:** **BELUM ADA** di database.
- **Users, Roles, Permissions:** `users` + Spatie tables (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`).

### Technical Assessment
- **Tabel `system_activity_logs` baru DIPERLUKAN** karena tabel histori yang ada bersifat terfragmentasi pada 3 sub-domain Travel saja, sedangkan `notification_delivery_logs` dirancang khusus untuk payload teknis Graph & snapshot penerima.
- **Tabel `notification_setting_audit_logs` baru DIPERLUKAN** untuk menyimpan *before/after diff* perubahan konfigurasi notifikasi secara terstruktur.

---

## 8. Authorization & Permission Mapping

### Verified Findings
| Role | `notification-setting.view` | `notification-setting.manage` | `travel.vendor-outstanding-report-view` | `user.view` |
|---|---|---|---|---|
| `System Administrator` | Ya | Ya | Tidak (kecuali diberi eksplisit) | Ya |
| `Finance` | **Ya** *(saat ini)* | **Ya** *(saat ini)* | Ya | Tidak |
| `Board of Director`, `HRD`, `GA HO`, `HR/GA Site`, `Employee`, `Employee Approval`, `Document Control` | Tidak | Tidak | Tidak | Tidak |

### Recommendations
- Cabut `notification-setting.view` dan `notification-setting.manage` dari `Finance` pada `RolePermissionSeeder` sehingga hanya dimiliki `System Administrator` (atau gunakan middleware `role:System Administrator` + permission).
- Tambahkan permission baru `system-activity-log.view` khusus `System Administrator`.
- Hapus fallback `Gate::forUser($user)->allows('viewVendorOutstandingReport', TravelRfp::class)` dari controller Delivery Log/Activity Log, sambil tetap mempertahankan `TravelRfpPolicy::viewVendorOutstandingReport` untuk halaman & aksi manual send Vendor Outstanding Report milik `Finance`.

---

## 9. Security & Sensitive Data Assessment

### Verified Findings
- `VendorOutstandingReportDeliveryService::sanitizeErrorMessage()` sudah menyensor `Bearer` token, JWT (`eyJ...`), dan `client_secret`/`client_id` menjadi `[REDACTED]`.
- `User` dan `AuthController` menangani `password`, `remember_token`, session, dan CSRF token.

### Recommendations untuk `SystemActivityLogger`
- **Field Wajib Dicatat:** `user_id`, `username`, `role_name`, `module`, `feature`, `action`, `entity_type`, `entity_id`, `status` (`success`/`failed`/`warning`), `ip_address`, `user_agent`, `before_data` (JSON), `after_data` (JSON), `correlation_id` (UUID/request ID), `created_at`.
- **Daftar Field Terlarang (Wajib di-strip / `[REDACTED]` sebelum disimpan):**
  `password`, `password_confirmation`, `current_password`, `remember_token`, `_token`, `access_token`, `refresh_token`, `id_token`, `client_secret`, `api_key`, `secret`, `authorization`, `cookie`, `set-cookie`, `otp`, `pin`.
- **Pencegahan Kebocoran:** Sanitasi rekursif pada payload `before_data`/`after_data` dan error message sebelum insert ke DB; batasi ukuran JSON payload; jadikan `system_activity_logs` *append-only* (tanpa endpoint edit/delete di UI).

---

## 10. Activity Coverage Matrix

| Kategori / Modul | Contoh Aktivitas Target | Status Saat Ini | Keterangan Bukti Aktual |
|---|---|---|---|
| **Authentication** | Login, logout, failed login, change password | **Belum Tersedia** | `AuthController` belum mencatat event ke DB. |
| **Travel** | Travel Order, SPD, Travel Project | **Parsial** | Hanya ada `SpdObserver` (untuk sync ke Travel, bukan log) & `TravelRfpStatusHistory`/`VendorCreditLimitHistory`/`VendorActiveHistory`. |
| **Finance** | RFP, Invoice, Payment | **Parsial** | Ada `TravelRfpStatusHistory`, namun belum ada audit log lintas aksi Finance ke pusat. |
| **HR** | Leave Request dan aktivitas HR | **Belum Tersedia** | `LeaveRequestController` belum mencatat ke tabel activity log. |
| **Notification** | Notification delivery | **Tersedia (Teknis)** | Tercatat lengkap pada `notification_delivery_logs`, belum tersambung ke `system_activity_logs`. |
| **Approval** | Approve, reject, return | **Belum Tersedia** | Belum ada pencatatan terpusat (hanya kolom timestamp/status pada masing-masing tabel transaksi). |
| **Form** | Submit, update, cancel | **Belum Tersedia** | Belum ada audit trail umum form submission. |
| **Master Data** | Create, update, delete (Vendor, Division, dll.) | **Parsial** | Hanya `VendorActiveHistory` untuk aktif/nonaktif vendor; Division/Position/Project/CostLevel belum tercatat. |
| **User Management** | User, role, permission changes | **Belum Tersedia** | `UserController` belum mencatat perubahan user/role ke tabel audit. |
| **System Administration** | Configuration changes | **Belum Tersedia** | `notification_settings` baru menyimpan `created_by`/`updated_by` terakhir tanpa before/after diff. |

---

## 11. Gap Analysis

1. **Akses Terlalu Terbuka:** `Finance` masih memegang `notification-setting.view/manage` dan akses Delivery Log via `viewVendorOutstandingReport`.
2. **UI Notification Settings Belum Terpusat:** Masih berada di sidebar `Notification Setting -> Travel Management` dan terkunci pada satu modul/tipe; master `notification_settings.is_active` belum bisa di-toggle dari UI.
3. **Ketiadaan Audit Pusat & Audit Konfigurasi:** Belum ada `system_activity_logs` maupun `notification_setting_audit_logs`.
4. **Ketiadaan Event/Listener Autentikasi & User Management:** Login, failed login, logout, dan perubahan role user belum tercatat.
5. **Keterpisahan Delivery Log:** Delivery Log masih terikat pada namespace UI `notification-settings/travel/delivery-logs`.

---

## 12. Recommended Target Architecture

```text
Sidebar: System Administration (System Administrator only)
├── Users & Roles                -> route('users.index')
├── Notification Settings        -> route('admin.notification-settings.index')  [lintas modul + master toggle]
└── System Activity Log          -> route('admin.activity-logs.index')          [pengganti placeholder Audit Log]
    ├── Tab/Filter: All EIMS Activities (system_activity_logs)
    ├── Tab/Filter: Notification Delivery Logs (notification_delivery_logs + drill-down detail)
    └── Tab/Filter: Configuration Audit Trail (notification_setting_audit_logs)
```

- **Pemisahan 3 Tabel Pencatatan:**
  1. `system_activity_logs`: seluruh aktivitas umum EIMS (Auth, User Management, Travel, Finance, HR, Master Data, Approval, serta ringkasan event notifikasi via `correlation_id`/`reference_id`).
  2. `notification_delivery_logs`: tetap menjadi sumber kebenaran detail teknis pengiriman email Graph (snapshot TO/CC, `graph_message_id`, `internet_message_id`, `attempts`, PDF meta). Histori lama tetap 100% utuh.
  3. `notification_setting_audit_logs`: mencatat perubahan konfigurasi notifikasi (`before_data`, `after_data`, aktor, timestamp).

---

## 13. Files Expected to Change During Implementation

**Perubahan File Existing:**
- `resources/views/layouts/app.blade.php` (pindahkan Notification Settings & ganti placeholder Audit Log ke System Activity Log di bawah section `System`, hapus section `Notification Setting` terpisah).
- `routes/web.php` (tambah route `admin/notification-settings/*` & `admin/activity-logs/*` di bawah `role:System Administrator`; tentukan strategi redirect/deprecation untuk route lama `notification-settings/travel/*`).
- `database/seeders/RolePermissionSeeder.php` (cabut `notification-setting.*` dari `Finance`, tambah `system-activity-log.view` untuk `System Administrator`).
- `app/Http/Controllers/Notification/TravelNotificationSettingController.php` & `TravelNotificationDeliveryLogController.php` (perketat otorisasi ke `System Administrator`, atau arahkan ke controller terpusat baru).
- `resources/views/travel/finance/reports/vendor_outstandings.blade.php` (pastikan modal Send Email tetap bekerja mulus bagi Finance tanpa link ke setting admin).
- `app/Http/Controllers/AuthController.php` & `app/Http/Controllers/Admin/UserController.php` (catat aktivitas Auth & User/Role changes ke `SystemActivityLogger`).
- `app/Services/Notification/NotificationSettingService.php` & `VendorOutstandingReportDeliveryService.php` (catat perubahan konfigurasi ke `notification_setting_audit_logs` dan event delivery ke `system_activity_logs`).
- Test existing yang menguji akses `Finance` ke `notification-settings` & `delivery-logs`: `TravelNotificationSettingWebTest.php` dan `VendorOutstandingManualSendAndLogUiTest.php`.

**Penambahan File Baru (Perkiraan):**
- Migrations: `create_system_activity_logs_table`, `create_notification_setting_audit_logs_table`.
- Models: `SystemActivityLog`, `NotificationSettingAuditLog`.
- Services: `SystemActivityLogger` (dengan recursive sensitive-data sanitizer), `NotificationAuditService`.
- Controllers & Views: `Admin\NotificationSettingController`, `Admin\SystemActivityLogController`, serta Blade views terpusat di `resources/views/admin/notification_settings/` dan `resources/views/admin/activity_logs/`.

---

## 14. Migration Requirements (Proposal Only)

1. **`system_activity_logs`:**
   - `id`, `user_id` (nullable FK `users` `nullOnDelete`), `username` (nullable), `role_name` (nullable), `module` (index), `feature`, `action` (index), `entity_type` (nullable), `entity_id` (nullable), `status` (`success`/`failed`/`warning`), `description` (nullable), `ip_address` (nullable, 45), `user_agent` (nullable), `before_data` (json nullable), `after_data` (json nullable), `correlation_id` (nullable, index), `created_at` (index).
   - Composite index: `(module, action, created_at)`, `(entity_type, entity_id)`.
2. **`notification_setting_audit_logs`:**
   - `id`, `notification_setting_id` (nullable FK `nullOnDelete`), `actor_id` (nullable FK `users` `nullOnDelete`), `target_type` (`setting`/`recipient`/`schedule`), `target_id`, `action` (`created`/`updated`/`toggled`), `before_data` (json nullable), `after_data` (json nullable), `ip_address` (nullable), `created_at` (index).

---

## 15. Testing Strategy

- **Unit Test:** `SystemActivityLogger` sensitive-field redaction (`password`, `token`, `client_secret`), truncation payload besar, dan `NotificationSettingAuditLog` diffing.
- **Feature Test – Authorization & Menu:** Verifikasi `System Administrator` dapat mengakses Notification Settings (termasuk toggle master `is_active` & multi-modul) serta System Activity Log & Delivery Log; verifikasi `Finance`, `HRD`, `GA HO`, `BOD`, dan `Employee` mendapat `403` pada kedua menu admin tersebut.
- **Feature Test – Non-Regression Finance:** Verifikasi `Finance` tetap dapat mengakses Vendor Outstanding Report, export Excel/PDF, dan menjalankan Manual Send Email.
- **Feature Test – Historical Integrity & Logging:** Verifikasi record lama di `notification_delivery_logs` tetap tampil di System Activity Log; verifikasi login/failed login/logout, CRUD User/Role, dan perubahan Notification Setting tercatat di log baru tanpa data sensitif.

---

## 16. Risks & Backward Compatibility

1. **Breaking Test Existing:** `TravelNotificationSettingWebTest` dan `VendorOutstandingManualSendAndLogUiTest` saat ini secara eksplisit menguji bahwa `Finance` boleh mengakses `notification-settings.travel.*` dan `delivery-logs`. Test tersebut harus diperbarui sejalan dengan kebijakan baru.
2. **Route & Bookmark Lama (`notification-settings/travel/*`):** Jika route lama dihapus langsung tanpa transisi, link/bookmark admin lama akan `404`. Disarankan mempertahankan route alias/redirect ke route baru khusus `System Administrator` atau membatasi otorisasi route lama terlebih dahulu.
3. **Kinerja Penulisan Log:** Pencatatan activity log sinkron pada setiap request berisiko memperlambat transaksi jika gagal atau payload terlalu besar; logger harus *fail-safe* (menangkap error internal logger ke `Log::error` agar tidak menggagalkan transaksi bisnis utama) dan membatasi ukuran diff.
4. **Regresi Finance Outstanding Report:** Perubahan sidebar/permission tidak boleh menyentuh `TravelRfpPolicy::viewVendorOutstandingReport` atau `VendorOutstandingReportController`.

---

## 17. Implementation Recommendation

### Open Business Decisions
1. **Kebijakan Route Lama (`notification-settings/travel/*`):** Apakah langsung dialihkan (`302` redirect) ke route terpusat baru (khusus System Administrator) atau dihapus?
2. **Pencatatan Log Aktivitas Modul Transaksi (Travel/Finance/HR):** Apakah pada Phase 6.1.2 ini pencatatan `system_activity_logs` difokuskan terlebih dahulu pada **Authentication, User/Role Management, Notification Settings/Delivery, dan System Administration**, lalu modul transaksi (Travel/Finance/HR) diinstrumentasi bertahap?
3. **Kebijakan Retensi Log:** Berapa lama `system_activity_logs` perlu disimpan (misal 90/180/365 hari atau permanen)?

### Rekomendasi Tahapan Implementasi
- **Tahap 1 (Core Schema & Security Logger):** Migrasi `system_activity_logs` & `notification_setting_audit_logs` + service `SystemActivityLogger` dengan redaksi data sensitif.
- **Tahap 2 (RBAC & Pemindahan Menu):** Perketat permission `notification-setting.*` & `system-activity-log.view` ke `System Administrator` saja; perbarui sidebar `System` dan pertahankan akses bisnis `Finance` ke Vendor Outstanding Report.
- **Tahap 3 (Centralized Notification Settings & Activity Log UI):** Bangun UI Notification Settings lintas modul (plus toggle `notification_settings.is_active`) dan UI System Activity Log yang menggabungkan aktivitas umum, Delivery Log lama/baru, serta Configuration Audit Trail.
- **Tahap 4 (Instrumentasi Event Inti & Verifikasi Test):** Pasang pencatatan pada Auth, UserController, NotificationSettingService, dan DeliveryService, lalu perbarui & jalankan seluruh suite pengujian.

**Status:** Investigasi READ-ONLY Phase 6.1.2 selesai. Menunggu persetujuan Anda sebelum masuk ke Implementation Plan dan implementasi.
