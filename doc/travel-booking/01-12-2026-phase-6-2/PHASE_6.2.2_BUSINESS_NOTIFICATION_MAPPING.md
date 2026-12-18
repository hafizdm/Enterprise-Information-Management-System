# PHASE 6.2.2 — BUSINESS PROCESS & NOTIFICATION MAPPING
## Travel Project & SPD Notification

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.2.2 (Business Process & Notification Mapping)  
**Tanggal:** `2026-12-01` (`01-12-2026`)  
**Mode:** **STRICTLY READ-ONLY** *(tidak mengubah source code, database, `.env`, queue config, maupun notifikasi SPD existing)*  
**Basis:** `PHASE_6.2.1_TRAVEL_PROJECT_SPD_INVESTIGATION.md` dan verifikasi langsung source code aktual

---

### Konvensi Klasifikasi
- **`[VERIFIED IN CODE]`** — Fakta aktual yang diamati pada source code repository.
- **`[VERIFIED BY TEST]`** — Perilaku yang terverifikasi oleh automated test suite.
- **`[RECOMMENDATION]`** — Rekomendasi teknis dari tim arsitek (bukan keputusan final sebelum disetujui).
- **`[DECISION REQUIRED]`** — Keputusan bisnis yang masih memerlukan konfirmasi/persetujuan sebelum Phase 6.2.3.

---

## 1. Executive Summary

Dokumen ini memetakan seluruh proses bisnis, aktor, penerima, template, pencegahan duplikasi, serta strategi penanganan lampiran & *signed URL* untuk integrasi notifikasi **Travel Project** dan **SPD** ke fondasi **Dynamic Notification Management (Phase 6.1)**.

Ringkasan pemetaan:
1. **5 Event Baru pada Siklus `TravelRequest` (Dual-Track `project` & `spd`):**
   - `travel.project_request_submitted`
   - `travel.spd_synced_to_travel`
   - `travel.request_approved`
   - `travel.request_revision_requested`
   - `travel.request_cancelled`
   Saat ini kelima event tersebut memiliki **0 notifikasi email** (`[VERIFIED IN CODE]`) dan seluruhnya dapat langsung di-onboard melalui `NotificationTypeRegistry` + `InternalNotificationDispatcher` + `resolveCombinedRecipients()` + `NotificationTemplateRenderer` menggunakan mailbox `eims-notification@rapidinfrastruktur.com`.
2. **Notifikasi SPD & SPD Report Eksisting (`SpdApprovalResultNotification` & `SpdReportNotification`):**
   - Keduanya sudah berjalan melalui Laravel `Notification` (`ShouldQueue`, mailbox `eims-notification@rapidinfrastruktur.com`), dengan **lampiran PDF DomPDF**, **attachment bukti pengeluaran** (khusus SPD Report), dan **Signed URL 7 hari** (`URL::temporarySignedRoute`) (`[VERIFIED IN CODE]`).
   - Karena `InternalNotificationDispatcher` Phase 6.1 belum memiliki adapter attachment PDF/storage dan signed URL action button, direkomendasikan **Opsi A (Pertahankan Laravel Notification untuk SPD/SPD Report di Phase 6.2)** atau **Opsi B (Adapter Attachment di Phase 6.3/terpisah)** agar tidak mengganggu fungsi approval email yang sudah stabil.

---

## 2. Business Process Mapping

```text
[TRACK A: PROJECT TRAVEL]                           [TRACK B: SPD -> TRAVEL REQUEST]
HR/GA Site / HRD                                    HRD (spd.create)
  │ store() -> TravelRequest                          │ store() -> Spd (pending_manager)
  │ (source_type='project', status='pending')         │   └── [EXISTING] SpdApprovalResultNotification -> Manager
  └──► [EVENT 1] travel.project_request_submitted     ▼
         │                                          Manager (spd.approve) -> pending_document
         │                                            │   └── [EXISTING] SpdApprovalResultNotification -> Cost Control
         │                                            ▼
         │                                          Cost Control (spd.approve) -> approved
         │                                            ├── [EXISTING] SpdApprovalResultNotification -> Creator & Employee
         │                                            └── SpdObserver::updated() [afterCommit]
         │                                                  └── SyncApprovedSpdToTravelJob
         │                                                        └── TravelRequest (source_type='spd', is_auto_synced=true)
         │                                                              └──► [EVENT 2] travel.spd_synced_to_travel
         ▼                                                                     │
  ┌────────────────────────────────────────────────────────────────────────────┘
  ▼
HR/GA HO (HRD / travel.manage) meninjau antrean Travel Request:
  ├── approve()         -> status='approved' ──► [EVENT 3] travel.request_approved
  ├── requestRevision() -> notes += revisi   ──► [EVENT 4] travel.request_revision_requested
  └── cancel()          -> status='cancelled'──► [EVENT 5] travel.request_cancelled
```

---

## 3. Travel Project Notification Mapping (Detail 5 Event)

### 3.1 `travel.project_request_submitted`
- **Business Purpose:** Memberi tahu tim operasional Travel (`HR/GA HO` / `HRD`) bahwa ada pengajuan **Project Travel Request** baru yang masuk antrean `pending` untuk segera ditinjau/disetujui.
- **Trigger Aktual (`[VERIFIED IN CODE]`):** `TravelRequestController::store()` setelah `TravelRequestService::createProjectTravelRequest()` berhasil commit (`source_type = 'project'`, `status = 'pending'`).
- **Actor:** Pemohon (`auth()->user()` — umumnya role `HR/GA Site` dengan `travel.site-request`, atau `HRD`/`travel.manage`).
- **Recipient:**
  - **Configured `TO`/`CC` (Notification Settings):** Tim `HR/GA HO` / `HRD` yang didaftarkan admin di `/admin/notification-settings`.
  - **Dynamic `CC` (Opsional/Konfirmasi):** `$travelRequest->creator` (salinan konfirmasi pengajuan untuk pemohon).
- **Kondisi Pengiriman:** `TravelRequest` berhasil tersimpan dengan `source_type === 'project'` dan `status === 'pending'`, serta setting aktif dengan minimal 1 `TO` valid.
- **Kondisi Tidak Boleh Dikirim:** Validasi form gagal/rollback, `source_type !== 'project'`, master toggle nonaktif, atau tidak ada penerima `TO` valid.
- **Template Data:** `request_number`, `project_name`, `cost_center`, `travel_category`, `origin`, `destination`, `departure_date`, `return_date`, `passenger_count`, `services_summary`, `creator_name`, `submitted_at`.
- **Potensi Duplikasi & Idempotency:** Double-submit form dicegah oleh kunci `forEventRun('travel', 'project_request_submitted', 'submitted', 'travel_request', $tr->id)`.
- **Dampak Jika Gagal:** Pengajuan Travel Request **tetap tersimpan** di database dan tetap terlihat di antrean `/travel/requests`; hanya email pemberitahuan yang tercatat `failed` pada Delivery Log.

### 3.2 `travel.spd_synced_to_travel`
- **Business Purpose:** Memberi tahu tim operasional Travel (`HR/GA HO` / `HRD`) bahwa sebuah SPD yang telah disetujui penuh (`approved`) telah otomatis masuk ke antrean Travel Request dan siap diproses inquiry/booking-nya.
- **Trigger Aktual (`[VERIFIED IN CODE]`):** `TravelRequestService::syncFromApprovedSpd()` **khusus** pada cabang pembuatan record baru (`$travelRequest->wasRecentlyCreated === true`), dipicu oleh `SpdObserver` → `SyncApprovedSpdToTravelJob`.
- **Actor:** Sistem (`Scheduler/System` / `$spd->creator` sebagai referensi pembuat SPD; `triggered_by = null` atau `$spd->created_by`).
- **Recipient:**
  - **Configured `TO`/`CC` (Notification Settings):** Tim `HR/GA HO` / `HRD`.
  - **Dynamic `CC` (Opsional/Konfirmasi):** `$spd->employee?->user` (traveler) dan/atau `$spd->creator` (HR pembuat SPD) — *perlu konfirmasi apakah mereka cukup menerima `SpdApprovalResultNotification` saja agar tidak menerima 2 email berdekatan*.
- **Kondisi Pengiriman:** Hanya ketika `syncFromApprovedSpd()` **membuat** `TravelRequest` baru (`source_type = 'spd'`, `is_auto_synced = true`).
- **Kondisi Tidak Boleh Dikirim:** Ketika `syncFromApprovedSpd()` menemukan `$existing` / `$locked` yang sudah ada (mis. retry job atau re-sync passenger), saat `$spd->status !== 'approved'`, atau saat `mergeApprovedSpds()` dipanggil manual oleh HR/GA HO sendiri.
- **Template Data:** `request_number`, `spd_number`, `project_name`, `traveler_name`, `origin`, `destination`, `departure_date`, `return_date`, `services_summary`, `synced_at`.
- **Potensi Duplikasi & Idempotency:** `SyncApprovedSpdToTravelJob` memiliki `$tries = 3`. Kunci `forEventRun('travel', 'spd_synced_to_travel', 'synced', 'spd', $spd->id)` menjamin maksimal **1 email per SPD** meskipun job di-retry atau dipicu ulang.
- **Dampak Jika Gagal:** Sinkronisasi `TravelRequest` **tetap berhasil**; gagal kirim email tercatat di `notification_delivery_logs` dan tidak menggagalkan job sinkronisasi (`try/catch` terisolasi).

### 3.3 `travel.request_approved`
- **Business Purpose:** Memberi tahu pemohon/requestor bahwa `TravelRequest` telah disetujui oleh `HR/GA HO` dan siap memasuki tahap *vendor inquiry* / pemesanan.
- **Trigger Aktual (`[VERIFIED IN CODE]`):** `TravelRequestController::approve()` setelah `$travelRequest->update(['status' => 'approved', ...])`.
- **Actor:** Penyetuju `HR/GA HO` (`HRD` atau user dengan `travel.manage`).
- **Recipient:**
  - **Dynamic `TO`:** `$travelRequest->creator` (pembuat Project Travel atau HR pembuat SPD).
  - **Dynamic `CC` (Opsional/Konfirmasi):** Employee traveler pada `$travelRequest->spd?->employee?->user` atau `passengers` internal (jika berbeda dengan `creator`).
  - **Configured `TO`/`CC`:** Daftar tambahan/audit internal dari `Notification Settings` (mis. `GA HO` supervisor).
- **Kondisi Pengiriman:** Status sebelumnya `pending` (atau `in_inquiry` tanpa inquiry) dan berhasil berubah ke `approved`.
- **Kondisi Tidak Boleh Dikirim:** Otorisasi gagal (`403`), status tidak valid untuk approve, atau `status` sudah `approved`.
- **Template Data:** `request_number`, `source_type_label`, `project_name`, `origin`, `destination`, `departure_date`, `return_date`, `approved_by`, `approved_at`.
- **Idempotency:** `forEventRun('travel', 'request_approved', 'approved', 'travel_request', $tr->id)` — tepat 1 kali per `TravelRequest`.
- **Dampak Jika Gagal:** Status `TravelRequest` tetap `approved`; error tercatat di `notification_delivery_logs`.

### 3.4 `travel.request_revision_requested`
- **Business Purpose:** Menyampaikan catatan perbaikan dari `HR/GA HO` kepada pemohon agar data penumpang/rute/dokumen segera diperbaiki.
- **Trigger Aktual (`[VERIFIED IN CODE]`):** `TravelRequestController::requestRevision()` setelah `$travelRequest->update(['notes' => ...])`.
- **Actor:** Reviewer `HR/GA HO` (`HRD` atau `travel.manage`).
- **Recipient:**
  - **Dynamic `TO`:** `$travelRequest->creator`.
  - **Configured `CC`:** Daftar `CC` dari `Notification Settings`.
- **Kondisi Pengiriman:** Catatan revisi valid (`min:5`) dan berhasil tersimpan ke `TravelRequest`.
- **Kondisi Tidak Boleh Dikirim:** Validasi gagal (`revision_notes < 5` karakter) atau otorisasi ditolak (`403`).
- **Template Data:** `request_number`, `source_type_label`, `project_name`, `revision_notes`, `reviewed_by`, `reviewed_at`.
- **Potensi Duplikasi & Idempotency:** **Perhatian Khusus (`[VERIFIED IN CODE]`):** `requestRevision()` tidak mengubah kolom `status`, sehingga `HR/GA HO` dapat mengirim catatan revisi lebih dari 1 kali untuk satu `TravelRequest`. Jika hanya memakai `entity_id = $tr->id`, revisi ke-2 akan ditolak `DuplicateDeliveryRequestException`. Oleh karena itu, kunci idempotency harus menyertakan penanda unik per aksi revisi (mis. `revision_{timestamp_bucket}` atau hash konten revisi + `bucketSeconds` / urutan revisi).
- **Dampak Jika Gagal:** Catatan revisi tetap tersimpan di `travel_requests.notes` dan `system_activity_logs`.

### 3.5 `travel.request_cancelled`
- **Business Purpose:** Menginformasikan pembatalan `TravelRequest` (termasuk pembatalan otomatis `child bookings` dan `Spd` terkait bila ada) kepada pemohon, traveler, dan tim operasional Travel.
- **Trigger Aktual (`[VERIFIED IN CODE]`):** `TravelRequestController::cancel()` **hanya setelah** `DB::transaction()` commit sukses (`status` menjadi `'cancelled'`).
- **Actor:** Pembatal (`travel.manage`, `HRD`, `GA HO`, `Super Admin`, `Admin`, `System Administrator` sesuai `TravelRequestPolicy::cancel()`).
- **Recipient:**
  - **Dynamic `TO`:** `$travelRequest->creator`.
  - **Dynamic `CC`:** Traveler (`spd.employee.user` / `passengers` internal yang memiliki email, bila berbeda dari `creator`).
  - **Configured `TO`/`CC`:** Tim `HR/GA HO` dari `Notification Settings`.
- **Kondisi Pengiriman:** Transaksi pembatalan berhasil (tidak melempar `DomainException` akibat tiket terverifikasi/Travel Order).
- **Kondisi Tidak Boleh Dikirim:** `TravelRequest` sudah berstatus `completed`/`cancelled`, pembatalan ditolak karena `hasVerifiedTicketsOrOrders()`, atau rollback transaksi.
- **Template Data:** `request_number`, `source_type_label`, `project_name`, `cancellation_reason`, `cancelled_by`, `cancelled_at`.
- **Idempotency:** `forEventRun('travel', 'request_cancelled', 'cancelled', 'travel_request', $tr->id)` — tepat 1 kali per `TravelRequest`.
- **Dampak Jika Gagal:** Pembatalan transaksi di database tetap sah dan tercatat di `system_activity_logs`.

---

## 4. SPD Existing Notification Mapping

`[VERIFIED IN CODE]` Audit mendalam terhadap dua class Laravel Notification yang sudah ada:

| Aspek | `SpdApprovalResultNotification` | `SpdReportNotification` |
|---|---|---|
| **Queue & Channel** | `implements ShouldQueue`, `via() => ['mail']` | `implements ShouldQueue`, `via() => ['mail']` |
| **Pengirim** | `getNotificationMailbox()` (`eims-notification@rapidinfrastruktur.com`) via `MailMessage->from()` & `sender()` | `getNotificationMailbox()` (`eims-notification@rapidinfrastruktur.com`) via `MailMessage->from()` & `sender()` |
| **Penerima (`toMail`)** | `User::routeNotificationForMail()`: `$employee->email ?? $user->email ?? $vendor->email`.<br>- `store()` → `$spd->manager?->user`<br>- `approve()` stage 1 → `$spd->approvalDocument?->user`<br>- `approve()` stage 2 → `$spd->creator` & `$spd->employee?->user` (dedup)<br>- `reject()` → `$spd->creator` | `User::routeNotificationForMail()`.<br>- `store()` → `$spdReport->spd?->manager?->user`<br>- `approve()` → `$spdReport->employee?->user` & `$spdReport->spd?->creator` (dedup)<br>- `reject()` → `$spdReport->employee?->user` |
| **Lampiran** | PDF `hr.spds.pdf` (`spd-{id}.pdf`) | PDF `hr.spd-reports.pdf` (`spd-report-{id}.pdf`) + file `$report->expense_evidence` (disk `public`) |
| **Signed URL** | `URL::temporarySignedRoute('spd.approvals.email-confirm', now()->addDays(7), ['spd' => $spd->id, 'stage' => $stage])` | `URL::temporarySignedRoute('spd-report-approvals.email-confirm', now()->addDays(7), ['spdReport' => $report->id])` |
| **Delivery Log Terpusat** | **Tidak tercatat** di `notification_delivery_logs` | **Tidak tercatat** di `notification_delivery_logs` |

### Evaluasi Strategi Integrasi SPD Existing (Opsi A vs B vs C)
- **Opsi A — Pertahankan Laravel Notification untuk SPD/SPD Report di Phase 6.2 *(Rekomendasi)*:**
  - *Konsekuensi Teknis:* Nol risiko merusak tombol *signed URL* 7 hari dan lampiran PDF/storage pada workflow HR SPD yang sudah berjalan stabil. `InternalNotificationDispatcher` Phase 6.1 saat ini belum memiliki dukungan attachment file/PDF generik dan belum merender tombol CTA HTML khusus di dalam template dinamis.
  - *Konsekuensi Bisnis:* Workflow approval Manager & Cost Control tetap 100% identik dan aman; namun riwayat pengiriman `SpdApprovalResultNotification` belum muncul di tab `Delivery Logs` `/admin/system-activity-logs` dan belum memakai toggle master / CC dari Notification Settings.
- **Opsi B — Adapter Attachment pada `InternalNotificationDispatcher`:**
  - *Konsekuensi:* Membutuhkan penambahan parameter `attachments` (binary/storage) + `action_button` (`approval_url`) pada `InternalNotificationDispatcher` & `SendInternalNotificationEmailJob` (tanpa mengizinkan admin menghapus/mengubah `approval_url` di template). Lebih cocok sebagai fase terpisah (Phase 6.3 / enhancement setelah Phase 6.2 Travel Request stabil).
- **Opsi C — Dual-Write Log Saja (Listener `NotificationSent`):**
  - *Konsekuensi:* Dapat mencatat delivery log pasca-kirim Laravel Mail tanpa mengubah flow SPD, namun tidak memberi kendali master toggle atau `resolveCombinedRecipients()`.

---

## 5. SPD → Travel Request Notification Mapping

`[VERIFIED IN CODE]` & `[VERIFIED BY TEST]` (`SpdTravelRequestSeparationTest`):
- `SpdObserver` hanya memicu `SyncApprovedSpdToTravelJob` ketika `$spd->status` menjadi `'approved'`.
- Pada titik yang sama (`SpdApprovalController::approve()` stage `pending_document`), sistem **sudah** mengirim `SpdApprovalResultNotification` (`result='approved'`, `stage='cost_control'`) kepada **`$spd->creator`** (HR) dan **`$spd->employee?->user`** (Traveler).
- **Kesimpulan Batas Event:**
  - `SpdApprovalResultNotification` ditujukan untuk **Pembuat SPD & Karyawan** (memberitahukan bahwa dokumen SPD telah disetujui Cost Control).
  - `travel.spd_synced_to_travel` ditujukan untuk **Tim Operasional Travel (`HR/GA HO`)** (memberitahukan bahwa sebuah `TravelRequest` baru `TR-YYYYMM-XXXX` hasil sinkronisasi SPD telah siap diproses pemesanan tiket/hotelnya).
  - Dengan memisahkan target penerima (`HR/GA HO` via configured `TO` untuk `spd_synced_to_travel`, dan `Creator + Employee` untuk `SpdApprovalResultNotification`), **tidak terjadi email ganda yang membingungkan** meskipun dipicu dari persetujuan SPD yang sama.

---

## 6. Notification Business Matrix

| Event | Trigger | Actor | Recipient (`Dynamic` + `Configured`) | Channel | Condition | Template Data | Idempotency |
|---|---|---|---|---|---|---|---|
| `travel.project_request_submitted` | `TravelRequestController@store` (`source_type='project'`) | `HR/GA Site` / `HRD` (`created_by`) | **TO (Config):** `HR/GA HO`<br>**CC (Dyn):** `creator`<br>**CC (Config):** Optional | `email` | `$tr->source_type === 'project'` & setting active & valid `TO` | `request_number`, `project_name`, `cost_center`, `travel_category`, `origin`, `destination`, `departure_date`, `return_date`, `passenger_count`, `services_summary`, `creator_name`, `submitted_at` | `forEventRun(..., 'submitted', 'travel_request', $tr->id)` |
| `travel.spd_synced_to_travel` | `TravelRequestService::syncFromApprovedSpd` (hanya saat baru dibuat) | System (`SpdObserver` / `SyncApprovedSpdToTravelJob`) | **TO (Config):** `HR/GA HO`<br>**CC (Config):** Optional<br>*(Dyn CC opsional — lihat Sec. 11)* | `email` | `$tr->wasRecentlyCreated === true` & setting active & valid `TO` | `request_number`, `spd_number`, `project_name`, `traveler_name`, `origin`, `destination`, `departure_date`, `return_date`, `services_summary`, `synced_at` | `forEventRun(..., 'synced', 'spd', $spd->id)` |
| `travel.request_approved` | `TravelRequestController@approve` | `HRD` / `travel.manage` | **TO (Dyn):** `creator`<br>**CC (Dyn):** Traveler (`spd.employee` / internal `passengers`)<br>**TO/CC (Config):** Optional | `email` | Status berubah ke `'approved'` & setting active & valid `TO` | `request_number`, `source_type_label`, `project_name`, `origin`, `destination`, `departure_date`, `return_date`, `approved_by`, `approved_at` | `forEventRun(..., 'approved', 'travel_request', $tr->id)` |
| `travel.request_revision_requested` | `TravelRequestController@requestRevision` | `HRD` / `travel.manage` | **TO (Dyn):** `creator`<br>**CC (Config):** Optional | `email` | `revision_notes` tersimpan & setting active & valid `TO` | `request_number`, `source_type_label`, `project_name`, `revision_notes`, `reviewed_by`, `reviewed_at` | Key unik per aksi revisi (`event_name` / token per revisi + `travel_request_id`) |
| `travel.request_cancelled` | `TravelRequestController@cancel` (setelah commit transaksi) | `HRD` / `GA HO` / `Admin` (`TravelRequestPolicy::cancel`) | **TO (Dyn):** `creator`<br>**CC (Dyn):** Traveler<br>**TO/CC (Config):** `HR/GA HO` | `email` | Status berubah ke `'cancelled'` setelah commit & setting active & valid `TO` | `request_number`, `source_type_label`, `project_name`, `cancellation_reason`, `cancelled_by`, `cancelled_at` | `forEventRun(..., 'cancelled', 'travel_request', $tr->id)` |

---

## 7. Recipient & Role Mapping

### 7.1 Aturan Resolusi Combined (`NotificationSettingService::resolveCombinedRecipients()`)
1. **Dynamic Recipients (`TO`/`CC`):** Diambil dari relasi transaksi (`$travelRequest->creator`, `$spd->employee?->user`, `$travelRequest->passengers()->with('employee.user')`) menggunakan aturan `employee?->email ?? user?->email` (tidak pernah memakai email vendor eksternal!).
2. **Static Recipients (`TO`/`CC`):** Diambil dari `notification_recipients` (`is_active = true`) yang dikelola `System Administrator` di `/admin/notification-settings`.
3. **Deduplikasi & Prioritas:** Alamat email dinormalisasi (`strtolower(trim())`), divalidasi RFC, dan dideduplikasi lintas `TO` dan `CC` dengan **prioritas mutlak pada `TO`**.
4. **Role-Based Mapping (`[VERIFIED IN CODE]`):**
   - `HR/GA Site`: memiliki `travel.site-request`, membuat `source_type = 'project'`.
   - `HRD` / `travel.manage`: memproses central travel queue (`approve`, `requestRevision`, `mergeSpds`, `inquiry`, `booking`).
   - `GA HO`: mengelola RFP (`travel.rfp-*`) dan dapat membatalkan request (`cancel`).
   - `System Administrator`: mengelola `Notification Settings` dan memantau `Delivery Logs`.
5. **Perilaku Saat Tidak Ada Penerima `TO` Valid (`[VERIFIED IN CODE]`):**
   - `resolveCombinedRecipients()` mengembalikan `is_deliverable = false` dan `failure_reason`.
   - `InternalNotificationDispatcher` mencatat baris `NotificationDeliveryLog` dengan `status = 'failed'`, `graph_status = 'cancelled_no_active_to_recipients'` (atau `cancelled_setting_inactive`), dan **tidak mendispatch `SendInternalNotificationEmailJob`**.
   - Transaksi bisnis utama (`store`, `approve`, `cancel`, `SyncApprovedSpdToTravelJob`) **tetap berjalan sukses tanpa error**.

---

## 8. Template & Content Mapping

Seluruh template event di bawah ini menggunakan `NotificationTemplateRenderer` (Subject `<= 200`, Intro/Outro `<= 2000`, HTML escaping penuh, CR/LF stripping, plus tabel detail HTML read-only yang dikendalikan oleh kode aplikasi). **Tidak ada data sensitif** (seperti `nik_ktp`, `password`, `token`, atau nilai nominal RFP vendor) yang dimasukkan ke placeholder template email.

| Event | Rekomendasi Default Subject | Rekomendasi Intro & Outro | Placeholder Whitelist Tambahan yang Dibutuhkan |
|---|---|---|---|
| `travel.project_request_submitted` | `[EIMS] Pengajuan Travel Request Baru: {{request_number}} ({{project_name}})` | **Intro:** `Permintaan perjalanan dinas proyek {{request_number}} telah diajukan oleh {{creator_name}} dan menunggu peninjauan HR/GA HO.`<br>**Outro:** `Silakan buka menu Travel Requests pada EIMS untuk meninjau detail peserta dan memproses persetujuan.` | `request_number`, `project_name`, `cost_center`, `travel_category`, `origin`, `destination`, `departure_date`, `return_date`, `passenger_count`, `services_summary`, `creator_name`, `submitted_at` |
| `travel.spd_synced_to_travel` | `[EIMS] SPD Disetujui Masuk Antrean Travel: {{request_number}} ({{spd_number}})` | **Intro:** `Dokumen SPD {{spd_number}} atas nama {{traveler_name}} (Proyek {{project_name}}) telah disetujui penuh dan otomatis disinkronkan ke Travel Request {{request_number}}.`<br>**Outro:** `Mohon tim HR/GA HO menindaklanjuti pemrosesan vendor inquiry atau pemesanan melalui EIMS.` | `request_number`, `spd_number`, `project_name`, `traveler_name`, `origin`, `destination`, `departure_date`, `return_date`, `services_summary`, `synced_at` |
| `travel.request_approved` | `[EIMS] Travel Request Disetujui: {{request_number}}` | **Intro:** `Permintaan perjalanan {{request_number}} ({{project_name}}) telah disetujui oleh {{approved_by}} pada {{approved_at}}.`<br>**Outro:** `Permintaan kini siap diproses ke tahap pemesanan vendor oleh tim HR/GA HO.` | `request_number`, `source_type_label`, `project_name`, `origin`, `destination`, `departure_date`, `return_date`, `approved_by`, `approved_at` |
| `travel.request_revision_requested` | `[EIMS] Permintaan Revisi Travel Request: {{request_number}}` | **Intro:** `Permintaan perjalanan {{request_number}} ({{project_name}}) dikembalikan untuk revisi oleh {{reviewed_by}}.`<br>**Outro:** `Harap segera menindaklanjuti catatan revisi di atas dan memperbarui data melalui EIMS.` | `request_number`, `source_type_label`, `project_name`, `revision_notes`, `reviewed_by`, `reviewed_at` |
| `travel.request_cancelled` | `[EIMS] Travel Request Dibatalkan: {{request_number}}` | **Intro:** `Permintaan perjalanan {{request_number}} ({{project_name}}) telah dibatalkan oleh {{cancelled_by}} pada {{cancelled_at}}.`<br>**Outro:** `Seluruh pemesanan terkait yang belum terverifikasi ikut dibatalkan secara otomatis.` | `request_number`, `source_type_label`, `project_name`, `cancellation_reason`, `cancelled_by`, `cancelled_at` |

---

## 9. Attachment & Signed URL Strategy

- **5 Event Baru `TravelRequest`:** Tidak memerlukan lampiran PDF maupun signed URL aksi langsung (`core_body_html` berisi tabel ringkasan rute, jadwal, proyek, dan catatan revisi/pembatalan yang di-escape aman).
- **SPD & SPD Report (`SpdApprovalResultNotification` & `SpdReportNotification`):**
  - Tetap menggunakan mekanisme Laravel Notification existing di Phase 6.2 agar **lampiran PDF** (`hr.spds.pdf` / `hr.spd-reports.pdf`), **lampiran bukti pengeluaran** (`expense_evidence`), serta **Signed URL 7 hari** (`spd.approvals.email-confirm` / `spd-report-approvals.email-confirm`) **tidak berubah sedikit pun**.
  - `[RECOMMENDATION]` Jika di masa depan (Phase 6.3+) SPD ingin disatukan ke `notification_delivery_logs`, tambahkan *optional attachment spec* dan *protected CTA link* pada `InternalNotificationDispatcher`.

---

## 10. Idempotency & Duplicate Prevention Analysis

| Skenario Potensi Duplikasi | Penanganan Teknis yang Dipetakan |
|---|---|
| **1. SPD `approved` memicu notifikasi SPD sekaligus `spd_synced_to_travel`** | Pemisahan target penerima: `SpdApprovalResultNotification` dikirim ke `creator + employee`, sedangkan `spd_synced_to_travel` dikirim ke `HR/GA HO` (configured `TO`). |
| **2. Satu SPD menghasilkan lebih dari satu `TravelRequest`** | `[VERIFIED IN CODE]` & `[VERIFIED BY TEST]` Sudah dicegah oleh `unique` constraint `travel_requests.spd_id`, pengecekan pivot `travel_request_spds`, dan `lockForUpdate()` di `TravelRequestService::syncFromApprovedSpd()`. |
| **3. `SyncApprovedSpdToTravelJob` dijalankan ulang / retry (`$tries = 3`)** | Notifikasi `spd_synced_to_travel` hanya dipicu jika `$travelRequest->wasRecentlyCreated === true` **dan** dilindungi kunci idempotency `forEventRun('travel', 'spd_synced_to_travel', 'synced', 'spd', $spd->id)`. |
| **4. Tombol `approve()` / `cancel()` diklik ganda secara bersamaan** | Controller memeriksa guard status sebelum update (`pending` -> `approved`; non-cancelled -> `cancelled`), dan kunci `forEventRun(..., $tr->id)` menjamin maksimal 1 delivery log per `TravelRequest`. |
| **5. `TravelRequest` diperbarui setelah sinkronisasi (mis. `mergeApprovedSpds()` atau `syncPassengersForRequest()`)** | `mergeApprovedSpds()` dan `syncPassengersForRequest()` **tidak** memicu `travel.spd_synced_to_travel`. |
| **6. `requestRevision()` dipanggil lebih dari sekali pada `TravelRequest` yang sama** | Karena status tetap sama saat revisi berulang, idempotency key menggunakan bucket waktu / hash catatan revisi (mis. `forEventRun(..., "revision_" . substr(sha1($notes), 0, 8) . "_" . floor(time()/60), ...)`), sehingga double-click dalam 1 menit ditolak, namun revisi baru dengan alasan berbeda di waktu berbeda tetap terkirim. |

---

## 11. Business Decisions Required (`[DECISION REQUIRED]`)

Sebelum memasuki **Phase 6.2.3 (Technical Design)** dan implementasi, mohon konfirmasi atas **4 poin keputusan bisnis** berikut:

1. **Cakupan Migrasi SPD Existing di Phase 6.2:**
   - **Opsi 1 *(Direkomendasikan)*:** Phase 6.2 fokus pada **5 event baru `TravelRequest`** melalui `InternalNotificationDispatcher`, sementara `SpdApprovalResultNotification` & `SpdReportNotification` tetap berjalan stabil dengan Laravel Notification (PDF + Signed URL 7 hari).
   - **Opsi 2:** Memperluas `InternalNotificationDispatcher` agar mendukung lampiran PDF & tombol Signed URL sekaligus memigrasikan `SpdApprovalResultNotification` pada Phase 6.2.
2. **Penerima `CC` Otomatis pada `travel.spd_synced_to_travel`:**
   - Apakah pada event `spd_synced_to_travel`, cukup mengirim ke `HR/GA HO` (configured `TO`/`CC`), atau juga meng-CC `creator` / `employee` (mengingat mereka baru saja menerima `SpdApprovalResultNotification` saat Cost Control menyetujui SPD)?
3. **Penerima `CC` pada `travel.project_request_submitted`:**
   - Apakah pemohon (`creator`) perlu menerima salinan email (`CC` dinamis) saat berhasil submit Project Travel Request, atau cukup `HR/GA HO` sebagai penerima?
4. **Status Default `is_active` pada `notification_settings` saat Sync Pertama:**
   - Apakah kelima tipe notifikasi baru ini disinkronkan dengan `is_active = true` secara default (dengan catatan pengiriman tetap aman/tidak terjadi sebelum System Administrator mengisi minimal 1 penerima `TO` aktif pada notifikasi yang butuh configured `TO`), atau diset `is_active = false` sampai diaktifkan manual oleh System Administrator?

---

## 12. Recommended Technical Design Direction for Phase 6.2.3

Apabila keputusan bisnis di Seksi 11 telah disetujui, rancangan teknis Phase 6.2.3 akan mencakup:
1. Pendaftaran 5 definisi event pada `NotificationTypeRegistry` (`auto_sync => true`, `supports_event => true`, `supports_template => true`, `supports_schedule => false`, `supports_threshold => false`).
2. Pembuatan class helper/notifier terpusat (mis. `TravelRequestNotificationService`) yang membangun `core_body_html`, `template_data`, `dynamic_to`/`dynamic_cc`, dan `idempotency_key` tanpa mengubah formula/alur transaksi `TravelRequestService`.
3. Integrasi non-blocking (`try/catch` + `Log::warning` pada kegagalan tak terduga) di `TravelRequestController` (`store`, `approve`, `requestRevision`, `cancel` pasca-commit) dan `SyncApprovedSpdToTravelJob` / `TravelRequestService::syncFromApprovedSpd()` (pasca-commit saat `wasRecentlyCreated`).
4. Pengujian Feature & Unit lengkap menggunakan `Http::fake()`, `Mail::fake()`, dan `Queue::fake()` tanpa menyentuh `mia@rapidinfrastruktur.com`.
