@extends('layouts.app')

@section('title', 'Inquiry Vendor ' . $inquiry->inquiry_number)

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
    .travel-inquiry-detail-shell {
        --tid-surface: #ffffff;
        --tid-surface-muted: #f8fafc;
        --tid-border: #e2e8f0;
        --tid-border-strong: #cbd5e1;
        --tid-text-primary: #0f172a;
        --tid-text-secondary: #475569;
        --tid-text-muted: #64748b;
        --tid-accent: #2563eb;
        --tid-accent-soft: #eff6ff;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--tid-text-primary);
    }

    .travel-inquiry-detail-shell .tid-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .travel-inquiry-detail-shell .tid-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Header */
    .travel-inquiry-detail-shell .tid-page-title {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 22px;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: -0.02em;
        color: var(--tid-text-primary);
        font-variant-numeric: tabular-nums;
    }

    .travel-inquiry-detail-shell .tid-page-subtitle {
        font-size: 13px;
        line-height: 1.5;
        color: var(--tid-text-secondary);
    }

    /* Buttons (aligned with EIMS Enterprise Operations UI) */
    .travel-inquiry-detail-shell .tid-btn {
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

    .travel-inquiry-detail-shell .tid-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
    }

    .travel-inquiry-detail-shell .tid-btn:active:not(:disabled):not(.disabled) {
        transform: scale(0.98);
    }

    .travel-inquiry-detail-shell .tid-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .travel-inquiry-detail-shell .tid-btn-sm {
        height: auto;
        min-height: 28px;
        padding: 4px 10px;
        font-size: 12px;
        border-radius: 6px;
        gap: 5px;
    }

    .travel-inquiry-detail-shell .tid-btn-sm i {
        font-size: 13px;
    }

    .travel-inquiry-detail-shell .tid-btn-quiet {
        background-color: var(--tid-surface);
        border: 1px solid var(--tid-border-strong);
        color: var(--tid-text-secondary);
    }

    .travel-inquiry-detail-shell .tid-btn-quiet:hover {
        background-color: var(--tid-surface-muted);
        border-color: #94a3b8;
        color: var(--tid-text-primary);
    }

    .travel-inquiry-detail-shell .tid-btn-amber {
        background-color: #fffbeb;
        border: 1px solid #fcd34d;
        color: #92400e;
    }

    .travel-inquiry-detail-shell .tid-btn-amber:hover {
        background-color: #fef3c7;
        border-color: #f59e0b;
        color: #78350f;
    }

    /* Cards */
    .travel-inquiry-detail-shell .tid-card {
        background-color: var(--tid-surface);
        border: 1px solid var(--tid-border);
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .travel-inquiry-detail-shell .tid-card-header {
        background-color: var(--tid-surface);
        border-bottom: 1px solid var(--tid-border);
        padding: 14px 20px;
    }

    .travel-inquiry-detail-shell .tid-card-title {
        font-size: 14px;
        font-weight: 600;
        color: var(--tid-text-primary);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }

    .travel-inquiry-detail-shell .tid-card-title i {
        font-size: 16px;
        color: var(--tid-text-muted);
        line-height: 1;
    }

    .travel-inquiry-detail-shell .tid-meta-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--tid-text-muted);
        margin-bottom: 4px;
        display: block;
    }

    .travel-inquiry-detail-shell .tid-count-chip {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        background-color: var(--tid-surface-muted);
        border: 1px solid var(--tid-border);
        color: var(--tid-text-secondary);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    /* Hairline Tags & Status Pills */
    .travel-inquiry-detail-shell .tid-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        background-color: var(--tid-surface-muted);
        border: 1px solid var(--tid-border);
        color: var(--tid-text-secondary);
        white-space: nowrap;
    }

    .travel-inquiry-detail-shell .tid-tag i {
        font-size: 13px;
        color: var(--tid-text-muted);
        line-height: 1;
    }

    .travel-inquiry-detail-shell .tid-tag-accent {
        background-color: var(--tid-accent-soft);
        border-color: #dbeafe;
        color: #1d4ed8;
    }

    .travel-inquiry-detail-shell .tid-tag-accent i {
        color: #2563eb;
    }

    .travel-inquiry-detail-shell .tid-tag-success {
        background-color: #f0fdf4;
        border-color: #bbf7d0;
        color: #15803d;
    }

    .travel-inquiry-detail-shell .tid-tag-warning {
        background-color: #fffbeb;
        border-color: #fde68a;
        color: #b45309;
    }

    .travel-inquiry-detail-shell .tid-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        border: 1px solid var(--tid-border);
        background-color: var(--tid-surface-muted);
        color: var(--tid-text-secondary);
        white-space: nowrap;
    }

    .travel-inquiry-detail-shell .tid-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }

    .travel-inquiry-detail-shell .tid-status-pending { background-color: #f8fafc; border-color: #cbd5e1; color: #475569; }
    .travel-inquiry-detail-shell .tid-status-pending .tid-dot { background-color: #64748b; }

    .travel-inquiry-detail-shell .tid-status-warning { background-color: #fffbeb; border-color: #fde68a; color: #b45309; }
    .travel-inquiry-detail-shell .tid-status-warning .tid-dot { background-color: #d97706; }

    .travel-inquiry-detail-shell .tid-status-primary { background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
    .travel-inquiry-detail-shell .tid-status-primary .tid-dot { background-color: #2563eb; }

    .travel-inquiry-detail-shell .tid-status-success { background-color: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
    .travel-inquiry-detail-shell .tid-status-success .tid-dot { background-color: #16a34a; }

    .travel-inquiry-detail-shell .tid-status-info { background-color: #eef2ff; border-color: #c7d2fe; color: #3730a3; }
    .travel-inquiry-detail-shell .tid-status-info .tid-dot { background-color: #4f46e5; }

    .travel-inquiry-detail-shell .tid-status-danger { background-color: #fef2f2; border-color: #fecaca; color: #b91c1c; }
    .travel-inquiry-detail-shell .tid-status-danger .tid-dot { background-color: #dc2626; }

    /* Sub-panels & Email Thread */
    .travel-inquiry-detail-shell .tid-subbox {
        background-color: var(--tid-surface-muted);
        border: 1px solid var(--tid-border);
        border-radius: 8px;
        padding: 12px 14px;
    }

    .travel-inquiry-detail-shell .tid-email-card {
        border: 1px solid var(--tid-border);
        border-radius: 10px;
        overflow: hidden;
        background-color: var(--tid-surface);
        border-left-width: 3px;
    }

    .travel-inquiry-detail-shell .tid-email-card.is-outbound {
        border-left-color: #2563eb;
    }

    .travel-inquiry-detail-shell .tid-email-card.is-inbound {
        border-left-color: #16a34a;
    }

    .travel-inquiry-detail-shell .tid-email-card.is-review {
        border-left-color: #d97706;
    }

    .travel-inquiry-detail-shell .tid-email-header {
        background-color: var(--tid-surface-muted);
        border-bottom: 1px solid var(--tid-border);
        padding: 12px 16px;
    }

    .travel-inquiry-detail-shell .tid-email-card.is-inbound .tid-email-header {
        background-color: #f0fdf4;
    }

    .travel-inquiry-detail-shell .tid-email-card.is-review .tid-email-header {
        background-color: #fffbeb;
    }

    .travel-inquiry-detail-shell .tid-email-body {
        padding: 14px 16px;
        max-height: 300px;
        overflow: auto;
        font-size: 13px;
        background-color: var(--tid-surface);
    }

    .travel-inquiry-detail-shell .tid-email-body img {
        max-width: 100%;
        height: auto;
    }

    .travel-inquiry-detail-shell .tid-pax-row {
        padding: 12px 20px;
        border-bottom: 1px solid var(--tid-border);
    }

    .travel-inquiry-detail-shell .tid-pax-row:last-child {
        border-bottom: 0;
    }

    .travel-inquiry-detail-shell .tid-empty {
        background-color: var(--tid-surface-muted);
        border: 1px dashed var(--tid-border-strong);
        border-radius: 8px;
        padding: 20px 16px;
        text-align: center;
        font-size: 13px;
        color: var(--tid-text-muted);
    }

    .travel-inquiry-detail-shell .tid-empty i {
        font-size: 22px;
        display: block;
        margin-bottom: 6px;
        color: var(--tid-text-muted);
    }
</style>
@endpush

@section('content')
@php
    $statusMeta = [
        'pending' => ['label' => 'Pending', 'class' => 'tid-status-pending'],
        'queued' => ['label' => 'Queued', 'class' => 'tid-status-warning'],
        'sent' => ['label' => 'Sent', 'class' => 'tid-status-primary'],
        'vendor_replied' => ['label' => 'Vendor Replied', 'class' => 'tid-status-success'],
        'needs_manual_review' => ['label' => 'Needs Manual Review', 'class' => 'tid-status-warning'],
        'revision_requested' => ['label' => 'Revision Requested', 'class' => 'tid-status-info'],
        'failed' => ['label' => 'Failed', 'class' => 'tid-status-danger'],
        'quoted' => ['label' => 'Quoted', 'class' => 'tid-status-info'],
        'expired' => ['label' => 'Expired', 'class' => 'tid-status-danger'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'tid-status-pending'],
    ][$inquiry->status] ?? ['label' => ucwords(str_replace('_', ' ', (string) $inquiry->status)), 'class' => 'tid-status-pending'];

    $hasSelectedQuotationOrBooking = $inquiry->quotations->where('status', 'selected')->count() > 0;
    if (!$hasSelectedQuotationOrBooking && $inquiry->travelRequest) {
        $bkgMatches = $inquiry->travelRequest->bookings->whereIn('status', ['confirmed', 'partially_issued', 'ticket_issued', 'verified', 'completed']);
        if ($inquiry->service_category) {
            $bkgMatches = $bkgMatches->where('service_category', $inquiry->service_category);
        }
        $hasSelectedQuotationOrBooking = $bkgMatches->count() > 0;
    }

    $canResendOnUi = !in_array($inquiry->status, ['cancelled', 'expired'], true)
        && (
            $inquiry->status === 'failed'
            || $inquiry->email_failed_at !== null
            || $inquiry->status === 'pending'
            || ($inquiry->status === 'queued' && $inquiry->sent_at === null)
        );
@endphp

<div class="container-fluid px-3 px-md-4 py-4 travel-inquiry-detail-shell">
    {{-- Breadcrumb & Back --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0" style="font-size: 12px;">
                <li class="breadcrumb-item"><a href="{{ route('travel.requests.index') }}" class="text-decoration-none text-secondary">Antrean Travel</a></li>
                <li class="breadcrumb-item"><a href="{{ route('travel.requests.show', $inquiry->travelRequest) }}" class="text-decoration-none text-secondary tid-mono">{{ $inquiry->travelRequest->request_number }}</a></li>
                <li class="breadcrumb-item active fw-medium text-primary tid-mono" aria-current="page">{{ $inquiry->inquiry_number }}</li>
            </ol>
        </nav>
        <a href="{{ route('travel.requests.show', $inquiry->travelRequest) }}" class="btn tid-btn tid-btn-quiet">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Permintaan Perjalanan</span>
        </a>
    </div>

    {{-- A. Page Header Card --}}
    <div class="tid-card p-3 px-4 mb-4">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-start gap-3">
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <h1 class="tid-page-title mb-0">{{ $inquiry->inquiry_number }}</h1>
                    <span class="tid-tag tid-tag-accent">
                        <i class="bi {{ $inquiry->category_icon }}"></i>
                        <span>{{ $inquiry->category_label }}</span>
                    </span>
                    <span class="tid-status-pill {{ $statusMeta['class'] }}">
                        <span class="tid-dot"></span>
                        <span>{{ $statusMeta['label'] }}</span>
                    </span>
                    @if($inquiry->graph_conversation_id)
                        <span class="tid-status-pill tid-status-success">
                            <span class="tid-dot"></span>
                            <span>Thread M365 Aktif</span>
                        </span>
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center gap-x-4 gap-2 tid-page-subtitle">
                    <span>
                        <span class="text-muted">Mailbox Pengirim:</span>
                        <strong class="tid-mono text-dark" style="font-size: 12px;">{{ $inquiry->sender_email ?: 'mia@rapidinfrastruktur.com' }}</strong>
                    </span>
                    <span class="text-muted">&rarr;</span>
                    <span>
                        <span class="text-muted">Vendor:</span>
                        <strong class="text-dark">{{ $inquiry->vendor->name }}</strong>
                        <span class="tid-mono text-muted" style="font-size: 12px;">({{ $inquiry->recipient_email ?: ($inquiry->vendor->email ?: '-') }})</span>
                        @if(!empty($categoryContact?->pic_name))
                            <span class="text-muted">&bull; PIC: {{ $categoryContact->pic_name }}</span>
                        @endif
                    </span>
                    <span class="text-muted">&bull;</span>
                    <span class="tid-tabular">
                        @if($inquiry->sent_at)
                            <span class="text-muted">Terkirim:</span> <strong class="text-dark">{{ $inquiry->sent_at->format('d/m/Y H:i') }}</strong>
                        @elseif($inquiry->status === 'queued')
                            <span class="text-muted">Dalam antrean sejak</span> <strong class="text-dark">{{ $inquiry->email_queued_at ? $inquiry->email_queued_at->format('d/m/Y H:i') : '-' }}</strong>
                        @else
                            <span class="text-muted">Belum terkirim</span>
                        @endif
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                @can('poll', $inquiry)
                    <form method="POST" action="{{ route('travel.inquiries.poll', $inquiry) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn tid-btn tid-btn-quiet" title="Periksa balasan vendor dari mailbox HR/GA HO (mia@rapidinfrastruktur.com)">
                            <i class="bi bi-arrow-clockwise"></i>
                            <span>Periksa Balasan Email</span>
                        </button>
                    </form>
                @endcan

                @if(in_array($inquiry->status, ['vendor_replied', 'needs_manual_review'], true))
                    @can('revision', $inquiry)
                        <button type="button" class="btn tid-btn tid-btn-amber" data-bs-toggle="modal" data-bs-target="#revisionModal">
                            <i class="bi bi-pencil-square"></i>
                            <span>Minta Revisi</span>
                        </button>
                    @endcan
                @endif

                @if(!in_array($inquiry->status, ['cancelled', 'expired'], true) && !$hasSelectedQuotationOrBooking)
                    @can('reject', $inquiry)
                        <button type="button" class="btn btn-outline-danger tid-btn" data-bs-toggle="modal" data-bs-target="#rejectModal">
                            <i class="bi bi-x-circle"></i>
                            <span>Tolak</span>
                        </button>
                    @endcan
                @endif

                @if($canResendOnUi)
                    @can('resend', $inquiry)
                        <form method="POST" action="{{ route('travel.inquiries.resend', $inquiry) }}" class="d-inline" onsubmit="return confirm('Kirim ulang email inquiry {{ $inquiry->inquiry_number }} ke vendor?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary tid-btn">
                                <i class="bi bi-envelope-arrow-up"></i>
                                <span>Kirim Ulang Email</span>
                            </button>
                        </form>
                    @endcan
                @endif

                @if(in_array($inquiry->status, ['sent', 'vendor_replied', 'revision_requested', 'needs_manual_review'], true))
                    @can('createQuotation', $inquiry)
                        <a href="{{ route('travel.quotations.create', $inquiry) }}" class="btn btn-primary tid-btn">
                            <i class="bi bi-plus-circle"></i>
                            <span>Input Penawaran Vendor</span>
                        </a>
                    @endcan
                @endif

                @if($inquiry->quotations->count() > 0)
                    <a href="{{ route('travel.quotations.review', $inquiry) }}" class="btn btn-outline-success tid-btn">
                        <i class="bi bi-check-circle"></i>
                        <span>Evaluasi &amp; Pilih</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-info-circle me-2"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($inquiry->status === 'failed' || $inquiry->email_last_error)
        <div class="alert alert-danger mb-3" role="alert">
            <strong><i class="bi bi-exclamation-octagon me-1"></i> Kendala Pengiriman Email:</strong>
            {{ $inquiry->email_last_error ?: 'Terjadi kendala saat mengirim email ke vendor.' }}
        </div>
    @endif
    @if($inquiry->status === 'needs_manual_review')
        <div class="alert alert-warning mb-3" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Perhatian (Manual Review):</strong>
            Ditemukan email masuk dengan referensi inquiry ini namun berasal dari alamat pengirim yang berbeda/tidak dikenal. Silakan periksa daftar riwayat komunikasi di bawah.
        </div>
    @endif

    <div class="row g-4">
        {{-- B. Informasi Permintaan --}}
        <div class="col-lg-6">
            <div class="tid-card h-100">
                <div class="tid-card-header">
                    <h2 class="tid-card-title">
                        <i class="bi bi-info-circle"></i>
                        <span>Informasi Permintaan</span>
                    </h2>
                </div>
                <div class="p-3 px-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <span class="tid-meta-label">No. Permintaan</span>
                            <a href="{{ route('travel.requests.show', $inquiry->travelRequest) }}" class="fw-semibold tid-mono text-decoration-none" style="font-size: 14px; color: var(--tid-accent);">
                                {{ $inquiry->travelRequest->request_number }}
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <span class="tid-meta-label">Proyek</span>
                            <div class="fw-semibold" style="font-size: 14px; color: var(--tid-text-primary);" title="{{ $inquiry->travelRequest->project ? ($inquiry->travelRequest->project->cost_center ? $inquiry->travelRequest->project->cost_center . ' - ' : '') . $inquiry->travelRequest->project->name : 'General' }}">
                                {{ $inquiry->travelRequest->project ? ($inquiry->travelRequest->project->cost_center ? $inquiry->travelRequest->project->cost_center . ' - ' : '') . $inquiry->travelRequest->project->name : 'General' }}
                            </div>
                        </div>

                        @if($inquiry->deadline_at)
                            <div class="col-sm-6">
                                <span class="tid-meta-label">Batas Waktu Vendor (Deadline)</span>
                                <div class="d-inline-flex align-items-center gap-1 fw-semibold tid-tabular" style="font-size: 13px; color: #b91c1c;">
                                    <i class="bi bi-clock"></i>
                                    <span>{{ $inquiry->deadline_at->format('d/m/Y H:i') }}</span>
                                </div>
                            </div>
                        @endif

                        @if($inquiry->notes)
                            <div class="col-12">
                                <span class="tid-meta-label">Catatan &amp; Histori</span>
                                <div class="tid-subbox" style="font-size: 12.5px; color: var(--tid-text-secondary); white-space: pre-wrap;">{{ $inquiry->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- C. Daftar Penumpang --}}
        <div class="col-lg-6">
            @php
                $displayedPassengers = $inquiry->category_passengers->isNotEmpty()
                    ? $inquiry->category_passengers
                    : ($inquiry->travelRequest->passengers ?? collect());
            @endphp
            <div class="tid-card h-100 overflow-hidden">
                <div class="tid-card-header d-flex justify-content-between align-items-center gap-2">
                    <h2 class="tid-card-title">
                        <i class="bi {{ $inquiry->service_category === 'hotel' ? 'bi-building' : 'bi-people' }}"></i>
                        <span>{{ $inquiry->service_category === 'hotel' ? 'Daftar Tamu Hotel' : 'Daftar Penumpang' }}</span>
                    </h2>
                    <span class="tid-count-chip">{{ $displayedPassengers->count() }} orang</span>
                </div>
                <div>
                    @foreach($displayedPassengers as $p)
                        <div class="tid-pax-row d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                            <div class="min-w-0">
                                <div class="fw-semibold" style="font-size: 13.5px; color: var(--tid-text-primary);">{{ $p->passenger_name }}</div>
                                <div class="tid-mono mt-1" style="font-size: 12px; color: var(--tid-text-muted);">
                                    @if($p->id_card_number)
                                        {{ strtoupper($p->id_card_type ?? 'KTP') }}: {{ $p->id_card_number }}
                                    @else
                                        -
                                    @endif
                                </div>
                                @if(($p->ticket_booking_plan ?? null) === 'hotel')
                                    <div class="mt-1 tid-tabular" style="font-size: 12px; color: var(--tid-text-secondary);">
                                        Kota Hotel: <strong class="text-dark">{{ $p->destination ?: '-' }}</strong> &bull;
                                        Check-In: {{ $p->departure_date ? $p->departure_date->format('d/m/Y') : '-' }} s/d
                                        Check-Out: {{ $p->return_date ? $p->return_date->format('d/m/Y') : '-' }}
                                        ({{ is_numeric($p->return_time_window) ? $p->return_time_window . ' Kamar' : '1 Kamar' }})
                                    </div>
                                @elseif($p->spd || $p->origin || $p->destination)
                                    <div class="mt-1 tid-tabular" style="font-size: 12px; color: var(--tid-text-secondary);">
                                        @if($p->spd) <span class="tid-mono">{{ $p->spd->spd_number }}</span> &bull; @endif
                                        <span class="fw-medium text-dark">{{ $p->origin ?? $inquiry->travelRequest->origin }} &rarr; {{ $p->destination ?? $inquiry->travelRequest->destination }}</span>
                                        @if($p->departure_date)
                                            <span class="text-muted">({{ $p->departure_date->format('d/m/Y') }}{{ $p->departure_time_window ? ' ' . $p->departure_time_window : '' }}@if(($p->ticket_booking_plan ?? 'pp') !== 'one_way' && $p->return_date) - {{ $p->return_date->format('d/m/Y') }}{{ $p->return_time_window ? ' ' . $p->return_time_window : '' }}@endif)</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                @if(($p->ticket_booking_plan ?? null) === 'hotel')
                                    <span class="tid-tag tid-tag-success">Hotel</span>
                                @else
                                    <span class="tid-tag {{ ($p->ticket_booking_plan ?? 'pp') === 'one_way' ? 'tid-tag-warning' : 'tid-tag-accent' }}">
                                        {{ ($p->ticket_booking_plan ?? 'pp') === 'one_way' ? 'One Way' : 'PP' }}
                                    </span>
                                @endif
                                <span class="tid-tag">{{ $p->gender ? ucfirst($p->gender) : '-' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- D. Riwayat Komunikasi Email Vendor (M365) --}}
        <div class="col-12">
            <div class="tid-card overflow-hidden">
                <div class="tid-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h2 class="tid-card-title">
                        <i class="bi bi-envelope-paper"></i>
                        <span>Riwayat Komunikasi Email Vendor (M365)</span>
                    </h2>
                    <span class="tid-count-chip">{{ $inquiry->emailMessages->count() }} Percakapan</span>
                </div>
                <div class="p-3 px-4">
                    @forelse($inquiry->emailMessages as $msg)
                        @php
                            $isReview = $msg->matching_status === 'needs_manual_review';
                            $cardTone = $isReview ? 'is-review' : ($msg->isOutbound() ? 'is-outbound' : 'is-inbound');
                        @endphp
                        <div class="tid-email-card {{ $cardTone }} mb-3">
                            <div class="tid-email-header">
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                                        @if($msg->isOutbound())
                                            <span class="tid-status-pill tid-status-primary">
                                                <span class="tid-dot"></span>
                                                <span>Outbound (Kirim)</span>
                                            </span>
                                        @else
                                            <span class="tid-status-pill tid-status-success">
                                                <span class="tid-dot"></span>
                                                <span>Inbound (Balasan Vendor)</span>
                                            </span>
                                        @endif
                                        @if($isReview)
                                            <span class="tid-status-pill tid-status-warning">
                                                <span class="tid-dot"></span>
                                                <span>Perlu Verifikasi Manual</span>
                                            </span>
                                        @endif
                                        <strong style="font-size: 13.5px; color: var(--tid-text-primary);">{{ $msg->subject }}</strong>
                                    </div>
                                    <span class="tid-mono text-muted flex-shrink-0" style="font-size: 12px;">
                                        {{ $msg->sent_or_received_at ? $msg->sent_or_received_at->format('d/m/Y H:i:s') : '-' }}
                                    </span>
                                </div>
                                <div class="d-flex flex-wrap gap-2" style="font-size: 12px; color: var(--tid-text-secondary);">
                                    <span>Dari: <strong class="tid-mono text-dark">{{ $msg->sender_email }}</strong></span>
                                    <span class="text-muted">&bull;</span>
                                    <span>Kepada: <strong class="tid-mono text-dark">{{ $msg->recipient_email }}</strong></span>
                                </div>
                            </div>

                            <div class="tid-email-body">
                                {!! $msg->body_html ?: nl2br(e($msg->body_text ?: $msg->body_preview)) !!}
                            </div>

                            @if($msg->attachments->count() > 0)
                                <div class="px-3 py-2 border-top" style="background-color: var(--tid-surface-muted);">
                                    <span class="tid-meta-label mb-1"><i class="bi bi-paperclip me-1"></i>Lampiran Berkas</span>
                                    <div class="d-flex gap-2 flex-wrap">
                                        @foreach($msg->attachments as $att)
                                            <a href="{{ route('travel.email-attachments.download', $att) }}" class="btn tid-btn tid-btn-sm tid-btn-quiet">
                                                <i class="bi bi-file-earmark-arrow-down"></i>
                                                <span>{{ $att->attachment_name }}</span>
                                                <span class="text-muted tid-tabular">({{ number_format($att->file_size / 1024, 0) }} KB)</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if($isReview)
                                <div class="px-3 py-2 border-top d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2" style="background-color: #fffbeb;">
                                    <div style="font-size: 12.5px; color: #92400e;">
                                        <strong>Verifikasi Pengirim:</strong> {{ $msg->manual_review_notes ?: 'Pengirim belum diverifikasi.' }}
                                    </div>
                                    @if($inquiry->status !== 'cancelled')
                                        <form method="POST" action="{{ route('travel.email-messages.review', $msg) }}" class="d-flex gap-2 flex-shrink-0">
                                            @csrf
                                            <button type="submit" name="action" value="approve" class="btn btn-success tid-btn tid-btn-sm">
                                                <i class="bi bi-check-circle"></i>
                                                <span>Verifikasi Sah</span>
                                            </button>
                                            <button type="submit" name="action" value="dismiss" class="btn tid-btn tid-btn-sm tid-btn-quiet" onclick="return confirm('Abaikan email ini dari proses inquiry?');">
                                                <i class="bi bi-x"></i>
                                                <span>Abaikan</span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="tid-status-pill tid-status-pending">
                                            <span class="tid-dot"></span>
                                            <span>Inquiry Dibatalkan (Arsip Saja)</span>
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="tid-empty">
                            <i class="bi bi-inbox"></i>
                            Belum ada riwayat email terekam. Gunakan tombol "Periksa Balasan Email" untuk memeriksa balasan terbaru.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- E. Opsi Penawaran dari Vendor (Quotations) --}}
        <div class="col-12">
            <div class="tid-card overflow-hidden">
                <div class="tid-card-header d-flex justify-content-between align-items-center gap-2">
                    <h2 class="tid-card-title">
                        <i class="bi bi-receipt"></i>
                        <span>Opsi Penawaran dari Vendor (Quotations)</span>
                    </h2>
                    <span class="tid-count-chip">{{ $inquiry->quotations->count() }} Opsi</span>
                </div>
                <div class="p-3 px-4">
                    @if($inquiry->quotations->count() > 0)
                        <div class="row g-3">
                            @foreach($inquiry->quotations as $quotation)
                                @php
                                    $isSelectedQuo = $quotation->status === 'selected';
                                    $quoColClass = $inquiry->quotations->count() === 1 ? 'col-12' : 'col-md-6';
                                    $quoStatusMeta = [
                                        'selected' => ['label' => 'Selected', 'class' => 'tid-status-success'],
                                        'submitted' => ['label' => 'Submitted', 'class' => 'tid-status-primary'],
                                        'rejected' => ['label' => 'Rejected', 'class' => 'tid-status-danger'],
                                    ][$quotation->status] ?? ['label' => ucfirst((string) $quotation->status), 'class' => 'tid-status-pending'];
                                @endphp
                                <div class="{{ $quoColClass }}">
                                    <div class="tid-subbox h-100" style="{{ $isSelectedQuo ? 'border-color: #86efac; background-color: #f0fdf4;' : '' }}">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                            <h3 class="mb-0 fw-semibold" style="font-size: 14px; color: var(--tid-text-primary);">{{ $quotation->package_name }}</h3>
                                            <span class="tid-status-pill {{ $quoStatusMeta['class'] }}">
                                                <span class="tid-dot"></span>
                                                <span>{{ $quoStatusMeta['label'] }}</span>
                                            </span>
                                        </div>
                                        <div class="tid-mono fw-semibold mb-1" style="font-size: 20px; color: var(--tid-text-primary);">
                                            Rp {{ number_format($quotation->total_estimated_cost, 0, ',', '.') }}
                                        </div>
                                        <div class="text-muted tid-tabular mb-3" style="font-size: 12px;">
                                            Berlaku s/d: {{ $quotation->valid_until ? $quotation->valid_until->format('d/m/Y H:i') : '-' }}
                                        </div>
                                        <ul class="list-unstyled mb-0 d-flex flex-column gap-1" style="font-size: 12.5px;">
                                            @foreach($quotation->services as $svc)
                                                <li class="d-flex justify-content-between align-items-center gap-2 py-1 border-top" style="border-color: var(--tid-border) !important;">
                                                    <span class="d-flex align-items-center gap-2 min-w-0">
                                                        <span class="tid-tag" style="font-size: 11px;">{{ strtoupper($svc->service_type) }}</span>
                                                        <span class="text-truncate text-dark">{{ $svc->service_name }}</span>
                                                    </span>
                                                    <span class="tid-mono text-dark flex-shrink-0">Rp {{ number_format($svc->estimated_cost, 0, ',', '.') }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="tid-empty">
                            <i class="bi bi-hourglass-split"></i>
                            Menunggu penawaran harga dari vendor rekanan.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Revision -->
<div class="modal fade" id="revisionModal" tabindex="-1" aria-labelledby="revisionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('travel.inquiries.revision', $inquiry) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="revisionModalLabel">Kirim Permintaan Revisi ke Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Email permintaan revisi akan dikirim ke vendor <strong>{{ $inquiry->vendor->name }}</strong> dalam thread yang sama menggunakan mailbox operasional HR/GA HO (<strong>mia@rapidinfrastruktur.com</strong>).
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
                    <label class="form-label fw-semibold small">Catatan Detail Revisi <span class="text-danger">*</span></label>
                    <textarea name="revision_notes" class="form-control" rows="4" placeholder="Contoh: Mohon cari opsi penerbangan sore Garuda/Batik dan tambahkan bagasi 20kg..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-dark">
                    <i class="bi bi-send me-1"></i> Kirim Revisi via Email
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reject -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('travel.inquiries.reject', $inquiry) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="rejectModalLabel">Tolak Inquiry / Penawaran Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Inquiry ini akan dibatalkan/ditolak. Silakan masukkan alasan penolakan untuk audit trail.
                </p>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea name="rejection_reason" class="form-control" rows="3" placeholder="Masukkan alasan penolakan..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-x-circle me-1"></i> Tolak Inquiry
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        const action = urlParams.get('action');
        if (action === 'revision') {
            const revisionModalEl = document.getElementById('revisionModal');
            if (revisionModalEl && typeof bootstrap !== 'undefined') {
                const revisionModal = new bootstrap.Modal(revisionModalEl);
                revisionModal.show();
            }
        } else if (action === 'cancel' || action === 'reject') {
            const rejectModalEl = document.getElementById('rejectModal');
            if (rejectModalEl && typeof bootstrap !== 'undefined') {
                const rejectModal = new bootstrap.Modal(rejectModalEl);
                rejectModal.show();
            }
        }
    });
</script>
@endpush
@endsection
