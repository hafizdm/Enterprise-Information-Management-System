<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Vendor Payment Report — EIMS</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 15mm 12mm 18mm 12mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .report-header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 10px;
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
            width: 118px;
            padding-right: 14px !important;
        }
        .rapid-logo-img {
            width: 105px;
            height: auto;
            display: block;
        }
        .report-title {
            font-size: 14pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0 0 2px 0;
        }
        .report-subtitle {
            font-size: 8.5pt;
            color: #4b5563;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }
        .meta-table td {
            padding: 2px 6px 2px 0;
            vertical-align: top;
        }
        .meta-label {
            font-weight: bold;
            color: #374151;
            width: 130px;
        }
        .summary-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .summary-box td {
            padding: 6px 10px;
            border-right: 1px solid #e2e8f0;
            width: 25%;
        }
        .summary-box td:last-child {
            border-right: none;
        }
        .summary-label {
            font-size: 7.5pt;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            display: block;
            margin-bottom: 2px;
        }
        .summary-val {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0f172a;
        }
        .summary-val-paid {
            color: #15803d;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 8.2pt;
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
            padding: 6px 5px;
            text-align: left;
        }
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 5px;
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
            font-size: 7.5pt;
            color: #6b7280;
            margin-top: 1px;
        }
        .rfp-sub {
            font-size: 7.2pt;
            color: #6b7280;
            margin-top: 1px;
        }
        .badge {
            display: inline-block;
            padding: 2px 5px;
            font-size: 7.2pt;
            font-weight: bold;
            border-radius: 3px;
            text-transform: uppercase;
        }
        .badge-paid {
            background-color: #dcfce7;
            color: #166534;
        }
        .badge-unpaid {
            background-color: #fef9c3;
            color: #854d0e;
        }
        .badge-cancelled {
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
            margin-top: 8px;
            font-size: 7.5pt;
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
                    <div class="report-title">VENDOR PAYMENT REPORT</div>
                    <div class="report-subtitle">EIMS Travel Management &mdash; {{ config('company.name', 'PT Rapid Infrastruktur Indonesia') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode Laporan</td>
            <td>: {{ $meta['period_display'] ?? 'Semua Periode' }}</td>
            <td class="meta-label">Filter Vendor</td>
            <td>: {{ $meta['vendor_display'] ?? 'Semua Vendor' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Date Basis</td>
            <td>: {{ $meta['date_basis_label'] ?? 'Payment Date (paid_at)' }}</td>
            <td class="meta-label">Filter Status</td>
            <td>: {{ strtoupper((string) ($meta['status_display'] ?? 'PAID')) }}</td>
        </tr>
        <tr>
            <td class="meta-label">Waktu Export</td>
            <td>: {{ $meta['exported_at'] ?? now()->format('d/m/Y H:i:s') }}</td>
            <td class="meta-label">Jumlah Data</td>
            <td>: {{ $rfps->count() }} RFP</td>
        </tr>
    </table>

    <!-- Ringkasan Pembayaran PAID -->
    <table class="summary-box">
        <tr>
            <td>
                <span class="summary-label">Total Payment (PAID)</span>
                <span class="summary-val summary-val-paid">Rp {{ number_format($summary['total_payment'] ?? 0, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Total Paid RFP</span>
                <span class="summary-val">{{ number_format($summary['total_paid_rfp'] ?? 0, 0, ',', '.') }} Dokumen</span>
            </td>
            <td>
                <span class="summary-label">Total DPP Paid</span>
                <span class="summary-val">Rp {{ number_format($summary['total_dpp_paid'] ?? 0, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Total VAT Paid</span>
                <span class="summary-val">Rp {{ number_format($summary['total_vat_paid'] ?? 0, 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <!-- Tabel 9 Kolom Sesuai Spesifikasi PDF -->
    <table class="data-table">
        <colgroup>
            <col style="width: 4%;">
            <col style="width: 12%;">
            <col style="width: 20%;">
            <col style="width: 13%;">
            <col style="width: 13%;">
            <col style="width: 11%;">
            <col style="width: 10%;">
            <col style="width: 11%;">
            <col style="width: 6%;">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center">No.</th>
                <th class="text-center">Payment Date</th>
                <th>Vendor</th>
                <th>RFP Number</th>
                <th>Invoice Number</th>
                <th class="text-right">DPP</th>
                <th class="text-right">VAT</th>
                <th class="text-right">Payment Amount</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rfps as $index => $rfp)
                @php
                    $isPaid = ($rfp->status === 'paid');
                    $badgeClass = match ($rfp->status) {
                        'paid' => 'badge-paid',
                        'unpaid' => 'badge-unpaid',
                        'cancelled' => 'badge-cancelled',
                        default => '',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">
                        @if($isPaid)
                            @if($rfp->paid_at)
                                {{ $rfp->paid_at->format('d/m/Y H:i') }}
                            @else
                                Data tidak tersedia
                            @endif
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        <div class="vendor-name">{{ $rfp->vendor->name ?? '-' }}</div>
                        <div class="vendor-code">{{ $rfp->vendor->code ?? '-' }}</div>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $rfp->rfp_number }}</div>
                        <div class="rfp-sub">RFP Date: {{ $rfp->rfp_date ? $rfp->rfp_date->format('d/m/Y') : '-' }}</div>
                    </td>
                    <td>{{ $rfp->invoice_number }}</td>
                    <td class="text-right">Rp {{ number_format($rfp->total_dpp, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($rfp->vat_amount, 0, ',', '.') }}</td>
                    <td class="text-right fw-bold">Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}</td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">{{ strtoupper($rfp->status) }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 16px;">
                        Tidak ada data pembayaran vendor yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL PEMBAYARAN AKTUAL (PAID &mdash; {{ (int) ($summary['total_paid_rfp'] ?? 0) }} RFP)</td>
                <td class="text-right">Rp {{ number_format($summary['total_dpp_paid'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($summary['total_vat_paid'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($summary['total_payment'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-center">PAID</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer-note">
        Catatan: Ringkasan Total Pembayaran Aktual hanya menghitung RFP berstatus PAID. RFP berstatus Unpaid atau Cancelled tidak dihitung sebagai pengeluaran kas/pembayaran aktual.
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $pdf->page_text(34, 565, "PT Rapid Infrastruktur Indonesia — EIMS Vendor Payment Report", $font, 7.5, array(0.45, 0.45, 0.45));
            $pdf->page_text(740, 565, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, 8, array(0.4, 0.4, 0.4));
        }
    </script>
</body>
</html>
