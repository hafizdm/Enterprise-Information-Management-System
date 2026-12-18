# PHASE 6.6.1 — VENDOR CREDIT LIMIT WARNING INVESTIGATION
## Laporan Investigasi Teknis & Kesiapan Integrasi Notification Engine (READ-ONLY)

**Tanggal:** 3 Desember 2026  
**Project:** EIMS — PT Rapid Infrastruktur Indonesia  
**Mode:** Strictly Read-Only Investigation (Tanpa Perubahan Source Code, Migration, maupun Database)

---

## 1. Ringkasan Kondisi Vendor Credit Limit Saat Ini

1. **Perhitungan Credit Limit & Usage (`VendorCreditLimitService`)** sudah lengkap dan dipakai di seluruh proses operasional (Quotation selection, Manual Booking, Booking Price Update, RFP creation, Master Vendor Detail, dan Vendor Outstanding Report).
2. **Notification Engine Phase 6.1** sudah memiliki fondasi lengkap untuk Credit Limit Warning, yaitu:
   - Definisi `finance.credit_limit_warning` pada `NotificationTypeRegistry` (`supports_threshold => true`, `default_active => false`, `auto_sync => false`, `threshold_schema` untuk `80%` / `75%`).
   - Tabel & Model `notification_threshold_states` (`NotificationThresholdState`).
   - Service evaluasi histeresis `ThresholdEpisodeService::evaluateVendorCreditLimit()` lengkap dengan anti-spam episode, `lockForUpdate()`, dan retry episode gagal (`retryFailedEpisodeDelivery()`).
3. **Temuan Utama (Gap Integrasi):**
   - `ThresholdEpisodeService::evaluateVendorCreditLimit()` **belum dipanggil (belum di-wire) dari transaksi bisnis mana pun** di `app/Http/Controllers` maupun `app/Services/Travel` (saat ini hanya teruji di unit/feature test terisolasi).
   - Selain itu, pada `NotificationTypeRegistry`, `finance.credit_limit_warning` masih memiliki `'auto_sync' => false` (sehingga tidak otomatis muncul di `/admin/notification-settings` sebelum `syncRegisteredSettings()` atau `ensureSettingForType()`).

---

## 2. File dan Tabel yang Diperiksa

### Tabel Database
- `vendor_credit_limits` & `vendor_credit_limit_histories`
- `travel_rfps`, `travel_bookings`, `travel_booking_services`, `travel_orders`
- `notification_settings`, `notification_recipients`, `notification_threshold_states`, `notification_delivery_logs`

### File Kode
- `app/Models/Travel/VendorCreditLimit.php`
- `app/Services/Travel/VendorCreditLimitService.php`
- `app/Services/Travel/VendorOutstandingReportService.php`
- `app/Services/Travel/TravelFinanceDashboardService.php`
- `app/Http/Controllers/Travel/VendorCreditLimitController.php`
- `app/Http/Controllers/Travel/TravelBookingController.php`
- `app/Http/Controllers/Travel/VendorQuotationController.php`
- `app/Services/Travel/TravelRfpService.php`
- `app/Services/Notification/NotificationTypeRegistry.php`
- `app/Services/Notification/ThresholdEpisodeService.php`
- `app/Models/Notification/NotificationThresholdState.php`
- `resources/views/travel/vendors/show.blade.php` & `resources/views/travel/bookings/show.blade.php`

---

## 3. Jawaban Pertanyaan Investigasi (1–10)

1. **Bagaimana persentase penggunaan kredit vendor dihitung saat ini?**
   - Di `VendorCreditLimitService::getCreditSummary()`:
     - `totalCommitted = reserved_credit + used_credit`
     - `usage_percentage = credit_limit > 0 ? min(round(($totalCommitted / $credit_limit) * 100, 1), 100.00) : 0.00`
2. **Dari mana nilai Credit Limit dan Outstanding diperoleh?**
   - `credit_limit`: dari `vendor_credit_limits.credit_limit`.
   - `reserved_credit`: `SUM(travel_booking_services.actual_cost)` untuk booking aktif (`confirmed`, `partially_issued`, `ticket_issued`, `verified`, `completed`) yang belum masuk ke RFP non-cancelled.
   - `used_credit` (Outstanding DPP vendor): `SUM(travel_rfps.total_dpp)` untuk `vendor_id = X` dengan `status = 'unpaid'`.
3. **Apakah perhitungan tersebut sudah konsisten dengan Finance Dashboard & Laporan?**
   - Ya. `VendorCreditLimitService` menjadi single source of truth bagi `VendorOutstandingReportService`, `MasterVendorController`, `TravelBookingController`, `VendorQuotationController`, dan `TravelRfpService` (catatan: Finance Dashboard KPI menghitung `current_outstanding` dari `SUM(total_expenses)` seluruh RFP `unpaid` secara agregat, bukan per credit limit vendor).
4. **Bagaimana sistem mengenali vendor yang melewati ambang 80%?**
   - `ThresholdEpisodeService::evaluateVendorCreditLimit()` membaca `$summary['usage_percentage']` dan membandingkannya dengan `warning_usage_percent` (default `80.0%` dari `NotificationSetting::threshold_config`). Jika `!$state->is_breached && $usagePct >= $warningPct`, maka terjadi pelanggaran baru (*breach*).
5. **Apakah `notification_threshold_states` existing dapat digunakan?**
   - **Ya, 100% siap digunakan.** Tabel dan model `NotificationThresholdState` menyimpan `notification_setting_id`, `subject_type = 'vendor'`, `subject_id = vendor_id`, `threshold_key = 'credit_usage_warning'`, `is_breached`, `episode_number`, `breached_at`, `recovered_at`, `last_evaluated_value`, dan `last_delivery_log_id`.
6. **Bagaimana recovery pada 75% atau kurang dideteksi?**
   - Pada `ThresholdEpisodeService::evaluateVendorCreditLimit()` Case 2: apabila `$state->is_breached && $usagePct <= $recoveryPct` (default `75.0%`), sistem mengubah `is_breached = false`, mengisi `recovered_at = now()`, dan memperbarui `last_evaluated_value` tanpa mengirim email.
   - Pada pita histeresis `> 75%` dan `< 80%` (`76%–79%`), state sebelumnya dipertahankan (*no state flip*).
7. **Bagaimana mencegah notifikasi berulang selama satu episode warning?**
   - Melalui dua lapis pengaman yang sudah ada di `ThresholdEpisodeService`:
     1. Row lock `NotificationThresholdState::lockForUpdate()` memeriksa `$state->is_breached` (selama `is_breached === true`, evaluasi berikutnya mengembalikan `already_breached_suppressed`).
     2. Idempotency key per episode (`forThresholdEpisode(..., $nextEpisode)` -> `thresh:finance:credit_limit_warning:email:vendor:{id}:credit_usage_warning:ep{N}`) yang dijamin unik pada `notification_delivery_logs.delivery_request_key`.
8. **Siapa penerima notifikasi yang tepat?**
   - Penerima dikonfigurasi melalui `NotificationSetting` (`NotificationRecipient` `TO` & `CC`), menggunakan `NotificationSettingService::resolveCombinedRecipients()`. Rekomendasi bisnis: **Finance** sebagai penerima utama (`TO`) dan opsional **GA HO** sebagai `CC` (karena Finance mengelola Credit Limit & pelunasan RFP, sedangkan GA HO membuat RFP).
   - Catatan penting: pada `ThresholdEpisodeService` baris 156, jika setting tidak aktif atau belum ada penerima `TO` aktif (`!$resolved['is_deliverable']`), episode **tidak** ditandai `is_breached = true` agar pelanggaran tidak hilang secara diam-diam sambil menunggu konfigurasi admin.
9. **Apakah diperlukan scheduler atau event-based dispatch?**
   - **Rekomendasi Utama: Event-based (`DB::afterCommit`) pada setiap mutasi kredit vendor** agar warning langsung terkirim segera setelah kredit melewati 80% dan recovery langsung tercatat ketika kredit turun <= 75%:
     - Pemilihan quotation (`VendorQuotationController`)
     - Pembuatan manual booking (`TravelBookingController::storeManualBooking`)
     - Perubahan harga booking (`TravelBookingController::update`)
     - Pembatalan booking (`TravelBookingController::cancel` — memicu potensi *recovery*)
     - Pembuatan RFP (`TravelRfpService::createRfp`)
     - Pelunasan RFP (`TravelRfpService::markAsPaid` — memicu potensi *recovery*)
     - Penetapan/perubahan plafon kredit (`VendorCreditLimitService::setCreditLimit` — dapat memicu *breach* jika limit diturunkan atau *recovery* jika limit dinaikkan).
   - Opsional di masa depan: command rekonsiliasi terjadwal harian jika diperlukan sebagai jaring pengaman tambahan.
10. **Bagaimana mencatat keberhasilan dan kegagalan pengiriman?**
    - `InternalNotificationDispatcher` mencatat seluruh siklus hidup di `notification_delivery_logs` (`queued` -> `processing` -> `accepted_by_graph` / `failed`), dan `NotificationThresholdState::last_delivery_log_id` menunjuk ke log episode terbaru sehingga `ThresholdEpisodeService::retryFailedEpisodeDelivery()` dapat melakukan retry aman bila pengiriman Graph gagal.

---

## 4. Risiko Teknis dan Bisnis

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Evaluasi dipanggil di dalam transaksi yang di-rollback | Email terkirim meski booking/RFP gagal | Bungkus pemanggilan `evaluateVendorCreditLimit()` di dalam `DB::afterCommit()` + `try/catch` non-blocking |
| `finance.credit_limit_warning` belum ter-sync ke UI Admin (`auto_sync => false`) | Admin tidak melihat pengaturan di `/admin/notification-settings` | Pertimbangkan set `auto_sync => true` (tetap `default_active => false`) pada Phase 6.6.2/6.6.3 |
| Error pada notifikasi mengganggu transaksi booking/RFP/payment | Proses bisnis utama terhenti | Pastikan evaluasi dijalankan non-blocking (`Log::warning` saat exception) setelah transaksi bisnis commit |
| Vendor tanpa Credit Limit (`has_limit = false`) | False positive warning | Sudah ditangani `ThresholdEpisodeService` (`ignored_no_credit_limit`) |

---

## 5. Rekomendasi Desain Phase 6.6.2

Pada **Phase 6.6.2 (Business & Technical Design)**, disarankan menyusun:
1. Daftar lengkap trigger point `DB::afterCommit()` non-blocking di modul Travel & Finance untuk memanggil `ThresholdEpisodeService::evaluateVendorCreditLimit()`.
2. Penyesuaian `auto_sync => true` (tetap `default_active => false`) pada `finance.credit_limit_warning` di `NotificationTypeRegistry` agar muncul di `/admin/notification-settings`.
3. Pengujian menyeluruh untuk siklus penuh: normal -> breach `>= 80%` (1 email) -> band `76%–79%` (suppressed) -> stay `>= 80%` (suppressed) -> recovery `<= 75%` (tanpa email, state reset) -> breach ulang `>= 80%` (Episode #2 mengirim email baru), serta verifikasi `Mark as Paid` dan `Booking Cancel` memicu recovery.
