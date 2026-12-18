# PHASE 6.4.3 — CORE IMPLEMENTATION: RFP DUE DATE MANAGEMENT
## Laporan Implementasi & Pengujian

**Tanggal:** 3 Desember 2026  
**Acuan Desain:** `doc/travel-booking/03-12-2026-phase-6-4/PHASE_6.4.2_RFP_DUE_DATE_BUSINESS_TECHNICAL_DESIGN.md`  
**Status:** Implementasi Lokal & Pengujian Selesai (Migration Lokal `Pending` Menunggu Phase 6.4.4)

---

## 1. Daftar File yang Dibuat & Dimodifikasi

### File Baru
1. `database/migrations/2026_12_03_000032_add_due_date_to_travel_rfps_table.php` — Migration additive `due_date` (`DATE NULL`, setelah `rfp_date`) dan index `idx_rfp_due_date` pada `travel_rfps`.
2. `tests/Feature/Travel/RfpDueDateManagementTest.php` — Suite pengujian khusus Phase 6.4.3 (mencakup seluruh 16 skenario wajib).
3. `doc/travel-booking/03-12-2026-phase-6-4/PHASE_6.4.3_RFP_DUE_DATE_CORE_IMPLEMENTATION_REPORT.md` — Laporan ini.

### File Dimodifikasi
1. `app/Models/Travel/TravelRfp.php` — Penambahan `'due_date'` di `$fillable` & `casts()`, konstanta `DUE_STATUS_*`, serta accessor `getDueStatusAttribute()` dan `getDueStatusMetaAttribute()`.
2. `app/Policies/Travel/TravelRfpPolicy.php` — Penambahan policy `updateDueDate(User $user, TravelRfp $rfp)` (khusus role `Finance` pada status `unpaid`).
3. `routes/web.php` — Penambahan route `PATCH /travel/finance/rfps/{rfp}/due-date` (`travel.finance.rfps.due-date.update`).
4. `app/Services/Travel/TravelRfpService.php` — Dukungan `due_date` opsional di `createRfp()` dan `uploadInvoice()`, serta method atomik `updateDueDate()` (`DB::transaction` + `lockForUpdate()` + validasi `status === 'unpaid'` & `due_date >= rfp_date`).
5. `app/Http/Controllers/Travel/TravelRfpController.php` — Validasi & penerusan `due_date` opsional di `store()` dan `uploadInvoice()` (plus pencatatan `SystemActivityLogger` jika `due_date` berubah saat upload invoice).
6. `app/Http/Controllers/Travel/TravelFinanceRfpController.php` — Filter `due_status` (`overdue`, `due_today`, `upcoming`, `no_due_date`) di `index()` serta endpoint `updateDueDate()` dengan otorisasi policy dan `SystemActivityLogger`.
7. `resources/views/travel/rfps/create.blade.php` — Input opsional `Tanggal Jatuh Tempo (Due Date)`.
8. `resources/views/travel/rfps/index.blade.php` — Kolom `Due Date` & badge indikator (`colspan` diperbarui menjadi `14`).
9. `resources/views/travel/rfps/show.blade.php` — Tampilan `Tanggal Jatuh Tempo (Due Date)` & input opsional `due_date` di form upload invoice.
10. `resources/views/travel/finance/rfps/index.blade.php` — Filter `Due Status` dan kolom `Due Date` (`colspan` diperbarui menjadi `13`).
11. `resources/views/travel/finance/rfps/show.blade.php` — Tampilan `Tanggal Jatuh Tempo (Due Date)` + tombol & modal *Atur / Ubah Due Date* (`@can('updateDueDate', $rfp)`).
12. `resources/views/travel/finance/reports/vendor_outstandings.blade.php` — Kolom informasi `Due Date` setelah `RFP Age` tanpa mengubah rumus aging (`colspan` diperbarui menjadi `12`).

---

## 2. Perubahan Database (Migration — Status: Pending)

- `database/migrations/2026_12_03_000032_add_due_date_to_travel_rfps_table.php` menambahkan `due_date DATE NULL AFTER rfp_date` dan index `idx_rfp_due_date` pada `travel_rfps`, serta `down()` untuk menghapus index dan kolom tersebut.
- Tidak dilakukan backfill terhadap data historis.
- Verifikasi `php artisan migrate:status`: **`2026_12_03_000032_add_due_date_to_travel_rfps_table .. Pending`** (belum dijalankan pada database lokal).

---

## 3. Implementasi GA HO & Finance

- **GA HO (`/travel/rfps*`):**
  - Dapat mengisi `due_date` secara opsional saat `store()` atau `uploadInvoice()`. Jika tidak diisi, tersimpan `NULL` tanpa memblokir proses RFP.
- **Finance (`/travel/finance/rfps*`):**
  - Wewenang penuh melalui `PATCH /travel/finance/rfps/{rfp}/due-date` (`TravelFinanceRfpController::updateDueDate`) dan `TravelRfpPolicy::updateDueDate()`.
  - Bisa menetapkan, mengubah, maupun mengosongkan (`null`) `due_date` selama `status === 'unpaid'`.
  - Ditolak (`403` / `ValidationException`) apabila `status` adalah `paid` atau `cancelled`, atau diakses oleh role non-Finance.
- **Audit Log (`SystemActivityLogger`):**
  - Setiap perubahan `due_date` mencatat `module: 'Finance'` (atau `'Travel'` saat upload invoice), `feature: 'Travel RFP Due Date'`, `old_values['due_date']`, `new_values['due_date']`, `notes`, `rfp_number`, dan `invoice_number`.

---

## 4. Perubahan Tampilan & Indikator Status

- Evaluasi `TravelRfp::due_status` hanya aktif untuk `status === 'unpaid'` menggunakan perbandingan kalender `Carbon::today()`:
  - `No Due Date` (`due_date === null`)
  - `Upcoming (H-X)` (`due_date > today`)
  - `Due Today` (`due_date == today`)
  - `Overdue (X hr)` (`due_date < today`)
- RFP berstatus `paid` atau `cancelled` tidak pernah ditandai `Overdue`.

---

## 5. Hasil Pengujian PHPUnit

### A. Focused Test (`RfpDueDateManagementTest.php`)
```sh
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Travel/RfpDueDateManagementTest.php
```
Hasil: **`3 tests, 3 passed, 45 assertions, 0 failures, 0 errors`** (mencakup seluruh 16 skenario wajib, dengan `Mail::fake()`, `Queue::fake()`, `Storage::fake('local')`).

### B. Regression Test Suite
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/RfpDueDateManagementTest.php tests/Feature/Travel/RfpManagementTest.php tests/Feature/Travel/FinanceRfpMonitoringTest.php tests/Feature/Travel/VendorOutstandingReportTest.php tests/Feature/Travel/VendorPaymentReportTest.php tests/Feature/Travel/TravelFinanceDashboardKpiTest.php tests/Feature/Travel/TravelFinanceDashboardAnalyticsTest.php tests/Feature/Travel/FinanceDashboardRedesignTest.php tests/Feature/Travel/TravelRfpDetailUiTest.php
```
Hasil: **`86 tests, 86 passed, 903 assertions, 0 failures, 0 errors`**.

---

## 6. Risiko, Kepatuhan & Status Migration

- **Tidak Ada Perubahan Business Process Kritis:** Rumus `Outstanding`, rumus `Aging` (`rfp_date`), mekanisme `Mark as Paid`, perhitungan DPP/VAT/Total Expenses, Vendor Credit Limit, serta Notification Engine tetap utuh tanpa perubahan.
- **Catatan Pending:** Migration `2026_12_03_000032_add_due_date_to_travel_rfps_table` masih berstatus **`Pending`** pada database MySQL lokal dan menunggu persetujuan terpisah untuk **Phase 6.4.4 — Migration Preflight & Local Execution**.
- **Keamanan:** Tidak ada perubahan pada `.env`, `PRD.md`, maupun Production, dan tidak ada pengiriman email sungguhan.
