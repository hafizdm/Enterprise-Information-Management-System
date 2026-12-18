# PHASE 5.5.4 – EXPORT BRANDING IMPROVEMENT
## MENAMBAHKAN LOGO RAPID PADA EXPORT EXCEL (.XLSX) DAN PDF

**Project:** EIMS – Rapid Infrastruktur Indonesia  
**Module:** Travel Management – Finance  
**Phase:** 5.5.4 – Export Branding Improvement (RAPID Official Logo)  
**Target Page:** `/travel/finance/payment-report` (`travel.finance.payment-report.index`)  
**Date:** 23 November 2026  
**Status:** COMPLETED & VERIFIED (74/74 Tests Passed, 564 Assertions)

---

## 1. IDENTIFIKASI ASSET LOGO RESMI RAPID

Berdasarkan pemeriksaan repository aktual dan konfigurasi perusahaan pada [`config/company.php`](file:///c:/Users/it/Documents/projects/eims/config/company.php):

- **Lokasi File Asset Resmi:** [`public/images/company-logo.png`](file:///c:/Users/it/Documents/projects/eims/public/images/company-logo.png)
- **Konfigurasi Sistem:** `config('company.logo_path', 'images/company-logo.png')`
- **Format & Dimensi Asli:**
  - Format: `PNG` (`image/png`)
  - Dimensi Piksel: `1718 x 754 px`
  - Rasio Aspek (Aspect Ratio): `2.278514588859416 : 1`
  - Warna: Logo hitam **RAPID INFRASTRUKTUR** di atas latar transparan/putih (digunakan untuk dokumen berlatar putih seperti laporan Excel, PDF, dan template email SPD EIMS).
- **Kepatuhan Aturan Identifikasi:**
  - Menggunakan 100% file logo resmi yang sudah ada di aplikasi (`public/images/company-logo.png`).
  - Tidak membuat ulang, tidak menggambar ulang, tidak mengunduh dari internet, dan tidak menggunakan logo pengganti.

---

## 2. DAFTAR FILE YANG DIUBAH

Hanya **3 file** dalam scope export branding & test yang disentuh:

| No | File | Status | Ringkasan Perubahan |
| :--- | :--- | :--- | :--- |
| 1 | [`app/Services/Travel/SimpleXlsxExporter.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/SimpleXlsxExporter.php) | **DIUBAH** | Menambahkan mekanisme OpenXML SpreadsheetDrawing (`xl/drawings/drawing1.xml`, `xl/drawings/_rels/drawing1.xml.rels`, `xl/worksheets/_rels/sheet1.xml.rels`, dan `xl/media/rapid-logo.png`) serta menempatkan logo di kiri atas worksheet (`A1:B2`) dan judul `VENDOR PAYMENT REPORT` di sebelahnya (`C1:C2`). |
| 2 | [`resources/views/travel/finance/reports/vendor_payments_pdf.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_payments_pdf.blade.php) | **DIUBAH** | Menambahkan logo resmi RAPID di bagian kiri atas header laporan PDF dengan proporsi terjaga (`width: 105px; height: auto;`) di sebelah kiri judul `VENDOR PAYMENT REPORT` serta identitas perusahaan pada footer setiap halaman. |
| 3 | [`tests/Feature/Travel/VendorPaymentReportTest.php`](file:///c:/Users/it/Documents/projects/eims/tests/Feature/Travel/VendorPaymentReportTest.php) | **DIUBAH** | Menambahkan verifikasi otomatis bahwa binary `xl/media/rapid-logo.png` di dalam `.xlsx` identik byte-for-byte dengan `public/images/company-logo.png`, memverifikasi relasi OpenXML Drawing (`cx="1133475" cy="495300"`, `noChangeAspect="1"`), serta memverifikasi penyematan logo RAPID pada output PDF. |

---

## 3. CARA INTEGRASI LOGO KE OPENXML EXCEL (`.XLSX`)

Pada [`app/Services/Travel/SimpleXlsxExporter.php`](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/SimpleXlsxExporter.php), integrasi gambar dilakukan sesuai spesifikasi standar ECMA-376 OpenXML SpreadsheetML & DrawingML:

1. **Resolusi Asset Resmi (`resolveOfficialLogoPath()`)**:
   - Membaca `public_path(config('company.logo_path', 'images/company-logo.png'))`.
   - Menyematkan byte asli file PNG ke dalam arsip ZIP pada path `xl/media/rapid-logo.png`.
2. **Deklarasi Content Types (`[Content_Types].xml`)**:
   - Menambahkan `<Default Extension="png" ContentType="image/png"/>`
   - Menambahkan `<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>`
3. **Relasi Worksheet ke Drawing (`xl/worksheets/sheet1.xml` & `xl/worksheets/_rels/sheet1.xml.rels`)**:
   - Menambahkan elemen `<drawing r:id="rId1"/>` setelah `</sheetData>` di dalam `xl/worksheets/sheet1.xml`.
   - Menautkan `rId1` pada `xl/worksheets/_rels/sheet1.xml.rels` ke `../drawings/drawing1.xml` dengan tipe relasi `http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing`.
4. **Relasi Drawing ke Media (`xl/drawings/_rels/drawing1.xml.rels`)**:
   - Menautkan `rId1` ke `../media/rapid-logo.png` dengan tipe relasi `http://schemas.openxmlformats.org/officeDocument/2006/relationships/image`.
5. **Penempatan & Proporsi Gambar (`xl/drawings/drawing1.xml`)**:
   - Menggunakan `<xdr:oneCellAnchor>` di kiri atas worksheet (`col=0` / Kolom A, `row=0` / Baris 1) dengan margin offset halus (`colOff="38100"`, `rowOff="28575"` EMU).
   - Dimensi asli logo `1718 x 754 px` (rasio `2.2785 : 1`) dikonversi secara proporsional ke satuan EMU (English Metric Units, `1 px = 9525 EMU`):
     - Lebar (`cx`): `119 px` = **`1,133,475 EMU`**
     - Tinggi (`cy`): `52 px` = **`495,300 EMU`**
     - Dilengkapi `<a:picLocks noChangeAspect="1"/>` agar rasio aspek gambar selalu terkunci di Microsoft Excel dan LibreOffice Calc.
   - Judul `VENDOR PAYMENT REPORT` dan subjudul `EIMS Travel Management – PT Rapid Infrastruktur Indonesia` ditempatkan pada kolom `C1` dan `C2` (dengan tinggi baris `24pt` dan `20pt`), tepat di sebelah kanan logo RAPID yang menempati area `A1:B2`, sehingga logo dan judul tampak sejajar, proporsional, dan rapi.
   - Baris metadata (`Baris 4–8`), header tabel 12 kolom (`Baris 10`), baris data (`Baris 11+`), serta baris `TOTAL PAID` **sama sekali tidak bergeser nomor barisnya dan tidak berubah tipe selnya**.

---

## 4. CARA INTEGRASI LOGO KE PDF (`DOMPDF`)

Pada [`resources/views/travel/finance/reports/vendor_payments_pdf.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/finance/reports/vendor_payments_pdf.blade.php):

1. **Penyematan Asset Lokal Kompatibel DomPDF**:
   - File lokal `public_path(config('company.logo_path', 'images/company-logo.png'))` dibaca secara langsung dari filesystem lokal dan di-encode ke data URI `data:image/png;base64,...`. Pendekatan ini merupakan best-practice DomPDF agar render gambar tidak bergantung pada HTTP loopback maupun `chroot` path resolver.
2. **Layout Header Kiri Atas**:
   - Di dalam `.report-header`, dibuat tabel 2 kolom (`.header-brand-table`):
     - **Kolom Kiri (`.header-logo-cell`)**: Menampilkan `<img src="{{ $logoBase64Uri }}" alt="RAPID Logo" class="rapid-logo-img">` dengan CSS `width: 105px; height: auto; display: block;` sehingga proporsi asli `1718:754` terjaga tajam tanpa distorsi.
     - **Kolom Kanan**: Menampilkan judul `VENDOR PAYMENT REPORT` (`14pt bold`) dan subjudul `EIMS Travel Management — PT Rapid Infrastruktur Indonesia`.
3. **Konsistensi Identitas pada Halaman Lanjutan**:
   - Selain `<thead>` tabel yang otomatis berulang di setiap halaman baru, script canvas DomPDF pada bagian bawah halaman mencetak identitas perusahaan `PT Rapid Infrastruktur Indonesia — EIMS Vendor Payment Report` di sisi kiri bawah dan `Halaman {PAGE_NUM} dari {PAGE_COUNT}` di sisi kanan bawah pada seluruh halaman.

---

## 5. CUPLIKAN KODE / DIFF PERUBAHAN

### A. `app/Services/Travel/SimpleXlsxExporter.php`
```diff
+        $logoPath = $this->resolveOfficialLogoPath();
+        $hasLogo = $logoPath !== null;
+
+        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml($hasLogo));
         $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
         $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
         $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
         $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
-        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($rfps, $summary, $meta));
+        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($rfps, $summary, $meta, $hasLogo));
+
+        if ($hasLogo && $logoPath !== null) {
+            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $this->buildWorksheetRelsXml());
+            $zip->addFromString('xl/drawings/drawing1.xml', $this->buildDrawingXml());
+            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $this->buildDrawingRelsXml());
+            $logoBinary = file_get_contents($logoPath);
+            if ($logoBinary !== false) {
+                $zip->addFromString('xl/media/rapid-logo.png', $logoBinary);
+            }
+        }
```

### B. `resources/views/travel/finance/reports/vendor_payments_pdf.blade.php`
```diff
+    @php
+        $logoRelativePath = config('company.logo_path', 'images/company-logo.png');
+        $logoFullPath = public_path($logoRelativePath);
+        $logoBase64Uri = null;
+        if (is_file($logoFullPath) && is_readable($logoFullPath)) {
+            $logoBytes = file_get_contents($logoFullPath);
+            if ($logoBytes !== false) {
+                $logoBase64Uri = 'data:image/png;base64,' . base64_encode($logoBytes);
+            }
+        }
+    @endphp
+
     <div class="report-header">
-        <div class="report-title">VENDOR PAYMENT REPORT</div>
-        <div class="report-subtitle">EIMS Travel Management &mdash; PT Rapid Infrastruktur Indonesia</div>
+        <table class="header-brand-table">
+            <tr>
+                @if($logoBase64Uri)
+                    <td class="header-logo-cell">
+                        <img src="{{ $logoBase64Uri }}" alt="RAPID Logo" class="rapid-logo-img">
+                    </td>
+                @endif
+                <td>
+                    <div class="report-title">VENDOR PAYMENT REPORT</div>
+                    <div class="report-subtitle">EIMS Travel Management &mdash; {{ config('company.name', 'PT Rapid Infrastruktur Indonesia') }}</div>
+                </td>
+            </tr>
+        </table>
     </div>
```

---

## 6. HASIL PENGUJIAN & VERIFIKASI NON-REGRESSION

Perintah pengujian yang dijalankan:
```powershell
vendor\bin\phpunit tests/Feature/Travel/VendorPaymentReportTest.php tests/Feature/Travel/FinanceRfpMonitoringTest.php tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php tests/Feature/Travel/TravelRoleBasedNavigationTest.php tests/Feature/Travel/VendorCreditLimitManagementTest.php
```

**Hasil Eksekusi:**
- **Total Tests:** `74 passed` (`0 failed`)
- **Total Assertions:** `564 assertions`
- **Duration:** `16.62s`

**Checklist Verifikasi 10 Poin:**
1. **XLSX berhasil diunduh dan dibuka:** Lulus (`200 OK`, signature `PK\x03\x04`, struktur OpenXML valid).
2. **Logo RAPID muncul pada worksheet:** Lulus (`xl/media/rapid-logo.png` tersemat dan identik byte-for-byte dengan `public/images/company-logo.png`).
3. **Logo tidak merusak struktur OpenXML:** Lulus (`[Content_Types].xml`, `sheet1.xml`, `sheet1.xml.rels`, `drawing1.xml`, dan `drawing1.xml.rels` tervalidasi).
4. **PDF berhasil diunduh dan dibuka:** Lulus (`200 OK`, `application/pdf`, signature `%PDF-`).
5. **Logo RAPID muncul pada PDF:** Lulus (`<img src="data:image/png;base64,..." alt="RAPID Logo" class="rapid-logo-img">` ter-render di kiri atas header PDF).
6. **Proporsi dan kualitas logo terjaga:** Lulus (XLSX menggunakan `1,133,475 x 495,300 EMU` dengan `noChangeAspect="1"`; PDF menggunakan `width: 105px; height: auto;` sesuai rasio asli `1718:754`).
7. **Seluruh informasi laporan tetap tersedia:** Lulus (Periode, Date Basis, Filter Vendor, Filter Status, Waktu Export, dan 12 kolom XLSX / 9 kolom PDF tetap lengkap).
8. **Seluruh angka tetap sama sebelum dan sesudah perubahan:** Lulus (`DPP`, `VAT`, `Payment Amount`, dan `TOTAL PAID` tetap berupa numeric cells `t="n"` dengan nilai yang identik).
9. **Filter aktif tetap berfungsi:** Lulus (mengekspor seluruh data sesuai filter aktif lintas halaman pagination).
10. **Authorization export tetap sama:** Lulus (`Finance` dan `Finance + BOD` = `200 OK`; `BOD` murni, `System Administrator`, `GA HO`, `HRD`, `HR/GA Site`, dan `Employee` = `403 Forbidden`).

---

## 7. KONFIRMASI NON-REGRESSION & GIT STATUS

- **Konfirmasi Business Logic & Authorization:** Tidak ada perubahan sama sekali pada query laporan (`VendorPaymentReportService`), controller (`VendorPaymentReportController`), perhitungan `DPP` / `VAT` / `Payment Amount`, route, permission, policy (`TravelRfpPolicy`), Finance Dashboard, Finance RFP Monitoring, maupun Vendor Credit Limit.
- **Branch Aktif:** `main` (`## main...origin/main`)
- **Tidak ada commit, push, migration, atau instalasi package Composer baru.**
