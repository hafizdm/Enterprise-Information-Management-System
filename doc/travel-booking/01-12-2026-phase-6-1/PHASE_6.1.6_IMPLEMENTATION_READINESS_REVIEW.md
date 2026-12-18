# LAPORAN REVIEW KESIAPAN IMPLEMENTASI — PHASE 6.1.6 (READ-ONLY)
## Dynamic Notification Management — Implementation Readiness Review

**Proyek:** EIMS – PT Rapid Infrastruktur Indonesia  
**Modul:** Centralized Notification Engine & Travel Management  
**Fase:** Phase 6.1.6 – Implementation Planning Review  
**Mode:** **READ-ONLY ARCHITECTURAL REVIEW** *(tidak ada perubahan kode aplikasi, migrasi, seeder, `.env`, database, maupun Production)*  
**Branch Aktif:** `main` (HEAD: `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`)  
**Tanggal Review:** 1 Desember 2026  
**Final Readiness Assessment:** **`READY WITH CONDITIONS`**

---

## 1. Executive Summary

Review teknis menyeluruh telah dilaksanakan dengan membandingkan dokumen `PHASE_6.1.3_DYNAMIC_NOTIFICATION_CAPABILITY_GAP_INVESTIGATION.md`, `PHASE_6.1.5_TECHNICAL_DESIGN.md`, dan `PHASE_6.1.6_IMPLEMENTATION_PLAN.md` terhadap **kode aktual repository EIMS**.

Seluruh 11 tahapan rencana implementasi (Tahap 0 s/d Tahap 10) memiliki keselarasan arsitektur yang sangat kuat dengan struktur kode aktual. Fondasi yang dibangun pada Phase 5.5.5.5 dan Phase 6.1.2 (`NotificationSettingService`, `NotificationScheduleCalculator`, `NotificationIdempotencyKeyGenerator`, `VendorOutstandingReportDeliveryService`, `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()`, `Admin\NotificationSettingController`, `Admin\SystemActivityLogController`, dan `SystemActivityLogger`) terbukti siap diperluas secara *additive* tanpa membangun ulang modul yang sudah berjalan.

Namun, verifikasi langsung pada source code menemukan **5 kondisi teknis penting (discrepancies & edge-cases)** yang wajib dikunci sebelum penulisan kode pada **Phase 6.1.7** dimulai:
1. **Default Mailbox pada `sendNotificationEmailWithAttachment()`:** Method `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()` (`app/Services/Travel/MicrosoftGraphMailService.php` L1901–1902) memiliki fallback default ke `$this->getHoMailbox()` (`mia@rapidinfrastruktur.com`) apabila `sender_email` tidak dikirim pada payload. `InternalNotificationDispatcher` & job baru **wajib** selalu mengisi `sender_email = $graphMailService->getNotificationMailbox()` (`eims-notification@rapidinfrastruktur.com`).
2. **Konfigurasi Global Queue `after_commit = false`:** Pada `config/queue.php` L44, koneksi `database` menyetel `'after_commit' => false`. Dispatcher dan job baru wajib memanggil `->afterCommit()` / `DB::afterCommit()` secara eksplisit agar worker tidak pernah mengeksekusi baris `NotificationDeliveryLog` yang belum commit.
3. **Semantik Reset to Default pada Template VOR:** `VendorOutstandingReportDeliveryService::buildEmailHtmlBody()` (L560–575) memakai tag `<strong>` dan struktur paragraf sapaan spesifik. Agar jaminan regresi 100% terpenuhi, tombol *Reset to Default* wajib mengembalikan `template_config = null` (bukan menyimpan plain-text default ke JSON) sehingga jalur kode asli tetap dieksekusi.
4. **Aturan State Episode saat Setting Nonaktif / Penerima Kosong:** `ThresholdEpisodeService` tidak boleh mengunci `is_breached = true` apabila `NotificationSetting` sedang nonaktif (`is_active = false`) atau gagal validasi penerima (`0` TO aktif), agar peringatan tidak hilang permanen setelah admin mengaktifkan setting/menambah penerima.
5. **Sinkronisasi Filter Trigger pada `SystemActivityLogController`:** File `app/Http/Controllers/Admin/SystemActivityLogController.php` (L26–29) belum tercantum di daftar kandidat rencana implementasi, padahal konstanta `DELIVERY_TRIGGER_LABELS` perlu ditambah `'event'` dan `'threshold'` agar filter UI Delivery Log tetap konsisten.

Dengan menerapkan ke-5 kondisi teknis tersebut di dalam eksekusi Tahap 1–9 tanpa perlu merombak desain utama, status kesiapan ditetapkan sebagai **`READY WITH CONDITIONS`** untuk melangkah ke **Phase 6.1.7** setelah persetujuan eksplisit pengguna.

---

## 2. Hasil Validasi Setiap Tahapan Implementation Plan

| Tahap | Nama Tahap | Status Validasi | Bukti & Catatan Teknis Terhadap Kode Aktual |
|---|---|---|---|
| **Tahap 0** | Baseline & Pre-Implementation Verification | **VALID** | Branch `main` (`247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`), `219` entri working tree teridentifikasi dan wajib dipertahankan. |
| **Tahap 1** | Additive Database Foundation | **VALID (dengan perhatian SQLite)** | Tabel `notification_settings`, `notification_schedules`, dan `notification_delivery_logs` berasal dari `2026_11_26_000026_create_notification_settings_tables.php`. Penggunaan `$table->string(...)->default(...)->change()` pada Laravel 13 valid untuk MySQL & SQLite `:memory:`. |
| **Tahap 2** | Notification Type Registry | **VALID** | Menggantikan pola tunggal `ensureTravelOutstandingReportSetting()` di `NotificationSettingService.php` L126–137 dan `Admin\NotificationSettingController.php` L29 secara backward-compatible. |
| **Tahap 3** | Safe Template Renderer & Configuration | **VALID (dengan kondisi C-03)** | Seluruh 11 placeholder VOR tersedia langsung dari variabel lokal di `VendorOutstandingReportDeliveryService::buildEmailSubject()` (L524) & `buildEmailHtmlBody()` (L541). *Reset to Default* harus menyetel `template_config = null`. |
| **Tahap 4** | Combined Recipient Resolver | **VALID** | Terdapat tepat 5 lokasi pemanggil `resolveRecipients()` di `app/` (`NotificationSettingController` L92, `VendorOutstandingReportController` L65 & L122, `NotificationSettingService` L507, `VendorOutstandingReportDeliveryService` L120) dan 3 di `NotificationSettingServiceTest`. Mempertahankan signature & bentuk return `resolveRecipients()` menjamin 0 breaking change. |
| **Tahap 5** | Daily Schedule Support | **VALID** | `NotificationScheduleCalculator.php` (L13–21, L96–259) menggunakan `match ($normalized['frequency_type'])` yang sangat bersih untuk ditambah `FREQ_DAILY = 'daily'`. `DispatchScheduledVendorOutstandingReportsCommand` (L43–50) memanggil `getDueSchedules()` tanpa hardcode frekuensi, sehingga jadwal `daily` otomatis berjalan. |
| **Tahap 6** | Idempotency, Dispatcher & Internal Email Job | **VALID (dengan kondisi C-01, C-02, C-05)** | `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()` (L1899–2045) **sudah mendukung pengiriman dengan maupun tanpa attachment** (`if (!empty($payload['attachment']))`, L1961) lengkap dengan rekonsiliasi Draft & Sent Items. Wajib eksplisit mengirim `sender_email = getNotificationMailbox()` dan `afterCommit()`. |
| **Tahap 7** | Threshold Episode Service | **VALID (dengan kondisi C-04)** | `VendorCreditLimitService::getCreditSummary()` (`app/Services/Travel/VendorCreditLimitService.php` L120–154) sudah mengembalikan `'usage_percentage'` (`float`, dibulatkan 1 desimal). Hysteresis `>= 80.0` (breach) dan `<= 75.0` (recovery) kompatibel langsung tanpa mengubah rumus `VendorCreditLimitService`. |
| **Tahap 8** | VOR Adapter Non-Invasif | **VALID** | `VendorOutstandingReportService.php` dan `resources/views/travel/finance/reports/vendor_outstandings_pdf.blade.php` tidak perlu disentuh. Adaptasi cukup dilakukan secara lokal pada `VendorOutstandingReportDeliveryService.php`. |
| **Tahap 9** | Capability-Based Notification Settings UI | **VALID** | `resources/views/admin/notification_settings/show.blade.php` sudah memiliki layout 2 kolom yang rapi; panel Schedule, Template, dan Threshold dapat dikontrol via flag definisi registry. |
| **Tahap 10** | Full Regression & Final Audit | **VALID** | `phpunit.xml` (L21–31) menggunakan `:memory:` SQLite dan `MAIL_MAILER=array`, aman sepenuhnya dari database lokal maupun pengiriman email nyata. |

---

## 3. Mapping File Aktual: Existing, Perlu Diubah, dan Perlu Dibuat

### A. File Existing yang TIDAK BOLEH Diubah (Protected Baseline)
- `app/Services/Travel/VendorOutstandingReportService.php` *(logika query & kalkulasi finansial VOR)*
- `resources/views/travel/finance/reports/vendor_outstandings_pdf.blade.php` *(template PDF VOR)*
- `app/Services/Travel/VendorCreditLimitService.php` *(formula `getCreditSummary()` & `validateCreditAvailability()`)*
- `app/Services/Travel/MicrosoftGraphMailService.php` *(seluruh method vendor & `sendNotificationEmailWithAttachment()` sudah memadai)*
- `app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php` *(tetap dipakai VOR agar tidak mengganggu antrean VOR)*
- `app/Console/Commands/Travel/DispatchScheduledVendorOutstandingReportsCommand.php` *(sudah agnostik terhadap `frequency_type`)*
- `app/Http/Controllers/Travel/VendorOutstandingReportController.php` *(manual send & preview modal VOR)*
- `resources/views/admin/notification_settings/index.blade.php` *(tabel daftar Notification Settings yang telah distabilkan pada Phase 6.1.2-E)*

### B. File Existing yang Perlu Diubah Secara Terkendali
1. `app/Models/Notification/NotificationSetting.php` — tambah `'template_config'`, `'threshold_config'` pada `$fillable` dan cast `'array'`; tambah relasi `thresholdStates(): HasMany`.
2. `app/Models/Notification/NotificationDeliveryLog.php` — tambah `'context_meta'` pada `$fillable` dan cast `'array'`.
3. `app/Services/Notification/NotificationScheduleCalculator.php` — tambah `FREQ_DAILY = 'daily'`, validasi, `calculateDailyNextRun()`, dan `describeSchedule()`.
4. `app/Services/Notification/NotificationIdempotencyKeyGenerator.php` — tambah `forEventRun()` dan `forThresholdEpisode()`.
5. `app/Services/Notification/NotificationSettingService.php` — tambah `resolveCombinedRecipients()`, `updateTemplateConfig()`, `resetTemplateConfig()`, dan `updateThresholdConfig()` (seluruh mutasi mencatat `NotificationSettingAuditLog` + `SystemActivityLogger` dalam `DB::transaction()`).
6. `app/Services/Notification/VendorOutstandingReportDeliveryService.php` — integrasikan pembacaan opsional `template_config` melalui `NotificationTemplateRenderer` (dengan fallback 100% ke output lama bila `template_config === null`).
7. `app/Http/Controllers/Admin/NotificationSettingController.php` — integrasikan `NotificationTypeRegistry`, endpoint `PUT {setting}/template`, `DELETE {setting}/template` (reset), dan `PUT {setting}/threshold`, serta dukung frekuensi `daily` pada `updateSchedule()`.
8. `app/Http/Controllers/Admin/SystemActivityLogController.php` — tambah label `'event'` & `'threshold'` pada `DELIVERY_TRIGGER_LABELS` (L26–29) dan tampilkan `context_meta` bila tersedia pada `show_delivery.blade.php`.
9. `resources/views/admin/notification_settings/show.blade.php` — render kondisional panel Schedule (`supports_schedule`), panel Template (`supports_template` + chip 11 placeholder + tombol Reset), panel Threshold (`supports_threshold`), dan opsi `Harian (Daily)`.
10. `resources/views/admin/activity_logs/show_delivery.blade.php` — tampilkan `context_meta` secara aman bila tersedia.
11. `routes/web.php` — tambah route admin `PUT {setting}/template`, `DELETE {setting}/template`, dan `PUT {setting}/threshold` di bawah grup `role:System Administrator` + `permission:notification-setting.manage`.

### C. File Baru yang Perlu Dibuat
1. `database/migrations/2026_12_01_000029_extend_notification_engine_for_dynamic_management.php`
2. `app/Models/Notification/NotificationThresholdState.php`
3. `app/Services/Notification/NotificationTypeRegistry.php`
4. `app/Services/Notification/NotificationTemplateRenderer.php`
5. `app/Services/Notification/InternalNotificationDispatcher.php`
6. `app/Services/Notification/ThresholdEpisodeService.php`
7. `app/Jobs/Notification/SendInternalNotificationEmailJob.php`
8. File pengujian Unit & Feature baru di `tests/Unit/Notification/` dan `tests/Feature/Notification/`.

---

## 4. Dependency Map Berdasarkan Kode Aktual

```mermaid
flowchart TD
    M1["Tahap 1: Migration 000029 & Models\n(NotificationSetting, DeliveryLog, ThresholdState)"]
    R2["Tahap 2: NotificationTypeRegistry"]
    T3["Tahap 3: NotificationTemplateRenderer\n+ NotificationSettingService::updateTemplateConfig"]
    C4["Tahap 4: NotificationSettingService::resolveCombinedRecipients"]
    S5["Tahap 5: NotificationScheduleCalculator (FREQ_DAILY)"]
    D6["Tahap 6: NotificationIdempotencyKeyGenerator\n+ InternalNotificationDispatcher\n+ SendInternalNotificationEmailJob"]
    E7["Tahap 7: ThresholdEpisodeService"]
    V8["Tahap 8: VOR Adapter\n(VendorOutstandingReportDeliveryService)"]
    U9["Tahap 9: Capability-Based Admin UI\n(NotificationSettingController & show.blade.php)"]

    M1 --> R2
    R2 --> T3
    R2 --> C4
    M1 --> S5
    R2 --> S5
    M1 --> D6
    T3 --> D6
    C4 --> D6
    D6 --> E7
    T3 --> V8
    C4 --> V8
    S5 --> V8
    T3 --> U9
    S5 --> U9
    E7 --> U9
```

---

## 5. Database & Migration Compatibility Review

1. **Perubahan `ENUM` pada MySQL vs SQLite (`frequency_type` & `trigger_type`):**
   - Pada `2026_11_26_000026_create_notification_settings_tables.php`:
     - L77: `$table->enum('frequency_type', ['weekly', 'biweekly', 'monthly'])->default('weekly');`
     - L113: `$table->enum('trigger_type', ['manual', 'scheduled'])->default('manual');`
   - Di SQLite (`phpunit.xml`), Laravel menerjemahkan `enum()` menjadi `TEXT CHECK ("frequency_type" in (...))`. Jika migrasi baru tidak mengubah kolom menggunakan schema builder Laravel (`->string('frequency_type', 20)->default('weekly')->change()` dan `->string('trigger_type', 30)->default('manual')->change()`), SQLite akan menolak nilai `'daily'`, `'event'`, dan `'threshold'`.
   - Laravel `^13.17` (`composer.json` L13) sudah mendukung native `->change()` pada MySQL dan SQLite tanpa membutuhkan paket `doctrine/dbal` (terbukti sudah dipakai di `2026_11_13_000013` L88 dan `2026_11_16_000016` L15).
   - **Perhatian Index saat SQLite Rebuild:** Saat SQLite menjalankan `->change()`, ia membangun ulang tabel beserta index yang terdaftar. Pastikan pengujian migrasi memverifikasi `idx_nsched_due_check`, `uk_nsched_setting_id`, dan `uk_nlog_delivery_request_key` tetap utuh setelah `migrate` dan `migrate:rollback`.
2. **Tipe `subject_id` pada `notification_threshold_states`:**
   - Seluruh tabel entitas EIMS (`vendors`, `travel_rfps`, `travel_requests`, `spds`, `leave_requests`, `users`) menggunakan `$table->id()` (`BIGINT UNSIGNED`). Maka `unsignedBigInteger('subject_id')` 100% kompatibel.
3. **Keamanan `down()` Migration:**
   - Pada `down()`, hanya hapus tabel `notification_threshold_states` dan kolom baru (`template_config`, `threshold_config`, `context_meta`). Untuk kembalinya tipe kolom `frequency_type`/`trigger_type` pada `down()`, pastikan baris dengan nilai baru tidak merusak rollback atau gunakan `string` yang tetap kompatibel.

---

## 6. Queue, Dispatcher, dan Idempotency Review

1. **`after_commit` Wajib Eksplisit (`config/queue.php` L44):**
   - `config/queue.php` menyetel `'after_commit' => false` pada koneksi `database`.
   - Oleh karena itu, `InternalNotificationDispatcher` **wajib** men-dispatch `SendInternalNotificationEmailJob` menggunakan `SendInternalNotificationEmailJob::dispatch($log->id)->afterCommit()` (atau di luar `DB::transaction()`), sama seperti pola yang terbukti aman pada `DispatchScheduledVendorOutstandingReportsCommand` (L152).
2. **Mailbox Pengirim Internal Wajib Eksplisit (`MicrosoftGraphMailService.php` L1901–1902):**
   - `sendNotificationEmailWithAttachment()` menggunakan fallback `$this->getHoMailbox()` (`mia@rapidinfrastruktur.com`) bila `sender_email` kosong!
   - `InternalNotificationDispatcher` harus membekukan `'sender_email' => $this->graphMailService->getNotificationMailbox()` dan `'sender_name' => $this->graphMailService->getNotificationSenderName()` ke dalam `NotificationDeliveryLog`, dan `SendInternalNotificationEmailJob` wajib meneruskannya secara eksplisit ke `sendNotificationEmailWithAttachment()`.
3. **Idempotency & Rekonsiliasi Retry:**
   - `SendInternalNotificationEmailJob` harus mengimplementasikan `ShouldQueue` + `ShouldBeUnique` (`uniqueId = 'internal_notification_delivery_log_' . $this->deliveryLogId`), `$tries = 3`, `$backoff = [15, 60, 180]`, menyimpan `graph_message_id` & `internet_message_id` melalui callback `on_draft_created`, dan memanggil `$this->fail($e)` pada `AmbiguousGraphDeliveryException` — mengikuti pola yang sudah teruji di `SendVendorOutstandingReportEmailJob.php` (L16–83).

---

## 7. Threshold Episode Concurrency & Failure Review

1. **Concurrency saat Baris State Pertama Kali Dibuat (First-Time Breach Race):**
   - Jika dua request berjalan bersamaan untuk `vendor_id = 5` yang **belum memiliki baris** di `notification_threshold_states`, `SELECT ... FOR UPDATE` tidak mengunci baris yang belum ada (gap lock berbeda antara MySQL InnoDB dan SQLite).
   - **Solusi Wajib di `ThresholdEpisodeService`:**
     1. Pastikan baris awal (`is_breached = false, episode_number = 0`) diinisialisasi terlebih dahulu dengan pola `firstOrCreate` + tangkap `UniqueConstraintViolationException`, **baru kemudian** jalankan `DB::transaction()` dengan `NotificationThresholdState::where(...)->lockForUpdate()->firstOrFail()`.
     2. Dengan baris yang sudah pasti ada, `lockForUpdate()` menserialisasi kedua transaksi secara deterministik sehingga `episode_number` hanya naik `0 -> 1` satu kali, diperkuat lapis kedua oleh `UNIQUE(delivery_request_key)` (`thresh:...:ep1`).
2. **Hysteresis Presisi Float (`80%` dan `75%`):**
   - `VendorCreditLimitService::getCreditSummary()` (L142 & L152) menghasilkan `'usage_percentage'` bertipe `float` dengan pembulatan 1 desimal (`round(..., 1)`, dibatasi `min(..., 100.00)`).
   - Aturan evaluasi di `ThresholdEpisodeService`:
     - Melanggar baru: `!$state->is_breached && $usagePercentage >= $warningPercent` (`80.0`)
     - Tetap melanggar (zona histeresis `> 75.0` s/d `< 80.0` maupun `>= 80.0`): `$state->is_breached && $usagePercentage > $recoveryPercent` -> **NO-OP**
     - Pulih: `$state->is_breached && $usagePercentage <= $recoveryPercent` (`75.0`) -> `is_breached = false, recovered_at = now()`
3. **Strategi Kegagalan Dispatch (Item 10 Rencana Implementasi):**
   - Jika `NotificationSetting` nonaktif (`!is_active`) atau tidak memiliki penerima `TO` aktif (`!is_deliverable`), **jangan** mengubah `is_breached` menjadi `true` dan jangan menaikkan `episode_number`, agar setelah admin memperbaiki konfigurasi penerima, evaluasi berikutnya tetap dapat mengirim peringatan episode tersebut.
   - Jika `NotificationDeliveryLog` berhasil dibuat berstatus `'queued'`, simpan `is_breached = true` dan `last_delivery_log_id = $log->id` dalam transaksi yang sama; kegagalan jaringan Graph ditangani oleh mekanisme retry job (`3x` percobaan) tanpa memicu spam email baru.

---

## 8. VOR Non-Regression Review

Pemeriksaan baris demi baris pada `VendorOutstandingReportDeliveryService.php` (L524–576):
- **Saat `template_config === null` (atau seluruh field `subject`, `intro`, `outro` kosong):**
  - `buildEmailSubject()` menghasilkan `"[EIMS] Vendor Outstanding Report — PT Rapid Infrastruktur Indonesia ({$dateWib})"`.
  - `buildEmailHtmlBody()` menghasilkan blok HTML lengkap termasuk `<p>Kepada Yth. <strong>Tim Finance &amp; Penerima Terkait</strong>,</p>`, paragraf pembuka ber-tag `<strong>`, tabel `#1e3a8a` `Ringkasan Laporan Outstanding` (7 baris metrik), paragraf penutup ber-tag `<strong>PDF</strong>`, `<hr>`, dan footer otomatis.
- **Strategi Presisi 100%:**
  - Pertahankan kode asli di `buildEmailSubject()` dan `buildEmailHtmlBody()` sebagai cabang default ketika tidak ada override di `template_config`.
  - Apabila `template_config['subject']` diisi, hanya subjek yang dirender melalui `NotificationTemplateRenderer::renderSubject()`.
  - Apabila `template_config['intro']` atau `template_config['outro']` diisi, hanya paragraf pembuka dan/atau paragraf penutup di sekitar `<table ...>Ringkasan Laporan Outstanding</table>` yang digantikan oleh hasil `NotificationTemplateRenderer::renderBodySegment()`, sedangkan sapaan, tabel finansial 7 baris, `<hr>`, footer, dan PDF `generateReportPdf()` **tetap berasal 100% dari kode eksisting**.
  - Aksi **Reset to Default** pada UI Admin wajib menyimpan `template_config = null` sehingga VOR kembali tepat ke cabang default asli.

---

## 9. Vendor Communication Isolation Review

Terverifikasi pada `app/Services/Travel/MicrosoftGraphMailService.php`:
- Jalur vendor (`sendInquiry` L301, `sendRevision` L606, `sendFinalBookingConfirmation` L703, `sendInboundThreadNotification` L1263, `pollActiveInquiries` L1385) tidak memanggil `NotificationSettingService`, `VendorOutstandingReportDeliveryService`, maupun `NotificationTypeRegistry`.
- Seluruh komponen baru Phase 6.1.7 berada di namespace `App\Services\Notification\*` dan `App\Jobs\Notification\*`, tidak terdaftar pada event/controller komunikasi vendor, dan wajib diuji non-regresinya melalui `InboundThreadNotificationTest`, `MailboxSeparationConfigurationTest`, serta `VendorInquiryTest`.

---

## 10. Testing Strategy & Test Coverage yang Dibutuhkan

1. **Migration & Schema Test (`NotificationDynamicMigrationTest`):**
   - Verifikasi kolom baru, penyimpanan `frequency_type = 'daily'` dan `trigger_type = 'event'|'threshold'` pada SQLite `:memory:`, serta unique constraint `notification_threshold_states`.
2. **Unit Tests:**
   - `NotificationTypeRegistryTest`: lookup definisi VOR, validasi capability flags, idempotensi `syncRegisteredSettings()` tanpa menimpa `is_active`/`template_config`/`threshold_config`.
   - `NotificationTemplateRendererTest`: ke-11 placeholder VOR, penolakan placeholder asing, penolakan sintaks Blade/PHP (`@php`, `{{ $x }}` ekspresi, `{!! !!}`, `<?php`), sanitasi CR/LF pada subject, HTML escaping pada template & nilai context, fallback saat null/kosong.
   - `NotificationScheduleCalculatorTest` *(perluasan)*: `daily` sebelum jam target, tepat pada jam target, sesudah jam target, lintas bulan/tahun, WIB, serta non-regresi `weekly`/`biweekly`/`monthly`.
   - `NotificationIdempotencyKeyGeneratorTest` *(perluasan)*: determinisme `forEventRun()` dan `forThresholdEpisode()`.
3. **Feature Tests:**
   - `CombinedRecipientResolutionTest`: dynamic TO saja, configured TO saja, gabungan TO+CC, deduplikasi case-insensitive (prioritas TO atas CC), email invalid diabaikan, master `is_active = false` memblokir pengiriman, serta backward-compatibility `resolveRecipients()`.
   - `InternalNotificationDispatcherTest`: dispatch `event` & `threshold`, `afterCommit` queue behavior, eksplisit `eims-notification@rapidinfrastruktur.com` (tidak pernah menyentuh `mia@...`), snapshot immutable, `context_meta` redaction, retry & idempotency.
   - `ThresholdEpisodeServiceTest`: transisi `<80%` -> `80%` (kirim ep1), tetap `85%` (no-op), turun ke `79%` (tetap breached / histeresis no-op), turun ke `75.0%` (pulih `is_breached=false`), naik lagi ke `80%` (kirim ep2), race/evaluasi berulang, serta perilaku saat setting nonaktif / 0 TO aktif.
   - `VorTemplateAdapterRegressionTest`: *golden-master assertion* yang membandingkan output `buildEmailSubject()` & `buildEmailHtmlBody()` saat `template_config = null` dan sesudah *Reset to Default*, plus pengujian saat custom `subject`/`intro`/`outro` aktif (memastikan angka tabel finansial & PDF `%PDF-` tidak berubah).
   - `AdminNotificationSettingsCapabilityUiTest`: tampilan kondisional panel Schedule/Template/Threshold berdasarkan registry, simpan & reset template + validasi error placeholder ilegal, simpan threshold, jadwal `daily`, pencatatan `NotificationSettingAuditLog`, dan RBAC (`System Administrator` only; `Finance` tetap `403` di Admin namun `200` di halaman bisnis VOR).
4. **Full Regression Suite:**
   - Seluruh 12 file test eksisting (107 tests, 1.069 assertions) wajib kembali lulus 100%.

---

## 11. Daftar Discrepancy Antara Technical Design / Plan dan Repository Aktual

| No | Area | Tertulis di Technical Design / Plan | Kondisi Aktual Repository | Resolusi Wajib Saat Implementasi |
|---|---|---|---|---|
| **D-01** | File Dokumen Plan | Prompt menyebut file `PHASE_6.1.6_IMPLEMENTATION_PLAN.md` | Isi dokumen dikirim inline dalam prompt; file fisik belum ada di root workspace (`Test-Path = False`). | Gunakan isi dokumen rencana yang telah ditetapkan pada prompt sebagai acuan resmi. |
| **D-02** | Default Sender `sendNotificationEmailWithAttachment` | Diasumsikan otomatis mengirim dari mailbox internal | `MicrosoftGraphMailService.php` L1901–1902 default ke `$this->getHoMailbox()` (`mia@...`) jika `sender_email` tidak diisi. | Dispatcher & Job baru wajib selalu mengisi `sender_email = getNotificationMailbox()` & `sender_name = getNotificationSenderName()`. |
| **D-03** | Default Template VOR vs HTML Eksisting | `PHASE_6.1.5_TECHNICAL_DESIGN.md` menulis `default_template` VOR berupa plain-text tanpa tag `<strong>` | `VendorOutstandingReportDeliveryService.php` L560–575 memakai sapaan & tag `<strong>` spesifik. | Saat `template_config === null` (termasuk setelah *Reset to Default*), jalankan cabang HTML default asli; tampilkan teks default di UI hanya sebagai placeholder/panduan form. |
| **D-04** | Queue `after_commit` | Diasumsikan jalan setelah commit | `config/queue.php` L44 menyetel `'after_commit' => false` pada driver `database`. | Gunakan `->afterCommit()` eksplisit pada dispatch job atau dispatch di luar blok `DB::transaction()`. |
| **D-05** | Filter UI Delivery Log | `SystemActivityLogController.php` tidak masuk daftar kandidat file di Plan Bagian 6 | `SystemActivityLogController.php` L26–29 mendefinisikan `DELIVERY_TRIGGER_LABELS` hanya `manual` & `scheduled`. | Tambahkan `event` dan `threshold` ke `DELIVERY_TRIGGER_LABELS` pada Tahap 6/9. |

---

## 12. Risiko yang Belum Terselesaikan & Mitigasinya

1. **Eksekusi Migrasi pada Database Lokal MySQL (`eims`):** Sesuai guardrail rencana, penulisan file migrasi pada Phase 6.1.7 tidak otomatis memberi izin menjalankan `php artisan migrate` pada DB lokal MySQL. Sebelum migrasi dijalankan (atas izin terpisah), akses browser lokal ke fitur baru yang membutuhkan kolom `template_config` / `threshold_config` harus menunggu migrasi dijalankan (sementara seluruh pengujian otomatis berjalan aman di SQLite `:memory:`).
2. **Onboarding Trigger Aktual Credit Limit & RFP Due Date:** Phase 6.1.7 menyiapkan *engine* (`ThresholdEpisodeService`, `InternalNotificationDispatcher`, `FREQ_DAILY`, UI panel berbasis capability). Pengaitan hook aktual ke alur bisnis *RFP Due Date Reminder* (Phase 6.5 — mengingat `travel_rfps` belum punya kolom `due_date`) dan *Vendor Credit Limit Warning* (Phase 6.6) tetap dilakukan pada fase masing-masing agar ruang lingkup tidak melebar.

---

## 13. Rekomendasi Urutan Implementasi Final (Phase 6.1.7)

Urutan pada `PHASE_6.1.6_IMPLEMENTATION_PLAN.md` sudah tepat dan disarankan dijalankan dengan penguncian kondisi D-02 s/d D-05 sebagai berikut:
1. **Step 1 (Tahap 0 & 1):** Verifikasi git baseline -> Buat migrasi additive `000029` (dengan `->string(...)->change()` untuk kompatibilitas MySQL + SQLite) & model `NotificationThresholdState` + update `$fillable`/`$casts` pada `NotificationSetting` & `NotificationDeliveryLog` -> Jalankan schema test.
2. **Step 2 (Tahap 2, 3, 4, 5):** Implementasikan `NotificationTypeRegistry`, `NotificationTemplateRenderer` (11 placeholder VOR + anti-XSS/CRLF), `NotificationSettingService::resolveCombinedRecipients()` + mutasi audit template/threshold, serta `NotificationScheduleCalculator` (`FREQ_DAILY`) -> Jalankan unit & feature test tiap komponen.
3. **Step 3 (Tahap 6 & 7):** Perluas `NotificationIdempotencyKeyGenerator`, bangun `InternalNotificationDispatcher` + `SendInternalNotificationEmailJob` (eksplisit `getNotificationMailbox()` & `afterCommit()`), serta `ThresholdEpisodeService` (hysteresis `>= 80%` / `<= 75%`, two-step `firstOrCreate` + `lockForUpdate()`, tidak mengunci breach bila setting nonaktif/un-deliverable) -> Jalankan dispatcher & concurrency test.
4. **Step 4 (Tahap 8 & 9):** Pasang adapter non-invasif pada `VendorOutstandingReportDeliveryService` (100% golden-master fallback saat `template_config === null`), perbarui `Admin\NotificationSettingController`, `show.blade.php`, `Admin\SystemActivityLogController`, dan `routes/web.php` -> Jalankan test UI & golden-master VOR.
5. **Step 5 (Tahap 10):** Jalankan seluruh suite pengujian baru + 12 file regresi eksisting, audit `git diff` & `git status`, lalu serahkan laporan implementasi.

---

## 14. Final Readiness Assessment & Kesimpulan Approval Gate

### **Status Kesiapan: `READY WITH CONDITIONS`**

**Kesimpulan:**  
Rencana implementasi **Phase 6.1.6 TIDAK memerlukan perombakan desain ulang** dan **SIAP dilaksanakan ke Phase 6.1.7** dengan memasukkan 5 kondisi teknis hasil verifikasi kode aktual (eksplisit `getNotificationMailbox()`, eksplisit `afterCommit()`, `template_config = null` saat *Reset to Default* demi paritas VOR 100%, proteksi state episode saat setting nonaktif/0 penerima TO, serta penambahan label `event`/`threshold` pada `SystemActivityLogController`).

**Status Eksekusi Saat Ini:**  
- Branch `main`, HEAD `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`.
- **100% READ-ONLY** — tidak ada perubahan kode aplikasi, migrasi, seeder, `.env`, database, pengiriman email, maupun operasi Git destruktif.
- **Menunggu persetujuan eksplisit Anda sebelum memulai implementasi Phase 6.1.7.**
