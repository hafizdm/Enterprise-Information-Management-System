# PHASE 6.5.7 — PERBAIKAN NOTIFICATION SETTINGS
## Sembunyikan Dynamic Requestor Notifications dari Katalog `/admin/notification-settings`

**Tanggal:** 3 Desember 2026  
**Status:** Selesai & Terverifikasi via PHPUnit (`116/116 PASS`)

---

## 1. File yang Diubah & Dibuat

- **Dimodifikasi:**
  1. `app/Http/Controllers/Admin/NotificationSettingController.php` (`index()`)
  2. `tests/Feature/Notification/TravelRequestDynamicRequestorNotificationTest.php`
- **Dibuat:**
  1. `doc/travel-booking/03-12-2026-phase-6-5/PHASE_6.5.7_HIDE_DYNAMIC_REQUESTOR_NOTIFICATIONS_REPORT.md`

---

## 2. Mekanisme Penyembunyian

- Pada `NotificationSettingController::index()`, query daftar `NotificationSetting` difilter menggunakan `whereNotIn('notification_type', [...])` untuk menyembunyikan **hanya** tiga tipe berikut dari katalog `/admin/notification-settings`:
  1. `NotificationTypeRegistry::TYPE_REQUEST_APPROVED` (`request_approved`)
  2. `NotificationTypeRegistry::TYPE_REQUEST_CANCELLED` (`request_cancelled`)
  3. `NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED` (`request_revision_requested`)
- Penyaringan dilakukan di level query `index()` (bukan hanya di Blade) agar pagination (`per_page`) dan total hitungan data katalog tetap akurat.
- **Tidak Dihapus dari Registry:** Ketiga tipe tetap terdaftar di `NotificationTypeRegistry` dan disinkronkan via `syncRegisteredSettings()`, sehingga `TravelRequestNotificationService`, trigger Approved/Cancelled/Revision Requested, dan pengiriman dinamis ke email Employee Requestor tetap berjalan 100% tanpa perubahan.
- **Tipe Lainnya Tetap Tampil:** `project_request_submitted`, `spd_synced_to_travel`, `outstanding_report`, `credit_limit_warning`, `rfp_due_date_reminder`, dan notifikasi lainnya tetap tampil normal pada katalog.

---

## 3. Hasil Pengujian PHPUnit

Perintah:
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Notification/ tests/Unit/Notification/ tests/Feature/Admin/
```

Hasil: **`116 tests, 116 passed, 1382 assertions, 0 failures, 0 errors`** (durasi `29624 ms`, menggunakan `Mail::fake()` dan `Http::fake()`).

Cakupan yang terverifikasi:
1. `Travel Request Approved Notification`, `Travel Request Cancelled Notification`, dan `Travel Request Revision Requested Notification` tidak muncul pada `/admin/notification-settings`.
2. Notification type lainnya (`Project Travel Request Submitted Notification`, `SPD Synced to Travel Queue Notification`, `Vendor Outstanding Report Email Notification`, `RFP Due Date Reminder (Daily Digest)`) tetap muncul normal.
3. Dynamic Requestor untuk Approved, Cancelled, dan Revision Requested tetap mengirim ke email Employee Requestor masing-masing.
4. Tidak ada perubahan pada database, migration, `.env`, maupun Production.
