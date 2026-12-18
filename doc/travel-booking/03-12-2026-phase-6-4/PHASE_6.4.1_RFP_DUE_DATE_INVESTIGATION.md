# PHASE 6.4.1 — INVESTIGASI RFP DUE DATE MANAGEMENT
## Laporan Investigasi Teknis & Bisnis (READ-ONLY)

**Tanggal:** 3 Desember 2026  
**Project:** EIMS — PT Rapid Infrastruktur Indonesia  
**Mode:** Strictly Read-Only Investigation (Tanpa Perubahan Kode, Database, maupun Konfigurasi)

---

## 1. Ringkasan Kondisi Sistem Saat Ini

Saat ini modul Travel Finance & RFP di EIMS telah memiliki alur lengkap mulai dari pengelompokan `TravelOrder` oleh **GA HO** menjadi dokumen **RFP (`travel_rfps`)** lengkap dengan nomor & berkas invoice vendor, validasi **Vendor Credit Limit**, monitoring dan konfirmasi pembayaran (**Mark as Paid**) oleh **Finance**, **Finance Dashboard**, **Vendor Outstanding Report**, **Vendor Payment Report**, serta **Dynamic Notification Management (Phase 6.1)**.

Namun, **belum terdapat kolom, input UI, logika bisnis, maupun notifikasi terkait Due Date (tanggal jatuh tempo pembayaran RFP/Invoice)**. Seluruh perhitungan umur tagihan (*Aging*) saat ini murni dihitung dari `rfp_date`, bukan dari tanggal jatuh tempo (*Due Date*).

---

## 2. Daftar File dan Tabel yang Diperiksa

### Tabel Database (via Migration)
- `travel_rfps`, `travel_rfp_orders`, `travel_orders` — `database/migrations/2026_11_19_000023_create_travel_rfps_and_rfp_orders_tables.php`
- `travel_rfp_status_histories` — `database/migrations/2026_11_19_000024_create_travel_rfp_status_histories_table.php`

### Model, Controller, Policy, Service & View
- `app/Models/Travel/TravelRfp.php`
- `app/Policies/Travel/TravelRfpPolicy.php`
- `app/Http/Controllers/Travel/TravelRfpController.php` (GA HO RFP Management)
- `app/Http/Controllers/Travel/TravelFinanceRfpController.php` (Finance RFP Monitoring & Mark as Paid)
- `app/Services/Travel/TravelRfpService.php`
- `app/Services/Travel/TravelFinanceDashboardService.php`
- `app/Services/Travel/VendorOutstandingReportService.php`
- `app/Services/Travel/VendorPaymentReportService.php`
- `app/Services/Travel/VendorCreditLimitService.php`
- `app/Services/Notification/NotificationTypeRegistry.php`
- `resources/views/travel/rfps/create.blade.php`
- `resources/views/travel/finance/rfps/index.blade.php`
- `resources/views/travel/finance/rfps/show.blade.php`
- `resources/views/travel/finance/reports/vendor_outstandings.blade.php`
- `resources/views/travel/finance/reports/vendor_outstandings_pdf.blade.php`

---

## 3. Mekanisme RFP dan Payment yang Berjalan

1. **Pembuatan RFP (GA HO — `TravelRfpController::store` & `TravelRfpService::createRfp`):**
   - GA HO memilih satu `vendor_id` dan satu atau lebih `TravelOrder` yang belum masuk RFP aktif (`travel_rfp_id IS NULL`) dan belum `cancelled`.
   - Sistem mewajibkan `rfp_number` (unik) dan `invoice_number`, serta menerima `invoice_file` opsional (dapat diunggah saat pembuatan RFP atau menyusul melalui `TravelRfpController::uploadInvoice`).
   - `rfp_date` otomatis diisi `now()->toDateString()`.
   - Sistem mengunci row `vendors` & `travel_orders`, memvalidasi plafon kredit via `VendorCreditLimitService::validateRfpCreditLimit()`, menghitung VAT & `total_expenses`, menyimpan `travel_rfps` dengan `status = 'unpaid'`, membuat pivot `travel_rfp_orders`, dan memperbarui pointer `travel_rfp_id`, `rfp_number`, `invoice_number` pada `travel_orders`.
2. **Monitoring & Pembayaran (Finance — `TravelFinanceRfpController` & `TravelRfpService::markAsPaid`):**
   - Finance memantau daftar dan detail RFP di `/travel/finance/rfps` dan `/travel/finance/rfps/{rfp}`.
   - Konfirmasi pembayaran (*Mark as Paid*) dilindungi `TravelRfpPolicy::markAsPaid()` (hanya role `Finance` / permission `travel.rfp-mark-paid`, ditolak untuk `GA HO`, `HRD`, `HR/GA Site`, `Admin`, dan ditolak bila `status` sudah `paid` atau `cancelled`).
   - `markAsPaid()` mengubah `status` menjadi `'paid'`, mengisi `paid_at = now()` dan `paid_by = $user->id`, serta mencatat riwayat ke `travel_rfp_status_histories`.
3. **Credit Limit, Dashboard & Laporan:**
   - **Vendor Credit Limit (`VendorCreditLimitService`):** `Used Credit` dihitung dari `SUM(travel_rfps.total_dpp)` untuk RFP berstatus `'unpaid'`. Saat RFP berubah menjadi `'paid'`, used credit otomatis berkurang.
   - **Finance Dashboard (`TravelFinanceDashboardService`):** Menghitung `total_invoiced` (`rfp_date`), `paid_expenses` (`paid_at`), `current_outstanding` (semua `unpaid`), `historical_outstanding` (berdasarkan `rfp_date` & `paid_at`), dan `total_vat`.
   - **Vendor Outstanding Report (`VendorOutstandingReportService`):** Hanya mengambil `travel_rfps` berstatus `'unpaid'`. Bucket Aging (`0_30`, `31_60`, `61_90`, `over_90`) dihitung dari **selisih `rfp_date` terhadap tanggal laporan**, dengan catatan eksplisit di PDF bahwa aging tersebut *bukan merupakan status overdue/jatuh tempo*.
   - **Vendor Payment Report (`VendorPaymentReportService`):** Menampilkan riwayat RFP (default `status = 'paid'`, basis tanggal `paid_at` atau `rfp_date`).
4. **Notification Engine Phase 6.1 (`NotificationTypeRegistry`):**
   - Sudah mendukung katalog terstruktur per `module` (`travel`, `finance`), jadwal (`supports_schedule`), event (`supports_event`), dan threshold (`supports_threshold`, contohnya pada `finance.credit_limit_warning`). Siap menampung tipe notifikasi pengingat jatuh tempo RFP jika dibutuhkan pada tahap lanjutan.

---

## 4. Jawaban Pertanyaan Investigasi & Temuan Due Date

1. **Apakah sudah ada kolom atau mekanisme penyimpanan Due Date?**
   - **Belum ada.** Pencarian `due_date` di seluruh `app/` dan `resources/views/travel/` tidak menemukan implementasi apa pun, dan tabel `travel_rfps` hanya memiliki `rfp_date` dan `paid_at`.
2. **Tabel mana yang paling tepat untuk menyimpannya?**
   - **`travel_rfps`** (menambahkan kolom `due_date DATE NULL` + index `idx_rfp_due_date`). Alasannya, 1 record `travel_rfps` merepresentasikan 1 tagihan/invoice vendor beserta status pembayaran (`unpaid`/`paid`) dan `paid_at`. `travel_orders` dan `travel_rfp_orders` hanya merupakan rincian item di dalam RFP.
3. **Kapan Due Date sebaiknya ditentukan?**
   - **Rekomendasi Hibrida (Fleksibel):**
     - Di EIMS, invoice berasal dari **vendor** yang diinput oleh GA HO saat pembuatan RFP / upload invoice. Karena itu, **GA HO boleh mengisi `due_date` secara opsional** saat membuat RFP (`create`) atau mengunggah invoice (`uploadInvoice`) bila tanggal jatuh tempo tertera pada invoice vendor.
     - **Finance dapat menetapkan maupun mengubah `due_date`** pada halaman Monitoring Finance selama RFP masih berstatus `unpaid`.
     - Sifat `nullable` memastikan proses pembuatan RFP tidak terblokir dan seluruh RFP historis tetap kompatibel (`NULL`).
4. **Role apa yang berwenang menetapkan dan mengubah Due Date?**
   - **Finance** (`Finance` / permission khusus mis. `travel.rfp-manage-due-date` atau `travel.rfp-monitor`): berwenang penuh **menetapkan dan mengubah `due_date`** pada RFP berstatus `unpaid`.
   - **GA HO** (`GA HO` / `travel.rfp-create`): boleh menginput `due_date` awal secara opsional saat pembuatan RFP / upload invoice (`unpaid`).
   - **Role lain (`Admin`, `System Administrator`, `HRD`, `HR/GA Site`)** serta **RFP berstatus `paid` / `cancelled`**: tidak boleh mengubah `due_date`.
5. **Bagaimana Due Date ditampilkan pada RFP Detail dan Finance Monitoring?**
   - **Finance Monitoring Index (`/travel/finance/rfps`) & GA HO RFP Index (`/travel/rfps`):** Tambahkan kolom **Due Date** (`d/m/Y` atau `-` bila `NULL`) dengan badge status jatuh tempo untuk `unpaid` (mis. *Overdue*, *Jatuh Tempo Hari Ini*, atau *H-X*).
   - **Finance Detail (`/travel/finance/rfps/{rfp}`) & GA HO Detail (`/travel/rfps/{rfp}`):** Tampilkan `Due Date` pada kartu informasi RFP & Invoice; khusus pada halaman Finance Detail (`unpaid`), sediakan kontrol/modal update `Due Date` yang mencatat audit log (`SystemActivityLogger`).
6. **Bagaimana Due Date berhubungan dengan Outstanding dan Aging?**
   - **Jangan mengubah rumus `Outstanding` maupun `Aging` (`rfp_date`) yang sudah berjalan.**
   - `Outstanding` tetap total tagihan `unpaid`, dan `Aging` tetap mengukur umur dokumen sejak `rfp_date`.
   - **Due Date** menjadi metrik pendamping untuk **status jatuh tempo (Overdue / H-X)** — melengkapi informasi kapan tagihan harus dibayar oleh Finance, tanpa menggeser angka KPI atau bucket aging historis.
7. **Apakah ada risiko terhadap proses pembayaran dan status `paid`?**
   - **Risiko rendah dan dapat dicegah penuh**, asalkan:
     - `Mark as Paid` tetap dapat dijalankan meskipun `due_date` masih `NULL` maupun sudah `Overdue` (tidak boleh memblokir pembayaran tagihan yang terlambat).
     - Perubahan `due_date` dikunci (`forbidden`) setelah RFP berstatus `paid` atau `cancelled`.
     - Perhitungan `total_dpp`, `vat_amount`, `total_expenses`, `VendorCreditLimitService`, dan `VendorPaymentReportService` tidak diubah.

---

## 5. Rekomendasi Desain Bisnis & Teknis

- **Skema Database (`travel_rfps`):**
  - `due_date` (`DATE`, `nullable`, setelah `rfp_date`) + index `idx_rfp_due_date`.
- **Aturan Validasi & Audit:**
  - `due_date` divalidasi `nullable|date` (dan `after_or_equal:rfp_date` agar tanggal jatuh tempo tidak lebih awal dari tanggal RFP, dengan pesan error jelas dalam Bahasa Indonesia).
  - Setiap perubahan `due_date` oleh Finance dicatat di `SystemActivityLogger` (`old_values` & `new_values`) agar jejak audit keuangan lengkap.
- **Helper Status Jatuh Tempo pada Model `TravelRfp`:**
  - Accessor read-only (mis. `due_status`, `days_until_due` / `overdue_days`) yang hanya mengevaluasi status jatuh tempo saat `status === 'unpaid'` dan `due_date !== null` (mengembalikan `null`/`paid` bila sudah lunas agar tagihan `paid` tidak pernah ditandai `Overdue`).
- **Integrasi Notification Engine Phase 6.1 (Opsional / Tahap Lanjutan):**
  - Dapat didaftarkan di `NotificationTypeRegistry` (modul `finance`, dengan `supports_threshold = true`, mis. pengingat `H-3` / `H-0` / `Overdue` untuk role `Finance`), namun sebaiknya dipisahkan sebagai sub-fase tersendiri setelah inti *Due Date Management* stabil.

---

## 6. Risiko dan Dampak Perubahan

| Area | Risiko | Mitigasi |
| :--- | :--- | :--- |
| Data historis `travel_rfps` | Data lama tidak memiliki `due_date` | Kolom `nullable`, tampilan UI menampilkan `-` dan tidak memunculkan badge overdue |
| Proses `Mark as Paid` | Terblokir jika due date kosong/lewat | `markAsPaid()` tidak boleh bergantung pada kondisi `due_date` |
| Tagihan `paid` terlihat `Overdue` | Salah persepsi pada UI monitoring | Badge overdue hanya dievaluasi ketika `$rfp->status === 'unpaid'` |
| Audit trail Finance | Perubahan tanggal jatuh tempo tanpa jejak | Catat setiap update `due_date` melalui `SystemActivityLogger` |
| Regresi Aging & KPI | Angka Dashboard/VOR berubah | Pertahankan 100% query `rfp_date` pada `TravelFinanceDashboardService` & `VendorOutstandingReportService` |

---

## 7. Rekomendasi Tahapan Implementasi Phase 6.4

1. **Phase 6.4.2 — Technical Design & Business Rules:** Finalisasi aturan `due_date` (hak akses Finance vs GA HO, validasi `after_or_equal:rfp_date`, filter Overdue pada Finance Monitoring, dan spesifikasi UI).
2. **Phase 6.4.3 — Core Implementation:**
   - Migration `add_due_date_to_travel_rfps_table` + `TravelRfp` model helper.
   - Input opsional di GA HO (`create` & `uploadInvoice`) + endpoint khusus Finance update `due_date` dengan policy & audit log.
   - Tampilan kolom & detail `Due Date` + filter status jatuh tempo di Finance Monitoring (dan opsional kolom informasi di Vendor Outstanding Report tanpa mengubah rumus aging).
   - Pengujian PHPUnit terarah & regresi.
3. **Phase 6.4.4 — Migration Preflight & Local Execution:** Verifikasi DB lokal lalu eksekusi migrasi setelah persetujuan.
4. **Phase 6.4.5 (Opsional) — Due Date Reminder Notification:** Integrasi pengingat jatuh tempo ke Notification Engine Phase 6.1 bila disetujui.
