@extends('layouts.app')

@section('title', 'Detail Booking ' . $booking->booking_number . ' — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .booking-detail-shell {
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

    .booking-detail-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }

    .booking-detail-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    .booking-detail-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    .booking-detail-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    .booking-detail-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .booking-detail-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    .booking-detail-shell .ed-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 6px;
    }

    .booking-detail-shell .ed-page-title {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.25;
    }

    .booking-detail-shell .ed-page-subtitle {
        font-size: 13.5px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    .booking-detail-shell .ed-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .booking-detail-shell .ed-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        font-family: 'Inter', sans-serif;
        font-size: 12.5px;
        font-weight: 500;
        line-height: 1;
        border-radius: 8px;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .booking-detail-shell .ed-btn-primary {
        background: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .booking-detail-shell .ed-btn-primary:hover {
        background: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .booking-detail-shell .ed-btn-success {
        background: #15803D;
        border-color: #15803D;
        color: #FFFFFF;
    }

    .booking-detail-shell .ed-btn-success:hover {
        background: #166534;
        border-color: #166534;
        color: #FFFFFF;
    }

    .booking-detail-shell .ed-btn-quiet {
        background: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .booking-detail-shell .ed-btn-quiet:hover {
        background: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .booking-detail-shell .ed-btn-danger-quiet {
        background: var(--ed-surface);
        border-color: #FECACA;
        color: #B91C1C;
    }

    .booking-detail-shell .ed-btn-danger-quiet:hover {
        background: #FEF2F2;
        border-color: #FCA5A5;
        color: #991B1B;
    }

    .booking-detail-shell .ed-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        white-space: nowrap;
    }

    .booking-detail-shell .ed-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.3;
        white-space: nowrap;
    }

    .booking-detail-shell .ed-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .booking-detail-shell .ed-status-confirmed { background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; }
    .booking-detail-shell .ed-status-confirmed .ed-status-dot { background: #2563EB; }

    .booking-detail-shell .ed-status-issued { background: #ECFDF5; color: #15803D; border: 1px solid #BBF7D0; }
    .booking-detail-shell .ed-status-issued .ed-status-dot { background: #16A34A; }

    .booking-detail-shell .ed-status-partial { background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; }
    .booking-detail-shell .ed-status-partial .ed-status-dot { background: #D97706; }

    .booking-detail-shell .ed-status-cancelled { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }
    .booking-detail-shell .ed-status-cancelled .ed-status-dot { background: #DC2626; }

    .booking-detail-shell .ed-status-neutral { background: var(--ed-surface-muted); color: var(--ed-text-secondary); border: 1px solid var(--ed-border); }
    .booking-detail-shell .ed-status-neutral .ed-status-dot { background: #94A3B8; }

    .booking-detail-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .booking-detail-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        background: var(--ed-surface);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .booking-detail-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .booking-detail-shell .ed-card-subtitle {
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin: 2px 0 0;
    }

    .booking-detail-shell .ed-card-body {
        padding: 18px 20px;
    }

    .booking-detail-shell .ed-field-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-muted);
        margin-bottom: 3px;
        display: block;
    }

    .booking-detail-shell .ed-field-value {
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.4;
    }

    .booking-detail-shell .ed-credit-tile {
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
        padding: 12px 14px;
        height: 100%;
    }

    .booking-detail-shell .ed-credit-val {
        font-size: 15px;
        font-weight: 600;
        line-height: 1.35;
        display: block;
        margin-top: 2px;
    }

    /* Tables (Layanan Dipesan & Berkas Tiket) */
    .booking-detail-shell .booking-services-scroll-wrapper,
    .booking-detail-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        position: relative;
    }

    .booking-detail-shell .booking-services-scroll-wrapper {
        max-height: 440px;
        overflow-y: auto;
    }

    .booking-detail-shell .ed-table,
    .booking-detail-shell .booking-services-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .booking-detail-shell .booking-services-table {
        min-width: 1140px;
    }

    .booking-detail-shell .ed-table thead th,
    .booking-detail-shell .booking-services-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 11.5px;
        font-weight: 600;
        padding: 10px 10px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .booking-detail-shell .booking-services-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        box-shadow: inset 0 -1px 0 var(--ed-border);
    }

    .booking-detail-shell .ed-table tbody td,
    .booking-detail-shell .booking-services-table tbody td {
        padding: 11px 10px;
        font-size: 12.5px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
        line-height: 1.45;
    }

    .booking-detail-shell .ed-table tbody tr:last-child td,
    .booking-detail-shell .booking-services-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .booking-detail-shell .ed-table tbody tr:hover td,
    .booking-detail-shell .booking-services-table tbody tr:hover td {
        background: #F8FAFC;
    }

    .booking-detail-shell .ed-type-chip {
        display: inline-block;
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 11px;
        font-weight: 600;
        color: var(--ed-navy);
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 5px;
        padding: 2px 7px;
        white-space: nowrap;
    }

    .booking-detail-shell .ed-seg-chip {
        display: inline-block;
        font-size: 11px;
        font-weight: 500;
        border-radius: 5px;
        padding: 2px 7px;
        white-space: nowrap;
    }

    .booking-detail-shell .ed-seg-dep {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
    }

    .booking-detail-shell .ed-seg-ret {
        background: #F0F9FF;
        color: #0369A1;
        border: 1px solid #BAE6FD;
    }

    .booking-detail-shell .ed-purpose-chip {
        display: inline-block;
        font-size: 11px;
        font-weight: 500;
        background: var(--ed-surface-muted);
        color: #334155;
        border: 1px solid var(--ed-border);
        border-radius: 5px;
        padding: 2px 7px;
        white-space: nowrap;
    }

    .booking-detail-shell .ed-shared-chip {
        display: inline-block;
        font-size: 11px;
        font-weight: 500;
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
        border-radius: 5px;
        padding: 2px 7px;
        white-space: nowrap;
    }

    .booking-detail-shell .ed-btn-row {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 30px;
        padding: 0 10px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 6px;
        border: 1px solid var(--ed-border-strong);
        background: var(--ed-surface);
        color: var(--ed-text-secondary);
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .booking-detail-shell .ed-btn-row:hover {
        background: #EFF6FF;
        border-color: #BFDBFE;
        color: var(--ed-action-hover);
    }

    .booking-detail-shell .ed-btn-row-success {
        background: #15803D;
        border-color: #15803D;
        color: #FFFFFF;
    }

    .booking-detail-shell .ed-btn-row-success:hover {
        background: #166534;
        border-color: #166534;
        color: #FFFFFF;
    }

    /* Form Controls inside Upload Card */
    .booking-detail-shell .form-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
    }

    .booking-detail-shell .form-control,
    .booking-detail-shell .form-select {
        font-size: 13px;
        color: var(--ed-text-primary);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        min-height: 36px;
    }

    .booking-detail-shell select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding: 0.4rem 2.15rem 0.4rem 0.75rem !important;
        height: 36px;
        line-height: 1.4;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    @media (max-width: 575.98px) {
        .booking-detail-shell .ed-header-actions {
            width: 100%;
        }
        .booking-detail-shell .ed-header-actions .ed-btn {
            flex: 1 1 auto;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 booking-detail-shell">
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Travel Management</span>
        <span>/</span>
        <a href="{{ route('travel.bookings.index') }}">Booking &amp; Tiket</a>
        <span>/</span>
        <span class="ed-bc-active ed-mono" aria-current="page">{{ $booking->booking_number }}</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title ed-mono">{{ $booking->booking_number }}</h1>
                @if($booking->service_category)
                    <span class="ed-meta-chip">
                        <i class="bi {{ $booking->category_icon }} text-primary"></i>
                        <span>{{ $booking->category_label }}</span>
                    </span>
                @else
                    <span class="ed-meta-chip">
                        <i class="bi bi-collection"></i>
                        <span>Gabungan (Legacy)</span>
                    </span>
                @endif
                @php
                    $statusPillClass = [
                        'confirmed' => 'ed-status-confirmed',
                        'ticket_issued' => 'ed-status-issued',
                        'partially_issued' => 'ed-status-partial',
                        'verified' => 'ed-status-issued',
                        'completed' => 'ed-status-neutral',
                        'cancelled' => 'ed-status-cancelled',
                    ][$booking->status] ?? 'ed-status-neutral';
                @endphp
                <span class="ed-status-pill {{ $statusPillClass }}">
                    <span class="ed-status-dot"></span>
                    <span>{{ strtoupper(str_replace('_', ' ', $booking->status)) }}</span>
                </span>
            </div>
            <p class="ed-page-subtitle">
                Vendor: <strong style="color: var(--ed-text-primary);">{{ $booking->vendor->name }}</strong>
                &bull; Dikonfirmasi pada <span class="ed-mono">{{ $booking->confirmed_at ? $booking->confirmed_at->format('d/m/Y H:i') : '-' }}</span>
            </p>
        </div>

        <div class="ed-header-actions">
            <a href="{{ route('travel.bookings.index') }}" class="ed-btn ed-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Daftar Booking</span>
            </a>

            @if($booking->quotationPackage?->inquiry)
                @can('poll', $booking->quotationPackage->inquiry)
                    <form method="POST" action="{{ route('travel.inquiries.poll', $booking->quotationPackage->inquiry) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="ed-btn ed-btn-quiet" title="Periksa balasan vendor dan lampiran e-ticket/voucher dari mailbox HR/GA HO">
                            <i class="bi bi-arrow-clockwise text-primary"></i>
                            <span>Periksa Email / Tiket Masuk</span>
                        </button>
                    </form>
                @endcan
            @endif

            @php
                $hasOutboundFinalConfirm = $booking->emailMessages->where('direction', 'outbound')->filter(function ($m) {
                    return str_contains($m->subject, 'Final Booking Confirmation');
                })->count() > 0;
            @endphp

            @if($booking->status === 'confirmed' && !$hasOutboundFinalConfirm)
                @can('sendFinalConfirmation', $booking)
                    <button type="button" class="ed-btn ed-btn-primary" data-bs-toggle="modal" data-bs-target="#finalConfirmModal">
                        <i class="bi bi-envelope-check"></i>
                        <span>Kirim Final Confirmation ke Vendor</span>
                    </button>
                @endcan
            @endif

            @if($booking->status === 'confirmed')
                @can('issueTicket', $booking)
                    <form method="POST" action="{{ route('travel.bookings.issue-ticket', $booking) }}" class="d-inline" onsubmit="return confirm('Apakah seluruh dokumen tiket/voucher untuk layanan aktif sudah diunggah dan siap diverifikasi?');">
                        @csrf
                        <button type="submit" class="ed-btn ed-btn-success" title="Verifikasi seluruh berkas yang telah diunggah dan terbitkan Travel Order">
                            <i class="bi bi-patch-check"></i>
                            <span>Tetapkan Ticket/Voucher Issued</span>
                        </button>
                    </form>
                @endcan
            @endif

            @can('update', $booking)
                @if(!$booking->hasVerifiedTicketsOrOrders())
                    <button type="button" class="ed-btn ed-btn-quiet" data-bs-toggle="modal" data-bs-target="#addPassengerModal">
                        <i class="bi bi-person-plus"></i>
                        <span>Tambah Penumpang</span>
                    </button>
                    <button type="button" class="ed-btn ed-btn-quiet" data-bs-toggle="modal" data-bs-target="#editBookingModal">
                        <i class="bi bi-pencil-square"></i>
                        <span>Edit Booking</span>
                    </button>
                @else
                    <span class="ed-meta-chip" style="background: #FFFBEB; border-color: #FDE68A; color: #B45309;" title="Tiket telah diverifikasi atau Travel Order telah diterbitkan">
                        <i class="bi bi-lock-fill"></i>
                        <span>Perubahan membutuhkan proses koreksi khusus</span>
                    </span>
                @endif
            @endcan

            @can('cancel', $booking)
                <button type="button" class="ed-btn ed-btn-danger-quiet" data-bs-toggle="modal" data-bs-target="#cancelBookingModal">
                    <i class="bi bi-x-circle"></i>
                    <span>Batalkan Booking</span>
                </button>
            @endcan

            <a href="{{ route('travel.requests.show', $booking->travelRequest) }}" class="ed-btn ed-btn-quiet">
                <span>Lihat Permintaan {{ $booking->travelRequest->request_number }}</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 8px;">
            <i class="bi bi-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 8px;">
            <i class="bi bi-exclamation-triangle me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 8px;">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Rincian Booking &amp; Rekanan</h2>
                    <span class="ed-meta-chip">
                        {{ $booking->booking_type === 'return' ? 'Tiket Pulang Terpisah' : 'Booking Utama' }}
                    </span>
                </div>
                <div class="ed-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6 col-md-3">
                            <span class="ed-field-label">Vendor Rekanan</span>
                            <div class="ed-field-value">{{ $booking->vendor->name }}</div>
                            <div style="font-size: 12px; color: var(--ed-text-muted);">{{ $booking->vendor->email }}</div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <span class="ed-field-label">Total Biaya Aktual</span>
                            @if($booking->booking_type === 'return' && (float) $booking->total_actual_amount <= 0)
                                <div class="ed-field-value" style="color: var(--ed-text-muted);">Belum ditetapkan</div>
                            @else
                                <div class="ed-field-value ed-mono" style="font-size: 17px; font-weight: 600; color: var(--ed-navy);">
                                    Rp {{ number_format($booking->total_actual_amount, 0, ',', '.') }}
                                </div>
                            @endif
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <span class="ed-field-label">No. Permintaan</span>
                            <div class="ed-field-value ed-mono">{{ $booking->travelRequest->request_number }}</div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <span class="ed-field-label">Paket Penawaran Terpilih</span>
                            <div class="ed-field-value">
                                {{ $booking->quotationPackage?->package_name ?? ($booking->booking_type === 'return' ? 'Booking Manual Tiket Pulang' : '-') }}
                            </div>
                        </div>
                        @if($booking->notes)
                            <div class="col-12">
                                <span class="ed-field-label">Catatan &amp; Histori Booking</span>
                                <div style="background: var(--ed-surface-muted); border: 1px solid var(--ed-border); border-radius: 8px; padding: 10px 12px; font-size: 12.5px; color: var(--ed-text-secondary); white-space: pre-wrap;">{{ $booking->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if(!empty($creditSummary) && (auth()->user()?->can('travel.vendor-credit-limit-view') || auth()->user()?->can('travel.vendor-credit-limit-manage')))
            <div class="col-12" id="vendorCreditLimitSection">
                <div class="ed-card">
                    <div class="ed-card-header">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-primary"></i>
                            <h2 class="ed-card-title">Status Plafon Kredit Rekanan ({{ $booking->vendor->name }})</h2>
                        </div>
                        <div>
                            @if($creditSummary['has_limit'])
                                <span class="ed-meta-chip">
                                    <i class="bi bi-calendar-event"></i>
                                    <span>Efektif: {{ $creditSummary['effective_date'] ?? '-' }}</span>
                                </span>
                            @else
                                <span class="ed-meta-chip" style="background: #FFFBEB; border-color: #FDE68A; color: #B45309;">
                                    <i class="bi bi-exclamation-circle"></i>
                                    <span>Plafon Belum Dikonfigurasi</span>
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="ed-card-body">
                        @if($creditSummary['has_limit'])
                            <div class="row g-3 align-items-stretch">
                                <div class="col-6 col-md-3">
                                    <div class="ed-credit-tile">
                                        <span class="ed-field-label" style="font-size: 11.5px;">Credit Limit (Plafon)</span>
                                        <span class="ed-credit-val ed-mono text-dark" id="creditLimitDisplay">
                                            Rp {{ number_format($creditSummary['credit_limit'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="ed-credit-tile">
                                        <span class="ed-field-label" style="font-size: 11.5px;">Reserved Credit (Booking)</span>
                                        <span class="ed-credit-val ed-mono text-primary" id="reservedCreditDisplay">
                                            Rp {{ number_format($creditSummary['reserved_credit'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="ed-credit-tile">
                                        <span class="ed-field-label" style="font-size: 11.5px;">Used Credit (RFP Unpaid)</span>
                                        <span class="ed-credit-val ed-mono" style="color: #B45309;" id="usedCreditDisplay">
                                            Rp {{ number_format($creditSummary['used_credit'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="ed-credit-tile">
                                        <span class="ed-field-label" style="font-size: 11.5px;">Available Credit (Sisa)</span>
                                        @php
                                            $availColor = $creditSummary['available_credit'] > 0 ? '#15803D' : '#B91C1C';
                                        @endphp
                                        <span class="ed-credit-val ed-mono" style="color: {{ $availColor }};" id="availableCreditDisplay">
                                            Rp {{ number_format($creditSummary['available_credit'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span style="font-size: 11.5px; color: var(--ed-text-muted);">Tingkat Penggunaan Plafon Kredit</span>
                                    <span class="ed-mono" style="font-size: 11.5px; font-weight: 600; color: var(--ed-text-secondary);">{{ $creditSummary['usage_percentage'] }}%</span>
                                </div>
                                @php
                                    $barColor = $creditSummary['usage_percentage'] >= 90 ? 'bg-danger' : ($creditSummary['usage_percentage'] >= 70 ? 'bg-warning' : 'bg-primary');
                                @endphp
                                <div class="progress" style="height: 6px; background: #EEF2F6;">
                                    <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ min($creditSummary['usage_percentage'], 100) }}%;" aria-valuenow="{{ $creditSummary['usage_percentage'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mb-0 py-2 px-3 small d-flex align-items-center">
                                <i class="bi bi-info-circle me-2 fs-5"></i>
                                <div>
                                    Rekanan vendor <strong>{{ $booking->vendor->name }}</strong> belum memiliki plafon kredit aktif yang dikonfigurasi. Hubungi System Administrator untuk mengatur batas kredit.
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="col-12">
            @php
                $distinctTypes = $booking->services->pluck('service_type')->unique()->values()->all();
                $isHotelTable = ($booking->service_category === 'hotel' || $distinctTypes === ['hotel']);
                $isFlightTable = ($booking->service_category === 'flight' || $distinctTypes === ['flight']);
                $isTransportRouteTable = !$isHotelTable && !$isFlightTable && count($distinctTypes) > 0 && count(array_diff($distinctTypes, ['train', 'bus', 'ferry'])) === 0;
                $isRentalOrOtherTable = !$isHotelTable && !$isFlightTable && !$isTransportRouteTable && count($distinctTypes) > 0 && count(array_diff($distinctTypes, ['car_rental', 'other'])) === 0;
            @endphp
            <div class="ed-card">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Layanan Dipesan</h2>
                    </div>
                    <span class="ed-meta-chip ed-mono">{{ $booking->services->count() }} Layanan</span>
                </div>
                <div class="ed-card-body p-0">
                    <div class="booking-services-scroll-wrapper">
                        <table class="booking-services-table">
                            <thead>
                                @if($isHotelTable)
                                    <tr>
                                        <th class="text-center text-nowrap" style="width: 44px; padding-left: 16px;">No.</th>
                                        <th class="text-nowrap" style="min-width: 110px;">Jenis Layanan</th>
                                        <th class="text-nowrap" style="min-width: 160px;">Nama Hotel</th>
                                        <th class="text-nowrap" style="min-width: 120px;">Tipe Kamar</th>
                                        <th class="text-nowrap" style="min-width: 150px;">Penumpang</th>
                                        <th class="text-nowrap" style="min-width: 120px;">Travel Purpose</th>
                                        <th class="text-nowrap" style="min-width: 130px;">NIK</th>
                                        <th class="text-nowrap" style="min-width: 115px;">Tanggal Check-in</th>
                                        <th class="text-nowrap" style="min-width: 115px;">Tanggal Check-out</th>
                                        <th class="text-nowrap" style="min-width: 125px;">Booking Reference</th>
                                        <th class="text-end text-nowrap" style="min-width: 120px;">Biaya</th>
                                        <th class="text-center text-nowrap" style="min-width: 105px; padding-right: 16px;">Status</th>
                                    </tr>
                                @elseif($isFlightTable)
                                    <tr>
                                        <th class="text-center text-nowrap" style="width: 44px; padding-left: 16px;">No.</th>
                                        <th class="text-nowrap" style="min-width: 155px;">Jenis Layanan</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Maskapai</th>
                                        <th class="text-nowrap" style="min-width: 110px;">No. Penerbangan</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Penumpang</th>
                                        <th class="text-nowrap" style="min-width: 115px;">Travel Purpose</th>
                                        <th class="text-nowrap" style="min-width: 135px;">NIK</th>
                                        <th class="text-nowrap" style="min-width: 120px;">Rute</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Jadwal Keberangkatan</th>
                                        <th class="text-nowrap" style="min-width: 130px;">Booking Reference / PNR</th>
                                        <th class="text-end text-nowrap" style="min-width: 120px;">Biaya</th>
                                        <th class="text-center text-nowrap" style="min-width: 105px; padding-right: 16px;">Status</th>
                                    </tr>
                                @elseif($isTransportRouteTable)
                                    <tr>
                                        <th class="text-center text-nowrap" style="width: 44px; padding-left: 16px;">No.</th>
                                        <th class="text-nowrap" style="min-width: 155px;">Jenis Layanan</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Nama Operator</th>
                                        <th class="text-nowrap" style="min-width: 125px;">Nomor Layanan / Armada</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Penumpang</th>
                                        <th class="text-nowrap" style="min-width: 115px;">Travel Purpose</th>
                                        <th class="text-nowrap" style="min-width: 135px;">NIK</th>
                                        <th class="text-nowrap" style="min-width: 120px;">Rute</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Jadwal Keberangkatan</th>
                                        <th class="text-nowrap" style="min-width: 125px;">Booking Reference</th>
                                        <th class="text-end text-nowrap" style="min-width: 120px;">Biaya</th>
                                        <th class="text-center text-nowrap" style="min-width: 105px; padding-right: 16px;">Status</th>
                                    </tr>
                                @elseif($isRentalOrOtherTable)
                                    <tr>
                                        <th class="text-center text-nowrap" style="width: 44px; padding-left: 16px;">No.</th>
                                        <th class="text-nowrap" style="min-width: 120px;">Jenis Layanan</th>
                                        <th class="text-nowrap" style="min-width: 155px;">Nama Layanan / Penyedia</th>
                                        <th class="text-nowrap" style="min-width: 135px;">Tipe Kendaraan / Keterangan</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Penumpang</th>
                                        <th class="text-nowrap" style="min-width: 115px;">Travel Purpose</th>
                                        <th class="text-nowrap" style="min-width: 135px;">NIK</th>
                                        <th class="text-nowrap" style="min-width: 125px;">Tanggal Mulai / Layanan</th>
                                        <th class="text-nowrap" style="min-width: 115px;">Tanggal Selesai</th>
                                        <th class="text-nowrap" style="min-width: 125px;">Booking Reference</th>
                                        <th class="text-end text-nowrap" style="min-width: 120px;">Biaya</th>
                                        <th class="text-center text-nowrap" style="min-width: 105px; padding-right: 16px;">Status</th>
                                    </tr>
                                @else
                                    <tr>
                                        <th class="text-center text-nowrap" style="width: 44px; padding-left: 16px;">No.</th>
                                        <th class="text-nowrap" style="min-width: 155px;">Jenis Layanan</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Maskapai / Penyedia</th>
                                        <th class="text-nowrap" style="min-width: 125px;">No. Penerbangan / Armada</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Penumpang</th>
                                        <th class="text-nowrap" style="min-width: 115px;">Travel Purpose</th>
                                        <th class="text-nowrap" style="min-width: 135px;">NIK</th>
                                        <th class="text-nowrap" style="min-width: 120px;">Rute</th>
                                        <th class="text-nowrap" style="min-width: 145px;">Jadwal Keberangkatan</th>
                                        <th class="text-nowrap" style="min-width: 130px;">Booking Reference / PNR</th>
                                        <th class="text-end text-nowrap" style="min-width: 120px;">Biaya</th>
                                        <th class="text-center text-nowrap" style="min-width: 105px; padding-right: 16px;">Status</th>
                                    </tr>
                                @endif
                            </thead>
                            <tbody>
                                @forelse($booking->services as $svc)
                                    @php
                                        $svcPax = $svc->passengers->isNotEmpty()
                                            ? $svc->passengers
                                            : ($svc->quotationService?->passengers ?? collect());
                                        $firstPax = $svcPax->first();
                                        $qSvc = $svc->quotationService;
                                        $svcDate = $svc->service_date ?? $qSvc?->service_date;
                                        $svcEndDate = $svc->service_end_date ?? $qSvc?->service_end_date;
                                        $svcTime = $svc->service_time ?? $qSvc?->service_time;
                                        $svcDetails = $svc->service_details ?? $qSvc?->service_details;
                                        $flightNumber = $svc->flight_number ?? $qSvc?->flight_number;
                                        $effectiveSegment = $booking->booking_type === 'return'
                                            ? ($svc->isIndividualServiceType() ? 'return' : ($svc->trip_segment ?? $qSvc?->trip_segment))
                                            : ($svc->trip_segment ?? $qSvc?->trip_segment);
                                        $isReturnSeg = ($effectiveSegment === 'return');
                                    @endphp
                                    <tr>
                                        {{-- 1. No. --}}
                                        <td class="text-center ed-mono" style="padding-left: 16px; color: var(--ed-text-muted);">{{ $loop->iteration }}</td>

                                        {{-- 2. Jenis Layanan --}}
                                        <td class="text-nowrap">
                                            <span class="ed-type-chip">{{ strtoupper($svc->service_type) }}</span>
                                            @if($svc->isIndividualServiceType() && $effectiveSegment)
                                                <div class="mt-1">
                                                    <span class="ed-seg-chip {{ $isReturnSeg ? 'ed-seg-ret' : 'ed-seg-dep' }}">
                                                        {{ $isReturnSeg ? 'Return (Kepulangan)' : 'Departure (Keberangkatan)' }}
                                                    </span>
                                                </div>
                                            @endif
                                            @if($svcPax->count() > 1)
                                                <div class="mt-1">
                                                    <span class="ed-shared-chip">Layanan Bersama</span>
                                                </div>
                                            @endif
                                        </td>

                                        {{-- 3. Maskapai / Nama Hotel / Nama Operator --}}
                                        <td>
                                            <div style="font-size: 13px; font-weight: 500; color: var(--ed-text-primary);">{{ $svc->service_name ?: '-' }}</div>
                                        </td>

                                        {{-- 4. No. Penerbangan / Tipe Kamar / Armada --}}
                                        <td class="text-nowrap ed-mono" style="color: var(--ed-text-primary);">
                                            {{ $flightNumber ?: '-' }}
                                        </td>

                                        {{-- 5. Penumpang --}}
                                        <td>
                                            @forelse($svcPax as $pax)
                                                <div style="font-weight: 500; color: var(--ed-text-primary);" class="{{ !$loop->last ? 'mb-1 pb-1 border-bottom' : '' }}">
                                                    <span>{{ $pax->passenger_name }}</span>
                                                </div>
                                            @empty
                                                <span style="color: var(--ed-text-muted); font-style: italic;">Belum dipetakan</span>
                                            @endforelse
                                        </td>

                                        {{-- 6. Travel Purpose --}}
                                        <td class="text-nowrap">
                                            @forelse($svcPax as $pax)
                                                @php
                                                    $svcPurposeLabel = $pax->resolveTravelPurposeLabelForSegment($effectiveSegment);
                                                @endphp
                                                <div class="{{ !$loop->last ? 'mb-1 pb-1 border-bottom' : '' }}">
                                                    @if($svcPurposeLabel)
                                                        <span class="ed-purpose-chip">{{ $svcPurposeLabel }}</span>
                                                    @else
                                                        <span style="color: var(--ed-text-muted);">-</span>
                                                    @endif
                                                </div>
                                            @empty
                                                <span style="color: var(--ed-text-muted);">-</span>
                                            @endforelse
                                        </td>

                                        {{-- 7. NIK --}}
                                        <td class="text-nowrap">
                                            @forelse($svcPax as $pax)
                                                <div class="ed-mono {{ !$loop->last ? 'mb-1 pb-1 border-bottom' : '' }}" style="font-size: 12px; color: var(--ed-text-secondary);">
                                                    {{ $pax->id_card_number ?: '-' }}
                                                </div>
                                            @empty
                                                <span style="color: var(--ed-text-muted);">-</span>
                                            @endforelse
                                        </td>

                                        {{-- 7 & 8. Rute & Jadwal ATAU Check-in & Check-out --}}
                                        @if($isHotelTable)
                                            <td class="text-nowrap ed-mono">
                                                {{ $svcDate ? $svcDate->format('d/m/Y') : 'Belum tersedia' }}
                                            </td>
                                            <td class="text-nowrap ed-mono">
                                                {{ $svcEndDate ? $svcEndDate->format('d/m/Y') : 'Belum tersedia' }}
                                            </td>
                                        @elseif($isRentalOrOtherTable)
                                            <td class="text-nowrap">
                                                <div class="ed-mono">{{ $svcDate ? $svcDate->format('d/m/Y') : 'Belum tersedia' }}</div>
                                                @if($svcTime)
                                                    <div class="ed-mono" style="font-size: 11.5px; color: var(--ed-text-muted);">{{ $svcTime }}</div>
                                                @endif
                                            </td>
                                            <td class="text-nowrap ed-mono">
                                                {{ $svcEndDate ? $svcEndDate->format('d/m/Y') : '-' }}
                                            </td>
                                        @else
                                            {{-- 7. Rute --}}
                                            <td class="text-nowrap">
                                                @if($svc->isIndividualServiceType())
                                                    @if($firstPax && $firstPax->origin && $firstPax->destination)
                                                        <span style="font-weight: 500; color: var(--ed-text-primary);">{{ $isReturnSeg ? "{$firstPax->destination} -> {$firstPax->origin}" : "{$firstPax->origin} -> {$firstPax->destination}" }}</span>
                                                    @elseif($svcDetails)
                                                        <span>{{ str_replace('Rute: ', '', $svcDetails) }}</span>
                                                    @else
                                                        <span style="color: var(--ed-text-muted); font-style: italic;">Belum tersedia</span>
                                                    @endif
                                                @else
                                                    <span style="color: var(--ed-text-secondary);">{{ $svcDetails ? str_replace('Rute: ', '', $svcDetails) : '-' }}</span>
                                                @endif
                                            </td>

                                            {{-- 8. Jadwal Keberangkatan --}}
                                            <td class="text-nowrap">
                                                @if($svc->service_type === 'hotel')
                                                    <div><span style="color: var(--ed-text-muted);">Check-In:</span> <span class="ed-mono">{{ $svcDate ? $svcDate->format('d/m/Y') : 'Belum tersedia' }}</span></div>
                                                    <div><span style="color: var(--ed-text-muted);">Check-Out:</span> <span class="ed-mono">{{ $svcEndDate ? $svcEndDate->format('d/m/Y') : 'Belum tersedia' }}</span></div>
                                                @elseif(in_array($svc->service_type, ['car_rental', 'other'], true))
                                                    <div class="ed-mono">
                                                        {{ $svcDate ? $svcDate->format('d/m/Y') : 'Belum tersedia' }}
                                                        @if($svcEndDate)
                                                            s/d {{ $svcEndDate->format('d/m/Y') }}
                                                        @endif
                                                    </div>
                                                    @if($svcTime)
                                                        <div class="ed-mono" style="font-size: 11.5px; color: var(--ed-text-muted);">{{ $svcTime }}</div>
                                                    @endif
                                                @elseif($booking->booking_type === 'return' || $effectiveSegment === 'return')
                                                    @php
                                                        $ret = $firstPax?->return_date ?? $svcDate;
                                                    @endphp
                                                    <div><span style="color: var(--ed-text-muted);">{{ $booking->booking_type === 'return' ? 'Pulang' : 'Kembali' }}:</span> <span class="ed-mono">{{ $ret ? $ret->format('d/m/Y') : 'Belum tersedia' }}</span></div>
                                                    @if($svcTime)
                                                        <div class="ed-mono" style="font-size: 11.5px; color: var(--ed-text-muted);">{{ $svcTime }}</div>
                                                    @endif
                                                @elseif($effectiveSegment === 'departure')
                                                    @php
                                                        $dep = $firstPax?->departure_date ?? $svcDate;
                                                    @endphp
                                                    <div><span style="color: var(--ed-text-muted);">Berangkat:</span> <span class="ed-mono">{{ $dep ? $dep->format('d/m/Y') : 'Belum tersedia' }}</span></div>
                                                    @if($svcTime)
                                                        <div class="ed-mono" style="font-size: 11.5px; color: var(--ed-text-muted);">{{ $svcTime }}</div>
                                                    @endif
                                                @else
                                                    @php
                                                        $dep = $firstPax?->departure_date ?? $svcDate;
                                                        $ret = ($firstPax && ($firstPax->ticket_booking_plan ?? 'pp') !== 'one_way') ? $firstPax->return_date : null;
                                                    @endphp
                                                    <div><span style="color: var(--ed-text-muted);">Berangkat:</span> <span class="ed-mono">{{ $dep ? $dep->format('d/m/Y') : 'Belum tersedia' }}</span></div>
                                                    @if($ret)
                                                        <div><span style="color: var(--ed-text-muted);">Kembali:</span> <span class="ed-mono">{{ $ret->format('d/m/Y') }}</span></div>
                                                    @endif
                                                    @if($svcTime)
                                                        <div class="ed-mono" style="font-size: 11.5px; color: var(--ed-text-muted);">{{ $svcTime }}</div>
                                                    @endif
                                                @endif
                                            </td>
                                        @endif

                                        {{-- 9. Booking Reference / PNR --}}
                                        <td class="text-nowrap ed-mono" style="color: var(--ed-text-primary);">
                                            {{ $svc->booking_reference ?: '-' }}
                                        </td>

                                        {{-- 10. Biaya --}}
                                        <td class="text-end text-nowrap ed-mono" style="font-size: 13px; font-weight: 600; color: var(--ed-navy);">
                                            @if($booking->booking_type === 'return' && (float) $svc->actual_cost <= 0)
                                                <span style="font-family: 'Inter', sans-serif; font-weight: 400; font-style: italic; color: var(--ed-text-muted);">Belum ditetapkan</span>
                                            @else
                                                Rp {{ number_format($svc->actual_cost, 0, ',', '.') }}
                                            @endif
                                        </td>

                                        {{-- 11. Status --}}
                                        <td class="text-center text-nowrap" style="padding-right: 16px;">
                                            @if($svc->status === 'ticketed')
                                                <span class="ed-status-pill ed-status-issued">
                                                    <span class="ed-status-dot"></span>
                                                    <span>Ticketed</span>
                                                </span>
                                                @if($svc->travelOrder)
                                                    <div class="ed-mono mt-1" style="font-size: 11px; font-weight: 600; color: var(--ed-action);">{{ $svc->travelOrder->order_number }}</div>
                                                @endif
                                            @elseif($svc->status === 'cancelled')
                                                <span class="ed-status-pill ed-status-cancelled">
                                                    <span class="ed-status-dot"></span>
                                                    <span>Cancelled</span>
                                                </span>
                                            @else
                                                <span class="ed-status-pill ed-status-neutral">
                                                    <span class="ed-status-dot"></span>
                                                    <span>Booked</span>
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="12" class="text-center py-4" style="color: var(--ed-text-muted);">Belum ada rincian layanan tercatat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Email Communication History Section for Booking -->
        <div class="col-12">
            <div class="ed-card">
                <div class="ed-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-envelope-paper text-primary"></i>
                        <h2 class="ed-card-title">Riwayat Komunikasi Email Konfirmasi &amp; Tiket</h2>
                    </div>
                    <span class="ed-meta-chip ed-mono">
                        {{ $booking->emailMessages->count() }} Percakapan
                    </span>
                </div>
                <div class="ed-card-body">
                    @forelse($booking->emailMessages as $msg)
                        <div class="border rounded p-3 mb-3 {{ $msg->isInbound() ? 'bg-light border-primary' : 'bg-white' }}" style="border-radius: 8px !important;">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    <span class="ed-seg-chip {{ $msg->isOutbound() ? 'ed-seg-dep' : 'ed-shared-chip' }} me-2">
                                        {{ $msg->isOutbound() ? 'OUTBOUND' : 'INBOUND' }}
                                    </span>
                                    <strong style="font-size: 13.5px; color: var(--ed-text-primary);">{{ $msg->subject }}</strong>
                                </div>
                                <span class="ed-mono" style="font-size: 12px; color: var(--ed-text-muted);">
                                    {{ $msg->sent_or_received_at ? $msg->sent_or_received_at->format('d/m/Y H:i:s') : '-' }}
                                </span>
                            </div>
                            <div class="small mb-2" style="color: var(--ed-text-secondary);">
                                Dari: <strong>{{ $msg->sender_email }}</strong> &bull; Kepada: <strong>{{ $msg->recipient_email }}</strong>
                            </div>
                            <div class="bg-white p-2 rounded border small mb-2" style="max-height: 200px; overflow-y: auto;">
                                {!! $msg->body_html ?: nl2br(e($msg->body_text ?: $msg->body_preview)) !!}
                            </div>
                            @if($msg->attachments->count() > 0)
                                <div class="mt-2 pt-2 border-top">
                                    <label class="small fw-bold text-muted mb-1"><i class="bi bi-paperclip me-1"></i> Lampiran Berkas:</label>
                                    <div class="d-flex gap-2 flex-wrap">
                                        @foreach($msg->attachments as $att)
                                            <a href="{{ route('travel.email-attachments.download', $att) }}" class="ed-btn-row">
                                                <i class="bi bi-file-earmark-arrow-down"></i>
                                                <span>{{ $att->attachment_name }} ({{ number_format($att->file_size / 1024, 0) }} KB)</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="small mb-0" style="color: var(--ed-text-muted);">Belum ada email konfirmasi khusus untuk booking ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Tickets section -->
        <div class="col-12">
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Berkas Tiket / Voucher Terbit (E-Tickets &amp; Vouchers)</h2>
                    <span class="ed-meta-chip ed-mono">{{ $booking->tickets->count() }} berkas tersimpan</span>
                </div>
                <div class="ed-table-wrap">
                    <table class="ed-table" style="min-width: 880px;">
                        <thead>
                            <tr>
                                <th style="padding-left: 20px;">No. Tiket / Kode</th>
                                <th>Jenis Berkas</th>
                                <th>Nama Berkas</th>
                                <th>Diunggah Oleh</th>
                                <th>Waktu Unggah</th>
                                <th>Status Verifikasi</th>
                                <th class="text-end" style="padding-right: 20px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($booking->tickets as $ticket)
                                <tr>
                                    <td class="ed-mono text-nowrap" style="padding-left: 20px; font-weight: 600; color: var(--ed-navy);">{{ $ticket->ticket_number }}</td>
                                    <td class="text-nowrap">
                                        <span class="ed-type-chip">
                                            {{ strtoupper(str_replace('_', ' ', $ticket->ticket_type)) }}
                                        </span>
                                        <span class="ed-seg-chip {{ $ticket->trip_direction === 'return' ? 'ed-seg-ret' : 'ed-seg-dep' }} ms-1">
                                            {{ $ticket->trip_direction === 'return' ? 'Pulang (Return)' : ($ticket->trip_direction === 'round_trip' ? 'PP (Round Trip)' : 'Berangkat (Departure)') }}
                                        </span>
                                        @if($ticket->passenger)
                                            <div style="font-size: 12px; color: var(--ed-text-muted); margin-top: 3px;">{{ $ticket->passenger->passenger_name }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                                        <span>{{ $ticket->file_name }}</span>
                                        @if($ticket->file_size)
                                            <span class="ed-mono" style="font-size: 11.5px; color: var(--ed-text-muted);">({{ round($ticket->file_size / 1024) }} KB)</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ $ticket->uploadedBy->username ?? 'Vendor' }}</td>
                                    <td class="ed-mono text-nowrap" style="color: var(--ed-text-secondary);">{{ $ticket->uploaded_at ? $ticket->uploaded_at->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="text-nowrap">
                                        @if($ticket->is_verified)
                                            <span class="ed-status-pill ed-status-issued">
                                                <span class="ed-status-dot"></span>
                                                <span>Diverifikasi ({{ $ticket->verifiedBy->username ?? 'HR' }})</span>
                                            </span>
                                        @else
                                            <span class="ed-status-pill ed-status-partial">
                                                <span class="ed-status-dot"></span>
                                                <span>Menunggu Verifikasi</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap" style="padding-right: 20px;">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('travel.tickets.download', $ticket) }}" class="ed-btn-row" target="_blank" title="Unduh Tiket">
                                                <i class="bi bi-download"></i>
                                                <span>Unduh</span>
                                            </a>
                                            @if(!$ticket->is_verified)
                                                @can('upload', [\App\Models\Travel\TravelTicket::class, $booking])
                                                    <button type="button" class="ed-btn-row" data-bs-toggle="modal" data-bs-target="#reviseTicketModal_{{ $ticket->id }}" title="Revisi / Ganti Berkas Tiket">
                                                        <i class="bi bi-arrow-repeat"></i>
                                                        <span>Revisi</span>
                                                    </button>
                                                @endcan
                                                @can('verify', $ticket)
                                                    <form method="POST" action="{{ route('travel.tickets.verify', $ticket) }}" onsubmit="return confirm('Verifikasi keabsahan tiket/voucher ini?');">
                                                        @csrf
                                                        <button type="submit" class="ed-btn-row ed-btn-row-success">
                                                            <i class="bi bi-check-lg"></i>
                                                            <span>Verifikasi</span>
                                                        </button>
                                                    </form>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4" style="color: var(--ed-text-muted);">
                                        <i class="bi bi-hourglass-split fs-4 d-block mb-1 opacity-50"></i>
                                        Belum ada berkas tiket atau voucher yang diunggah.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @can('upload', [\App\Models\Travel\TravelTicket::class, $booking])
        @php
            $activeSvcsForUpload = $booking->services->where('status', '!=', 'cancelled')->values();
            $uploadServicePassengerOptions = [];

            $typeDisplayNames = [
                'flight' => 'Flight',
                'train' => 'Train',
                'bus' => 'Bus',
                'ferry' => 'Ferry',
                'hotel' => 'Hotel',
                'car_rental' => 'Car Rental',
                'other' => 'Other',
            ];

            foreach ($activeSvcsForUpload as $svc) {
                $svcPax = $svc->passengers->isNotEmpty()
                    ? $svc->passengers
                    : ($svc->quotationService?->passengers ?? collect());
                $qSvc = $svc->quotationService;
                $effectiveSegment = $booking->booking_type === 'return'
                    ? ($svc->isIndividualServiceType() ? 'return' : ($svc->trip_segment ?? $qSvc?->trip_segment))
                    : ($svc->trip_segment ?? $qSvc?->trip_segment);
                $isReturnSeg = ($effectiveSegment === 'return');
                $typeLabel = $typeDisplayNames[$svc->service_type] ?? ucfirst($svc->service_type);

                if ($svc->isIndividualServiceType()) {
                    $segLabel = $isReturnSeg ? 'Return' : 'Departure';
                    $directionVal = $isReturnSeg ? 'return' : 'departure';
                    $docType = $svc->service_type === 'flight' ? 'flight_eticket' : ($svc->service_type === 'train' ? 'train_ticket' : 'other');

                    if ($svcPax->isNotEmpty()) {
                        foreach ($svcPax as $pax) {
                            $alreadyUploaded = $booking->tickets->contains(function ($t) use ($svc, $pax, $svcPax) {
                                if ((int) $t->travel_booking_service_id !== (int) $svc->id) {
                                    return false;
                                }
                                if ($t->travel_request_passenger_id === null && $svcPax->count() <= 1) {
                                    return true;
                                }
                                return (int) $t->travel_request_passenger_id === (int) $pax->id;
                            });

                            if (!$alreadyUploaded) {
                                $paxNik = $pax->id_card_number ?: '-';
                                if (!empty($pax->origin) && !empty($pax->destination)) {
                                    $routeText = $isReturnSeg
                                        ? "{$pax->destination} → {$pax->origin}"
                                        : "{$pax->origin} → {$pax->destination}";
                                } elseif (!empty($svc->service_details)) {
                                    $routeText = str_replace(['Rute: ', '->'], ['', '→'], $svc->service_details);
                                } else {
                                    $routeText = 'Rute belum tersedia';
                                }

                                $uploadServicePassengerOptions[] = [
                                    'value' => "{$svc->id}:{$pax->id}",
                                    'service_id' => $svc->id,
                                    'passenger_id' => $pax->id,
                                    'direction' => $directionVal,
                                    'ticket_type' => $docType,
                                    'label' => "{$pax->passenger_name} — {$paxNik} — {$typeLabel} {$segLabel} — {$routeText}",
                                ];
                            }
                        }
                    } else {
                        $alreadyUploaded = $booking->tickets->where('travel_booking_service_id', $svc->id)->isNotEmpty();
                        if (!$alreadyUploaded) {
                            $routeText = !empty($svc->service_details)
                                ? str_replace(['Rute: ', '->'], ['', '→'], $svc->service_details)
                                : $svc->service_name;

                            $uploadServicePassengerOptions[] = [
                                'value' => "{$svc->id}:",
                                'service_id' => $svc->id,
                                'passenger_id' => '',
                                'direction' => $directionVal,
                                'ticket_type' => $docType,
                                'label' => "{$typeLabel} {$segLabel} — {$routeText}",
                            ];
                        }
                    }
                } else {
                    // Shared Service (Hotel, Car Rental, Other): 1 dokumen mencakup seluruh penumpang pada service tersebut
                    $alreadyUploaded = $booking->tickets->where('travel_booking_service_id', $svc->id)->isNotEmpty();
                    if (!$alreadyUploaded) {
                        if ($svcPax->count() === 1) {
                            $onlyPax = $svcPax->first();
                            $paxLabel = "{$onlyPax->passenger_name} — " . ($onlyPax->id_card_number ?: '-');
                            $paxIdVal = $onlyPax->id;
                        } elseif ($svcPax->count() > 1) {
                            $paxLabel = $svcPax->map(fn ($p) => $p->passenger_name . ' — ' . ($p->id_card_number ?: '-'))->implode(', ');
                            $paxIdVal = '';
                        } else {
                            $paxLabel = 'Layanan Bersama';
                            $paxIdVal = '';
                        }

                        $detailLabel = $svc->service_name ?: ($svc->service_details ?: '-');
                        $uploadServicePassengerOptions[] = [
                            'value' => "{$svc->id}:{$paxIdVal}",
                            'service_id' => $svc->id,
                            'passenger_id' => $paxIdVal,
                            'direction' => 'other',
                            'ticket_type' => $svc->service_type === 'hotel' ? 'hotel_voucher' : 'other',
                            'label' => "{$paxLabel} — {$typeLabel} — {$detailLabel}",
                        ];
                    }
                }
            }

            $firstUploadOpt = $uploadServicePassengerOptions[0] ?? null;
        @endphp
        <div class="col-12">
            <div class="ed-card">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Unggah Berkas Tiket / Voucher dari Rekanan Vendor</h2>
                        <p class="ed-card-subtitle">Pilih layanan dan penumpang yang belum memiliki berkas, lalu unggah e-ticket atau voucher dari vendor.</p>
                    </div>
                </div>
                <div class="ed-card-body">
                    @if(count($uploadServicePassengerOptions) > 0)
                        <form method="POST" action="{{ route('travel.bookings.tickets.store', $booking) }}" enctype="multipart/form-data" id="ticketUploadForm">
                            @csrf
                            <input type="hidden" name="travel_booking_service_id" id="uploadServiceIdInput" value="{{ old('travel_booking_service_id', count($uploadServicePassengerOptions) === 1 ? $firstUploadOpt['service_id'] : '') }}">
                            <input type="hidden" name="travel_request_passenger_id" id="uploadPassengerIdInput" value="{{ old('travel_request_passenger_id', count($uploadServicePassengerOptions) === 1 ? $firstUploadOpt['passenger_id'] : '') }}">

                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label required fw-semibold">Pilih Penumpang &amp; Layanan Perjalanan</label>
                                    <select name="service_passenger_selection" id="servicePassengerSelect" class="form-select" required>
                                        @if(count($uploadServicePassengerOptions) === 1)
                                            <option value="{{ $firstUploadOpt['value'] }}" data-service-id="{{ $firstUploadOpt['service_id'] }}" data-passenger-id="{{ $firstUploadOpt['passenger_id'] }}" data-direction="{{ $firstUploadOpt['direction'] }}" data-ticket-type="{{ $firstUploadOpt['ticket_type'] }}" selected>
                                                {{ $firstUploadOpt['label'] }}
                                            </option>
                                        @else
                                            <option value="">-- Pilih Penumpang, Layanan &amp; Rute Perjalanan --</option>
                                            @foreach($uploadServicePassengerOptions as $opt)
                                                <option value="{{ $opt['value'] }}" data-service-id="{{ $opt['service_id'] }}" data-passenger-id="{{ $opt['passenger_id'] }}" data-direction="{{ $opt['direction'] }}" data-ticket-type="{{ $opt['ticket_type'] }}" {{ old('service_passenger_selection') === $opt['value'] ? 'selected' : '' }}>
                                                    {{ $opt['label'] }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <div class="form-text small text-muted">
                                        Hanya menampilkan layanan dan penumpang yang belum memiliki dokumen terunggah.
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label required">Nomor Tiket / PNR / Kode Booking</label>
                                    <input type="text" name="ticket_number" class="form-control" value="{{ old('ticket_number') }}" placeholder="Contoh: 126-1234567890 / PNR: ABCDEF" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label required">Jenis Dokumen</label>
                                    <select name="ticket_type" id="uploadTicketTypeSelect" class="form-select" required>
                                        <option value="flight_eticket" {{ old('ticket_type', $firstUploadOpt['ticket_type'] ?? '') === 'flight_eticket' ? 'selected' : '' }}>E-Ticket Pesawat</option>
                                        <option value="hotel_voucher" {{ old('ticket_type', $firstUploadOpt['ticket_type'] ?? '') === 'hotel_voucher' ? 'selected' : '' }}>Voucher Hotel</option>
                                        <option value="train_ticket" {{ old('ticket_type', $firstUploadOpt['ticket_type'] ?? '') === 'train_ticket' ? 'selected' : '' }}>Tiket Kereta Api</option>
                                        <option value="other" {{ old('ticket_type', $firstUploadOpt['ticket_type'] ?? '') === 'other' ? 'selected' : '' }}>Voucher / Dokumen Lainnya</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label required">Arah Perjalanan Tiket</label>
                                    <select name="trip_direction" id="uploadTripDirectionSelect" class="form-select">
                                        <option value="departure" {{ old('trip_direction', $firstUploadOpt['direction'] ?? ($booking->booking_type !== 'return' ? 'departure' : 'return')) === 'departure' ? 'selected' : '' }}>Tiket Berangkat (Departure)</option>
                                        <option value="return" {{ old('trip_direction', $firstUploadOpt['direction'] ?? ($booking->booking_type === 'return' ? 'return' : 'departure')) === 'return' ? 'selected' : '' }}>Tiket Pulang (Return)</option>
                                        <option value="round_trip">Tiket PP (Round Trip)</option>
                                        <option value="other" {{ old('trip_direction', $firstUploadOpt['direction'] ?? '') === 'other' ? 'selected' : '' }}>Lainnya</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required">Berkas Tiket / Voucher (PDF / JPG / PNG, Maks. 10MB)</label>
                                    <input type="file" name="ticket_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Catatan</label>
                                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Catatan batas waktu, terminal keberangkatan, dsb.">
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-primary" id="ticketUploadSubmitBtn">
                                        <i class="bi bi-upload me-1"></i> Simpan &amp; Unggah Dokumen
                                    </button>
                                </div>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-success mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill fs-5"></i>
                            <div>
                                <strong>Seluruh layanan dan penumpang pada booking ini telah memiliki berkas tiket/voucher terunggah.</strong>
                                <div class="small text-muted">Jika terdapat perubahan berkas dari vendor, gunakan tombol <strong>Revisi</strong> pada daftar berkas di atas.</div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Modal Revisi Berkas Tiket untuk setiap tiket yang belum diverifikasi --}}
        @foreach($booking->tickets->where('is_verified', false) as $revTicket)
            <div class="modal fade" id="reviseTicketModal_{{ $revTicket->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('travel.bookings.tickets.store', $booking) }}" enctype="multipart/form-data" class="modal-content">
                        @csrf
                        <input type="hidden" name="replace_ticket_id" value="{{ $revTicket->id }}">
                        <div class="modal-header bg-light">
                            <h5 class="modal-title">
                                <i class="bi bi-arrow-repeat me-1 text-primary"></i> Revisi Dokumen Tiket #{{ $revTicket->ticket_number }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label required fw-semibold small">Nomor Tiket / PNR / Kode Booking</label>
                                <input type="text" name="ticket_number" class="form-control form-control-sm" value="{{ $revTicket->ticket_number }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required fw-semibold small">Berkas Pengganti (PDF / JPG / PNG, Maks. 10MB)</label>
                                <input type="file" name="ticket_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold small">Catatan Revisi</label>
                                <input type="text" name="notes" class="form-control form-control-sm" value="{{ $revTicket->notes }}" placeholder="Mis. Perubahan jam terbang / nomor tiket baru">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-check-circle me-1"></i> Simpan Revisi Berkas
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sel = document.getElementById('servicePassengerSelect');
            const svcInput = document.getElementById('uploadServiceIdInput');
            const paxInput = document.getElementById('uploadPassengerIdInput');
            const dirSelect = document.getElementById('uploadTripDirectionSelect');
            const typeSelect = document.getElementById('uploadTicketTypeSelect');
            const uploadForm = document.getElementById('ticketUploadForm');
            const submitBtn = document.getElementById('ticketUploadSubmitBtn');

            function syncSelection() {
                if (!sel) return;
                const opt = sel.options[sel.selectedIndex];
                if (!opt) return;
                if (svcInput) svcInput.value = opt.dataset.serviceId || '';
                if (paxInput) paxInput.value = opt.dataset.passengerId || '';
                if (dirSelect && opt.dataset.direction) {
                    dirSelect.value = opt.dataset.direction;
                }
                if (typeSelect && opt.dataset.ticketType) {
                    typeSelect.value = opt.dataset.ticketType;
                }
            }

            if (sel) {
                sel.addEventListener('change', syncSelection);
                syncSelection();
            }

            if (uploadForm && submitBtn) {
                uploadForm.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Mengunggah...';
                });
            }
        });
        </script>
        @endcan
    </div>
</div>

<!-- Modal Final Confirmation -->
<div class="modal fade" id="finalConfirmModal" tabindex="-1" aria-labelledby="finalConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('travel.bookings.send-final-confirmation', $booking) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="finalConfirmModalLabel">Kirim Final Booking Confirmation ke Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Email konfirmasi final pemesanan akan dikirim ke vendor <strong>{{ $booking->vendor->name }}</strong> menggunakan mailbox operasional HR/GA HO (<strong>mia@rapidinfrastruktur.com</strong>).
                </p>
                <div class="border rounded p-2 mb-3 bg-light">
                    <div class="small fw-semibold mb-1 text-muted">
                        <i class="bi bi-people me-1 text-info"></i> Penerima Tembusan (CC Otomatis &bull; {{ count($ccRecipients ?? []) }} Penerima):
                    </div>
                    <ul class="list-unstyled mb-0 small ps-2">
                        @forelse($ccRecipients ?? [] as $cc)
                            <li class="mb-1">
                                <i class="bi bi-check-circle text-success me-1"></i>
                                <strong>{{ $cc['emailAddress']['address'] }}</strong>
                                <span class="text-muted">({{ $cc['emailAddress']['name'] }})</span>
                                @if(strcasecmp($cc['emailAddress']['address'], \App\Services\Travel\MicrosoftGraphMailService::STATIC_CC_MAILBOX) === 0)
                                    <span class="badge bg-secondary ms-1">CC Tetap</span>
                                @endif
                            </li>
                        @empty
                            <li class="text-muted fst-italic">Belum ada penerima CC terdaftar.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Instruksi Tambahan (Opsional)</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Contoh: Mohon issued tiket sebelum pukul 17:00 WIB..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-send-check me-1"></i> Kirim Konfirmasi Final
                </button>
            </div>
        </form>
    </div>
</div>

@can('cancel', $booking)
    <!-- Modal Cancel Booking -->
    <div class="modal fade" id="cancelBookingModal" tabindex="-1" aria-labelledby="cancelBookingModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('travel.bookings.cancel', $booking) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelBookingModalLabel">Batalkan Booking #{{ $booking->booking_number }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 px-3 small d-flex align-items-start mb-3">
                        <i class="bi bi-exclamation-triangle-fill text-warning me-2 fs-5 flex-shrink-0"></i>
                        <div>
                            <strong>Peringatan Proteksi:</strong> Pembatalan hanya dapat dilakukan untuk pemesanan berstatus <em>confirmed</em> yang belum memiliki tiket fisik terverifikasi atau Travel Order.
                        </div>
                    </div>

                    <div class="bg-light border rounded p-3 mb-3">
                        <div class="small fw-semibold text-secondary mb-2 border-bottom pb-1">
                            <i class="bi bi-info-circle me-1"></i> Informasi Pembatalan &amp; Dampak Kredit
                        </div>
                        <div class="row g-2 small">
                            <div class="col-sm-5 text-muted">Vendor Rekanan:</div>
                            <div class="col-sm-7 fw-bold text-dark" id="cancelModalVendorName">{{ $booking->vendor->name }}</div>

                            @if(!empty($creditSummary) && (auth()->user()?->can('travel.vendor-credit-limit-view') || auth()->user()?->can('travel.vendor-credit-limit-manage')))
                                @php
                                    $cancellableAmount = (float) $booking->services->where('status', '!=', 'cancelled')->sum('actual_cost');
                                    if ($cancellableAmount <= 0) {
                                        $cancellableAmount = (float) $booking->total_actual_amount;
                                    }
                                @endphp
                                <div class="col-sm-5 text-muted">Estimasi Kredit Dilepaskan:</div>
                                <div class="col-sm-7 fw-bold font-monospace text-success" id="cancelModalReleasedCredit">
                                    Rp {{ number_format($cancellableAmount, 0, ',', '.') }}
                                </div>

                                <div class="col-sm-5 text-muted">Status Used Credit:</div>
                                <div class="col-sm-7 text-muted" id="cancelModalUsedCreditStatus">
                                    <span class="badge bg-secondary-subtle text-secondary border">Tidak Berubah</span>
                                    <small class="d-block text-muted" style="font-size: 10px;">Belum ditagihkan ke RFP</small>
                                </div>
                            @else
                                <div class="col-12 text-muted fst-italic">
                                    Pembatalan booking akan membatalkan seluruh layanan terkait dan memperbarui status Travel Request.
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Alasan Pembatalan <span class="text-danger">*</span></label>
                        <textarea name="cancellation_reason" class="form-control form-control-sm" rows="3" placeholder="Masukkan alasan pembatalan booking (minimal 5 karakter)..." required minlength="5"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="bi bi-x-circle me-1"></i> Konfirmasi Batalkan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endcan

@can('update', $booking)
    @if(!$booking->hasVerifiedTicketsOrOrders())
        @php
            $activeBookingServices = $booking->services->where('status', '!=', 'cancelled')->values();
            $refSvc = $activeBookingServices->first();
            $refServiceType = $refSvc?->service_type ?? ($booking->service_category === 'hotel' ? 'hotel' : 'flight');
            $isIndividualBooking = in_array($refServiceType, \App\Models\Travel\VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);

            // Hitung pilihan perjalanan penumpang yang BELUM terdaftar pada service aktif
            $unregisteredJourneys = [];
            $unregisteredSharedPassengers = [];

            foreach ($booking->travelRequest->passengers as $pax) {
                $paxNik = $pax->id_card_number ?: '-';
                $hasPaxRoute = !empty($pax->origin) && !empty($pax->destination);
                $depRoute = $hasPaxRoute ? "{$pax->origin} → {$pax->destination}" : 'Rute belum tersedia';
                $retRoute = $hasPaxRoute ? "{$pax->destination} → {$pax->origin}" : 'Rute belum tersedia';
                $isOneWay = ($pax->ticket_booking_plan === 'one_way');

                if ($isIndividualBooking) {
                    $hasDep = $activeBookingServices->contains(function ($s) use ($pax) {
                        return ($s->trip_segment ?? 'departure') === 'departure' && $s->passengers->contains('id', $pax->id);
                    });

                    if (!$hasDep) {
                        if ($isOneWay) {
                            $unregisteredJourneys[] = [
                                'value' => "{$pax->id}:one_way",
                                'label' => "{$pax->passenger_name} — {$paxNik} — One Way — {$depRoute}",
                            ];
                        } else {
                            $unregisteredJourneys[] = [
                                'value' => "{$pax->id}:departure",
                                'label' => "{$pax->passenger_name} — {$paxNik} — Departure — {$depRoute}",
                            ];
                        }
                    }

                    if (!$isOneWay) {
                        $hasRet = $activeBookingServices->contains(function ($s) use ($pax) {
                            return $s->trip_segment === 'return' && $s->passengers->contains('id', $pax->id);
                        });
                        if (!$hasRet) {
                            $unregisteredJourneys[] = [
                                'value' => "{$pax->id}:return",
                                'label' => "{$pax->passenger_name} — {$paxNik} — Return — {$retRoute}",
                            ];
                        }
                    }
                } else {
                    $alreadyInShared = $refSvc && $refSvc->passengers->contains('id', $pax->id);
                    if (!$alreadyInShared) {
                        $unregisteredSharedPassengers[] = $pax;
                    }
                }
            }
        @endphp

        <!-- Modal Tambah Penumpang -->
        <div class="modal fade" id="addPassengerModal" tabindex="-1" aria-labelledby="addPassengerModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form method="POST" action="{{ route('travel.bookings.passengers.store', $booking) }}" class="modal-content">
                    @csrf
                    <input type="hidden" name="service_type" value="{{ $refServiceType }}">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title" id="addPassengerModalLabel">
                            <i class="bi bi-person-plus me-1 text-success"></i> Tambah Penumpang ke Booking #{{ $booking->booking_number }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if($isIndividualBooking)
                            @if(count($unregisteredJourneys) > 0)
                                <div class="alert alert-info py-2 px-3 small mb-3">
                                    <i class="bi bi-info-circle me-1"></i> Penambahan penumpang pada layanan individual akan membuat baris layanan baru. Periksa kembali rincian jadwal, PNR, dan biaya sebelum menyimpan.
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Pilih Penumpang &amp; Perjalanan (Belum Terdaftar) <span class="text-danger">*</span></label>
                                    <select name="passenger_journey" class="form-select form-select-sm" required>
                                        <option value="">-- Pilih Penumpang &amp; Rute Perjalanan --</option>
                                        @foreach($unregisteredJourneys as $jOpt)
                                            <option value="{{ $jOpt['value'] }}">{{ $jOpt['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold">{{ $refServiceType === 'flight' ? 'Nama Maskapai' : 'Nama Operator / Layanan' }} <span class="text-danger">*</span></label>
                                        <input type="text" name="service_name" class="form-control form-control-sm" value="{{ $refSvc?->service_name }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ $refServiceType === 'flight' ? 'No. Penerbangan' : 'No. Armada' }}</label>
                                        <input type="text" name="flight_number" class="form-control form-control-sm" value="{{ $refSvc?->flight_number }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Kode Booking / PNR Vendor</label>
                                        <input type="text" name="booking_reference" class="form-control form-control-sm" placeholder="Isi PNR penumpang ini">
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Tanggal Keberangkatan <span class="text-danger">*</span></label>
                                        <input type="date" name="service_date" class="form-control form-control-sm" value="{{ $refSvc?->service_date?->format('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Jam Keberangkatan</label>
                                        <input type="text" name="service_time" class="form-control form-control-sm" value="{{ $refSvc?->service_time }}" placeholder="08:30 WIB">
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold">Biaya Riil Satuan (Rp) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" name="actual_cost" class="form-control form-control-sm" placeholder="Masukkan biaya layanan penumpang ini" required>
                                    </div>
                                </div>
                            @else
                                <div class="alert alert-secondary mb-0 small">
                                    Seluruh penumpang dan segmen perjalanan pada Travel Request ini sudah terdaftar di booking ini.
                                </div>
                            @endif
                        @else
                            @if(count($unregisteredSharedPassengers) > 0)
                                <input type="hidden" name="travel_booking_service_id" value="{{ $refSvc?->id }}">
                                <div class="alert alert-info py-2 px-3 small mb-3">
                                    <i class="bi bi-info-circle me-1"></i> Layanan bersama (Shared Service): Penumpang tambahan akan dihubungkan ke layanan <strong>{{ $refSvc?->service_name }}</strong> tanpa menambah atau menggandakan biaya layanan.
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Pilih Penumpang Tambahan <span class="text-danger">*</span></label>
                                    <select name="passenger_ids[]" class="form-select form-select-sm" multiple size="{{ min(4, max(2, count($unregisteredSharedPassengers))) }}" required>
                                        @foreach($unregisteredSharedPassengers as $upax)
                                            <option value="{{ $upax->id }}" selected>{{ $upax->passenger_name }} — {{ $upax->id_card_number ?: '-' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <div class="alert alert-secondary mb-0 small">
                                    Seluruh penumpang pada Travel Request ini sudah terdaftar pada layanan bersama ini.
                                </div>
                            @endif
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        @if(($isIndividualBooking && count($unregisteredJourneys) > 0) || (!$isIndividualBooking && count($unregisteredSharedPassengers) > 0))
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-circle me-1"></i> Simpan Penumpang Tambahan
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Booking -->
        <div class="modal fade" id="editBookingModal" tabindex="-1" aria-labelledby="editBookingModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <form method="POST" action="{{ route('travel.bookings.update', $booking) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-light">
                        <h5 class="modal-title" id="editBookingModalLabel">
                            <i class="bi bi-pencil-square me-1 text-warning"></i> Edit Booking #{{ $booking->booking_number }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Catatan Komunikasi &amp; Histori Booking</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2">{{ $booking->notes }}</textarea>
                        </div>

                        <h6 class="fw-semibold small text-primary mb-2">Rincian Layanan Dipesan</h6>
                        @foreach($activeBookingServices as $idx => $svc)
                            @php
                                $svcIsInd = in_array($svc->service_type, \App\Models\Travel\VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);
                                $currentPaxIds = $svc->passengers->pluck('id')->map(fn ($id) => (int) $id)->all();
                                $firstCurrentPaxId = $currentPaxIds[0] ?? null;
                                $currentSeg = $svc->trip_segment ?? 'departure';
                            @endphp
                            <div class="border rounded p-3 mb-2 bg-light">
                                <input type="hidden" name="services[{{ $idx }}][id]" value="{{ $svc->id }}">
                                <input type="hidden" name="services[{{ $idx }}][service_type]" value="{{ $svc->service_type }}">
                                @if(!in_array($svc->service_type, ['flight', 'hotel', 'car_rental', 'other'], true))
                                    <input type="hidden" name="services[{{ $idx }}][trip_segment]" value="{{ $currentSeg }}">
                                @endif
                                <div class="fw-bold small text-dark mb-2 pb-1 border-bottom">
                                    Layanan #{{ $idx + 1 }} ({{ strtoupper($svc->service_type) }})
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ $svc->service_type === 'hotel' ? 'Nama Hotel' : ($svc->service_type === 'flight' ? 'Nama Maskapai' : 'Nama Operator / Layanan') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="services[{{ $idx }}][service_name]" class="form-control form-control-sm" value="{{ $svc->service_name }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">{{ $svc->service_type === 'hotel' ? 'Tipe / No. Kamar' : ($svc->service_type === 'flight' ? 'No. Penerbangan' : 'No. Armada / Keterangan') }}</label>
                                        <input type="text" name="services[{{ $idx }}][flight_number]" class="form-control form-control-sm" value="{{ $svc->flight_number }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Kode Booking / PNR Vendor</label>
                                        <input type="text" name="services[{{ $idx }}][booking_reference]" class="form-control form-control-sm" value="{{ $svc->booking_reference }}">
                                    </div>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ $svc->service_type === 'hotel' ? 'Tanggal Check-in' : ($svc->service_type === 'flight' ? 'Tanggal Keberangkatan' : 'Tanggal Layanan') }} <span class="text-danger">*</span></label>
                                        <input type="date" name="services[{{ $idx }}][service_date]" class="form-control form-control-sm" value="{{ $svc->service_date?->format('Y-m-d') }}" required>
                                    </div>
                                    @if($svc->service_type !== 'flight')
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold">{{ $svc->service_type === 'hotel' ? 'Tanggal Check-out' : 'Tanggal Selesai' }}</label>
                                            <input type="date" name="services[{{ $idx }}][service_end_date]" class="form-control form-control-sm" value="{{ $svc->service_end_date?->format('Y-m-d') }}" {{ in_array($svc->service_type, ['hotel', 'car_rental'], true) ? 'required' : '' }}>
                                        </div>
                                    @endif
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">{{ $svc->service_type === 'flight' ? 'Jam Keberangkatan' : 'Jam / Waktu' }}</label>
                                        <input type="text" name="services[{{ $idx }}][service_time]" class="form-control form-control-sm" value="{{ $svc->service_time }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Biaya Riil (Rp) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" name="services[{{ $idx }}][actual_cost]" class="form-control form-control-sm" value="{{ $svc->actual_cost }}" required>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Rute / Keterangan Layanan</label>
                                        <input type="text" name="services[{{ $idx }}][service_details]" class="form-control form-control-sm" value="{{ $svc->service_details }}">
                                    </div>
                                    <div class="col-md-6">
                                        @if($svcIsInd)
                                            <label class="form-label small fw-semibold">Penumpang &amp; Perjalanan <span class="text-danger">*</span></label>
                                            <select name="services[{{ $idx }}][passenger_ids][]" class="form-select form-select-sm" required>
                                                @foreach($booking->travelRequest->passengers as $pax)
                                                    @php
                                                        $paxNik = $pax->id_card_number ?: '-';
                                                        $hasPaxRoute = !empty($pax->origin) && !empty($pax->destination);
                                                        $depRoute = $hasPaxRoute ? "{$pax->origin} → {$pax->destination}" : 'Rute belum tersedia';
                                                        $retRoute = $hasPaxRoute ? "{$pax->destination} → {$pax->origin}" : 'Rute belum tersedia';
                                                        $isOneWay = ($pax->ticket_booking_plan === 'one_way');
                                                    @endphp
                                                    @if($isOneWay)
                                                        <option value="{{ $pax->id }}:one_way" {{ ($firstCurrentPaxId === (int) $pax->id) ? 'selected' : '' }}>
                                                            {{ $pax->passenger_name }} — {{ $paxNik }} — One Way — {{ $depRoute }}
                                                        </option>
                                                    @else
                                                        <option value="{{ $pax->id }}:departure" {{ ($firstCurrentPaxId === (int) $pax->id && $currentSeg !== 'return') ? 'selected' : '' }}>
                                                            {{ $pax->passenger_name }} — {{ $paxNik }} — Departure — {{ $depRoute }}
                                                        </option>
                                                        <option value="{{ $pax->id }}:return" {{ ($firstCurrentPaxId === (int) $pax->id && $currentSeg === 'return') ? 'selected' : '' }}>
                                                            {{ $pax->passenger_name }} — {{ $paxNik }} — Return — {{ $retRoute }}
                                                        </option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        @else
                                            <label class="form-label small fw-semibold">Penumpang (Shared Service) <span class="text-danger">*</span></label>
                                            <select name="services[{{ $idx }}][passenger_ids][]" class="form-select form-select-sm" multiple size="{{ min(4, max(2, $booking->travelRequest->passengers->count())) }}" required>
                                                @foreach($booking->travelRequest->passengers as $pax)
                                                    <option value="{{ $pax->id }}" {{ in_array((int) $pax->id, $currentPaxIds, true) ? 'selected' : '' }}>
                                                        {{ $pax->passenger_name }} — {{ $pax->id_card_number ?: '-' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        @php
                            $currentBookingAmount = max((float) $booking->total_actual_amount, (float) $activeBookingServices->sum('actual_cost'));
                            $canViewCredit = !empty($creditSummary) && (auth()->user()?->can('travel.vendor-credit-limit-view') || auth()->user()?->can('travel.vendor-credit-limit-manage'));
                            $vendorAvailableCredit = $canViewCredit && isset($creditSummary['available_credit']) ? (float) $creditSummary['available_credit'] : null;
                        @endphp

                        <!-- Dynamic Cost & Credit Preview Panel -->
                        <div class="card bg-light border p-3 mt-3 mb-2" id="priceAdjustmentPreviewPanel">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                                <h6 class="small fw-bold mb-0 text-dark">
                                    <i class="bi bi-calculator me-1 text-primary"></i> Ringkasan &amp; Simulasi Perubahan Biaya
                                </h6>
                                <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 10px;">Basis DPP (Tanpa PPN)</span>
                            </div>
                            <div class="row g-2 text-center text-sm-start">
                                <div class="col-6 col-md-3">
                                    <span class="text-muted d-block" style="font-size: 11px;">Total Biaya Saat Ini:</span>
                                    <span class="fw-bold font-monospace text-dark fs-6" id="previewCurrentTotal" data-amount="{{ $currentBookingAmount }}">
                                        Rp {{ number_format($currentBookingAmount, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <span class="text-muted d-block" style="font-size: 11px;">Estimasi Total Baru:</span>
                                    <span class="fw-bold font-monospace text-primary fs-6" id="previewNewTotal">
                                        Rp {{ number_format($currentBookingAmount, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <span class="text-muted d-block" style="font-size: 11px;">Perubahan Biaya (Delta):</span>
                                    <span class="fw-bold font-monospace text-muted fs-6" id="previewDelta">
                                        Rp 0
                                    </span>
                                </div>
                                @if($canViewCredit && $vendorAvailableCredit !== null)
                                    <div class="col-6 col-md-3">
                                        <span class="text-muted d-block" style="font-size: 11px;">Available Credit Vendor:</span>
                                        <span class="fw-bold font-monospace text-success fs-6" id="previewAvailableCredit" data-available="{{ $vendorAvailableCredit }}">
                                            Rp {{ number_format($vendorAvailableCredit, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <!-- Operator Guidance Status Alert Box -->
                            <div class="mt-2" id="previewStatusBox">
                                <div class="alert alert-secondary py-1 px-2 small mb-0 d-flex align-items-center" id="previewAlert">
                                    <i class="bi bi-info-circle me-2 flex-shrink-0"></i>
                                    <span id="previewAlertMessage">Tidak ada perubahan nominal biaya.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning text-dark">
                            <i class="bi bi-check-circle me-1"></i> Simpan Perubahan Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endcan

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editModal = document.getElementById('editBookingModal');
    if (!editModal) return;

    const currentTotalEl = document.getElementById('previewCurrentTotal');
    const newTotalEl = document.getElementById('previewNewTotal');
    const deltaEl = document.getElementById('previewDelta');
    const availEl = document.getElementById('previewAvailableCredit');
    const alertBox = document.getElementById('previewAlert');
    const alertMsg = document.getElementById('previewAlertMessage');

    if (!currentTotalEl || !newTotalEl || !deltaEl) return;

    const currentTotal = parseFloat(currentTotalEl.getAttribute('data-amount')) || 0;
    const hasAvailable = availEl !== null;
    const availableCredit = hasAvailable ? (parseFloat(availEl.getAttribute('data-available')) || 0) : null;

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function recalculateEditPrice() {
        const costInputs = editModal.querySelectorAll('input[name*="[actual_cost]"]');
        let newTotal = 0;
        costInputs.forEach(function (input) {
            const val = parseFloat(input.value) || 0;
            newTotal += val;
        });

        const delta = Math.round((newTotal - currentTotal) * 100) / 100;

        newTotalEl.textContent = formatRupiah(newTotal);

        if (delta > 0) {
            deltaEl.textContent = '+' + formatRupiah(delta);
            deltaEl.className = 'fw-bold font-monospace text-danger fs-6';

            if (hasAvailable && availableCredit !== null) {
                if (delta <= availableCredit) {
                    alertBox.className = 'alert alert-info py-1 px-2 small mb-0 d-flex align-items-center';
                    alertBox.querySelector('i').className = 'bi bi-info-circle-fill text-info me-2 flex-shrink-0';
                    alertMsg.textContent = 'Kenaikan biaya (' + formatRupiah(delta) + ') masih dalam batas Available Credit vendor (' + formatRupiah(availableCredit) + ').';
                } else {
                    const shortage = delta - availableCredit;
                    alertBox.className = 'alert alert-danger py-1 px-2 small mb-0 d-flex align-items-center';
                    alertBox.querySelector('i').className = 'bi bi-exclamation-triangle-fill text-danger me-2 flex-shrink-0';
                    alertMsg.textContent = 'Peringatan: Kenaikan biaya (' + formatRupiah(delta) + ') melebihi Available Credit (' + formatRupiah(availableCredit) + '). Kekurangan: ' + formatRupiah(shortage) + '. Sistem akan menolak perubahan ini.';
                }
            } else {
                alertBox.className = 'alert alert-warning py-1 px-2 small mb-0 d-flex align-items-center';
                alertBox.querySelector('i').className = 'bi bi-exclamation-triangle me-2 flex-shrink-0';
                alertMsg.textContent = 'Terdapat kenaikan biaya sebesar ' + formatRupiah(delta) + '.';
            }
        } else if (delta < 0) {
            deltaEl.textContent = '-' + formatRupiah(Math.abs(delta));
            deltaEl.className = 'fw-bold font-monospace text-success fs-6';

            alertBox.className = 'alert alert-success py-1 px-2 small mb-0 d-flex align-items-center';
            alertBox.querySelector('i').className = 'bi bi-check-circle-fill text-success me-2 flex-shrink-0';
            if (hasAvailable) {
                alertMsg.textContent = 'Biaya berkurang sebesar ' + formatRupiah(Math.abs(delta)) + '. Reserved Credit vendor akan berkurang dan sisa plafon akan bertambah.';
            } else {
                alertMsg.textContent = 'Biaya berkurang sebesar ' + formatRupiah(Math.abs(delta)) + '.';
            }
        } else {
            deltaEl.textContent = 'Rp 0';
            deltaEl.className = 'fw-bold font-monospace text-muted fs-6';

            alertBox.className = 'alert alert-secondary py-1 px-2 small mb-0 d-flex align-items-center';
            alertBox.querySelector('i').className = 'bi bi-info-circle me-2 flex-shrink-0';
            alertMsg.textContent = 'Tidak ada perubahan nominal biaya.';
        }
    }

    editModal.addEventListener('input', function (e) {
        if (e.target && e.target.name && e.target.name.includes('[actual_cost]')) {
            recalculateEditPrice();
        }
    });

    editModal.addEventListener('shown.bs.modal', function () {
        recalculateEditPrice();
    });
});
</script>
@endpush
@endsection
