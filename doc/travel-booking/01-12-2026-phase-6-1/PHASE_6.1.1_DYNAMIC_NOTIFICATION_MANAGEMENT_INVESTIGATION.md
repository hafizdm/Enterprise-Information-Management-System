# LAPORAN INVESTIGASI BISNIS & TEKNIS — PHASE 6.1.1
## Dynamic Notification Management (READ-ONLY)

**Proyek:** Laravel EIMS – PT Rapid Infrastruktur Indonesia  
**Modul Fokus:** EIMS Travel Management & Cross-Module Notification Foundation  
**Branch Aktif:** `main` (Commit HEAD: `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`)  
**Tanggal Investigasi:** 1 Desember 2026  
**Sifat Pekerjaan:** **READ-ONLY** *(tidak ada perubahan kode, migrasi, seeder, konfigurasi, `.env`, atau database)*

---

## 1. Executive Summary

Fondasi Notification Setting yang dibangun pada Phase 5.5.5.5 (`notification_settings`, `notification_recipients`, `notification_schedules`, `notification_delivery_logs`, beserta `NotificationSettingService`, `NotificationScheduleCalculator`, `NotificationIdempotencyKeyGenerator`, `VendorOutstandingReportDeliveryService`, dan `DispatchScheduledVendorOutstandingReportsCommand`) sudah memiliki arsitektur lintas modul (*cross-module ready*) di level skema database dan service inti (`module`, `notification_type`, `channel`), **tetapi pada layer Controller, Route, UI, dan integrasi modul baru dimanfaatkan oleh satu use case tunggal**: **Travel -> Vendor Outstanding Report (Email)**.

Sementara itu, modul internal lain (**Leave Notification**, **SPD Notification**) dan jalur eksternal (**Vendor Communication**) masih berjalan melalui mekanisme terpisah (`Illuminate\Notifications\Notification` via `MicrosoftGraphApiTransport`, serta `MicrosoftGraphMailService` untuk thread vendor).

**Kesimpulan Utama:** Fondasi existing **dapat diperluas** menjadi *Dynamic Notification Management* lintas modul **tanpa membangun sistem duplikat**, dengan syarat menambahkan komponen pelengkap pada layer: (1) katalog/registry event & trigger per modul, (2) pengaturan threshold/parameter aturan (*rule config*), (3) pengelolaan template email atau renderer terstruktur yang aman, (4) UI & routing generik berbasis `{module}/{notificationType}` serta toggle `NotificationSetting->is_active`, dan (5) audit log perubahan konfigurasi (*configuration audit trail*).

---

## 2. Existing Architecture

Arsitektur notifikasi EIMS saat ini terbagi menjadi **3 jalur pengiriman** yang sudah terpisah mailbox-nya:
1. **Jalur Terkelola Dinamis (Dynamic Notification Engine):**
   - Digunakan oleh **Vendor Outstanding Report** (`travel` / `outstanding_report` / `email`).
   - Alur: `TravelNotificationSettingController` + `VendorOutstandingReportController` + `DispatchScheduledVendorOutstandingReportsCommand` -> `NotificationSettingService` -> `VendorOutstandingReportDeliveryService` -> `SendVendorOutstandingReportEmailJob` -> `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()` (mailbox `eims-notification@rapidinfrastruktur.com`).
2. **Jalur Laravel Notification (`ShouldQueue` + `MailChannel`):**
   - Digunakan oleh **Leave** (`LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `LeaveApprovedHrNotification`, `LeaveRejectedEmployeeNotification`) dan **SPD** (`SpdApprovalResultNotification`, `SpdReportNotification`).
   - Menggunakan `MicrosoftGraphApiTransport` dengan sender lokal `eims-notification@rapidinfrastruktur.com`. Penerima masih ditentukan langsung oleh controller pemanggil (termasuk email HR hardcoded pada `LeaveRequestController`).
3. **Jalur Komunikasi Vendor Eksternal (`MicrosoftGraphMailService`):**
   - Digunakan oleh `sendInquiry()`, `sendRevision()`, `sendFinalBookingConfirmation()`, `pollActiveInquiries()`, dan `sendInboundThreadNotification()`.
   - Tetap menggunakan mailbox `mia@rapidinfrastruktur.com` dan `vendor_email_messages`. Jalur ini **tidak boleh** disatukan ke UI konfigurasi notifikasi internal agar tidak mengganggu thread Outlook vendor.

---

## 3. Database & Model Mapping

Berdasarkan migrasi `database/migrations/2026_11_26_000026_create_notification_settings_tables.php` dan model di `app/Models/Notification/`:

| Tabel & Model | Kolom Utama / Struktur | Relasi & Constraint | Catatan Kemampuan |
|---|---|---|---|
| `notification_settings` (`NotificationSetting`) | `module` (varchar 50), `notification_type` (varchar 50), `channel` (varchar 20, default `email`), `name`, `description`, `is_active`, `created_by`, `updated_by` | Unique `(module, notification_type, channel)` (`uk_nset_module_type_channel`); Index `(module, is_active)`; `hasMany(recipients)`, `hasOne(schedule)`, `hasMany(deliveryLogs)` | **Sudah siap lintas modul**, namun belum memiliki kolom `template`, `threshold`, atau `config` JSON. |
| `notification_recipients` (`NotificationRecipient`) | `notification_setting_id`, `recipient_type` (`to` / `cc`), `name`, `email`, `user_id`, `employee_id`, `is_active`, `notes`, `created_by`, `updated_by` | Unique `(notification_setting_id, email, recipient_type)`; `belongsTo(setting, user, employee)` | Mendukung internal employee, user, maupun email eksternal/shared mailbox. |
| `notification_schedules` (`NotificationSchedule`) | `notification_setting_id` (unique), `frequency_type` (`weekly`, `biweekly`, `monthly`), `day_of_week`, `time_of_day`, `timezone` (`Asia/Jakarta`), `anchor_date`, `monthly_type`, `day_of_month`, `monthly_week_ordinal`, `monthly_day_of_week`, `is_active`, `send_when_empty`, `last_run_at`, `next_run_at` | `unique('uk_nsched_setting_id')` -> **1 setting hanya boleh punya 1 schedule**; Index `(is_active, next_run_at)` | Hanya mendukung notifikasi **berbasis jadwal waktu**, belum menyimpan rule/threshold event-driven. |
| `notification_delivery_logs` (`NotificationDeliveryLog`) | `notification_setting_id`, `module`, `notification_type`, `channel`, `trigger_type` (`manual`, `scheduled`), `triggered_by`, `subject`, `recipients_to_snapshot`, `recipients_cc_snapshot`, `attachment_meta`, `total_outstanding_amount`, `unpaid_rfp_count`, `delivery_request_key` (unique), `status` (`queued`, `processing`, `accepted_by_graph`, `skipped`, `failed`), `graph_status`, `attempts`, `graph_message_id`, `internet_message_id`, `error_message`, `sent_at`, `failed_at` | `belongsTo(setting, triggeredBy)` | Memiliki kolom spesifik Travel (`total_outstanding_amount`, `unpaid_rfp_count`) serta `trigger_type` yang hanya enum `manual` \| `scheduled` (belum ada `event` / `threshold`). |

---

## 4. Service & Delivery Mapping

| Komponen | Lokasi | Peran & Keterbatasan Saat Ini |
|---|---|---|
| `NotificationSettingService` | `app/Services/Notification/NotificationSettingService.php` | Sudah generik untuk `getSetting($module, $type, $channel)`, `getOrCreateSetting(...)`, `setSettingActive()`, `addRecipient()`, `updateRecipient()`, `toggleRecipientActive()`, `resolveRecipients()`, `upsertSchedule()`, `toggleScheduleActive()`, `getDueSchedules($asOf, $module)`, `advanceScheduleAfterRun()`, dan key generator. **Namun** masih menyimpan helper khusus `ensureTravelOutstandingReportSetting()` dan belum memiliki manajemen template/threshold/trigger. |
| `NotificationScheduleCalculator` | `app/Services/Notification/NotificationScheduleCalculator.php` | Mendukung `weekly`, `biweekly` (anchor 14 hari), `monthly` (`day_of_month` & `day_pattern` ordinal), dan timezone `Asia/Jakarta`. Siap dipakai ulang lintas modul. |
| `NotificationIdempotencyKeyGenerator` | `app/Services/Notification/NotificationIdempotencyKeyGenerator.php` | Mendukung `forScheduledRun()` (`sched:...`) dan `forManualRun()` (`manual:...`). Belum ada format `forEventRun()` jika dibutuhkan untuk event/threshold lintas modul. |
| `VendorOutstandingReportDeliveryService` | `app/Services/Notification/VendorOutstandingReportDeliveryService.php` | Khusus Vendor Outstanding Report: mengambil `resolveRecipients()`, membekukan snapshot TO/CC, merender PDF DomPDF, menyusun HTML body **secara hardcoded di method `buildEmailHtmlBody()`**, dan mengirim via `MicrosoftGraphMailService::sendNotificationEmailWithAttachment()`. |
| `SendVendorOutstandingReportEmailJob` | `app/Jobs/Travel/SendVendorOutstandingReportEmailJob.php` | Job queue khusus `VendorOutstandingReportDeliveryService::processDeliveryLog($deliveryLogId)` dengan `ShouldBeUnique`, `$tries = 3`, `$backoff = [15, 60, 180]`, dan penanganan `AmbiguousGraphDeliveryException`. |
| `DispatchScheduledVendorOutstandingReportsCommand` | `app/Console/Commands/Travel/DispatchScheduledVendorOutstandingReportsCommand.php` | Terdaftar di `routes/console.php` (`everyMinute()`). Saat ini memfilter `module = 'travel'`, `notification_type = 'outstanding_report'`, `channel = 'email'`. |

---

## 5. Controller & UI Mapping

- **Routing (`routes/web.php` baris 395–422):**
  Seluruh route berada di bawah prefix `notification-settings/travel/...`:
  - `GET notification-settings/travel/recipients` -> `TravelNotificationSettingController@index` (`notification-setting.view`)
  - `POST/PUT/PATCH notification-settings/travel/recipients*` -> `storeRecipient`, `updateRecipient`, `toggleRecipient` (`notification-setting.manage`)
  - `PUT/PATCH notification-settings/travel/schedule*` -> `updateSchedule`, `toggleSchedule` (`notification-setting.manage`)
  - `GET notification-settings/travel/delivery-logs` & `/{deliveryLog}` -> `TravelNotificationDeliveryLogController@index`, `@show` (menggunakan `authorizeDeliveryLogAccess()`)
- **Controller:**
  - `TravelNotificationSettingController` mengunci akses pada `MODULE_TRAVEL` + `TYPE_OUTSTANDING_REPORT` melalui `assertBelongsToTravelSetting()`. Belum ada controller indeks lintas modul atau pengaturan setting header (`is_active`), trigger, threshold, maupun template.
  - `TravelNotificationDeliveryLogController` memfilter log secara hardcoded ke `module = 'travel'` dan `notification_type = 'outstanding_report'`.
- **Views (`resources/views/notification_settings/travel/`):**
  - `recipients.blade.php`: mengelola daftar penerima TO/CC (internal employee & input manual), form konfigurasi jadwal dinamis (`weekly`/`biweekly`/`monthly` + `send_when_empty`), dan toggle aktif/nonaktif **jadwal** (`schedule.toggle`). **Tidak ada** tombol toggle aktif/nonaktif `NotificationSetting->is_active` di UI.
  - `delivery_logs.blade.php` & `delivery_log_show.blade.php`: menampilkan ringkasan status (5 status resmi), filter `status`/`trigger_type`/`search`, snapshot penerima immutable, metadata attachment, dan pesan error yang sudah disensor (`[REDACTED]`).

---

## 6. Trigger Integration Mapping

| Modul / Fitur | Mekanisme Trigger Saat Ini | Mailbox Pengirim | Penerima | Menggunakan `NotificationSetting`? |
|---|---|---|---|---|
| **Vendor Outstanding Report (Manual)** | `VendorOutstandingReportController@sendEmail` -> `VendorOutstandingReportDeliveryService::createDeliveryRequest('manual', ...)` -> `SendVendorOutstandingReportEmailJob` | `eims-notification@rapidinfrastruktur.com` | Dinamis dari `notification_recipients` (TO & CC) | **Ya** |
| **Vendor Outstanding Report (Scheduled)** | `routes/console.php` (`everyMinute`) -> `DispatchScheduledVendorOutstandingReportsCommand` -> `createDeliveryRequest('scheduled', ...)` -> `SendVendorOutstandingReportEmailJob` | `eims-notification@rapidinfrastruktur.com` | Dinamis dari `notification_recipients` (TO & CC) | **Ya** |
| **Leave Notification** | `LeaveRequestController` memanggil `notify()` untuk `LeaveSubmittedNotification`, `LeaveApprovedEmployeeNotification`, `LeaveApprovedHrNotification`, `LeaveRejectedEmployeeNotification` | `eims-notification@rapidinfrastruktur.com` | Dinamis ke Manager/Karyawan, **kecuali** HR monitoring hardcoded (`iwan.krisnawan@rapidinfrastruktur.com` pada `LeaveRequestController`) | **Tidak** |
| **SPD & SPD Report Notification** | `SpdController`, `SpdApprovalController`, `SpdReportController`, `SpdReportApprovalController` memanggil `SpdApprovalResultNotification` & `SpdReportNotification` | `eims-notification@rapidinfrastruktur.com` | Dinamis ke Manager/Approver/Pembuat SPD dari relasi model | **Tidak** |
| **Vendor Communication** | `MicrosoftGraphMailService`: `sendInquiry()`, `sendRevision()`, `sendFinalBookingConfirmation()`, `sendInboundThreadNotification()`, `pollActiveInquiries()` | `mia@rapidinfrastruktur.com` | Email vendor kategori (`vendor_category_contacts`) & CC internal requester | **Tidak** (jalur eksternal operasional, terpisah) |

---

## 7. Role & Permission Mapping

Berdasarkan `database/seeders/RolePermissionSeeder.php`, `TravelNotificationSettingController`, `TravelNotificationDeliveryLogController`, dan `routes/web.php`:
- **Permission yang tersedia:**
  1. `notification-setting.view`
  2. `notification-setting.manage`
- **Role pemegang permission (`RolePermissionSeeder`):**
  - `System Administrator`: memiliki `notification-setting.view` dan `notification-setting.manage`.
  - `Finance`: memiliki `notification-setting.view` dan `notification-setting.manage`.
  - Role lain (`HRD`, `GA HO`, `HR/GA Site`, `Board of Director`, `Employee`, `Employee Approval`, `Document Control`): **tidak memiliki** `notification-setting.view` maupun `notification-setting.manage`.
- **Pengecualian pada Delivery Log:** `TravelNotificationDeliveryLogController::authorizeDeliveryLogAccess()` mengizinkan user dengan `notification-setting.view` **atau** Gate `viewVendorOutstandingReport` pada `TravelRfp::class` (sehingga user Finance/BOD yang berhak melihat laporan Outstanding juga dapat mengaudit Delivery Log laporan tersebut).

---

## 8. Dynamic Capability Assessment

| No | Kemampuan Dynamic Notification | Status | Bukti & Penjelasan Kondisi Aktual |
|---|---|---|---|
| 1 | Mengatur beberapa penerima | **EXISTING** | Tabel `notification_recipients`, `NotificationSettingService` (TO/CC, deduplikasi case-insensitive, validasi RFC email, internal employee/eksternal), dan UI `recipients.blade.php` sudah berfungsi penuh untuk setting yang terhubung. |
| 2 | Mengatur trigger notifikasi | **PARTIAL** | Sistem sudah mendukung trigger `manual` dan `scheduled` (`weekly`, `biweekly`, `monthly`, `send_when_empty`), tetapi belum mendukung pemilihan/konfigurasi trigger berbasis *domain event* (misal: saat RFP dibuat, saat Credit Limit terlampaui, saat approval HR) melalui database/UI. |
| 3 | Mengatur threshold | **NOT EXISTING** | Tidak ada tabel, kolom, service, atau UI untuk menyimpan maupun mengevaluasi nilai ambang batas (*threshold*, misalnya umur RFP > X hari, utilisasi credit limit >= Y%, atau nominal minimum). |
| 4 | Mengelola template email | **NOT EXISTING** | Tidak ada tabel `notification_templates` maupun editor UI. Subjek dan HTML body `VendorOutstandingReportDeliveryService` di-hardcode di kode PHP (`buildEmailSubject()`, `buildEmailHtmlBody()`), sedangkan Leave & SPD menggunakan Blade/MailMessage statis di kelas `Notification`. |
| 5 | Mengaktifkan atau menonaktifkan notifikasi | **PARTIAL** | `NotificationSetting->is_active` sudah ada di DB dan `NotificationSettingService::setSettingActive()`, serta `DeliveryService` sudah memblokir pengiriman bila `setting_active = false`. **Namun** UI & route saat ini hanya memiliki toggle untuk `schedule->is_active` dan `recipient->is_active`, belum ada toggle UI untuk `NotificationSetting->is_active`. |
| 6 | Melihat Delivery Log | **EXISTING** | `notification_delivery_logs`, `TravelNotificationDeliveryLogController`, dan view `delivery_logs.blade.php` + `delivery_log_show.blade.php` sudah berfungsi (lengkap dengan filter, ringkasan 5 status, snapshot immutable, dan redaksi token). Perlu generalisasi filter modul/tipe jika diperluas lintas modul. |
| 7 | Menggunakan konfigurasi lintas modul | **PARTIAL** | Skema `notification_settings` (`module`, `notification_type`, `channel`) dan `NotificationSettingService` sudah dirancang lintas modul. **Namun** UI, route (`/notification-settings/travel/...`), `TravelNotificationSettingController`, `TravelNotificationDeliveryLogController`, dan scheduler command masih terkunci pada `travel` / `outstanding_report`. |

---

## 9. Gap Analysis

1. **Gap Katalog Event & Trigger:** Belum ada definisi *Notification Registry* (daftar resmi `module` + `notification_type` + jenis trigger yang valid: `scheduled`, `event`, `threshold`, `manual`) sehingga UI generik belum tahu notifikasi apa saja yang tersedia untuk dikonfigurasi.
2. **Gap UI Toggle Master Setting (`NotificationSetting->is_active`):** Service sudah siap, tetapi belum diekspos ke controller/route/UI.
3. **Gap Threshold & Rule Engine:** Belum ada struktur penyimpanan aturan (`rules_json` / tabel khusus) maupun evaluator kondisi (misal: `aging_days >= 30`, `credit_limit_usage_pct >= 80`).
4. **Gap Template Email Dinamis:** Belum ada penyimpanan subject/body template berbasis placeholder yang aman (XSS-safe & tanpa eksekusi kode arbitrer) serta preview template.
5. **Gap Integrasi Modul Lain (HR Leave / SPD / Finance Credit Limit):** HR Leave masih hardcode email HR (`iwan.krisnawan@rapidinfrastruktur.com`), dan belum ada adapter yang menghubungkan Laravel `Notification` ke `NotificationSettingService` + `NotificationDeliveryLog`.
6. **Gap Audit Trail Perubahan Konfigurasi:** `notification_settings`, `notification_recipients`, dan `notification_schedules` hanya menyimpan `created_by` & `updated_by` (timestamp & aktor terakhir), belum mencatat riwayat perubahan (*before/after diff*) saat konfigurasi diubah.
7. **Gap Generalisasi Delivery Log & Job:** `notification_delivery_logs` memiliki kolom khusus Travel (`total_outstanding_amount`, `unpaid_rfp_count`) dan `trigger_type` enum hanya `['manual', 'scheduled']`.

---

## 10. Business Recommendations

Rekomendasi berikut disiapkan berdasarkan kondisi aktual kode untuk dibahas sebelum implementasi:
1. **Model Konfigurasi Per-Modul (bukan Global Tunggal):** Gunakan `NotificationSetting` yang sudah memiliki kunci `(module, notification_type, channel)` sebagai unit konfigurasi per notifikasi dalam masing-masing modul (`travel`, `hr`, dll.), dengan dashboard pusat *Notification Management* yang memfilter akses sesuai role/permission modul.
2. **Pembagian Kewenangan Pengelolaan:** Pertahankan `System Administrator` sebagai pengelola penuh lintas modul, dan delegasikan pengelolaan per modul kepada pemilik proses bisnis (misal `Finance` untuk notifikasi Travel/Finance, `HRD` untuk notifikasi HR Leave/SPD jika diintegrasikan) dengan permission granular per modul (misal `notification-setting.travel.manage`, `notification-setting.hr.manage`) atau tetap menggunakan `notification-setting.manage` yang dipasangkan dengan scoping modul.
3. **Pemilihan Trigger Terkendali Berbasis Katalog:** Jangan mengizinkan user membuat trigger bebas; sediakan pilihan trigger dari katalog sistem yang tervalidasi (*scheduled* vs *event/threshold* yang memang didukung oleh kode).
4. **Template Email Berbasis Placeholder Terbatas (atau Hybrid):** Untuk laporan kompleks dengan tabel/PDF (seperti Vendor Outstanding Report), pertahankan layout tabel & PDF di kode/Blade teruji, sementara **subject, teks pembuka/penutup, dan catatan** dapat diedit melalui UI dengan placeholder whitelist (misal `{{report_date}}`, `{{total_outstanding}}`, `{{unpaid_count}}`).
5. **Pengelolaan Threshold Terstruktur:** Simpan parameter threshold dalam skema tervalidasi per `notification_type` (misal JSON tervalidasi atau kolom rule khusus dengan batas min/max dan `cooldown`/idempotency window agar tidak mengirim spam berulang).
6. **Pencatatan Perubahan Konfigurasi (Audit Trail):** Tambahkan tabel audit log konfigurasi (atau activity log terstruktur `actor_id`, `entity_type`, `entity_id`, `action`, `old_values`, `new_values`, `created_at`) untuk memenuhi kebutuhan tata kelola perusahaan.

---

## 11. Open Business Decisions

Keputusan bisnis berikut **belum ditetapkan** dan memerlukan konfirmasi manajemen/stakeholder sebelum Phase 6.1.2:
1. **Scope Modul Tahap Pertama:** Apakah Phase 6.1 hanya memperluas modul **Travel & Finance** (misal tambah notifikasi *Vendor Credit Limit Alert*, *Aging RFP Threshold*, *Travel Inquiry Escalation*), atau juga langsung mengintegrasikan **HR (Leave & SPD)** termasuk memindahkan penerima HR monitoring yang saat ini hardcoded?
2. **Hak Akses Pengelolaan:** Apakah `HRD` dan/atau `GA HO` akan diberi akses `notification-setting.view` / `notification-setting.manage` (dibatasi ke modulnya masing-masing), atau hanya `System Administrator` dan `Finance`?
3. **Kebijakan Trigger via UI:** Untuk setiap jenis notifikasi, apakah user boleh mengubah jenis trigger (misal mengganti event-based menjadi scheduled) atau hanya boleh mengaktifkan/menonaktifkan trigger yang sudah ditentukan bisnis serta mengatur jadwal/threshold-nya?
4. **Tingkat Kebebasan Edit Template Email:** Apakah cukup pengeditan *Subject + Intro/Outro Text + Placeholder*, atau dibutuhkan editor HTML/Markdown penuh beserta preview dan fallback default?
5. **Daftar Threshold Bisnis yang Diinginkan:** Parameter threshold apa saja yang benar-benar diperlukan (misal: batas penggunaan Credit Limit 80%/90%, umur Unpaid RFP > 30/60/90 hari, atau jumlah minimal nominal)?
6. **Retensi & Tampilan Audit Perubahan Konfigurasi:** Siapa yang berhak melihat log perubahan setting dan apakah perlu ditampilkan di UI bersama Delivery Log?

---

## 12. Proposed Implementation Scope

Jika disetujui, implementasi Phase 6.1 disarankan bertahap agar minim risiko regresi:
- **Phase 6.1.2 – Core Generalization & Governance:**
  - Ekspos toggle `NotificationSetting->is_active` di UI & controller.
  - Generalisasi `NotificationSetting` UI menjadi daftar notifikasi per modul (`/notification-settings` -> daftar modul/tipe) tanpa merusak route `notification-settings.travel.*` yang sudah ada (atau dengan redirect/alias kompatibel).
  - Tambahkan tabel/mekanisme `notification_setting_audit_logs` untuk mencatat setiap perubahan setting, recipient, schedule, threshold, dan template.
- **Phase 6.1.3 – Threshold, Template & Event Trigger Support:**
  - Tambahkan dukungan `trigger_mode` / `rules_config` (threshold) & `template_config` (subject/body intro-outro + placeholder whitelist) dengan fallback aman ke default kode existing.
  - Perluas `notification_delivery_logs.trigger_type` (misal `manual`, `scheduled`, `event`, `threshold`) dan `NotificationIdempotencyKeyGenerator::forEventRun()`.
- **Phase 6.1.4 – Module Onboarding (Bertahap):**
  - Integrasikan notifikasi baru (misal *Vendor Credit Limit Threshold Alert*, *HR Leave Monitoring Recipient*, dll.) satu per satu dengan pengujian terisolasi.

---

## 13. Risks & Non-Regression Considerations

1. **Risiko Regresi Jalur Vendor Communication (`mia@rapidinfrastruktur.com`):** Jangan pernah memigrasikan `sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`, atau `sendInboundThreadNotification` ke pengaturan penerima dinamis internal agar tidak membocorkan email internal atau memutus thread `conversationId` Outlook.
2. **Risiko Regresi Vendor Outstanding Report & Scheduler (Phase 5.5.5.5.13 & 5.5.5.5.14):** Perubahan skema `notification_settings`, `notification_schedules`, atau `notification_delivery_logs` harus bersifat *additive* (kolom baru nullable/default aman) agar seluruh fitur manual send, PDF attachment, snapshot immutable, dan scheduler `travel:dispatch-vendor-outstanding-reports` tetap berjalan 100%.
3. **Risiko Keamanan Template Injection / XSS:** Jika template email dapat diedit dari UI, dilarang mengevaluasi Blade/PHP dinamis dari input user; wajib menggunakan substitusi placeholder terkontrol dengan HTML escaping.
4. **Risiko Spam pada Threshold Trigger:** Notifikasi berbasis threshold (misal Credit Limit >= 80%) berisiko terkirim berulang kali setiap kali transaksi terjadi jika tidak disertai *idempotency/cooldown key* per entitas dan periode.
5. **Risiko Privilege Escalation Lintas Modul:** Membuka UI manajemen notifikasi ke role baru harus disertai pembatasan otorisasi per modul agar Finance tidak mengubah notifikasi HR dan sebaliknya.

---

## Rekomendasi Akhir

**Fondasi existing `NotificationSetting` SANGAT LAYAK diperluas (tidak perlu membangun sistem baru/duplikat)** karena struktur database (`module`, `notification_type`, `channel`), `NotificationSettingService`, `NotificationScheduleCalculator`, `NotificationIdempotencyKeyGenerator`, dan `NotificationDeliveryLog` sudah modular. Pengembangan selanjutnya cukup menambahkan komponen pelengkap (*Notification Registry*, toggle aktif/nonaktif setting di UI, evaluator *threshold*, pengelolaan *template* berbasis placeholder aman, dan *configuration audit log*) secara bertahap setelah keputusan bisnis pada Bagian 11 dikonfirmasi.

**Status:** Investigasi READ-ONLY selesai. Menunggu persetujuan dan keputusan bisnis Anda sebelum masuk ke tahap implementasi.
