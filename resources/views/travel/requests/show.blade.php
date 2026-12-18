@extends('layouts.app')

@section('title', 'Detail Permintaan Perjalanan ' . $travelRequest->request_number)

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
    .travel-request-detail-shell {
        --trd-surface: #ffffff;
        --trd-surface-muted: #f8fafc;
        --trd-border: #e2e8f0;
        --trd-border-strong: #cbd5e1;
        --trd-text-primary: #0f172a;
        --trd-text-secondary: #475569;
        --trd-text-muted: #64748b;
        --trd-accent: #2563eb;
        --trd-accent-soft: #eff6ff;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--trd-text-primary);
    }

    .travel-request-detail-shell .trd-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .travel-request-detail-shell .trd-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Header */
    .travel-request-detail-shell .trd-page-title {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 22px;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: -0.02em;
        color: var(--trd-text-primary);
        font-variant-numeric: tabular-nums;
    }

    .travel-request-detail-shell .trd-page-subtitle {
        font-size: 13px;
        line-height: 1.5;
        color: var(--trd-text-secondary);
    }

    /* Buttons (aligned with /travel/bookings & /travel/orders) */
    .travel-request-detail-shell .trd-btn {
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

    .travel-request-detail-shell .trd-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
    }

    .travel-request-detail-shell .trd-btn:active:not(:disabled):not(.disabled) {
        transform: scale(0.98);
    }

    .travel-request-detail-shell .trd-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .travel-request-detail-shell .trd-btn-quiet {
        background-color: var(--trd-surface);
        border: 1px solid var(--trd-border-strong);
        color: var(--trd-text-secondary);
    }

    .travel-request-detail-shell .trd-btn-quiet:hover {
        background-color: var(--trd-surface-muted);
        border-color: #94a3b8;
        color: var(--trd-text-primary);
    }

    .travel-request-detail-shell .trd-btn-amber {
        background-color: #fffbeb;
        border: 1px solid #fcd34d;
        color: #92400e;
    }

    .travel-request-detail-shell .trd-btn-amber:hover {
        background-color: #fef3c7;
        border-color: #f59e0b;
        color: #78350f;
    }

    /* Cards */
    .travel-request-detail-shell .trd-card {
        background-color: var(--trd-surface);
        border: 1px solid var(--trd-border);
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .travel-request-detail-shell .trd-card-header {
        background-color: var(--trd-surface);
        border-bottom: 1px solid var(--trd-border);
        padding: 14px 20px;
    }

    .travel-request-detail-shell .trd-card-title {
        font-size: 14px;
        font-weight: 600;
        color: var(--trd-text-primary);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }

    .travel-request-detail-shell .trd-card-title i {
        font-size: 16px;
        color: var(--trd-text-muted);
        line-height: 1;
    }

    .travel-request-detail-shell .trd-meta-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--trd-text-muted);
        margin-bottom: 4px;
        display: block;
    }

    .travel-request-detail-shell .trd-count-chip {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        background-color: var(--trd-surface-muted);
        border: 1px solid var(--trd-border);
        color: var(--trd-text-secondary);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    /* Tags & Status Pills */
    .travel-request-detail-shell .trd-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        background-color: var(--trd-surface-muted);
        border: 1px solid var(--trd-border);
        color: var(--trd-text-secondary);
        white-space: nowrap;
    }

    .travel-request-detail-shell .trd-tag i {
        font-size: 13px;
        color: var(--trd-text-muted);
        line-height: 1;
    }

    .travel-request-detail-shell .trd-tag-accent {
        background-color: var(--trd-accent-soft);
        border-color: #dbeafe;
        color: #1d4ed8;
    }

    .travel-request-detail-shell .trd-tag-accent i {
        color: #2563eb;
    }

    .travel-request-detail-shell .trd-tag-success {
        background-color: #f0fdf4;
        border-color: #bbf7d0;
        color: #15803d;
    }

    .travel-request-detail-shell .trd-tag-warning {
        background-color: #fffbeb;
        border-color: #fde68a;
        color: #b45309;
    }

    .travel-request-detail-shell .trd-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        border: 1px solid var(--trd-border);
        background-color: var(--trd-surface-muted);
        color: var(--trd-text-secondary);
        white-space: nowrap;
    }

    .travel-request-detail-shell .trd-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }

    .travel-request-detail-shell .trd-status-pending { background-color: #fffbeb; border-color: #fde68a; color: #b45309; }
    .travel-request-detail-shell .trd-status-pending .trd-dot { background-color: #d97706; }

    .travel-request-detail-shell .trd-status-inquiry { background-color: #eef2ff; border-color: #c7d2fe; color: #3730a3; }
    .travel-request-detail-shell .trd-status-inquiry .trd-dot { background-color: #4f46e5; }

    .travel-request-detail-shell .trd-status-quoted { background-color: #ecfeff; border-color: #a5f3fc; color: #0e7490; }
    .travel-request-detail-shell .trd-status-quoted .trd-dot { background-color: #0891b2; }

    .travel-request-detail-shell .trd-status-approved { background-color: #f0fdfa; border-color: #99f6e4; color: #0f766e; }
    .travel-request-detail-shell .trd-status-approved .trd-dot { background-color: #0d9488; }

    .travel-request-detail-shell .trd-status-booked { background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
    .travel-request-detail-shell .trd-status-booked .trd-dot { background-color: #2563eb; }

    .travel-request-detail-shell .trd-status-issued { background-color: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
    .travel-request-detail-shell .trd-status-issued .trd-dot { background-color: #16a34a; }

    .travel-request-detail-shell .trd-status-completed { background-color: #f8fafc; border-color: #cbd5e1; color: #475569; }
    .travel-request-detail-shell .trd-status-completed .trd-dot { background-color: #64748b; }

    .travel-request-detail-shell .trd-status-cancelled { background-color: #fef2f2; border-color: #fecaca; color: #b91c1c; }
    .travel-request-detail-shell .trd-status-cancelled .trd-dot { background-color: #dc2626; }

    /* Sub-panels */
    .travel-request-detail-shell .trd-subbox {
        background-color: var(--trd-surface-muted);
        border: 1px solid var(--trd-border);
        border-radius: 8px;
        padding: 10px 14px;
    }

    /* Tables */
    .travel-request-detail-shell .trd-table {
        margin-bottom: 0;
    }

    .travel-request-detail-shell .trd-table thead th {
        font-size: 12px;
        font-weight: 500;
        color: var(--trd-text-muted);
        background-color: var(--trd-surface-muted);
        border-bottom: 1px solid var(--trd-border);
        padding: 10px 12px;
        white-space: nowrap;
    }

    .travel-request-detail-shell .trd-table tbody td {
        padding: 11px 12px;
        font-size: 13px;
        border-bottom: 1px solid var(--trd-border);
        vertical-align: middle;
        white-space: nowrap;
    }

    .travel-request-detail-shell .trd-table tbody tr:last-child td {
        border-bottom: 0;
    }

    /* Stepper */
    .travel-request-detail-shell .trd-stepper {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .travel-request-detail-shell .trd-step-item {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 16px;
    }

    .travel-request-detail-shell .trd-step-item:last-child {
        padding-bottom: 0;
    }

    .travel-request-detail-shell .trd-step-item:not(:last-child)::before {
        content: "";
        position: absolute;
        left: 11px;
        top: 24px;
        bottom: 2px;
        width: 1px;
        background-color: var(--trd-border);
    }

    .travel-request-detail-shell .trd-step-item.is-done:not(:last-child)::before {
        background-color: #bbf7d0;
    }

    .travel-request-detail-shell .trd-step-marker {
        width: 22px;
        height: 22px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 600;
        flex-shrink: 0;
        background-color: var(--trd-surface-muted);
        border: 1px solid var(--trd-border-strong);
        color: var(--trd-text-muted);
        font-variant-numeric: tabular-nums;
        z-index: 1;
    }

    .travel-request-detail-shell .trd-step-item.is-done .trd-step-marker {
        background-color: #f0fdf4;
        border-color: #86efac;
        color: #16a34a;
    }

    /* Empty state */
    .travel-request-detail-shell .trd-empty {
        background-color: var(--trd-surface-muted);
        border: 1px dashed var(--trd-border-strong);
        border-radius: 8px;
        padding: 14px 16px;
        font-size: 12.5px;
        color: var(--trd-text-muted);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .travel-request-detail-shell .trd-section-heading {
        font-size: 12px;
        font-weight: 600;
        color: var(--trd-text-secondary);
        margin-bottom: 10px;
    }

    .travel-request-detail-shell .trd-file-row {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 6px;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow: hidden;
        padding: 8px 10px;
        border-radius: 6px;
        border: 1px solid var(--trd-border);
        background-color: var(--trd-surface);
        color: var(--trd-text-primary);
        text-decoration: none;
        font-size: 12px;
        transition: border-color 150ms ease, background-color 150ms ease;
    }

    .travel-request-detail-shell .trd-file-row:hover {
        border-color: var(--trd-accent);
        background-color: var(--trd-accent-soft);
    }
</style>
@endpush

@section('content')
@php
    $statusMeta = [
        'pending' => ['label' => 'Pending', 'class' => 'trd-status-pending'],
        'in_inquiry' => ['label' => 'In Inquiry', 'class' => 'trd-status-inquiry'],
        'quoted' => ['label' => 'Quoted', 'class' => 'trd-status-quoted'],
        'approved' => ['label' => 'Approved', 'class' => 'trd-status-approved'],
        'booked' => ['label' => 'Booked', 'class' => 'trd-status-booked'],
        'ticket_issued' => ['label' => 'Ticket Issued', 'class' => 'trd-status-issued'],
        'completed' => ['label' => 'Completed', 'class' => 'trd-status-completed'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'trd-status-cancelled'],
    ][$travelRequest->status] ?? ['label' => ucwords(str_replace('_', ' ', (string) $travelRequest->status)), 'class' => 'trd-status-completed'];

    $requestorName = null;
    if ($travelRequest->creator?->employee?->full_name) {
        $requestorName = $travelRequest->creator->employee->full_name;
    } elseif ($travelRequest->source_type === 'spd' && $travelRequest->spd?->creator?->employee?->full_name) {
        $requestorName = $travelRequest->spd->creator->employee->full_name;
    } elseif ($travelRequest->source_type === 'spd' && $travelRequest->spd?->employee?->full_name) {
        $requestorName = $travelRequest->spd->employee->full_name;
    } else {
        $requestorName = $travelRequest->creator?->username ?? '-';
    }

    $flightPassengers = $travelRequest->passengers->filter(fn ($p) => ($p->ticket_booking_plan ?? 'pp') !== 'hotel')->values();
    $hotelGuests = $travelRequest->passengers->where('ticket_booking_plan', 'hotel')->values();
@endphp

<div class="container-fluid px-3 px-md-4 py-4 travel-request-detail-shell">
    {{-- Breadcrumb & Back --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0" style="font-size: 12px;">
                <li class="breadcrumb-item"><a href="{{ route('travel.requests.index') }}" class="text-decoration-none text-secondary">Antrean Travel</a></li>
                <li class="breadcrumb-item active fw-medium text-primary trd-mono" aria-current="page">{{ $travelRequest->request_number }}</li>
            </ol>
        </nav>
        <a href="{{ route('travel.requests.index') }}" class="btn trd-btn trd-btn-quiet">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Antrean</span>
        </a>
    </div>

    {{-- Page Header --}}
    <div class="trd-card p-3 px-4 mb-4">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h1 class="trd-page-title mb-0">{{ $travelRequest->request_number }}</h1>
                    <span class="trd-status-pill {{ $statusMeta['class'] }}">
                        <span class="trd-dot"></span>
                        <span>{{ $statusMeta['label'] }}</span>
                    </span>
                </div>
                <p class="trd-page-subtitle mb-0 trd-tabular">
                    Diajukan pada {{ $travelRequest->request_date ? $travelRequest->request_date->format('d F Y') : '-' }} oleh <strong class="text-dark">{{ $requestorName }}</strong>
                </p>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if($travelRequest->status === 'pending' || ($travelRequest->status === 'in_inquiry' && $travelRequest->inquiries->count() === 0))
                    @can('approve', $travelRequest)
                        <form method="POST" action="{{ route('travel.requests.approve', $travelRequest) }}" class="d-inline" onsubmit="return confirm('Apakah Anda menyetujui permintaan perjalanan ini?');">
                            @csrf
                            <button type="submit" class="btn btn-success trd-btn">
                                <i class="bi bi-check-circle"></i>
                                <span>Setujui Permintaan</span>
                            </button>
                        </form>
                    @endcan
                    @can('requestRevision', $travelRequest)
                        <button type="button" class="btn trd-btn trd-btn-amber" data-bs-toggle="modal" data-bs-target="#revisionRequestModal">
                            <i class="bi bi-pencil-square"></i>
                            <span>Minta Revisi</span>
                        </button>
                    @endcan
                    @can('cancel', $travelRequest)
                        <form method="POST" action="{{ route('travel.requests.cancel', $travelRequest) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permintaan ini?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger trd-btn">
                                <i class="bi bi-x-circle"></i>
                                <span>Batalkan</span>
                            </button>
                        </form>
                    @endcan
                    @can('delete', $travelRequest)
                        <form method="POST" action="{{ route('travel.requests.destroy', $travelRequest) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus Permintaan Perjalanan {{ $travelRequest->request_number }} (Sumber: {{ $travelRequest->source_type === 'spd' ? 'SPD' : 'Proyek' }})?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger trd-btn">
                                <i class="bi bi-trash"></i>
                                <span>Hapus Permintaan</span>
                            </button>
                        </form>
                    @endcan
                @elseif(in_array($travelRequest->status, ['approved', 'in_inquiry', 'quoted', 'booked', 'ticket_issued', 'completed'], true))
                    @php
                        $pendingInquiryCategories = $travelRequest->getPendingInquiryCategories();
                    @endphp
                    @if(!empty($pendingInquiryCategories) && in_array($travelRequest->status, ['approved', 'in_inquiry', 'quoted', 'booked'], true))
                        @can('travel.inquiry')
                            <a href="{{ route('travel.inquiries.create', ['travel_request_id' => $travelRequest->id]) }}" class="btn btn-primary trd-btn">
                                <i class="bi bi-send"></i>
                                <span>Buat Inquiry ke Vendor</span>
                            </a>
                        @endcan
                    @endif
                    @if(in_array($travelRequest->status, ['approved', 'in_inquiry', 'quoted', 'booked'], true))
                        @can('cancel', $travelRequest)
                            <form method="POST" action="{{ route('travel.requests.cancel', $travelRequest) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permintaan ini? Seluruh pemesanan terkait yang belum terbit tiket akan ikut dibatalkan.');">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger trd-btn">
                                    <i class="bi bi-x-circle"></i>
                                    <span>Batalkan</span>
                                </button>
                            </form>
                        @endcan
                    @endif
                    @if(in_array($travelRequest->status, ['booked', 'ticket_issued', 'completed'], true))
                        @can('createReturnBooking', $travelRequest)
                            <button type="button" class="btn btn-outline-primary trd-btn" data-bs-toggle="modal" data-bs-target="#returnBookingModal">
                                <i class="bi bi-arrow-return-left"></i>
                                <span>Buat Booking Tiket Pulang</span>
                            </button>
                        @endcan
                    @endif
                @endif

                @can('createManualBooking', $travelRequest)
                    <button type="button" class="btn btn-success trd-btn" data-bs-toggle="modal" data-bs-target="#manualBookingModal">
                        <i class="bi bi-journal-plus"></i>
                        <span>Catat Booking Manual</span>
                    </button>
                @endcan
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 align-items-start">
        <!-- Main details -->
        <div class="col-lg-8">
            {{-- B. Rincian Perjalanan --}}
            <div class="trd-card mb-4">
                <div class="trd-card-header">
                    <h2 class="trd-card-title">
                        <i class="bi bi-card-list"></i>
                        <span>Rincian Perjalanan</span>
                    </h2>
                </div>
                <div class="p-3 px-4">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <span class="trd-meta-label">Sumber Permintaan</span>
                            <div>
                                @if($travelRequest->source_type === 'spd')
                                    <span class="trd-tag trd-tag-accent">Surat Perjalanan Dinas (SPD)</span>
                                    @if($travelRequest->spds->count() > 1)
                                        <div class="mt-2" style="font-size: 13px;">
                                            <div class="text-muted mb-1" style="font-size: 12px;">Gabungan SPD ({{ $travelRequest->spds->count() }} SPD):</div>
                                            <ul class="mb-0 ps-3 small">
                                                @foreach($travelRequest->spds as $mSpd)
                                                    <li><strong class="trd-mono">{{ $mSpd->spd_number }}</strong> ({{ $mSpd->employee?->full_name ?? '-' }})</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @elseif($travelRequest->spd)
                                        <div class="mt-2" style="font-size: 13px;">
                                            No. SPD: <strong class="trd-mono">{{ $travelRequest->spd->spd_number }}</strong>
                                        </div>
                                    @endif
                                @else
                                    <span class="trd-tag">Pengajuan Langsung Proyek</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-6">
                            <span class="trd-meta-label">Proyek &amp; Cost Center</span>
                            <div class="fw-semibold" style="font-size: 14px; color: var(--trd-text-primary);">
                                {{ $travelRequest->project ? ($travelRequest->project->cost_center ? $travelRequest->project->cost_center . ' - ' : '') . $travelRequest->project->name : 'General Project' }}
                            </div>
                            <div class="mt-2">
                                <span class="trd-tag {{ $travelRequest->ticket_booking_plan === 'one_way' ? 'trd-tag-warning' : '' }}">
                                    Rencana Tiket: {{ $travelRequest->ticket_booking_plan_label }}
                                </span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <span class="trd-meta-label">Kebutuhan Layanan</span>
                            <div class="d-flex flex-wrap gap-2">
                                @if($travelRequest->need_flight)
                                    <span class="trd-tag trd-tag-accent"><i class="bi bi-airplane"></i>Pesawat</span>
                                @endif
                                @if($travelRequest->need_hotel)
                                    <span class="trd-tag trd-tag-success"><i class="bi bi-building"></i>Hotel</span>
                                @endif
                                @if($travelRequest->need_local_transport)
                                    <span class="trd-tag trd-tag-warning"><i class="bi bi-car-front"></i>Transportasi</span>
                                @endif
                                @if(!$travelRequest->need_flight && !$travelRequest->need_hotel && !$travelRequest->need_local_transport)
                                    <span class="text-muted small">-</span>
                                @endif
                            </div>
                        </div>

                        @if($travelRequest->preferred_airline || $travelRequest->preferred_hotel)
                            <div class="col-md-6">
                                <span class="trd-meta-label">Preferensi Perjalanan</span>
                                <div class="d-flex flex-wrap gap-2">
                                    @if($travelRequest->preferred_airline)
                                        <div class="trd-subbox flex-grow-1">
                                            <div class="trd-meta-label mb-0"><i class="bi bi-airplane me-1"></i>Maskapai yang Diinginkan</div>
                                            <div class="fw-semibold" style="font-size: 13px;">{{ $travelRequest->preferred_airline }}</div>
                                        </div>
                                    @endif
                                    @if($travelRequest->preferred_hotel)
                                        <div class="trd-subbox flex-grow-1">
                                            <div class="trd-meta-label mb-0"><i class="bi bi-building me-1"></i>Hotel yang Diinginkan</div>
                                            <div class="fw-semibold" style="font-size: 13px;">{{ $travelRequest->preferred_hotel }}</div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if($travelRequest->notes)
                            <div class="col-12">
                                <span class="trd-meta-label">Catatan</span>
                                <div class="trd-subbox" style="font-size: 13px; color: var(--trd-text-secondary);">
                                    {!! nl2br(e($travelRequest->notes)) !!}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- D. Daftar Penumpang Pesawat / Transportasi --}}
            @if($flightPassengers->isNotEmpty() && ($travelRequest->need_flight || $hotelGuests->isEmpty()))
            <div class="trd-card overflow-hidden mb-4">
                <div class="trd-card-header d-flex justify-content-between align-items-center gap-2">
                    <h2 class="trd-card-title">
                        @if($travelRequest->need_local_transport && !$travelRequest->need_flight)
                            <i class="bi bi-car-front"></i>
                            <span>Daftar Penumpang Transportasi</span>
                        @else
                            <i class="bi bi-airplane"></i>
                            <span>Daftar Penumpang Pesawat</span>
                        @endif
                    </h2>
                    <span class="trd-count-chip">{{ $flightPassengers->count() }} orang</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle trd-table">
                        <thead>
                            <tr>
                                <th class="text-center ps-3" style="width: 48px;">No.</th>
                                <th>Nama Employee / Penumpang</th>
                                <th>Travel Purpose</th>
                                <th>Proyek / Departemen</th>
                                <th class="text-center">Jenis Identitas</th>
                                <th>Nomor Identitas (KTP/Paspor)</th>
                                <th class="text-center">Gender</th>
                                <th>Tempat Lahir</th>
                                <th>Tanggal Lahir</th>
                                <th>No. HP</th>
                                <th>Origin</th>
                                <th>Destination</th>
                                <th>Tanggal Berangkat</th>
                                <th>Tanggal Kembali</th>
                                <th class="text-center">Rencana Tiket (PP / One Way)</th>
                                <th class="pe-3">Kebutuhan Khusus</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($flightPassengers as $idx => $passenger)
                                @php
                                    $origin = $passenger->origin ?? $travelRequest->origin ?? '-';
                                    $destination = $passenger->destination ?? $travelRequest->destination ?? '-';
                                    $depDate = $passenger->departure_date ?? $travelRequest->departure_date;
                                    $depTime = $passenger->departure_time_window ?? $travelRequest->departure_time_window;
                                    $plan = $passenger->ticket_booking_plan ?? $travelRequest->ticket_booking_plan ?? 'pp';
                                    $retDate = $passenger->return_date ?? $travelRequest->return_date;
                                    $retTime = $passenger->return_time_window ?? $travelRequest->return_time_window;
                                    $projectName = $passenger->project?->name
                                        ?? $passenger->spd?->project?->name
                                        ?? $travelRequest->project?->name
                                        ?? '-';
                                @endphp
                                <tr data-route="{{ $origin }} &rarr; {{ $destination }}">
                                    <td class="text-center ps-3 trd-tabular text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $passenger->passenger_name }}</div>
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            <span class="trd-tag" style="font-size: 11px;">{{ $passenger->service_type_label }}</span>
                                            @if($passenger->spd)
                                                <span class="trd-tag trd-mono" style="font-size: 11px;">SPD: {{ $passenger->spd->spd_number }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @php
                                            $depPurposeLabel = $passenger->resolveTravelPurposeLabelForSegment('departure');
                                            $retPurposeLabel = $passenger->return_travel_purpose
                                                ? $passenger->resolveTravelPurposeLabelForSegment('return')
                                                : null;
                                        @endphp
                                        @if($depPurposeLabel && $retPurposeLabel && $plan !== 'one_way')
                                            <div class="d-flex flex-column gap-1">
                                                <span class="trd-tag trd-tag-accent">Berangkat: {{ $depPurposeLabel }}</span>
                                                <span class="trd-tag">Pulang: {{ $retPurposeLabel }}</span>
                                            </div>
                                        @elseif($depPurposeLabel)
                                            <span class="trd-tag trd-tag-accent">{{ $depPurposeLabel }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="text-dark">{{ $projectName }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if($passenger->id_card_number || $passenger->id_card_type)
                                            <span class="trd-tag">{{ strtoupper($passenger->id_card_type ?? 'KTP') }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($passenger->id_card_number)
                                            <span class="trd-mono text-dark">{{ $passenger->id_card_number }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        {{ $passenger->gender ? ucfirst($passenger->gender) : '-' }}
                                    </td>
                                    <td>
                                        {{ $passenger->place_of_birth ?: '-' }}
                                    </td>
                                    <td class="trd-tabular">
                                        {{ $passenger->date_of_birth ? $passenger->date_of_birth->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="trd-mono" style="font-size: 12px;">
                                        {{ $passenger->phone_number ?: '-' }}
                                    </td>
                                    <td>
                                        <span class="fw-medium text-dark"><i class="bi bi-geo-alt text-muted me-1"></i>{{ $origin }}</span>
                                    </td>
                                    <td>
                                        <span class="fw-medium text-dark"><i class="bi bi-geo-alt-fill text-primary me-1"></i>{{ $destination }}</span>
                                    </td>
                                    <td class="trd-tabular">
                                        @if($depDate)
                                            <div class="fw-medium text-dark">{{ $depDate->format('d/m/Y') }}</div>
                                            @if($depTime)
                                                <div class="text-muted" style="font-size: 11.5px;">{{ $depTime }}</div>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="trd-tabular">
                                        @if($plan === 'one_way' || !$retDate)
                                            <span class="text-muted">-</span>
                                        @else
                                            <div class="fw-medium text-dark">{{ $retDate->format('d/m/Y') }}</div>
                                            @if($retTime)
                                                <div class="text-muted" style="font-size: 11.5px;">{{ $retTime }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($plan === 'one_way')
                                            <span class="trd-tag trd-tag-warning">One Way</span>
                                        @else
                                            <span class="trd-tag trd-tag-accent">PP</span>
                                        @endif
                                    </td>
                                    <td class="pe-3">
                                        {{ $passenger->specific_needs ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="16" class="text-center py-4 text-muted">Belum ada penumpang terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- D2. Rincian Hotel & Daftar Tamu Hotel --}}
            @if($hotelGuests->isNotEmpty() && $travelRequest->need_hotel)
            <div class="trd-card overflow-hidden mb-4">
                <div class="trd-card-header d-flex justify-content-between align-items-center gap-2">
                    <h2 class="trd-card-title">
                        <i class="bi bi-building"></i>
                        <span>Rincian Kebutuhan Hotel &amp; Daftar Tamu Hotel</span>
                    </h2>
                    <span class="trd-count-chip">
                        {{ $hotelGuests->count() }} Tamu &bull; {{ $travelRequest->hotel_rooms ?? 1 }} Kamar
                    </span>
                </div>
                <div class="p-3 px-4 border-bottom" style="background-color: var(--trd-surface-muted);">
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <span class="trd-meta-label mb-0">Kota / Lokasi Hotel</span>
                            <div class="fw-semibold" style="font-size: 14px;">{{ $travelRequest->hotel_city ?? '-' }}</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="trd-meta-label mb-0">Tanggal Check-in</span>
                            <div class="fw-semibold trd-tabular" style="font-size: 14px;">{{ $travelRequest->hotel_check_in ? $travelRequest->hotel_check_in->format('d/m/Y') : '-' }}</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="trd-meta-label mb-0">Tanggal Check-out</span>
                            <div class="fw-semibold trd-tabular" style="font-size: 14px;">{{ $travelRequest->hotel_check_out ? $travelRequest->hotel_check_out->format('d/m/Y') : '-' }}</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="trd-meta-label mb-0">Jumlah Kamar</span>
                            <div class="fw-semibold trd-tabular" style="font-size: 14px;">{{ $travelRequest->hotel_rooms ?? '-' }} Kamar</div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle trd-table">
                        <thead>
                            <tr>
                                <th class="text-center ps-3" style="width: 48px;">No.</th>
                                <th>Nama Tamu Hotel</th>
                                <th class="text-center">Travel Purpose</th>
                                <th class="text-center">Kategori Peserta</th>
                                <th class="text-center">Jenis Identitas</th>
                                <th>Nomor Identitas (NIK/Paspor)</th>
                                <th class="text-center">Gender</th>
                                <th>Tempat Lahir</th>
                                <th>Tanggal Lahir</th>
                                <th>No. HP</th>
                                <th class="pe-3">Catatan / Preferensi Kamar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($hotelGuests as $gIdx => $guest)
                                <tr>
                                    <td class="text-center ps-3 trd-tabular text-muted">{{ $gIdx + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $guest->passenger_name }}</div>
                                    </td>
                                    <td class="text-center">
                                        @if($guest->travel_purpose_label)
                                            <span class="trd-tag trd-tag-accent">{{ $guest->travel_purpose_label }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($guest->employee_id)
                                            <span class="trd-tag trd-tag-accent">Employee</span>
                                        @else
                                            <span class="trd-tag">Non-Employee</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="trd-tag">{{ strtoupper($guest->id_card_type ?? 'KTP') }}</span>
                                    </td>
                                    <td>
                                        <span class="trd-mono text-dark">{{ $guest->id_card_number ?: '-' }}</span>
                                    </td>
                                    <td class="text-center">
                                        {{ $guest->gender ? ucfirst($guest->gender) : '-' }}
                                    </td>
                                    <td>
                                        {{ $guest->place_of_birth ?: '-' }}
                                    </td>
                                    <td class="trd-tabular">
                                        {{ $guest->date_of_birth ? $guest->date_of_birth->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="trd-mono" style="font-size: 12px;">
                                        {{ $guest->phone_number ?: '-' }}
                                    </td>
                                    <td class="pe-3">
                                        @if($guest->preferred_hotel)
                                            <div class="fw-medium text-dark"><i class="bi bi-building me-1 text-muted"></i>{{ $guest->preferred_hotel }}</div>
                                        @endif
                                        @if($guest->specific_needs)
                                            <div class="text-muted" style="font-size: 12px;">{{ $guest->specific_needs }}</div>
                                        @endif
                                        @if(!$guest->preferred_hotel && !$guest->specific_needs)
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar progress & actions -->
        <div class="col-lg-4">
            {{-- C. Tahapan Alur Perjalanan --}}
            @php
                $steps = [
                    [
                        'num' => 1,
                        'label' => 'Permintaan Masuk Antrean',
                        'done' => true,
                    ],
                    [
                        'num' => 2,
                        'label' => 'Inquiry ke Rekanan Vendor',
                        'done' => in_array($travelRequest->status, ['in_inquiry', 'quoted', 'approved', 'booked', 'ticket_issued', 'completed']),
                    ],
                    [
                        'num' => 3,
                        'label' => 'Penawaran Vendor (Quotation)',
                        'done' => in_array($travelRequest->status, ['quoted', 'approved', 'booked', 'ticket_issued', 'completed']),
                    ],
                    [
                        'num' => 4,
                        'label' => 'Pemilihan Opsi / Approval',
                        'done' => in_array($travelRequest->status, ['approved', 'booked', 'ticket_issued', 'completed']),
                    ],
                    [
                        'num' => 5,
                        'label' => 'Final Booking & E-Ticket',
                        'done' => in_array($travelRequest->status, ['booked', 'ticket_issued', 'completed']),
                    ],
                ];
            @endphp
            <div class="trd-card mb-4">
                <div class="trd-card-header">
                    <h2 class="trd-card-title">
                        <i class="bi bi-diagram-3"></i>
                        <span>Tahapan Alur Perjalanan</span>
                    </h2>
                </div>
                <div class="p-3 px-4">
                    <ul class="trd-stepper">
                        @foreach($steps as $step)
                            <li class="trd-step-item {{ $step['done'] ? 'is-done' : '' }}">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="trd-step-marker">
                                        @if($step['done'])
                                            <i class="bi bi-check-lg"></i>
                                        @else
                                            {{ $step['num'] }}
                                        @endif
                                    </span>
                                    <span style="font-size: 13px; font-weight: {{ $step['done'] ? '500' : '400' }}; color: {{ $step['done'] ? 'var(--trd-text-primary)' : 'var(--trd-text-muted)' }};">
                                        {{ $step['label'] }}
                                    </span>
                                </div>
                                @if($step['done'])
                                    <span class="trd-status-pill trd-status-issued" style="font-size: 11px; padding: 2px 7px;">Selesai</span>
                                @else
                                    <span class="text-muted" style="font-size: 11.5px;">Menunggu</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- E. Riwayat Terkait --}}
            <div class="trd-card">
                <div class="trd-card-header">
                    <h2 class="trd-card-title">
                        <i class="bi bi-clock-history"></i>
                        <span>Riwayat Terkait</span>
                    </h2>
                </div>
                <div class="p-3 px-4">
                    <div class="trd-section-heading">Inquiry Vendor</div>
                    @if($travelRequest->inquiries->count() > 0)
                        <div class="d-flex flex-column gap-2 mb-4">
                            @foreach($travelRequest->inquiries as $inq)
                                <div class="trd-subbox">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mb-1">
                                        <a href="{{ route('travel.inquiries.show', $inq) }}" class="text-decoration-none fw-semibold trd-mono" style="font-size: 12.5px;">{{ $inq->inquiry_number }}</a>
                                        <span class="trd-tag" style="font-size: 11px;">
                                            <i class="bi {{ $inq->category_icon }}"></i>{{ $inq->category_label }}
                                        </span>
                                    </div>
                                    <div style="font-size: 12.5px; color: var(--trd-text-primary);">{{ $inq->vendor->name ?? 'Vendor' }}</div>
                                    <div class="text-muted trd-mono" style="font-size: 11.5px; overflow-wrap: anywhere;">
                                        {{ $inq->recipient_email ?: ($inq->vendor->email ?? '-') }}
                                    </div>
                                    <div class="text-muted mt-1 trd-tabular" style="font-size: 11.5px;">
                                        Status: <span class="fw-medium text-dark">{{ ucfirst(strtolower((string) $inq->status)) }}</span> &bull; Penawaran: {{ $inq->quotations->count() }} opsi
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="trd-empty mb-4">
                            <i class="bi bi-envelope-slash"></i>
                            <span>Belum ada inquiry dikirim ke vendor.</span>
                        </div>
                    @endif

                    <div class="trd-section-heading">Booking &amp; E-Ticket</div>
                    @if($travelRequest->bookings->count() > 0)
                        <div class="d-flex flex-column gap-2 mb-3">
                            @foreach($travelRequest->bookings as $bkg)
                                @php
                                    $bkgStatusMeta = [
                                        'confirmed' => ['label' => 'Confirmed', 'class' => 'trd-status-pending'],
                                        'partially_issued' => ['label' => 'Partially issued', 'class' => 'trd-status-inquiry'],
                                        'ticket_issued' => ['label' => 'Ticket issued', 'class' => 'trd-status-booked'],
                                        'verified' => ['label' => 'Verified', 'class' => 'trd-status-issued'],
                                        'completed' => ['label' => 'Completed', 'class' => 'trd-status-completed'],
                                        'cancelled' => ['label' => 'Cancelled', 'class' => 'trd-status-cancelled'],
                                    ][$bkg->status] ?? ['label' => ucfirst(str_replace('_', ' ', (string) $bkg->status)), 'class' => 'trd-status-completed'];
                                @endphp
                                <div class="trd-subbox">
                                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <a href="{{ route('travel.bookings.show', $bkg) }}" class="fw-semibold text-decoration-none trd-mono" style="font-size: 12.5px;">
                                                {{ $bkg->booking_number }}
                                            </a>
                                            @if($bkg->service_category)
                                                <span class="trd-tag" style="font-size: 11px;">
                                                    <i class="bi {{ $bkg->category_icon }}"></i>{{ $bkg->category_label }}
                                                </span>
                                            @else
                                                <span class="trd-tag" style="font-size: 11px;">
                                                    <i class="bi bi-collection"></i>Gabungan
                                                </span>
                                            @endif
                                        </div>
                                        <span class="trd-status-pill {{ $bkgStatusMeta['class'] }}" style="font-size: 11px; padding: 2px 7px;">
                                            <span class="trd-dot"></span>
                                            <span>{{ $bkgStatusMeta['label'] }}</span>
                                        </span>
                                    </div>
                                    <div class="text-muted mb-2" style="font-size: 12px;">Vendor: {{ $bkg->vendor->name ?? '-' }}</div>

                                    @if($bkg->tickets->count() > 0)
                                        <div class="trd-meta-label mb-1">Berkas Tiket / Voucher</div>
                                        <div class="d-flex flex-column gap-1">
                                            @foreach($bkg->tickets as $tkt)
                                                <a href="{{ route('travel.tickets.download', $tkt) }}" class="trd-file-row" target="_blank" title="{{ $tkt->ticket_number }} ({{ $tkt->file_name }})">
                                                    <span class="d-flex align-items-center gap-2 min-w-0 w-100">
                                                        <i class="bi bi-file-earmark-arrow-down text-primary flex-shrink-0"></i>
                                                        <span class="text-truncate trd-mono min-w-0 flex-grow-1" style="font-size: 11.5px;">{{ $tkt->ticket_number }} ({{ $tkt->file_name }})</span>
                                                    </span>
                                                    <span class="d-flex align-items-center flex-wrap gap-1">
                                                        <span class="trd-tag {{ $tkt->trip_direction === 'return' ? 'trd-tag-warning' : '' }}" style="font-size: 10.5px; padding: 1px 6px;">
                                                            {{ $tkt->trip_direction === 'return' ? 'Pulang' : ($tkt->trip_direction === 'round_trip' ? 'PP' : 'Berangkat') }}
                                                        </span>
                                                        @if($tkt->is_verified)
                                                            <span class="trd-status-pill trd-status-issued" style="font-size: 10.5px; padding: 1px 6px;">
                                                                <span class="trd-dot"></span>Diverifikasi
                                                            </span>
                                                        @endif
                                                    </span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-muted" style="font-size: 12px;">Menunggu tiket/voucher diterbitkan oleh rekanan vendor.</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="trd-empty mb-3">
                            <i class="bi bi-ticket-perforated"></i>
                            <span>Belum ada booking konfirmasi.</span>
                        </div>
                    @endif

                    @php
                        $attachments = collect();
                        foreach($travelRequest->inquiries as $inq) {
                            foreach($inq->emailMessages as $msg) {
                                $attachments = $attachments->merge($msg->attachments);
                            }
                        }
                        foreach($travelRequest->bookings as $bkg) {
                            foreach($bkg->emailMessages as $msg) {
                                $attachments = $attachments->merge($msg->attachments);
                            }
                        }
                    @endphp
                    @if($attachments->count() > 0)
                        <div class="trd-section-heading mt-3">Lampiran Vendor (Dokumen/Penawaran)</div>
                        <div class="d-flex flex-column gap-1 mb-1">
                            @foreach($attachments as $att)
                                <a href="{{ route('travel.email-attachments.download', $att) }}" class="trd-file-row" title="{{ $att->attachment_name }}">
                                    <span class="d-flex align-items-center gap-2 min-w-0 w-100">
                                        <i class="bi bi-paperclip text-muted flex-shrink-0"></i>
                                        <span class="text-truncate min-w-0 flex-grow-1">{{ $att->attachment_name }}</span>
                                        <span class="trd-count-chip trd-mono flex-shrink-0" style="font-size: 11px;">{{ number_format($att->file_size / 1024, 0) }} KB</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Minta Revisi Travel Request -->
<div class="modal fade" id="revisionRequestModal" tabindex="-1" aria-labelledby="revisionRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('travel.requests.revision', $travelRequest) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="revisionRequestModalLabel">Minta Revisi Travel Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Catatan / Instruksi Revisi untuk Pemohon <span class="text-danger">*</span></label>
                    <textarea name="revision_notes" class="form-control" rows="4" required placeholder="Jelaskan bagian yang perlu disesuaikan oleh pemohon (contoh: rute, jadwal, atau identitas penumpang)..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-dark">
                    <i class="bi bi-send me-1"></i> Kirim Catatan Revisi
                </button>
            </div>
        </form>
    </div>
</div>

@can('createReturnBooking', $travelRequest)
<div class="modal fade" id="returnBookingModal" tabindex="-1" aria-labelledby="returnBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('travel.requests.return-booking', $travelRequest) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="returnBookingModalLabel">Buat Booking Tiket Pulang Terpisah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Gunakan form ini untuk membuat proses booking tiket pulang terpisah tanpa mengubah booking maupun tiket keberangkatan yang sudah ada.
                </p>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Pilih Penumpang yang Pulang <span class="text-danger">*</span></label>
                    <div class="border rounded p-2.5 bg-light" style="max-height: 180px; overflow-y: auto;">
                        @foreach($travelRequest->passengers as $pax)
                            @php
                                $paxRoute = ($pax->origin && $pax->destination) ? "{$pax->origin} -> {$pax->destination}" : 'Rute belum tersedia';
                            @endphp
                            <div class="form-check mb-1">
                                <input class="form-check-input return-pax-checkbox" type="checkbox" name="passenger_ids[]" value="{{ $pax->id }}" id="returnPax{{ $pax->id }}" {{ $travelRequest->passengers->count() === 1 ? 'checked' : '' }}>
                                <label class="form-check-label small" for="returnPax{{ $pax->id }}">
                                    <strong>{{ $pax->passenger_name }}</strong>
                                    &mdash; {{ strtoupper($pax->id_card_type ?? 'KTP') }} {{ $pax->id_card_number ?: '-' }}
                                    <span class="text-muted">({{ $paxRoute }})</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <div class="form-text small">Pilih minimal satu penumpang yang mengikuti perjalanan pulang.</div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Tanggal Kepulangan <span class="text-danger">*</span></label>
                        <input type="date" name="return_date" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Kota Asal Pulang</label>
                        <input type="text" name="origin" class="form-control" placeholder="Kosongkan untuk rute balik penumpang">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Kota Tujuan Pulang</label>
                        <input type="text" name="destination" class="form-control" placeholder="Kosongkan untuk rute balik penumpang">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Jenis Layanan</label>
                        <select name="service_type" class="form-select">
                            <option value="flight">Tiket Pesawat</option>
                            <option value="train">Kereta Api</option>
                            <option value="bus">Bus Travel</option>
                            <option value="ferry">Kapal Laut</option>
                            <option value="car_rental">Rental Mobil / Transport</option>
                            <option value="hotel">Hotel / Penginapan</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Nama Layanan / Maskapai</label>
                        <input type="text" name="service_name" class="form-control" placeholder="Opsional (mis. Lion Air)">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">No. Penerbangan / Armada</label>
                        <input type="text" name="flight_number" class="form-control" placeholder="Opsional (mis. JT-610)">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Jam Pulang</label>
                        <input type="text" name="service_time" class="form-control" placeholder="17:00 WIB">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Biaya Layanan Pulang (Rp)</label>
                        <input type="number" step="0.01" min="0" name="actual_cost" class="form-control" placeholder="Kosongkan jika menunggu konfirmasi biaya vendor">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Catatan Tambahan</label>
                        <textarea name="notes" class="form-control" rows="1" placeholder="Catatan maskapai/jam kepulangan..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i> Buat Booking Tiket Pulang
                </button>
            </div>
        </form>
    </div>
</div>
@endcan

@can('createManualBooking', $travelRequest)
@php
    $currentActiveVendor = $activeVendor ?? (\App\Models\Travel\TravelVendorControl::find(1)?->active_vendor_id ? \App\Models\Travel\Vendor::find(\App\Models\Travel\TravelVendorControl::find(1)->active_vendor_id) : \App\Models\Travel\Vendor::where('is_active', true)->first());
@endphp
<div class="modal fade" id="manualBookingModal" tabindex="-1" aria-labelledby="manualBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <form method="POST" action="{{ route('travel.requests.manual-booking', $travelRequest) }}" class="modal-content" id="manualBookingForm">
            @csrf
            <div class="modal-header bg-light">
                <h5 class="modal-title" id="manualBookingModalLabel">
                    <i class="bi bi-journal-plus me-1 text-success"></i> Catat Pemesanan Manual (Direct Booking)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 px-3 small mb-3">
                    <i class="bi bi-info-circle me-1"></i> Gunakan formulir ini untuk mencatat hasil pemesanan yang dilakukan langsung kepada vendor (via WhatsApp, telepon, atau website vendor). Kategori booking ditentukan secara otomatis berdasarkan jenis layanan yang Anda masukkan.
                </div>

                {{-- Header Rekanan Vendor (Read-Only) --}}
                <div class="card mb-3 border">
                    <div class="card-header bg-white py-2 fw-semibold small text-primary d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-building me-1"></i> 1. Informasi Rekanan Vendor (Ditetapkan Sistem)</span>
                        <span class="badge bg-success">Vendor Aktif</span>
                    </div>
                    <div class="card-body py-2.5">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Nama Rekanan Vendor</label>
                                <input type="text" class="form-control form-control-sm bg-light text-dark fw-semibold" value="{{ $currentActiveVendor ? $currentActiveVendor->name . ' (' . $currentActiveVendor->code . ')' : 'Tidak ada vendor aktif yang tersedia' }}" readonly disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Kontak Vendor</label>
                                <input type="text" class="form-control form-control-sm bg-light" value="{{ $currentActiveVendor ? ($currentActiveVendor->phone ?: $currentActiveVendor->email ?: '-') : '-' }}" readonly disabled>
                            </div>
                        </div>
                        <div class="form-text small mt-1 text-muted">
                            <i class="bi bi-shield-check text-success me-1"></i> Vendor ditetapkan otomatis sesuai vendor aktif yang berlaku. Anda tidak perlu memilih vendor atau kategori secara manual.
                        </div>
                    </div>
                </div>

                {{-- Bukti Komunikasi Opsional --}}
                <div class="card mb-3 border">
                    <div class="card-header bg-white py-2 fw-semibold small text-secondary">
                        2. Catatan Komunikasi & PIC Pemesanan (Opsional)
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Saluran Komunikasi</label>
                                <select name="communication_channel" class="form-select form-select-sm">
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="phone">Telepon</option>
                                    <option value="website">Website Vendor</option>
                                    <option value="direct">Komunikasi Langsung</option>
                                    <option value="other">Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Nama PIC Vendor</label>
                                <input type="text" name="vendor_pic_name" class="form-control form-control-sm" placeholder="Mis. Bpk Budi">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Kontak / No. Telepon PIC</label>
                                <input type="text" name="vendor_pic_contact" class="form-control form-control-sm" placeholder="Mis. 08123456789">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Catatan Tambahan</label>
                                <input type="text" name="communication_notes" class="form-control form-control-sm" placeholder="Mis. Kesepakatan harga korporat">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Detail Layanan yang Dipesan --}}
                <div class="card border">
                    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                        <span class="fw-semibold small text-primary">3. Rincian Layanan yang Berhasil Dipesan</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="addServiceRowBtn">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Layanan
                        </button>
                    </div>
                    <div class="card-body p-2" id="servicesContainer">
                        {{-- Row Layanan Default (Index 0) --}}
                        <div class="service-item-card border rounded p-3 mb-2 bg-light" data-index="0">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                <span class="fw-bold small text-dark service-row-title">Layanan #1</span>
                                <button type="button" class="btn btn-sm btn-link text-danger remove-service-btn p-0" style="display: none;">
                                    <i class="bi bi-trash me-1"></i> Hapus
                                </button>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-md-2 svc-type-col">
                                    <label class="form-label small fw-semibold">Jenis Layanan <span class="text-danger">*</span></label>
                                    <select name="services[0][service_type]" class="form-select form-select-sm svc-type-select" required>
                                        <option value="flight">Pesawat</option>
                                        <option value="hotel">Hotel</option>
                                        <option value="train">Kereta Api</option>
                                        <option value="bus">Bus Travel</option>
                                        <option value="car_rental">Rental Mobil</option>
                                        <option value="ferry">Kapal Laut</option>
                                        <option value="other">Lainnya</option>
                                    </select>
                                </div>
                                <div class="col-md-2 segment-col">
                                    <label class="form-label small fw-semibold label-trip-segment">Segmen Perjalanan <span class="text-danger">*</span></label>
                                    <select name="services[0][trip_segment]" class="form-select form-select-sm trip-segment-select">
                                        <option value="departure">Keberangkatan (Departure)</option>
                                        <option value="return">Kepulangan (Return)</option>
                                    </select>
                                </div>
                                <div class="col-md-3 service-name-col">
                                    <label class="form-label small fw-semibold label-service-name">Nama Layanan / Maskapai <span class="text-danger">*</span></label>
                                    <input type="text" name="services[0][service_name]" class="form-control form-control-sm" placeholder="Mis. Garuda GA-142 / Hotel Santika" required>
                                </div>
                                <div class="col-md-2 flight-number-col">
                                    <label class="form-label small fw-semibold label-flight-number">No. Armada / Kamar</label>
                                    <input type="text" name="services[0][flight_number]" class="form-control form-control-sm" placeholder="Mis. GA-142 / Deluxe">
                                </div>
                                <div class="col-md-3 booking-reference-col">
                                    <label class="form-label small fw-semibold">Kode Booking / PNR Vendor</label>
                                    <input type="text" name="services[0][booking_reference]" class="form-control form-control-sm" placeholder="Mis. PNR-XYZ123">
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-md-3 service-date-col">
                                    <label class="form-label small fw-semibold label-service-date">Tanggal Layanan <span class="text-danger">*</span></label>
                                    <input type="date" name="services[0][service_date]" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-3 service-end-date-col">
                                    <label class="form-label small fw-semibold label-service-end-date">Tanggal Selesai (Opsional)</label>
                                    <input type="date" name="services[0][service_end_date]" class="form-control form-control-sm input-service-end-date">
                                </div>
                                <div class="col-md-2 service-time-col">
                                    <label class="form-label small fw-semibold label-service-time">Jam / Waktu</label>
                                    <input type="text" name="services[0][service_time]" class="form-control form-control-sm" placeholder="08:30 WIB">
                                </div>
                                <div class="col-md-4 cost-col">
                                    <label class="form-label small fw-semibold">Biaya Riil Satuan (Rp) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" name="services[0][actual_cost]" class="form-control form-control-sm" placeholder="0.00" required>
                                </div>
                            </div>

                            <div class="passenger-selection-section">
                                @php
                                    $individualBookingPax = isset($flightPassengers) && $flightPassengers->isNotEmpty()
                                        ? $flightPassengers
                                        : $travelRequest->passengers;
                                    $sharedBookingPax = isset($hotelGuests) && $hotelGuests->isNotEmpty()
                                        ? $hotelGuests
                                        : $travelRequest->passengers;
                                @endphp
                                {{-- Individual Service: Single-Select Journey Dropdown (PP = 2 Opsi, One Way = 1 Opsi) --}}
                                <div class="pax-single-wrapper">
                                    <label class="form-label small fw-semibold">Pilih Penumpang &amp; Perjalanan <span class="text-danger">*</span></label>
                                    <select name="services[0][passenger_ids][]" class="form-select form-select-sm pax-single-select" required>
                                        <option value="">-- Pilih Penumpang &amp; Rute Perjalanan --</option>
                                        @php $firstJourneySelected = false; @endphp
                                        @foreach($individualBookingPax as $pax)
                                            @php
                                                $paxNik = $pax->id_card_number ?: '-';
                                                $hasPaxRoute = !empty($pax->origin) && !empty($pax->destination);
                                                $depRoute = $hasPaxRoute ? "{$pax->origin} → {$pax->destination}" : 'Rute belum tersedia';
                                                $retRoute = $hasPaxRoute ? "{$pax->destination} → {$pax->origin}" : 'Rute belum tersedia';
                                                $isOneWay = ($pax->ticket_booking_plan === 'one_way');
                                            @endphp
                                            @if($isOneWay)
                                                <option value="{{ $pax->id }}:one_way" data-segment="departure" {{ !$firstJourneySelected ? 'selected' : '' }}>
                                                    {{ $pax->passenger_name }} — {{ $paxNik }} — One Way — {{ $depRoute }}
                                                </option>
                                                @php $firstJourneySelected = true; @endphp
                                            @else
                                                <option value="{{ $pax->id }}:departure" data-segment="departure" {{ !$firstJourneySelected ? 'selected' : '' }}>
                                                    {{ $pax->passenger_name }} — {{ $paxNik }} — Departure — {{ $depRoute }}
                                                </option>
                                                @php $firstJourneySelected = true; @endphp
                                                <option value="{{ $pax->id }}:return" data-segment="return">
                                                    {{ $pax->passenger_name }} — {{ $paxNik }} — Return — {{ $retRoute }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <div class="form-text small text-muted">Layanan individual: pilih 1 perjalanan penumpang per baris (Departure / Return / One Way).</div>
                                </div>

                                {{-- Shared Service: Multi-Select Dropdown (1 Opsi per Penumpang) --}}
                                <div class="pax-multi-wrapper" style="display: none;">
                                    <label class="form-label small fw-semibold">Pilih Penumpang (Shared Service) <span class="text-danger">*</span></label>
                                    <select name="services[0][passenger_ids][]" class="form-select form-select-sm pax-multi-select" multiple size="{{ min(4, max(2, $sharedBookingPax->count())) }}">
                                        @foreach($sharedBookingPax as $pax)
                                            <option value="{{ $pax->id }}" selected>
                                                {{ $pax->passenger_name }} — {{ $pax->id_card_number ?: '-' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text small text-muted">Tahan tombol <kbd>Ctrl</kbd> (Windows) atau <kbd>Cmd</kbd> (Mac) untuk memilih beberapa penumpang.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-circle me-1"></i> Simpan Booking Manual
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const addBtn = document.getElementById('addServiceRowBtn');
    const container = document.getElementById('servicesContainer');
    let serviceCounter = 1;

    function updateServiceItemFields(card) {
        const typeSelect = card.querySelector('.svc-type-select');
        if (!typeSelect) return;
        const type = typeSelect.value;

        const segmentCol = card.querySelector('.segment-col');
        const segmentSelect = card.querySelector('.trip-segment-select');
        const serviceNameCol = card.querySelector('.service-name-col');
        const flightNumberCol = card.querySelector('.flight-number-col');
        const bookingRefCol = card.querySelector('.booking-reference-col');

        const serviceDateCol = card.querySelector('.service-date-col');
        const serviceEndDateCol = card.querySelector('.service-end-date-col');
        const serviceTimeCol = card.querySelector('.service-time-col');
        const costCol = card.querySelector('.cost-col');

        const labelStartDate = card.querySelector('.label-service-date');
        const labelEndDate = card.querySelector('.label-service-end-date');
        const inputEndDate = card.querySelector('.input-service-end-date');
        const labelFlightNumber = card.querySelector('.label-flight-number');
        const labelServiceTime = card.querySelector('.label-service-time');
        const labelServiceName = card.querySelector('.label-service-name');

        const paxSingleWrapper = card.querySelector('.pax-single-wrapper');
        const paxSingleSelect = card.querySelector('.pax-single-select');
        const paxMultiWrapper = card.querySelector('.pax-multi-wrapper');
        const paxMultiSelect = card.querySelector('.pax-multi-select');

        const isIndividual = ['flight', 'train', 'bus', 'ferry'].includes(type);

        // 1. Pengaturan Penumpang: Individual (Single Select) vs Shared (Multi Select)
        if (isIndividual) {
            if (paxSingleWrapper) paxSingleWrapper.style.display = '';
            if (paxSingleSelect) {
                paxSingleSelect.disabled = false;
                paxSingleSelect.required = true;
            }
            if (paxMultiWrapper) paxMultiWrapper.style.display = 'none';
            if (paxMultiSelect) {
                paxMultiSelect.disabled = true;
                paxMultiSelect.required = false;
            }
        } else {
            if (paxSingleWrapper) paxSingleWrapper.style.display = 'none';
            if (paxSingleSelect) {
                paxSingleSelect.disabled = true;
                paxSingleSelect.required = false;
            }
            if (paxMultiWrapper) paxMultiWrapper.style.display = '';
            if (paxMultiSelect) {
                paxMultiSelect.disabled = false;
                paxMultiSelect.required = true;
            }
        }

        // 2. Pengaturan Field Jadwal & Segmen
        if (type === 'flight') {
            // Flight: Hapus dropdown segmen, label Tanggal Keberangkatan, sembunyikan Tanggal Selesai
            if (segmentCol) segmentCol.style.display = 'none';
            if (segmentSelect) {
                segmentSelect.disabled = true;
                segmentSelect.value = '';
                segmentSelect.required = false;
            }
            if (serviceNameCol) serviceNameCol.className = 'col-md-4 service-name-col';
            if (flightNumberCol) flightNumberCol.className = 'col-md-3 flight-number-col';
            if (bookingRefCol) bookingRefCol.className = 'col-md-3 booking-reference-col';

            if (serviceDateCol) serviceDateCol.className = 'col-md-4 service-date-col';
            if (serviceEndDateCol) serviceEndDateCol.style.display = 'none';
            if (inputEndDate) {
                inputEndDate.disabled = true;
                inputEndDate.value = '';
                inputEndDate.required = false;
            }
            if (serviceTimeCol) serviceTimeCol.className = 'col-md-3 service-time-col';
            if (costCol) costCol.className = 'col-md-5 cost-col';

            if (labelStartDate) labelStartDate.innerHTML = 'Tanggal Keberangkatan <span class="text-danger">*</span>';
            if (labelFlightNumber) labelFlightNumber.textContent = 'No. Penerbangan';
            if (labelServiceName) labelServiceName.innerHTML = 'Nama Maskapai <span class="text-danger">*</span>';
            if (labelServiceTime) labelServiceTime.textContent = 'Jam Keberangkatan';
        } else if (['train', 'bus', 'ferry'].includes(type)) {
            // Transportasi Non-Flight: Segmen aktif, Tanggal Layanan & Tanggal Selesai opsional
            if (segmentCol) segmentCol.style.display = '';
            if (segmentSelect) {
                segmentSelect.disabled = false;
                segmentSelect.required = true;
                if (!segmentSelect.value) segmentSelect.value = 'departure';
            }
            if (serviceNameCol) serviceNameCol.className = 'col-md-3 service-name-col';
            if (flightNumberCol) flightNumberCol.className = 'col-md-2 flight-number-col';
            if (bookingRefCol) bookingRefCol.className = 'col-md-3 booking-reference-col';

            if (serviceDateCol) serviceDateCol.className = 'col-md-3 service-date-col';
            if (serviceEndDateCol) serviceEndDateCol.style.display = '';
            if (inputEndDate) {
                inputEndDate.disabled = false;
                inputEndDate.required = false;
            }
            if (serviceTimeCol) serviceTimeCol.className = 'col-md-2 service-time-col';
            if (costCol) costCol.className = 'col-md-4 cost-col';

            if (labelStartDate) labelStartDate.innerHTML = 'Tanggal Layanan <span class="text-danger">*</span>';
            if (labelEndDate) labelEndDate.innerHTML = 'Tanggal Selesai (Opsional)';

            if (type === 'train') {
                if (labelFlightNumber) labelFlightNumber.textContent = 'No. Kereta / Gerbong';
                if (labelServiceName) labelServiceName.innerHTML = 'Nama Kereta Api <span class="text-danger">*</span>';
                if (labelServiceTime) labelServiceTime.textContent = 'Jam Keberangkatan';
            } else if (type === 'bus') {
                if (labelFlightNumber) labelFlightNumber.textContent = 'No. Bus / Armada';
                if (labelServiceName) labelServiceName.innerHTML = 'Nama Operator Bus <span class="text-danger">*</span>';
                if (labelServiceTime) labelServiceTime.textContent = 'Jam Keberangkatan';
            } else {
                if (labelFlightNumber) labelFlightNumber.textContent = 'Nama Kapal / Armada';
                if (labelServiceName) labelServiceName.innerHTML = 'Nama Kapal Laut <span class="text-danger">*</span>';
                if (labelServiceTime) labelServiceTime.textContent = 'Jam Keberangkatan';
            }
        } else if (type === 'hotel') {
            // Hotel: Segmen disembunyikan, Tanggal Check-in & Tanggal Check-out wajib
            if (segmentCol) segmentCol.style.display = 'none';
            if (segmentSelect) {
                segmentSelect.disabled = true;
                segmentSelect.value = '';
                segmentSelect.required = false;
            }
            if (serviceNameCol) serviceNameCol.className = 'col-md-4 service-name-col';
            if (flightNumberCol) flightNumberCol.className = 'col-md-3 flight-number-col';
            if (bookingRefCol) bookingRefCol.className = 'col-md-3 booking-reference-col';

            if (serviceDateCol) serviceDateCol.className = 'col-md-3 service-date-col';
            if (serviceEndDateCol) serviceEndDateCol.style.display = '';
            if (inputEndDate) {
                inputEndDate.disabled = false;
                inputEndDate.required = true;
            }
            if (serviceTimeCol) serviceTimeCol.className = 'col-md-2 service-time-col';
            if (costCol) costCol.className = 'col-md-4 cost-col';

            if (labelStartDate) labelStartDate.innerHTML = 'Tanggal Check-in <span class="text-danger">*</span>';
            if (labelEndDate) labelEndDate.innerHTML = 'Tanggal Check-out <span class="text-danger">*</span>';
            if (labelFlightNumber) labelFlightNumber.textContent = 'Tipe / No. Kamar';
            if (labelServiceName) labelServiceName.innerHTML = 'Nama Hotel & Penginapan <span class="text-danger">*</span>';
            if (labelServiceTime) labelServiceTime.textContent = 'Waktu Check-in / Out';
        } else if (type === 'car_rental') {
            // Rental Mobil: Segmen disembunyikan, Mulai & Selesai Penggunaan wajib
            if (segmentCol) segmentCol.style.display = 'none';
            if (segmentSelect) {
                segmentSelect.disabled = true;
                segmentSelect.value = '';
                segmentSelect.required = false;
            }
            if (serviceNameCol) serviceNameCol.className = 'col-md-4 service-name-col';
            if (flightNumberCol) flightNumberCol.className = 'col-md-3 flight-number-col';
            if (bookingRefCol) bookingRefCol.className = 'col-md-3 booking-reference-col';

            if (serviceDateCol) serviceDateCol.className = 'col-md-3 service-date-col';
            if (serviceEndDateCol) serviceEndDateCol.style.display = '';
            if (inputEndDate) {
                inputEndDate.disabled = false;
                inputEndDate.required = true;
            }
            if (serviceTimeCol) serviceTimeCol.className = 'col-md-2 service-time-col';
            if (costCol) costCol.className = 'col-md-4 cost-col';

            if (labelStartDate) labelStartDate.innerHTML = 'Tanggal Mulai Penggunaan <span class="text-danger">*</span>';
            if (labelEndDate) labelEndDate.innerHTML = 'Tanggal Selesai Penggunaan <span class="text-danger">*</span>';
            if (labelFlightNumber) labelFlightNumber.textContent = 'Tipe Kendaraan / Driver';
            if (labelServiceName) labelServiceName.innerHTML = 'Penyedia Rental Mobil <span class="text-danger">*</span>';
            if (labelServiceTime) labelServiceTime.textContent = 'Waktu Pengambilan';
        } else {
            // Other: Segmen disembunyikan, Tanggal Layanan & Tanggal Selesai opsional
            if (segmentCol) segmentCol.style.display = 'none';
            if (segmentSelect) {
                segmentSelect.disabled = true;
                segmentSelect.value = '';
                segmentSelect.required = false;
            }
            if (serviceNameCol) serviceNameCol.className = 'col-md-4 service-name-col';
            if (flightNumberCol) flightNumberCol.className = 'col-md-3 flight-number-col';
            if (bookingRefCol) bookingRefCol.className = 'col-md-3 booking-reference-col';

            if (serviceDateCol) serviceDateCol.className = 'col-md-3 service-date-col';
            if (serviceEndDateCol) serviceEndDateCol.style.display = '';
            if (inputEndDate) {
                inputEndDate.disabled = false;
                inputEndDate.required = false;
            }
            if (serviceTimeCol) serviceTimeCol.className = 'col-md-2 service-time-col';
            if (costCol) costCol.className = 'col-md-4 cost-col';

            if (labelStartDate) labelStartDate.innerHTML = 'Tanggal Layanan <span class="text-danger">*</span>';
            if (labelEndDate) labelEndDate.innerHTML = 'Tanggal Selesai (Opsional)';
            if (labelFlightNumber) labelFlightNumber.textContent = 'Keterangan / Referensi';
            if (labelServiceName) labelServiceName.innerHTML = 'Nama Layanan <span class="text-danger">*</span>';
            if (labelServiceTime) labelServiceTime.textContent = 'Jam / Waktu';
        }
    }

    if (container) {
        // Initial setup for existing rows
        container.querySelectorAll('.service-item-card').forEach(function (card) {
            updateServiceItemFields(card);
            const typeSelect = card.querySelector('.svc-type-select');
            if (typeSelect) {
                typeSelect.addEventListener('change', function () {
                    updateServiceItemFields(card);
                });
            }
        });

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                const firstCard = container.querySelector('.service-item-card');
                if (!firstCard) return;

                const newCard = firstCard.cloneNode(true);
                newCard.dataset.index = serviceCounter;
                newCard.querySelector('.service-row-title').textContent = 'Layanan #' + (serviceCounter + 1);

                const removeBtn = newCard.querySelector('.remove-service-btn');
                removeBtn.style.display = 'inline-block';
                removeBtn.addEventListener('click', function () {
                    newCard.remove();
                });

                // Update names and ids for the new row
                newCard.querySelectorAll('input, select').forEach(function (el) {
                    if (el.name) {
                        el.name = el.name.replace(/services\[\d+\]/, 'services[' + serviceCounter + ']');
                    }
                    if (el.id) {
                        el.id = el.id.replace(/_\d+_/, '_' + serviceCounter + '_');
                    }
                    if (el.type === 'text' || el.type === 'number' || el.type === 'date') {
                        if (!el.name.includes('passenger_ids')) {
                            el.value = '';
                        }
                    }
                });

                // Update checkbox labels
                newCard.querySelectorAll('label.form-check-label').forEach(function (label) {
                    if (label.htmlFor) {
                        label.htmlFor = label.htmlFor.replace(/_\d+_/, '_' + serviceCounter + '_');
                    }
                });

                container.appendChild(newCard);

                // Attach dynamic behavior to new row
                updateServiceItemFields(newCard);
                const newTypeSelect = newCard.querySelector('.svc-type-select');
                if (newTypeSelect) {
                    newTypeSelect.addEventListener('change', function () {
                        updateServiceItemFields(newCard);
                    });
                }

                serviceCounter++;
            });
        }
    }
});
</script>
@endcan
@endsection
