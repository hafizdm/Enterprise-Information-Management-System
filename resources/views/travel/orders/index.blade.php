@extends('layouts.app')

@section('title', 'Travel Orders Register — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
    .travel-orders-shell {
        --to-surface: #ffffff;
        --to-surface-muted: #f8fafc;
        --to-border: #e2e8f0;
        --to-border-strong: #cbd5e1;
        --to-text-primary: #0f172a;
        --to-text-secondary: #475569;
        --to-text-muted: #64748b;
        --to-accent: #2563eb;
        --to-accent-soft: #eff6ff;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--to-text-primary);
    }

    .travel-orders-shell .to-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .travel-orders-shell .to-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Header */
    .travel-orders-shell .to-page-title {
        font-size: 22px;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: -0.015em;
        color: var(--to-text-primary);
    }

    .travel-orders-shell .to-page-subtitle {
        font-size: 13px;
        line-height: 1.5;
        color: var(--to-text-secondary);
    }

    /* Buttons (aligned with /travel/bookings design reference) */
    .travel-orders-shell .to-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.2;
        border-radius: 8px;
        white-space: nowrap;
        transition: background-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    border-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    transform 120ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .travel-orders-shell .to-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
    }

    .travel-orders-shell .to-btn:active:not(:disabled):not(.disabled) {
        transform: scale(0.98);
    }

    .travel-orders-shell .to-btn:disabled,
    .travel-orders-shell .to-btn.disabled {
        opacity: 0.55;
        pointer-events: none;
    }

    .travel-orders-shell .to-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .travel-orders-shell .to-btn-sm {
        height: auto;
        min-height: 28px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.2;
        border-radius: 6px;
        gap: 5px;
    }

    .travel-orders-shell .to-btn-sm i {
        font-size: 13px;
        line-height: 1;
    }

    .travel-orders-shell .to-btn-quiet {
        background-color: var(--to-surface);
        border: 1px solid var(--to-border-strong);
        color: var(--to-text-secondary);
    }

    .travel-orders-shell .to-btn-quiet:hover {
        background-color: var(--to-surface-muted);
        border-color: #94a3b8;
        color: var(--to-text-primary);
    }

    .travel-orders-shell .to-btn-quiet:active:not(:disabled):not(.disabled) {
        background-color: #f1f5f9;
        border-color: #94a3b8;
    }

    .travel-orders-shell .to-btn-ghost {
        background-color: transparent;
        border: 1px solid transparent;
        color: var(--to-text-muted);
    }

    .travel-orders-shell .to-btn-ghost:hover {
        background-color: var(--to-surface-muted);
        border-color: var(--to-border);
        color: var(--to-text-primary);
    }

    /* Cards */
    .travel-orders-shell .to-card {
        background-color: var(--to-surface);
        border: 1px solid var(--to-border);
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .travel-orders-shell .to-card-header {
        background-color: var(--to-surface);
        border-bottom: 1px solid var(--to-border);
        padding: 14px 20px;
    }

    .travel-orders-shell .to-count-chip {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        background-color: var(--to-surface-muted);
        border: 1px solid var(--to-border);
        color: var(--to-text-secondary);
        font-variant-numeric: tabular-nums;
    }

    /* Filter controls */
    .travel-orders-shell .to-filter-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--to-text-muted);
        margin-bottom: 6px;
    }

    .travel-orders-shell .form-select,
    .travel-orders-shell .form-control {
        height: 36px;
        min-height: 36px;
        border-color: var(--to-border-strong);
        border-radius: 8px;
        font-size: 13px;
        line-height: 1.4;
        color: var(--to-text-primary);
        padding-top: 6px;
        padding-bottom: 6px;
    }

    .travel-orders-shell .input-group-sm > .input-group-text,
    .travel-orders-shell .input-group-sm > .form-control {
        height: 36px;
        min-height: 36px;
        font-size: 13px;
        border-color: var(--to-border-strong);
    }

    .travel-orders-shell .form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        padding-left: 10px;
        padding-right: 28px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .travel-orders-shell select::picker-icon {
        display: none;
        content: none;
    }

    .travel-orders-shell .form-select-sm {
        height: 30px;
        min-height: 30px;
        font-size: 12px;
        border-radius: 6px;
        padding-top: 3px;
        padding-bottom: 3px;
    }

    .travel-orders-shell .form-select:focus,
    .travel-orders-shell .form-control:focus {
        border-color: var(--to-accent);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    /* Register Table (17 columns, clean horizontal hairlines, sticky Aksi) */
    .travel-orders-shell .to-table {
        margin-bottom: 0;
        width: max-content;
        min-width: 100%;
    }

    .travel-orders-shell .to-table thead th {
        font-size: 12px;
        font-weight: 500;
        color: var(--to-text-muted);
        background-color: var(--to-surface-muted);
        border-bottom: 1px solid var(--to-border);
        padding: 10px 12px;
        white-space: nowrap;
    }

    .travel-orders-shell .to-table tbody td {
        padding: 11px 12px;
        font-size: 13px;
        border-bottom: 1px solid var(--to-border);
        vertical-align: middle;
        background-color: var(--to-surface);
    }

    .travel-orders-shell .to-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .travel-orders-shell .to-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .travel-orders-shell .to-col-action {
        position: sticky;
        right: 0;
        z-index: 2;
        box-shadow: -4px 0 8px rgba(15, 23, 42, 0.05);
        border-left: 1px solid var(--to-border);
    }

    .travel-orders-shell .to-table thead .to-col-action {
        background-color: var(--to-surface-muted);
        z-index: 3;
    }

    .travel-orders-shell .to-order-link {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12.5px;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        color: var(--to-accent);
        text-decoration: none;
        white-space: nowrap;
    }

    .travel-orders-shell .to-order-link:hover {
        text-decoration: underline;
    }

    /* Category & Purpose Hairline Tags */
    .travel-orders-shell .to-tag {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 500;
        border: 1px solid var(--to-border);
        background-color: var(--to-surface-muted);
        color: var(--to-text-secondary);
        white-space: nowrap;
    }

    .travel-orders-shell .to-tag-flight {
        background-color: var(--to-accent-soft);
        border-color: #dbeafe;
        color: #1d4ed8;
    }

    .travel-orders-shell .to-tag-hotel {
        background-color: #f0fdfa;
        border-color: #ccfbf1;
        color: #0f766e;
    }

    .travel-orders-shell .to-tag-transport {
        background-color: #fffbeb;
        border-color: #fde68a;
        color: #b45309;
    }

    /* Status Pill with 8px dot */
    .travel-orders-shell .to-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        border: 1px solid var(--to-border);
        background-color: var(--to-surface-muted);
        color: var(--to-text-secondary);
        white-space: nowrap;
    }

    .travel-orders-shell .to-status-text {
        display: inline-block;
        text-transform: lowercase;
    }

    .travel-orders-shell .to-status-text::first-letter {
        text-transform: uppercase;
    }

    .travel-orders-shell .to-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }

    .travel-orders-shell .to-status-warning { background-color: #fffbeb; border-color: #fde68a; color: #b45309; }
    .travel-orders-shell .to-status-warning .to-dot { background-color: #d97706; }

    .travel-orders-shell .to-status-success { background-color: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
    .travel-orders-shell .to-status-success .to-dot { background-color: #16a34a; }

    .travel-orders-shell .to-status-primary { background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
    .travel-orders-shell .to-status-primary .to-dot { background-color: #2563eb; }

    .travel-orders-shell .to-status-info { background-color: #eef2ff; border-color: #c7d2fe; color: #3730a3; }
    .travel-orders-shell .to-status-info .to-dot { background-color: #4f46e5; }

    .travel-orders-shell .to-status-danger { background-color: #fef2f2; border-color: #fecaca; color: #b91c1c; }
    .travel-orders-shell .to-status-danger .to-dot { background-color: #dc2626; }

    .travel-orders-shell .to-status-secondary { background-color: #f8fafc; border-color: #cbd5e1; color: #475569; }
    .travel-orders-shell .to-status-secondary .to-dot { background-color: #64748b; }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 travel-orders-shell">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div class="min-w-0">
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0" style="font-size: 12px;">
                    <li class="breadcrumb-item"><a href="{{ route('travel.requests.index') }}" class="text-decoration-none text-secondary">Travel Management</a></li>
                    <li class="breadcrumb-item active fw-medium text-primary" aria-current="page">Travel Orders</li>
                </ol>
            </nav>
            <h1 class="to-page-title mb-1">Travel Order Register</h1>
            <p class="to-page-subtitle mb-0">Daftar pesanan layanan perjalanan resmi yang telah diverifikasi dan diterbitkan untuk serah terima operasional.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            <a href="{{ route('travel.bookings.index') }}" class="btn to-btn to-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Ke Booking &amp; Tiket</span>
            </a>
            @can('viewAny', \App\Models\Travel\TravelRfp::class)
                <a href="{{ route('travel.rfps.index') }}" class="btn btn-outline-primary to-btn">
                    <i class="bi bi-file-earmark-text"></i>
                    <span>Ke RFP &amp; Invoice</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="to-card p-3 mb-4">
        <form method="GET" action="{{ route('travel.orders.index') }}" class="row g-3 align-items-end" id="orderFilterForm">
            <input type="hidden" name="per_page" value="{{ $perPage ?? 10 }}">

            <div class="col-12 col-md-4">
                <label class="form-label to-filter-label">Pencarian Umum</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Cari No. Order / Booking / Layanan..." value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label to-filter-label">Kategori Layanan</label>
                <select name="service_category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <option value="flight" {{ request('service_category') === 'flight' ? 'selected' : '' }}>Pesawat (Flight)</option>
                    <option value="hotel" {{ request('service_category') === 'hotel' ? 'selected' : '' }}>Hotel &amp; Akomodasi</option>
                    <option value="ground_transport" {{ request('service_category') === 'ground_transport' ? 'selected' : '' }}>Transport Darat/Laut</option>
                    <option value="other" {{ request('service_category') === 'other' ? 'selected' : '' }}>Layanan Lainnya</option>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label to-filter-label">Vendor Rekanan</label>
                <select name="vendor_id" class="form-select">
                    <option value="">Semua Vendor</option>
                    @foreach($vendors as $vendor)
                        <option value="{{ $vendor->id }}" {{ (string) request('vendor_id') === (string) $vendor->id ? 'selected' : '' }}>
                            {{ $vendor->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label to-filter-label">Status Order</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft (Baru Terbit)</option>
                    <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid (RFP Belum Bayar)</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid (RFP Lunas)</option>
                    <option value="ready_for_finance" {{ request('status') === 'ready_for_finance' ? 'selected' : '' }}>Ready for Finance</option>
                    <option value="submitted_to_finance" {{ request('status') === 'submitted_to_finance' ? 'selected' : '' }}>Submitted to Finance</option>
                    <option value="received_by_finance" {{ request('status') === 'received_by_finance' ? 'selected' : '' }}>Received by Finance</option>
                </select>
            </div>

            <div class="col-12 col-md-6 col-lg-5">
                <label class="form-label to-filter-label">Periode Tanggal Terbit</label>
                <div class="input-group input-group-sm">
                    <input type="date" name="date_from" class="form-control to-tabular" value="{{ request('date_from') }}" title="Dari Tanggal">
                    <span class="input-group-text bg-light text-muted">s/d</span>
                    <input type="date" name="date_to" class="form-control to-tabular" value="{{ request('date_to') }}" title="Sampai Tanggal">
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg-7 d-flex justify-content-md-end align-items-center gap-2">
                <a href="{{ route('travel.orders.index') }}" class="btn to-btn to-btn-ghost">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    <span>Reset Filter</span>
                </a>
                <button type="submit" class="btn to-btn to-btn-quiet">
                    <i class="bi bi-funnel"></i>
                    <span>Terapkan Filter</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Data Table Card -->
    <div class="to-card overflow-hidden">
        <div class="to-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h2 class="mb-0 fw-semibold" style="font-size: 15px; color: var(--to-text-primary);">Register Dokumen Travel Order</h2>
                <span class="to-count-chip">Total: {{ $orders->total() }} order</span>
            </div>
            <span class="text-muted" style="font-size: 12px;">
                <i class="bi bi-arrows-expand-vertical me-1" style="transform: rotate(90deg); display: inline-block;"></i>Geser tabel secara horizontal untuk seluruh 17 kolom
            </span>
        </div>

        <div class="table-responsive" style="overflow-x: auto;">
            <table class="table table-hover align-middle to-table">
                <thead>
                    <tr>
                        <th class="text-center ps-3">No.</th>
                        <th>No. Travel Order</th>
                        <th>Travel Order Date</th>
                        <th>No. TR</th>
                        <th>Booking Code</th>
                        <th>Kategori</th>
                        <th>Trip Type</th>
                        <th>Provider / Layanan</th>
                        <th>Rekanan Vendor</th>
                        <th>Kode Vendor</th>
                        <th>Passenger / Employee</th>
                        <th>Travel Purpose</th>
                        <th>Project / Cost Center</th>
                        <th>Tanggal Layanan</th>
                        <th class="text-end">Order Amount</th>
                        <th class="text-center">Status Order</th>
                        <th class="text-center pe-3 to-col-action">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $index => $order)
                        @php
                            $svc = $order->bookingService;
                            $catClass = [
                                'flight' => 'to-tag-flight',
                                'hotel' => 'to-tag-hotel',
                                'ground_transport' => 'to-tag-transport',
                                'other' => '',
                            ][$order->service_category] ?? '';

                            $rawBadge = (string) $order->effective_status_badge;
                            $statusTone = 'to-status-secondary';
                            if (str_contains($rawBadge, 'warning')) {
                                $statusTone = 'to-status-warning';
                            } elseif (str_contains($rawBadge, 'success')) {
                                $statusTone = 'to-status-success';
                            } elseif (str_contains($rawBadge, 'primary')) {
                                $statusTone = 'to-status-primary';
                            } elseif (str_contains($rawBadge, 'info')) {
                                $statusTone = 'to-status-info';
                            } elseif (str_contains($rawBadge, 'danger')) {
                                $statusTone = 'to-status-danger';
                            }
                        @endphp
                        <tr>
                            <td class="text-center ps-3 to-tabular text-muted">{{ $orders->firstItem() + $index }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('travel.orders.show', $order) }}" class="to-order-link">
                                    {{ $order->order_number }}
                                </a>
                            </td>
                            <td class="text-nowrap to-tabular" style="font-size: 12.5px; color: var(--to-text-secondary);">
                                {{ $order->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="text-nowrap to-mono" style="font-size: 12px; color: var(--to-text-primary);">
                                {{ $order->travelRequest->request_number ?? '-' }}
                            </td>
                            <td class="text-nowrap to-mono" style="font-size: 12px; color: var(--to-text-secondary);">
                                {{ $order->booking_code_display }}
                            </td>
                            <td class="text-nowrap">
                                <span class="to-tag {{ $catClass }}">
                                    {{ $order->type_order_display }}
                                </span>
                            </td>
                            <td class="text-nowrap" style="font-size: 12px; color: var(--to-text-secondary);">
                                {{ $order->trip_segment ? strtoupper($order->trip_segment) : '-' }}
                            </td>
                            <td class="fw-medium" style="color: var(--to-text-primary);">
                                {{ $order->provider_display }}
                            </td>
                            <td style="color: var(--to-text-primary);">
                                {{ $order->vendor->name ?? '-' }}
                            </td>
                            <td class="to-mono text-nowrap" style="font-size: 12px; color: var(--to-text-muted);">
                                {{ $order->vendor->code ?? '-' }}
                            </td>
                            <td style="color: var(--to-text-primary);">
                                {{ $order->passenger_names }}
                            </td>
                            <td class="text-nowrap">
                                @if($order->travel_purpose_display !== '-')
                                    <span class="to-tag">{{ $order->travel_purpose_display }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-nowrap" style="font-size: 12.5px; color: var(--to-text-secondary);">
                                {{ $order->project_cost_center_display }}
                            </td>
                            <td class="text-nowrap to-tabular" style="font-size: 12.5px; color: var(--to-text-secondary);">
                                {{ $svc?->service_date ? $svc->service_date->format('d/m/Y') : $order->departure_date_display }}
                                @if($svc?->service_end_date)
                                    <span class="text-muted">s/d {{ $svc->service_end_date->format('d/m/Y') }}</span>
                                @endif
                            </td>
                            <td class="text-end to-mono fw-medium text-nowrap" style="font-size: 12.5px; color: var(--to-text-primary);">
                                Rp {{ number_format($order->amount, 0, ',', '.') }}
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="to-status-pill {{ $statusTone }}">
                                    <span class="to-dot"></span>
                                    <span class="to-status-text">{{ $order->effective_status }}</span>
                                </span>
                            </td>
                            <td class="text-center pe-3 text-nowrap to-col-action">
                                <a href="{{ route('travel.orders.show', $order) }}" class="btn btn-outline-primary to-btn to-btn-sm" title="Lihat Detail Travel Order">
                                    <i class="bi bi-eye"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="17" class="text-center py-5" style="color: var(--to-text-muted);">
                                <i class="bi bi-inbox d-block mb-2" style="font-size: 24px;"></i>
                                Belum ada data Travel Order yang sesuai dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Dynamic Server-Side Pagination Footer --}}
        <div class="card-footer bg-white py-3 px-3 border-top">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap align-items-center justify-content-center gap-3">
                    <div class="text-muted small to-tabular">
                        @if($orders->total() > 0)
                            Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }} records
                        @else
                            Showing 0–0 of 0 records
                        @endif
                    </div>

                    <form method="GET" action="{{ route('travel.orders.index') }}" class="d-inline-flex align-items-center gap-2 mb-0">
                        @foreach(request()->except(['per_page', 'page']) as $k => $v)
                            @if(filled($v))
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <label for="per_page_select" class="small text-muted text-nowrap mb-0">Show</label>
                        <select name="per_page" id="per_page_select" class="form-select form-select-sm to-tabular" style="width: auto; min-width: 64px;" onchange="this.form.submit()">
                            @foreach([5, 10, 25, 50, 100] as $opt)
                                <option value="{{ $opt }}" {{ $perPage == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span class="small text-muted text-nowrap">entries</span>
                    </form>
                </div>

                <div>
                    <nav aria-label="Travel Orders Pagination">
                        <ul class="pagination pagination-sm mb-0 to-tabular">
                            @if ($orders->onFirstPage())
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link">Previous</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $orders->previousPageUrl() }}" rel="prev">Previous</a>
                                </li>
                            @endif

                            @if ($orders->lastPage() <= 1)
                                <li class="page-item active" aria-current="page"><span class="page-link">1</span></li>
                            @else
                                @foreach ($orders->onEachSide(1)->links()->elements as $element)
                                    @if (is_string($element))
                                        <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                                    @endif

                                    @if (is_array($element))
                                        @foreach ($element as $page => $url)
                                            @if ($page == $orders->currentPage())
                                                <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                                            @else
                                                <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                                            @endif
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif

                            @if ($orders->hasMorePages())
                                <li class="page-item">
                                    <a class="page-link" href="{{ $orders->nextPageUrl() }}" rel="next">Next</a>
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
@endsection
