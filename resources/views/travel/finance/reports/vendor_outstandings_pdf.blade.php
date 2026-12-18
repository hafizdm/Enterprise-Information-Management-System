<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Vendor Outstanding Report — EIMS</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 10mm 15mm 10mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 8pt;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .report-header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header-brand-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-brand-table td {
            vertical-align: middle;
            padding: 0;
        }
        .header-logo-cell {
            width: 110px;
            padding-right: 12px !important;
        }
        .rapid-logo-img {
            width: 100px;
            height: auto;
            display: block;
        }
        .report-title {
            font-size: 13pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0 0 2px 0;
        }
        .report-subtitle {
            font-size: 8pt;
            color: #4b5563;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 8pt;
        }
        .meta-table td {
            padding: 2px 4px 2px 0;
            vertical-align: top;
        }
        .meta-label {
            font-weight: bold;
            color: #374151;
            width: 120px;
        }
        .summary-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .summary-box td {
            padding: 5px 8px;
            border-right: 1px solid #e2e8f0;
            width: 25%;
        }
        .summary-box td:last-child {
            border-right: none;
        }
        .summary-label {
            font-size: 7pt;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            display: block;
            margin-bottom: 2px;
        }
        .summary-val {
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
        }
        .summary-val-outstanding {
            color: #b91c1c;
        }
        .section-header {
            font-size: 9pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 10px 0 4px 0;
            padding-bottom: 2px;
            border-bottom: 1px solid #93c5fd;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.5pt;
            margin-bottom: 10px;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tfoot {
            display: table-row-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
        }
        table.data-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
            border: 1px solid #cbd5e1;
            padding: 4px 4px;
            text-align: left;
        }
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 3px 4px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }
        .fw-bold {
            font-weight: bold;
        }
        .vendor-name {
            font-weight: bold;
            color: #111827;
        }
        .vendor-code {
            font-size: 7pt;
            color: #6b7280;
            margin-top: 1px;
        }
        .sub-text {
            font-size: 6.8pt;
            color: #6b7280;
            margin-top: 1px;
        }
        .badge {
            display: inline-block;
            padding: 1px 4px;
            font-size: 6.8pt;
            font-weight: bold;
            border-radius: 2px;
            text-transform: uppercase;
        }
        .badge-0_30 {
            background-color: #dcfce7;
            color: #166534;
        }
        .badge-31_60 {
            background-color: #fef9c3;
            color: #854d0e;
        }
        .badge-61_90 {
            background-color: #ffedd5;
            color: #9a3412;
        }
        .badge-over_90 {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .total-row td {
            background-color: #eff6ff;
            font-weight: bold;
            border-top: 2px solid #1d4ed8;
            color: #1e3a8a;
        }
        .footer-note {
            margin-top: 6px;
            font-size: 7pt;
            color: #6b7280;
        }
    </style>
</head>
<body>
    @php
        $logoRelativePath = config('company.logo_path', 'images/company-logo.png');
        $logoFullPath = public_path($logoRelativePath);
        $logoBase64Uri = null;
        if (is_file($logoFullPath) && is_readable($logoFullPath)) {
            $logoBytes = file_get_contents($logoFullPath);
            if ($logoBytes !== false) {
                $logoBase64Uri = 'data:image/png;base64,' . base64_encode($logoBytes);
            }
        }

        $agingBadgeClass = function (string $bucket) {
            return match ($bucket) {
                '0_30' => 'badge-0_30',
                '31_60' => 'badge-31_60',
                '61_90' => 'badge-61_90',
                default => 'badge-over_90',
            };
        };
    @endphp

    <div class="report-header">
        <table class="header-brand-table">
            <tr>
                @if($logoBase64Uri)
                    <td class="header-logo-cell">
                        <img src="{{ $logoBase64Uri }}" alt="RAPID Logo" class="rapid-logo-img">
                    </td>
                @endif
                <td>
                    <div class="report-title">VENDOR OUTSTANDING REPORT</div>
                    <div class="report-subtitle">EIMS Travel Management &mdash; {{ config('company.name', 'PT Rapid Infrastruktur Indonesia') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode Tanggal RFP</td>
            <td>: {{ $meta['period_display'] ?? 'Semua Periode' }}</td>
            <td class="meta-label">Filter Vendor</td>
            <td>: {{ $meta['vendor_display'] ?? 'Semua Vendor' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Aging Bucket</td>
            <td>: {{ $meta['aging_bucket_label'] ?? 'Semua Bucket' }}</td>
            <td class="meta-label">Pencarian</td>
            <td>: {{ !empty($meta['search_query']) ? $meta['search_query'] : 'Tidak ada' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Waktu Export</td>
            <td>: {{ $meta['exported_at'] ?? now()->format('d/m/Y H:i:s') }}</td>
            <td class="meta-label">Jumlah Data</td>
            <td>: {{ $rfps->count() }} RFP (Status: UNPAID)</td>
        </tr>
    </table>

    <!-- Ringkasan Outstanding Payables -->
    <table class="summary-box">
        <tr>
            <td>
                <span class="summary-label">Total Outstanding Payables</span>
                <span class="summary-val summary-val-outstanding">Rp {{ number_format($summary['total_outstanding_amount'] ?? 0, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Total Unpaid RFPs</span>
                <span class="summary-val">{{ number_format($summary['total_unpaid_rfp'] ?? 0, 0, ',', '.') }} Dokumen</span>
            </td>
            <td>
                <span class="summary-label">Total Outstanding DPP</span>
                <span class="summary-val">Rp {{ number_format($summary['total_outstanding_dpp'] ?? 0, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Total Outstanding VAT</span>
                <span class="summary-val">Rp {{ number_format($summary['total_outstanding_vat'] ?? 0, 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <!-- Bagian 1: Rekapitulasi per Vendor -->
    <div class="section-header">
        REKAPITULASI OUTSTANDING PER VENDOR ({{ $vendorRecap->count() }} VENDOR)
    </div>
    <table class="data-table">
        <colgroup>
            <col style="width: 3%;">
            <col style="width: 15%;">
            <col style="width: 10%;">
            <col style="width: 9%;">
            <col style="width: 9%;">
            <col style="width: 9%;">
            <col style="width: 6%;">
            <col style="width: 11%;">
            <col style="width: 15%;">
            <col style="width: 13%;">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center">No.</th>
                <th>Vendor</th>
                <th class="text-right">Credit Limit</th>
                <th class="text-right">Reserved Credit</th>
                <th class="text-right">Used Credit</th>
                <th class="text-right">Available</th>
                <th class="text-center">Unpaid</th>
                <th class="text-right">Total Outstanding</th>
                <th>Rekening Bank</th>
                <th>RFP Tertua & Umur</th>
            </tr>
        </thead>
        <tbody>
            @forelse($vendorRecap as $vIdx => $rec)
                <tr>
                    <td class="text-center">{{ $vIdx + 1 }}</td>
                    <td>
                        <div class="vendor-name">{{ $rec['vendor_name'] ?? '-' }}</div>
                        <div class="vendor-code">{{ $rec['vendor_code'] ?? '-' }}</div>
                    </td>
                    <td class="text-right">
                        @if($rec['has_credit_limit'])
                            Rp {{ number_format($rec['credit_limit'], 0, ',', '.') }}
                        @else
                            <span class="sub-text">Tanpa Limit</span>
                        @endif
                    </td>
                    <td class="text-right">
                        @if($rec['has_credit_limit'])
                            Rp {{ number_format($rec['reserved_credit'], 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-right">
                        @if($rec['has_credit_limit'])
                            Rp {{ number_format($rec['used_credit'], 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-right">
                        @if($rec['has_credit_limit'])
                            Rp {{ number_format($rec['available_credit'], 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center fw-bold">{{ $rec['unpaid_rfp_count'] }}</td>
                    <td class="text-right fw-bold" style="color: #b91c1c;">
                        Rp {{ number_format($rec['total_outstanding'], 0, ',', '.') }}
                    </td>
                    <td>
                        @if(!empty($rec['bank_name']))
                            <div class="fw-bold">{{ $rec['bank_name'] }}</div>
                            <div class="sub-text">{{ $rec['bank_account_number'] }} ({{ $rec['bank_account_holder'] }})</div>
                        @else
                            <span class="sub-text">-</span>
                        @endif
                    </td>
                    <td>
                        @if(!empty($rec['oldest_rfp_date']))
                            <div>{{ \Carbon\Carbon::parse($rec['oldest_rfp_date'])->format('d/m/Y') }}</div>
                            <span class="badge {{ $agingBadgeClass($rec['oldest_aging_bucket']) }} mt-1">
                                {{ $rec['oldest_age_days'] }} hr ({{ $rec['oldest_aging_bucket_label'] }})
                            </span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 10px;">
                        Tidak ada data rekapitulasi vendor.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Bagian 2: Rincian Tagihan RFP Unpaid -->
    <div class="section-header">
        RINCIAN TAGIHAN RFP UNPAID ({{ $rfps->count() }} DOKUMEN)
    </div>
    <table class="data-table">
        <colgroup>
            <col style="width: 4%;">
            <col style="width: 14%;">
            <col style="width: 12%;">
            <col style="width: 16%;">
            <col style="width: 12%;">
            <col style="width: 10%;">
            <col style="width: 9%;">
            <col style="width: 12%;">
            <col style="width: 11%;">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center">No.</th>
                <th>RFP Number</th>
                <th>RFP Age</th>
                <th>Vendor</th>
                <th>Invoice Number</th>
                <th class="text-right">DPP</th>
                <th class="text-right">VAT</th>
                <th class="text-right">Total Expenses</th>
                <th>Created By</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rfps as $index => $rfp)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <div class="fw-bold">{{ $rfp->rfp_number }}</div>
                        <div class="sub-text">Date: {{ $rfp->rfp_date ? \Carbon\Carbon::parse($rfp->rfp_date)->format('d/m/Y') : '-' }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $agingBadgeClass($rfp->aging_bucket) }}">
                            {{ $rfp->age_days }} hari ({{ $rfp->aging_bucket_label }})
                        </span>
                    </td>
                    <td>
                        <div class="vendor-name">{{ $rfp->vendor->name ?? '-' }}</div>
                        <div class="vendor-code">{{ $rfp->vendor->code ?? '-' }}</div>
                    </td>
                    <td>{{ $rfp->invoice_number }}</td>
                    <td class="text-right">Rp {{ number_format($rfp->total_dpp, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($rfp->vat_amount, 0, ',', '.') }}</td>
                    <td class="text-right fw-bold" style="color: #b91c1c;">Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}</td>
                    <td>
                        {{ $rfp->creator?->employee?->full_name ?: ($rfp->creator?->full_name ?: ($rfp->creator?->username ?? 'GA HO')) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 12px;">
                        Tidak ada data tagihan RFP unpaid yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL OUTSTANDING ({{ (int) ($summary['total_unpaid_rfp'] ?? 0) }} RFP)</td>
                <td class="text-right">Rp {{ number_format($summary['total_outstanding_dpp'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($summary['total_outstanding_vat'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($summary['total_outstanding_amount'] ?? 0, 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer-note">
        Catatan: Laporan ini hanya menyajikan tagihan RFP yang berstatus UNPAID. Aging dihitung berdasarkan tanggal RFP (rfp_date) terhadap tanggal laporan dan bukan merupakan status overdue/jatuh tempo.
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $pdf->page_text(30, 565, "PT Rapid Infrastruktur Indonesia — EIMS Vendor Outstanding Report", $font, 7.5, array(0.45, 0.45, 0.45));
            $pdf->page_text(740, 565, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, 8, array(0.4, 0.4, 0.4));
        }
    </script>
</body>
</html>
