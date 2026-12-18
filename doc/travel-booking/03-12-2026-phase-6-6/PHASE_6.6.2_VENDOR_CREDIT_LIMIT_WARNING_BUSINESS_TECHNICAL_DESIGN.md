# PHASE 6.6.2 — VENDOR CREDIT LIMIT WARNING
## Business & Technical Design

**Tanggal:** 3 Desember 2026  
**Acuan Investigasi:** `doc/travel-booking/03-12-2026-phase-6-6/PHASE_6.6.1_VENDOR_CREDIT_LIMIT_WARNING_INVESTIGATION.md`  
**Mode:** Design Only (Tanpa Perubahan Source Code, Migration, maupun Database)

---

## 1. Business Requirements

1. Mengaktifkan integrasi otomatis **Vendor Credit Limit Threshold Warning (`finance.credit_limit_warning`)** dengan Notification Engine Phase 6.1 ketika pemakaian kredit vendor mencapai atau melampaui **80%**.
2. Mempertahankan 100% rumus `VendorCreditLimitService` existing (`reserved_credit`, `used_credit`, `available_credit`, `usage_percentage`) tanpa perubahan.
3. Menerapkan mekanisme histeresis dan anti-spam berbasis episode (`notification_threshold_states`):
   - **Warning (`>= 80%`):** Mengirim tepat **1** email peringatan per episode pelanggaran.
   - **Pita Histeresis (`76%–79%` / `> 75%` dan `< 80%`):** Mempertahankan state episode sebelumnya (tidak mengirim ulang dan tidak melakukan recovery).
   - **Recovery (`<= 75%`):** Mereset `is_breached = false` tanpa mengirim email sehingga episode berikutnya (`N+1`) dapat mengirim peringatan baru jika penggunaan kembali naik ke `>= 80%`.
4. Menjamin evaluasi bersifat **event-based (`DB::afterCommit()`)** dan **non-blocking** (kegagalan evaluasi/email tidak membatalkan transaksi bisnis).

---

## 2. Business Rules

| Kode | Aturan Bisnis |
| :--- | :--- |
| **BR-01** | Perhitungan tetap menggunakan `VendorCreditLimitService::getCreditSummary($vendorId)`: `reserved_credit` (booking aktif non-cancelled di luar RFP non-cancelled), `used_credit` (`SUM(total_dpp)` RFP `unpaid`), `total_committed = reserved_credit + used_credit`, `usage_percentage = min(round((total_committed / credit_limit) * 100, 1), 100.00)`. |
| **BR-02** | Vendor tanpa Credit Limit (`has_limit === false`) diabaikan (`ignored_no_credit_limit`). |
| **BR-03** | Ambang default: `warning_usage_percent = 80%`, `recovery_usage_percent = 75%` (dapat dikonfigurasi Admin pada `NotificationSetting::threshold_config` dengan batas `recovery < warning`). |
| **BR-04** | Jika `!is_breached && usage_percentage >= warning_usage_percent`: kirim tepat 1 notifikasi Episode `N+1` dan set `is_breached = true`. |
| **BR-05** | Jika `is_breached && usage_percentage <= recovery_usage_percent`: ubah `is_breached = false` dan catat `recovered_at = now()` tanpa mengirim email. |
| **BR-06** | Jika `is_breached` tetap `true` (baik `>= 80%` maupun `76%–79%`): tidak mengirim notifikasi ulang (`already_breached_suppressed`). |
| **BR-07** | Jika `NotificationSetting` nonaktif atau tidak ada penerima `TO` aktif (`!is_deliverable`), episode **tidak** ditandai `is_breached = true` (`blocked_not_deliverable`) agar pelanggaran tidak terlewat sebelum konfigurasi selesai. |
| **BR-08** | Evaluasi dijalankan hanya setelah transaksi database commit (`DB::afterCommit()`) dan dibungkus penanganan error non-blocking. |

---

## 3. Notification Registry Design (`finance.credit_limit_warning`)

Pada `app/Services/Notification/NotificationTypeRegistry.php`:
- `module`: `NotificationSettingService::MODULE_FINANCE` (`'finance'`)
- `notification_type`: `'credit_limit_warning'`
- `channel`: `'email'`
- **Penyesuaian yang direncanakan pada Phase 6.6.3:**
  - Ubah `'auto_sync' => true` (dari sebelumnya `false`) agar entri `finance.credit_limit_warning` otomatis disinkronkan dan tampil pada halaman `/admin/notification-settings`.
  - Pertahankan `'default_active' => false` agar tidak mengirim email sebelum Administrator mengisi penerima dan mengaktifkannya.
  - Pertahankan `'supports_threshold' => true`, `'supports_template' => true`, `'supports_manual' => false`, `'supports_schedule' => false`, `'supports_event' => false`, dan `threshold_schema` (`warning_usage_percent` default `80`, `recovery_usage_percent` default `75`).

---

## 4. Business Event Integration Matrix

Seluruh titik transaksi berikut mengubah `reserved_credit`, `used_credit`, atau `credit_limit` untuk **1 vendor per transaksi**:

| # | Peristiwa Bisnis | Controller / Service | Perubahan Data Kredit | Kapan Dievaluasi | Vendor ID Dievaluasi |
| :---: | :--- | :--- | :--- | :--- | :--- |
| 1 | **Quotation Selection** | `VendorQuotationController::select()` | Membuat 1..N `TravelBooking` (`reserved_credit` naik) | `DB::afterCommit()` saat `!$wasAlreadyProcessed` | `$package->vendor_id` (1 vendor) |
| 2 | **Manual Booking** | `TravelBookingController::storeManualBooking()` | Membuat 1..N `TravelBooking` (`reserved_credit` naik) | `DB::afterCommit()` setelah transaksi sukses | `$vendorId` (1 vendor) |
| 3 | **Booking Price Update** | `TravelBookingController::update()` | Mengubah `actual_cost` layanan (`reserved_credit` naik atau turun) | `DB::afterCommit()` setelah transaksi sukses | `$booking->vendor_id` (1 vendor) |
| 4 | **Booking Cancellation** | `TravelBookingController::cancel()` | Mengubah booking & service ke `cancelled` (`reserved_credit` turun / potensi *recovery*) | `DB::afterCommit()` setelah transaksi sukses | `$booking->vendor_id` (1 vendor) |
| 5 | **Create RFP** | `TravelRfpService::createRfp()` | Memindahkan order ke RFP (`reserved_credit` -> `used_credit` dengan `total_dpp` aktual) | `DB::afterCommit()` di akhir `createRfp()` | `$vendorId` (1 vendor) |
| 6 | **Mark as Paid** | `TravelRfpService::markAsPaid()` | Mengubah RFP `unpaid` -> `paid` (`used_credit` turun / potensi *recovery*) | `DB::afterCommit()` di akhir `markAsPaid()` | `$freshRfp->vendor_id` (1 vendor) |
| 7 | **Set Credit Limit** | `VendorCreditLimitService::setCreditLimit()` | Mengubah `vendor_credit_limits.credit_limit` (`usage_percentage` berubah naik atau turun) | `DB::afterCommit()` di akhir `setCreditLimit()` | `$vendor->id` (1 vendor) |

- **Pencegahan Evaluasi Ganda:** Setiap transaksi di atas hanya mendaftarkan **1** callback `DB::afterCommit()` untuk **1** `vendor_id` (tidak per service/item booking).

---

## 5. Threshold Episode Design

Menggunakan 100% komponen Phase 6.1 existing tanpa membuat mekanisme atau tabel baru:
- **State Table:** `notification_threshold_states` (`NotificationThresholdState`) dengan kunci unik `(notification_setting_id, subject_type='vendor', subject_id=vendor_id, threshold_key='credit_usage_warning')`.
- **Service:** `ThresholdEpisodeService::evaluateVendorCreditLimit()`.
- **Concurrency & Anti-Spam:**
  - `ensureThresholdStateExists()` + `NotificationThresholdState::lockForUpdate()` menserialisasi evaluasi paralel untuk vendor yang sama.
  - `forThresholdEpisode('finance', 'credit_limit_warning', 'vendor', $vendorId, 'credit_usage_warning', $nextEpisode, 'email')` menghasilkan kunci idempotency unik per episode (`thresh:finance:credit_limit_warning:email:vendor:{id}:credit_usage_warning:ep{N}`).
  - `last_delivery_log_id` mereferensikan `notification_delivery_logs.id` sehingga `retryFailedEpisodeDelivery()` tetap dapat digunakan bila diperlukan.

---

## 6. Recipient Matrix

Menggunakan `NotificationSettingService::resolveCombinedRecipients('finance', 'credit_limit_warning', [], [], 'email')`:

| Tipe | Sumber | Target Konfigurasi |
| :--- | :--- | :--- |
| **TO (Utama)** | `NotificationRecipient` (`recipient_type = 'to'`) | Tim **Finance** (Role `Finance` / email PIC Finance yang dikonfigurasi Admin) |
| **CC (Opsional)** | `NotificationRecipient` (`recipient_type = 'cc'`) | Tim **GA HO** (opsional, dikonfigurasi Admin melalui Notification Settings) |

- Email vendor (`vendors.email`) **tidak pernah** dijadikan penerima.
- Deduplikasi email case-insensitive dan prioritas `TO` atas `CC` mengikuti mekanisme existing `resolveCombinedRecipients()`.

---

## 7. Email Template Design

Menggunakan template & placeholder yang sudah terdaftar di `NotificationTypeRegistry` dan dirender oleh `ThresholdEpisodeService`:
- **Default Subject:** `[EIMS] Peringatan Credit Limit Vendor: {{vendor_name}} ({{usage_percentage}}%)`
- **Default Intro:** `Pemakaian fasilitas kredit vendor {{vendor_name}} telah mencapai {{usage_percentage}}% (melampaui batas peringatan {{warning_threshold}}%) pada Episode #{{episode_number}}.`
- **Default Outro:** `Mohon tim Finance dan Travel Management menindaklanjuti penyelesaian tagihan RFP terkait atau melakukan evaluasi batas kredit vendor.`
- **Ringkasan Tabel HTML (`buildVendorCreditSummaryTableHtml`):**
  Menampilkan `vendor_name` (`vendor_code`), `credit_limit`, `reserved_credit`, `used_credit`, `available_credit` (sisa limit), `usage_percentage`, `warning_threshold`, `episode_number`, dan `evaluated_at` (WIB).
  - *Catatan Penyesuaian Kecil Phase 6.6.3:* Pada `ThresholdEpisodeService::buildVendorCreditSummaryTableHtml()`, dapat ditambahkan baris `Total Pemakaian Kredit (Reserved + Used)` agar seluruh item di Section F tampil lengkap di badan email tanpa mengubah placeholder template.

---

## 8. Technical Architecture

1. **Non-Blocking Helper di `ThresholdEpisodeService`:**
   Tambahkan method helper `evaluateVendorCreditLimitAfterCommit(int $vendorId, ?int $actorUserId = null): void`:
   ```php
   DB::afterCommit(function () use ($vendorId, $actorUserId): void {
       try {
           $this->evaluateVendorCreditLimit(
               vendor: $vendorId,
               triggeredBy: $actorUserId
           );
       } catch (\Throwable $e) {
           \Illuminate\Support\Facades\Log::warning('Evaluasi threshold credit limit vendor gagal secara non-blocking', [
               'vendor_id' => $vendorId,
               'error' => VendorOutstandingReportDeliveryService::sanitizeErrorMessage($e->getMessage()),
           ]);
       }
   });
   ```
2. **Integrasi di 7 Titik Transaksi:**
   - Di dalam atau tepat di akhir `DB::transaction` pada masing-masing 7 titik transaksi (`VendorQuotationController::select`, `TravelBookingController::storeManualBooking`, `TravelBookingController::update`, `TravelBookingController::cancel`, `TravelRfpService::createRfp`, `TravelRfpService::markAsPaid`, `VendorCreditLimitService::setCreditLimit`), panggil `app(ThresholdEpisodeService::class)->evaluateVendorCreditLimitAfterCommit($vendorId, $actorId)`.
   - Karena `DB::afterCommit()` digunakan, apabila outer transaction mengalami rollback (mis. validasi kredit gagal atau error DB), callback dibuang otomatis dan tidak mengirim notifikasi.
3. **Audit & Delivery Log:**
   - `notification_delivery_logs` mencatat status (`queued` -> `accepted_by_graph` / `failed`), snapshot `TO`/`CC`, dan `context_meta` (`episode_number`, `usage_percentage`, `warning_usage_percent`, `recovery_usage_percent`).
   - `notification_threshold_states` mencatat state episode (`is_breached`, `episode_number`, `breached_at`, `recovered_at`, `last_evaluated_value`, `last_delivery_log_id`).

---

## 9. Testing Scenarios (Untuk Phase 6.6.3)

Menggunakan `Mail::fake()`, `Http::fake()` / mock Graph, dan `Queue::fake()` (atau sync queue dengan Graph fake) tanpa email sungguhan:
1. Penggunaan naik tepat ke `80%` -> Episode #1 dikirim (1 email).
2. Penggunaan naik di atas `80%` (mis. `85%`) -> Episode #1 dikirim (1 email).
3. Penggunaan tetap di atas `80%` pada transaksi berikutnya (`88%`) -> `already_breached_suppressed`, tidak ada email kedua.
4. Penggunaan turun ke `79%` (pita histeresis) -> `is_breached` tetap `true`, tidak ada email, tidak recovery.
5. Penggunaan turun ke `<= 75%` -> recovery (`is_breached = false`, `recovered_at` terisi, tanpa email).
6. Penggunaan naik kembali ke `>= 80%` setelah recovery -> Episode #2 mengirim email baru.
7. Trigger nyata melalui **Quotation Selection** (`VendorQuotationController::select`).
8. Trigger nyata melalui **Manual Booking** (`TravelBookingController::storeManualBooking`).
9. Trigger nyata melalui **Booking Update** (naik & turun) dan **Booking Cancellation** (recovery).
10. Trigger nyata melalui **Create RFP** (`TravelRfpService::createRfp`).
11. Trigger nyata melalui **Mark as Paid** (`TravelRfpService::markAsPaid` -> recovery).
12. Trigger nyata melalui **Set Credit Limit** (`VendorCreditLimitService::setCreditLimit` -> breach saat limit diturunkan, recovery saat limit dinaikkan).
13. Rollback transaksi bisnis -> `DB::afterCommit()` tidak mengeksekusi evaluasi (0 log, 0 email).
14. Kegagalan evaluasi/Graph tidak membatalkan transaksi bisnis utama (Booking/RFP/Payment tetap sukses).
15. Penerima `TO` (Finance) dan `CC` (GA HO) ter-resolve & terdeduplikasi dengan benar, tanpa email vendor.

---

## 10. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Exception di `ThresholdEpisodeService` atau Queue/DB menggagalkan Booking/RFP | Operasional Travel/Finance terhenti | `evaluateVendorCreditLimitAfterCommit()` selalu membungkus `try/catch (Throwable)` non-blocking |
| Evaluasi terjadi sebelum transaksi di-commit | Membaca `reserved_credit` / `used_credit` lama | Menggunakan `DB::afterCommit()` sehingga membaca state final ter-commit |
| Vendor tidak memiliki Credit Limit | Error pembagian nol atau false alarm | `VendorCreditLimitService` & `ThresholdEpisodeService` mengembalikan `ignored_no_credit_limit` |
| Circular dependency antara `VendorCreditLimitService` & `ThresholdEpisodeService` | Error container Laravel saat resolve | Resolve `app(ThresholdEpisodeService::class)` secara lazy di dalam method setelah commit (bukan constructor injection) |

---

## 11. Implementation Plan Phase 6.6.3

1. Ubah `'auto_sync' => true` untuk `finance.credit_limit_warning` di `NotificationTypeRegistry` (tetap `'default_active' => false`).
2. Tambahkan `evaluateVendorCreditLimitAfterCommit()` dan baris `Total Pemakaian Kredit` di `ThresholdEpisodeService`.
3. Pasang pemanggilan `evaluateVendorCreditLimitAfterCommit()` pada ke-7 titik transaksi bisnis (`VendorQuotationController::select`, `TravelBookingController::storeManualBooking`, `update`, `cancel`, `TravelRfpService::createRfp`, `markAsPaid`, dan `VendorCreditLimitService::setCreditLimit`).
4. Buat `tests/Feature/Notification/VendorCreditLimitWarningIntegrationTest.php` mencakup seluruh 15 skenario di atas.
5. Jalankan focused test + full regression suite Notification Engine, Credit Limit, Booking, dan Finance/RFP.
