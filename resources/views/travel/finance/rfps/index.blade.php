@extends('layouts.app')

@section('title', 'Finance — Monitoring RFP & Invoice — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .finance-rfp-shell {
        --ef-navy: #142B4A;
        --ef-action: #2563EB;
        --ef-action-hover: #1D4ED8;
        --ef-action-active: #1E40AF;
        --ef-bg: #F5F7FA;
        --ef-surface: #FFFFFF;
        --ef-surface-muted: #F8FAFC;
        --ef-border: #E2E8F0;
        --ef-border-strong: #CBD5E1;
        --ef-text-primary: #0F172A;
        --ef-text-secondary: #475569;
        --ef-text-muted: #64748B;
        --ef-success: #16A34A;
        --ef-warning: #D97706;
        --ef-danger: #DC2626;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ef-text-primary);
        -webkit-font-smoothing: antialiased;
    }

    .finance-rfp-shell .ef-mono,
    .finance-rfp-shell input[type="date"] {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .finance-rfp-shell .ef-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Header */
    .finance-rfp-shell .ef-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ef-text-muted);
        margin-bottom: 8px;
    }

    .finance-rfp-shell .ef-breadcrumb a {
        color: var(--ef-text-muted);
        text-decoration: none;
        transition: color 150ms ease;
    }

    .finance-rfp-shell .ef-breadcrumb a:hover {
        color: var(--ef-action);
    }

    .finance-rfp-shell .ef-breadcrumb .ef-bc-active {
        color: var(--ef-text-primary);
        font-weight: 500;
    }

    .finance-rfp-shell .ef-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .finance-rfp-shell .ef-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ef-navy);
        margin: 0 0 4px 0;
    }

    .finance-rfp-shell .ef-page-subtitle {
        font-size: 14px;
        color: var(--ef-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    /* Alerts */
    .finance-rfp-shell .ef-alert {
        border-radius: 8px;
        font-size: 13px;
        border: 1px solid transparent;
        margin-bottom: 16px;
    }

    /* Surface Cards */
    .finance-rfp-shell .ef-card {
        background: var(--ef-surface);
        border: 1px solid var(--ef-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .finance-rfp-shell .ef-card:last-child {
        margin-bottom: 0;
    }

    .finance-rfp-shell .ef-card-body {
        padding: 16px 20px;
    }

    .finance-rfp-shell .ef-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ef-border);
        background: var(--ef-surface);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .finance-rfp-shell .ef-card-title-group {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .finance-rfp-shell .ef-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ef-navy);
        margin: 0;
        line-height: 1.35;
    }

    .finance-rfp-shell .ef-count-chip {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: var(--ef-surface-muted);
        border: 1px solid var(--ef-border);
        border-radius: 6px;
        padding: 3px 10px;
        white-space: nowrap;
    }

    .finance-rfp-shell .ef-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ef-text-muted);
    }

    .finance-rfp-shell .ef-scroll-hint.is-visible {
        display: inline-flex;
    }

    /* Buttons */
    .finance-rfp-shell .ef-btn {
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
        flex-shrink: 0;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease;
    }

    .finance-rfp-shell .ef-btn i {
        font-size: 14px;
        line-height: 1;
    }

    .finance-rfp-shell .ef-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .finance-rfp-shell .ef-btn-sm i {
        font-size: 13px;
    }

    .finance-rfp-shell .ef-btn-primary {
        background-color: var(--ef-action);
        border-color: var(--ef-action);
        color: #FFFFFF;
    }

    .finance-rfp-shell .ef-btn-primary:hover {
        background-color: var(--ef-action-hover);
        border-color: var(--ef-action-hover);
        color: #FFFFFF;
    }

    .finance-rfp-shell .ef-btn-primary:active {
        background-color: var(--ef-action-active);
        border-color: var(--ef-action-active);
        color: #FFFFFF;
    }

    .finance-rfp-shell .ef-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .finance-rfp-shell .ef-btn-quiet {
        background-color: var(--ef-surface);
        border-color: var(--ef-border-strong);
        color: #334155;
    }

    .finance-rfp-shell .ef-btn-quiet:hover {
        background-color: var(--ef-surface-muted);
        border-color: #94A3B8;
        color: var(--ef-text-primary);
    }

    .finance-rfp-shell .ef-btn-quiet:active {
        background-color: #F1F5F9;
        border-color: #94A3B8;
        color: var(--ef-text-primary);
    }

    .finance-rfp-shell .ef-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    .finance-rfp-shell .ef-btn-outline-blue {
        background-color: var(--ef-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .finance-rfp-shell .ef-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .finance-rfp-shell .ef-btn-outline-blue:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    .finance-rfp-shell .ef-btn-success {
        background-color: var(--ef-success);
        border-color: var(--ef-success);
        color: #FFFFFF;
    }

    .finance-rfp-shell .ef-btn-success:hover {
        background-color: #15803D;
        border-color: #15803D;
        color: #FFFFFF;
    }

    .finance-rfp-shell .ef-btn-success:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.25);
    }

    /* Filter Form Controls */
    .finance-rfp-shell .ef-filter-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px 14px;
        align-items: end;
    }

    @media (min-width: 768px) {
        .finance-rfp-shell .ef-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .finance-rfp-shell .ef-filter-date-wrap {
            grid-column: 1 / -1;
        }

        .finance-rfp-shell .ef-filter-actions-wrap {
            grid-column: 1 / -1;
        }
    }

    @media (min-width: 1200px) {
        .finance-rfp-shell .ef-filter-grid {
            grid-template-columns: minmax(210px, 1.25fr) minmax(200px, 1.15fr) minmax(150px, 0.85fr) minmax(150px, 0.85fr) minmax(270px, 1.35fr);
        }

        .finance-rfp-shell .ef-filter-date-wrap {
            grid-column: auto;
        }

        .finance-rfp-shell .ef-filter-actions-wrap {
            grid-column: 1 / -1;
        }
    }

    .finance-rfp-shell .form-label {
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
        line-height: 1.35;
    }

    .finance-rfp-shell .form-control,
    .finance-rfp-shell .form-select {
        font-size: 13px;
        color: var(--ef-text-primary);
        background-color: var(--ef-surface);
        border: 1px solid var(--ef-border-strong);
        border-radius: 8px;
        height: 36px;
        min-height: 36px;
        padding: 6px 11px;
        line-height: 1.4;
        box-shadow: none;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .finance-rfp-shell .input-group .form-control {
        height: 36px;
        min-height: 36px;
    }

    .finance-rfp-shell .input-group-text {
        font-size: 12px;
        color: var(--ef-text-muted);
        background-color: var(--ef-surface-muted);
        border: 1px solid var(--ef-border-strong);
        height: 36px;
        padding: 0 10px;
    }

    .finance-rfp-shell .input-group > .form-control:not(:first-child) {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }

    .finance-rfp-shell .input-group > .form-control:not(:last-child) {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
    }

    .finance-rfp-shell .input-group > .input-group-text:first-child {
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
    }

    /* Prevent double carets on Chrome/Edge select */
    .finance-rfp-shell select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding-right: 2.15rem !important;
    }

    .finance-rfp-shell select::picker-icon {
        display: none !important;
        content: none !important;
    }

    .finance-rfp-shell .form-control::placeholder {
        color: #94A3B8;
        font-family: 'Inter', sans-serif;
    }

    .finance-rfp-shell .form-control:focus,
    .finance-rfp-shell .form-select:focus {
        border-color: var(--ef-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        outline: none;
    }

    /* Status Badges (Semantic with 8px indicator dot) */
    .finance-rfp-shell .ef-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.35;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .finance-rfp-shell .ef-pill-compact {
        padding: 2px 8px;
        font-size: 11px;
    }

    .finance-rfp-shell .ef-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .finance-rfp-shell .ef-pill-compact .ef-dot {
        width: 6px;
        height: 6px;
    }

    .finance-rfp-shell .ef-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .finance-rfp-shell .ef-pill-green .ef-dot { background: #16A34A; }
    .finance-rfp-shell .ef-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .finance-rfp-shell .ef-pill-amber .ef-dot { background: #D97706; }
    .finance-rfp-shell .ef-pill-red { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .finance-rfp-shell .ef-pill-red .ef-dot { background: #DC2626; }
    .finance-rfp-shell .ef-pill-sky { background: #F0F9FF; color: #0369A1; border-color: #BAE6FD; }
    .finance-rfp-shell .ef-pill-sky .ef-dot { background: #0284C7; }
    .finance-rfp-shell .ef-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .finance-rfp-shell .ef-pill-slate .ef-dot { background: #64748B; }

    /* Table */
    .finance-rfp-shell .ef-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .finance-rfp-shell .ef-table {
        width: 100%;
        min-width: 1360px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .finance-rfp-shell .ef-table thead th {
        background: var(--ef-surface-muted);
        color: var(--ef-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 10px 12px;
        border-bottom: 1px solid var(--ef-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .finance-rfp-shell .ef-table tbody td {
        padding: 11px 12px;
        font-size: 13px;
        color: var(--ef-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .finance-rfp-shell .ef-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .finance-rfp-shell .ef-table tbody tr:hover td {
        background-color: #F8FAFC;
    }

    .finance-rfp-shell .ef-rfp-link {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 13px;
        font-weight: 600;
        color: var(--ef-action);
        text-decoration: none;
        white-space: nowrap;
    }

    .finance-rfp-shell .ef-rfp-link:hover {
        color: var(--ef-action-hover);
        text-decoration: underline;
    }

    .finance-rfp-shell .ef-vendor-name {
        font-size: 13px;
        font-weight: 500;
        color: var(--ef-text-primary);
        line-height: 1.35;
    }

    .finance-rfp-shell .ef-vendor-code {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-size: 12px;
        color: var(--ef-text-muted);
        margin-top: 2px;
    }

    .finance-rfp-shell .ef-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ef-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 16px !important;
    }

    .finance-rfp-shell .ef-table thead th.ef-col-sticky-action {
        background: var(--ef-surface-muted);
    }

    .finance-rfp-shell .ef-table tbody tr:hover td.ef-col-sticky-action {
        background: #F8FAFC;
    }

    .finance-rfp-shell .ef-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    /* Footer / Pagination */
    .finance-rfp-shell .ef-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ef-border);
        background: var(--ef-surface);
    }

    .finance-rfp-shell .ef-per-page-select {
        height: 32px !important;
        min-height: 32px !important;
        font-size: 12.5px !important;
        padding: 4px 28px 4px 10px !important;
        width: auto;
        min-width: 68px;
    }

    .finance-rfp-shell .pagination {
        gap: 4px;
        margin: 0;
    }

    .finance-rfp-shell .page-link {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12.5px;
        color: #334155;
        border: 1px solid var(--ef-border-strong);
        border-radius: 6px !important;
        padding: 5px 10px;
        line-height: 1.3;
    }

    .finance-rfp-shell .page-item.active .page-link {
        background-color: var(--ef-action);
        border-color: var(--ef-action);
        color: #FFFFFF;
    }

    .finance-rfp-shell .page-item.disabled .page-link {
        background-color: var(--ef-surface-muted);
        border-color: var(--ef-border);
        color: #94A3B8;
    }

    /* Modal Refinement */
    .finance-rfp-shell .ef-modal-content {
        border: 1px solid var(--ef-border);
        border-radius: 10px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
        overflow: hidden;
    }

    .finance-rfp-shell .ef-modal-header {
        background: var(--ef-surface);
        border-bottom: 1px solid var(--ef-border);
        padding: 14px 20px;
    }

    .finance-rfp-shell .ef-modal-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ef-navy);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .finance-rfp-shell .ef-modal-body {
        padding: 18px 20px;
        font-size: 13.5px;
    }

    .finance-rfp-shell .ef-modal-footer {
        background: var(--ef-surface-muted);
        border-top: 1px solid var(--ef-border);
        padding: 12px 20px;
        gap: 8px;
    }

    @media (max-width: 575.98px) {
        .finance-rfp-shell .ef-filter-actions {
            flex-direction: column-reverse;
            align-items: stretch !important;
        }

        .finance-rfp-shell .ef-filter-actions .ef-btn {
            width: 100%;
        }

        .finance-rfp-shell .ef-card-header,
        .finance-rfp-shell .ef-card-body,
        .finance-rfp-shell .ef-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 finance-rfp-shell">
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ef-breadcrumb">
        <a href="{{ route('travel.requests.index') }}">Travel Management</a>
        <span>/</span>
        <span class="ef-bc-active" aria-current="page">Finance Monitoring RFP &amp; Invoice</span>
    </nav>

    {{-- Page Header --}}
    <div class="ef-page-header">
        <div>
            <h1 class="ef-page-title">Finance — Monitoring RFP &amp; Invoice</h1>
            <p class="ef-page-subtitle">Pemantauan tagihan vendor, status pembayaran, jatuh tempo, dan konfirmasi pelunasan pada tingkat RFP/Invoice.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show ef-alert" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show ef-alert" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> Terjadi kesalahan:
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Filter & Search Card --}}
    <div class="ef-card">
        <div class="ef-card-body">
            <form method="GET" action="{{ route('travel.finance.rfps.index') }}" class="ef-filter-grid" id="financeRfpFilterForm">
                <input type="hidden" name="per_page" value="{{ $perPage ?? 10 }}">

                <div>
                    <label for="filter_search" class="form-label">Pencarian</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="filter_search" name="search" class="form-control" placeholder="Cari No. RFP / No. Invoice..." value="{{ request('search') }}">
                    </div>
                </div>

                <div>
                    <label for="filter_vendor_id" class="form-label">Vendor</label>
                    <select id="filter_vendor_id" name="vendor_id" class="form-select">
                        <option value="">Semua Vendor</option>
                        @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" {{ (string) request('vendor_id') === (string) $vendor->id ? 'selected' : '' }}>
                                {{ $vendor->name }} ({{ $vendor->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_status" class="form-label">Payment Status</label>
                    <select id="filter_status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    </select>
                </div>

                <div>
                    <label for="filter_due_status" class="form-label">Due Status</label>
                    <select id="filter_due_status" name="due_status" class="form-select">
                        <option value="">Semua</option>
                        <option value="overdue" {{ request('due_status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                        <option value="due_today" {{ request('due_status') === 'due_today' ? 'selected' : '' }}>Due Today</option>
                        <option value="upcoming" {{ request('due_status') === 'upcoming' ? 'selected' : '' }}>Upcoming</option>
                        <option value="no_due_date" {{ request('due_status') === 'no_due_date' ? 'selected' : '' }}>No Due Date</option>
                    </select>
                </div>

                <div class="ef-filter-date-wrap">
                    <label class="form-label">Periode Tanggal RFP</label>
                    <div class="input-group">
                        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="Dari Tanggal" aria-label="Dari Tanggal RFP">
                        <span class="input-group-text">s/d</span>
                        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" title="Sampai Tanggal" aria-label="Sampai Tanggal RFP">
                    </div>
                </div>

                <div class="ef-filter-actions-wrap d-flex justify-content-end gap-2 ef-filter-actions">
                    <a href="{{ route('travel.finance.rfps.index') }}" class="ef-btn ef-btn-quiet">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                    <button type="submit" class="ef-btn ef-btn-primary">
                        <i class="bi bi-funnel"></i>
                        <span>Terapkan Filter</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Data Table Card --}}
    <div class="ef-card">
        <div class="ef-card-header">
            <div class="ef-card-title-group">
                <h2 class="ef-card-title">Daftar Tagihan RFP &amp; Invoice Finance</h2>
                <span class="ef-count-chip">Total: {{ $rfps->total() }} RFP</span>
            </div>

            <span class="ef-scroll-hint" id="financeRfpScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Geser tabel ke kanan untuk melihat seluruh kolom</span>
            </span>
        </div>

        <div class="ef-table-wrap" id="financeRfpTableWrap">
            <table class="ef-table" id="financeRfpTable">
                <thead>
                    <tr>
                        <th style="width: 48px; padding-left: 20px;" class="text-center">No.</th>
                        <th>No. RFP</th>
                        <th>RFP Date</th>
                        <th>Due Date</th>
                        <th>Invoice Number</th>
                        <th style="min-width: 170px;">Cost Center</th>
                        <th style="min-width: 220px;">Vendor</th>
                        <th class="text-end">Total DPP</th>
                        <th class="text-end">VAT / PPN</th>
                        <th class="text-end">Total Invoice</th>
                        <th class="text-center">Payment Status</th>
                        <th class="text-center">Paid Date</th>
                        <th class="ef-col-sticky-action" style="width: 165px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rfps as $index => $rfp)
                        @php
                            $statusPillCls = match ($rfp->status) {
                                'paid' => 'ef-pill-green',
                                'unpaid' => 'ef-pill-amber',
                                'cancelled' => 'ef-pill-red',
                                default => 'ef-pill-slate',
                            };
                            $dueMeta = $rfp->due_status_meta;
                            $duePillCls = match ($dueMeta['key'] ?? null) {
                                'overdue' => 'ef-pill-red',
                                'due_today' => 'ef-pill-amber',
                                'upcoming' => 'ef-pill-sky',
                                default => 'ef-pill-slate',
                            };
                        @endphp
                        <tr>
                            <td class="text-center ef-mono text-muted" style="padding-left: 20px;">
                                {{ $rfps->firstItem() + $index }}
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('travel.finance.rfps.show', $rfp) }}" class="ef-rfp-link">
                                    {{ $rfp->rfp_number }}
                                </a>
                            </td>
                            <td class="ef-mono text-nowrap" style="font-size: 12.5px; color: #334155;">
                                {{ $rfp->rfp_date->format('d/m/Y') }}
                            </td>
                            <td class="text-nowrap">
                                @if($rfp->due_date)
                                    <div class="ef-mono fw-medium" style="font-size: 12.5px; color: #0F172A;">{{ $rfp->due_date->format('d/m/Y') }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                                @if($rfp->status === 'unpaid')
                                    <div class="mt-1">
                                        <span class="ef-pill ef-pill-compact {{ $duePillCls }}">
                                            <span class="ef-dot"></span>
                                            <span>{{ $dueMeta['label'] }}</span>
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="ef-mono fw-medium text-nowrap" style="font-size: 12.5px; color: #0F172A;">
                                {{ $rfp->invoice_number }}
                            </td>
                            <td style="font-size: 13px; color: #334155;">
                                {{ $rfp->cost_center_display }}
                            </td>
                            <td style="min-width: 220px;">
                                <div class="ef-vendor-name">{{ $rfp->vendor->name ?? '-' }}</div>
                                <div class="ef-vendor-code">{{ $rfp->vendor->code ?? '-' }}</div>
                            </td>
                            <td class="text-end ef-mono text-nowrap" style="font-size: 13px; color: #334155;">
                                Rp {{ number_format($rfp->total_dpp, 0, ',', '.') }}
                            </td>
                            <td class="text-end ef-mono text-muted text-nowrap" style="font-size: 12.5px;">
                                Rp {{ number_format($rfp->vat_amount, 0, ',', '.') }}
                            </td>
                            <td class="text-end ef-mono fw-semibold text-nowrap" style="font-size: 13px; color: #142B4A;">
                                Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="ef-pill {{ $statusPillCls }}">
                                    <span class="ef-dot"></span>
                                    <span>{{ strtoupper($rfp->status) }}</span>
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                @if($rfp->status === 'paid')
                                    @if($rfp->paid_at)
                                        <span class="ef-mono fw-medium" style="font-size: 12.5px; color: #15803D;">{{ $rfp->paid_at->format('d/m/Y H:i') }}</span>
                                    @else
                                        <span class="text-muted fst-italic" style="font-size: 12px;">Data tidak tersedia</span>
                                    @endif
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="ef-col-sticky-action">
                                <div class="ef-action-group">
                                    <a href="{{ route('travel.finance.rfps.show', $rfp) }}" class="ef-btn ef-btn-sm ef-btn-outline-blue" title="Lihat Detail & Travel Orders">
                                        <i class="bi bi-eye"></i>
                                        <span>Detail</span>
                                    </a>

                                    @if($rfp->status === 'unpaid')
                                        @can('markAsPaid', $rfp)
                                            <button type="button" class="ef-btn ef-btn-sm ef-btn-success" data-bs-toggle="modal" data-bs-target="#markAsPaidModal{{ $rfp->id }}" title="Konfirmasi Pembayaran Lunas">
                                                <i class="bi bi-check2-circle"></i>
                                                <span>Paid</span>
                                            </button>
                                        @endcan
                                    @endif
                                </div>

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                Belum ada data RFP yang sesuai dengan kriteria filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Dynamic Server-Side Pagination Footer --}}
        <div class="ef-card-footer">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="text-muted ef-mono" style="font-size: 12px;">
                        @if($rfps->total() > 0)
                            Showing {{ $rfps->firstItem() }}–{{ $rfps->lastItem() }} of {{ $rfps->total() }} records
                        @else
                            Showing 0–0 of 0 records
                        @endif
                    </div>

                    <form method="GET" action="{{ route('travel.finance.rfps.index') }}" class="d-inline-flex align-items-center gap-2 mb-0">
                        @foreach(request()->except(['per_page', 'page']) as $k => $v)
                            @if(filled($v))
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <label for="per_page_select" class="small text-muted text-nowrap mb-0">Show</label>
                        <select name="per_page" id="per_page_select" class="form-select form-select-sm ef-per-page-select" onchange="this.form.submit()">
                            @foreach([5, 10, 25, 50, 100] as $opt)
                                <option value="{{ $opt }}" {{ $perPage == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span class="small text-muted text-nowrap">entries</span>
                    </form>
                </div>

                <div>
                    <nav aria-label="Finance RFP Pagination">
                        <ul class="pagination pagination-sm">
                            @if ($rfps->onFirstPage())
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link">Previous</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $rfps->previousPageUrl() }}" rel="prev">Previous</a>
                                </li>
                            @endif

                            @if ($rfps->lastPage() <= 1)
                                <li class="page-item active" aria-current="page"><span class="page-link">1</span></li>
                            @else
                                @foreach ($rfps->onEachSide(1)->links()->elements as $element)
                                    @if (is_string($element))
                                        <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                                    @endif

                                    @if (is_array($element))
                                        @foreach ($element as $page => $url)
                                            @if ($page == $rfps->currentPage())
                                                <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                                            @else
                                                <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                                            @endif
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif

                            @if ($rfps->hasMorePages())
                                <li class="page-item">
                                    <a class="page-link" href="{{ $rfps->nextPageUrl() }}" rel="next">Next</a>
                                </li>
                            @else
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link">Next</span>
                                </li>
                            @endif
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    {{-- Mark-as-paid modals: rendered outside the table/card so no sticky or overflow stacking context traps them under .modal-backdrop --}}
    @foreach($rfps as $rfp)
                                @if($rfp->status === 'unpaid')
                                    @can('markAsPaid', $rfp)
                                        <!-- Modal Konfirmasi Mark as Paid -->
                                        <div class="modal fade text-start" id="markAsPaidModal{{ $rfp->id }}" tabindex="-1" aria-labelledby="markAsPaidModalLabel{{ $rfp->id }}" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content ef-modal-content">
                                                    <form method="POST" action="{{ route('travel.finance.rfps.mark-as-paid', $rfp) }}">
                                                        @csrf
                                                        <div class="modal-header ef-modal-header">
                                                            <h6 class="modal-title ef-modal-title" id="markAsPaidModalLabel{{ $rfp->id }}">
                                                                <i class="bi bi-check2-circle text-success"></i>
                                                                <span>Konfirmasi Pembayaran RFP</span>
                                                            </h6>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body ef-modal-body">
                                                            <div class="alert alert-light border py-2 px-3 small mb-3" style="background-color: #F8FAFC; color: #334155;">
                                                                <i class="bi bi-info-circle text-primary me-1"></i> Anda akan mengonfirmasi bahwa tagihan vendor pada RFP ini telah dibayarkan lunas oleh Finance.
                                                            </div>

                                                            <dl class="row mb-3 small">
                                                                <dt class="col-sm-4 text-muted fw-medium">No. RFP</dt>
                                                                <dd class="col-sm-8 ef-mono fw-semibold text-dark">{{ $rfp->rfp_number }}</dd>

                                                                <dt class="col-sm-4 text-muted fw-medium">No. Invoice</dt>
                                                                <dd class="col-sm-8 ef-mono text-dark">{{ $rfp->invoice_number }}</dd>

                                                                <dt class="col-sm-4 text-muted fw-medium">Vendor</dt>
                                                                <dd class="col-sm-8 fw-medium text-dark">{{ $rfp->vendor->name ?? '-' }}</dd>

                                                                <dt class="col-sm-4 text-muted fw-medium">Total Tagihan</dt>
                                                                <dd class="col-sm-8 ef-mono fw-semibold" style="color: #15803D; font-size: 14px;">
                                                                    Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}
                                                                </dd>
                                                            </dl>

                                                            <div class="mb-1">
                                                                <label for="notes_{{ $rfp->id }}" class="form-label">Catatan Pembayaran (Opsional)</label>
                                                                <textarea name="notes" id="notes_{{ $rfp->id }}" class="form-control" style="height: auto;" rows="3" placeholder="Contoh: Transfer via Mandiri Giro, Ref No. TRX-998234"></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer ef-modal-footer">
                                                            <button type="button" class="ef-btn ef-btn-quiet" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="ef-btn ef-btn-success">
                                                                <i class="bi bi-check-circle"></i>
                                                                <span>Konfirmasi Lunas (Mark as Paid)</span>
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endcan
                                @endif
    @endforeach
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('financeRfpTableWrap');
    const hint = document.getElementById('financeRfpScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        const overflows = wrap.scrollWidth > wrap.clientWidth + 2;
        hint.classList.toggle('is-visible', overflows);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
