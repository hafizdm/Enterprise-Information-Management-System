# TECHNICAL DESIGN SPECIFICATION — PHASE 6.1.5
## Dynamic Notification Management

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Module:** Centralized Notification Engine & Travel Management  
**Phase:** 6.1.5  
**Status:** **DRAFT — WAITING FOR APPROVAL GATE**  
**Basis:** Business Decisions Phase 6.1.4 & Capability Gap Investigation Phase 6.1.3  
**Mode:** **DESIGN ONLY (READ-ONLY)** *(tidak ada perubahan kode, database, migration, seeder, `.env`, atau Production)*

---

## 1. Ringkasan Eksekutif & Prinsip Arsitektur

Dokumen ini menetapkan spesifikasi teknis terperinci untuk memperluas fondasi **Notification Settings** (`/admin/notification-settings`) dan **System Activity Log** (`/admin/system-activity-logs`) menjadi **Dynamic Notification Management** lintas modul internal EIMS.

Seluruh rancangan disusun di atas **4 keputusan bisnis Phase 6.1.4**:
1. **Recipient Resolution — Combined:** Penerima dinamis dari konteks transaksi digabungkan secara deterministik (tanpa duplikasi) dengan penerima konfigurasi `TO` dan `CC` pada `Notification Settings`.
2. **Configurable Email Template:** System Administrator dapat mengatur `Subject`, `Intro`, dan `Outro` berbasis *placeholder whitelist* yang di-escape aman, sementara tabel finansial, lampiran PDF, dan tautan keamanan tetap dikunci di kode aplikasi.
3. **Schedule Engine — Daily Support:** Menambahkan frekuensi `Daily` (`daily`) di samping `Weekly`, `Biweekly` (anchor 14 hari), dan `Monthly` (tanggal & ordinal) dalam zona waktu `Asia/Jakarta` (`WIB`).
4. **Credit Limit Anti-Spam — Episode-Based:** Peringatan ambang batas dikirim tepat **1 kali per episode pelanggaran aktif** dan baru diizinkan mengirim lagi setelah kondisi pulih lalu melanggar kembali di kemudian hari.

**Prinsip Non-Regresi Mutlak:**
- **Vendor Outstanding Report (VOR)** tetap menghasilkan PDF, angka finansial, jadwal, serta `Subject` dan `HTML Body` yang **identik 100%** dengan perilaku saat ini apabila `template_config` belum dikonfigurasi (`null`).
- **Komunikasi Vendor Eksternal (`mia@rapidinfrastruktur.com`)** beserta `sendInquiry()`, `sendRevision()`, `sendFinalBookingConfirmation()`, `pollActiveInquiries()`, dan `sendInboundThreadNotification()` **tidak disentuh sama sekali** dan tetap terpisah dari dispatcher internal (`eims-notification@rapidinfrastruktur.com`).

---

## 2. Desain Database & Kompatibilitas Migration (1 Additive Migration)

Direncanakan tepat **1 file migrasi additive**:
`database/migrations/2026_12_01_000029_extend_notification_engine_for_dynamic_management.php`

### 2.1 Rincian Perubahan Skema

| Tabel | Perubahan | Tipe & Atribut | Dampak pada Data Eksisting |
|---|---|---|---|
| `notification_settings` | Tambah `template_config` | `json()->nullable()` setelah `description` | `NULL` pada baris VOR eksisting -> otomatis memakai template default kode. |
| `notification_settings` | Tambah `threshold_config` | `json()->nullable()` setelah `template_config` | `NULL` pada notifikasi yang tidak memakai threshold. |
| `notification_schedules` | Perluas `frequency_type` | Ubah ke `string('frequency_type', 20)->default('weekly')->change()` (atau perluasan `ENUM('daily','weekly','biweekly','monthly')`) | Seluruh jadwal `weekly`/`biweekly`/`monthly` eksisting tetap valid tanpa perubahan nilai. |
| `notification_delivery_logs` | Perluas `trigger_type` | Ubah ke `string('trigger_type', 30)->default('manual')->change()` (mendukung `manual`, `scheduled`, `event`, `threshold`) | Seluruh histori Delivery Log (`manual`, `scheduled`) tetap utuh 100%. |
| `notification_delivery_logs` | Tambah `context_meta` | `json()->nullable()` setelah `attachment_meta` | Menyimpan referensi entitas/episode (`subject_type`, `subject_id`, `episode_number`, `event_name`) tanpa menyalahgunakan `attachment_meta`. |
| `notification_threshold_states` *(Tabel Baru)* | Buat tabel state episode | `id`, `notification_setting_id` (FK `cascadeOnDelete`), `subject_type` (`varchar(100)`), `subject_id` (`bigint unsigned`), `threshold_key` (`varchar(60)` default `'default'`), `is_breached` (`boolean` default `false`), `episode_number` (`int unsigned` default `0`), `breached_at` (`timestamp` nullable), `recovered_at` (`timestamp` nullable), `last_evaluated_value` (`decimal(15,2)` nullable), `last_delivery_log_id` (nullable FK `nullOnDelete`), `timestamps()`, `UNIQUE(notification_setting_id, subject_type, subject_id, threshold_key)` | Tabel baru khusus pelacakan state episode pelanggaran & pemulihan (tidak mengubah tabel `vendor_credit_limits`). |

### 2.2 Kompatibilitas MySQL (`eims`) & SQLite (`:memory:` PHPUnit)

Hasil pemeriksaan pada migrasi existing (`2026_11_26_000026_create_notification_settings_tables.php`) menunjukkan bahwa `$table->enum(...)` pada Laravel 13 menghasilkan `ENUM(...)` di MySQL dan **`CHECK ("col" in (...))` constraint di SQLite**.
- Jika migrasi hanya menjalankan `if (DB::getDriverName() === 'mysql') ALTER TABLE ...`, maka pengujian PHPUnit di SQLite `:memory:` **akan gagal** dengan `CHECK constraint failed` saat menyimpan `'daily'`, `'event'`, atau `'threshold'`.
- **Solusi Desain:** Gunakan native schema modifier Laravel 13 `$table->string('frequency_type', 20)->default('weekly')->change()` dan `$table->string('trigger_type', 30)->default('manual')->change()` di dalam `Schema::table(...)`. Pendekatan ini membangun ulang definisi kolom secara aman pada MySQL **maupun** menghapus `CHECK` lama pada SQLite, sedangkan validasi nilai tetap dikunci ketat oleh konstanta whitelist di `NotificationScheduleCalculator::ALLOWED_FREQUENCIES` dan `InternalNotificationDispatcher::ALLOWED_TRIGGERS`.

---

## 3. Kontrak Komponen Inti

### 3.1 `NotificationTypeRegistry` (`App\Services\Notification\NotificationTypeRegistry`)

Sumber kebenaran tunggal berbasis kode untuk seluruh jenis notifikasi internal yang didukung. UI maupun Dispatcher membaca kapabilitas dari registry ini tanpa `if/else` hardcoded per halaman.

**Struktur Definisi Metadata (`NotificationTypeDefinition` / Array Terstruktur):**
```php
[
    'key' => 'travel.outstanding_report',          // "{module}.{notification_type}"
    'module' => 'travel',
    'module_label' => 'Travel Management',
    'notification_type' => 'outstanding_report',
    'channel' => 'email',
    'name' => 'Vendor Outstanding Report Email Notification',
    'description' => 'Pengiriman laporan Vendor Outstanding (RFP Unpaid) secara manual maupun terjadwal.',
    'supports_manual' => true,
    'supports_schedule' => true,
    'supports_event' => false,
    'supports_threshold' => false,
    'supports_template' => true,
    'allowed_frequencies' => ['daily', 'weekly', 'biweekly', 'monthly'],
    'default_template' => [
        'subject' => '[EIMS] Vendor Outstanding Report — PT Rapid Infrastruktur Indonesia ({{report_date}})',
        'intro' => 'Berikut kami sampaikan Vendor Outstanding Report (tagihan RFP berstatus UNPAID) dari sistem EIMS — PT Rapid Infrastruktur Indonesia dalam bentuk lampiran dokumen PDF.',
        'outro' => 'Rincian lengkap rekapitulasi per vendor serta daftar dokumen RFP berstatus UNPAID terlampir pada file PDF email ini.',
    ],
    'allowed_placeholders' => [
        'report_date' => 'Tanggal laporan dalam WIB (contoh: 01/12/2026)',
        'exported_at' => 'Waktu pembuatan laporan lengkap WIB',
        'unpaid_rfp_count' => 'Jumlah dokumen RFP berstatus UNPAID',
        'vendor_count' => 'Jumlah vendor yang memiliki tagihan outstanding',
        'total_outstanding' => 'Total nominal Outstanding Payables (Rp)',
        'period_display' => 'Rentang periode laporan',
    ],
    'threshold_schema' => [], // Diisi untuk tipe ber-threshold (mis. warning_percent, recovery_percent)
]
```

**Kontrak Method Utama:**
- `all(): array<string, array>` — seluruh definisi terdaftar.
- `get(string $module, string $notificationType, string $channel = 'email'): ?array`
- `forSetting(NotificationSetting $setting): ?array`
- `syncRegisteredSettings(?int $actorUserId = null): void` — memastikan baris header `notification_settings` untuk setiap definisi aktif tersedia secara idempoten tanpa menimpa perubahan `is_active`, `template_config`, atau `threshold_config` milik admin.

---

### 3.2 Combined Recipient Resolver (`NotificationSettingService::resolveCombinedRecipients()`)

Mengimplementasikan keputusan bisnis **Combined Recipient Resolution** tanpa mengubah perilaku `resolveRecipients()` lama bila dipanggil tanpa penerima dinamis:

**Kontrak Input:**
```php
public function resolveCombinedRecipients(
    string $module,
    string $notificationType,
    array $dynamicTo = [],   // [['name' => '...', 'email' => '...'], ...]
    array $dynamicCc = [],   // [['name' => '...', 'email' => '...'], ...]
    string $channel = 'email'
): array
```

**Urutan Resolusi Deterministik:**
1. Ambil `NotificationSetting` untuk `($module, $notificationType, $channel)`.
   - Jika setting ditemukan dan `is_active === false`, kembalikan `is_deliverable = false`, `failure_reason = 'Master notifikasi dinonaktifkan.'` (master toggle memblokir seluruh pengiriman tipe tersebut).
2. Normalisasi (`strtolower(trim($email))`) dan validasi RFC (`filter_var(..., FILTER_VALIDATE_EMAIL)`) pada `$dynamicTo` -> masukkan ke daftar final **TO** (prioritas utama proses bisnis).
3. Ambil penerima **TO** aktif dari `notification_recipients` -> tambahkan ke daftar final **TO** jika email belum ada di **TO**.
4. Normalisasi & validasi `$dynamicCc`, lalu tambahkan penerima **CC** aktif dari `notification_recipients` -> masukkan ke daftar final **CC** hanya jika email belum ada di **TO** maupun **CC** (mencegah penerima menerima email ganda di TO dan CC sekaligus).
5. Evaluasi hasil:
   - Jika daftar final **TO** memiliki minimal 1 alamat valid -> `is_deliverable = true`.
   - Jika daftar final **TO** kosong namun ada **CC** atau sama sekali kosong -> `is_deliverable = false` (dicatat `failed` / `cancelled_no_active_to_recipients` sesuai standar `NotificationDeliveryLog`).

---

### 3.3 Safe Template Configuration & Renderer (`NotificationTemplateRenderer`)

Mengelola kustomisasi `Subject`, `Intro`, dan `Outro` secara aman:

**Struktur JSON `notification_settings.template_config`:**
```json
{
  "subject": "[EIMS] Laporan Outstanding Vendor ({{report_date}})",
  "intro": "Berikut ringkasan {{unpaid_rfp_count}} dokumen RFP unpaid senilai {{total_outstanding}}.",
  "outro": "Mohon tindak lanjut verifikasi pembayaran sesuai jadwal."
}
```

**Aturan Validasi & Keamanan:**
1. **Validasi Saat Simpan (Strict Reject pada UI Admin):**
   - Ekstrak seluruh token `\{\{\s*([a-zA-Z0-9_]+)\s*\}\}` dari input `subject`, `intro`, dan `outro`.
   - Tolak dengan `ValidationException` apabila terdapat:
     - Placeholder yang **tidak terdaftar** pada `allowed_placeholders` di `NotificationTypeRegistry`.
     - Sintaks Blade/kode terlarang (`{!!`, `@php`, `@if`, `<?php`, `<script`).
   - Batasi panjang karakter (`subject <= 200`, `intro <= 2000`, `outro <= 2000`).
2. **Rendering Aman Saat Pengiriman (Safe Fallback + HTML Escape):**
   - Untuk **Subject** (plain text header): ganti placeholder valid dengan nilai plain-text yang telah dibersihkan dari newline (`\r`, `\n`) untuk mencegah *Email Header Injection*. Placeholder tak dikenal saat runtime diganti string kosong `''`.
   - Untuk **Intro & Outro** (HTML body): escape seluruh teks template terlebih dahulu dengan `e($templateText)`, konversi baris baru menjadi `<br>`, lalu substitusikan `{{key}}` dengan `e((string) $context[$key])`. Dengan demikian **mustahil** terjadi injeksi HTML/XSS baik dari input template admin maupun dari data transaksi.
3. **Backward Compatibility 100% untuk VOR:**
   - Apabila `template_config` bernilai `null` atau field terkait kosong (`''`), VOR tetap memanggil output default `buildEmailSubject()` dan `buildEmailHtmlBody()` yang sama persis karakter demi karakter dengan implementasi saat ini.

---

### 3.4 Generic Internal Notification Dispatcher (`InternalNotificationDispatcher`)

Jalur terpusat pengiriman email notifikasi internal EIMS melalui mailbox `eims-notification@rapidinfrastruktur.com` (tidak pernah menyentuh `mia@rapidinfrastruktur.com`).

**Kontrak Dispatch:**
```php
public function dispatch(array $request): NotificationDeliveryLog
```
Parameter `$request`:
- `module` (`string`), `notification_type` (`string`), `channel` (`'email'`)
- `trigger_type`: `'manual' | 'scheduled' | 'event' | 'threshold'`
- `triggered_by` (`?int`)
- `idempotency_key` (`string` — wajib dari `NotificationIdempotencyKeyGenerator`)
- `dynamic_to` (`array`), `dynamic_cc` (`array`)
- `template_data` (`array<string, scalar>`)
- `core_body_html` (`?string` — bagian tabel/data inti yang di-generate oleh service kode aplikasi, sudah aman)
- `attachments` (`array` — metadata/builder lampiran PDF jika ada)
- `context_meta` (`array` — `subject_type`, `subject_id`, `event_name`, `episode_number`, disanitasi melalui `SystemActivityLogger::redactSensitiveData()`)

**Alur Kerja Transaksional:**
1. Di dalam `DB::transaction()`:
   - Cek `delivery_request_key` dengan `lockForUpdate()` -> tolak jika duplikat (`DuplicateDeliveryRequestException`).
   - Jalankan `resolveCombinedRecipients()`.
   - Susun snapshot penerima immutable, `subject`, dan `context_meta` (tersensor dari data sensitif).
   - Simpan baris `NotificationDeliveryLog` (`status = 'queued'` jika deliverable, atau `status = 'failed'` / `'skipped'` jika kondisi tidak terpenuhi).
2. **Setelah transaksi commit (`DB::afterCommit`):**
   - Dispatch job queue (`SendInternalNotificationEmailJob` untuk notifikasi generik, atau `SendVendorOutstandingReportEmailJob` melalui adapter VOR) agar tidak pernah memblokir transaksi bisnis utama dan worker selalu membaca baris DB yang sudah commit.

---

### 3.5 Schedule Engine — Perluasan `Daily` (`NotificationScheduleCalculator`)

Menambahkan `public const FREQ_DAILY = 'daily'` ke `NotificationScheduleCalculator`:
- **Validasi:** Untuk `frequency_type === 'daily'`, hanya membutuhkan `time_of_day` (`HH:MM` / `HH:MM:SS`) dan `timezone` (default `'Asia/Jakarta'`). Field `day_of_week`, `anchor_date`, dan `monthly_*` dinormalisasi menjadi `null`.
- **Kalkulasi `calculateDailyNextRun(Carbon $afterInTz, int $hour, int $minute, int $second)`:**
  - Kandidat hari yang sama: `$candidate = $afterInTz->copy()->setTime($hour, $minute, $second)`.
  - Jika `$candidate->lte($afterInTz)`, majukan tepat 1 hari kalender: `$candidate->addDay()->setTime($hour, $minute, $second)`.
- **Label Deskripsi:** `"Harian: Setiap hari pukul {$shortTime} {$tzLabel}"`.
- **Kompatibilitas:** Logika `calculateWeeklyNextRun()`, `calculateBiweeklyNextRun()`, dan `calculateMonthlyNextRun()` tidak diubah sedikit pun.

---

### 3.6 Trigger, Idempotency & Episode-Based Credit Limit Anti-Spam

#### A. Perluasan `NotificationIdempotencyKeyGenerator`
1. `forScheduledRun(...)`: tetap `sched:{mod}:{type}:{chan}:{utcSlot_YmdHis}Z`.
2. `forManualRun(...)`: tetap `manual:{mod}:{type}:{chan}:{actor}:...`.
3. **Baru — `forEventRun(string $module, string $notificationType, string $eventName, string $entityType, int|string $entityId, string $channel = 'email')`:**
   - Format: `event:{mod}:{type}:{chan}:{event}:{entityType}:{entityId}` (mencegah pengiriman ganda untuk satu kejadian transaksional yang sama, mis. retry job `SyncApprovedSpdToTravelJob`).
4. **Baru — `forThresholdEpisode(string $module, string $notificationType, string $entityType, int|string $entityId, string $thresholdKey, int $episodeNumber, string $channel = 'email')`:**
   - Format: `thresh:{mod}:{type}:{chan}:{entityType}:{entityId}:{thresholdKey}:ep{episodeNumber}`.

#### B. Mekanisme State Episode Credit Limit (`ThresholdEpisodeService`)
Tanpa mengubah rumus `VendorCreditLimitService::getCreditSummary()` (`reserved_credit`, `used_credit`, `available_credit`, `usage_percentage`):

```mermaid
stateDiagram-v2
    [*] --> Normal : is_breached = false (ep = 0)
    Normal --> Breached : usage_pct >= warning_pct\n(is_breached = true, ep = ep + 1 -> DISPATCH ep{N})
    Breached --> Breached : usage_pct >= recovery_pct\n(Tetap melanggar -> NO-OP / Anti-Spam)
    Breached --> Normal : usage_pct < recovery_pct\n(Pulih via RFP Paid / Cancel / Limit Naik -> is_breached = false)
```

**Detail Operasi Atomik (`evaluateThresholdEpisode()`):**
1. Ambil konfigurasi `threshold_config` dari `NotificationSetting` (contoh parameter yang diusulkan: `warning_usage_percent` default `80`, `recovery_usage_percent` default `75` atau sama dengan `< warning_usage_percent` sesuai konfirmasi bisnis).
2. Di dalam `DB::transaction()`, kunci baris `notification_threshold_states` untuk `(setting_id, 'vendor', $vendorId, 'credit_usage_warning')` menggunakan `lockForUpdate()`.
3. **Kasus Melanggar (`$usagePct >= $warningPct`):**
   - Jika `is_breached === false`: ubah `is_breached = true`, `episode_number = episode_number + 1`, `breached_at = now()`, lalu panggil `InternalNotificationDispatcher` dengan kunci `forThresholdEpisode(..., $episodeNumber)`.
   - Jika `is_breached === true`: perbarui `last_evaluated_value` saja dan **jangan** mengirim notifikasi ulang.
4. **Kasus Pulih (`$isBreached === true && $usagePct < $recoveryPct`):**
   - Ubah `is_breached = false`, `recovered_at = now()`, `last_evaluated_value = $usagePct`. Ketika kelak vendor melanggar lagi, `episode_number` akan naik ke `N + 1` sehingga diizinkan mengirim notifikasi baru.

---

## 4.Daftar Placeholder Resmi yang Diusulkan

### 4.1 `travel.outstanding_report` (Vendor Outstanding Report — Aktif)
| Placeholder | Sumber Nilai | Contoh Output |
|---|---|---|
| `{{report_date}}` | Tanggal eksekusi WIB (`d/m/Y`) | `01/12/2026` |
| `{{exported_at}}` | Timestamp pembuatan PDF WIB | `01/12/2026 08:00:05 WIB` |
| `{{trigger_label}}` | Label metode pengiriman (`Manual` / `Terjadwal`) | `Pengiriman Terjadwal Otomatis` |
| `{{unpaid_rfp_count}}` | `$summary['total_unpaid_rfp']` terformat | `4` |
| `{{vendor_count}}` | `$vendorRecap->count()` terformat | `2` |
| `{{total_dpp}}` | `$summary['total_outstanding_dpp']` (`Rp ...`) | `Rp 45.000.000` |
| `{{total_vat}}` | `$summary['total_outstanding_vat']` (`Rp ...`) | `Rp 495.000` |
| `{{total_outstanding}}` | `$summary['total_outstanding_amount']` (`Rp ...`) | `Rp 45.495.000` |
| `{{period_display}}` | `$meta['period_display']` | `Semua Periode` |
| `{{vendor_display}}` | `$meta['vendor_display']` | `Semua Vendor` |
| `{{aging_bucket_label}}` | `$meta['aging_bucket_label']` | `Semua Bucket` |

*(Catatan: Untuk notifikasi fase berikutnya seperti Credit Limit Warning di Phase 6.6 atau Travel/SPD di Phase 6.2, daftar placeholder spesifiknya akan didaftarkan di `NotificationTypeRegistry` saat modul tersebut di-onboard, misalnya `{{vendor_name}}`, `{{credit_limit}}`, `{{used_credit}}`, `{{reserved_credit}}`, `{{available_credit}}`, `{{usage_percentage}}`.)*

---

## 5. Strategi Integrasi Vendor Outstanding Report (Adapter Non-Invasif)

1. `VendorOutstandingReportService` (query RFP unpaid, perhitungan DPP/VAT/Total, aging bucket) dan Blade PDF `vendor_outstandings_pdf.blade.php` **tidak diubah sama sekali**.
2. `VendorOutstandingReportDeliveryService`:
   - Tetap menjadi titik masuk untuk `VendorOutstandingReportController@sendEmail` dan `DispatchScheduledVendorOutstandingReportsCommand`.
   - Diperbarui secara minimal agar:
     - Menggunakan `resolveCombinedRecipients()` (dengan `$dynamicTo = []`, `$dynamicCc = []` sehingga perilaku penerima VOR tetap 100% dari `Notification Settings`).
     - Jika `$setting->template_config` kosong/`null`, `buildEmailSubject()` dan `buildEmailHtmlBody()` berjalan persis seperti kode eksisting.
     - Jika `$setting->template_config` diisi oleh System Administrator, `NotificationTemplateRenderer` merender `subject`, paragraf `intro`, dan paragraf `outro`, sementara blok HTML `<table ...>Ringkasan Laporan Outstanding</table>` dan lampiran PDF tetap disisipkan secara utuh dari kode aplikasi.
3. Scheduler `DispatchScheduledVendorOutstandingReportsCommand` tetap kompatibel dan otomatis mendukung jadwal `daily` begitu `NotificationScheduleCalculator` diperluas.

---

## 6. Desain Notification Settings UI Berbasis Capability

Pada halaman `/admin/notification-settings/{setting}` (`Admin\NotificationSettingController@show` & `show.blade.php`):
- Controller memuat `$definition = $registry->forSetting($setting)`.
- **Panel selalu tampil:**
  - Notification Information + Master Activation Toggle
  - Summary Cards
  - Daftar Penerima Email (`TO` & `CC`) dengan catatan jelas bahwa untuk notifikasi transaksional berlaku kebijakan **Combined** (penerima transaksi utama + penerima monitoring di halaman ini)
  - Riwayat Perubahan Konfigurasi (`notification_setting_audit_logs`)
- **Panel tampil kondisional sesuai Registry:**
  - `@if($definition['supports_schedule'] ?? false)` -> Tampilkan panel **Konfigurasi Jadwal Pengiriman** (kini memiliki opsi `Harian (Daily)`, `Mingguan`, `Dua Mingguan`, `Bulanan`).
  - `@if($definition['supports_template'] ?? false)` -> Tampilkan panel **Konfigurasi Template Email (`Subject`, `Intro`, `Outro`)**, daftar badge placeholder yang diizinkan (`{{report_date}}`, dll.), serta tombol **Reset ke Default**.
  - `@if($definition['supports_threshold'] ?? false)` -> Tampilkan panel **Konfigurasi Ambang Batas (Threshold)** sesuai `threshold_schema`.

Seluruh penyimpanan template maupun threshold diproses di dalam `DB::transaction()` melalui `NotificationSettingService` dan otomatis mencatat `old_values` & `new_values` ke `notification_setting_audit_logs` serta `system_activity_logs` (`CONFIGURATION_UPDATED`).

---

## 7. Rencana Urutan Implementasi & Pengujian (Setelah Disetujui)

1. **Tahap 1 — Additive Migration & Models:** Buat migrasi `000029` (`template_config`, `threshold_config`, `context_meta`, `frequency_type`/`trigger_type`, `notification_threshold_states`) + model `NotificationThresholdState`.
2. **Tahap 2 — Registry, Template Renderer & Combined Resolver:** Implementasikan `NotificationTypeRegistry`, `NotificationTemplateRenderer` (whitelist + HTML escape), dan `resolveCombinedRecipients()`.
3. **Tahap 3 — Daily Schedule, Dispatcher & Threshold Episode Engine:** Perluas `NotificationScheduleCalculator` (`daily`), `NotificationIdempotencyKeyGenerator` (`forEventRun`, `forThresholdEpisode`), `ThresholdEpisodeService`, dan `InternalNotificationDispatcher` + `SendInternalNotificationEmailJob`.
4. **Tahap 4 — VOR Adapter & Capability-Based Admin UI:** Hubungkan `template_config` opsional ke VOR (dengan fallback identik saat kosong) dan tambahkan panel kondisional Template/Threshold/Daily di `/admin/notification-settings/{setting}` beserta audit trail.
5. **Tahap 5 — Automated Tests & Full Regression:** Unit + Feature test untuk Registry, Template XSS/whitelist, Combined Recipients, Daily Schedule, Event & Threshold Episode Reset, serta seluruh regression suite VOR, Leave, SPD, dan Vendor Communication (`mia@rapidinfrastruktur.com`).

---

## 8. Approval Gate — Konfirmasi Sebelum Implementasi

Sesuai aturan Phase 6.1.5, **belum ada kode atau database yang diubah**. Mohon tinjau dan konfirmasi persetujuan Anda atas 5 poin berikut sebelum masuk ke tahap implementasi:

1. **Desain Database & Migration:** Apakah disetujui 1 migrasi additive (`template_config`, `threshold_config`, `context_meta`, konversi aman `frequency_type` & `trigger_type` untuk MySQL/SQLite, serta tabel `notification_threshold_states` untuk pelacakan episode)?
2. **Kontrak Registry & Dispatcher:** Apakah struktur `NotificationTypeRegistry`, `resolveCombinedRecipients()`, dan `InternalNotificationDispatcher` disetujui?
3. **Placeholder Whitelist VOR:** Apakah ke-11 placeholder `travel.outstanding_report` pada Bagian 4.1 sudah sesuai?
4. **Parameter Threshold & Kondisi Pemulihan Credit Limit:**
   - Apakah disetujui penggunaan parameter `warning_usage_percent` (mis. default `80%`) dan `recovery_usage_percent` (apakah pulih begitu `< warning_usage_percent`, mis. `< 80%`, atau menggunakan batas histeresis terpisah seperti `<= 75%`?)?
5. **Strategi Integrasi VOR:** Apakah pendekatan adapter non-invasif (fallback 100% ke output eksisting bila `template_config` kosong, serta tabel finansial & PDF tetap dikunci di kode) disetujui?
