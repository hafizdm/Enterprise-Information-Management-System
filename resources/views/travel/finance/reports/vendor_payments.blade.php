@extends('layouts.app')

@section('title', 'Vendor Payment Report — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    #vendor-payment-report-page {
        --ed-surface: #FFFFFF;
        --ed-surface-muted: #F8FAFC;
        --ed-border: #E2E8F0;
        --ed-border-strong: #CBD5E1;
        --ed-navy: #142B4A;
        --ed-action: #2563EB;
        --ed-action-hover: #1D4ED8;
        --ed-text-primary: #0F172A;
        --ed-text-secondary: #475569;
        --ed-text-muted: #64748B;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ed-text-primary);
        max-width: 1440px;
    }

    #vendor-payment-report-page .vpr-num,
    #vendor-payment-report-page .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
        white-space: nowrap;
    }

    /* Breadcrumb */
    #vendor-payment-report-page .ed-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    #vendor-payment-report-page .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    #vendor-payment-report-page .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    #vendor-payment-report-page .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    /* Page Header */
    #vendor-payment-report-page .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    #vendor-payment-report-page .ed-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 4px;
    }

    #vendor-payment-report-page .ed-page-title {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.25;
    }

    #vendor-payment-report-page .ed-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        white-space: nowrap;
    }

    #vendor-payment-report-page .ed-page-subtitle {
        font-size: 13.5px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    #vendor-payment-report-page .vpr-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        max-width: 100%;
    }

    #vendor-payment-report-page .vpr-basis-chip {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        min-height: 36px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        max-width: 100%;
        white-space: normal;
        line-height: 1.35;
    }

    #vendor-payment-report-page .ed-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        font-family: 'Inter', sans-serif;
        font-size: 13px;
        font-weight: 500;
        line-height: 1;
        border-radius: 8px;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    #vendor-payment-report-page .ed-btn-primary {
        background: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    #vendor-payment-report-page .ed-btn-primary:hover {
        background: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    #vendor-payment-report-page .ed-btn-quiet {
        background: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    #vendor-payment-report-page .ed-btn-quiet:hover {
        background: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    #vendor-payment-report-page .ed-btn-export-excel {
        background: var(--ed-surface);
        border-color: #BBF7D0;
        color: #15803D;
    }

    #vendor-payment-report-page .ed-btn-export-excel:hover {
        background: #F0FDF4;
        border-color: #86EFAC;
        color: #166534;
    }

    #vendor-payment-report-page .ed-btn-export-pdf {
        background: var(--ed-surface);
        border-color: #FECACA;
        color: #B91C1C;
    }

    #vendor-payment-report-page .ed-btn-export-pdf:hover {
        background: #FEF2F2;
        border-color: #FCA5A5;
        color: #991B1B;
    }

    /* Summary KPI Cards */
    #vendor-payment-report-page .vpr-stat-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        padding: 16px 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color 150ms ease;
    }

    #vendor-payment-report-page .vpr-stat-card:hover {
        border-color: var(--ed-border-strong);
    }

    #vendor-payment-report-page .vpr-stat-title {
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        line-height: 1.3;
        white-space: nowrap;
    }

    #vendor-payment-report-page .vpr-icon-box {
        width: 30px;
        height: 30px;
        border-radius: 7px;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }

    #vendor-payment-report-page .vpr-stat-value {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-feature-settings: "tnum";
        font-variant-numeric: tabular-nums;
        font-size: 19px;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #vendor-payment-report-page .vpr-stat-subtext {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        line-height: 1.4;
    }

    #vendor-payment-report-page .vpr-accuracy-note {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 16px;
        padding: 0 2px;
    }

    /* Panel Cards */
    #vendor-payment-report-page .vpr-panel-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    /* Filter Toolbar (aligned with /travel/finance/rfps) */
    #vendor-payment-report-page .vpr-filter-card {
        padding: 18px 20px;
        margin-bottom: 18px;
    }

    #vendor-payment-report-page .vpr-filter-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px 14px;
        align-items: end;
    }

    @media (min-width: 768px) {
        #vendor-payment-report-page .vpr-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        #vendor-payment-report-page .vpr-filter-date-wrap,
        #vendor-payment-report-page .vpr-filter-actions-wrap {
            grid-column: 1 / -1;
        }
    }

    @media (min-width: 1200px) {
        #vendor-payment-report-page .vpr-filter-grid {
            grid-template-columns: minmax(165px, 1.15fr) minmax(145px, 0.95fr) minmax(115px, 0.7fr) minmax(180px, 1fr) minmax(250px, 1.35fr);
        }

        #vendor-payment-report-page .vpr-filter-date-wrap {
            grid-column: auto;
        }

        #vendor-payment-report-page .vpr-filter-actions-wrap {
            grid-column: 1 / -1;
        }
    }

    #vendor-payment-report-page .vpr-filter-card .form-label {
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
        line-height: 1.35;
    }

    #vendor-payment-report-page .vpr-filter-card .form-control,
    #vendor-payment-report-page .vpr-filter-card .form-select {
        font-size: 13px;
        color: var(--ed-text-primary);
        background-color: var(--ed-surface);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        height: 36px;
        min-height: 36px;
        padding: 6px 11px;
        line-height: 1.4;
        box-shadow: none;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    #vendor-payment-report-page .vpr-filter-card .input-group .form-control {
        height: 36px;
        min-height: 36px;
    }

    #vendor-payment-report-page .vpr-filter-card .input-group-text {
        font-size: 12px;
        color: var(--ed-text-muted);
        background-color: var(--ed-surface-muted);
        border: 1px solid var(--ed-border-strong);
        height: 36px;
        padding: 0 10px;
    }

    #vendor-payment-report-page .vpr-filter-card .input-group > .form-control:not(:first-child) {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }

    #vendor-payment-report-page .vpr-filter-card .input-group > .form-control:not(:last-child) {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
    }

    #vendor-payment-report-page .vpr-filter-card .input-group > .input-group-text:first-child {
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
    }

    #vendor-payment-report-page .vpr-filter-card select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding-right: 2.15rem !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #vendor-payment-report-page .vpr-filter-card .form-control:focus,
    #vendor-payment-report-page .vpr-filter-card .form-select:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    #vendor-payment-report-page .vpr-filter-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding-top: 12px;
        margin-top: 2px;
        border-top: 1px solid #F1F5F9;
    }

    /* Table Card */
    #vendor-payment-report-page .vpr-table-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        background: var(--ed-surface);
    }

    #vendor-payment-report-page .vpr-table-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
    }

    #vendor-payment-report-page .vpr-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    #vendor-payment-report-page .vpr-table {
        width: 100%;
        min-width: 1120px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    #vendor-payment-report-page .vpr-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 11.5px;
        font-weight: 600;
        padding: 11px 12px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    #vendor-payment-report-page .vpr-table tbody td {
        padding: 11px 12px;
        font-size: 12.5px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    #vendor-payment-report-page .vpr-table tbody tr:last-child td {
        border-bottom: 0;
    }

    #vendor-payment-report-page .vpr-table tbody tr:hover td {
        background: #F8FAFC;
    }

    #vendor-payment-report-page .vpr-sort-link {
        color: inherit;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    #vendor-payment-report-page .vpr-sort-link:hover {
        color: var(--ed-action);
    }

    #vendor-payment-report-page .vpr-vendor-name {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.35;
    }

    #vendor-payment-report-page .vpr-vendor-code {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        margin-top: 2px;
    }

    #vendor-payment-report-page .vpr-rfp-link {
        font-weight: 500;
        color: var(--ed-action);
        text-decoration: none;
    }

    #vendor-payment-report-page .vpr-rfp-link:hover {
        text-decoration: underline;
    }

    #vendor-payment-report-page .vpr-amount-total {
        font-size: 13px;
        font-weight: 600;
        color: var(--ed-navy);
    }

    /* Semantic Status Dot Pills */
    #vendor-payment-report-page .vpr-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.3;
        white-space: nowrap;
    }

    #vendor-payment-report-page .vpr-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    #vendor-payment-report-page .vpr-status-paid {
        background: #ECFDF5;
        color: #15803D;
        border: 1px solid #BBF7D0;
    }
    #vendor-payment-report-page .vpr-status-paid .vpr-status-dot { background: #16A34A; }

    #vendor-payment-report-page .vpr-status-unpaid {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
    }
    #vendor-payment-report-page .vpr-status-unpaid .vpr-status-dot { background: #D97706; }

    #vendor-payment-report-page .vpr-status-cancelled {
        background: #FEF2F2;
        color: #B91C1C;
        border: 1px solid #FECACA;
    }
    #vendor-payment-report-page .vpr-status-cancelled .vpr-status-dot { background: #DC2626; }

    #vendor-payment-report-page .vpr-status-default {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        border: 1px solid var(--ed-border);
    }
    #vendor-payment-report-page .vpr-status-default .vpr-status-dot { background: #94A3B8; }

    #vendor-payment-report-page .vpr-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -8px rgba(15, 23, 42, 0.14);
        z-index: 2;
        text-align: right;
    }

    #vendor-payment-report-page .vpr-table thead th.vpr-col-sticky-action {
        background: var(--ed-surface-muted);
    }

    #vendor-payment-report-page .vpr-table tbody tr:hover td.vpr-col-sticky-action {
        background: #F8FAFC;
    }

    #vendor-payment-report-page .vpr-btn-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 30px;
        padding: 0 10px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 6px;
        border: 1px solid var(--ed-border);
        background: var(--ed-surface);
        color: var(--ed-text-secondary);
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    #vendor-payment-report-page .vpr-btn-detail:hover {
        background: #EFF6FF;
        border-color: #BFDBFE;
        color: var(--ed-action-hover);
    }

    /* Footer & Pagination */
    #vendor-payment-report-page .vpr-table-footer {
        padding: 12px 20px;
        background: var(--ed-surface);
        border-top: 1px solid var(--ed-border);
    }

    #vendor-payment-report-page .vpr-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    #vendor-payment-report-page .vpr-pagination .page-link {
        height: 32px;
        min-width: 32px;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        text-decoration: none;
    }

    #vendor-payment-report-page .vpr-pagination .page-link:hover {
        background: var(--ed-surface-muted);
        border-color: var(--ed-border-strong);
        color: var(--ed-text-primary);
    }

    #vendor-payment-report-page .vpr-pagination .page-item.active .page-link {
        background: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    #vendor-payment-report-page .vpr-pagination .page-item.disabled .page-link {
        color: #94A3B8;
        background: var(--ed-surface-muted);
        border-color: var(--ed-border);
        pointer-events: none;
    }

    #vendor-payment-report-page .vpr-pagination .ed-page-ellipsis {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 32px;
        padding: 0 4px;
        font-size: 13px;
        font-weight: 600;
        color: var(--ed-text-muted);
        user-select: none;
    }

    @media (max-width: 575.98px) {
        #vendor-payment-report-page .vpr-col-sticky-action {
            position: static;
            box-shadow: none;
        }
        #vendor-payment-report-page .vpr-header-actions {
            width: 100%;
        }
        #vendor-payment-report-page .vpr-header-actions .ed-btn {
            flex: 1 1 auto;
        }
    }
</style>
@endpush

@section('content')
@php
    $currentStatus = $filters['status'] ?? 'paid';
    $currentDateBasis = $filters['date_basis'] ?? 'payment_date';
    $dateBasisLabel = $filters['date_basis_label'] ?? 'Payment Date (paid_at)';
    $sortBy = $filters['sort_by'] ?? 'paid_at';
    $sortDir = $filters['sort_dir'] ?? 'desc';

    $sortUrl = function (string $column) use ($sortBy, $sortDir) {
        $nextDir = ($sortBy === $column && $sortDir === 'desc') ? 'asc' : 'desc';
        return route('travel.finance.payment-report.index', array_merge(request()->query(), [
            'sort_by' => $column,
            'sort_dir' => $nextDir,
            'page' => 1,
        ]));
    };

    $sortIcon = function (string $column) use ($sortBy, $sortDir) {
        if ($sortBy !== $column) {
            return 'bi-arrow-down-up text-muted opacity-50';
        }
        return $sortDir === 'asc' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary';
    };
@endphp

<div class="container-fluid px-3 px-md-4 py-4" id="vendor-payment-report-page">
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span>/</span>
        <a href="{{ route('travel.finance.rfps.index') }}">Finance Monitoring RFP</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Vendor Payment Report</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Vendor Payment Report</h1>
                <span class="ed-meta-chip">
                    <i class="bi bi-shield-check text-primary"></i>
                    <span>Finance Report</span>
                </span>
            </div>
            <p class="ed-page-subtitle">
                Laporan riwayat pembayaran vendor berdasarkan RFP dan invoice.
            </p>
        </div>

        <div class="vpr-header-actions">
            <span class="vpr-basis-chip">
                <i class="bi bi-calendar3 text-primary"></i>
                <span>Basis: <strong style="color: var(--ed-navy);">{{ $dateBasisLabel }}</strong></span>
                @if(!empty($filters['date_from']) || !empty($filters['date_to']))
                    <span class="ed-mono" style="color: var(--ed-text-muted); font-size: 11.5px;">
                        ({{ !empty($filters['date_from']) ? \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') : 'Awal' }}
                        –
                        {{ !empty($filters['date_to']) ? \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') : 'Sekarang' }})
                    </span>
                @endif
            </span>

            @can('travel.vendor-payment-report-view')
                <a href="{{ route('travel.finance.payment-report.export.excel', request()->query()) }}"
                   class="ed-btn ed-btn-export-excel"
                   id="vpr-btn-export-excel"
                   title="Export seluruh data sesuai filter aktif ke format Excel (.xlsx)">
                    <i class="bi bi-file-earmark-excel"></i>
                    <span>Export Excel (.xlsx)</span>
                </a>
                <a href="{{ route('travel.finance.payment-report.export.pdf', request()->query()) }}"
                   class="ed-btn ed-btn-export-pdf"
                   id="vpr-btn-export-pdf"
                   title="Export seluruh data sesuai filter aktif ke format PDF (A4 Landscape)">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>Export PDF</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 4 SUMMARY CARDS (STRICTLY PAID RFPs ONLY)                 -->
    <!-- ========================================================= -->
    <div class="row g-3 mb-2">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="vpr-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="vpr-stat-title">Total Payment</span>
                    <div class="vpr-icon-box text-success">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
                <div>
                    <div class="vpr-stat-value text-success" id="vpr-summary-total-payment">
                        Rp&nbsp;{{ number_format($summary['total_payment'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="vpr-stat-subtext mt-1">
                        Total nominal RFP PAID (DPP + PPN)
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="vpr-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="vpr-stat-title">Total Paid RFP</span>
                    <div class="vpr-icon-box text-primary">
                        <i class="bi bi-file-earmark-check"></i>
                    </div>
                </div>
                <div>
                    <div class="vpr-stat-value text-dark" id="vpr-summary-total-paid-rfp">
                        {{ number_format($summary['total_paid_rfp'] ?? 0, 0, ',', '.') }} <span style="font-family: 'Inter', sans-serif; font-size: 13px; font-weight: 500; color: var(--ed-text-muted);">Dokumen</span>
                    </div>
                    <div class="vpr-stat-subtext mt-1">
                        Jumlah RFP berstatus PAID
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="vpr-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="vpr-stat-title">Total DPP Paid</span>
                    <div class="vpr-icon-box text-primary">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
                <div>
                    <div class="vpr-stat-value text-dark" id="vpr-summary-total-dpp-paid">
                        Rp&nbsp;{{ number_format($summary['total_dpp_paid'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="vpr-stat-subtext mt-1">
                        Dasar Pengenaan Pajak (PAID)
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="vpr-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="vpr-stat-title">Total VAT Paid</span>
                    <div class="vpr-icon-box text-secondary">
                        <i class="bi bi-percent"></i>
                    </div>
                </div>
                <div>
                    <div class="vpr-stat-value text-secondary" id="vpr-summary-total-vat-paid">
                        Rp&nbsp;{{ number_format($summary['total_vat_paid'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="vpr-stat-subtext mt-1">
                        PPN terbayar pada header RFP (PAID)
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="vpr-accuracy-note">
        <i class="bi bi-info-circle text-primary" style="margin-top: 2px;"></i>
        <span>
            <strong>Catatan Akurasi:</strong> Keempat kartu ringkasan di atas <strong>hanya menghitung transaksi berstatus PAID</strong> sesuai filter aktif. RFP berstatus <em>Unpaid</em> atau <em>Cancelled</em> tidak dihitung sebagai pembayaran aktual.
        </span>
    </div>

    <!-- ========================================================= -->
    <!-- FILTER PANEL (Aligned with /travel/finance/rfps)          -->
    <!-- ========================================================= -->
    <div class="vpr-panel-card vpr-filter-card">
        <form method="GET" action="{{ route('travel.finance.payment-report.index') }}" class="vpr-filter-grid" id="vendorPaymentReportFilterForm">
            <input type="hidden" name="per_page" value="{{ $perPage ?? 10 }}">
            <input type="hidden" name="sort_by" value="{{ $sortBy }}">
            <input type="hidden" name="sort_dir" value="{{ $sortDir }}">

            <div>
                <label for="vpr_search" class="form-label">Pencarian</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="vpr_search" class="form-control"
                           placeholder="No. RFP / Invoice / Vendor..."
                           value="{{ $filters['search'] ?? '' }}">
                </div>
            </div>

            <div>
                <label for="vpr_vendor_id" class="form-label">Vendor</label>
                <select name="vendor_id" id="vpr_vendor_id" class="form-select">
                    <option value="">Semua Vendor</option>
                    @foreach($vendors as $vendor)
                        <option value="{{ $vendor->id }}" {{ (int) ($filters['vendor_id'] ?? 0) === (int) $vendor->id ? 'selected' : '' }}>
                            {{ $vendor->name }} ({{ $vendor->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="vpr_status" class="form-label">Payment Status</label>
                <select name="status" id="vpr_status" class="form-select">
                    <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>All Status</option>
                    <option value="paid" {{ $currentStatus === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="unpaid" {{ $currentStatus === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="cancelled" {{ $currentStatus === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div>
                <label for="vpr_date_basis" class="form-label">Date Basis</label>
                <select name="date_basis" id="vpr_date_basis" class="form-select">
                    <option value="payment_date" {{ $currentDateBasis === 'payment_date' ? 'selected' : '' }}>Payment Date (paid_at)</option>
                    <option value="rfp_date" {{ $currentDateBasis === 'rfp_date' ? 'selected' : '' }}>RFP Date (rfp_date)</option>
                </select>
            </div>

            <div class="vpr-filter-date-wrap">
                <label class="form-label">Date Range (Start – End)</label>
                <div class="input-group">
                    <input type="date" name="date_from" id="vpr_date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}" title="Start Date" aria-label="Start Date">
                    <span class="input-group-text">s/d</span>
                    <input type="date" name="date_to" id="vpr_date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}" title="End Date" aria-label="End Date">
                </div>
            </div>

            <div class="vpr-filter-actions-wrap vpr-filter-footer">
                <div style="font-size: 12px; color: var(--ed-text-muted); flex: 1 1 320px;">
                    <i class="bi bi-calendar2-check me-1"></i>
                    <strong>Payment Date</strong> memfilter tanggal pelunasan aktual (<code>paid_at</code>, khusus PAID).
                    <strong>RFP Date</strong> memfilter tanggal penerbitan RFP (<code>rfp_date</code>, semua status).
                </div>
                <div class="d-flex justify-content-end gap-2 flex-shrink-0 ms-auto">
                    <a href="{{ route('travel.finance.payment-report.index') }}" class="ed-btn ed-btn-quiet">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                    <button type="submit" class="ed-btn ed-btn-primary">
                        <i class="bi bi-funnel"></i>
                        <span>Apply Filter</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ========================================================= -->
    <!-- REPORT TABLE CARD                                         -->
    <!-- ========================================================= -->
    <div class="vpr-panel-card overflow-hidden">
        <div class="vpr-table-card-header">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h2 class="vpr-table-title">Daftar Pembayaran Vendor (RFP &amp; Invoice)</h2>
                <span class="ed-meta-chip ed-mono">Total: {{ number_format($rfps->total()) }} Data</span>
            </div>
            <div class="ed-meta-chip">
                <span>Status Filter:</span>
                <strong style="color: var(--ed-navy); text-transform: uppercase;">{{ $currentStatus }}</strong>
            </div>
        </div>

        <div class="vpr-table-wrap">
            <table class="vpr-table">
                <thead>
                    <tr>
                        <th style="width: 52px; padding-left: 16px;" class="text-center">No.</th>
                        <th class="text-center">
                            <a href="{{ $sortUrl('paid_at') }}" class="vpr-sort-link justify-content-center">
                                Payment Date <i class="bi {{ $sortIcon('paid_at') }}"></i>
                            </a>
                        </th>
                        <th style="min-width: 240px;">Vendor</th>
                        <th>
                            <a href="{{ $sortUrl('rfp_number') }}" class="vpr-sort-link">
                                RFP Number <i class="bi {{ $sortIcon('rfp_number') }}"></i>
                            </a>
                        </th>
                        <th class="text-center">
                            <a href="{{ $sortUrl('rfp_date') }}" class="vpr-sort-link justify-content-center">
                                RFP Date <i class="bi {{ $sortIcon('rfp_date') }}"></i>
                            </a>
                        </th>
                        <th>
                            <a href="{{ $sortUrl('invoice_number') }}" class="vpr-sort-link">
                                Invoice Number <i class="bi {{ $sortIcon('invoice_number') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortUrl('total_dpp') }}" class="vpr-sort-link justify-content-end">
                                DPP <i class="bi {{ $sortIcon('total_dpp') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortUrl('vat_amount') }}" class="vpr-sort-link justify-content-end">
                                VAT <i class="bi {{ $sortIcon('vat_amount') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortUrl('total_expenses') }}" class="vpr-sort-link justify-content-end">
                                Payment Amount <i class="bi {{ $sortIcon('total_expenses') }}"></i>
                            </a>
                        </th>
                        <th class="text-center">
                            <a href="{{ $sortUrl('status') }}" class="vpr-sort-link justify-content-center">
                                Payment Status <i class="bi {{ $sortIcon('status') }}"></i>
                            </a>
                        </th>
                        <th style="min-width: 140px;">Confirmed By</th>
                        <th class="vpr-col-sticky-action text-end" style="width: 96px; padding-right: 16px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rfps as $index => $rfp)
                        @php
                            $statusClassMap = [
                                'paid' => 'vpr-status-paid',
                                'unpaid' => 'vpr-status-unpaid',
                                'cancelled' => 'vpr-status-cancelled',
                            ];
                            $statusClass = $statusClassMap[$rfp->status] ?? 'vpr-status-default';

                            $confirmedByName = '-';
                            if ($rfp->status === 'paid') {
                                $confirmedByName = $rfp->paidBy?->employee?->full_name
                                    ?: ($rfp->paidBy?->full_name
                                    ?: ($rfp->paidBy?->username ?? 'Finance'));
                            }
                        @endphp
                        <tr>
                            <td class="text-center ed-mono" style="padding-left: 16px; color: var(--ed-text-muted);">
                                {{ $rfps->firstItem() + $index }}
                            </td>

                            <td class="text-center ed-mono">
                                @if($rfp->status === 'paid')
                                    @if($rfp->paid_at)
                                        <span style="color: #15803D; font-weight: 500;">{{ $rfp->paid_at->format('d/m/Y H:i') }}</span>
                                    @else
                                        <span style="color: var(--ed-text-muted); font-style: italic; font-family: 'Inter', sans-serif;">Data tidak tersedia</span>
                                    @endif
                                @else
                                    <span style="color: var(--ed-text-muted);">-</span>
                                @endif
                            </td>

                            <td style="min-width: 240px;">
                                <div class="vpr-vendor-name">{{ $rfp->vendor->name ?? '-' }}</div>
                                <div class="vpr-vendor-code ed-mono">{{ $rfp->vendor->code ?? '-' }}</div>
                            </td>

                            <td class="ed-mono">
                                <a href="{{ route('travel.finance.rfps.show', $rfp) }}" class="vpr-rfp-link">
                                    {{ $rfp->rfp_number }}
                                </a>
                            </td>

                            <td class="text-center ed-mono" style="color: var(--ed-text-secondary);">
                                {{ $rfp->rfp_date ? $rfp->rfp_date->format('d/m/Y') : '-' }}
                            </td>

                            <td class="ed-mono" style="color: var(--ed-text-primary);">
                                {{ $rfp->invoice_number }}
                            </td>

                            <td class="text-end vpr-num" style="color: var(--ed-text-primary);">
                                Rp&nbsp;{{ number_format($rfp->total_dpp, 0, ',', '.') }}
                            </td>

                            <td class="text-end vpr-num" style="color: var(--ed-text-muted);">
                                Rp&nbsp;{{ number_format($rfp->vat_amount, 0, ',', '.') }}
                            </td>

                            <td class="text-end vpr-num vpr-amount-total">
                                Rp&nbsp;{{ number_format($rfp->total_expenses, 0, ',', '.') }}
                            </td>

                            <td class="text-center text-nowrap">
                                <span class="vpr-status-pill {{ $statusClass }}">
                                    <span class="vpr-status-dot"></span>
                                    <span>{{ ucfirst($rfp->status) }}</span>
                                </span>
                            </td>

                            <td>
                                @if($rfp->status === 'paid')
                                    <span style="color: var(--ed-text-primary);">{{ $confirmedByName }}</span>
                                @else
                                    <span style="color: var(--ed-text-muted);">-</span>
                                @endif
                            </td>

                            <td class="vpr-col-sticky-action" style="padding-right: 16px;">
                                <a href="{{ route('travel.finance.rfps.show', $rfp) }}" class="vpr-btn-detail" title="Lihat Detail RFP">
                                    <i class="bi bi-eye"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-5" style="color: var(--ed-text-muted);">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                <div class="fw-semibold mb-1" style="color: var(--ed-navy); font-size: 14px;">Tidak ada data pembayaran vendor yang ditemukan.</div>
                                <div style="font-size: 12.5px;">Silakan sesuaikan filter periode tanggal, status pembayaran, atau kata kunci pencarian, lalu klik <strong>Apply Filter</strong> atau <strong>Reset</strong>.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        @php
            $currentPage = $rfps->currentPage();
            $lastPage = $rfps->lastPage();
            if ($lastPage <= 6) {
                $windowStart = 1;
                $windowEnd = $lastPage;
                $showTrailingEllipsis = false;
            } elseif ($currentPage <= 4) {
                $windowStart = 1;
                $windowEnd = 5;
                $showTrailingEllipsis = true;
            } elseif ($currentPage >= $lastPage - 3) {
                $windowStart = $lastPage - 4;
                $windowEnd = $lastPage;
                $showTrailingEllipsis = false;
            } else {
                $windowStart = $currentPage - 2;
                $windowEnd = $currentPage + 2;
                $showTrailingEllipsis = true;
            }
        @endphp
        <div class="vpr-table-footer">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div style="font-size: 12.5px; color: var(--ed-text-secondary);">
                        @if($rfps->total() > 0)
                            Showing {{ $rfps->firstItem() }}–{{ $rfps->lastItem() }} of {{ $rfps->total() }} records
                        @else
                            Showing 0–0 of 0 records
                        @endif
                    </div>

                    <form method="GET" action="{{ route('travel.finance.payment-report.index') }}" class="d-inline-flex align-items-center gap-2 mb-0">
                        @foreach(request()->except(['per_page', 'page']) as $k => $v)
                            @if(filled($v))
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <label for="vpr_per_page_select" style="font-size: 12.5px; color: var(--ed-text-secondary); margin: 0;">Show</label>
                        <select
                            name="per_page"
                            id="vpr_per_page_select"
                            class="ed-mono"
                            style="height: 30px; font-size: 12.5px; font-weight: 500; color: var(--ed-text-primary); background: var(--ed-surface); border: 1px solid var(--ed-border-strong); border-radius: 6px; padding: 0 8px; cursor: pointer;"
                            onchange="this.form.submit()"
                        >
                            @foreach($allowedPerPage as $opt)
                                <option value="{{ $opt }}" {{ (int) $perPage === (int) $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span style="font-size: 12.5px; color: var(--ed-text-secondary);">entries</span>
                    </form>
                </div>

                <nav class="vpr-pagination" aria-label="Vendor Payment Report Pagination">
                    <ul class="pagination pagination-sm">
                        <li class="page-item {{ $rfps->onFirstPage() ? 'disabled' : '' }}" aria-disabled="{{ $rfps->onFirstPage() ? 'true' : 'false' }}">
                            @if($rfps->onFirstPage())
                                <span class="page-link">Previous</span>
                            @else
                                <a class="page-link" href="{{ $rfps->previousPageUrl() }}" rel="prev">Previous</a>
                            @endif
                        </li>

                        @if($lastPage <= 1)
                            <li class="page-item active" aria-current="page"><span class="page-link ed-mono">1</span></li>
                        @else
                            @if($windowStart > 1)
                                <li class="page-item">
                                    <a class="page-link ed-mono" href="{{ $rfps->url(1) }}">1</a>
                                </li>
                            @endif

                            @for($page = $windowStart; $page <= $windowEnd; $page++)
                                <li class="page-item {{ $page === $currentPage ? 'active' : '' }}" @if($page === $currentPage) aria-current="page" @endif>
                                    @if($page === $currentPage)
                                        <span class="page-link ed-mono">{{ $page }}</span>
                                    @else
                                        <a class="page-link ed-mono" href="{{ $rfps->url($page) }}">{{ $page }}</a>
                                    @endif
                                </li>
                            @endfor

                            @if($showTrailingEllipsis && $windowEnd < $lastPage)
                                <li class="page-item disabled" aria-hidden="true">
                                    <span class="ed-page-ellipsis">...</span>
                                </li>
                                <li class="page-item">
                                    <a class="page-link ed-mono" href="{{ $rfps->url($lastPage) }}">{{ $lastPage }}</a>
                                </li>
                            @endif
                        @endif

                        <li class="page-item {{ !$rfps->hasMorePages() ? 'disabled' : '' }}" aria-disabled="{{ !$rfps->hasMorePages() ? 'true' : 'false' }}">
                            @if($rfps->hasMorePages())
                                <a class="page-link" href="{{ $rfps->nextPageUrl() }}" rel="next">Next</a>
                            @else
                                <span class="page-link">Next</span>
                            @endif
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection
