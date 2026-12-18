# PHASE 6.5.6 — TRAVEL REQUEST DYNAMIC REQUESTOR NOTIFICATION REVIEW & ADJUSTMENT
## Laporan Audit, Penyesuaian & Pengujian

**Tanggal:** 3 Desember 2026  
**Project:** EIMS — PT Rapid Infrastruktur Indonesia  
**Status:** Selesai & Terverifikasi via PHPUnit (`Mail::fake()`, `Http::fake()`, Zero Email Aktual)

---

## 1. File yang Diperiksa, Dibuat, dan Dimodifikasi

### Diperiksa
- `app/Services/Notification/TravelRequestNotificationService.php`
- `app/Services/Notification/NotificationTypeRegistry.php`
- `app/Services/Notification/NotificationSettingService.php`
- `resources/views/admin/notification_settings/show.blade.php`
- `tests/Feature/Notification/Phase62TravelProjectSpdNotificationTest.php`

### Dibuat
1. `tests/Feature/Notification/TravelRequestDynamicRequestorNotificationTest.php` — Suite test terarah untuk dynamic Requestor (`Budi`, `Yunita`, `HRD HO`, email kosong, `spd_synced_to_travel`, `project_request_submitted`, dan UI Notification Settings).
2. `doc/travel-booking/03-12-2026-phase-6-5/PHASE_6.5.6_TRAVEL_REQUEST_DYNAMIC_REQUESTOR_NOTIFICATION_REPORT.md` — Laporan ini.

### Dimodifikasi
1. `app/Services/Notification/TravelRequestNotificationService.php` (`resolveCreatorRecipient()`) — Memperketat resolusi email Requestor: apabila `$creator->employee` terhubung, email diambil **secara ketat** dari `$creator->employee->email` (tanpa fallback ke `$creator->email` apabila email Employee kosong/tidak valid, dan tanpa fallback ke HRD HO / Finance).
2. `app/Services/Notification/NotificationTypeRegistry.php` — Memperjelas deskripsi pada `travel.request_approved`, `travel.request_revision_requested`, dan `travel.request_cancelled` bahwa penerima utama (`TO`) ditentukan otomatis oleh sistem dari email Employee Requestor.
3. `resources/views/admin/notification_settings/show.blade.php` — Menambahkan banner informasi *Penerima Otomatis per Transaksi (Dynamic Requestor)* untuk ketiga tipe keputusan agar administrator mengetahui bahwa email Requestor tidak perlu ditambahkan satu per satu secara statis.

---

## 2. Mekanisme Penerima Sebelum dan Sesudah

- **Sebelum Audit:**
  - `TravelRequestNotificationService` (`notifyRequestApproved`, `notifyRevisionRequested`, `notifyRequestCancelled`) sudah memanggil `resolveCreatorRecipient($tr)` sebagai `dynamic_to` dan `resolveTravelerRecipients($tr)` sebagai `dynamic_cc` (untuk approved/cancelled).
  - Namun `resolveCreatorRecipient()` menggunakan `$creator->employee?->email ?: $creator->email`, sehingga bila data Employee terhubung tetapi email Employee kosong, sistem masih fallback ke `users.email`. Selain itu, deskripsi pada Notification Settings belum menjelaskan secara eksplisit bahwa `TO` ditentukan otomatis per Requestor.
- **Sesudah Penyesuaian:**
  - Apabila `$creator->employee` ada, `resolveCreatorRecipient()` membaca **hanya** `$creator->employee->email` (fallback `$creator->email` hanya jika akun user tidak terhubung ke Employee).
  - Jika email Employee Requestor kosong atau tidak valid dan tidak ada `TO` lain, `InternalNotificationDispatcher` mencatat `NotificationDeliveryLog` berstatus `failed` (`cancelled_no_active_to_recipients`) tanpa fallback ke HRD HO atau Finance.
  - `spd_synced_to_travel` dan `project_request_submitted` tetap 100% menggunakan penerima HR/GA HO dari Notification Settings.

---

## 3. Hasil Pengujian & Regression Test

Perintah:
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Notification/ tests/Unit/Notification/
```

Hasil: **`107 tests, 107 passed, 1184 assertions, 0 failures, 0 errors`** (durasi `27226 ms`, menggunakan `Mail::fake()` dan `Http::fake()`).

Cakupan yang terverifikasi pada `TravelRequestDynamicRequestorNotificationTest`:
1. Travel Request Budi (`Project AMMAN`) -> `request_approved` & `request_revision_requested` terkirim ke `budi@rapidinfrastruktur.com`.
2. Travel Request Yunita (`Project Bagendang`) -> `request_approved` & `request_cancelled` terkirim ke `yunita@rapidinfrastruktur.com`.
3. HRD HO sebagai Requestor tetap menerima notifikasi keputusan; HRD HO yang hanya bertindak sebagai approver/reviewer tidak menerima notifikasi keputusan milik Budi maupun Yunita.
4. Email Employee Requestor kosong gagal bersih di `NotificationDeliveryLog` (`status = 'failed'`, `graph_status = 'cancelled_no_active_to_recipients'`) tanpa fallback ke `user->email`, HRD HO, atau Finance.
5. `spd_synced_to_travel` dan `project_request_submitted` tetap terkirim ke HR/GA HO yang dikonfigurasi di Notification Settings.
6. Halaman Notification Settings (`/admin/notification-settings/{id}`) menampilkan penjelasan *Dynamic Requestor*.

---

## 4. Temuan yang Belum Terselesaikan & Kepatuhan

- **Tidak ada temuan terbuka / gagal.**
- Tidak ada perubahan pada workflow Travel Request, hak akses HRD HO, proses SPD, Notification Engine global, `.env`, `PRD.md`, maupun Production, dan tidak ada aktivasi notifikasi atau eksekusi migration.
