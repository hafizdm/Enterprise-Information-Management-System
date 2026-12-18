# PHASE 6.2.4 — CHANGED & CREATED FILES MANIFEST
## Travel Project & SPD Notification Integration

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.2.4  
**Tanggal:** `2026-12-01` (`01-12-2026`)

---

## 1. File Kode Aplikasi Baru (1 File)

| No | File Path | Ringkasan Peran |
|---|---|---|
| 1 | [TravelRequestNotificationService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/TravelRequestNotificationService.php) | Domain notification orchestrator untuk 5 event internal `TravelRequest` (`notifyProjectRequestSubmitted`, `notifySpdSyncedToTravel`, `notifyRequestApproved`, `notifyRevisionRequested`, `notifyRequestCancelled`), resolusi penerima dinamis (`Creator` & `Traveler(s)`) anti-vendor, penghitung urutan revisi deterministik (`nextRevisionOrdinalForLockedRequest`), perakitan `core_body_html` ter-escape, serta eksekusi non-blocking di dalam `DB::afterCommit()`. |

---

## 2. File Kode Aplikasi Eksisting yang Diubah (4 File)

| No | File Path | Ringkasan Perubahan | Dampak terhadap Fitur Eksisting |
|---|---|---|---|
| 1 | [NotificationTypeRegistry.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/NotificationTypeRegistry.php) | Menambahkan 5 konstanta `TYPE_*`, atribut metadata `'default_active'`, helper idempoten & concurrency-safe `ensureSettingForType()`, serta 5 definisi katalog `travel.*` dengan `'auto_sync' => true` dan **`'default_active' => false'`** (VOR tetap `'default_active' => true`). | Additive; konfigurasi admin dan VOR tidak pernah ditimpa. |
| 2 | [InternalNotificationDispatcher.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/InternalNotificationDispatcher.php) | 1) Memanggil `ensureSettingForType()` di dalam transaksi `dispatch()` khusus tipe dengan `'auto_sync' => true`.<br>2) Membungkus `SendInternalNotificationEmailJob::dispatch($log->id)->afterCommit()` dengan `try/catch (Throwable)` untuk mencatat `queue_dispatch_failed` bila antrean gagal tanpa menggagalkan transaksi bisnis utama. | Memperkuat ketahanan dispatcher tanpa mengubah kontrak Phase 6.1. |
| 3 | [TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php) | Pada `syncFromApprovedSpd()`, melacak flag `$wasCreated` di dalam `DB::transaction()` dan memanggil `notifySpdSyncedToTravel($spd, $travelRequest)` secara non-blocking pasca-commit hanya ketika record `TravelRequest` benar-benar baru dibuat (`$wasCreated === true`, `source_type === 'spd'`, `is_auto_synced === true`). | Return value, transaksi, `mergeApprovedSpds()`, dan seluruh pemetaan penumpang SPD tetap 100% identik. |
| 4 | [TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php) | Menginjeksikan `TravelRequestNotificationService` secara opsional pada `__construct()`, mengamankan `approve()` dan `requestRevision()` dengan `DB::transaction()` + `lockForUpdate()`, serta memanggil hook notifikasi pasca-commit pada `store()` (`project`), `approve()`, `requestRevision()`, dan `cancel()` (setelah transaksi batal sukses). | Validasi, otorisasi `Gate`, flash message, dan redirect HTTP tetap 100% identik. |

---

## 3. File Pengujian Otomatis Baru (1 File)

| No | File Path | Cakupan Pengujian |
|---|---|---|
| 1 | [Phase62TravelProjectSpdNotificationTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Notification/Phase62TravelProjectSpdNotificationTest.php) | 10 metode feature test komprehensif (204 assertions) yang menguji registrasi 5 tipe baru, default `is_active = false`, preservasi konfigurasi admin, 5 pemicu event pasca-commit, pencegahan duplikasi auto-sync/merge SPD, urutan revisi deterministik anti-spoofing (`rev_1..rev_3`), pembatalan terblokir tiket terverifikasi, rollback transaksi luar, matriks penerima TO/CC & prioritas TO, penolakan akun vendor, pembedaan status `queued` vs `accepted_by_graph` vs `failed` (`cancelled_setting_inactive`, `cancelled_no_active_to_recipients`, `graph_send_failed`, `queue_dispatch_failed`), serta non-regresi penuh `SpdApprovalResultNotification` dan `SpdReportNotification`. |

---

## 4. File Dokumentasi Phase 6.2.4 Baru (3 File)

Seluruh dokumen disimpan sesuai standar permanen pada `doc/travel-booking/01-12-2026-phase-6-2/`:
1. [PHASE_6.2.4_IMPLEMENTATION_REPORT.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-2/PHASE_6.2.4_IMPLEMENTATION_REPORT.md)
2. [PHASE_6.2.4_TEST_REPORT.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-2/PHASE_6.2.4_TEST_REPORT.md)
3. [PHASE_6.2.4_CHANGED_FILES.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-2/PHASE_6.2.4_CHANGED_FILES.md)

---

## 5. File Kritis yang Terbukti TIDAK Diubah

- [PRD.md](file:///c:/Users/it/Documents/projects/eims/PRD.md) *(tidak disentuh)*
- [SpdApprovalResultNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php) *(tidak diubah)*
- [SpdReportNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdReportNotification.php) *(tidak diubah)*
- [SpdObserver.php](file:///c:/Users/it/Documents/projects/eims/app/Observers/SpdObserver.php) & [SyncApprovedSpdToTravelJob.php](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SyncApprovedSpdToTravelJob.php) *(tidak diubah)*
- [MicrosoftGraphMailService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php) *(tidak diubah)*
- [VendorOutstandingReportDeliveryService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/VendorOutstandingReportDeliveryService.php) *(tidak diubah)*
- Seluruh file pada `database/migrations/`, `database/seeders/`, dan `.env` *(0 migration dibuat, `.env` tidak disentuh)*
