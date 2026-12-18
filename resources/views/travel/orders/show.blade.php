@extends('layouts.app')

@section('title', 'Detail Travel Order #' . $order->order_number . ' — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .travel-order-detail-shell {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
    }

    .travel-order-detail-shell .tod-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Header */
    .travel-order-detail-shell .tod-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: #64748b;
        margin-bottom: 10px;
    }

    .travel-order-detail-shell .tod-breadcrumb a {
        color: #64748b;
        text-decoration: none;
        transition: color 150ms ease;
    }

    .travel-order-detail-shell .tod-breadcrumb a:hover {
        color: #2563eb;
    }

    .travel-order-detail-shell .tod-breadcrumb .tod-bc-active {
        color: #0f172a;
        font-weight: 500;
    }

    .travel-order-detail-shell .tod-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .travel-order-detail-shell .tod-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .travel-order-detail-shell .tod-page-title {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 22px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #0f172a;
        margin: 0;
    }

    .travel-order-detail-shell .tod-page-subtitle {
        font-size: 13px;
        color: #64748b;
        margin: 6px 0 0 0;
        line-height: 1.5;
    }

    .travel-order-detail-shell .tod-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Buttons — Aligned with EIMS /travel/bookings & /travel/orders */
    .travel-order-detail-shell .tod-btn {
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

    .travel-order-detail-shell .tod-btn-sm {
        height: 32px;
        padding: 0 10px;
        font-size: 12.5px;
    }

    .travel-order-detail-shell .tod-btn-primary {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .travel-order-detail-shell .tod-btn-primary:hover {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    .travel-order-detail-shell .tod-btn-primary:active {
        background-color: #1e40af;
        border-color: #1e40af;
        color: #ffffff;
    }

    .travel-order-detail-shell .tod-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .travel-order-detail-shell .tod-btn-quiet {
        background-color: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }

    .travel-order-detail-shell .tod-btn-quiet:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .travel-order-detail-shell .tod-btn-quiet:active {
        background-color: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .travel-order-detail-shell .tod-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    .travel-order-detail-shell .tod-btn-outline-blue {
        background-color: #ffffff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .travel-order-detail-shell .tod-btn-outline-blue:hover {
        background-color: #eff6ff;
        border-color: #93c5fd;
        color: #1e40af;
    }

    .travel-order-detail-shell .tod-btn-outline-blue:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    /* Status & Category Pills (8px dot signature) */
    .travel-order-detail-shell .tod-pill {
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

    .travel-order-detail-shell .tod-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .travel-order-detail-shell .tod-pill-blue {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .travel-order-detail-shell .tod-pill-blue .tod-dot { background: #2563eb; }

    .travel-order-detail-shell .tod-pill-green {
        background: #f0fdf4;
        color: #15803d;
        border-color: #bbf7d0;
    }
    .travel-order-detail-shell .tod-pill-green .tod-dot { background: #16a34a; }

    .travel-order-detail-shell .tod-pill-amber {
        background: #fffbeb;
        color: #b45309;
        border-color: #fde68a;
    }
    .travel-order-detail-shell .tod-pill-amber .tod-dot { background: #d97706; }

    .travel-order-detail-shell .tod-pill-sky {
        background: #f0f9ff;
        color: #0369a1;
        border-color: #bae6fd;
    }
    .travel-order-detail-shell .tod-pill-sky .tod-dot { background: #0284c7; }

    .travel-order-detail-shell .tod-pill-slate {
        background: #f8fafc;
        color: #475569;
        border-color: #e2e8f0;
    }
    .travel-order-detail-shell .tod-pill-slate .tod-dot { background: #64748b; }

    /* Cards */
    .travel-order-detail-shell .tod-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        margin-bottom: 20px;
    }

    .travel-order-detail-shell .tod-card:last-child {
        margin-bottom: 0;
    }

    .travel-order-detail-shell .tod-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        border-radius: 12px 12px 0 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .travel-order-detail-shell .tod-card-title {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
        line-height: 1.4;
    }

    .travel-order-detail-shell .tod-card-body {
        padding: 18px 20px;
    }

    .travel-order-detail-shell .tod-count-chip {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 11.5px;
        font-weight: 500;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 2px 10px;
        white-space: nowrap;
    }

    /* Key-Value Grid */
    .travel-order-detail-shell .tod-kv-label {
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 3px;
        display: block;
    }

    .travel-order-detail-shell .tod-kv-value {
        font-size: 13.5px;
        font-weight: 500;
        color: #0f172a;
        line-height: 1.45;
    }

    .travel-order-detail-shell .tod-kv-link {
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
    }

    .travel-order-detail-shell .tod-kv-link:hover {
        text-decoration: underline;
    }

    .travel-order-detail-shell .tod-divider {
        border-top: 1px solid #f1f5f9;
        margin: 14px 0;
    }

    .travel-order-detail-shell .tod-detail-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 13px;
        color: #334155;
        line-height: 1.5;
    }

    /* Amount Card */
    .travel-order-detail-shell .tod-amount-value {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        color: #0f172a;
        line-height: 1.25;
        margin: 4px 0 0 0;
    }

    .travel-order-detail-shell .tod-note-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 12.5px;
        color: #475569;
        line-height: 1.5;
        margin-top: 12px;
        display: flex;
        gap: 8px;
        align-items: flex-start;
    }

    .travel-order-detail-shell .tod-note-box i {
        color: #2563eb;
        margin-top: 2px;
        flex-shrink: 0;
    }

    /* Documents Table */
    .travel-order-detail-shell .tod-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .travel-order-detail-shell .tod-table {
        width: 100%;
        min-width: 850px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .travel-order-detail-shell .tod-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        vertical-align: middle;
    }

    .travel-order-detail-shell .tod-table tbody td {
        padding: 12px 14px;
        font-size: 13px;
        color: #0f172a;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .travel-order-detail-shell .tod-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .travel-order-detail-shell .tod-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .travel-order-detail-shell .tod-table tbody tr.tod-row-active td {
        background-color: #f0fdf4;
    }

    .travel-order-detail-shell .tod-table tbody tr.tod-row-active:hover td {
        background-color: #dcfce7;
    }

    .travel-order-detail-shell .tod-col-sticky-action {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
    }

    .travel-order-detail-shell .tod-table thead th.tod-col-sticky-action {
        background: #f8fafc;
    }

    .travel-order-detail-shell .tod-table tbody tr.tod-row-active td.tod-col-sticky-action {
        background: #f0fdf4;
    }

    .travel-order-detail-shell .tod-table tbody tr:hover td.tod-col-sticky-action {
        background: #f8fafc;
    }

    .travel-order-detail-shell .tod-table tbody tr.tod-row-active:hover td.tod-col-sticky-action {
        background: #dcfce7;
    }

    /* Manifes Penumpang List */
    .travel-order-detail-shell .tod-manifest-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .travel-order-detail-shell .tod-manifest-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 12px 20px;
        border-bottom: 1px solid #f1f5f9;
    }

    .travel-order-detail-shell .tod-manifest-item:last-child {
        border-bottom: 0;
    }

    /* RFP Meta Box */
    .travel-order-detail-shell .tod-rfp-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px;
        margin-top: 12px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 12.5px;
    }

    .travel-order-detail-shell .tod-rfp-row {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 8px;
        color: #64748b;
    }

    .travel-order-detail-shell .tod-rfp-row strong {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        color: #0f172a;
    }

    @media (max-width: 575.98px) {
        .travel-order-detail-shell .tod-header-actions {
            width: 100%;
            flex-direction: column;
            align-items: stretch;
        }

        .travel-order-detail-shell .tod-header-actions .tod-btn {
            width: 100%;
        }

        .travel-order-detail-shell .tod-card-header,
        .travel-order-detail-shell .tod-card-body {
            padding: 14px 16px;
        }

        .travel-order-detail-shell .tod-manifest-item {
            padding: 12px 16px;
        }
    }
</style>
@endpush

@section('content')
@php
    $categoryPillMap = [
        'flight' => ['label' => 'Flight', 'cls' => 'tod-pill-blue'],
        'hotel' => ['label' => 'Hotel', 'cls' => 'tod-pill-sky'],
        'ground_transport' => ['label' => 'Ground Transport', 'cls' => 'tod-pill-amber'],
        'other' => ['label' => 'Other', 'cls' => 'tod-pill-slate'],
    ];
    $catPill = $categoryPillMap[$order->service_category] ?? ['label' => strtoupper(str_replace('_', ' ', $order->service_category)), 'cls' => 'tod-pill-slate'];

    $effectiveStatus = $order->effective_status;
    $statusPillCls = match ($effectiveStatus) {
        'PAID', 'RECEIVED BY FINANCE' => 'tod-pill-green',
        'UNPAID', 'SUBMITTED TO FINANCE' => 'tod-pill-amber',
        'RFP CREATED', 'READY FOR FINANCE' => 'tod-pill-sky',
        default => 'tod-pill-slate',
    };

    $svc = $order->bookingService;
    $svcPax = $svc ? ($svc->passengers->isNotEmpty() ? $svc->passengers : ($svc->quotationService?->passengers ?? collect())) : collect();
    $relRfp = $order->resolveRelatedRfp();
@endphp

<div class="container-fluid px-3 px-md-4 py-4 travel-order-detail-shell">
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="tod-breadcrumb">
        <a href="{{ route('travel.requests.index') }}">Travel Management</a>
        <span>/</span>
        <a href="{{ route('travel.orders.index') }}">Travel Orders</a>
        <span>/</span>
        <span class="tod-bc-active tod-mono">{{ $order->order_number }}</span>
    </nav>

    {{-- Page Header --}}
    <div class="tod-page-header">
        <div>
            <div class="tod-title-row">
                <h1 class="tod-page-title">{{ $order->order_number }}</h1>
                <span class="tod-pill {{ $catPill['cls'] }}">
                    <span class="tod-dot"></span>
                    <span>{{ $catPill['label'] }}</span>
                </span>
                <span class="tod-pill {{ $statusPillCls }}">
                    <span class="tod-dot"></span>
                    <span>{{ $effectiveStatus }}</span>
                </span>
            </div>
            <p class="tod-page-subtitle">
                Diterbitkan secara resmi pada <span class="tod-mono">{{ $order->created_at->format('d/m/Y H:i') }}</span> &bull; Terkait Layanan: <strong class="text-dark">{{ $order->service_name }}</strong>
            </p>
        </div>
        <div class="tod-header-actions">
            <a href="{{ route('travel.orders.index') }}" class="tod-btn tod-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Register</span>
            </a>
            <a href="{{ route('travel.bookings.show', $order->booking) }}" class="tod-btn tod-btn-outline-blue">
                <i class="bi bi-journal-check"></i>
                <span>Lihat Booking #{{ $order->booking->booking_number }}</span>
            </a>
        </div>
    </div>

    <div class="row g-4">
        {{-- Kolom Kiri: Rincian Order, Layanan, dan Dokumen --}}
        <div class="col-lg-8">
            {{-- Informasi Layanan & Pemesanan --}}
            <div class="tod-card">
                <div class="tod-card-header">
                    <h5 class="tod-card-title">Informasi Layanan &amp; Pemesanan</h5>
                </div>
                <div class="tod-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="tod-kv-label">Nomor Travel Order</span>
                            <div class="tod-kv-value tod-mono fw-semibold">{{ $order->order_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <span class="tod-kv-label">Nomor Booking Kategori</span>
                            <div class="tod-kv-value">
                                <a href="{{ route('travel.bookings.show', $order->booking) }}" class="tod-kv-link tod-mono">
                                    {{ $order->booking->booking_number }}
                                </a>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <span class="tod-kv-label">Nomor Permintaan (Travel Request)</span>
                            <div class="tod-kv-value tod-mono fw-semibold">{{ $order->travelRequest->request_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <span class="tod-kv-label">Proyek / Cost Center</span>
                            <div class="tod-kv-value d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-semibold">{{ $order->travelRequest?->project?->name ?? 'Head Office' }}</span>
                                @if($order->cost_center)
                                    <span class="tod-count-chip">{{ $order->cost_center }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="tod-divider"></div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="tod-kv-label">Nama Layanan</span>
                            <div class="tod-kv-value fw-semibold">{{ $order->service_name }}</div>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="tod-kv-label">Tipe Layanan</span>
                            <div class="tod-kv-value text-uppercase">{{ $order->service_type }}</div>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="tod-kv-label">Segmen Perjalanan</span>
                            <div class="tod-kv-value">{{ $order->trip_segment ? ucfirst($order->trip_segment) : '-' }}</div>
                        </div>

                        @if($svc)
                            <div class="col-md-6">
                                <span class="tod-kv-label">Jadwal Tanggal Layanan</span>
                                <div class="tod-kv-value tod-mono">
                                    {{ $svc->service_date ? $svc->service_date->format('d/m/Y') : '-' }}
                                    @if($svc->service_end_date)
                                        <span class="text-muted">s/d {{ $svc->service_end_date->format('d/m/Y') }}</span>
                                    @endif
                                    @if($svc->service_time)
                                        <span class="text-muted">({{ $svc->service_time }})</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <span class="tod-kv-label">Referensi Pemesanan / PNR</span>
                                <div class="tod-kv-value tod-mono fw-semibold">{{ $svc->booking_reference ?: '-' }}</div>
                            </div>
                            @if($svc->service_details)
                                <div class="col-12">
                                    <span class="tod-kv-label">Keterangan / Detail Layanan</span>
                                    <div class="tod-detail-box">{{ $svc->service_details }}</div>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>

            {{-- Berkas Tiket & Dokumen Terkait --}}
            <div class="tod-card">
                <div class="tod-card-header">
                    <h5 class="tod-card-title">Berkas Tiket &amp; Dokumen Terkait</h5>
                    <span class="tod-count-chip">{{ $order->tickets->count() }} berkas terhubung</span>
                </div>
                <div class="tod-table-wrap">
                    <table class="tod-table">
                        <thead>
                            <tr>
                                <th>No Tiket / Kode Booking</th>
                                <th>Jenis Layanan</th>
                                <th>Passenger</th>
                                <th>Status Dokumen</th>
                                <th>Tanggal Diverifikasi</th>
                                <th>Pengunggah</th>
                                <th class="tod-col-sticky-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($order->tickets as $ticket)
                                @php
                                    $isActive = ($order->travel_ticket_id === $ticket->id);
                                    $uploader = $ticket->uploadedBy;
                                    $uploaderName = $uploader?->full_name
                                        ?? $uploader?->employee?->full_name
                                        ?? $uploader?->vendor?->name
                                        ?? 'Tidak diketahui';
                                @endphp
                                <tr class="{{ $isActive ? 'tod-row-active' : '' }}">
                                    <td>
                                        <div class="tod-mono fw-semibold">{{ $ticket->ticket_number }}</div>
                                        @if($ticket->file_name)
                                            <div class="small text-muted text-truncate mt-1" style="max-width: 190px;" title="{{ $ticket->file_name }}">
                                                <i class="bi bi-file-earmark-pdf text-danger me-1"></i>{{ $ticket->file_name }}
                                            </div>
                                        @endif
                                        <div class="mt-1">
                                            @if($isActive)
                                                <span class="tod-pill tod-pill-green">
                                                    <span class="tod-dot"></span>Dokumen Aktif
                                                </span>
                                            @else
                                                <span class="tod-pill tod-pill-slate">
                                                    <span class="tod-dot"></span>Riwayat / Versi Lain
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-uppercase" style="font-size: 12px;">
                                            {{ str_replace('_', ' ', $ticket->ticket_type ?: ($order->service_category ?: '-')) }}
                                        </div>
                                        @if($ticket->trip_direction)
                                            <div class="small text-muted text-capitalize">{{ str_replace('_', ' ', $ticket->trip_direction) }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($ticket->passenger)
                                            <div class="fw-medium">{{ $ticket->passenger->passenger_name }}</div>
                                        @else
                                            <span class="text-muted">Seluruh Penumpang</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($ticket->is_verified)
                                            <span class="tod-pill tod-pill-green">
                                                <span class="tod-dot"></span>Diverifikasi
                                            </span>
                                        @else
                                            <span class="tod-pill tod-pill-amber">
                                                <span class="tod-dot"></span>Menunggu Verifikasi
                                            </span>
                                        @endif
                                    </td>
                                    <td class="tod-mono small text-nowrap">
                                        @if($ticket->is_verified && $ticket->verified_at)
                                            {{ $ticket->verified_at->format('d/m/Y H:i') }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-medium">{{ $uploaderName }}</div>
                                        @if($ticket->uploaded_at)
                                            <div class="small text-muted tod-mono">{{ $ticket->uploaded_at->format('d/m/Y H:i') }}</div>
                                        @endif
                                    </td>
                                    <td class="tod-col-sticky-action">
                                        <a href="{{ route('travel.orders.tickets.download', [$order, $ticket]) }}" class="tod-btn tod-btn-sm tod-btn-outline-blue" target="_blank" title="Unduh Berkas Aman">
                                            <i class="bi bi-download"></i>
                                            <span>Unduh</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        Belum ada dokumen tiket/voucher yang tersimpan untuk layanan ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Biaya, Vendor, Penumpang & Status --}}
        <div class="col-lg-4">
            {{-- Rincian Nilai Pesanan --}}
            <div class="tod-card">
                <div class="tod-card-header">
                    <h5 class="tod-card-title">Rincian Nilai Pesanan</h5>
                </div>
                <div class="tod-card-body">
                    <span class="tod-kv-label">Total Nilai Pemesanan (Amount)</span>
                    <div class="tod-amount-value">
                        Rp {{ number_format($order->amount, 0, ',', '.') }}
                    </div>
                    @if($svcPax->count() > 1)
                        <div class="tod-note-box">
                            <i class="bi bi-info-circle-fill"></i>
                            <span><strong>Layanan Bersama:</strong> Nilai di atas adalah biaya utuh pemesanan untuk {{ $svcPax->count() }} orang penumpang (tidak digandakan).</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Rekanan Vendor --}}
            <div class="tod-card">
                <div class="tod-card-header">
                    <h5 class="tod-card-title">Rekanan Vendor</h5>
                </div>
                <div class="tod-card-body">
                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2">
                        <div class="fw-semibold" style="font-size: 14px;">{{ $order->vendor->name ?? '-' }}</div>
                        @if($order->vendor?->code)
                            <span class="tod-count-chip">Kode: {{ $order->vendor->code }}</span>
                        @endif
                    </div>
                    @if(!$order->vendor?->code)
                        <div class="text-muted small mb-2">Kode: -</div>
                    @endif
                    <div class="d-flex flex-column gap-1 mt-2">
                        @if($order->vendor?->email)
                            <div class="small d-flex align-items-center gap-2 text-muted">
                                <i class="bi bi-envelope"></i>
                                <a href="mailto:{{ $order->vendor->email }}" class="text-decoration-none text-dark">{{ $order->vendor->email }}</a>
                            </div>
                        @endif
                        @if($order->vendor?->phone_number)
                            <div class="small d-flex align-items-center gap-2 text-muted">
                                <i class="bi bi-telephone"></i>
                                <span class="tod-mono text-dark">{{ $order->vendor->phone_number }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Manifes Penumpang --}}
            <div class="tod-card">
                <div class="tod-card-header">
                    <h5 class="tod-card-title">Manifes Penumpang</h5>
                    <span class="tod-count-chip">{{ $svcPax->count() }} Orang</span>
                </div>
                <ul class="tod-manifest-list">
                    @forelse($svcPax as $pax)
                        <li class="tod-manifest-item">
                            <div>
                                <div class="fw-semibold" style="font-size: 13px;">{{ $pax->passenger_name }}</div>
                                <div class="text-muted tod-mono" style="font-size: 11.5px;">
                                    {{ strtoupper($pax->id_card_type ?? 'KTP') }}: {{ $pax->id_card_number ?: '-' }}
                                </div>
                            </div>
                            @if($pax->phone_number)
                                <span class="text-muted tod-mono" style="font-size: 11.5px;">{{ $pax->phone_number }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="tod-manifest-item justify-content-center text-muted small py-3">
                            Penumpang rombongan mengikuti daftar Travel Request.
                        </li>
                    @endforelse
                </ul>
            </div>

            {{-- Status Travel Order --}}
            <div class="tod-card">
                <div class="tod-card-header">
                    <h5 class="tod-card-title">Status Travel Order</h5>
                </div>
                <div class="tod-card-body">
                    <span class="tod-kv-label mb-2">Status Travel Order</span>
                    <span class="tod-pill {{ $statusPillCls }}">
                        <span class="tod-dot"></span>
                        <span>{{ $effectiveStatus }}</span>
                    </span>

                    @if($relRfp)
                        <div class="tod-rfp-box">
                            <div class="tod-rfp-row">No. RFP: <strong>{{ $relRfp->rfp_number }}</strong></div>
                            <div class="tod-rfp-row">No. Invoice: <strong>{{ $relRfp->invoice_number }}</strong></div>
                            <div class="tod-rfp-row">Status Pembayaran RFP: <strong class="text-uppercase">{{ $relRfp->status }}</strong></div>
                            <div class="tod-rfp-row">Tanggal Pembayaran: <strong>{{ $relRfp->status === 'paid' ? ($relRfp->paid_at ? $relRfp->paid_at->format('d/m/Y H:i') : 'Data tidak tersedia') : '-' }}</strong></div>
                        </div>
                    @else
                        <div class="tod-note-box">
                            <i class="bi bi-info-circle"></i>
                            <span>Belum ditagihkan dalam RFP Vendor.</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
