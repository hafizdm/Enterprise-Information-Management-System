@extends('layouts.app')

@section('title', 'Vendor Outstanding Report — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    #vendor-outstanding-report-page {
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

    #vendor-outstanding-report-page .vor-num,
    #vendor-outstanding-report-page .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
        white-space: nowrap;
    }

    /* Breadcrumb */
    #vendor-outstanding-report-page .ed-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    #vendor-outstanding-report-page .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    #vendor-outstanding-report-page .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    #vendor-outstanding-report-page .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    /* Page Header */
    #vendor-outstanding-report-page .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    #vendor-outstanding-report-page .ed-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 4px;
    }

    #vendor-outstanding-report-page .ed-page-title {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.25;
    }

    #vendor-outstanding-report-page .ed-meta-chip {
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

    #vendor-outstanding-report-page .ed-page-subtitle {
        font-size: 13.5px;
        color: var(--ed-text-secondary);
        margin: 0;
        line-height: 1.45;
    }

    #vendor-outstanding-report-page .vor-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        max-width: 100%;
    }

    #vendor-outstanding-report-page .vor-scope-chip {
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
        border-radius: 8px;
        max-width: 100%;
        line-height: 1.35;
    }

    /* Buttons */
    #vendor-outstanding-report-page .ed-btn {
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

    #vendor-outstanding-report-page .ed-btn-primary {
        background: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    #vendor-outstanding-report-page .ed-btn-primary:hover {
        background: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    #vendor-outstanding-report-page .ed-btn-quiet {
        background: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    #vendor-outstanding-report-page .ed-btn-quiet:hover {
        background: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    #vendor-outstanding-report-page .ed-btn-export-excel {
        background: var(--ed-surface);
        border-color: #BBF7D0;
        color: #15803D;
    }

    #vendor-outstanding-report-page .ed-btn-export-excel:hover {
        background: #F0FDF4;
        border-color: #86EFAC;
        color: #166534;
    }

    #vendor-outstanding-report-page .ed-btn-export-pdf {
        background: var(--ed-surface);
        border-color: #FECACA;
        color: #B91C1C;
    }

    #vendor-outstanding-report-page .ed-btn-export-pdf:hover {
        background: #FEF2F2;
        border-color: #FCA5A5;
        color: #991B1B;
    }

    /* Summary Strip */
    #vendor-outstanding-report-page .vor-summary-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }

    @media (min-width: 576px) {
        #vendor-outstanding-report-page .vor-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (min-width: 1200px) {
        #vendor-outstanding-report-page .vor-summary-grid {
            grid-template-columns: 1.35fr 0.85fr 1fr 1fr;
        }
    }

    #vendor-outstanding-report-page .vor-stat-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        padding: 16px 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 8px;
        transition: border-color 150ms ease;
    }

    #vendor-outstanding-report-page .vor-stat-card:hover {
        border-color: var(--ed-border-strong);
    }

    #vendor-outstanding-report-page .vor-stat-card-primary {
        border-left: 3px solid #DC2626;
    }

    #vendor-outstanding-report-page .vor-stat-title {
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        line-height: 1.35;
    }

    #vendor-outstanding-report-page .vor-stat-value {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-feature-settings: "tnum";
        font-variant-numeric: tabular-nums;
        font-size: 20px;
        font-weight: 600;
        color: var(--ed-navy);
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #vendor-outstanding-report-page .vor-stat-card-primary .vor-stat-value {
        color: #B91C1C;
    }

    #vendor-outstanding-report-page .vor-stat-subtext {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        line-height: 1.4;
    }

    /* Panel Cards */
    #vendor-outstanding-report-page .vor-panel-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    /* Filter Toolbar */
    #vendor-outstanding-report-page .vor-filter-card {
        padding: 16px 20px;
        margin-bottom: 16px;
    }

    #vendor-outstanding-report-page .vor-filter-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px 14px;
        align-items: end;
    }

    @media (min-width: 768px) {
        #vendor-outstanding-report-page .vor-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        #vendor-outstanding-report-page .vor-filter-date-wrap,
        #vendor-outstanding-report-page .vor-filter-actions-wrap {
            grid-column: 1 / -1;
        }
    }

    @media (min-width: 1200px) {
        #vendor-outstanding-report-page .vor-filter-grid {
            grid-template-columns: minmax(180px, 1.15fr) minmax(170px, 1fr) minmax(150px, 0.9fr) minmax(260px, 1.35fr) minmax(110px, 0.6fr);
        }

        #vendor-outstanding-report-page .vor-filter-date-wrap {
            grid-column: auto;
        }

        #vendor-outstanding-report-page .vor-filter-actions-wrap {
            grid-column: 1 / -1;
        }
    }

    #vendor-outstanding-report-page .vor-filter-card .form-label {
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
        line-height: 1.35;
    }

    #vendor-outstanding-report-page .vor-filter-card .form-control,
    #vendor-outstanding-report-page .vor-filter-card .form-select {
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

    #vendor-outstanding-report-page .vor-filter-card .input-group .form-control {
        height: 36px;
        min-height: 36px;
    }

    #vendor-outstanding-report-page .vor-filter-card .input-group-text {
        font-size: 12px;
        color: var(--ed-text-muted);
        background-color: var(--ed-surface-muted);
        border: 1px solid var(--ed-border-strong);
        height: 36px;
        padding: 0 10px;
    }

    #vendor-outstanding-report-page .vor-filter-card .input-group > .form-control:not(:first-child) {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }

    #vendor-outstanding-report-page .vor-filter-card .input-group > .form-control:not(:last-child) {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
    }

    #vendor-outstanding-report-page .vor-filter-card .input-group > .input-group-text:first-child {
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
    }

    #vendor-outstanding-report-page .vor-filter-card select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding-right: 2.15rem !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #vendor-outstanding-report-page .vor-filter-card .form-control:focus,
    #vendor-outstanding-report-page .vor-filter-card .form-select:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    #vendor-outstanding-report-page .vor-date-range-group {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    #vendor-outstanding-report-page .vor-date-range-group .form-control {
        min-width: 0;
        flex: 1 1 0;
    }

    #vendor-outstanding-report-page .vor-date-sep {
        font-size: 12px;
        color: var(--ed-text-muted);
        flex-shrink: 0;
    }

    #vendor-outstanding-report-page .vor-filter-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding-top: 12px;
        margin-top: 2px;
        border-top: 1px solid #F1F5F9;
    }

    /* Table Cards */
    #vendor-outstanding-report-page .vor-table-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        background: var(--ed-surface);
        border-top-left-radius: 10px;
        border-top-right-radius: 10px;
    }

    #vendor-outstanding-report-page .vor-table-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
    }

    #vendor-outstanding-report-page .vor-table-count {
        font-size: 12.5px;
        font-weight: 500;
        color: var(--ed-text-muted);
    }

    #vendor-outstanding-report-page .vor-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    #vendor-outstanding-report-page .vor-table {
        width: 100%;
        min-width: 980px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    #vendor-outstanding-report-page .vor-table-rfp {
        min-width: 1140px;
    }

    #vendor-outstanding-report-page .vor-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 11.5px;
        font-weight: 600;
        padding: 10px 12px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    #vendor-outstanding-report-page .vor-table tbody td {
        padding: 11px 12px;
        font-size: 12.5px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    #vendor-outstanding-report-page .vor-table tbody tr:last-child td {
        border-bottom: 0;
    }

    #vendor-outstanding-report-page .vor-table tbody tr:hover td {
        background: #F8FAFC;
    }

    #vendor-outstanding-report-page .vor-sort-link {
        color: inherit;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    #vendor-outstanding-report-page .vor-sort-link:hover {
        color: var(--ed-action);
    }

    #vendor-outstanding-report-page .vor-vendor-name {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.35;
    }

    #vendor-outstanding-report-page .vor-vendor-code {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        margin-top: 2px;
    }

    #vendor-outstanding-report-page .vor-bank-meta {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        margin-top: 2px;
        line-height: 1.35;
    }

    #vendor-outstanding-report-page .vor-rfp-link {
        font-weight: 500;
        color: var(--ed-action);
        text-decoration: none;
    }

    #vendor-outstanding-report-page .vor-rfp-link:hover {
        text-decoration: underline;
    }

    #vendor-outstanding-report-page .vor-amount-outstanding {
        font-size: 13px;
        font-weight: 600;
        color: #B91C1C;
    }

    /* Semantic Status Dot Pills */
    #vendor-outstanding-report-page .vor-status-pill {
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

    #vendor-outstanding-report-page .vor-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    #vendor-outstanding-report-page .vor-aging-0_30 {
        background: #ECFDF5;
        color: #15803D;
        border: 1px solid #BBF7D0;
    }
    #vendor-outstanding-report-page .vor-aging-0_30 .vor-status-dot { background: #16A34A; }

    #vendor-outstanding-report-page .vor-aging-31_60 {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
    }
    #vendor-outstanding-report-page .vor-aging-31_60 .vor-status-dot { background: #D97706; }

    #vendor-outstanding-report-page .vor-aging-61_90 {
        background: #FFF7ED;
        color: #C2410C;
        border: 1px solid #FED7AA;
    }
    #vendor-outstanding-report-page .vor-aging-61_90 .vor-status-dot { background: #EA580C; }

    #vendor-outstanding-report-page .vor-aging-gt90 {
        background: #FEF2F2;
        color: #B91C1C;
        border: 1px solid #FECACA;
    }
    #vendor-outstanding-report-page .vor-aging-gt90 .vor-status-dot { background: #DC2626; }

    #vendor-outstanding-report-page .vor-due-meta-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 500;
        line-height: 1.3;
        margin-top: 3px;
        white-space: nowrap;
    }

    #vendor-outstanding-report-page .vor-btn-detail {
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

    #vendor-outstanding-report-page .vor-btn-detail:hover {
        background: #EFF6FF;
        border-color: #BFDBFE;
        color: var(--ed-action-hover);
    }

    /* Footer & Pagination */
    #vendor-outstanding-report-page .vor-table-footer {
        padding: 12px 20px;
        background: var(--ed-surface);
        border-top: 1px solid var(--ed-border);
        border-bottom-left-radius: 10px;
        border-bottom-right-radius: 10px;
    }

    #vendor-outstanding-report-page .vor-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    #vendor-outstanding-report-page .vor-pagination .page-link {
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

    #vendor-outstanding-report-page .vor-pagination .page-link:hover {
        background: var(--ed-surface-muted);
        border-color: var(--ed-border-strong);
        color: var(--ed-text-primary);
    }

    #vendor-outstanding-report-page .vor-pagination .page-item.active .page-link {
        background: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    #vendor-outstanding-report-page .vor-pagination .page-item.disabled .page-link {
        color: #94A3B8;
        background: var(--ed-surface-muted);
        border-color: var(--ed-border);
        pointer-events: none;
    }

    /* Modal */
    #vorSendEmailModal .vor-modal-stat {
        border: 1px solid var(--ed-border, #E2E8F0);
        border-radius: 8px;
        padding: 12px 14px;
        background: #F8FAFC;
        height: 100%;
    }

    #vorSendEmailModal .vor-modal-stat-label {
        font-size: 11.5px;
        font-weight: 500;
        color: #64748B;
    }

    #vorSendEmailModal .vor-modal-stat-value {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 17px;
        font-weight: 600;
        margin-top: 4px;
    }

    @media (max-width: 575.98px) {
        #vendor-outstanding-report-page .vor-header-actions {
            width: 100%;
        }
        #vendor-outstanding-report-page .vor-header-actions .ed-btn {
            flex: 1 1 auto;
        }
    }
</style>
@endpush

@section('content')
@php
    $sortBy = $filters['sort_by'] ?? 'rfp_date';
    $sortDir = $filters['sort_dir'] ?? 'desc';

    $sortUrl = function (string $column) use ($sortBy, $sortDir) {
        $nextDir = ($sortBy === $column && $sortDir === 'desc') ? 'asc' : 'desc';
        return route('travel.finance.outstanding-report.index', array_merge(request()->query(), [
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

    $agingPillClass = function (string $bucket) {
        return match ($bucket) {
            '0_30' => 'vor-aging-0_30',
            '31_60' => 'vor-aging-31_60',
            '61_90' => 'vor-aging-61_90',
            default => 'vor-aging-gt90',
        };
    };

    $hasActiveFilter = !empty($filters['vendor_id'])
        || (!empty($filters['aging_bucket']) && $filters['aging_bucket'] !== 'all')
        || !empty($filters['date_from'])
        || !empty($filters['date_to'])
        || !empty($filters['search']);
@endphp

<div class="container-fluid px-3 px-md-4 py-4" id="vendor-outstanding-report-page">
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span>/</span>
        <a href="{{ route('travel.finance.rfps.index') }}">Finance Monitoring RFP</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Outstanding Report</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Vendor Outstanding Report</h1>
                <span class="ed-meta-chip">
                    <span>Unpaid Payables</span>
                </span>
            </div>
            <p class="ed-page-subtitle">
                Monitoring tagihan RFP vendor yang belum dibayar, rekapitulasi limit kredit, dan analisis umur tagihan.
            </p>
        </div>

        <div class="vor-header-actions">
            <span class="vor-scope-chip">
                <span>Status: <strong class="text-dark">UNPAID ONLY</strong></span>
                @if(!empty($filters['date_from']) || !empty($filters['date_to']))
                    <span class="text-muted">
                        ({{ !empty($filters['date_from']) ? \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') : 'Awal' }}
                        &ndash;
                        {{ !empty($filters['date_to']) ? \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') : 'Sekarang' }})
                    </span>
                @endif
            </span>

            @can('viewVendorOutstandingReport', \App\Models\Travel\TravelRfp::class)
                <button type="button"
                        class="ed-btn ed-btn-primary"
                        id="vor-btn-send-email"
                        data-bs-toggle="modal"
                        data-bs-target="#vorSendEmailModal"
                        title="Pratinjau penerima dan kirim email laporan Outstanding PDF melalui antrean">
                    <i class="bi bi-envelope-paper"></i>
                    <span>Send Email</span>
                </button>
                <a href="{{ route('notification-settings.travel.delivery-logs.index') }}"
                   class="ed-btn ed-btn-quiet"
                   id="vor-btn-delivery-logs"
                   title="Lihat riwayat pengiriman email Vendor Outstanding Report">
                    <i class="bi bi-journal-check"></i>
                    <span>Delivery Log</span>
                </a>
                <a href="{{ route('travel.finance.outstanding-report.export.excel', request()->query()) }}"
                   class="ed-btn ed-btn-export-excel"
                   id="vor-btn-export-excel"
                   title="Export seluruh data sesuai filter aktif ke format Excel (.xlsx)">
                    <i class="bi bi-file-earmark-excel"></i>
                    <span>Export Excel (.xlsx)</span>
                </a>
                <a href="{{ route('travel.finance.outstanding-report.export.pdf', request()->query()) }}"
                   class="ed-btn ed-btn-export-pdf"
                   id="vor-btn-export-pdf"
                   title="Export seluruh data sesuai filter aktif ke format PDF (A4 Landscape)">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>Export PDF</span>
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3" role="alert">
            <div>
                <i class="bi bi-check-circle-fill me-1"></i>
                {{ session('success') }}
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('notification-settings.travel.delivery-logs.index') }}" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-journal-text me-1"></i>Lihat Delivery Log
                </a>
                <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-circle-fill me-1"></i>
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Bagian 1 – Summary Strip -->
    <div class="vor-summary-grid">
        <div class="vor-stat-card vor-stat-card-primary">
            <div>
                <div class="vor-stat-title mb-1">Total Outstanding Payables</div>
                <div class="vor-stat-value" id="summary-total-outstanding">
                    Rp {{ number_format($summary['total_outstanding_amount'] ?? 0, 0, ',', '.') }}
                </div>
            </div>
            <div class="vor-stat-subtext">
                Total kewajiban kas (DPP + PPN) belum dibayar
            </div>
        </div>

        <div class="vor-stat-card">
            <div>
                <div class="vor-stat-title mb-1">Total Unpaid RFPs</div>
                <div class="vor-stat-value" id="summary-total-unpaid-rfp">
                    {{ number_format($summary['total_unpaid_rfp'] ?? 0, 0, ',', '.') }}
                </div>
            </div>
            <div class="vor-stat-subtext">
                Dokumen RFP aktif belum dibayar
            </div>
        </div>

        <div class="vor-stat-card">
            <div>
                <div class="vor-stat-title mb-1">Total Outstanding DPP</div>
                <div class="vor-stat-value" id="summary-total-dpp">
                    Rp {{ number_format($summary['total_outstanding_dpp'] ?? 0, 0, ',', '.') }}
                </div>
            </div>
            <div class="vor-stat-subtext">
                Dasar Pengenaan Pajak belum lunas
            </div>
        </div>

        <div class="vor-stat-card">
            <div>
                <div class="vor-stat-title mb-1">Total Outstanding VAT</div>
                <div class="vor-stat-value" id="summary-total-vat">
                    Rp {{ number_format($summary['total_outstanding_vat'] ?? 0, 0, ',', '.') }}
                </div>
            </div>
            <div class="vor-stat-subtext">
                Pajak Pertambahan Nilai belum lunas
            </div>
        </div>
    </div>

    <!-- Bagian 2 – Filter & Search Toolbar -->
    <div class="vor-panel-card vor-filter-card">
        <form method="GET" action="{{ route('travel.finance.outstanding-report.index') }}" id="filterForm">
            @if(!empty($filters['sort_by']))
                <input type="hidden" name="sort_by" value="{{ $filters['sort_by'] }}">
            @endif
            @if(!empty($filters['sort_dir']))
                <input type="hidden" name="sort_dir" value="{{ $filters['sort_dir'] }}">
            @endif

            <div class="vor-filter-grid">
                <div>
                    <label for="search" class="form-label">Pencarian</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text"
                               name="search"
                               id="search"
                               class="form-control"
                               placeholder="No. RFP atau Invoice..."
                               value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <div>
                    <label for="vendor_id" class="form-label">Vendor</label>
                    <select name="vendor_id" id="vendor_id" class="form-select">
                        <option value="">Semua Vendor</option>
                        @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" {{ (string)($filters['vendor_id'] ?? '') === (string)$vendor->id ? 'selected' : '' }}>
                                {{ $vendor->name }} ({{ $vendor->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="aging_bucket" class="form-label">Aging Bucket</label>
                    <select name="aging_bucket" id="aging_bucket" class="form-select">
                        @foreach($agingBuckets as $bucketKey => $bucketLabel)
                            <option value="{{ $bucketKey }}" {{ ($filters['aging_bucket'] ?? 'all') === $bucketKey ? 'selected' : '' }}>
                                {{ $bucketLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="vor-filter-date-wrap">
                    <label for="date_from" class="form-label">Periode Tanggal RFP</label>
                    <div class="vor-date-range-group">
                        <input type="date"
                               name="date_from"
                               id="date_from"
                               class="form-control"
                               aria-label="Dari Tanggal RFP"
                               value="{{ $filters['date_from'] ?? '' }}">
                        <span class="vor-date-sep">s/d</span>
                        <input type="date"
                               name="date_to"
                               id="date_to"
                               class="form-control"
                               aria-label="Sampai Tanggal RFP"
                               value="{{ $filters['date_to'] ?? '' }}">
                    </div>
                </div>

                <div>
                    <label for="per_page" class="form-label">Tampilkan</label>
                    <select name="per_page" id="per_page" class="form-select">
                        @foreach($allowedPerPage as $pageSize)
                            <option value="{{ $pageSize }}" {{ (int)$perPage === (int)$pageSize ? 'selected' : '' }}>
                                {{ $pageSize }} baris
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="vor-filter-actions-wrap">
                    <div class="vor-filter-footer">
                        <div class="small text-muted">
                            @if($hasActiveFilter)
                                Menampilkan data sesuai filter aktif.
                            @else
                                Menampilkan seluruh tagihan RFP berstatus unpaid.
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('travel.finance.outstanding-report.index') }}" class="ed-btn ed-btn-quiet">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                <span>Reset</span>
                            </a>
                            <button type="submit" class="ed-btn ed-btn-primary">
                                <i class="bi bi-funnel"></i>
                                <span>Apply Filter</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Bagian 3 – Vendor Summary Table (Rekapitulasi per Vendor) -->
    <div class="vor-panel-card mb-4">
        <div class="vor-table-card-header">
            <h2 class="vor-table-title">Rekapitulasi Outstanding per Vendor</h2>
            <span class="vor-table-count ed-mono">{{ $vendorRecap->count() }} vendor</span>
        </div>
        <div class="vor-table-wrap">
            <table class="vor-table">
                <thead>
                    <tr>
                        <th class="ps-3">Vendor</th>
                        <th class="text-end">Credit Limit</th>
                        <th class="text-end">Reserved Credit</th>
                        <th class="text-end">Used Credit</th>
                        <th class="text-end">Available Credit</th>
                        <th class="text-end">Unpaid RFP</th>
                        <th class="text-end">Total Outstanding</th>
                        <th class="pe-3">RFP Date Tertua</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vendorRecap as $recap)
                        <tr>
                            <td class="ps-3">
                                <div class="vor-vendor-name">{{ $recap['vendor_name'] }}</div>
                                <div class="vor-vendor-code ed-mono">{{ $recap['vendor_code'] }}</div>
                                @if(!empty($recap['bank_name']))
                                    <div class="vor-bank-meta">
                                        {{ $recap['bank_name'] }} &middot; {{ $recap['bank_account_number'] }} ({{ $recap['bank_account_holder'] }})
                                    </div>
                                @endif
                            </td>
                            <td class="text-end vor-num">
                                @if($recap['has_credit_limit'])
                                    Rp {{ number_format($recap['credit_limit'], 0, ',', '.') }}
                                @else
                                    <span class="text-muted">Tanpa Limit</span>
                                @endif
                            </td>
                            <td class="text-end vor-num text-secondary">
                                Rp {{ number_format($recap['reserved_credit'], 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num text-secondary">
                                Rp {{ number_format($recap['used_credit'], 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num">
                                @if($recap['has_credit_limit'])
                                    <span class="{{ $recap['available_credit'] <= 0 ? 'text-danger fw-semibold' : 'text-success fw-medium' }}">
                                        Rp {{ number_format($recap['available_credit'], 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end vor-num fw-medium">
                                {{ number_format($recap['unpaid_rfp_count'], 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num vor-amount-outstanding">
                                Rp {{ number_format($recap['total_outstanding'], 0, ',', '.') }}
                            </td>
                            <td class="pe-3">
                                <div class="vor-num fw-medium">{{ \Carbon\Carbon::parse($recap['oldest_rfp_date'])->format('d/m/Y') }}</div>
                                <span class="vor-status-pill {{ $agingPillClass($recap['oldest_aging_bucket']) }} mt-1">
                                    <span class="vor-status-dot"></span>
                                    <span>{{ $recap['oldest_age_days'] }} hari ({{ $recap['oldest_aging_bucket_label'] }})</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                Tidak ada data tagihan outstanding untuk kriteria vendor yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bagian 4 – Detailed Unpaid RFP Table (Rincian Tagihan RFP) -->
    <div class="vor-panel-card mb-4">
        <div class="vor-table-card-header">
            <h2 class="vor-table-title">Rincian Tagihan RFP Unpaid</h2>
            <span class="vor-table-count ed-mono">{{ number_format($rfps->total(), 0, ',', '.') }} dokumen</span>
        </div>
        <div class="vor-table-wrap">
            <table class="vor-table vor-table-rfp">
                <thead>
                    <tr>
                        <th class="ps-3 text-center" style="width: 48px;">No.</th>
                        <th>
                            <a href="{{ $sortUrl('rfp_number') }}" class="vor-sort-link">
                                RFP Number <i class="bi {{ $sortIcon('rfp_number') }}"></i>
                            </a>
                        </th>
                        <th>
                            <a href="{{ $sortUrl('rfp_date') }}" class="vor-sort-link">
                                RFP Date <i class="bi {{ $sortIcon('rfp_date') }}"></i>
                            </a>
                        </th>
                        <th>RFP Age</th>
                        <th>Due Date</th>
                        <th>Vendor</th>
                        <th>
                            <a href="{{ $sortUrl('invoice_number') }}" class="vor-sort-link">
                                Invoice Number <i class="bi {{ $sortIcon('invoice_number') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortUrl('total_dpp') }}" class="vor-sort-link">
                                DPP <i class="bi {{ $sortIcon('total_dpp') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortUrl('vat_amount') }}" class="vor-sort-link">
                                VAT <i class="bi {{ $sortIcon('vat_amount') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortUrl('total_expenses') }}" class="vor-sort-link">
                                Total Expenses <i class="bi {{ $sortIcon('total_expenses') }}"></i>
                            </a>
                        </th>
                        <th>Created By</th>
                        <th class="pe-3 text-center" style="width: 88px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rfps as $index => $rfp)
                        <tr>
                            <td class="ps-3 text-center text-muted vor-num">
                                {{ $rfps->firstItem() + $index }}
                            </td>
                            <td>
                                <a href="{{ route('travel.finance.rfps.show', $rfp) }}" class="vor-rfp-link vor-num">
                                    {{ $rfp->rfp_number }}
                                </a>
                            </td>
                            <td class="vor-num">
                                {{ \Carbon\Carbon::parse($rfp->rfp_date)->format('d/m/Y') }}
                            </td>
                            <td>
                                <span class="vor-status-pill {{ $agingPillClass($rfp->aging_bucket) }}">
                                    <span class="vor-status-dot"></span>
                                    <span>{{ $rfp->age_days }} hari ({{ $rfp->aging_bucket_label }})</span>
                                </span>
                            </td>
                            <td class="vor-num">
                                @php $dueMeta = $rfp->due_status_meta; @endphp
                                @if($rfp->due_date)
                                    <div class="fw-medium">{{ \Carbon\Carbon::parse($rfp->due_date)->format('d/m/Y') }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                                <div>
                                    <span class="badge vor-due-meta-badge {{ $dueMeta['badge_class'] }}">{{ $dueMeta['label'] }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="vor-vendor-name">{{ $rfp->vendor->name ?? '-' }}</div>
                                <div class="vor-vendor-code ed-mono">{{ $rfp->vendor->code ?? '-' }}</div>
                            </td>
                            <td class="vor-num">
                                {{ $rfp->invoice_number }}
                            </td>
                            <td class="text-end vor-num">
                                Rp {{ number_format($rfp->total_dpp, 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num">
                                Rp {{ number_format($rfp->vat_amount, 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num vor-amount-outstanding">
                                Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}
                            </td>
                            <td class="text-secondary">
                                {{ $rfp->creator->employee->full_name ?? ($rfp->creator->username ?? 'GA HO') }}
                            </td>
                            <td class="pe-3 text-center">
                                <a href="{{ route('travel.finance.rfps.show', $rfp) }}" class="vor-btn-detail" title="Lihat Detail RFP &amp; Invoice">
                                    <i class="bi bi-eye"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-5 text-muted">
                                Tidak ada data tagihan RFP unpaid yang ditemukan untuk kriteria filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rfps->total() > 0)
            <div class="vor-table-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted">
                    Menampilkan <span class="ed-mono">{{ $rfps->firstItem() }}&ndash;{{ $rfps->lastItem() }}</span> dari <span class="ed-mono">{{ number_format($rfps->total(), 0, ',', '.') }}</span> dokumen
                </span>
                @if($rfps->hasPages())
                    <div class="vor-pagination">
                        {{ $rfps->onEachSide(1)->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

@can('viewVendorOutstandingReport', \App\Models\Travel\TravelRfp::class)
    @php
        $previewData = $emailRecipientPreview ?? [
            'setting_exists' => false,
            'setting_active' => false,
            'is_deliverable' => false,
            'failure_reason' => 'Konfigurasi notifikasi belum tersedia.',
            'to_snapshots' => [],
            'cc_snapshots' => [],
        ];
        $previewToList = $previewData['to_snapshots'] ?? [];
        $previewCcList = $previewData['cc_snapshots'] ?? [];
        $canSendEmailNow = (bool) ($previewData['is_deliverable'] ?? false);
        $outstandingVendorCount = isset($vendorRecap) ? $vendorRecap->count() : 0;
        $unpaidRfpTotalCount = (int) ($summary['total_unpaid_rfp'] ?? 0);
        $outstandingAmountTotal = (float) ($summary['total_outstanding_amount'] ?? 0);
    @endphp

    <div class="modal fade" id="vorSendEmailModal" tabindex="-1" aria-labelledby="vorSendEmailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border" style="border-color: #E2E8F0; border-radius: 12px;">
                <form method="POST" action="{{ route('travel.finance.outstanding-report.send-email') }}" id="vorSendEmailForm">
                    @csrf
                    <input type="hidden" name="client_request_token" value="{{ $manualSendToken ?? '' }}">
                    <input type="hidden" name="vendor_id" value="{{ $filters['vendor_id'] ?? '' }}">
                    <input type="hidden" name="aging_bucket" value="{{ $filters['aging_bucket'] ?? '' }}">
                    <input type="hidden" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                    <input type="hidden" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                    <input type="hidden" name="search" value="{{ $filters['search'] ?? '' }}">
                    <input type="hidden" name="sort_by" value="{{ $filters['sort_by'] ?? '' }}">
                    <input type="hidden" name="sort_dir" value="{{ $filters['sort_dir'] ?? '' }}">
                    <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 10 }}">

                    <div class="modal-header bg-white border-bottom" style="border-color: #E2E8F0;">
                        <div>
                            <h5 class="modal-title fw-semibold mb-0" style="color: #142B4A;" id="vorSendEmailModalLabel">
                                Konfirmasi Pengiriman Email — Vendor Outstanding Report
                            </h5>
                            <div class="small text-muted mt-1">
                                Periksa ringkasan laporan dan daftar penerima aktif sebelum memasukkan permintaan ke antrean pengiriman.
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        @if(!$canSendEmailNow)
                            <div class="alert alert-danger d-flex align-items-start gap-2 mb-3" id="vorSendBlockedAlert">
                                <i class="bi bi-slash-circle-fill fs-5 mt-1"></i>
                                <div>
                                    @if(!($previewData['setting_exists'] ?? false) || !($previewData['setting_active'] ?? false))
                                        <div class="fw-semibold">Konfigurasi Notification Setting Tidak Aktif</div>
                                        <div class="small">
                                            {{ $previewData['failure_reason'] ?? 'Pengiriman email tidak dapat dilakukan karena konfigurasi Notification Setting sedang dinonaktifkan.' }}
                                        </div>
                                    @else
                                        <div class="fw-semibold">Tidak Terdapat Penerima Utama (TO) Aktif</div>
                                        <div class="small">
                                            {{ $previewData['failure_reason'] ?? 'Pengiriman email tidak dapat dilakukan karena belum ada penerima TO aktif yang terdaftar.' }}
                                        </div>
                                    @endif

                                    @can('notification-setting.view')
                                        <div class="mt-2">
                                            <a href="{{ route('notification-settings.travel.recipients.index') }}" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-gear me-1"></i>Kelola Notification Setting
                                            </a>
                                        </div>
                                    @endcan
                                </div>
                            </div>
                        @endif

                        {{-- Ringkasan Laporan yang Akan Dikirim --}}
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-md-4">
                                <div class="vor-modal-stat">
                                    <div class="vor-modal-stat-label">Vendor Memiliki Outstanding</div>
                                    <div class="vor-modal-stat-value text-dark" id="vor-modal-vendor-count">
                                        {{ number_format($outstandingVendorCount, 0, ',', '.') }} Vendor
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="vor-modal-stat">
                                    <div class="vor-modal-stat-label">Jumlah RFP UNPAID</div>
                                    <div class="vor-modal-stat-value text-primary" id="vor-modal-rfp-count">
                                        {{ number_format($unpaidRfpTotalCount, 0, ',', '.') }} RFP
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="vor-modal-stat">
                                    <div class="vor-modal-stat-label">Total Nilai Outstanding</div>
                                    <div class="vor-modal-stat-value text-danger" id="vor-modal-outstanding-total">
                                        Rp {{ number_format($outstandingAmountTotal, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Informasi Lampiran PDF & Mekanisme Antrean --}}
                        <div class="alert alert-info py-2 px-3 small d-flex align-items-start gap-2 mb-3">
                            <i class="bi bi-file-earmark-pdf-fill text-danger fs-5 mt-1"></i>
                            <div>
                                <strong>Format Lampiran PDF (Asynchronous Queue):</strong>
                                Laporan Vendor Outstanding Report akan dibuat otomatis oleh worker antrean sebagai lampiran <strong>PDF (A4 Landscape)</strong> dan dikirimkan hanya kepada penerima terdaftar di bawah ini (tidak pernah dikirim ke alamat email vendor).
                                @if($unpaidRfpTotalCount === 0)
                                    <div class="mt-1 text-warning-emphasis fw-semibold">
                                        Catatan: Saat ini terdapat 0 RFP UNPAID pada filter aktif. Sesuai kebijakan laporan kosong, worker akan menandai pengiriman sebagai Dilewati (Skipped) apabila tidak ada tagihan UNPAID saat diproses.
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Pratinjau Penerima Aktif (TO & CC) --}}
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold small text-dark">
                                            <span class="badge bg-primary me-1">TO</span> Penerima Utama Aktif
                                        </span>
                                        <span class="badge bg-light text-dark border">{{ count($previewToList) }}</span>
                                    </div>
                                    @if(count($previewToList) > 0)
                                        <ul class="list-unstyled mb-0 small" id="vor-modal-to-list">
                                            @foreach($previewToList as $toRec)
                                                <li class="py-1 border-bottom last-border-0">
                                                    <div class="fw-semibold text-dark">{{ $toRec['name'] ?? $toRec['recipient_name'] ?? '-' }}</div>
                                                    <div class="text-muted font-monospace" style="font-size: 0.78rem;">{{ $toRec['email'] ?? '-' }}</div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="small text-danger fst-italic" id="vor-modal-to-empty">
                                            Belum ada penerima TO aktif. Pengiriman tidak dapat dilakukan.
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold small text-dark">
                                            <span class="badge bg-secondary me-1">CC</span> Penerima Tembusan Aktif
                                        </span>
                                        <span class="badge bg-light text-dark border">{{ count($previewCcList) }}</span>
                                    </div>
                                    @if(count($previewCcList) > 0)
                                        <ul class="list-unstyled mb-0 small" id="vor-modal-cc-list">
                                            @foreach($previewCcList as $ccRec)
                                                <li class="py-1 border-bottom last-border-0">
                                                    <div class="fw-semibold text-dark">{{ $ccRec['name'] ?? $ccRec['recipient_name'] ?? '-' }}</div>
                                                    <div class="text-muted font-monospace" style="font-size: 0.78rem;">{{ $ccRec['email'] ?? '-' }}</div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="small text-muted fst-italic" id="vor-modal-cc-empty">
                                            Tidak ada penerima CC aktif.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light justify-content-between">
                        <div class="small text-muted">
                            @can('notification-setting.view')
                                <a href="{{ route('notification-settings.travel.recipients.index') }}" class="text-decoration-none">
                                    <i class="bi bi-sliders me-1"></i>Ubah Daftar Penerima
                                </a>
                            @endcan
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button type="submit"
                                    class="btn btn-primary btn-sm px-3"
                                    id="vor-btn-confirm-send-email"
                                    @disabled(!$canSendEmailNow)>
                                <span id="vor-send-btn-icon"><i class="bi bi-send-check me-1"></i></span>
                                <span id="vor-send-btn-label">Konfirmasi &amp; Masuk Antrean</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sendForm = document.getElementById('vorSendEmailForm');
    const confirmBtn = document.getElementById('vor-btn-confirm-send-email');
    const btnLabel = document.getElementById('vor-send-btn-label');
    const btnIcon = document.getElementById('vor-send-btn-icon');

    if (sendForm && confirmBtn) {
        let isSubmitting = false;
        sendForm.addEventListener('submit', function (event) {
            if (isSubmitting || confirmBtn.disabled) {
                event.preventDefault();
                return;
            }
            isSubmitting = true;
            confirmBtn.disabled = true;
            if (btnIcon) {
                btnIcon.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>';
            }
            if (btnLabel) {
                btnLabel.textContent = 'Memproses Antrean...';
            }
        });
    }
});
</script>
@endpush
