@extends('layouts.app')

@section('title', 'RFP & Invoice Management — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .travel-rfp-index-shell {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
    }

    .travel-rfp-index-shell .ri-mono,
    .travel-rfp-index-shell input[type="date"] {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Header */
    .travel-rfp-index-shell .ri-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: #64748b;
        margin-bottom: 8px;
    }

    .travel-rfp-index-shell .ri-breadcrumb a {
        color: #64748b;
        text-decoration: none;
        transition: color 150ms ease;
    }

    .travel-rfp-index-shell .ri-breadcrumb a:hover {
        color: #2563eb;
    }

    .travel-rfp-index-shell .ri-breadcrumb .ri-bc-active {
        color: #0f172a;
        font-weight: 500;
    }

    .travel-rfp-index-shell .ri-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .travel-rfp-index-shell .ri-page-title {
        font-size: 21px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.3;
        color: #0f172a;
        margin: 0 0 4px 0;
    }

    .travel-rfp-index-shell .ri-page-subtitle {
        font-size: 13px;
        color: #64748b;
        line-height: 1.5;
        margin: 0;
    }

    .travel-rfp-index-shell .ri-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Buttons — Aligned with EIMS /travel/bookings & /travel/orders */
    .travel-rfp-index-shell .ri-btn {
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

    .travel-rfp-index-shell .ri-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .travel-rfp-index-shell .ri-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 7px;
    }

    .travel-rfp-index-shell .ri-btn-primary {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .travel-rfp-index-shell .ri-btn-primary:hover {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    .travel-rfp-index-shell .ri-btn-primary:active {
        background-color: #1e40af;
        border-color: #1e40af;
        color: #ffffff;
    }

    .travel-rfp-index-shell .ri-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .travel-rfp-index-shell .ri-btn-quiet {
        background-color: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }

    .travel-rfp-index-shell .ri-btn-quiet:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .travel-rfp-index-shell .ri-btn-quiet:active {
        background-color: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .travel-rfp-index-shell .ri-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    .travel-rfp-index-shell .ri-btn-outline-blue {
        background-color: #ffffff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .travel-rfp-index-shell .ri-btn-outline-blue:hover {
        background-color: #eff6ff;
        border-color: #93c5fd;
        color: #1e40af;
    }

    .travel-rfp-index-shell .ri-btn-outline-blue:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    /* Surface Cards */
    .travel-rfp-index-shell .ri-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .travel-rfp-index-shell .ri-card:last-child {
        margin-bottom: 0;
    }

    .travel-rfp-index-shell .ri-card-body {
        padding: 16px 20px;
    }

    .travel-rfp-index-shell .ri-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .travel-rfp-index-shell .ri-card-title-group {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .travel-rfp-index-shell .ri-card-title {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
        line-height: 1.4;
    }

    .travel-rfp-index-shell .ri-count-chip {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 2px 10px;
        white-space: nowrap;
    }

    .travel-rfp-index-shell .ri-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #64748b;
    }

    .travel-rfp-index-shell .ri-scroll-hint.is-visible {
        display: inline-flex;
    }

    /* Filter Grid */
    .travel-rfp-index-shell .ri-filter-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px 14px;
        align-items: end;
    }

    @media (min-width: 768px) {
        .travel-rfp-index-shell .ri-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .travel-rfp-index-shell .ri-filter-actions-wrap {
            grid-column: 1 / -1;
        }
    }

    @media (min-width: 1200px) {
        .travel-rfp-index-shell .ri-filter-grid {
            grid-template-columns: minmax(190px, 1.15fr) minmax(170px, 1fr) minmax(160px, 0.9fr) minmax(280px, 1.45fr);
        }

        .travel-rfp-index-shell .ri-filter-actions-wrap {
            grid-column: 1 / -1;
        }
    }

    /* Filter Form Controls */
    .travel-rfp-index-shell .form-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
        line-height: 1.35;
    }

    .travel-rfp-index-shell .form-control,
    .travel-rfp-index-shell .form-select {
        font-size: 13px;
        color: #0f172a;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        height: 36px;
        min-height: 36px;
        padding: 6px 11px;
        line-height: 1.4;
        box-shadow: none;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .travel-rfp-index-shell .input-group .form-control {
        height: 36px;
        min-height: 36px;
    }

    .travel-rfp-index-shell .input-group-text {
        font-size: 12.5px;
        color: #64748b;
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        height: 36px;
        padding: 0 10px;
    }

    .travel-rfp-index-shell .input-group > .form-control:not(:first-child) {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }

    .travel-rfp-index-shell .input-group > .form-control:not(:last-child) {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
    }

    .travel-rfp-index-shell .input-group > .input-group-text:first-child {
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
    }

    /* Fix double dropdown carets on Chrome/Edge customizable select */
    .travel-rfp-index-shell select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding-right: 2.15rem !important;
    }

    .travel-rfp-index-shell select::picker-icon {
        display: none !important;
        content: none !important;
    }

    .travel-rfp-index-shell .form-control::placeholder {
        color: #94a3b8;
        font-family: 'Inter', sans-serif;
    }

    .travel-rfp-index-shell .form-control:focus,
    .travel-rfp-index-shell .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        outline: none;
    }

    /* Pills (8px dot signature) */
    .travel-rfp-index-shell .ri-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.4;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .travel-rfp-index-shell .ri-pill-compact {
        padding: 2px 8px;
        font-size: 11px;
    }

    .travel-rfp-index-shell .ri-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .travel-rfp-index-shell .ri-pill-compact .ri-dot {
        width: 6px;
        height: 6px;
    }

    .travel-rfp-index-shell .ri-pill-green { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .travel-rfp-index-shell .ri-pill-green .ri-dot { background: #16a34a; }
    .travel-rfp-index-shell .ri-pill-amber { background: #fffbeb; color: #b45309; border-color: #fde68a; }
    .travel-rfp-index-shell .ri-pill-amber .ri-dot { background: #d97706; }
    .travel-rfp-index-shell .ri-pill-red { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .travel-rfp-index-shell .ri-pill-red .ri-dot { background: #dc2626; }
    .travel-rfp-index-shell .ri-pill-sky { background: #f0f9ff; color: #0369a1; border-color: #bae6fd; }
    .travel-rfp-index-shell .ri-pill-sky .ri-dot { background: #0284c7; }
    .travel-rfp-index-shell .ri-pill-slate { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
    .travel-rfp-index-shell .ri-pill-slate .ri-dot { background: #64748b; }

    /* Table */
    .travel-rfp-index-shell .ri-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .travel-rfp-index-shell .ri-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .travel-rfp-index-shell .ri-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        padding: 10px 12px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        vertical-align: middle;
    }

    .travel-rfp-index-shell .ri-table tbody td {
        padding: 11px 12px;
        font-size: 13px;
        color: #0f172a;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .travel-rfp-index-shell .ri-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .travel-rfp-index-shell .ri-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .travel-rfp-index-shell .ri-rfp-link {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12.5px;
        font-weight: 600;
        color: #2563eb;
        text-decoration: none;
        white-space: nowrap;
    }

    .travel-rfp-index-shell .ri-rfp-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }

    .travel-rfp-index-shell .ri-col-sticky-action {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 16px !important;
    }

    .travel-rfp-index-shell .ri-table thead th.ri-col-sticky-action {
        background: #f8fafc;
    }

    .travel-rfp-index-shell .ri-table tbody tr:hover td.ri-col-sticky-action {
        background: #f8fafc;
    }

    /* Footer / Pagination */
    .travel-rfp-index-shell .ri-card-footer {
        padding: 12px 20px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
    }

    .travel-rfp-index-shell .ri-per-page-select {
        height: 32px !important;
        min-height: 32px !important;
        font-size: 12.5px !important;
        padding: 4px 28px 4px 10px !important;
        width: auto;
        min-width: 68px;
    }

    .travel-rfp-index-shell .pagination {
        gap: 4px;
        margin: 0;
    }

    .travel-rfp-index-shell .page-link {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12.5px;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 7px !important;
        padding: 5px 10px;
        line-height: 1.3;
    }

    .travel-rfp-index-shell .page-item.active .page-link {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .travel-rfp-index-shell .page-item.disabled .page-link {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        color: #94a3b8;
    }

    @media (max-width: 575.98px) {
        .travel-rfp-index-shell .ri-header-actions {
            width: 100%;
            flex-direction: column;
            align-items: stretch;
        }

        .travel-rfp-index-shell .ri-header-actions .ri-btn {
            width: 100%;
        }

        .travel-rfp-index-shell .ri-filter-actions {
            flex-direction: column-reverse;
            align-items: stretch !important;
        }

        .travel-rfp-index-shell .ri-filter-actions .ri-btn {
            width: 100%;
        }

        .travel-rfp-index-shell .ri-card-header,
        .travel-rfp-index-shell .ri-card-body,
        .travel-rfp-index-shell .ri-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 travel-rfp-index-shell">
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ri-breadcrumb">
        <span>Travel Management</span>
        @can('viewAny', \App\Models\Travel\TravelOrder::class)
            <span>/</span>
            <a href="{{ route('travel.orders.index') }}">Travel Orders</a>
        @endcan
        <span>/</span>
        <span class="ri-bc-active">RFP &amp; Invoice</span>
    </nav>

    {{-- Page Header --}}
    <div class="ri-page-header">
        <div>
            <h1 class="ri-page-title">GA HO RFP &amp; Invoice Management</h1>
            <p class="ri-page-subtitle">Pengelolaan pengelompokan Travel Order ke dalam Request for Payment (RFP) dan penagihan invoice vendor.</p>
        </div>
        <div class="ri-header-actions">
            @can('viewAny', \App\Models\Travel\TravelOrder::class)
                <a href="{{ route('travel.orders.index') }}" class="ri-btn ri-btn-quiet">
                    <i class="bi bi-receipt"></i>
                    <span>Ke Travel Orders</span>
                </a>
            @endcan
            @can('create', \App\Models\Travel\TravelRfp::class)
                <a href="{{ route('travel.rfps.create') }}" class="ri-btn ri-btn-primary">
                    <i class="bi bi-plus-lg"></i>
                    <span>Add RFP</span>
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 10px; font-size: 13px;">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Filter & Search Card --}}
    <div class="ri-card">
        <div class="ri-card-body">
            <form method="GET" action="{{ route('travel.rfps.index') }}" class="ri-filter-grid" id="rfpFilterForm">
                <input type="hidden" name="per_page" value="{{ $perPage ?? 10 }}">

                <div>
                    <label class="form-label">Pencarian</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Cari No. RFP / No. Invoice..." value="{{ request('search') }}">
                    </div>
                </div>

                <div>
                    <label class="form-label">Vendor Rekanan</label>
                    <select name="vendor_id" class="form-select">
                        <option value="">Semua Vendor</option>
                        @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" {{ (string) request('vendor_id') === (string) $vendor->id ? 'selected' : '' }}>
                                {{ $vendor->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label">Status Pembayaran</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid (Belum Bayar)</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid (Lunas)</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled (Batal)</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">Periode Tanggal RFP</label>
                    <div class="input-group">
                        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="Dari Tanggal">
                        <span class="input-group-text">s/d</span>
                        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" title="Sampai Tanggal">
                    </div>
                </div>

                <div class="ri-filter-actions-wrap d-flex justify-content-end gap-2 ri-filter-actions">
                    <a href="{{ route('travel.rfps.index') }}" class="ri-btn ri-btn-quiet">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                    <button type="submit" class="ri-btn ri-btn-quiet">
                        <i class="bi bi-funnel"></i>
                        <span>Terapkan Filter</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Data Table Card --}}
    <div class="ri-card">
        <div class="ri-card-header">
            <div class="ri-card-title-group">
                <h2 class="ri-card-title">Daftar Dokumen RFP &amp; Invoice</h2>
                <span class="ri-count-chip">Total: {{ $rfps->total() }} RFP</span>
            </div>

            <span class="ri-scroll-hint" id="rfpScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Geser tabel ke kanan untuk melihat seluruh kolom</span>
            </span>
        </div>

        <div class="ri-table-wrap" id="rfpTableWrap">
            <table class="ri-table" id="rfpTable">
                <thead>
                    <tr>
                        <th style="width: 48px; padding-left: 20px;" class="text-center">No.</th>
                        <th>No. RFP</th>
                        <th>RFP Date</th>
                        <th>Due Date</th>
                        <th>Invoice Number</th>
                        <th class="text-center">Upload Invoice</th>
                        <th>Rekanan Vendor</th>
                        <th>Kode Vendor</th>
                        <th class="text-center">Jumlah Order</th>
                        <th class="text-end">Total DPP</th>
                        <th class="text-end">VAT / PPN</th>
                        <th class="text-end">Total Expenses</th>
                        <th class="text-center">Status</th>
                        <th class="ri-col-sticky-action">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rfps as $index => $rfp)
                        @php
                            $statusPillCls = match ($rfp->status) {
                                'paid' => 'ri-pill-green',
                                'unpaid' => 'ri-pill-amber',
                                'cancelled' => 'ri-pill-red',
                                default => 'ri-pill-slate',
                            };
                            $hasInvoiceFile = !empty($rfp->invoice_file_path) && \Illuminate\Support\Facades\Storage::disk('local')->exists($rfp->invoice_file_path);
                            $dueMeta = $rfp->due_status_meta;
                            $duePillCls = match ($dueMeta['key'] ?? null) {
                                'overdue' => 'ri-pill-red',
                                'due_today' => 'ri-pill-amber',
                                'upcoming' => 'ri-pill-sky',
                                default => 'ri-pill-slate',
                            };
                        @endphp
                        <tr>
                            <td class="text-center ri-mono text-muted" style="padding-left: 20px;">
                                {{ $rfps->firstItem() + $index }}
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('travel.rfps.show', $rfp) }}" class="ri-rfp-link">
                                    {{ $rfp->rfp_number }}
                                </a>
                            </td>
                            <td class="ri-mono text-nowrap" style="font-size: 12.5px; color: #334155;">
                                {{ $rfp->rfp_date->format('d/m/Y') }}
                            </td>
                            <td class="text-nowrap">
                                @if($rfp->due_date)
                                    <div class="ri-mono fw-medium" style="font-size: 12.5px;">{{ $rfp->due_date->format('d/m/Y') }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                                @if($rfp->status === 'unpaid')
                                    <div class="mt-1">
                                        <span class="ri-pill ri-pill-compact {{ $duePillCls }}">
                                            <span class="ri-dot"></span>
                                            <span>{{ $dueMeta['label'] }}</span>
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="ri-mono fw-medium text-nowrap" style="font-size: 12.5px;">
                                {{ $rfp->invoice_number }}
                            </td>
                            <td class="text-center text-nowrap">
                                @if($hasInvoiceFile)
                                    <span class="ri-pill ri-pill-compact ri-pill-green">
                                        <span class="ri-dot"></span>
                                        <span>TERLAMPIR</span>
                                    </span>
                                @else
                                    <span class="ri-pill ri-pill-compact ri-pill-slate">
                                        <span class="ri-dot"></span>
                                        <span>TIDAK TERLAMPIR</span>
                                    </span>
                                @endif
                            </td>
                            <td class="fw-medium" style="min-width: 145px;">
                                {{ $rfp->vendor->name ?? '-' }}
                            </td>
                            <td class="ri-mono text-muted text-nowrap" style="font-size: 12.5px;">
                                {{ $rfp->vendor->code ?? '-' }}
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="ri-count-chip">
                                    {{ $rfp->travelOrders->count() }} Order
                                </span>
                            </td>
                            <td class="text-end ri-mono text-nowrap" style="font-size: 12.5px;">
                                Rp {{ number_format($rfp->total_dpp, 0, ',', '.') }}
                            </td>
                            <td class="text-end ri-mono text-muted text-nowrap" style="font-size: 12.5px;">
                                Rp {{ number_format($rfp->vat_amount, 0, ',', '.') }}
                            </td>
                            <td class="text-end ri-mono fw-semibold text-nowrap" style="color: #0f172a;">
                                Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="ri-pill {{ $statusPillCls }}">
                                    <span class="ri-dot"></span>
                                    <span>{{ strtoupper($rfp->status) }}</span>
                                </span>
                            </td>
                            <td class="ri-col-sticky-action">
                                <a href="{{ route('travel.rfps.show', $rfp) }}" class="ri-btn ri-btn-sm ri-btn-outline-blue" title="Lihat Detail RFP">
                                    <i class="bi bi-eye"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                Belum ada data RFP yang tercatat. Silakan klik tombol <strong class="text-dark">Add RFP</strong> untuk membuat pengajuan baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Dynamic Server-Side Pagination Footer --}}
        <div class="ri-card-footer">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="text-muted ri-mono" style="font-size: 12px;">
                        @if($rfps->total() > 0)
                            Showing {{ $rfps->firstItem() }}–{{ $rfps->lastItem() }} of {{ $rfps->total() }} records
                        @else
                            Showing 0–0 of 0 records
                        @endif
                    </div>

                    <form method="GET" action="{{ route('travel.rfps.index') }}" class="d-inline-flex align-items-center gap-2 mb-0">
                        @foreach(request()->except(['per_page', 'page']) as $k => $v)
                            @if(filled($v))
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <label for="per_page_select" class="small text-muted text-nowrap mb-0">Show</label>
                        <select name="per_page" id="per_page_select" class="form-select form-select-sm ri-per-page-select" onchange="this.form.submit()">
                            @foreach([5, 10, 25, 50, 100] as $opt)
                                <option value="{{ $opt }}" {{ $perPage == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span class="small text-muted text-nowrap">entries</span>
                    </form>
                </div>

                <div>
                    <nav aria-label="RFP Pagination">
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('rfpTableWrap');
    const hint = document.getElementById('rfpScrollHint');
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
