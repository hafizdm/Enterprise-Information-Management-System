<?php

namespace App\Services\Travel;

use App\Models\Travel\TravelRfp;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use XMLWriter;
use ZipArchive;

class SimpleXlsxExporter
{
    /**
     * Cell style indices defined in buildStylesXml():
     * 0 = Default cell
     * 1 = Report Title (Bold 14pt)
     * 2 = Metadata Label (Bold 10pt)
     * 3 = Table Header (Bold 10pt, light gray fill, thin border, centered)
     * 4 = Text Cell (10pt, thin border)
     * 5 = Centered Text Cell (10pt, thin border, centered)
     * 6 = Rupiah Currency Numeric Cell (10pt, thin border, right-aligned, numFmtId 164)
     * 7 = Date Numeric Cell (10pt, thin border, centered, numFmtId 165 dd/mm/yyyy)
     * 8 = DateTime Numeric Cell (10pt, thin border, centered, numFmtId 166 dd/mm/yyyy hh:mm)
     * 9 = Summary Total Label (Bold 10pt, top/bottom border, light fill)
     * 10 = Summary Total Currency Numeric Cell (Bold 10pt, top/bottom border, light fill, numFmtId 164)
     */
    protected const STYLE_DEFAULT = 0;
    protected const STYLE_TITLE = 1;
    protected const STYLE_META_LABEL = 2;
    protected const STYLE_TABLE_HEADER = 3;
    protected const STYLE_TEXT = 4;
    protected const STYLE_TEXT_CENTER = 5;
    protected const STYLE_CURRENCY = 6;
    protected const STYLE_DATE = 7;
    protected const STYLE_DATETIME = 8;
    protected const STYLE_TOTAL_LABEL = 9;
    protected const STYLE_TOTAL_CURRENCY = 10;

    /**
     * Generate a valid ECMA-376 OpenXML (.xlsx) binary string for the Vendor Payment Report.
     *
     * @param Collection<int, TravelRfp> $rfps
     * @param array<string, mixed> $summary
     * @param array<string, mixed> $meta
     * @return string Raw binary content of the .xlsx ZIP archive
     */
    public function generateVendorPaymentReportXlsx(Collection $rfps, array $summary, array $meta): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'eims_vpr_xlsx_');
        if ($tempFile === false) {
            throw new RuntimeException('Gagal membuat temporary file untuk ekspor XLSX.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            throw new RuntimeException('Gagal menginisialisasi arsip OpenXML XLSX.');
        }

        $logoPath = $this->resolveOfficialLogoPath();
        $hasLogo = $logoPath !== null;

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml($hasLogo));
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($rfps, $summary, $meta, $hasLogo));

        if ($hasLogo && $logoPath !== null) {
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $this->buildWorksheetRelsXml());
            $zip->addFromString('xl/drawings/drawing1.xml', $this->buildDrawingXml());
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $this->buildDrawingRelsXml());
            $logoBinary = file_get_contents($logoPath);
            if ($logoBinary !== false) {
                $zip->addFromString('xl/media/rapid-logo.png', $logoBinary);
            }
        }

        $zip->close();

        $binary = file_get_contents($tempFile);
        @unlink($tempFile);

        if ($binary === false) {
            throw new RuntimeException('Gagal membaca konten file XLSX.');
        }

        return $binary;
    }

    /**
     * Generate a valid ECMA-376 OpenXML (.xlsx) binary string for the Vendor Outstanding Report.
     *
     * @param Collection<int, TravelRfp> $rfps
     * @param Collection<int, array<string, mixed>> $vendorRecap
     * @param array<string, mixed> $summary
     * @param array<string, mixed> $meta
     * @return string Raw binary content of the .xlsx ZIP archive
     */
    public function generateVendorOutstandingReportXlsx(Collection $rfps, Collection $vendorRecap, array $summary, array $meta): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'eims_vor_xlsx_');
        if ($tempFile === false) {
            throw new RuntimeException('Gagal membuat temporary file untuk ekspor XLSX.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            throw new RuntimeException('Gagal menginisialisasi arsip OpenXML XLSX.');
        }

        $logoPath = $this->resolveOfficialLogoPath();
        $hasLogo = $logoPath !== null;

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml($hasLogo));
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml('Vendor Outstanding Report'));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildOutstandingWorksheetXml($rfps, $vendorRecap, $summary, $meta, $hasLogo));

        if ($hasLogo && $logoPath !== null) {
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $this->buildWorksheetRelsXml());
            $zip->addFromString('xl/drawings/drawing1.xml', $this->buildDrawingXml());
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $this->buildDrawingRelsXml());
            $logoBinary = file_get_contents($logoPath);
            if ($logoBinary !== false) {
                $zip->addFromString('xl/media/rapid-logo.png', $logoBinary);
            }
        }

        $zip->close();

        $binary = file_get_contents($tempFile);
        @unlink($tempFile);

        if ($binary === false) {
            throw new RuntimeException('Gagal membaca konten file XLSX.');
        }

        return $binary;
    }

    /**
     * Build xl/worksheets/sheet1.xml for Vendor Outstanding Report.
     *
     * @param Collection<int, TravelRfp> $rfps
     * @param Collection<int, array<string, mixed>> $vendorRecap
     * @param array<string, mixed> $summary
     * @param array<string, mixed> $meta
     * @param bool $hasLogo
     */
    protected function buildOutstandingWorksheetXml(Collection $rfps, Collection $vendorRecap, array $summary, array $meta, bool $hasLogo = false): string
    {
        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8', 'yes');

        $xw->startElement('worksheet');
        $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xw->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        // Proportional column widths (11 columns: A through K)
        $colWidths = [
            1 => 7,   // A: No.
            2 => 26,  // B: RFP Number / Vendor Name
            3 => 16,  // C: RFP Date / Vendor Code
            4 => 18,  // D: RFP Age / Credit Limit
            5 => 28,  // E: Vendor Name / Reserved Credit
            6 => 18,  // F: Vendor Code / Used Credit
            7 => 24,  // G: Invoice Number / Available Credit
            8 => 20,  // H: DPP / Unpaid Count
            9 => 18,  // I: VAT / Total Outstanding
            10 => 24, // J: Total Expenses / Bank Info
            11 => 26, // K: Created By / Oldest Date
        ];

        $xw->startElement('cols');
        foreach ($colWidths as $colIdx => $width) {
            $xw->startElement('col');
            $xw->writeAttribute('min', (string) $colIdx);
            $xw->writeAttribute('max', (string) $colIdx);
            $xw->writeAttribute('width', (string) $width);
            $xw->writeAttribute('customWidth', '1');
            $xw->endElement();
        }
        $xw->endElement(); // cols

        $xw->startElement('sheetData');

        $rowNum = 1;
        $titleCol = $hasLogo ? 'C' : 'A';

        // Row 1: Report Title
        $this->startRow($xw, $rowNum++, 24);
        $this->writeStringCell($xw, $titleCol, $rowNum - 1, 'VENDOR OUTSTANDING REPORT', self::STYLE_TITLE);
        $xw->endElement();

        // Row 2: Subtitle
        $this->startRow($xw, $rowNum++, 20);
        $this->writeStringCell($xw, $titleCol, $rowNum - 1, 'EIMS Travel Management – PT Rapid Infrastruktur Indonesia', self::STYLE_DEFAULT);
        $xw->endElement();

        // Row 3: Blank spacer
        $rowNum++;

        // Metadata Rows (Rows 4..8)
        $metaRows = [
            ['Periode Tanggal RFP', (string) ($meta['period_display'] ?? 'Semua Periode')],
            ['Aging Bucket', (string) ($meta['aging_bucket_label'] ?? 'Semua Bucket')],
            ['Filter Vendor', (string) ($meta['vendor_display'] ?? 'Semua Vendor')],
            ['Pencarian', !empty($meta['search_query']) ? (string) $meta['search_query'] : 'Tidak ada'],
            ['Waktu Export', (string) ($meta['exported_at'] ?? now()->format('d/m/Y H:i:s'))],
        ];

        foreach ($metaRows as [$label, $val]) {
            $this->startRow($xw, $rowNum++);
            $this->writeStringCell($xw, 'A', $rowNum - 1, $label, self::STYLE_META_LABEL);
            $this->writeStringCell($xw, 'C', $rowNum - 1, $val, self::STYLE_DEFAULT);
            $xw->endElement();
        }

        // Blank spacer
        $rowNum++;

        // Section 1 Header: Ringkasan Metrik
        $this->startRow($xw, $rowNum++, 20);
        $this->writeStringCell($xw, 'A', $rowNum - 1, 'RINGKASAN METRIK OUTSTANDING', self::STYLE_META_LABEL);
        $xw->endElement();

        // Metric Card Rows (A: Label, C: Value)
        $metrics = [
            ['Total Outstanding Payables (DPP + PPN)', (float) ($summary['total_outstanding_amount'] ?? 0.0), self::STYLE_CURRENCY],
            ['Total Unpaid RFPs', (int) ($summary['total_unpaid_rfp'] ?? 0), self::STYLE_TEXT_CENTER],
            ['Total Outstanding DPP', (float) ($summary['total_outstanding_dpp'] ?? 0.0), self::STYLE_CURRENCY],
            ['Total Outstanding VAT', (float) ($summary['total_outstanding_vat'] ?? 0.0), self::STYLE_CURRENCY],
        ];

        foreach ($metrics as [$mLabel, $mVal, $mStyle]) {
            $this->startRow($xw, $rowNum++);
            $this->writeStringCell($xw, 'A', $rowNum - 1, $mLabel, self::STYLE_DEFAULT);
            if ($mStyle === self::STYLE_CURRENCY) {
                $this->writeNumericCell($xw, 'C', $rowNum - 1, (float) $mVal, self::STYLE_CURRENCY);
            } else {
                $this->writeNumericCell($xw, 'C', $rowNum - 1, (int) $mVal, self::STYLE_TEXT_CENTER);
            }
            $xw->endElement();
        }

        // Blank spacer
        $rowNum++;

        // Section 2: Rekapitulasi per Vendor
        $this->startRow($xw, $rowNum++, 20);
        $this->writeStringCell($xw, 'A', $rowNum - 1, 'REKAPITULASI OUTSTANDING PER VENDOR (' . $vendorRecap->count() . ' VENDOR)', self::STYLE_TITLE);
        $xw->endElement();

        $recapHeaders = [
            'A' => 'No.',
            'B' => 'Vendor Name',
            'C' => 'Vendor Code',
            'D' => 'Credit Limit',
            'E' => 'Reserved Credit',
            'F' => 'Used Credit (DPP)',
            'G' => 'Available Credit',
            'H' => 'Unpaid RFP',
            'I' => 'Total Outstanding',
            'J' => 'Rekening Bank',
            'K' => 'RFP Date Tertua',
        ];

        $this->startRow($xw, $rowNum++, 20);
        foreach ($recapHeaders as $colLetter => $headerText) {
            $this->writeStringCell($xw, $colLetter, $rowNum - 1, $headerText, self::STYLE_TABLE_HEADER);
        }
        $xw->endElement();

        if ($vendorRecap->isEmpty()) {
            $this->startRow($xw, $rowNum++);
            $this->writeStringCell($xw, 'A', $rowNum - 1, 'Tidak ada data vendor dengan tagihan outstanding.', self::STYLE_TEXT);
            $xw->endElement();
        } else {
            foreach ($vendorRecap->values() as $vIdx => $rec) {
                $currentRow = $rowNum++;
                $this->startRow($xw, $currentRow, 18);

                $this->writeNumericCell($xw, 'A', $currentRow, $vIdx + 1, self::STYLE_TEXT_CENTER);
                $this->writeStringCell($xw, 'B', $currentRow, (string) ($rec['vendor_name'] ?? '-'), self::STYLE_TEXT);
                $this->writeStringCell($xw, 'C', $currentRow, (string) ($rec['vendor_code'] ?? '-'), self::STYLE_TEXT_CENTER);
                $this->writeNumericCell($xw, 'D', $currentRow, (float) ($rec['credit_limit'] ?? 0.0), self::STYLE_CURRENCY);
                $this->writeNumericCell($xw, 'E', $currentRow, (float) ($rec['reserved_credit'] ?? 0.0), self::STYLE_CURRENCY);
                $this->writeNumericCell($xw, 'F', $currentRow, (float) ($rec['used_credit'] ?? 0.0), self::STYLE_CURRENCY);
                $this->writeNumericCell($xw, 'G', $currentRow, (float) ($rec['available_credit'] ?? 0.0), self::STYLE_CURRENCY);
                $this->writeNumericCell($xw, 'H', $currentRow, (int) ($rec['unpaid_rfp_count'] ?? 0), self::STYLE_TEXT_CENTER);
                $this->writeNumericCell($xw, 'I', $currentRow, (float) ($rec['total_outstanding'] ?? 0.0), self::STYLE_CURRENCY);

                $bankInfo = !empty($rec['bank_name'])
                    ? "{$rec['bank_name']} - {$rec['bank_account_number']} ({$rec['bank_account_holder']})"
                    : '-';
                $this->writeStringCell($xw, 'J', $currentRow, $bankInfo, self::STYLE_TEXT);

                $oldestInfo = !empty($rec['oldest_rfp_date'])
                    ? Carbon::parse($rec['oldest_rfp_date'])->format('d/m/Y') . " ({$rec['oldest_age_days']} hari - {$rec['oldest_aging_bucket_label']})"
                    : '-';
                $this->writeStringCell($xw, 'K', $currentRow, $oldestInfo, self::STYLE_TEXT);

                $xw->endElement();
            }
        }

        // Blank spacer
        $rowNum++;

        // Section 3: Rincian Tagihan RFP Unpaid
        $this->startRow($xw, $rowNum++, 20);
        $this->writeStringCell($xw, 'A', $rowNum - 1, 'RINCIAN TAGIHAN RFP UNPAID (' . $rfps->count() . ' DOKUMEN)', self::STYLE_TITLE);
        $xw->endElement();

        $rfpHeaders = [
            'A' => 'No.',
            'B' => 'RFP Number',
            'C' => 'RFP Date',
            'D' => 'RFP Age',
            'E' => 'Vendor Name',
            'F' => 'Vendor Code',
            'G' => 'Invoice Number',
            'H' => 'DPP',
            'I' => 'VAT',
            'J' => 'Total Expenses',
            'K' => 'Created By',
        ];

        $this->startRow($xw, $rowNum++, 20);
        foreach ($rfpHeaders as $colLetter => $headerText) {
            $this->writeStringCell($xw, $colLetter, $rowNum - 1, $headerText, self::STYLE_TABLE_HEADER);
        }
        $xw->endElement();

        if ($rfps->isEmpty()) {
            $this->startRow($xw, $rowNum++);
            $this->writeStringCell($xw, 'A', $rowNum - 1, 'Tidak ada data tagihan RFP unpaid yang sesuai filter.', self::STYLE_TEXT);
            $xw->endElement();
        } else {
            foreach ($rfps->values() as $idx => $rfp) {
                $currentRow = $rowNum++;
                $this->startRow($xw, $currentRow, 18);

                // 1. No.
                $this->writeNumericCell($xw, 'A', $currentRow, $idx + 1, self::STYLE_TEXT_CENTER);

                // 2. RFP Number
                $this->writeStringCell($xw, 'B', $currentRow, (string) $rfp->rfp_number, self::STYLE_TEXT);

                // 3. RFP Date
                if ($rfp->rfp_date) {
                    $this->writeDateCell($xw, 'C', $currentRow, $rfp->rfp_date, false, self::STYLE_DATE);
                } else {
                    $this->writeStringCell($xw, 'C', $currentRow, '-', self::STYLE_TEXT_CENTER);
                }

                // 4. RFP Age
                $ageText = "{$rfp->age_days} hari ({$rfp->aging_bucket_label})";
                $this->writeStringCell($xw, 'D', $currentRow, $ageText, self::STYLE_TEXT_CENTER);

                // 5. Vendor Name
                $this->writeStringCell($xw, 'E', $currentRow, (string) ($rfp->vendor->name ?? '-'), self::STYLE_TEXT);

                // 6. Vendor Code
                $this->writeStringCell($xw, 'F', $currentRow, (string) ($rfp->vendor->code ?? '-'), self::STYLE_TEXT_CENTER);

                // 7. Invoice Number
                $this->writeStringCell($xw, 'G', $currentRow, (string) $rfp->invoice_number, self::STYLE_TEXT);

                // 8. DPP (Numeric)
                $this->writeNumericCell($xw, 'H', $currentRow, (float) $rfp->total_dpp, self::STYLE_CURRENCY);

                // 9. VAT (Numeric)
                $this->writeNumericCell($xw, 'I', $currentRow, (float) $rfp->vat_amount, self::STYLE_CURRENCY);

                // 10. Total Expenses (Numeric)
                $this->writeNumericCell($xw, 'J', $currentRow, (float) $rfp->total_expenses, self::STYLE_CURRENCY);

                // 11. Created By
                $creatorName = $rfp->creator?->employee?->full_name
                    ?: ($rfp->creator?->full_name
                    ?: ($rfp->creator?->username ?? 'GA HO'));
                $this->writeStringCell($xw, 'K', $currentRow, (string) $creatorName, self::STYLE_TEXT);

                $xw->endElement();
            }

            // Summary Total Row at bottom of Detailed RFPs Table
            $rowNum++;
            $totalRow = $rowNum++;
            $this->startRow($xw, $totalRow, 20);
            $this->writeStringCell(
                $xw,
                'G',
                $totalRow,
                'TOTAL OUTSTANDING (' . (int) ($summary['total_unpaid_rfp'] ?? 0) . ' RFP)',
                self::STYLE_TOTAL_LABEL
            );
            $this->writeNumericCell($xw, 'H', $totalRow, (float) ($summary['total_outstanding_dpp'] ?? 0.0), self::STYLE_TOTAL_CURRENCY);
            $this->writeNumericCell($xw, 'I', $totalRow, (float) ($summary['total_outstanding_vat'] ?? 0.0), self::STYLE_TOTAL_CURRENCY);
            $this->writeNumericCell($xw, 'J', $totalRow, (float) ($summary['total_outstanding_amount'] ?? 0.0), self::STYLE_TOTAL_CURRENCY);
            $xw->endElement();
        }

        $xw->endElement(); // sheetData

        if ($hasLogo) {
            $xw->startElement('drawing');
            $xw->writeAttribute('r:id', 'rId1');
            $xw->endElement();
        }

        $xw->endElement(); // worksheet
        $xw->endDocument();

        return $xw->outputMemory();
    }

    /**
     * Build xl/worksheets/sheet1.xml using XMLWriter for clean UTF-8 OpenXML compliance.
     *
     * @param Collection<int, TravelRfp> $rfps
     * @param array<string, mixed> $summary
     * @param array<string, mixed> $meta
     * @param bool $hasLogo
     */
    protected function buildWorksheetXml(Collection $rfps, array $summary, array $meta, bool $hasLogo = false): string
    {
        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8', 'yes');

        $xw->startElement('worksheet');
        $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xw->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        // Proportional column widths (12 columns: A through L)
        $colWidths = [
            1 => 7,   // A: No.
            2 => 20,  // B: Payment Date
            3 => 15,  // C: RFP Date
            4 => 32,  // D: Vendor Name
            5 => 16,  // E: Vendor Code
            6 => 22,  // F: RFP Number
            7 => 22,  // G: Invoice Number
            8 => 20,  // H: DPP
            9 => 18,  // I: VAT
            10 => 22, // J: Payment Amount
            11 => 16, // K: Payment Status
            12 => 26, // L: Confirmed By
        ];

        $xw->startElement('cols');
        foreach ($colWidths as $colIdx => $width) {
            $xw->startElement('col');
            $xw->writeAttribute('min', (string) $colIdx);
            $xw->writeAttribute('max', (string) $colIdx);
            $xw->writeAttribute('width', (string) $width);
            $xw->writeAttribute('customWidth', '1');
            $xw->endElement();
        }
        $xw->endElement(); // cols

        $xw->startElement('sheetData');

        $rowNum = 1;
        $titleCol = $hasLogo ? 'C' : 'A';

        // Row 1: Report Title (placed in column C alongside the RAPID logo on the top-left A1:B2)
        $this->startRow($xw, $rowNum++, 24);
        $this->writeStringCell($xw, $titleCol, $rowNum - 1, 'VENDOR PAYMENT REPORT', self::STYLE_TITLE);
        $xw->endElement();

        // Row 2: Subtitle
        $this->startRow($xw, $rowNum++, 20);
        $this->writeStringCell($xw, $titleCol, $rowNum - 1, 'EIMS Travel Management – PT Rapid Infrastruktur Indonesia', self::STYLE_DEFAULT);
        $xw->endElement();

        // Row 3: Blank spacer
        $rowNum++;

        // Metadata Rows (Rows 4..8)
        $metaRows = [
            ['Periode Laporan', (string) ($meta['period_display'] ?? 'Semua Periode')],
            ['Date Basis', (string) ($meta['date_basis_label'] ?? 'Payment Date (paid_at)')],
            ['Filter Vendor', (string) ($meta['vendor_display'] ?? 'Semua Vendor')],
            ['Filter Status', strtoupper((string) ($meta['status_display'] ?? 'PAID'))],
            ['Waktu Export', (string) ($meta['exported_at'] ?? now()->format('d/m/Y H:i:s'))],
        ];

        foreach ($metaRows as [$label, $val]) {
            $this->startRow($xw, $rowNum++);
            $this->writeStringCell($xw, 'A', $rowNum - 1, $label, self::STYLE_META_LABEL);
            $this->writeStringCell($xw, 'C', $rowNum - 1, $val, self::STYLE_DEFAULT);
            $xw->endElement();
        }

        // Row 9: Blank spacer
        $rowNum++;

        // Row 10: Table Headers (12 Columns)
        $headers = [
            'A' => 'No.',
            'B' => 'Payment Date',
            'C' => 'RFP Date',
            'D' => 'Vendor Name',
            'E' => 'Vendor Code',
            'F' => 'RFP Number',
            'G' => 'Invoice Number',
            'H' => 'DPP',
            'I' => 'VAT',
            'J' => 'Payment Amount',
            'K' => 'Payment Status',
            'L' => 'Confirmed By',
        ];

        $this->startRow($xw, $rowNum++, 20);
        foreach ($headers as $colLetter => $headerText) {
            $this->writeStringCell($xw, $colLetter, $rowNum - 1, $headerText, self::STYLE_TABLE_HEADER);
        }
        $xw->endElement();

        // Data Rows
        if ($rfps->isEmpty()) {
            $this->startRow($xw, $rowNum++);
            $this->writeStringCell($xw, 'A', $rowNum - 1, 'Tidak ada data pembayaran vendor yang sesuai dengan filter.', self::STYLE_TEXT);
            $xw->endElement();
        } else {
            foreach ($rfps->values() as $idx => $rfp) {
                $currentRow = $rowNum++;
                $this->startRow($xw, $currentRow, 18);

                $isPaid = ($rfp->status === 'paid');

                // 1. No. (Numeric)
                $this->writeNumericCell($xw, 'A', $currentRow, $idx + 1, self::STYLE_TEXT_CENTER);

                // 2. Payment Date (paid_at -> Excel serial date-time only when status === 'paid' && paid_at !== null)
                if ($isPaid && $rfp->paid_at) {
                    $this->writeDateCell($xw, 'B', $currentRow, $rfp->paid_at, true, self::STYLE_DATETIME);
                } elseif ($isPaid && !$rfp->paid_at) {
                    $this->writeStringCell($xw, 'B', $currentRow, 'Data tidak tersedia', self::STYLE_TEXT_CENTER);
                } else {
                    $this->writeStringCell($xw, 'B', $currentRow, '-', self::STYLE_TEXT_CENTER);
                }

                // 3. RFP Date (rfp_date -> Excel serial date)
                if ($rfp->rfp_date) {
                    $this->writeDateCell($xw, 'C', $currentRow, $rfp->rfp_date, false, self::STYLE_DATE);
                } else {
                    $this->writeStringCell($xw, 'C', $currentRow, '-', self::STYLE_TEXT_CENTER);
                }

                // 4. Vendor Name
                $this->writeStringCell($xw, 'D', $currentRow, (string) ($rfp->vendor->name ?? '-'), self::STYLE_TEXT);

                // 5. Vendor Code
                $this->writeStringCell($xw, 'E', $currentRow, (string) ($rfp->vendor->code ?? '-'), self::STYLE_TEXT_CENTER);

                // 6. RFP Number
                $this->writeStringCell($xw, 'F', $currentRow, (string) $rfp->rfp_number, self::STYLE_TEXT);

                // 7. Invoice Number
                $this->writeStringCell($xw, 'G', $currentRow, (string) $rfp->invoice_number, self::STYLE_TEXT);

                // 8. DPP (Numeric cell)
                $this->writeNumericCell($xw, 'H', $currentRow, (float) $rfp->total_dpp, self::STYLE_CURRENCY);

                // 9. VAT (Numeric cell)
                $this->writeNumericCell($xw, 'I', $currentRow, (float) $rfp->vat_amount, self::STYLE_CURRENCY);

                // 10. Payment Amount (Numeric cell from total_expenses)
                $this->writeNumericCell($xw, 'J', $currentRow, (float) $rfp->total_expenses, self::STYLE_CURRENCY);

                // 11. Payment Status
                $this->writeStringCell($xw, 'K', $currentRow, strtoupper((string) $rfp->status), self::STYLE_TEXT_CENTER);

                // 12. Confirmed By (Only for PAID RFPs)
                if ($isPaid) {
                    $confirmedBy = $rfp->paidBy?->employee?->full_name
                        ?: ($rfp->paidBy?->full_name
                        ?: ($rfp->paidBy?->username ?? 'Finance'));
                    $this->writeStringCell($xw, 'L', $currentRow, (string) $confirmedBy, self::STYLE_TEXT);
                } else {
                    $this->writeStringCell($xw, 'L', $currentRow, '-', self::STYLE_TEXT_CENTER);
                }

                $xw->endElement(); // row
            }
        }

        // Summary Row for PAID Totals
        $rowNum++;
        $totalRow = $rowNum++;
        $this->startRow($xw, $totalRow, 20);
        $this->writeStringCell(
            $xw,
            'G',
            $totalRow,
            'TOTAL PAID (' . (int) ($summary['total_paid_rfp'] ?? 0) . ' RFP)',
            self::STYLE_TOTAL_LABEL
        );
        $this->writeNumericCell($xw, 'H', $totalRow, (float) ($summary['total_dpp_paid'] ?? 0.0), self::STYLE_TOTAL_CURRENCY);
        $this->writeNumericCell($xw, 'I', $totalRow, (float) ($summary['total_vat_paid'] ?? 0.0), self::STYLE_TOTAL_CURRENCY);
        $this->writeNumericCell($xw, 'J', $totalRow, (float) ($summary['total_payment'] ?? 0.0), self::STYLE_TOTAL_CURRENCY);
        $xw->endElement();

        $xw->endElement(); // sheetData

        if ($hasLogo) {
            $xw->startElement('drawing');
            $xw->writeAttribute('r:id', 'rId1');
            $xw->endElement();
        }

        $xw->endElement(); // worksheet
        $xw->endDocument();

        return $xw->outputMemory();
    }

    /**
     * Resolve the official RAPID logo from public/images/company-logo.png (configured in config/company.php).
     */
    protected function resolveOfficialLogoPath(): ?string
    {
        $relativePath = (string) config('company.logo_path', 'images/company-logo.png');
        $fullPath = public_path($relativePath);

        if (is_file($fullPath) && is_readable($fullPath)) {
            return $fullPath;
        }

        return null;
    }

    protected function startRow(XMLWriter $xw, int $rowNum, ?int $height = null): void
    {
        $xw->startElement('row');
        $xw->writeAttribute('r', (string) $rowNum);
        if ($height !== null) {
            $xw->writeAttribute('ht', (string) $height);
            $xw->writeAttribute('customHeight', '1');
        }
    }

    protected function writeStringCell(XMLWriter $xw, string $col, int $row, string $value, int $styleIdx): void
    {
        $xw->startElement('c');
        $xw->writeAttribute('r', "{$col}{$row}");
        $xw->writeAttribute('t', 'inlineStr');
        $xw->writeAttribute('s', (string) $styleIdx);
        $xw->startElement('is');
        $xw->startElement('t');
        if (preg_match('/^\s|\s$/', $value)) {
            $xw->writeAttribute('xml:space', 'preserve');
        }
        $xw->text($value);
        $xw->endElement(); // t
        $xw->endElement(); // is
        $xw->endElement(); // c
    }

    protected function writeNumericCell(XMLWriter $xw, string $col, int $row, int|float $value, int $styleIdx): void
    {
        $xw->startElement('c');
        $xw->writeAttribute('r', "{$col}{$row}");
        $xw->writeAttribute('t', 'n');
        $xw->writeAttribute('s', (string) $styleIdx);
        $xw->writeElement('v', is_int($value) ? (string) $value : number_format((float) $value, 2, '.', ''));
        $xw->endElement(); // c
    }

    /**
     * Write an Excel OA serial date/datetime numeric cell along with ISO text fallback in standard numeric serial format.
     * Excel 1900 date system serial number: 25569 = 1970-01-01 00:00:00 UTC.
     */
    protected function writeDateCell(XMLWriter $xw, string $col, int $row, Carbon $date, bool $includeTime, int $styleIdx): void
    {
        $utcCarbon = $includeTime
            ? Carbon::create($date->year, $date->month, $date->day, $date->hour, $date->minute, $date->second, 'UTC')
            : Carbon::create($date->year, $date->month, $date->day, 0, 0, 0, 'UTC');

        $excelSerial = ($utcCarbon->timestamp / 86400) + 25569;

        $xw->startElement('c');
        $xw->writeAttribute('r', "{$col}{$row}");
        $xw->writeAttribute('t', 'n');
        $xw->writeAttribute('s', (string) $styleIdx);
        $xw->writeElement('v', number_format($excelSerial, $includeTime ? 8 : 0, '.', ''));
        $xw->endElement(); // c
    }

    protected function buildContentTypesXml(bool $hasLogo = false): string
    {
        $pngDefault = $hasLogo
            ? "\n    <Default Extension=\"png\" ContentType=\"image/png\"/>"
            : '';
        $drawingOverride = $hasLogo
            ? "\n    <Override PartName=\"/xl/drawings/drawing1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.drawing+xml\"/>"
            : '';

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>{$pngDefault}
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>{$drawingOverride}
</Types>
XML;
    }

    protected function buildWorksheetRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>
</Relationships>
XML;
    }

    /**
     * Build xl/drawings/drawing1.xml with oneCellAnchor at top-left (col=0, row=0)
     * preserving the exact aspect ratio of public/images/company-logo.png (1718 x 754 px -> 2.2785:1).
     * Width = 119px (1,133,475 EMU), Height = 52px (495,300 EMU).
     */
    protected function buildDrawingXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"
          xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"
          xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <xdr:oneCellAnchor>
        <xdr:from>
            <xdr:col>0</xdr:col>
            <xdr:colOff>38100</xdr:colOff>
            <xdr:row>0</xdr:row>
            <xdr:rowOff>28575</xdr:rowOff>
        </xdr:from>
        <xdr:ext cx="1133475" cy="495300"/>
        <xdr:pic>
            <xdr:nvPicPr>
                <xdr:cNvPr id="1" name="RAPID Official Logo" descr="PT Rapid Infrastruktur Indonesia"/>
                <xdr:cNvPicPr>
                    <a:picLocks noChangeAspect="1"/>
                </xdr:cNvPicPr>
            </xdr:nvPicPr>
            <xdr:blipFill>
                <a:blip r:embed="rId1"/>
                <a:stretch>
                    <a:fillRect/>
                </a:stretch>
            </xdr:blipFill>
            <xdr:spPr>
                <a:xfrm>
                    <a:off x="0" y="0"/>
                    <a:ext cx="1133475" cy="495300"/>
                </a:xfrm>
                <a:prstGeom prst="rect">
                    <a:avLst/>
                </a:prstGeom>
            </xdr:spPr>
        </xdr:pic>
        <xdr:clientData/>
    </xdr:oneCellAnchor>
</xdr:wsDr>
XML;
    }

    protected function buildDrawingRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/rapid-logo.png"/>
</Relationships>
XML;
    }

    protected function buildRootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    protected function buildWorkbookXml(string $sheetName = 'Vendor Payment Report'): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="{$sheetName}" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>
XML;
    }

    protected function buildWorkbookRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    protected function buildStylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <numFmts count="3">
        <numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>
        <numFmt numFmtId="165" formatCode="dd/mm/yyyy"/>
        <numFmt numFmtId="166" formatCode="dd/mm/yyyy\ hh:mm"/>
    </numFmts>
    <fonts count="4">
        <font>
            <sz val="10"/>
            <color rgb="FF111827"/>
            <name val="Calibri"/>
        </font>
        <font>
            <b/>
            <sz val="14"/>
            <color rgb="FF111827"/>
            <name val="Calibri"/>
        </font>
        <font>
            <b/>
            <sz val="10"/>
            <color rgb="FF111827"/>
            <name val="Calibri"/>
        </font>
        <font>
            <b/>
            <sz val="10"/>
            <color rgb="FF1E3A8A"/>
            <name val="Calibri"/>
        </font>
    </fonts>
    <fills count="4">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill>
            <patternFill patternType="solid">
                <fgColor rgb="FFF3F4F6"/>
                <bgColor indexed="64"/>
            </patternFill>
        </fill>
        <fill>
            <patternFill patternType="solid">
                <fgColor rgb="FFEFF6FF"/>
                <bgColor indexed="64"/>
            </patternFill>
        </fill>
    </fills>
    <borders count="3">
        <border>
            <left/><right/><top/><bottom/><diagonal/>
        </border>
        <border>
            <left style="thin"><color rgb="FFD1D5DB"/></left>
            <right style="thin"><color rgb="FFD1D5DB"/></right>
            <top style="thin"><color rgb="FFD1D5DB"/></top>
            <bottom style="thin"><color rgb="FFD1D5DB"/></bottom>
            <diagonal/>
        </border>
        <border>
            <left style="thin"><color rgb="FF93C5FD"/></left>
            <right style="thin"><color rgb="FF93C5FD"/></right>
            <top style="medium"><color rgb="FF2563EB"/></top>
            <bottom style="double"><color rgb="FF2563EB"/></bottom>
            <diagonal/>
        </border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="11">
        <!-- 0: Default -->
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <!-- 1: Title -->
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
        <!-- 2: Meta Label -->
        <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>
        <!-- 3: Table Header -->
        <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
            <alignment horizontal="center" vertical="center"/>
        </xf>
        <!-- 4: Text Cell -->
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
            <alignment vertical="center"/>
        </xf>
        <!-- 5: Centered Text Cell -->
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
            <alignment horizontal="center" vertical="center"/>
        </xf>
        <!-- 6: Rupiah Currency Numeric Cell -->
        <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
            <alignment horizontal="right" vertical="center"/>
        </xf>
        <!-- 7: Date Numeric Cell -->
        <xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
            <alignment horizontal="center" vertical="center"/>
        </xf>
        <!-- 8: DateTime Numeric Cell -->
        <xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
            <alignment horizontal="center" vertical="center"/>
        </xf>
        <!-- 9: Summary Total Label -->
        <xf numFmtId="0" fontId="3" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
            <alignment horizontal="right" vertical="center"/>
        </xf>
        <!-- 10: Summary Total Currency Numeric Cell -->
        <xf numFmtId="164" fontId="3" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
            <alignment horizontal="right" vertical="center"/>
        </xf>
    </cellXfs>
</styleSheet>
XML;
    }
}
