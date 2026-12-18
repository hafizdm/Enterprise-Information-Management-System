# LAPORAN INVESTIGASI GAP KEMAMPUAN — PHASE 6.1.3 (READ-ONLY)
## Dynamic Notification Capability Gap Investigation

**Proyek:** EIMS – PT Rapid Infrastruktur Indonesia  
**Fase:** Phase 6.1.3 – Dynamic Notification Capability Gap Investigation  
**Mode:** **READ-ONLY INVESTIGATION** *(tidak ada perubahan kode, database, migrasi, seeder, `.env`, atau permission)*  
**Branch Aktif:** `main` (HEAD: `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`)  
**Tanggal Investigasi:** 1 Desember 2026

---

## 1. Executive Summary

Pasca penyelesaian Phase 6.1.2 hingga Phase 6.1.2-E, EIMS telah memiliki fondasi terpusat **Notification Settings** (`/admin/notification-settings`) dan **System Activity Log** (`/admin/system-activity-logs`) khusus `System Administrator`, lengkap dengan pengelolaan penerima TO/CC, jadwal berkala (`weekly`, `biweekly`, `monthly`), master activation toggle (`is_active`), `notification_delivery_logs`, dan `notification_setting_audit_logs`.

Namun, hasil audit terhadap kode aktual membuktikan bahwa **mesin eksekusi, trigger, template, dan aturan kondisi saat ini masih terikat khusus pada satu skenario laporan terjadwal/manual (`Vendor Outstanding Report`)**. Untuk mendukung notifikasi lintas modul pada **Phase 6.2 s/d Phase 6.6** tanpa membangun menu atau sistem duplikat, diperlukan **ekstensi minimal dan bersifat *additive*** pada 5 area:
1. **Trigger & Frekuensi:** Penambahan dukungan trigger `event` & `threshold` (saat ini `notification_delivery_logs.trigger_type` masih `ENUM('manual', 'scheduled')`) serta frekuensi `daily` pada jadwal (`notification_schedules.frequency_type` saat ini hanya `ENUM('weekly', 'biweekly', 'monthly')`).
2. **Notification Catalog Registry:** Pendefinisian katalog kode terstruktur (*code-defined catalog*) untuk mendaftarkan jenis notifikasi beserta kapabilitasnya (`supports_schedule`, `supports_threshold`, `supports_template`, `allowed_placeholders`).
3. **Template Terkendali:** Penyimpanan konfigurasi opsional `subject_template`, `intro_text`, dan `outro_text` dengan *placeholder whitelist* yang aman (tanpa mengizinkan edit HTML tabel/PDF inti di UI).
4. **Threshold & Cooldown / Idempotency:** Penyimpanan parameter ambang batas tervalidasi per notifikasi (`threshold_config` JSON + audit trail) serta generator kunci idempotensi event/threshold (`forEventRun()` / `forThresholdRun()`).
5. **Generic Delivery Dispatcher:** Pemisahan kontrak pengiriman generik dari `VendorOutstandingReportDeliveryService` agar modul baru dapat berbagi pipeline snapshot penerima, Microsoft Graph (`eims-notification@rapidinfrastruktur.com`), dan `notification_delivery_logs`.

---

## 2. Existing Notification Architecture

### Komponen & Relasi Aktual
1. **Tabel & Model (`database/migrations/2026_11_26_000026_create_notification_settings_tables.php`, `2026_12_01_000027`, `2026_12_01_000028`):**
   - `notification_settings` (`App\Models\Notification\NotificationSetting`): Header per `(module, notification_type, channel)` (unique index `uk_nset_module_type_channel`), menyimpan `name`, `description`, `is_active`. Relasi: `hasMany(NotificationRecipient)`, `hasOne(NotificationSchedule)`, `hasMany(NotificationDeliveryLog)`, `hasMany(NotificationSettingAuditLog)`.
   - `notification_recipients` (`NotificationRecipient`): Daftar `to` / `cc` per `notification_setting_id`, mendukung link opsional ke `users` & `employees` maupun alamat email eksternal/shared mailbox.
   - `notification_schedules` (`NotificationSchedule`): Relasi `1:1` (`unique('uk_nsched_setting_id')`) ke `notification_settings`. Menyimpan `frequency_type` (`weekly`|`biweekly`|`monthly`), `time_of_day`, `timezone` (`Asia/Jakarta`), `anchor_date`, `monthly_type`, `send_when_empty`, `is_active`, `last_run_at`, `next_run_at`.
   - `notification_delivery_logs` (`NotificationDeliveryLog`): Menyimpan riwayat pengiriman dengan snapshot penerima immutable (`recipients_to_snapshot`, `recipients_cc_snapshot`), `trigger_type` (`manual`|`scheduled`), `status` (`queued`|`processing`|`accepted_by_graph`|`skipped`|`failed`), `delivery_request_key` (unique), `attachment_meta` (JSON), serta kolom spesifik VOR (`total_outstanding_amount`, `unpaid_rfp_count` — keduanya `nullable`).
   - `notification_setting_audit_logs` (`NotificationSettingAuditLog`): Mencatat perubahan konfigurasi (`action`, `old_values`, `new_values`, `actor_id`, `created_at`) dan terhubung ke `SystemActivityLogger` (`CONFIGURATION_UPDATED`).
2. **Alur Data Pengiriman Saat Ini:**
   - **Jalur Terkelola (`NotificationSetting`):**
     - Manual: `VendorOutstandingReportController@sendEmail` -> `VendorOutstandingReportDeliveryService::createDeliveryRequest('manual')` -> `SendVendorOutstandingReportEmailJob` -> `processDeliveryLog()` -> `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()` (sender `eims-notification@rapidinfrastruktur.com`).
     - Scheduled: `routes/console.php` (`everyMinute`) -> `DispatchScheduledVendorOutstandingReportsCommand` (`travel:dispatch-vendor-outstanding-reports`) -> `NotificationSettingService::getDueSchedules()` -> `createDeliveryRequest('scheduled')` -> `SendVendorOutstandingReportEmailJob`.
   - **Jalur Internal Non-Terkelola (`Illuminate\Notifications\Notification`):**
     - HR Leave (`LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `LeaveApprovedHrNotification`, `LeaveRejectedEmployeeNotification`) dan SPD (`SpdApprovalResultNotification`, `SpdReportNotification`) dikirim langsung dari controller via `MicrosoftGraphApiTransport` (`eims-notification@rapidinfrastruktur.com`) **tanpa** membaca `notification_settings` dan **tanpa** menulis `notification_delivery_logs`.
   - **Jalur Eksternal Vendor (`MicrosoftGraphMailService`):**
     - `sendInquiry()`, `sendRevision()`, `sendFinalBookingConfirmation()`, `sendInboundThreadNotification()`, dan `pollActiveInquiries()` menggunakan `mia@rapidinfrastruktur.com` dan `vendor_email_messages` (terpisah penuh dan wajib tetap terisolasi).

---

## 3. Trigger Capability Assessment

| Aspek Pemeriksaan | Kondisi Aktual (Terverifikasi) | Bukti Kode |
|---|---|---|
| **Pengelolaan Trigger (DB vs Hardcoded)** | **Hardcoded di kode pemanggil.** Tidak ada kolom `trigger_type` atau daftar event pada `notification_settings`. Jadwal dikelola di `notification_schedules`, sedangkan pemicu manual dipanggil langsung di `VendorOutstandingReportController@sendEmail`. | `2026_11_26_000026_create_notification_settings_tables.php` L15–35; `VendorOutstandingReportController.php` L141 |
| **Keterkaitan Trigger dengan `notification_settings`** | Pemanggil mem-pass konstanta `(MODULE_TRAVEL, TYPE_OUTSTANDING_REPORT, CHANNEL_EMAIL)` secara eksplisit ke `NotificationSettingService::resolveRecipients()` atau `getDueSchedules()`. | `VendorOutstandingReportDeliveryService.php` L120–124; `DispatchScheduledVendorOutstandingReportsCommand.php` L43–50 |
| **Dukungan Beberapa Trigger untuk Satu Notifikasi** | **Parsial (hanya `manual` + 1 `schedule`).** `Vendor Outstanding Report` bisa dipicu manual maupun scheduled, tetapi `notification_schedules` memiliki `UNIQUE(notification_setting_id)` (maksimal 1 jadwal per setting), dan `notification_delivery_logs.trigger_type` hanya mengizinkan `ENUM('manual', 'scheduled')` — belum mendukung `event` atau `threshold`. | `2026_11_26_000026_create_notification_settings_tables.php` L73–74, L113 |
| **Pengaruh Aktivasi/Nonaktivasi terhadap Trigger** | **Berfungsi penuh untuk setting yang terhubung.** Jika `notification_settings.is_active = false`, `getDueSchedules()` mengecualikan jadwal (`whereHas('setting', is_active=true)`), dan `resolveRecipients()` mengembalikan `is_deliverable = false` (`setting_active = false`) sehingga pengiriman manual maupun scheduled dibatalkan dan dicatat `failed` (`cancelled_setting_inactive`). Jika `notification_schedules.is_active = false`, `next_run_at` dikosongkan (`null`). | `NotificationSettingService.php` L402–418, L553–570, L614–623; `VendorOutstandingReportDeliveryService.php` L137–169 |
| **Pencegahan Pengiriman Ganda (Idempotency)** | **Tersedia untuk Manual & Scheduled, belum tersedia untuk Event/Threshold.** `NotificationIdempotencyKeyGenerator` menyediakan `forScheduledRun()` (berbasis slot UTC `sched:{mod}:{type}:{chan}:{YmdHis}Z`) dan `forManualRun()` (client token atau time-bucket 60 detik + hash konteks), ditegakkan oleh `UNIQUE(delivery_request_key)` + `lockForUpdate()` + `ShouldBeUnique` pada job. Belum ada generator kunci idempotensi per entitas/event/cooldown. | `NotificationIdempotencyKeyGenerator.php` L21–84; `SendVendorOutstandingReportEmailJob.php` L16, L46–49 |

---

## 4. Template Capability Assessment

| Aspek Pemeriksaan | Kondisi Aktual (Terverifikasi) | Bukti Kode |
|---|---|---|
| **Konfigurasi Subject Email** | **Belum tersedia (Hardcoded).** Dibangun oleh `VendorOutstandingReportDeliveryService::buildEmailSubject()` menjadi `"[EIMS] Vendor Outstanding Report — PT Rapid Infrastruktur Indonesia ({dd/mm/yyyy})"`. | `VendorOutstandingReportDeliveryService.php` L524–532 |
| **Konfigurasi Intro & Outro** | **Belum tersedia (Hardcoded).** Paragraf pembuka (`Kepada Yth. Tim Finance...`), paragraf penutup, dan footer di-hardcode dalam string HTML pada `buildEmailHtmlBody()`. | `VendorOutstandingReportDeliveryService.php` L541–576 |
| **Ketersediaan Placeholder, Whitelist & Validasi** | **Belum tersedia.** Tidak ada kolom database, parser placeholder `{{...}}`, whitelist variabel, maupun validator template di seluruh codebase. | Hasil audit `app/Models/Notification/*` & `app/Services/Notification/*` |
| **Cara Template VOR Dibangun Saat Ini** | Menggunakan pendekatan hibrida di kode PHP: (1) Body email disusun dengan HTML inline-CSS + escaping `e(...)` pada `buildEmailHtmlBody()`, dan (2) Lampiran PDF A4 Landscape dirender melalui Blade `Pdf::loadView('travel.finance.reports.vendor_outstandings_pdf', ...)` oleh `generateReportPdf()`. | `VendorOutstandingReportDeliveryService.php` L469–519, L541–576 |
| **Bagian yang WAJIB Tetap Dikelola Melalui Kode** | 1. Dokumen lampiran PDF (`vendor_outstandings_pdf.blade.php` dan PDF transaksi lainnya).<br>2. Struktur tabel HTML ringkasan finansial/angka (`Ringkasan Laporan Outstanding`, DPP, VAT, Total Payables) agar tata letak email klien (Outlook) dan akurasi angka tidak rusak.<br>3. Signed URL / tombol aksi keamanan (seperti pada approval email) dan footer kepatuhan sistem. | `VendorOutstandingReportDeliveryService.php` L494–506, L562–571 |

---

## 5. Threshold Capability Assessment

- **Ketersediaan Mekanisme Threshold:** **BELUM TERSEDIA (`NOT EXISTING`).**
  - Tidak ada tabel atau kolom `threshold` / `rules_config` pada `notification_settings` maupun `notification_schedules`.
  - Satu-satunya opsi kondisional yang ada saat ini hanyalah boolean `notification_schedules.send_when_empty` (khusus menentukan apakah laporan 0 Unpaid RFP tetap dikirim atau di-skip sebagai `skipped_no_unpaid_rfp`).
  - Pada domain Credit Limit (`app/Services/Travel/VendorCreditLimitService.php` L120–203), `getCreditSummary()` sudah menghitung `usage_percentage` secara akurat, tetapi `validateCreditAvailability()` hanya melakukan *hard block* saat sisa kredit tidak cukup (`100%`), tanpa mekanisme ambang peringatan dini (*warning threshold*) yang dapat dikonfigurasi.
- **Penyimpanan, Validasi & Audit Trail Threshold:**
  - Belum ada penyimpanan atau validator threshold per `notification_type`.
  - Namun, fondasi `NotificationSettingAuditLog` (`old_values` & `new_values` bertipe JSON pada `2026_12_01_000028_create_notification_setting_audit_logs_table.php`) **sudah siap** mencatat perubahan nilai threshold secara langsung begitu kolom/method mutasi threshold ditambahkan ke `NotificationSettingService`.

---

## 6. Notification Catalog Assessment

- **Cara Jenis Notifikasi Didaftarkan Saat Ini:**
  - Didaftarkan secara *ad-hoc* di kode melalui konstanta `NotificationSettingService::MODULE_TRAVEL`, `MODULE_FINANCE`, `TYPE_OUTSTANDING_REPORT`, dan method spesifik `ensureTravelOutstandingReportSetting()` yang dipanggil saat `Admin\NotificationSettingController@index` dibuka (`NotificationSettingController.php` L29).
  - Belum ada *Notification Catalog / Registry* terpusat yang mendeklarasikan daftar seluruh jenis notifikasi resmi EIMS beserta metadata kemampuannya.
- **Apakah Penambahan Jenis Notifikasi Membutuhkan Migration?**
  - **Untuk skema header dasar (`notification_settings`): TIDAK.** Kolom `module` (`varchar(50)`), `notification_type` (`varchar(50)`), dan `channel` (`varchar(20)`) bukan `ENUM`, sehingga menambah baris jenis notifikasi baru tidak membutuhkan migrasi.
  - **Namun untuk mendukung kapabilitas Phase 6.2–6.6: YA, dibutuhkan 1 migrasi additive fondasi** karena:
    1. `notification_delivery_logs.trigger_type` masih `ENUM('manual', 'scheduled')` (akan gagal menyimpan `'event'` atau `'threshold'` di MySQL).
    2. `notification_schedules.frequency_type` masih `ENUM('weekly', 'biweekly', 'monthly')` (belum mendukung `'daily'` untuk pengingat jatuh tempo harian).
    3. `notification_settings` belum memiliki kolom JSON/teks untuk `template_config` (subject/intro/outro) dan `threshold_config` (atau `rules_config`).
- **Keterhubungan Konfigurasi Baru dengan Komponen Existing:**
  - Begitu sebuah `NotificationSetting` baru didaftarkan melalui `NotificationSettingService::getOrCreateSetting()`, ia **otomatis terhubung** dengan:
    - Tabel & UI daftar `/admin/notification-settings`
    - Manajemen `notification_recipients` (TO/CC) & `resolveRecipients()`
    - `notification_setting_audit_logs` & `SystemActivityLogger`
    - Tampilan `notification_delivery_logs` di `/admin/system-activity-logs?tab=delivery_logs` (yang sudah memfilter secara dinamis lintas `module` dan `notification_type`).
  - **Catatan UI Detail (`show.blade.php`):** Saat ini `Admin\NotificationSettingController@show` selalu menampilkan panel *Konfigurasi Jadwal Pengiriman* untuk semua setting. Untuk notifikasi murni berbasis event (tanpa jadwal), panel jadwal perlu ditampilkan secara kondisional berdasarkan metadata katalog (`supports_schedule`).

---

## 7. Existing Features vs Missing Capabilities

| Kemampuan | Status Saat Ini | Keterangan Teknis |
|---|---|---|
| Master activation toggle (`is_active`) | **TERSEDIA** | Terintegrasi di UI list, UI detail, `resolveRecipients()`, scheduler, dan audit log. |
| Multi-recipient TO & CC + aktivasi/nonaktivasi | **TERSEDIA** | Mendukung internal employee, user, shared mailbox, dan eksternal dengan snapshot immutable. |
| Jadwal `Weekly`, `Biweekly` (14-hari anchor), `Monthly` | **TERSEDIA** | `NotificationScheduleCalculator` (`Asia/Jakarta`). |
| Jadwal `Daily` (Harian) | **BELUM TERSEDIA** | `NotificationScheduleCalculator` & enum DB baru mendukung `weekly`, `biweekly`, `monthly`. |
| Delivery Logs & System Activity Logs | **TERSEDIA** | Terpusat di `/admin/system-activity-logs` khusus `System Administrator`. |
| Configuration Audit History | **TERSEDIA** | `notification_setting_audit_logs` mencatat `old_values` & `new_values` dalam transaksi. |
| Notification Catalog Registry (lintas modul) | **BELUM TERSEDIA** | Baru ada `SUPPORTED_MODULES` dan `ensureTravelOutstandingReportSetting()`. |
| Trigger `event` & `threshold` + Event Idempotency | **BELUM TERSEDIA** | Enum `trigger_type` baru `manual`\|`scheduled`; belum ada `forEventRun()`/`forThresholdRun()`. |
| Custom Subject, Intro, Outro + Placeholder Whitelist | **BELUM TERSEDIA** | Subject & HTML body masih hardcoded di service masing-masing. |
| Threshold Configuration & Validation | **BELUM TERSEDIA** | Belum ada kolom penyimpanan maupun skema validasi threshold per jenis notifikasi. |
| Generic Email Delivery Service / Job (non-VOR) | **BELUM TERSEDIA** | `VendorOutstandingReportDeliveryService` & `SendVendorOutstandingReportEmailJob` khusus VOR. |

---

## 8. Compatibility Assessment for Phase 6.2–6.6

### 1. Travel Project & SPD Notification (Phase 6.2)
- **Kondisi Domain Saat Ini:** `SpdObserver` -> `SyncApprovedSpdToTravelJob` -> `TravelRequestService::syncFromApprovedSpd()` membuat `TravelRequest` otomatis dari SPD approved, dan `TravelRequestController` mengelola Travel Project (`source_type = 'project'`). Saat ini SPD memakai `Illuminate\Notifications\Notification` terpisah, sedangkan auto-sync Travel Request hanya menulis `Log::info()`.
- **Kesiapan & Gap:** Membutuhkan **Event Trigger** (`trigger_type = 'event'`), pendaftaran di **Notification Catalog** (`supports_schedule = false`), **Generic Notification Delivery Service/Job** (agar penerima TO/CC tambahan seperti tim Travel/GA HO dapat diatur dari Notification Settings dan tercatat di `notification_delivery_logs`), serta `forEventRun()` idempotency key (mis. per `travel_request_id` + event).

### 2. Passenger Travel Purpose (Phase 6.3, jika membutuhkan notifikasi)
- **Kondisi Domain Saat Ini:** `TravelRequestPassenger` (`travel_request_passengers`) belum memiliki kolom `travel_purpose` (baru akan ditambah di Phase 6.3).
- **Kesiapan & Gap:** Jika hanya berupa informasi tambahan di dalam email Travel/SPD, cukup ditambahkan ke **Placeholder Whitelist / Context Data** tanpa jenis notifikasi baru. Jika membutuhkan notifikasi event tersendiri, dapat langsung menumpang pada mekanisme Event Trigger yang disiapkan untuk Phase 6.1.3/6.2.

### 3. RFP Due Date Reminder (Phase 6.5)
- **Kondisi Domain Saat Ini:** Berdasarkan migrasi `2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php`, tabel `travel_rfps` saat ini **hanya memiliki `rfp_date` dan belum memiliki kolom `due_date`** (akan menjadi cakupan domain Phase 6.5).
- **Kesiapan & Gap Fondasi Notifikasi:**
  1. Membutuhkan frekuensi jadwal **`daily`** (`FREQ_DAILY`) pada `NotificationScheduleCalculator` dan `notification_schedules.frequency_type` agar pengecekan jatuh tempo berjalan setiap hari.
  2. Membutuhkan **Threshold / Lead-Time Config** (mis. pengingat H-X hari sebelum `due_date` dan/atau lewat jatuh tempo) pada `notification_settings`.
  3. Membutuhkan **Idempotency Key berbasis entitas + tahap reminder** agar RFP yang sama tidak dikirimi email berulang pada tahap pengingat yang sama.

### 4. Vendor Credit Limit Warning (Phase 6.6)
- **Kondisi Domain Saat Ini:** `VendorCreditLimitService::getCreditSummary()` sudah menghitung `credit_limit`, `reserved_credit`, `used_credit`, `available_credit`, dan `usage_percentage`.
- **Kesiapan & Gap Fondasi Notifikasi:**
  1. Membutuhkan **Threshold Management** (mis. persentase peringatan `warning_threshold_percent` atau sisa plafon minimum) pada `notification_settings`.
  2. Membutuhkan **Trigger `threshold`** pada `notification_delivery_logs.trigger_type` yang dipicu saat `reserved_credit` / `used_credit` berubah (booking/quotation/RFP dibuat).
  3. Membutuhkan **Cooldown / State-Reset Idempotency** (mis. hanya kirim 1 kali saat vendor melewati ambang batas dalam periode/siklus kredit aktif hingga penggunaan turun kembali di bawah ambang atau RFP dibayar) agar tidak membanjiri inbox Finance/GA HO pada setiap transaksi kecil.

---

## 9. Business Decisions Required

Sebelum implementasi ekstensi fondasi (Phase 6.1.3 implementation), keputusan bisnis berikut perlu dikonfirmasi:
1. **Kebijakan Penerima pada Notifikasi Transaksional (Phase 6.2 SPD/Travel):** Apakah daftar TO/CC di `Notification Settings` berfungsi sebagai **penerima utama** (untuk notifikasi grup seperti GA HO / Finance) atau sebagai **CC/monitoring tambahan** di samping penerima dinamis transaksional (pemohon/approver terkait)?
2. **Batas Kustomisasi Template Email:** Apakah disetujui bahwa System Administrator hanya dapat mengubah **Subject, Paragraf Pembuka (Intro), dan Paragraf Penutup (Outro)** menggunakan placeholder resmi (`{{...}}`), sedangkan tabel data dan lampiran PDF tetap dikunci di kode demi keamanan dan kerapian layout Outlook?
3. **Dukungan Frekuensi Jadwal Harian (`Daily`):** Apakah opsi frekuensi `Harian (Daily)` pada Schedule disetujui untuk ditambahkan guna mempersiapkan *RFP Due Date Reminder* (Phase 6.5)?
4. **Aturan Anti-Spam (Cooldown) untuk Threshold Notification:** Untuk *Credit Limit Warning* (Phase 6.6), apakah peringatan dikirim maksimal **1 kali per vendor per hari** selama masih melewati threshold, atau **1 kali per pelanggaran ambang batas** sampai utilisasi turun kembali?

---

## 10. Technical Recommendations

1. **Perkenalkan `NotificationTypeRegistry` (Code-Defined Catalog):**
   - Definisikan setiap jenis notifikasi secara deklaratif di kode PHP (modul, tipe, nama default, deskripsi, channel, `trigger_modes`: `['manual', 'scheduled']` / `['event']` / `['threshold']`, `supports_schedule`, `threshold_schema`, `default_template`, dan `allowed_placeholders`), lalu sinkronkan baris headernya secara idempoten ke `notification_settings` (tanpa duplikasi).
2. **Gunakan Pendekatan Template Aman Berbasis Placeholder Whitelist:**
   - Simpan `subject_template`, `intro_template`, `outro_template` (nullable, fallback ke default katalog jika kosong).
   - Lakukan substitusi `{{placeholder}}` menggunakan `e()` (HTML-escaped) dan validasi saat simpan bahwa seluruh placeholder yang diketik admin terdaftar dalam `allowed_placeholders` jenis notifikasi tersebut (mencegah salah ketik & mencegah SSTI/XSS).
3. **Simpan Threshold dalam Kolom JSON Tervalidasi (`threshold_config`):**
   - Karena bentuk threshold berbeda per notifikasi (persentase untuk Credit Limit vs jumlah hari H-X untuk RFP Due Date), kolom `threshold_config` JSON pada `notification_settings` yang divalidasi terhadap `threshold_schema` milik katalog jauh lebih fleksibel daripada menambah kolom spesifik per fitur, serta langsung tercatat utuh (`old_values`/`new_values`) di `notification_setting_audit_logs`.
4. **Ekstrak `InternalNotificationDeliveryService` / Generic Job:**
   - Pertahankan `VendorOutstandingReportDeliveryService` utuh 100% (atau jadikan pengguna kontrak yang sama) agar fitur VOR yang sudah stabil tidak terganggu, sambil menyediakan pipeline pengiriman generik untuk notifikasi event/threshold/scheduled baru yang menulis ke `notification_delivery_logs` dan mengirim via `eims-notification@rapidinfrastruktur.com`.

---

## 11. Minimal Implementation Proposal (Untuk Tahap Berikutnya Bila Disetujui)

Tanpa mengubah menu (tetap di `/admin/notification-settings` & `/admin/system-activity-logs`) dan tanpa menyentuh alur VOR existing:
1. **1 Migrasi Additive Fondasi:**
   - Tambah kolom nullable `template_config` (JSON) dan `threshold_config` (JSON) pada `notification_settings`.
   - Perluas `notification_schedules.frequency_type` mencakup `'daily'` (`daily`, `weekly`, `biweekly`, `monthly`).
   - Perluas `notification_delivery_logs.trigger_type` mencakup `'event'` dan `'threshold'` (`manual`, `scheduled`, `event`, `threshold`) serta tambah kolom nullable `context_meta` (JSON) bila diperlukan.
2. **Service Extensions:**
   - `NotificationCatalogRegistry`: registrasi metadata kapabilitas per `(module, notification_type)`.
   - `NotificationTemplateRenderer`: validasi placeholder whitelist & rendering aman dengan fallback ke default VOR.
   - `NotificationScheduleCalculator`: tambah dukungan `FREQ_DAILY`.
   - `NotificationIdempotencyKeyGenerator`: tambah `forEventRun()` dan `forThresholdRun()` (dengan dukungan bucket/cooldown).
   - `NotificationSettingService`: tambah `updateTemplateConfig()` & `updateThresholdConfig()` yang otomatis menulis `NotificationSettingAuditLog` + `SystemActivityLog`.
3. **Conditional UI Panels pada `/admin/notification-settings/{setting}`:**
   - Tampilkan panel *Schedule* hanya jika `supports_schedule = true`.
   - Tampilkan panel *Threshold Configuration* hanya jika `supports_threshold = true`.
   - Tampilkan panel *Email Template (Subject, Intro, Outro + daftar chip Placeholder resmi)* jika `supports_template = true`.

---

## 12. Files and Components Investigated

- **Migrations:**
  - `database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php`
  - `database/migrations/2026_11_26_000026_create_notification_settings_tables.php`
  - `database/migrations/2026_12_01_000027_create_system_activity_logs_table.php`
  - `database/migrations/2026_12_01_000028_create_notification_setting_audit_logs_table.php`
- **Models:**
  - `app/Models/Notification/NotificationSetting.php`
  - `app/Models/Notification/NotificationRecipient.php`
  - `app/Models/Notification/NotificationSchedule.php`
  - `app/Models/Notification/NotificationDeliveryLog.php`
  - `app/Models/Notification/NotificationSettingAuditLog.php`
  - `app/Models/SystemActivityLog.php`
  - `app/Models/Travel/TravelRfp.php`
  - `app/Models/Travel/TravelRequestPassenger.php`
- **Services, Jobs, Observers & Commands:**
  - `app/Services/Notification/NotificationSettingService.php`
  - `app/Services/Notification/NotificationScheduleCalculator.php`
  - `app/Services/Notification/NotificationIdempotencyKeyGenerator.php`
  - `app/Services/Notification/VendorOutstandingReportDeliveryService.php`
  - `app/Services/SystemActivityLogger.php`
  - `app/Services/Travel/VendorOutstandingReportService.php`
  - `app/Services/Travel/VendorCreditLimitService.php`
  - `app/Services/Travel/TravelRequestService.php`
  - `app/Services/Travel/MicrosoftGraphMailService.php`
  - `app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php`
  - `app/Jobs/Travel/SyncApprovedSpdToTravelJob.php`
  - `app/Observers/SpdObserver.php`
  - `app/Console/Commands/Travel/DispatchScheduledVendorOutstandingReportsCommand.php`
- **Controllers, Routes & Views:**
  - `app/Http/Controllers/Admin/NotificationSettingController.php`
  - `app/Http/Controllers/Admin/SystemActivityLogController.php`
  - `app/Http/Controllers/Travel/VendorOutstandingReportController.php`
  - `app/Http/Controllers/HR/LeaveRequestController.php`
  - `routes/web.php`, `routes/console.php`
  - `resources/views/admin/notification_settings/index.blade.php`, `show.blade.php`

---

## 13. Regression Risks

1. **Perubahan Enum pada MySQL (`frequency_type` & `trigger_type`):** Modifikasi kolom `ENUM` harus tetap menyertakan seluruh nilai existing (`weekly`, `biweekly`, `monthly` dan `manual`, `scheduled`) serta kompatibel dengan SQLite `:memory:` pada test suite PHPUnit.
2. **Backward Compatibility Vendor Outstanding Report:** Jika `template_config` bernilai `null` (belum pernah diubah admin), output `buildEmailSubject()` dan `buildEmailHtmlBody()` harus tetap **identik 100%** dengan format saat ini agar tidak mematahkan ekspektasi Finance maupun test existing.
3. **Isolasi Komunikasi Vendor (`mia@rapidinfrastruktur.com`):** Katalog notifikasi dinamis hanya boleh mencakup notifikasi internal (`eims-notification@rapidinfrastruktur.com`) dan dilarang memasukkan email operasional ke vendor (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, `sendInboundThreadNotification`).
4. **Kinerja Transaksi pada Event/Threshold Trigger:** Pengiriman notifikasi berbasis event atau threshold wajib selalu di-dispatch ke **Laravel Queue (`afterCommit`)** agar kegagalan/latensi Microsoft Graph tidak pernah menggagalkan atau memperlambat transaksi bisnis utama (pembuatan Travel Request, SPD, atau Booking).

---

## 14. Git Status and Confirmation of Read-Only Execution

- **Branch Aktif:** `main`
- **HEAD Commit:** `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`
- **Git Status Sebelum Investigasi:** `217` entri pada `git status --short`
- **Git Status Sesudah Investigasi:** `218` entri pada `git status --short` *(hanya bertambah file laporan investigasi ini; seluruh perubahan lokal existing dipertahankan utuh)*
- **Konfirmasi Kepatuhan Guardrails:**
  - **READ-ONLY penuh:** Tidak ada file aplikasi, controller, service, model, view, route, konfigurasi, `.env`, atau permission yang diubah.
  - Tidak ada migration atau seeder yang dibuat atau dijalankan.
  - Tidak ada perubahan database maupun akses ke Production.
  - Tidak ada email yang dikirim, dan tidak ada perintah `git commit`, `push`, `reset`, `stash`, `checkout`, atau `clean` yang dijalankan.
