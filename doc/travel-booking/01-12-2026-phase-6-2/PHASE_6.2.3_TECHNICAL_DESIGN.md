# PHASE 6.2.3 — TECHNICAL DESIGN SPECIFICATION
## Travel Project & SPD Notification Integration

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.2.3 (Technical Design)  
**Tanggal:** `2026-12-01` (`01-12-2026`)  
**Mode:** **STRICTLY READ-ONLY TECHNICAL DESIGN** *(tidak mengubah source code, database, migration, seeder, `.env`, queue config, maupun Production)*  
**Status:** **WAITING FOR IMPLEMENTATION APPROVAL (PHASE 6.2.4 GATE)**  
**Dokumen Acuan:**
- [PHASE_6.2.1_TRAVEL_PROJECT_SPD_INVESTIGATION.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-2/PHASE_6.2.1_TRAVEL_PROJECT_SPD_INVESTIGATION.md)
- [PHASE_6.2.2_BUSINESS_NOTIFICATION_MAPPING.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-2/PHASE_6.2.2_BUSINESS_NOTIFICATION_MAPPING.md)
- [PHASE_6.1.5_TECHNICAL_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-1/PHASE_6.1.5_TECHNICAL_DESIGN.md)
- [PHASE_6.1.6_IMPLEMENTATION_READINESS_REVIEW.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-1/PHASE_6.1.6_IMPLEMENTATION_READINESS_REVIEW.md)
- [PHASE_6.1_FINAL_IMPLEMENTATION_AND_AUDIT_REPORT.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-1/PHASE_6.1_FINAL_IMPLEMENTATION_AND_AUDIT_REPORT.md)
- [PHASE_6.1_POST_MIGRATION_VERIFICATION.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/01-12-2026-phase-6-1/PHASE_6.1_POST_MIGRATION_VERIFICATION.md)

---

## 1. Executive Summary

Dokumen ini menetapkan rancangan teknis terperinci untuk mengintegrasikan **5 event notifikasi internal `TravelRequest`** (mencakup jalur **Project Travel** dan **SPD Auto-Sync**) ke dalam fondasi **Dynamic Notification Management (Phase 6.1)** tanpa merombak alur bisnis, otorisasi, mekanisme sinkronisasi SPD, notifikasi SPD eksisting, maupun komunikasi vendor Microsoft Graph.

Inti keputusan desain teknis yang telah dikunci sesuai keputusan bisnis Phase 6.2.2:
1. **Preservasi Mutlak Notifikasi SPD Eksisting:** `SpdApprovalResultNotification` dan `SpdReportNotification` **tidak disentuh** dan tetap berjalan melalui Laravel Notification lengkap dengan lampiran PDF DomPDF, bukti pengeluaran (`expense_evidence`), serta *Signed URL* bermasa berlaku 7 hari.
2. **Onboarding 5 Event Baru via Engine Phase 6.1:**
   - `travel.project_request_submitted`
   - `travel.spd_synced_to_travel`
   - `travel.request_approved`
   - `travel.request_revision_requested`
   - `travel.request_cancelled`
   Seluruhnya didaftarkan pada `NotificationTypeRegistry` dan dieksekusi melalui orkestrator tipis `TravelRequestNotificationService` → `InternalNotificationDispatcher` → `SendInternalNotificationEmailJob` (`ShouldQueueAfterCommit`) menggunakan mailbox internal `eims-notification@rapidinfrastruktur.com`.
3. **Default Nonaktif (`is_active = false`):** Kelima tipe notifikasi baru disinkronkan secara otomatis ke tabel `notification_settings` dalam kondisi **`is_active = false`** sehingga tidak ada satu pun email baru yang terkirim secara tidak sengaja sebelum System Administrator memeriksa daftar penerima dan mengaktifkannya secara manual.
4. **Non-Blocking Business Guarantee:** Seluruh pemanggilan notifikasi berjalan **setelah transaksi database utama berhasil commit** dan dibungkus proteksi isolasi error (`try/catch (Throwable)`), sehingga kegagalan pengiriman email atau ketiadaan penerima `TO` **tidak pernah** menggagalkan submit, sinkronisasi SPD, approval, revisi, maupun pembatalan Travel Request.
5. **Tanpa Migration Baru:** Struktur database hasil migrasi Phase 6.1 (`000029`) telah memenuhi 100% kebutuhan skema Phase 6.2 (**0 file migrasi tambahan**).

---

## 2. Existing Architecture Compatibility

Tabel berikut membuktikan kepatuhan desain Phase 6.2 terhadap seluruh komponen eksisting yang wajib dipertahankan:

| Area Sistem Eksisting | Status pada Phase 6.2 | Mekanisme Perlindungan Teknis |
|---|---|---|
| `SpdApprovalResultNotification` & `SpdReportNotification` | **100% Tidak Diubah** | File class, controller pemanggil (`SpdController`, `SpdApprovalController`, `SpdReportController`, `SpdReportApprovalController`), Blade view (`emails/spd-approval.blade.php`, `emails/spd-report.blade.php`), PDF DomPDF, `expense_evidence`, dan Signed URL 7 hari tidak disentuh sama sekali. |
| Alur Sinkronisasi `SpdObserver` → `SyncApprovedSpdToTravelJob` → `TravelRequestService::syncFromApprovedSpd()` | **100% Utuh** | Logika query, `DB::transaction()`, `lockForUpdate()`, pembuatan `TravelRequest` (`source_type = 'spd'`, `is_auto_synced = true`), serta pemetaan penumpang Flight/Hotel tidak diubah; hook notifikasi hanya dipanggil pasca-commit ketika `$travelRequest->wasRecentlyCreated === true`. |
| Lifecycle & Status `TravelRequest` | **100% Utuh** | Nilai status (`pending`, `in_inquiry`, `quoted`, `approved`, `booked`, `ticket_issued`, `completed`, `cancelled`), aturan `TravelRequestPolicy`, dan perilaku `requestRevision()` / `cancel()` tidak diubah. |
| Vendor Outstanding Report (VOR) | **100% Utuh** | Definisi `travel.outstanding_report` mempertahankan `'default_active' => true`, jadwal, PDF, penerima, dan parity output 100%. |
| Komunikasi Email Vendor (`mia@rapidinfrastruktur.com`) | **100% Terisolasi** | `MicrosoftGraphMailService` (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, `pollActiveInquiries`, `sendInboundThreadNotification`) tidak diubah dan tidak pernah dipanggil oleh notifikasi internal. |
| Halaman Notification Settings & System Activity Log | **Tanpa Redesign** | Tetap berada di bawah menu `System Administration` (khusus `System Administrator`), menggunakan panel kapabilitas Phase 6.1 yang sudah ada. |

---

## 3. Architecture Overview

Untuk menjaga `TravelRequestController` dan `TravelRequestService` tetap bersih serta menghindari duplikasi kode perakitan konteks template/recipient, diperkenalkan satu domain service terfokus: **`App\Services\Notification\TravelRequestNotificationService`**.

```mermaid
flowchart TD
    subgraph Triggers["Domain Triggers (Existing Flows Preserved)"]
        T1["TravelRequestController::store()\n(source_type = 'project')"]
        T2["TravelRequestService::syncFromApprovedSpd()\n(wasRecentlyCreated === true)"]
        T3["TravelRequestController::approve()"]
        T4["TravelRequestController::requestRevision()"]
        T5["TravelRequestController::cancel()\n(after DB::transaction commit)"]
    end

    subgraph Orchestrator["Phase 6.2 Thin Orchestrator"]
        TRNS["TravelRequestNotificationService\n(Non-blocking try/catch + DB::afterCommit)"]
    end

    subgraph Phase61Engine["Phase 6.1 Dynamic Notification Engine"]
        REG["NotificationTypeRegistry\n(5 New Types, default_active = false)"]
        RES["NotificationSettingService::resolveCombinedRecipients()\n(Dynamic TO/CC + Configured TO/CC)"]
        RND["NotificationTemplateRenderer\n(Placeholder Whitelist + HTML/CRLF Escape)"]
        KEY["NotificationIdempotencyKeyGenerator\n(forEventRun)"]
        DSP["InternalNotificationDispatcher::dispatch()"]
        LOG[("notification_delivery_logs\n(trigger_type = 'event')")]
        JOB["SendInternalNotificationEmailJob\n(ShouldQueueAfterCommit -> Graph API\neims-notification@rapidinfrastruktur.com)"]
    end

    T1 & T2 & T3 & T4 & T5 --> TRNS
    TRNS --> REG
    TRNS --> KEY
    TRNS --> DSP
    DSP --> RES
    DSP --> RND
    DSP --> LOG
    DSP -- "Only if setting is_active & valid TO >= 1" --> JOB
```

---

## 4. Event Implementation Design

### 4.1 Event 1 — `travel.project_request_submitted`
- **Lokasi Trigger:** `App\Http\Controllers\Travel\TravelRequestController::store()` tepat setelah `$travelRequest = $this->service->createProjectTravelRequest($validated, $request->user()->id);` selesai dan sebelum `return redirect(...)`.
- **Guard Kondisi:** Hanya dijalankan apabila `$travelRequest->source_type === 'project'`.
- **Transaction Boundary:** `createProjectTravelRequest()` mengeksekusi `DB::transaction()` secara penuh hingga selesai sebelum mengembalikan `$travelRequest`. Pemanggilan `notifyProjectRequestSubmitted($travelRequest, (int) $request->user()->id)` dieksekusi di luar transaksi (dan tetap dilindungi `DB::afterCommit()` apabila dipanggil dalam transaksi luar).
- **Recipient:**
  - `dynamic_to`: `[]` *(kosong)*
  - `dynamic_cc`: `[]` *(kosong — tidak meng-CC creator sesuai keputusan bisnis)*
  - `configured`: `TO` dan `CC` aktif pada `Notification Settings` (`HR/GA HO`).

### 4.2 Event 2 — `travel.spd_synced_to_travel`
- **Lokasi Trigger:** `App\Services\Travel\TravelRequestService::syncFromApprovedSpd(Spd $spd)` tepat setelah blok `DB::transaction(...)` pembuatan `TravelRequest` selesai mengembalikan objek `$travelRequest`.
- **Guard Kondisi Ketat:**
  1. Cabang early-return `$existing` (baris 29–34) dan cabang `$locked` di dalam transaksi (baris 43–48) mengembalikan record lama di mana `$travelRequest->wasRecentlyCreated === false` → **TIDAK memicu notifikasi**.
  2. Hanya ketika `TravelRequest::create(...)` benar-benar dipanggil (`$travelRequest->wasRecentlyCreated === true` dan `$travelRequest->source_type === 'spd'` serta `$travelRequest->is_auto_synced === true`), barulah `notifySpdSyncedToTravel($spd, $travelRequest)` dipanggil melalui `DB::afterCommit(...)`.
  3. Method `mergeApprovedSpds()` dan `syncPassengersForRequest()` **tidak memanggil** method notifikasi ini.
- **Recipient:**
  - `dynamic_to`: `[]` *(kosong)*
  - `dynamic_cc`: `[]` *(kosong — tidak meng-CC creator maupun employee sesuai keputusan bisnis)*
  - `configured`: `TO` dan `CC` aktif pada `Notification Settings` (`HR/GA HO`).
- **Idempotency:** Berbasis **`$spd->id`** (`forEventRun('travel', 'spd_synced_to_travel', 'synced', 'spd', $spd->id)`), sehingga retry `SyncApprovedSpdToTravelJob` maupun `ReconcileSpdRequestsCommand` dijamin tidak akan pernah mengirim email duplikat untuk SPD yang sama.

### 4.3 Event 3 — `travel.request_approved`
- **Lokasi Trigger:** `App\Http\Controllers\Travel\TravelRequestController::approve()` tepat setelah `$travelRequest->update(['status' => 'approved', ...])` dan pencatatan `SystemActivityLogger` selesai.
- **Guard Kondisi:** Hanya tercapai apabila otorisasi `Gate::authorize('approve', $travelRequest)` lolos dan `$canReview === true` sehingga status benar-benar berubah menjadi `'approved'`.
- **Recipient:**
  - `dynamic_to`: `[Creator]` (`$travelRequest->creator`)
  - `dynamic_cc`: `[Travelers]` (seluruh karyawan internal pelaku perjalanan yang terhubung ke `$travelRequest`)
  - `configured`: `TO` dan `CC` aktif sesuai konfigurasi `Notification Settings`.

### 4.4 Event 4 — `travel.request_revision_requested`
- **Lokasi Trigger:** `App\Http\Controllers\Travel\TravelRequestController::requestRevision()` tepat setelah `$travelRequest->update(['notes' => ...])` dan pencatatan `SystemActivityLogger` selesai.
- **Guard Kondisi:** Validasi `revision_notes` (`required|string|min:5|max:1000`) dan `Gate::authorize('requestRevision', $travelRequest)` telah berhasil.
- **Recipient:**
  - `dynamic_to`: `[Creator]` (`$travelRequest->creator`)
  - `dynamic_cc`: `[]` *(kosong — tidak ada dynamic CC sesuai keputusan bisnis)*
  - `configured`: `TO` dan `CC` aktif sesuai konfigurasi `Notification Settings`.
- **Idempotency Khusus Revisi Berulang:** Menggunakan nomor urut revisi aktual pada dokumen (`revision_{ordinal}`) sehingga setiap klik pengiriman revisi baru memiliki event key unik dan tidak pernah terblokir oleh revisi sebelumnya (dijelaskan rinci pada Seksi 10).

### 4.5 Event 5 — `travel.request_cancelled`
- **Lokasi Trigger:** `App\Http\Controllers\Travel\TravelRequestController::cancel()` tepat **setelah** blok `DB::transaction(...)` berhasil dieksekusi sepenuhnya (sebelum `return redirect(...)->with('success', ...)`).
- **Guard Kondisi:** Apabila di dalam `DB::transaction(...)` terjadi `DomainException` (misal status sudah `completed`/`cancelled`, atau `Booking` sudah memiliki tiket terverifikasi/Travel Order) maupun `Exception` lainnya, eksekusi langsung masuk ke blok `catch` dan redirect error sehingga **notifikasi pembatalan dijamin tidak pernah terpanggil**.
- **Recipient:**
  - `dynamic_to`: `[Creator]` (`$travelRequest->creator`)
  - `dynamic_cc`: `[Travelers]` (karyawan internal pelaku perjalanan pada `$travelRequest`)
  - `configured`: `TO` dan `CC` aktif (`HR/GA HO`) sesuai konfigurasi `Notification Settings`.

---

## 5. Event & Recipient Matrix

| Notification Type Key | Trigger Source | Actor (`triggered_by`) | Dynamic `TO` | Dynamic `CC` | Configured `TO` / `CC` | Default `is_active` |
|---|---|---|---|---|---|---|
| `travel.project_request_submitted` | `TravelRequestController::store()` (`source_type = 'project'`) | `$request->user()->id` | *None* (`[]`) | *None* (`[]`) | `HR/GA HO` (sesuai Notification Settings) | **`false`** |
| `travel.spd_synced_to_travel` | `TravelRequestService::syncFromApprovedSpd()` (`wasRecentlyCreated`) | `$spd->created_by` *(nullable)* | *None* (`[]`) | *None* (`[]`) | `HR/GA HO` (sesuai Notification Settings) | **`false`** |
| `travel.request_approved` | `TravelRequestController::approve()` | `$request->user()->id` | `Creator` | `Traveler(s)` | Mengikuti konfigurasi Notification Settings | **`false`** |
| `travel.request_revision_requested` | `TravelRequestController::requestRevision()` | `$request->user()->id` | `Creator` | *None* (`[]`) | Mengikuti konfigurasi Notification Settings | **`false`** |
| `travel.request_cancelled` | `TravelRequestController::cancel()` *(post-commit)* | `$request->user()->id` | `Creator` | `Traveler(s)` | `HR/GA HO` sesuai konfigurasi Notification Settings | **`false`** |

---

## 6. Notification Registry Design

### 6.1 Perluasan Atribut `default_active` pada `NotificationTypeRegistry`
Pemeriksaan kode aktual `app/Services/Notification/NotificationTypeRegistry.php` (baris 177–186) menunjukkan bahwa `syncRegisteredSettings()` saat ini menginisialisasi baris baru dengan `'is_active' => true`. Agar mendukung keputusan bisnis Phase 6.2 (`is_active = false` untuk 5 tipe baru tanpa mengganggu VOR):
1. Tambahkan atribut metadata `'default_active' => true` sebagai nilai bawaan pada `register()`, `forSetting()`, dan definisi `travel.outstanding_report` (`'default_active' => true`).
2. Ubah baris pembuatan setting baru pada `syncRegisteredSettings()` menjadi:
   ```php
   'is_active' => (bool) ($def['default_active'] ?? true),
   ```
3. Tambahkan helper idempoten `ensureSettingForType(string $module, string $notificationType, string $channel = 'email', ?int $actorUserId = null): ?NotificationSetting` pada `NotificationTypeRegistry` yang memastikan baris `notification_settings` untuk definisi terdaftar sudah terbentuk (dengan `'is_active' => (bool) ($def['default_active'] ?? false)`) apabila event bisnis terpicu sebelum System Administrator pernah membuka halaman `/admin/notification-settings`. Karena mengecek keberadaan baris dengan `lockForUpdate()`, helper ini **tidak pernah menimpa** `is_active` atau `template_config` yang sudah diubah admin.

### 6.2 Konstanta & Definisi Metadata 5 Tipe Baru (`module = 'travel'`, `channel = 'email'`)

Seluruh 5 tipe memiliki kapabilitas seragam:
- `'module' => 'travel'`, `'module_label' => 'Travel Management'`, `'channel' => 'email'`
- `'auto_sync' => true`
- **`'default_active' => false`**
- `'supports_manual' => false`, `'supports_schedule' => false`, **`'supports_event' => true`**, `'supports_threshold' => false`, **`'supports_template' => true`**
- `'allowed_frequencies' => []`, `'threshold_schema' => []`

Rincian nama & deskripsi katalog:
1. **`travel.project_request_submitted`**
   - **Name:** `Project Travel Request Submitted Notification`
   - **Description:** `Notifikasi otomatis ke HR/GA HO saat pengajuan perjalanan proyek (Project Travel Request) baru dikirim.`
2. **`travel.spd_synced_to_travel`**
   - **Name:** `Approved SPD Synced to Travel Queue Notification`
   - **Description:** `Notifikasi otomatis ke HR/GA HO saat dokumen SPD berstatus Approved berhasil disinkronkan menjadi Travel Request baru.`
3. **`travel.request_approved`**
   - **Name:** `Travel Request Approved Notification`
   - **Description:** `Notifikasi otomatis kepada pemohon dan pelaku perjalanan saat Travel Request disetujui oleh HR/GA HO.`
4. **`travel.request_revision_requested`**
   - **Name:** `Travel Request Revision Requested Notification`
   - **Description:** `Notifikasi otomatis kepada pemohon saat HR/GA HO mengirimkan catatan permintaan revisi pada Travel Request.`
5. **`travel.request_cancelled`**
   - **Name:** `Travel Request Cancelled Notification`
   - **Description:** `Notifikasi otomatis kepada pemohon, pelaku perjalanan, dan HR/GA HO saat Travel Request dibatalkan.`

---

## 7. Recipient Resolution Design

Seluruh resolusi penerima wajib didelegasikan ke `NotificationSettingService::resolveCombinedRecipients()` dari Phase 6.1 tanpa membuat resolver tandingan.

### 7.1 Ekstraksi `Creator` (Dynamic `TO`)
Diekstrak oleh `TravelRequestNotificationService::resolveCreatorRecipient(TravelRequest $tr)`:
1. Muat relasi `$tr->loadMissing('creator.employee')`.
2. Ambil `$creator = $tr->creator`. Jika `$creator === null` atau `$creator->isVendor()` bernilai `true`, kembalikan `[]` (perlindungan mutlak agar akun vendor tidak pernah menjadi penerima internal).
3. Ambil alamat email dengan prioritas standar EIMS: `trim((string) ($creator->employee?->email ?: $creator->email ?: ''))`.
4. Ambil nama tampilan: `trim((string) ($creator->employee?->full_name ?: $creator->username ?: $email))`.
5. Jika email kosong atau tidak lolos `filter_var($email, FILTER_VALIDATE_EMAIL)`, kembalikan `[]`; jika valid, kembalikan `[['name' => $name, 'email' => strtolower($email), 'user_id' => $creator->id, 'employee_id' => $creator->employee_id]]`.

### 7.2 Ekstraksi `Traveler(s)` (Dynamic `CC`)
Diekstrak oleh `TravelRequestNotificationService::resolveTravelerRecipients(TravelRequest $tr)` yang mendukung baik jalur tunggal SPD, gabungan (merged) SPD, maupun multi-penumpang Project Travel:
1. Muat relasi `$tr->loadMissing(['spd.employee.user', 'spds.employee.user', 'passengers.employee.user'])`.
2. Kumpulkan seluruh model `Employee` unik (berdasarkan `employee->id`) dari:
   - `$tr->spd?->employee`
   - setiap `$spd->employee` pada koleksi `$tr->spds`
   - setiap `$passenger->employee` pada koleksi `$tr->passengers` (catatan: penumpang tamu/eksternal tanpa `employee_id` diabaikan dengan aman karena tabel `travel_request_passengers` tidak menyimpan kolom email).
3. Untuk setiap `Employee` unik:
   - Ambil email: `$employee->email ?: (($employee->user && !$employee->user->isVendor()) ? $employee->user->email : null)`.
   - Jika valid secara RFC, masukkan ke array kandidat `Dynamic CC` (`['name' => $employee->full_name, 'email' => strtolower($email), 'user_id' => $employee->user?->id, 'employee_id' => $employee->id]`).

### 7.3 Penggabungan, Deduplikasi & Prioritas `TO` oleh `resolveCombinedRecipients()`
1. Jika setting berstatus `is_active === false`, `resolveCombinedRecipients()` langsung mengembalikan `is_deliverable = false` dan `failure_reason = 'Konfigurasi notifikasi sedang dinonaktifkan.'`.
2. Urutan penggabungan: `Dynamic TO` → `Configured Active TO` → `Dynamic CC` → `Configured Active CC`.
3. **Prioritas `TO` atas `CC`:** Apabila `Creator` adalah orang yang sama dengan `Traveler` (misalnya pemohon mengajukan perjalanan untuk dirinya sendiri) atau alamat emailnya juga terdaftar sebagai `Configured CC`, alamat tersebut hanya muncul satu kali di **`TO`** dan otomatis dihapus dari **`CC`**.
4. **Penanganan Tanpa `TO` Valid:** Apabila hasil akhir daftar `TO` kosong (misal pada `project_request_submitted` admin mengaktifkan toggle master tetapi belum menambahkan satu pun penerima `TO` `HR/GA HO`, atau pada `request_revision_requested` akun `Creator` tidak memiliki alamat email dan tidak ada `Configured TO`), `resolveCombinedRecipients()` mengembalikan `is_deliverable = false`.

---

## 8. Template & Placeholder Design

### 8.1 Kompatibilitas dengan `NotificationTemplateRenderer`
- Seluruh nama placeholder menggunakan format `snake_case` alfanumerik (`/^[a-zA-Z0-9_]+$/`) yang 100% kompatibel dengan validator dan renderer `NotificationTemplateRenderer` Phase 6.1.
- **Keamanan Data:** Tidak ada placeholder yang mengekspos `nik_ktp`, nomor paspor, nomor telepon pribadi, kredensial, ataupun nilai kontrak/biaya vendor.
- Selain paragraf `Intro` dan `Outro` yang dapat dikustomisasi admin, `TravelRequestNotificationService` menyusun `core_body_html` berupa tabel HTML ringkas bergaya korporat EIMS (`#1e3a8a` header, seluruh nilai di-escape dengan `e()`) yang tetap dikendalikan kode aplikasi agar informasi inti transaksi tidak pernah hilang.

### 8.2 Daftar Placeholder Resmi & Default Template per Event

#### 1) `travel.project_request_submitted`
- **Allowed Placeholders (11):** `request_number`, `project_name`, `cost_center`, `travel_category`, `origin`, `destination`, `departure_date`, `return_date`, `passenger_count`, `services_summary`, `creator_name`, `submitted_at` *(12 placeholder)*.
- **Default Subject:** `[EIMS] Pengajuan Project Travel Baru: {{request_number}} ({{project_name}})`
- **Default Intro:** `Pengajuan perjalanan proyek baru dengan nomor {{request_number}} telah dikirim oleh {{creator_name}} untuk proyek {{project_name}} dan menunggu peninjauan HR/GA HO.`
- **Default Outro:** `Silakan buka menu Travel Requests pada aplikasi EIMS untuk memeriksa rincian peserta serta memproses persetujuan.`

#### 2) `travel.spd_synced_to_travel`
- **Allowed Placeholders (10):** `request_number`, `spd_number`, `project_name`, `traveler_name`, `origin`, `destination`, `departure_date`, `return_date`, `services_summary`, `synced_at`.
- **Default Subject:** `[EIMS] SPD Approved Masuk Antrean Travel: {{request_number}} ({{spd_number}})`
- **Default Intro:** `Dokumen SPD {{spd_number}} atas nama {{traveler_name}} (Proyek {{project_name}}) telah disetujui penuh dan disinkronkan otomatis menjadi Travel Request {{request_number}}.`
- **Default Outro:** `Silakan tindak lanjuti proses peninjauan dan pemesanan perjalanan melalui antrean Travel Requests di EIMS.`

#### 3) `travel.request_approved`
- **Allowed Placeholders (10):** `request_number`, `source_type_label`, `spd_number`, `project_name`, `origin`, `destination`, `departure_date`, `return_date`, `approved_by`, `approved_at`.
- **Default Subject:** `[EIMS] Travel Request Disetujui: {{request_number}}`
- **Default Intro:** `Permintaan perjalanan {{request_number}} ({{source_type_label}} — Proyek {{project_name}}) telah disetujui oleh {{approved_by}} pada {{approved_at}}.`
- **Default Outro:** `Tim HR/GA HO akan melanjutkan proses permintaan penawaran dan pemesanan kepada vendor perjalanan.`

#### 4) `travel.request_revision_requested`
- **Allowed Placeholders (7):** `request_number`, `source_type_label`, `project_name`, `revision_notes`, `revision_sequence`, `reviewed_by`, `reviewed_at`.
- **Default Subject:** `[EIMS] Permintaan Revisi Travel Request: {{request_number}}`
- **Default Intro:** `Permintaan perjalanan {{request_number}} ({{project_name}}) memerlukan perbaikan data sesuai tinjauan {{reviewed_by}} pada {{reviewed_at}}.`
- **Default Outro:** `Mohon segera menindaklanjuti catatan revisi yang tertera pada ringkasan di atas melalui sistem EIMS.`

#### 5) `travel.request_cancelled`
- **Allowed Placeholders (10):** `request_number`, `source_type_label`, `spd_number`, `project_name`, `origin`, `destination`, `departure_date`, `cancellation_reason`, `cancelled_by`, `cancelled_at`.
- **Default Subject:** `[EIMS] Travel Request Dibatalkan: {{request_number}}`
- **Default Intro:** `Permintaan perjalanan {{request_number}} ({{source_type_label}} — Proyek {{project_name}}) telah dibatalkan oleh {{cancelled_by}} pada {{cancelled_at}}.`
- **Default Outro:** `Apabila perjalanan masih diperlukan, silakan berkoordinasi dengan tim HR/GA untuk pengajuan baru.`

---

## 9. Queue & Transaction Design

1. **Eksekusi Pasca-Commit (`DB::afterCommit`):**
   - Seluruh method publik pada `TravelRequestNotificationService` membungkus pemanggilan `InternalNotificationDispatcher::dispatch()` di dalam `DB::afterCommit(function () { ... })`.
   - Di Laravel, apabila `DB::transactionLevel() === 0` (sudah di luar transaksi, seperti setelah `createProjectTravelRequest()` atau setelah blok `DB::transaction()` pada `cancel()`), callback `DB::afterCommit` langsung dieksekusi saat itu juga. Apabila pemanggil berada di dalam transaksi aktif (`DB::transactionLevel() > 0`), callback ditahan hingga transaksi terluar benar-benar commit — dan dibatalkan otomatis jika terjadi rollback.
2. **Queue Job Pengiriman Email (`SendInternalNotificationEmailJob`):**
   - Mengimplementasikan `ShouldQueue`, `ShouldBeUnique` (`$uniqueFor = 600`), dan `ShouldQueueAfterCommit` dengan `$tries = 3`, `$timeout = 120`, dan `$backoff = [15, 60, 180]`.
   - Hanya didispatch apabila `NotificationDeliveryLog` berstatus `STATUS_QUEUED` (`setting->is_active === true` dan minimal 1 penerima `TO` valid).
3. **Isolasi Kegagalan (`Non-Blocking Error Handling`):**
   - Di dalam callback `DB::afterCommit`, pemanggilan dispatcher dibungkus `try { ... } catch (DuplicateDeliveryRequestException $e) { Log::info(...); } catch (Throwable $e) { Log::error(...); }`.
   - Dengan demikian, error tak terduga apa pun pada subsistem notifikasi **mustahil** melempar HTTP 500 ke layar operator maupun menggagalkan `SyncApprovedSpdToTravelJob`.

---

## 10. Idempotency Design

Seluruh kunci idempotency dihasilkan melalui `NotificationIdempotencyKeyGenerator::forEventRun()` dan diverifikasi secara atomik dengan `lockForUpdate()` + unique index `uk_nlog_delivery_request_key` pada `notification_delivery_logs`:

| Event | Parameter `forEventRun(...)` | Contoh Output `delivery_request_key` | Jaminan Siklus Bisnis |
|---|---|---|---|
| `travel.project_request_submitted` | `('travel', 'project_request_submitted', 'submitted', 'travel_request', $tr->id)` | `event:travel:project_request_submitted:email:submitted:travel_request:105` | Tepat 1 kali sepanjang umur Project Travel Request `#105`. |
| `travel.spd_synced_to_travel` | `('travel', 'spd_synced_to_travel', 'synced', 'spd', $spd->id)` | `event:travel:spd_synced_to_travel:email:synced:spd:42` | **Berbasis `spd_id`:** Retry `SyncApprovedSpdToTravelJob` (`$tries = 3`) atau rekonsiliasi ulang tidak akan pernah membuat email kedua untuk SPD `#42`. |
| `travel.request_approved` | `('travel', 'request_approved', 'approved', 'travel_request', $tr->id)` | `event:travel:request_approved:email:approved:travel_request:105` | Tepat 1 kali saat Travel Request `#105` disetujui oleh HR/GA HO. |
| `travel.request_revision_requested` | `('travel', 'request_revision_requested', 'rev_' . $revisionSequence, 'travel_request', $tr->id)` | `event:travel:request_revision_requested:email:rev_1:travel_request:105`<br>`event:travel:request_revision_requested:email:rev_2:travel_request:105` | **Unik per aksi revisi:** `$revisionSequence` dihitung secara deterministik dari jumlah kemunculan penanda `[Catatan Revisi dari HR/GA HO` pada `$tr->notes` yang baru saja disimpan (`rev_1`, `rev_2`, `rev_3`, dst.). Setiap aksi revisi baru (bahkan di detik yang sama atau dengan teks alasan yang sama) menghasilkan urutan baru sehingga selalu terkirim, sementara eksekusi duplikat pada aksi revisi yang sama tetap tertolak. |
| `travel.request_cancelled` | `('travel', 'request_cancelled', 'cancelled', 'travel_request', $tr->id)` | `event:travel:request_cancelled:email:cancelled:travel_request:105` | Tepat 1 kali saat Travel Request `#105` dibatalkan. |

---

## 11. Delivery Logging Design

Setiap pemanggilan ke `InternalNotificationDispatcher::dispatch()` untuk kelima event di atas mencatat jejak audit ke tabel `notification_delivery_logs`:
- `module = 'travel'`, `notification_type = '<nama_event>'`, `channel = 'email'`, `trigger_type = 'event'`.
- `triggered_by`: User ID aktor yang melakukan tindakan (atau `$spd->created_by` / `null` pada auto-sync).
- `recipients_to_snapshot` & `recipients_cc_snapshot`: Snapshot JSON immutable daftar penerima pada detik kejadian.
- `attachment_meta`: Menyimpan `sender_email` (`eims-notification@rapidinfrastruktur.com`), `sender_name` (`EIMS Notification`), dan `rendered_html_body`.
- `context_meta` *(tersensor otomatis melalui `SystemActivityLogger::redactSensitiveData()`)*:
  ```json
  {
    "event_name": "request_approved",
    "travel_request_id": 105,
    "request_number": "TR-202612-0008",
    "source_type": "project",
    "spd_id": null,
    "project_id": 3
  }
  ```
- **Traceability Saat Nonaktif / Tanpa `TO`:**
  - Jika setting belum diaktifkan admin (`is_active = false`): tercatat `status = 'failed'`, `graph_status = 'cancelled_setting_inactive'`, `error_message = 'Konfigurasi notifikasi sedang dinonaktifkan.'`.
  - Jika setting aktif tetapi tidak ada penerima `TO` valid: tercatat `status = 'failed'`, `graph_status = 'cancelled_no_active_to_recipients'`, beserta `error_message` jelas.
  - Seluruh catatan dapat langsung diperiksa oleh System Administrator pada `/admin/system-activity-logs?tab=delivery_logs` (dengan label trigger `Event Transaksi` yang sudah terpasang sejak Phase 6.1).

---

## 12. Notification Settings UI Design

Tidak ada penambahan menu navigasi maupun redesign tampilan:
1. **Halaman Daftar (`/admin/notification-settings`):**
   - Saat System Administrator membuka halaman ini, `NotificationSettingController::index()` memanggil `$registry->syncRegisteredSettings()`, yang membuat baris untuk kelima tipe baru dengan `module = 'travel'` dan **`is_active = false`**.
   - Pada tabel daftar существующий (`index.blade.php`), kelima tipe tampil rapi di bawah modul `Travel Management` bersama `Vendor Outstanding Report Email Notification`:
     - VOR tetap berstatus badge hijau **`Aktif`** beserta jadwalnya.
     - Kelima tipe baru tampil dengan badge merah **`Nonaktif`** dan tombol cepat **`Aktifkan`** serta **`Kelola`**.
2. **Halaman Detail (`/admin/notification-settings/{setting}`):**
   - Menggunakan mekanisme berbasis kapabilitas (`show.blade.php`) yang sudah dibangun pada Phase 6.1:
     - Menampilkan kartu **Informasi Notifikasi & Master Toggle**.
     - Menampilkan 3 Summary Cards: **Status Kesiapan Penerima**, **Ringkasan Penerima Aktif**, dan **Mode Pemicu (Trigger): Event-Driven** (`supports_schedule = false`, `supports_threshold = false`).
     - Menampilkan kartu **Daftar Penerima Email (TO & CC)** dan **Riwayat Perubahan Konfigurasi (Audit Trail)** di kolom kiri.
     - Menampilkan kartu **Konfigurasi Template Email (Subject, Intro, Outro)** beserta daftar badge placeholder resmi dan tombol **Reset ke Default Sistem** di kolom kanan, serta otomatis **menyembunyikan** kartu Jadwal dan kartu Threshold yang tidak relevan.
3. **Otorisasi:** Tetap dikunci ketat hanya untuk `System Administrator` (`role:System Administrator` + `notification-setting.view` / `notification-setting.manage`).

---

## 13. Security & Mailbox Boundary

1. **Pemisahan Mutlak Mailbox:**
   - Seluruh 5 event baru dikirim eksklusif melalui `MicrosoftGraphMailService::getNotificationMailbox()` (`eims-notification@rapidinfrastruktur.com`).
   - Mailbox operasional vendor (`mia@rapidinfrastruktur.com`) dan seluruh method komunikasi vendor pada `MicrosoftGraphMailService` tidak pernah diakses maupun diubah.
2. **Perlindungan Kebocoran ke Eksternal/Vendor:**
   - Resolver penerima dinamis menolak akun dengan `$user->isVendor() === true` dan tidak pernah membaca kolom email dari tabel `vendors` maupun `vendor_category_contacts`.
3. **Keamanan Konten Email:**
   - Input `revision_notes` dan `cancellation_reason` dari operator di-escape penuh menggunakan `e()` baik di dalam `NotificationTemplateRenderer::renderBodySegment()` maupun pada tabel `core_body_html`, serta dibersihkan dari `\r`/`\n` apabila disisipkan ke `Subject`.

---

## 14. Testing Strategy

Seluruh pengujian pada Phase 6.2.4 wajib dijalankan terisolasi pada SQLite `:memory:` menggunakan `Http::preventStrayRequests()`, `Http::fake()`, `Mail::fake()`, dan `Queue::fake()` (**0 email sungguhan**):

1. **Registry & Default Inactive State Test:**
   - Memastikan kelima tipe terdaftar di `NotificationTypeRegistry` dengan `default_active = false`, `supports_event = true`, `supports_template = true`, `supports_schedule = false`.
   - Memastikan `syncRegisteredSettings()` membuat kelima baris dengan `is_active = false`, mempertahankan VOR dengan `is_active = true`, dan tidak menimpa setting setelah admin mengaktifkannya.
2. **Event Trigger & Post-Commit Test (5 Event):**
   - `store()` (`source_type = 'project'`) memicu `travel.project_request_submitted`.
   - `syncFromApprovedSpd()` memicu `travel.spd_synced_to_travel` hanya saat `TravelRequest` baru dibuat, dan **tidak** memicu ulang pada pemanggilan ke-2 atau saat `mergeApprovedSpds()`.
   - `approve()` memicu `travel.request_approved`.
   - `requestRevision()` memicu `travel.request_revision_requested`.
   - `cancel()` memicu `travel.request_cancelled` setelah commit, dan **tidak** memicu notifikasi bila pembatalan ditolak (`hasVerifiedTicketsOrOrders()`).
   - Simulasi rollback transaksi membuktikan `SendInternalNotificationEmailJob` tidak terkirim sebelum commit.
3. **Exact Recipient Mapping & Deduplication Test:**
   - `project_request_submitted` & `spd_synced_to_travel`: hanya mengirim ke configured `TO`/`CC` (`HR/GA HO`), **tanpa** meng-CC `creator` ataupun `traveler`.
   - `request_approved`: `TO` = `Creator`, `CC` = `Traveler` + configured `CC` (dengan deduplikasi & prioritas `TO` bila `Creator === Traveler`).
   - `request_revision_requested`: `TO` = `Creator`, **tanpa** dynamic `CC`, ditambah configured `CC`.
   - `request_cancelled`: `TO` = `Creator`, `CC` = `Traveler` + configured `TO`/`CC` (`HR/GA HO`).
4. **Inactive Setting, Missing `TO` & Non-Blocking Failure Test:**
   - Saat setting default (`is_active = false`), transaksi bisnis (`store`, `sync`, `approve`, `revision`, `cancel`) sukses 100%, tidak ada queue job yang didispatch, dan log mencatat `cancelled_setting_inactive`.
   - Saat setting aktif tetapi tidak ada `TO` valid (misal belum ada `HR/GA HO` pada `project_request_submitted`), transaksi bisnis tetap sukses dan log mencatat `cancelled_no_active_to_recipients`.
   - Simulasi kegagalan HTTP 500 Microsoft Graph tidak menggagalkan transaksi bisnis utama.
5. **Idempotency & Repeated Revision Test:**
   - Retry `SyncApprovedSpdToTravelJob` untuk `spd_id` yang sama tidak mengirim email ganda.
   - Pemanggilan `requestRevision()` sebanyak 3 kali berturut-turut pada `TravelRequest` yang sama menghasilkan 3 email terpisah (`rev_1`, `rev_2`, `rev_3`) tanpa benturan kunci idempotency.
6. **Full Non-Regression Suite:**
   - Menjalankan suite existing SPD (`SpdApprovalResultNotification` PDF + Signed URL 7 hari), `SpdTravelRequestSeparationTest`, `VendorInquiryTest`, `CategoryEmailGraphTest`, `InboundThreadNotificationTest`, `VendorOutstandingReportDeliveryEngineTest`, dan `Phase61DynamicNotificationEngineTest`.

---

## 15. File Impact Assessment

### 15.1 File Baru yang Direncanakan (2 File)

| File Baru | Tanggung Jawab | Dampak pada Fitur Eksisting | Risiko Regresi |
|---|---|---|---|
| `app/Services/Notification/TravelRequestNotificationService.php` | Merakit penerima dinamis (`Creator`, `Travelers`), placeholder konteks, `core_body_html`, kunci idempotency, serta memanggil `InternalNotificationDispatcher` di dalam `DB::afterCommit` + `try/catch`. | Tidak memengaruhi kode lain bila belum dipanggil; mengisolasi kompleksitas notifikasi dari controller/service Travel. | **Sangat Rendah** |
| `tests/Feature/Notification/Phase62TravelProjectSpdNotificationTest.php` | Pengujian otomatis menyeluruh seluruh skenario Seksi 14. | Hanya berjalan pada environment testing. | **Nol** |

### 15.2 File Eksisting yang Direncanakan Berubah (3 File Aplikasi)

| File Eksisting | Fungsi Saat Ini | Perubahan yang Direncanakan | Alasan Perubahan | Dampak & Risiko Regresi |
|---|---|---|---|---|
| [NotificationTypeRegistry.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/NotificationTypeRegistry.php) | Menyimpan definisi `travel.outstanding_report` & `finance.credit_limit_warning`, serta `syncRegisteredSettings()`. | 1) Menambah dukungan atribut `'default_active'` pada `syncRegisteredSettings()` dan helper `ensureSettingForType()`.<br>2) Mendaftarkan 5 definisi event `travel.*` dengan `'auto_sync' => true` dan `'default_active' => false`. | Agar 5 tipe baru muncul di UI Admin dalam keadaan `Nonaktif` secara default tanpa mengubah perilaku VOR (`default_active = true`). | **Rendah** — Additive; VOR tetap `default_active = true` dan baris eksisting tidak pernah ditimpa. |
| [TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php) | Mengelola `syncFromApprovedSpd()`, `mergeApprovedSpds()`, `createProjectTravelRequest()`, dan `deleteTravelRequest()`. | Menambahkan 1 baris pemanggilan non-blocking `app(TravelRequestNotificationService::class)->notifySpdSyncedToTravel($spd, $travelRequest)` di akhir `syncFromApprovedSpd()` khusus ketika `$travelRequest->wasRecentlyCreated === true`. | Memicu event `travel.spd_synced_to_travel` secara konsisten untuk `SyncApprovedSpdToTravelJob` tanpa mengubah transaksi atau return value `syncFromApprovedSpd()`. | **Rendah** — Berada di luar `DB::transaction()` pembuatan record, dilindungi `try/catch`, dan default setting `is_active = false` menjaga seluruh 25+ test existing tetap hijau. |
| [TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php) | Menangani HTTP action `index`, `create`, `store`, `show`, `mergeSpds`, `approve`, `requestRevision`, `cancel`, `destroy`. | Menambahkan pemanggilan satu baris ke `TravelRequestNotificationService` pasca-commit pada 4 method: `store()` (khusus `project`), `approve()`, `requestRevision()`, dan `cancel()` (setelah blok `DB::transaction` sukses). | Menghubungkan keempat aksi siklus hidup `TravelRequest` ke dispatcher notifikasi internal. | **Rendah** — Dipanggil setelah operasi DB sukses dan dibungkus `try/catch` sehingga redirect, flash message, dan validasi controller tidak berubah. |

### 15.3 File yang Terbukti TIDAK Perlu Diubah
- **Tidak perlu mengubah** `SpdApprovalResultNotification.php`, `SpdReportNotification.php`, `SpdController.php`, `SpdApprovalController.php`, `SpdObserver.php`, maupun `SyncApprovedSpdToTravelJob.php`.
- **Tidak perlu mengubah** `InternalNotificationDispatcher.php`, `SendInternalNotificationEmailJob.php`, `NotificationSettingService.php`, `NotificationTemplateRenderer.php`, maupun `NotificationIdempotencyKeyGenerator.php` (seluruh kontrak Phase 6.1 sudah mencukupi).
- **Tidak perlu mengubah** `resources/views/admin/notification_settings/index.blade.php` maupun `show.blade.php` (sudah mendukung penampilan status `Nonaktif` dan panel kapabilitas `Event-Driven` + `Template`).

---

## 16. Migration Requirement Assessment

**Kesimpulan: TIDAK DIPERLUKAN MIGRATION BARU (0 Migration).**

Bukti teknis terhadap skema database lokal `eims` pasca-migrasi `000029`:
1. `notification_settings` sudah memiliki kolom `module` (`VARCHAR(50)`), `notification_type` (`VARCHAR(50)` — nama terpanjang `'project_request_submitted'` hanya 25 karakter), `channel` (`VARCHAR(20)`), `template_config` (`JSON NULL`), dan `is_active` (`TINYINT(1)`).
2. `notification_delivery_logs` sudah memiliki `trigger_type` (`VARCHAR(30)` yang mendukung `'event'`), `context_meta` (`JSON NULL`), `recipients_to_snapshot` (`JSON`), `recipients_cc_snapshot` (`JSON`), dan `delivery_request_key` (`VARCHAR(255) UNIQUE`).
3. Sinkronisasi 5 baris header `notification_settings` dilakukan secara idempoten oleh aplikasi melalui `NotificationTypeRegistry` tanpa memerlukan migration atau database seeder.

---

## 17. Implementation Sequence (Rencana Tahapan Phase 6.2.4)

Setelah dokumen desain ini disetujui, implementasi Phase 6.2.4 akan dikerjakan secara berurutan:
1. **Tahap 1 — Perluasan Registry (`NotificationTypeRegistry`):** Tambahkan dukungan `default_active`, helper `ensureSettingForType()`, dan 5 definisi `travel.*` (`default_active => false`). Jalankan unit test registry.
2. **Tahap 2 — Pembangunan `TravelRequestNotificationService`:** Implementasikan ekstraksi penerima (`Creator`, `Travelers`), perakitan tabel `core_body_html`, 5 method event dengan `DB::afterCommit` + `try/catch`, serta penghitung urutan revisi (`rev_{N}`).
3. **Tahap 3 — Integrasi Hook Non-Invasif:** Pasang pemanggilan ke `TravelRequestNotificationService` pada `TravelRequestService::syncFromApprovedSpd()` dan 4 action `TravelRequestController` (`store`, `approve`, `requestRevision`, `cancel`).
4. **Tahap 4 — Pengujian Komprehensif & Regresi Penuh:** Tulis dan jalankan `Phase62TravelProjectSpdNotificationTest` beserta seluruh suite regresi SPD, Travel, Vendor Graph, VOR, dan Phase 6.1.

---

## 18. Risk & Mitigation

| Risiko | Tingkat | Mitigasi Teknis dalam Desain |
|---|---|---|
| Pengiriman email tak sengaja sebelum admin mengisi daftar penerima `HR/GA HO` | Sedang | Seluruh 5 tipe baru memiliki `default_active = false` **dan** `resolveCombinedRecipients()` tetap memblokir pengiriman apabila daftar `TO` kosong meskipun admin telanjur mengaktifkan toggle. |
| Kegagalan Microsoft Graph / konfigurasi menghentikan proses bisnis Travel / SPD Sync | Tinggi (bila tanpa proteksi) | Dieliminasi dengan eksekusi pasca-commit (`DB::afterCommit`), antrean asinkron (`SendInternalNotificationEmailJob`), serta `try/catch (Throwable)` di `TravelRequestNotificationService`. |
| Revisi ke-2 pada Travel Request yang sama tertolak sebagai duplikat | Sedang | Dieliminasi dengan kunci idempotency berbasis nomor urut blok revisi (`rev_{ordinal}`) pada `travel_requests.notes`. |
| Regresi pada test Travel existing yang memakai `Queue::fake()` / `Http::preventStrayRequests()` | Sedang | Karena `default_active = false`, tidak ada `SendInternalNotificationEmailJob` maupun request HTTP yang ditembakkan pada test existing yang tidak mengaktifkan setting tersebut. |

---

## 19. Acceptance Criteria

Implementasi Phase 6.2 dinyatakan memenuhi kriteria penerimaan apabila:
1. Kelima tipe notifikasi baru muncul pada `/admin/notification-settings` di bawah modul `Travel Management` dengan status awal **`Nonaktif` (`is_active = false`)**, sementara VOR tetap **`Aktif`** dan berfungsi identik 100%.
2. System Administrator dapat mengelola penerima `TO`/`CC`, mengkustomisasi `Subject`/`Intro`/`Outro` (serta Reset ke Default), dan mengaktifkan/menonaktifkan masing-masing dari kelima tipe notifikasi tersebut lengkap dengan Audit Trail.
3. Saat diaktifkan dan dikonfigurasi, kelima event mengirim email melalui `eims-notification@rapidinfrastruktur.com` tepat ke penerima sesuai matriks keputusan bisnis Seksi 5 (tanpa kebocoran `CC` pada `project_request_submitted` dan `spd_synced_to_travel`, serta prioritas `TO` atas `CC`).
4. `travel.spd_synced_to_travel` hanya terkirim saat `TravelRequest` baru dibuat (`wasRecentlyCreated`) dan tahan terhadap retry `SyncApprovedSpdToTravelJob`.
5. `travel.request_revision_requested` mendukung pengiriman berulang untuk beberapa kali revisi pada satu `TravelRequest`.
6. Saat setting nonaktif atau penerima `TO` tidak tersedia, transaksi bisnis utama tetap sukses dan `notification_delivery_logs` mencatat status serta alasan pembatalan dengan akurat.
7. `SpdApprovalResultNotification` (PDF + Signed URL 7 hari), `SpdReportNotification` (PDF + bukti pengeluaran + Signed URL 7 hari), serta seluruh alur komunikasi vendor Microsoft Graph (`mia@rapidinfrastruktur.com`) lulus pengujian regresi 100% tanpa perubahan perilaku.
