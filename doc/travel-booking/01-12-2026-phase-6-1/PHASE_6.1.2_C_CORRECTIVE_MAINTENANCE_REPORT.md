# PHASE 6.1.2-C CORRECTIVE MAINTENANCE REPORT
## Audit Observation Remediation (M-01, M-03, L-03)

**Proyek:** EIMS – PT Rapid Infrastruktur Indonesia  
**Fase:** Phase 6.1.2-C – Audit Observation Remediation  
**Tanggal:** 1 Desember 2026  
**Status:** **COMPLETE**

---

## 1. Repository Baseline

- **Branch aktif:** `main`
- **HEAD Commit:** `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`
- **Baseline sebelum Phase 6.1.2-C:** `214` entri pada `git status --short` (seluruh perubahan lokal sebelumnya dipertahankan utuh).

---

## 2. Findings Addressed

Hanya 3 temuan berikut dari `PHASE_6.1.2_FINAL_TECHNICAL_AUDIT.md` yang ditangani:
- **M-01 (Medium):** Penambahan assertion test terdedikasi untuk `LeaveRequestController::managerReject()`, `TravelRequestController::approve()`, dan `TravelRequestController::requestRevision()`, termasuk skenario gagal/ditolak.
- **M-03 (Medium):** Penyempurnaan redaksi free-text credential pada `SystemActivityLogger::sanitizeString()`.
- **L-03 (Low):** Penggantian pencocokan substring `pin` pada `SystemActivityLogger::isSensitiveKey()` menjadi pencocokan presisi.

---

## 3. Files Changed

- `app/Services/SystemActivityLogger.php` (M-03 & L-03)
- `tests/Feature/Admin/Phase612CentralizedNotificationAndActivityLogTest.php` (M-01, M-03, L-03 tests)
- `PHASE_6.1.2_C_CORRECTIVE_MAINTENANCE_REPORT.md` *(laporan ini)*

Tidak ada perubahan pada logic controller bisnis, migrasi, seeder, `.env`, atau Production.

---

## 4. Technical Implementation Details

1. **M-03 (`SystemActivityLogger::sanitizeString()`, L255–265):**
   - Menambahkan regex case-insensitive untuk menyensor assignment kredensial pada free-text (`client_secret`, `password`, `passphrase`, `access_token`, `refresh_token`, `id_token`, `api_key`, `apikey`, `private_key`, `secret`, `token`, `authorization`) dengan separator `=` atau `:` (termasuk spasi di sekitar separator) serta nilai baik ber-kutip (`"..."`, `'...'`) maupun tidak ber-kutip.
   - Tetap mempertahankan pola `Bearer ...` dan JWT (`eyJ...`) serta tidak menyentuh teks biasa yang tidak mengandung pola assignment kredensial.
2. **L-03 (`SystemActivityLogger::isSensitiveKey()`, L241–253):**
   - Menghapus `'pin'` dari `SENSITIVE_KEY_FRAGMENTS` (yang dicocokkan via `str_contains`).
   - Menambahkan pencocokan regex batas kata/segmen: `preg_match('/(?:^|[_\-.])pin(?:$|[_\-.]|code)/i', $normalized) === 1`.
   - Hasilnya: `pin`, `PIN`, `pin_code`, `security_pin`, `user-pin-number` tetap tersensor `[REDACTED]`, sedangkan `shipping`, `mapping`, `shipping_address`, dan `pinpoint_location` tetap terlihat.

---

## 5. Redaction Behavior Before / After

| Input / Kasus | Before (Phase 6.1.2) | After (Phase 6.1.2-C) |
|---|---|---|
| `description`: `client_secret=PlainSecret123, Password = 'My Quoted Pass!', API_KEY: "Key-Double-999"` | Nilai plaintext tetap tersimpan di `description` | `client_secret=[REDACTED], Password = [REDACTED], API_KEY: [REDACTED]` |
| `description` / `safe_note`: `Password reset requested for user andi. Shipping order #123 confirmed.` | Tidak berubah | Tetap utuh & terbaca (tidak tersensor) |
| Key `shipping`, `mapping`, `shipping_address`, `pinpoint_location` | **Tersensor `[REDACTED]`** *(false positive substring `pin`)* | **Tetap terlihat** |
| Key `pin`, `PIN`, `pin_code`, `security_pin`, `user-pin-number` | Tersensor `[REDACTED]` | **Tetap tersensor `[REDACTED]`** |

---

## 6. Test Cases Added

Pada `tests/Feature/Admin/Phase612CentralizedNotificationAndActivityLogTest.php`:
1. `test_leave_rejection_and_travel_request_approve_revision_activity_instrumentation()` (**M-01**):
   - Verifikasi `LeaveRequestController::managerReject()` membuat log `HR` / `Leave Request` / `REJECT` (`success`) dan percobaan ulang pada cuti yang sudah `rejected` tidak membuat log `REJECT` duplikat.
   - Verifikasi `TravelRequestController::requestRevision()` (`RETURN`) dan `approve()` (`APPROVE`) oleh HRD membuat log `Travel` / `Travel Request` yang sesuai, serta re-approval (`403`) tidak membuat log `APPROVE` palsu.
2. `test_free_text_credential_redaction_in_descriptions_and_nested_metadata()` (**M-03**):
   - Verifikasi redaksi plaintext, multi-kredensial, nilai ber-kutip tunggal/ganda, case-insensitive, nested metadata string, serta teks normal tetap terbaca.
3. `test_precise_pin_key_matching_redacts_pin_keys_and_preserves_benign_keys()` (**L-03**):
   - Verifikasi seluruh variasi key `pin` (termasuk nested) tersensor, key jinak mengandung `"pin"` tetap terlihat, dan key sensitif lain tetap tersensor.

---

## 7. Test Results

**Suite Terfokus Phase 6.1.2-C & UI (3 File):**
- `Phase612CentralizedNotificationAndActivityLogTest.php` *(termasuk 3 test baru M-01, M-03, L-03)*
- `TravelNotificationSettingWebTest.php`
- `VendorOutstandingManualSendAndLogUiTest.php`
- **Hasil:** **22 tests, 22 passed, 402 assertions, 0 failures** (5.68s).

---

## 8. Regression Results

**Suite Regresi Notifikasi, Scheduler, Mailbox, VOR & Vendor Communication (9 File):**
- `NotificationScheduleCalculatorTest`, `NotificationIdempotencyKeyGeneratorTest`, `MailboxSeparationConfigurationTest`, `NotificationSettingServiceTest`, `VendorOutstandingReportDeliveryEngineTest`, `VendorOutstandingReportSchedulerTest`, `InternalNotificationMailboxMigrationTest`, `VendorOutstandingReportTest`, `InboundThreadNotificationTest`
- **Hasil:** **83 tests, 83 passed, 618 assertions, 0 failures** (25.62s).

**Total Gabungan Pasca-Edit Terakhir:** **105 tests, 105 passed, 1,020 assertions, 0 failures**.

---

## 9. Remaining Observations (Unchanged / Out of Scope)

Temuan berikut **tetap terbuka** sesuai pembatasan ruang lingkup Phase 6.1.2-C dan **tidak** diklaim selesai:
- **M-02 (Medium):** Query `UNION ALL` dalam `fromSub()` pada `SystemActivityLogController::queryUnifiedActivities()` (`tab=all`).
- **L-01 (Low):** `NotificationSettingService::deleteRecipient()` belum mencatat `NotificationSettingAuditLog`.
- **L-02 (Low):** Filter `recipient` pada `queryDeliveryLogs()` menggunakan `LIKE '%...%'` pada kolom JSON.

---

## 10. Git Status

- Branch `main`, HEAD `247cd03ae6448c10a9930bbe19de2dcb1b68c1a4`.
- Perubahan lokal tetap utuh tanpa `reset`, `stash`, `checkout`, `clean`, `commit`, atau `push`.

---

## 11. Confirmation: Production

**Dikonfirmasi:** Tidak ada perubahan apa pun pada lingkungan Production.

---

## 12. Confirmation: Migrations & Seeders

**Dikonfirmasi:** Tidak ada migrasi maupun seeder yang dijalankan pada database non-testing.
