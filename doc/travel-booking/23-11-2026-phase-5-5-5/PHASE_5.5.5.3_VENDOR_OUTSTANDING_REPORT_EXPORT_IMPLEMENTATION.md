# LAPORAN IMPLEMENTASI PHASE 5.5.5.3
## Vendor Outstanding Report XLSX & PDF Export

**Tanggal:** 23 November 2026  
**Aplikasi:** Enterprise Information Management System (EIMS) &mdash; Travel Management  
**Modul:** Vendor Financial Reports &mdash; Vendor Outstanding Report  
**Dokumen Referensi:** [SimpleXlsxExporter.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/SimpleXlsxExporter.php), [VendorOutstandingReportController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/VendorOutstandingReportController.php), [vendor_outstandings_pdf.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_outstandings_pdf.blade.php), [vendor_outstandings.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_outstandings.blade.php), [web.php](file:///c:/Users/it/Documents/projects/eims/routes/web.php), [VendorOutstandingReportTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/VendorOutstandingReportTest.php)

---

### 1. RINGKASAN EKSEKUTIF

Phase 5.5.5.3 berhasil menyelesaikan implementasi fitur **Export Excel (.xlsx)** dan **Export PDF (A4 Landscape)** untuk **Vendor Outstanding Report** (`/travel/finance/outstanding-report`).

Fitur ekspor ini secara konsisten mengadopsi standar arsitektur dan identitas visual resmi **RAPID** yang sebelumnya dibangun pada Phase 5.5.4 (Vendor Payment Report), dengan penyesuaian spesifik terhadap kebutuhan analisis tagihan belum dibayar (UNPAID) dan pemantauan limit kredit vendor.

Seluruh data yang diekspor merupakan **keseluruhan dataset yang memenuhi kriteria filter aktif** (unpaginated), bukan hanya baris yang tampil pada pagination halaman aktif di web browser.

---

### 2. ARSITEKTUR DAN STRUKTUR DOKUMEN EKSPOR

#### A. Export Excel (.xlsx) &mdash; Native ECMA-376 OpenXML

Implementasi menggunakan service native [SimpleXlsxExporter.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/SimpleXlsxExporter.php) via `XMLWriter` dan `ZipArchive` tanpa dependency package pihak ketiga yang berat:

1. **Struktur ZIP OpenXML Lengkap:**
   - `[Content_Types].xml` (termasuk override drawing dan PNG image)
   - `_rels/.rels`
   - `xl/workbook.xml` (Sheet Name: `"Vendor Outstanding Report"`)
   - `xl/_rels/workbook.xml.rels`
   - `xl/styles.xml` (11 cell styles, font Calibri, warna korporat RAPID `#1E3A8A`, bordir, number format 164 `"Rp "#,##0`, format tanggal 165 `dd/mm/yyyy`, dan format tanggal-waktu 166 `dd/mm/yyyy hh:mm`)
   - `xl/worksheets/sheet1.xml`
   - `xl/worksheets/_rels/sheet1.xml.rels`
   - `xl/drawings/drawing1.xml`
   - `xl/drawings/_rels/drawing1.xml.rels`
   - `xl/media/rapid-logo.png` (Logo resmi RAPID byte-for-byte dari [company-logo.png](file:///c:/Users/it/Documents/projects/eims/public/images/company-logo.png))

2. **Identitas Visual RAPID Logo pada Excel:**
   - Ditempatkan di anchor top-left sel A1:B2 via `oneCellAnchor`.
   - Dimensi EMU: `cx="1133475" cy="495300"` (119px &times; 52px), mengunci aspek rasio asli logo 2.2785:1 (`noChangeAspect="1"`).

3. **Komponen Isi Lembar Kerja Excel:**
   - **Header & Metadata:** Judul laporan, subjudul perusahaan, Periode Tanggal RFP, Aging Bucket, Filter Vendor, Kata Kunci Pencarian, dan Waktu Ekspor.
   - **Bagian 1 &mdash; Ringkasan Metrik Outstanding:** 4 metrik utama (Total Outstanding Payables, Total Unpaid RFPs, Total Outstanding DPP, Total Outstanding VAT).
   - **Bagian 2 &mdash; Rekapitulasi Outstanding per Vendor:** No, Vendor Name, Vendor Code, Credit Limit, Reserved Credit, Used Credit (DPP), Available Credit, Unpaid RFP Count, Total Outstanding, Rekening Bank, dan RFP Date Tertua.
   - **Bagian 3 &mdash; Rincian Tagihan RFP Unpaid:** No, RFP Number, RFP Date, RFP Age (hari & bucket label), Vendor Name, Vendor Code, Invoice Number, DPP, VAT, Total Expenses, dan Created By.
   - **Baris Total:** Format khusus dengan garis batas ganda akuntansi dan formula agregasi nominal.
   - **Sel Numerik Murni:** Seluruh nominal (DPP, VAT, Total Expenses, Credit Limit, Reserved Credit, Used Credit, Available Credit) disimpan sebagai tipe numerik murni (`t="n"`) sehingga dapat langsung dijumlahkan dan diformat oleh Microsoft Excel.

#### B. Export PDF &mdash; A4 Landscape DomPDF

Implementasi template Blade di [vendor_outstandings_pdf.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_outstandings_pdf.blade.php):

1. **Spesifikasi Dokumen:**
   - Ukuran: A4 Landscape (`@page { size: A4 landscape; margin: 12mm 10mm 15mm 10mm; }`).
   - Font: `DejaVu Sans` untuk kompatibilitas Unicode karakter Rupiah dan simbol akuntansi.
   - Header Dokumen: Logo RAPID disematkan langsung sebagai URI base64 (`data:image/png;base64,...`) berdampingan dengan judul resmi.
2. **Metadata & 4 Summary Boxes:**
   - Informasi filter aktif yang digunakan saat mengekspor.
   - 4 kotak ringkasan metrik dengan aksen warna merah profesional (`#b91c1c`) untuk menonjolkan total kewajiban kas outstanding.
3. **Tabel Rekapitulasi per Vendor (10 Kolom):**
   - No, Vendor (Nama & Kode), Credit Limit, Reserved Credit, Used Credit, Available Credit, Unpaid Count, Total Outstanding, Rekening Bank (compact), dan RFP Tertua & Umur.
4. **Tabel Rincian Tagihan RFP Unpaid (9 Kolom):**
   - No, RFP Number (dengan RFP Date di baris kedua), RFP Age & Aging Badge, Vendor, Invoice Number, DPP, VAT, Total Expenses, dan Created By.
   - Repeating headers (`display: table-header-group;`) pada setiap pergantian halaman.
   - Baris Total di bagian bawah tabel.
5. **Penomoran Halaman Dinamis:**
   - Skrip PHP DomPDF native (`$pdf->page_text()`) yang mencetak teks footer kiri (*PT Rapid Infrastruktur Indonesia &mdash; EIMS Vendor Outstanding Report*) dan footer kanan (*Halaman {PAGE_NUM} dari {PAGE_COUNT}*).
6. **Catatan Kepatuhan Terminologi Bisnis:**
   - Footer note menegaskan bahwa umur tagihan dihitung dari `rfp_date` dan tidak menggunakan label "Overdue" atau "Jatuh Tempo".

---

### 3. ROUTING, CONTROLLER, DAN KEAMANAN OTORISASI (RBAC)

1. **Routing Web:**
   Didaftarkan di [routes/web.php](file:///c:/Users/it/Documents/projects/eims/routes/web.php) di bawah prefix `travel`:
   - `GET /travel/finance/outstanding-report/export/excel` &rarr; `travel.finance.outstanding-report.export.excel`
   - `GET /travel/finance/outstanding-report/export/pdf` &rarr; `travel.finance.outstanding-report.export.pdf`

2. **Controller Logic:**
   Diimplementasikan pada [VendorOutstandingReportController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/VendorOutstandingReportController.php):
   - Injeksi dependensi `SimpleXlsxExporter`.
   - Verifikasi otorisasi via `Gate::authorize('viewVendorOutstandingReport', TravelRfp::class)`.
   - Normalisasi filter query via `VendorOutstandingReportService::normalizeFilters()`.
   - Query unpaginated dataset `buildReportQuery($filters)->get()` dengan kalkulasi dinamis umur tagihan (`age_days`, `aging_bucket`, `aging_bucket_label`).
   - Ekspor metadata via `buildExportMeta()`.
   - Format penamaan file otomatis:
     - `vendor-outstanding-report-YYYYMMDD-HHMMSS.xlsx`
     - `vendor-outstanding-report-YYYYMMDD-HHMMSS.pdf`
   - HTTP Headers pengunduhan yang aman (`Cache-Control: max-age=0, no-cache, no-store`).

3. **Integrasi Tombol UI:**
   Tombol ekspor disematkan pada header [vendor_outstandings.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_outstandings.blade.php) berdampingan dengan badge status:
   - Tombol **Export Excel (.xlsx)**: ID `vor-btn-export-excel`, kelas Bootstrap `btn btn-success btn-sm`, ikon `bi-file-earmark-excel`.
   - Tombol **Export PDF**: ID `vor-btn-export-pdf`, kelas Bootstrap `btn btn-danger btn-sm`, ikon `bi-file-earmark-pdf`.
   - Keduanya otomatis meneruskan seluruh query string filter aktif (`request()->query()`).
   - Dilindungi direktif Blade `@can('viewVendorOutstandingReport', \App\Models\Travel\TravelRfp::class)`.

4. **Matriks Otorisasi Pengujian:**
   | Role Akun | Status Akses Export | Hasil HTTP |
   | :--- | :---: | :---: |
   | **Finance** (Murni) | ALLOW | **200 OK** |
   | **Finance + Board of Director** | ALLOW | **200 OK** |
   | **Board of Director** (Murni) | DENY | **403 Forbidden** |
   | **System Administrator** | DENY | **403 Forbidden** |
   | **GA HO** | DENY | **403 Forbidden** |
   | **HRD** | DENY | **403 Forbidden** |
   | **HR/GA Site** | DENY | **403 Forbidden** |
   | **Regular Employee** | DENY | **403 Forbidden** |

---

### 4. HASIL VERIFIKASI PENGUJIAN OTOMATIS (AUTOMATED TESTS)

#### A. Test Suite Modul Vendor Outstanding Report
File pengujian [VendorOutstandingReportTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/VendorOutstandingReportTest.php):
- **Jumlah Pengujian:** 16 tests
- **Jumlah Asersi:** 181 assertions
- **Status:** **100% PASSED (0 Failure, 0 Error)**
- **Cakupan Pengujian Baru (Phase 5.5.5.3):**
  1. `test_export_excel_generates_valid_openxml_file_with_recap_and_rfp_tables_and_respects_filters`: Memvalidasi ZIP archive, XML drawing, RAPID logo checksum byte-for-byte, tabel rekapitulasi vendor, tabel rincian tagihan RFP, sel numerik DPP/PPN/Total, baris summary total, serta pemfilteran lintas halaman pagination.
  2. `test_export_pdf_generates_valid_pdf_document_respecting_active_filters`: Memvalidasi biner PDF `%PDF-`, rendering view A4 landscape, base64 logo embedding, 4 summary boxes, tabel rekapitulasi vendor, tabel rincian tagihan, dan header berulang.
  3. `test_export_excel_and_pdf_authorization_enforces_finance_only_access`: Memvalidasi keamanan RBAC pada kedua endpoint ekspor terhadap seluruh kombinasi role.

#### B. Zero-Regression Verification
Seluruh 9 test suite terkait modul Finance & Travel Management dijalankan secara komprehensif:
1. `VendorOutstandingReportTest.php`
2. `VendorPaymentReportTest.php`
3. `FinanceRfpMonitoringTest.php`
4. `FinanceDashboardRedesignTest.php`
5. `MainDashboardFinanceIntegrationTest.php`
6. `TravelFinanceDashboardAnalyticsTest.php`
7. `TravelFinanceDashboardKpiTest.php`
8. `VendorCreditLimitManagementTest.php`
9. `VendorReservedCreditTest.php`

**Hasil Eksekusi:**
- **Tests:** **118 passed**
- **Assertions:** **835 assertions**
- **Status:** **0 Failures, 0 Errors, 0 Regressions**

---

### 5. DAFTAR FILE TERKAIT

| File | Status | Keterangan |
| :--- | :---: | :--- |
| [SimpleXlsxExporter.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/SimpleXlsxExporter.php) | Diperbarui | Penambahan logic OpenXML XLSX untuk Vendor Outstanding Report dan RAPID logo drawing |
| [VendorOutstandingReportService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/VendorOutstandingReportService.php) | Diperbarui | Penambahan method `buildExportMeta()` |
| [VendorOutstandingReportController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/VendorOutstandingReportController.php) | Diperbarui | Penambahan endpoint `exportExcel()` dan `exportPdf()` |
| [routes/web.php](file:///c:/Users/it/Documents/projects/eims/routes/web.php) | Diperbarui | Pendaftaran route `finance.outstanding-report.export.excel` dan `pdf` |
| [vendor_outstandings_pdf.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_outstandings_pdf.blade.php) | Dibuat | Template PDF A4 Landscape dengan RAPID logo dan styling akuntansi |
| [vendor_outstandings.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_outstandings.blade.php) | Diperbarui | Penyematan tombol Export Excel & PDF pada header |
| [VendorOutstandingReportTest.php](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/VendorOutstandingReportTest.php) | Diperbarui | Penambahan test case ekspor XLSX, PDF, dan RBAC |
