# PHASE 6.2.4 — AUTOMATED TEST & REGRESSION REPORT
## Travel Project & SPD Notification Integration

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.2.4 (Testing & Regression Audit)  
**Tanggal:** `2026-12-01` (`01-12-2026`)  
**Environment Uji:** PHPUnit 12.5.35, `APP_ENV=testing`, SQLite `:memory:`, `Http::preventStrayRequests()`, `Http::fake()`, `Mail::fake()`, `Queue::fake()` (**0 email sungguhan terkirim, 0 akses ke database lokal maupun Production**)

---

## 1. Ringkasan Eksekusi Pengujian

| Suite Pengujian | Perintah Eksekusi | Jumlah Test | Lulus | Gagal / Error | Assertions | Durasi | Status |
|---|---|---:|---:|---:|---:|---:|---|
| **Phase 6.2 Dedicated Suite** (`Phase62TravelProjectSpdNotificationTest`) | `php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Notification/Phase62TravelProjectSpdNotificationTest.php` | **10** | **10** | **0** | **204** | `4,37s` | **PASS (100%)** |
| **Notification, Admin, SPD, Travel Request, VOR & Vendor Graph Regression Suite** | `php -d memory_limit=1024M vendor/bin/phpunit tests/Unit/Notification tests/Feature/Notification tests/Feature/Admin tests/Feature/Travel/SpdTravelRequestSeparationTest.php tests/Feature/Travel/TravelRequestTest.php tests/Feature/Travel/TravelRiiImplementationTest.php tests/Feature/Travel/DeleteTravelRequestQueueTest.php tests/Feature/Travel/VendorInquiryTest.php tests/Feature/Travel/CategoryEmailGraphTest.php tests/Feature/Travel/InboundThreadNotificationTest.php tests/Feature/Travel/InboundEmailAuditFixTest.php tests/Feature/Travel/VendorOutstandingReportTest.php tests/Feature/Travel/BookingCancellationCreditReleaseTest.php` | **284** | **284** | **0** | **2.726** | `133,10s` | **PASS (100%)** |
| **Full Broad Cross-Module Sweep** (`Unit/Notification` + `Feature/Notification` + `Feature/Admin` + seluruh `Feature/Travel/*`) | `php -d memory_limit=1024M vendor/bin/phpunit tests/Unit/Notification tests/Feature/Notification tests/Feature/Admin tests/Feature/Travel` | **599** | **598** | **1** *(pre-existing di luar scope)* | **4.876** | `254,17s` | **99,83% PASS** *(lihat Catatan Seksi 3)* |

---

## 2. Pemetaan Verifikasi Skenario Wajib Phase 6.2.4

Seluruh skenario pengujian wajib telah dibuktikan pada [Phase62TravelProjectSpdNotificationTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Notification/Phase62TravelProjectSpdNotificationTest.php):

| No | Skenario Pengujian Wajib | Metode Test Pembukti | Hasil |
|---|---|---|---:|
| 1 | `NotificationTypeRegistry` mendaftarkan 5 tipe baru (`project_request_submitted`, `spd_synced_to_travel`, `request_approved`, `request_revision_requested`, `request_cancelled`) lengkap dengan kapabilitas `supports_event = true` dan `supports_template = true` | `test_registry_registers_all_five_new_types_defaults_inactive_and_preserves_admin_config` | **PASS** |
| 2 | Seluruh 5 setting baru disinkronkan dalam kondisi **`is_active = false`** secara default, sementara VOR tetap `is_active = true` | `test_registry_registers_all_five_new_types_defaults_inactive_and_preserves_admin_config` | **PASS** |
| 3 | Konfigurasi admin (`is_active`, `template_config`, `recipients`) tidak pernah tertimpa saat `syncRegisteredSettings()` atau `ensureSettingForType()` dipanggil ulang | `test_registry_registers_all_five_new_types_defaults_inactive_and_preserves_admin_config` | **PASS** |
| 4 | Submit Travel Project (`store()`, `source_type = 'project'`) memicu `travel.project_request_submitted` pasca-commit (dan gagal validasi tidak memicu apa pun) | `test_project_request_submitted_triggers_only_configured_hr_ga_ho_with_zero_dynamic_recipients` | **PASS** |
| 5 | SPD auto-sync (`SpdObserver` → `SyncApprovedSpdToTravelJob` → `syncFromApprovedSpd()`) memicu `travel.spd_synced_to_travel` hanya saat `TravelRequest` baru dibuat | `test_spd_auto_sync_triggers_once_for_newly_created_request_and_never_duplicates_on_retry_reconcile_or_merge` | **PASS** |
| 6 | Retry job, re-sync, `travel:reconcile-spd-requests`, maupun `mergeApprovedSpds()` **tidak pernah** mengirim email duplikat `spd_synced_to_travel` | `test_spd_auto_sync_triggers_once_for_newly_created_request_and_never_duplicates_on_retry_reconcile_or_merge` | **PASS** |
| 7 | Approval Travel Request (`approve()`) memicu `travel.request_approved` tepat satu kali saat transisi valid ke `approved` | `test_approve_triggers_request_approved_with_creator_to_travelers_cc_deduplication_and_to_priority` | **PASS** |
| 8 | Revision request (`requestRevision()`) menghasilkan urutan deterministik anti-spoofing (`rev_1`, `rev_2`, `rev_3`) walaupun `notes` berisi teks palsu `[Catatan Revisi...`, serta menolak replay duplikat pada urutan yang sama | `test_request_revision_produces_deterministic_spoof_proof_ordinals_for_multiple_revisions` | **PASS** |
| 9 | Cancellation (`cancel()`) hanya memicu `travel.request_cancelled` setelah `DB::transaction()` sukses commit (dan tidak terpanggil bila ditolak karena tiket terverifikasi) | `test_cancel_triggers_strictly_after_commit_and_never_fires_when_blocked_by_verified_ticket` | **PASS** |
| 10 | Rollback transaksi database luar membatalkan callback `DB::afterCommit` sehingga **0 email terkirim** dan **0 baris log tertulis** | `test_outer_transaction_rollback_discards_after_commit_callbacks_with_zero_emails_and_zero_logs` | **PASS** |
| 11 | Matriks penerima TO/CC akurat untuk ke-5 event (termasuk `project_request_submitted` & `spd_synced_to_travel` tanpa dynamic CC, `request_revision_requested` tanpa dynamic CC, dan pengabaian tamu eksternal tanpa `employee_id`) | `test_project_request_submitted_...`, `test_spd_auto_sync_...`, `test_approve_...`, `test_request_revision_...`, `test_cancel_...` | **PASS** |
| 12 | Deduplikasi *case-insensitive* dan prioritas mutlak `TO` atas `CC` saat `Creator === Traveler` atau terdaftar ganda di `Configured CC` | `test_approve_triggers_request_approved_with_creator_to_travelers_cc_deduplication_and_to_priority` | **PASS** |
| 13 | Akun vendor (`user_type = 'vendor'` / `vendor_id != null`) ditolak secara mutlak dari penerima dinamis internal | `test_vendor_accounts_are_strictly_rejected_as_internal_notification_recipients` | **PASS** |
| 14 | Kegagalan pengiriman (setting nonaktif, ketiadaan penerima `TO`, HTTP 500 Microsoft Graph, maupun exception broker antrean saat enqueue) **tidak pernah** menggagalkan transaksi bisnis Travel Request | `test_delivery_log_lifecycle_queued_vs_accepted_vs_failed_and_non_blocking_business_guarantees` | **PASS** |
| 15 | `NotificationDeliveryLog` membedakan secara tegas status `queued` (`sent_at = null` saat ditahan `Queue::fake()`), `accepted_by_graph` (pasca Graph HTTP 202), dan `failed` (`cancelled_setting_inactive`, `cancelled_no_active_to_recipients`, `graph_send_failed`, `queue_dispatch_failed`) | `test_delivery_log_lifecycle_queued_vs_accepted_vs_failed_and_non_blocking_business_guarantees` | **PASS** |
| 16 | Notifikasi eksisting `SpdApprovalResultNotification` dan `SpdReportNotification` tetap utuh lengkap dengan lampiran PDF DomPDF, bukti pengeluaran (`expense_evidence`), dan *Signed URL* 7 hari | `test_existing_spd_and_spd_report_notifications_remain_100_percent_intact_with_pdf_evidence_and_7_day_signed_url` | **PASS** |
| 17 | Regresi Phase 6.1, VOR, Admin Notification Settings, System Activity Log, dan komunikasi vendor Microsoft Graph (`mia@rapidinfrastruktur.com`) lulus 100% | Suite Regresi Lintas Modul (`284/284 PASS`) | **PASS** |

---

## 3. Catatan Transparan Temuan Pre-Existing di Luar Scope

Pada penyapuan luas seluruh direktori `tests/Feature/Travel` (599 test), terdapat 1 asersi lama pra-eksisting yang tidak berkaitan dengan Phase 6.1 maupun Phase 6.2:
- **Test:** `Tests\Feature\Travel\TravelUiRbacAndDocumentTest::test_cancel_booking_button_hidden_and_controller_rejects_cancellation_when_confirmed` (baris 735).
- **Penyebab:** Test lama tersebut mengharapkan tombol `"Batalkan Booking"` disembunyikan pada status `confirmed`, sedangkan fitur fase sebelumnya (`BookingCancellationCreditReleaseTest`, yang lulus 100%) memang mengizinkan pembatalan booking berstatus `confirmed` (belum memiliki tiket terverifikasi/Travel Order) untuk melepas *Reserved Credit* vendor.
- **Tindakan:** Sesuai batasan scope Phase 6.2.4, file view/policy `TravelBooking` dan test lama di luar scope tersebut tidak diubah.
