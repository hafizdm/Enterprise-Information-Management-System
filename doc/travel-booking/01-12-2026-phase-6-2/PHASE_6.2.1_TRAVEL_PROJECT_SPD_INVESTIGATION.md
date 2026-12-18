# PHASE 6.2.1 — READ-ONLY EXISTING SYSTEM INVESTIGATION
## Travel Project & SPD Notification Integration

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.2.1 (Read-Only Investigation)  
**Tanggal:** `2026-12-01` (`01-12-2026`)  
**Mode:** **STRICTLY READ-ONLY** *(tidak mengubah source code, database, `.env`, queue config, maupun Production)*  
**Fondasi Prasyarat:** Phase 6.1 Dynamic Notification Management (Migration `000029` berstatus `Ran`, verifikasi 8/8 PASS)

---

### Konvensi Klasifikasi Bukti
- **`[VERIFIED IN CODE]`** — Fakta yang diamati langsung pada source code aktual repository.
- **`[VERIFIED BY TEST]`** — Perilaku yang terverifikasi oleh automated test suite yang ada.
- **`[UNVERIFIED / ASSUMPTION]`** — Hal yang belum dibuktikan oleh test atau memerlukan konfirmasi bisnis/runtime tambahan.
- **`[RECOMMENDATION]`** — Rekomendasi teknis untuk tahap desain Phase 6.2.2 (bukan keputusan bisnis final).

---

## 1. Executive Summary

Investigasi *read-only* terhadap implementasi aktual **Travel Project**, **SPD (Surat Perintah Dinas)**, integrasi **SPD → Travel Request**, serta kesiapan **Dynamic Notification Management (Phase 6.1)** menemukan kondisi faktual berikut:

1. **Dual-Track Travel Request (`[VERIFIED IN CODE]`):** EIMS mengelola permintaan perjalanan melalui satu tabel terpadu `travel_requests` dengan pembeda `source_type IN ('spd', 'project')`:
   - **Jalur Project Travel (`source_type = 'project'`):** Diajukan langsung oleh `HR/GA Site` atau `HR/GA HO` melalui `TravelRequestController::store()` (`TravelRequestService::createProjectTravelRequest()`), kemudian ditinjau oleh `HR/GA HO` (`approve()`, `requestRevision()`, `cancel()`, `destroy()`).
   - **Jalur SPD (`source_type = 'spd'`):** Berawal dari `SpdController::store()` → approval berjenjang `SpdApprovalController` (Manager → Cost Control) → saat berstatus `approved`, `SpdObserver` mendispatch `SyncApprovedSpdToTravelJob` pasca-commit (`DB::afterCommit`) untuk membuat `TravelRequest` secara idempoten (`is_auto_synced = true`).
2. **Ketimpangan Notifikasi Eksisting (`[VERIFIED IN CODE]`):**
   - **SPD & SPD Report sudah memiliki notifikasi Laravel** (`SpdApprovalResultNotification` dan `SpdReportNotification` melalui `via() => ['mail']` dan `MicrosoftGraphMailService::getNotificationMailbox()`), namun **belum terintegrasi** dengan fondasi Phase 6.1 (`NotificationTypeRegistry`, `NotificationSettingService`, `NotificationTemplateRenderer`, maupun `notification_delivery_logs`).
   - **Travel Project & Sinkronisasi SPD → Travel Request belum memiliki notifikasi sama sekali:** Tidak ada notifikasi email apa pun pada `TravelRequestController::store()`, `approve()`, `requestRevision()`, `cancel()`, `mergeSpds()`, maupun `SyncApprovedSpdToTravelJob`.
3. **Kesiapan Fondasi Phase 6.1 (`[VERIFIED IN CODE]` & `[VERIFIED BY TEST]`):** `NotificationTypeRegistry`, `InternalNotificationDispatcher`, `SendInternalNotificationEmailJob` (`ShouldQueueAfterCommit`), `NotificationTemplateRenderer`, `NotificationSettingService::resolveCombinedRecipients()`, dan `NotificationIdempotencyKeyGenerator::forEventRun()` sudah siap pakai dan terisolasi pada mailbox `eims-notification@rapidinfrastruktur.com`.

---

## 2. Existing Architecture

```text
[Jalur SPD (HR)]                                 [Jalur Project Travel (Site/HO)]
SpdController@store (status: pending_manager)    TravelRequestController@store
   │ -> SpdApprovalResultNotification (request)     │ -> TravelRequest (source_type='project', status='pending')
   ▼                                                │ -> (BELUM ADA NOTIFIKASI)
SpdApprovalController@approve (Manager -> Cost Control)
   │ -> SpdApprovalResultNotification (request to Cost Control)
   ▼
SpdApprovalController@approve (Cost Control -> approved)
   ├── SpdApprovalResultNotification (result to Creator & Employee)
   └── SpdObserver::updated() [DB::afterCommit]
          └── SyncApprovedSpdToTravelJob (Queue)
                 └── TravelRequestService::syncFromApprovedSpd()
                        └── TravelRequest (source_type='spd', is_auto_synced=true, status='pending')
                               └── (BELUM ADA NOTIFIKASI KE HR/GA HO)
                                       │
                                       ▼
                        TravelRequestController@approve / @requestRevision / @cancel
                           └── SystemActivityLogger (BELUM ADA NOTIFIKASI EMAIL)
```

---

## 3. Database & Model Mapping

| Entitas | Tabel & Model | Kolom Kunci & Relasi (`[VERIFIED IN CODE]`) |
|---|---|---|
| **Master Project** | `projects` (`App\Models\Project`) | `name`, `location`, `cost_center`, `approval_employee_id` (`BelongsTo Employee`), `spds()` (`HasMany Spd`). Tidak memiliki kolom status/lifecycle sendiri. |
| **SPD** | `spds` (`App\Models\Spd`) | `spd_number`, `employee_id`, `project_id`, `manager_id`, `approval_document_id`, `travel_type` (`domestic`/`international`), `from`, `destination`, `date_departure`, `date_return`, `transportation` (`car`/`plane`/`ship`/`other`), `preferred_airline`, `preferred_hotel`, `ticket_booking_plan`, `status`, `manager_approved_at`, `document_approved_at`, `created_by`. Relasi: `employee()`, `project()`, `manager()`, `approvalDocument()`, `creator()`, `report()`, `travelRequest()`, `travelRequests()` (pivot `travel_request_spds`). |
| **Travel Request** | `travel_requests` (`App\Models\Travel\TravelRequest`) | `request_number` (`TR-YYYYMM-XXXX`), `source_type` (`enum('spd','project')`), `spd_id` (`nullable unique FK -> spds.id`), `project_id` (`nullable FK -> projects.id`), `travel_category`, `status` (`pending`, `in_inquiry`, `quoted`, `approved`, `booked`, `ticket_issued`, `completed`, `cancelled`), `is_auto_synced`, `need_flight`, `need_hotel`, `need_local_transport`, `created_by`. |
| **Travel Passenger** | `travel_request_passengers` (`TravelRequestPassenger`) | `travel_request_id`, `employee_id`, `spd_id`, `project_id`, `passenger_name`, `ticket_booking_plan`, `service_type`. |
| **Pivot Merge SPD** | `travel_request_spds` | Menghubungkan banyak `spds` ke satu `travel_requests` saat `mergeApprovedSpds()`. |
| **Notification Phase 6.1** | `notification_settings`, `notification_recipients`, `notification_schedules`, `notification_delivery_logs`, `notification_setting_audit_logs` | Sudah memiliki kolom `template_config`, `threshold_config`, `context_meta`, dan `trigger_type` (`manual`, `scheduled`, `event`, `threshold`) hasil migrasi `000029`. |

---

## 4. Travel Project Lifecycle

`[VERIFIED IN CODE]` Di dalam kode aktual, istilah **"Travel Project"** merujuk pada dua hal yang saling berkaitan:
1. **Master Data `Project` (`App\Http\Controllers\Master\ProjectController`):**
   - CRUD sederhana (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) via route resource `projects`.
   - Tidak memiliki workflow approval/status; berfungsi sebagai referensi Cost Center dan penentu `approval_employee_id` (Cost Control approver saat pembuatan SPD).
2. **Project Travel Request (`TravelRequest` dengan `source_type = 'project'`):**
   - **Create:** `TravelRequestController::store()` → `TravelRequestService::createProjectTravelRequest()` membentuk `TravelRequest` (`status = 'pending'`, `source_type = 'project'`, `spd_id = null`) beserta `TravelRequestPassenger` (mendukung mode unified multi-layanan `flight`, `hotel`, `train`, `bus`, `ferry`, `car_rental`, `other`).
   - **Review / Approve:** `TravelRequestController::approve()` (diotorisasi oleh `TravelRequestPolicy::approve()` untuk `travel.manage` / `HRD`) mengubah status dari `pending` (atau `in_inquiry` tanpa inquiry) menjadi `approved` dan mencatat `SystemActivityLogger::ACTION_APPROVE`.
   - **Revision Request:** `TravelRequestController::requestRevision()` menambahkan catatan `[Catatan Revisi dari HR/GA HO ...]` ke `notes` dan mencatat `SystemActivityLogger::ACTION_RETURN` (**catatan:** tidak mengubah kolom `status`, tetap pada status sebelumnya).
   - **Update & Delete:** `TravelRequestPolicy::update()` mengizinkan pembuat (`travel.site-request`) saat `pending`, atau `travel.manage` saat `pending`/`in_inquiry`. `TravelRequestService::deleteTravelRequest()` hanya mengizinkan penghapusan saat `pending` dan tanpa transaksi downstream (`travelOrders`, `bookings`, `inquiries`).
   - **Cancel:** `TravelRequestController::cancel()` mengunci `TravelRequest`, seluruh `TravelBooking` aktif, dan `Vendor` terkait dalam `DB::transaction()`, menolak pembatalan bila sudah ada verified ticket / Travel Order, membatalkan child booking/service, mengubah status `TravelRequest` menjadi `cancelled`, dan ikut membatalkan `$tr->spd` jika masih aktif.
   - **Downstream Aggregation:** `TravelRequest::evaluateStatusAggregation()` memperbarui status menuju `booked` atau `ticket_issued` saat seluruh category booking aktif mencapai `verified`.

---

## 5. SPD Lifecycle

`[VERIFIED IN CODE]` Lifecycle SPD dikelola oleh `SpdController` dan `SpdApprovalController`:
1. **`pending_manager` (Submit):** `SpdController::store()` membuat nomor urut SPD dengan `GET_LOCK` MySQL, memvalidasi dan mengurangi `employees.spd_limit` sebesar `1` di dalam `DB::transaction()`, menyimpan `Spd` dengan `manager_id = $employee->manager_id` dan `approval_document_id = $project->approval_employee_id`, lalu mengirim `SpdApprovalResultNotification(..., 'approved', 'manager', 'request')` ke `$managerUser`.
2. **`pending_document` (Manager Approve):** `SpdApprovalController::approve()` oleh `manager_id` mengisi `manager_approved_at`, mengubah status ke `pending_document` (wajib melewati tahap ini meski Manager = Cost Control), dan mengirim `SpdApprovalResultNotification(..., 'approved', 'cost_control', 'request')` ke `$costControlUser`.
3. **`approved` (Cost Control Approve):** `SpdApprovalController::approve()` oleh `approval_document_id` mengisi `document_approved_at`, mengubah status ke `approved`, lalu mengirim `SpdApprovalResultNotification(..., 'approved', 'cost_control', 'result')` kepada `$spd->creator` dan `$spd->employee?->user` (dengan deduplikasi bila user sama).
4. **`rejected` (Manager / Cost Control Reject):** `SpdApprovalController::reject()` mengisi `manager_rejection_reason` atau `document_rejection_reason`, mengubah status ke `rejected`, dan mengembalikan `1` `spd_limit` secara atomik, lalu mengirim notifikasi penolakan kepada `$spd->creator` saja.
5. **`cancelled` / `deleted`:**
   - `SpdController::destroy()` hanya diizinkan saat status `pending_manager` dan mengembalikan `1` `spd_limit`.
   - Saat `TravelRequestController::cancel()` membatalkan Travel Request asal SPD, `$tr->spd` ikut diperbarui menjadi `cancelled`.
6. **SPD Report (`SpdReportController` / `SpdReportApprovalController`):** Siklus terpisah pasca-perjalanan (`submitted` → `approved` / `rejected` oleh `report_to` manager) menggunakan `SpdReportNotification`.

---

## 6. SPD → Travel Request Integration Flow

`[VERIFIED IN CODE]` & `[VERIFIED BY TEST]` (`SpdTravelRequestSeparationTest`):
1. **Trigger:** `AppServiceProvider::boot()` mendaftarkan `Spd::observe(SpdObserver::class)`.
2. **Observer Behavior (`SpdObserver.php`):**
   - `updated(Spd $spd)`: Jika `$spd->wasChanged('status') && $spd->status === 'approved'`, mendaftarkan `DB::afterCommit(fn () => SyncApprovedSpdToTravelJob::dispatch($spd->id))`.
   - `created(Spd $spd)`: Jika `$spd->status === 'approved'`, juga mendispatch `SyncApprovedSpdToTravelJob` via `DB::afterCommit()`.
3. **Queue Job (`SyncApprovedSpdToTravelJob.php`):**
   - `ShouldQueue`, `$tries = 3`, `$backoff = [10, 30, 60]`.
   - Memverifikasi `$spd` ditemukan dan masih berstatus `'approved'`, lalu memanggil `TravelRequestService::syncFromApprovedSpd($spd)`.
4. **Idempotency & Anti-Duplikasi (`TravelRequestService::syncFromApprovedSpd()`):**
   - Mengecek `TravelRequest` aktif (`status != 'cancelled'`) dengan `spd_id = $spd->id` atau relasi pivot `spds`.
   - Menggunakan `DB::transaction()` + `lockForUpdate()` untuk mencegah *race condition*.
   - Menandai asal data dengan `source_type = 'spd'` dan `is_auto_synced = true`, membuat passenger otomatis dari `employees.nik_ktp` (tanpa fallback ke `employees.nik`), serta memisahkan Flight Passenger dan Hotel Guest bila kedua layanan dibutuhkan.
5. **Merge SPD (`TravelRequestService::mergeApprovedSpds()`):**
   - Mengizinkan `HR/GA HO` menggabungkan beberapa SPD `approved` (yang belum diproses inquiry/booking) menjadi satu `TravelRequest` (`source_type = 'spd'`, `is_auto_synced = false`).
6. **Catatan Gap:** Saat `syncFromApprovedSpd()` selesai membuat `TravelRequest` baru, **belum ada notifikasi** yang dikirimkan ke `HR/GA HO` (tim operasional Travel) maupun pihak terkait bahwa permintaan perjalanan baru siap ditindaklanjuti.

---

## 7. Existing Notification Inventory

| Notification Class / Mekanisme | Pemicu Saat Ini (`[VERIFIED IN CODE]`) | Penerima Saat Ini | Transport & Pengirim | Tercatat di `notification_delivery_logs`? |
|---|---|---|---|---|
| `SpdApprovalResultNotification` (`ShouldQueue`, `via: ['mail']`) | 1) `SpdController@store`<br>2) `SpdApprovalController@approve` (stage 1 & 2)<br>3) `SpdApprovalController@reject` (stage 1 & 2) | 1) `$spd->manager?->user`<br>2) `$spd->approvalDocument?->user`<br>3) `$spd->creator` & `$spd->employee?->user` | Laravel Mail (`microsoft_graph` DSN), `from`: `eims-notification@rapidinfrastruktur.com`, lampiran PDF SPD + signed URL 7 hari | **Tidak** |
| `SpdReportNotification` (`ShouldQueue`, `via: ['mail']`) | `SpdReportController@store`, `SpdReportApprovalController@approve` & `reject` | Manager (`spd->manager->user`), Employee (`employee->user`), HR Creator (`spd->creator`) | Laravel Mail (`microsoft_graph` DSN), `from`: `eims-notification@rapidinfrastruktur.com`, lampiran PDF + expense evidence | **Tidak** |
| **Travel Project Request** (`store`, `approve`, `requestRevision`, `cancel`) | **Tidak ada notifikasi** | — | — | **Tidak** |
| **SPD → Travel Request Auto-Sync** (`SyncApprovedSpdToTravelJob`) | **Tidak ada notifikasi** | — | — | **Tidak** |

---

## 8. Dynamic Notification Management Integration Gap

`[VERIFIED IN CODE]` Perbandingan kemampuan Phase 6.1 terhadap kondisi aktual Travel Project & SPD:

| Komponen Phase 6.1 | Ketersediaan di Repo | Status Integrasi ke Travel Project / SPD |
|---|---|---|
| `NotificationTypeRegistry` | Tersedia (`travel.outstanding_report`, `finance.credit_limit_warning`, `register()`) | **Belum ada definisi terdaftar** untuk event Travel Project maupun SPD. |
| `InternalNotificationDispatcher` | Tersedia (`manual`, `scheduled`, `event`, `threshold`, `afterCommit()`, redaksi `context_meta`, Graph Draft+Send) | **Belum dipanggil** oleh `TravelRequestController`, `SyncApprovedSpdToTravelJob`, maupun `SpdController`/`SpdApprovalController`. |
| `NotificationSettingService::resolveCombinedRecipients()` | Tersedia (gabung dynamic `TO`/`CC` + configured `TO`/`CC`, deduplikasi, master toggle `is_active`) | **Belum digunakan**; SPD masih hardcode `$user->notify(...)` tanpa dukungan CC terkonfigurasi atau master toggle admin. |
| `NotificationTemplateRenderer` | Tersedia (whitelist placeholder, anti-XSS, anti-CRLF) | **Belum digunakan**; `SpdApprovalResultNotification` masih memakai view Blade statis `emails/spd-approval.blade.php`. |
| `NotificationIdempotencyKeyGenerator::forEventRun()` | Tersedia (`event:{mod}:{type}:{chan}:{evt}:{entType}:{entId}`) | **Belum digunakan** untuk mencegah duplikasi email bila `SyncApprovedSpdToTravelJob` di-retry. |
| `notification_delivery_logs` & System Activity Log | Tersedia & terindeks di `/admin/system-activity-logs` | Pengiriman SPD saat ini **tidak tercatat** di Delivery Log terpusat, sehingga System Admin tidak dapat memantau status/error Graph dari UI Admin. |

---

## 9. Candidate Business Notification Events

Berdasarkan lifecycle kode aktual (`[VERIFIED IN CODE]`), berikut kandidat event bisnis pada Travel Project & SPD (memerlukan konfirmasi/desain final pada Phase 6.2.2):

### A. Travel Request (Project Travel & SPD Sync) — **Saat Ini 0 Notifikasi**
1. **Project Travel Request Submitted (`travel.project_request_submitted`):** Saat `TravelRequestController::store()` membuat `TravelRequest` (`source_type = 'project'`). Penerima kandidat: `HR/GA HO` (configured `TO`/`CC`) + creator (`CC`/opsional).
2. **SPD Auto-Synced to Travel Request (`travel.spd_synced_to_travel`):** Saat `SyncApprovedSpdToTravelJob` / `TravelRequestService::syncFromApprovedSpd()` berhasil membuat `TravelRequest` baru (`wasRecentlyCreated`). Penerima kandidat: `HR/GA HO` (configured `TO`/`CC`) agar tim Travel mengetahui ada SPD `approved` yang masuk antrean booking.
3. **Travel Request Approved by HR/GA HO (`travel.request_approved`):** Saat `TravelRequestController::approve()` mengubah status menjadi `approved`. Penerima kandidat: Pemohon (`creator`) / Traveler (`passengers` / `spd.employee`) + configured `CC`.
4. **Travel Request Revision Requested (`travel.request_revision_requested`):** Saat `TravelRequestController::requestRevision()` mengirim catatan revisi. Penerima kandidat: Pemohon (`creator`).
5. **Travel Request Cancelled (`travel.request_cancelled`):** Saat `TravelRequestController::cancel()` membatalkan `TravelRequest`. Penerima kandidat: Pemohon (`creator`) + `HR/GA HO` / traveler terkait.

### B. SPD Approval Workflow (Migrasi Bertahap / Opsional di Phase 6.2 atau 6.3)
- `SpdApprovalResultNotification` saat ini sudah berjalan via Laravel `Notification` (`ShouldQueue`, `signed URL` 7 hari, lampiran PDF SPD).
- `[RECOMMENDATION]` Event SPD baru dapat di-onboard secara bertahap (atau di-adapter-kan) dengan hati-hati agar **tidak merusak** signed URL `spd.approvals.email-confirm` dan lampiran PDF `hr.spds.pdf`.

---

## 10. Recipient & Authorization Mapping

`[VERIFIED IN CODE]` Berdasarkan `User::routeNotificationForMail()`, `TravelRequestPolicy`, dan `SpdApprovalController`:
- **Resolusi Email User EIMS:** `$user->employee?->email ?? $user->email ?? $user->vendor?->email`. Artinya akun internal tanpa kolom `users.email` (seperti beberapa user yang terhubung ke `employees`) tetap dapat menerima email melalui `employees.email`.
- **Penerima Dinamis per Konteks:**
  - **Project Travel Request:** `$travelRequest->creator` (HR/GA Site atau pembuat), ditambah opsional `passengers` internal yang memiliki `employee->user` / `employee->email`.
  - **SPD:** `$spd->employee?->user` (pelaku perjalanan), `$spd->creator` (HR pembuat), `$spd->manager?->user`, `$spd->approvalDocument?->user`.
  - **Tim Operasional Travel (`HR/GA HO`):** Saat ini tidak ada single column di `travel_requests` untuk menentukan PIC `HR/GA HO` sebelum inquiry dibuat — sehingga **Notification Settings (`notification_recipients` TO/CC)** pada Phase 6.1 adalah mekanisme yang tepat untuk menentukan daftar email `HR/GA HO` secara terpusat!
- **Batas Otorisasi:**
  - Pengelolaan Notification Settings & Delivery Logs: khusus `System Administrator`.
  - Akses `TravelRequest`: `HRD` / `travel.manage` / `GA HO` (seluruh queue), `HR/GA Site` (hanya `source_type = 'project'` miliknya sendiri), `Employee` (hanya miliknya sendiri).

---

## 11. Queue, Transaction & Idempotency Analysis

`[VERIFIED IN CODE]`
1. **Queue Connection:** `.env` & `config/queue.php` menggunakan driver `database` dengan `'after_commit' => false`.
2. **Perilaku Transaksi Saat Ini:**
   - `SpdObserver` menggunakan `DB::afterCommit(...)` untuk mendispatch `SyncApprovedSpdToTravelJob`, sehingga aman terhadap rollback `DB::transaction()`.
   - `SpdController::store()` memanggil `$managerUser->notify(...)` di luar `DB::transaction()` (aman, namun error ditelan `try/catch` tanpa tercatat di `notification_delivery_logs`).
   - `SpdApprovalController::approve()` memanggil `$spd->save()` langsung tanpa `DB::transaction()`, lalu memanggil `->notify(...)`.
3. **Kesiapan Idempotency Phase 6.1:**
   - `InternalNotificationDispatcher` + `SendInternalNotificationEmailJob` (`ShouldQueueAfterCommit`) menjamin job hanya berjalan setelah commit.
   - `NotificationIdempotencyKeyGenerator::forEventRun()` menghasilkan kunci deterministik per `(module, notification_type, channel, event_name, entity_type, entity_id)` sehingga retry `SyncApprovedSpdToTravelJob` (hingga 3 kali) atau double-click tombol `approve()` tidak akan pernah mengirim email duplikat.
   - Untuk event yang dapat terjadi berulang pada entitas yang sama (misal `requestRevision` berkali-kali pada satu `TravelRequest`), kunci `forEventRun` perlu menyertakan counter/timestamp unik per aksi revisi (disiapkan desainnya pada Phase 6.2.2).

---

## 12. Security & Mailbox Boundary

`[VERIFIED IN CODE]`
- **Mailbox Internal:** `MicrosoftGraphMailService::getNotificationMailbox()` (`eims-notification@rapidinfrastruktur.com`) telah digunakan oleh:
  - `InternalNotificationDispatcher` & `VendorOutstandingReportDeliveryService` (via Graph Draft+Send API).
  - `SpdApprovalResultNotification` & `SpdReportNotification` (via Laravel Mail `microsoft_graph` transport).
- **Mailbox Komunikasi Vendor:** `MicrosoftGraphMailService::getHoMailbox()` (`mia@rapidinfrastruktur.com`) dipakai secara eksklusif oleh `sendInquiry()`, `sendRevision()`, `sendFinalBookingConfirmation()`, `pollActiveInquiries()`, dan `sendInboundThreadNotification()`.
- **Boundary Check:** Tidak ada satu pun proses `Spd` atau `TravelRequest` yang boleh memasukkan alamat email vendor ke daftar penerima notifikasi internal, dan alur `mia@rapidinfrastruktur.com` tidak boleh disentuh pada Phase 6.2.

---

## 13. Technical Risks and Dependencies

1. **Risiko Duplikasi Notifikasi pada Retry `SyncApprovedSpdToTravelJob`:** Jika notifikasi dipanggil di dalam `syncFromApprovedSpd()` tanpa `forEventRun` idempotency key atau tanpa memeriksa apakah `TravelRequest` baru saja dibuat (`wasRecentlyCreated`), retry job akan gagal/mengirim ulang.
2. **Risiko `requestRevision()` Berulang:** Karena `TravelRequestController::requestRevision()` tidak mengubah status dan dapat dipanggil lebih dari sekali oleh `HR/GA HO`, kunci idempotency statis hanya berbasis `travel_request_id` akan menolak pengiriman revisi kedua.
3. **Risiko Kehilangan Attachment/Signed URL pada SPD Eksisting:** `InternalNotificationDispatcher` versi Phase 6.1 saat ini belum mendukung parameter attachment PDF dinamis pada payload generiknya (hanya `VendorOutstandingReportDeliveryService` yang men-generate PDF). Karena itu, migrasi `SpdApprovalResultNotification` (yang melampirkan PDF SPD + signed URL) memerlukan dukungan attachment opsional pada dispatcher atau dipertahankan terpisah sampai adapter attachment tersedia.
4. **Risiko User Tanpa Email (`routeNotificationForMail === null`):** `resolveCombinedRecipients()` secara otomatis menyaring email kosong/tidak valid dan menandai `cancelled_no_active_to_recipients` apabila tidak ada penerima `TO` valid (bukan melempar exception yang menggagalkan transaksi bisnis utama).

---

## 14. Recommendations for Phase 6.2.2

1. **`[RECOMMENDATION]` Prioritaskan Onboarding Event Travel Request yang Belum Memiliki Notifikasi Terlebih Dahulu:**
   Daftarkan pada `NotificationTypeRegistry` dan hubungkan ke `InternalNotificationDispatcher`:
   - `travel.project_request_submitted` (`TravelRequestController::store()`)
   - `travel.spd_synced_to_travel` (`TravelRequestService::syncFromApprovedSpd()` — hanya saat `TravelRequest` baru dibuat)
   - `travel.request_approved` (`TravelRequestController::approve()`)
   - `travel.request_revision_requested` (`TravelRequestController::requestRevision()`)
   - `travel.request_cancelled` (`TravelRequestController::cancel()` — di dalam/setelah transaksi berhasil)
2. **`[RECOMMENDATION]` Gunakan `resolveCombinedRecipients()` untuk Menggabungkan Penerima Transaksi + Configured `TO`/`CC`:**
   Dengan pola ini, `HR/GA HO` dapat dikonfigurasi secara dinamis di `/admin/notification-settings`, sementara pemohon (`creator`) dan/atau traveler internal otomatis disertakan sebagai penerima dinamis transaksi.
3. **`[RECOMMENDATION]` Bungkus Dispatch dengan `try/catch (Throwable)` Pasca-Commit untuk Menjaga Transaksi Bisnis Utama:**
   Jangan biarkan kegagalan konfigurasi notifikasi (misal setting belum aktif atau penerima `TO` belum diisi) menggagalkan proses bisnis `approve()`, `store()`, maupun `SyncApprovedSpdToTravelJob`.
4. **`[RECOMMENDATION]` Tunda Migrasi `SpdApprovalResultNotification` & `SpdReportNotification` atau Jadikan Scope Terpisah:**
   Pertahankan terlebih dahulu `SpdApprovalResultNotification` yang sudah berjalan stabil dengan PDF + signed URL, atau siapkan dukungan attachment pada `InternalNotificationDispatcher` di Technical Design Phase 6.2.2 jika diinginkan penyatuan ke `notification_delivery_logs`.

---

## 15. File Reference

| Komponen | Lokasi File Aktual |
|---|---|
| Model Project | [Project.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Project.php) |
| Controller Project | [ProjectController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Master/ProjectController.php) |
| Model SPD | [Spd.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Spd.php) |
| Controller SPD & Approval | [SpdController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdController.php), [SpdApprovalController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php) |
| Controller SPD Report | [SpdReportController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdReportController.php), [SpdReportApprovalController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdReportApprovalController.php) |
| Observer & Job Sync SPD | [SpdObserver.php](file:///c:/Users/it/Documents/projects/eims/app/Observers/SpdObserver.php), [SyncApprovedSpdToTravelJob.php](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SyncApprovedSpdToTravelJob.php) |
| Model & Service Travel Request | [TravelRequest.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelRequest.php), [TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php) |
| Controller & Policy Travel Request | [TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php), [TravelRequestPolicy.php](file:///c:/Users/it/Documents/projects/eims/app/Policies/Travel/TravelRequestPolicy.php) |
| Notifikasi SPD Eksisting | [SpdApprovalResultNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdApprovalResultNotification.php), [SpdReportNotification.php](file:///c:/Users/it/Documents/projects/eims/app/Notifications/SpdReportNotification.php) |
| User Mail Routing | [User.php](file:///c:/Users/it/Documents/projects/eims/app/Models/User.php) |
| Fondasi Dynamic Notification (Phase 6.1) | [NotificationTypeRegistry.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/NotificationTypeRegistry.php), [InternalNotificationDispatcher.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/InternalNotificationDispatcher.php), [SendInternalNotificationEmailJob.php](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Notification/SendInternalNotificationEmailJob.php), [NotificationSettingService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/NotificationSettingService.php), [NotificationTemplateRenderer.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/NotificationTemplateRenderer.php), [NotificationIdempotencyKeyGenerator.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/NotificationIdempotencyKeyGenerator.php) |
| Routing & Provider | [web.php](file:///c:/Users/it/Documents/projects/eims/routes/web.php), [AppServiceProvider.php](file:///c:/Users/it/Documents/projects/eims/app/Providers/AppServiceProvider.php) |
