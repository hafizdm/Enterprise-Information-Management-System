@extends('layouts.app')

@section('title', 'Kirim Inquiry ke Rekanan Vendor — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .travel-inquiry-shell {
        --ed-navy: #142B4A;
        --ed-action: #2563EB;
        --ed-action-hover: #1D4ED8;
        --ed-action-active: #1E40AF;
        --ed-surface: #FFFFFF;
        --ed-surface-muted: #F8FAFC;
        --ed-border: #E2E8F0;
        --ed-border-strong: #CBD5E1;
        --ed-text-primary: #0F172A;
        --ed-text-secondary: #475569;
        --ed-text-muted: #64748B;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ed-text-primary);
        max-width: 1280px;
        -webkit-font-smoothing: antialiased;
    }

    .travel-inquiry-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .travel-inquiry-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .travel-inquiry-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    .travel-inquiry-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
        text-decoration: underline;
    }

    .travel-inquiry-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .travel-inquiry-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .travel-inquiry-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .travel-inquiry-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .travel-inquiry-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .travel-inquiry-shell .ed-count-chip {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        padding: 3px 10px;
        white-space: nowrap;
    }

    .travel-inquiry-shell .ed-btn {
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

    .travel-inquiry-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .travel-inquiry-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .travel-inquiry-shell .ed-btn-primary:hover:not(:disabled) {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .travel-inquiry-shell .ed-btn-primary:active:not(:disabled) {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
    }

    .travel-inquiry-shell .ed-btn-primary:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .travel-inquiry-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .travel-inquiry-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .travel-inquiry-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* Alerts */
    .travel-inquiry-shell .ed-alert-danger {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 14px;
        margin-bottom: 20px;
        font-size: 13px;
        color: #991B1B;
        background: #FEF2F2;
        border: 1px solid #FECACA;
        border-radius: 8px;
    }

    .travel-inquiry-shell .ed-alert-danger ul {
        margin: 0;
        padding-left: 18px;
    }

    /* Cards */
    .travel-inquiry-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 16px;
        overflow: hidden;
    }

    .travel-inquiry-shell .ed-card:last-child { margin-bottom: 0; }

    .travel-inquiry-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .travel-inquiry-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .travel-inquiry-shell .ed-card-body {
        padding: 18px 20px;
    }

    /* Fields & Chips */
    .travel-inquiry-shell .ed-field-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-muted);
        margin-bottom: 4px;
    }

    .travel-inquiry-shell .ed-field-value {
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.45;
    }

    .travel-inquiry-shell .ed-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .travel-inquiry-shell .ed-pill-blue { background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE; }
    .travel-inquiry-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .travel-inquiry-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .travel-inquiry-shell .ed-pill-red { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .travel-inquiry-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }

    .travel-inquiry-shell .ed-notes-box {
        padding: 10px 12px;
        font-size: 13px;
        color: var(--ed-text-secondary);
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
        line-height: 1.5;
        white-space: pre-line;
    }

    /* Passenger Cards */
    .travel-inquiry-shell .ed-passenger-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .travel-inquiry-shell .ed-passenger-item {
        border: 1px solid var(--ed-border);
        border-radius: 8px;
        padding: 14px 16px;
        background: var(--ed-surface);
    }

    .travel-inquiry-shell .ed-passenger-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px solid #F1F5F9;
    }

    .travel-inquiry-shell .ed-passenger-idx {
        font-size: 11.5px;
        font-weight: 600;
        color: var(--ed-action);
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        border-radius: 6px;
        padding: 2px 8px;
    }

    .travel-inquiry-shell .ed-passenger-name {
        font-size: 14px;
        font-weight: 500;
        color: var(--ed-text-primary);
    }

    .travel-inquiry-shell .ed-route-line {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-navy);
        margin-bottom: 10px;
    }

    .travel-inquiry-shell .ed-schedule-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        padding: 10px 12px;
        background: var(--ed-surface-muted);
        border: 1px solid #F1F5F9;
        border-radius: 8px;
        font-size: 12.5px;
    }

    .travel-inquiry-shell .ed-meta-row {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding-top: 10px;
        margin-top: 10px;
        border-top: 1px solid #F1F5F9;
    }

    .travel-inquiry-shell .ed-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 12px;
        color: #334155;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        padding: 3px 8px;
    }

    /* Right column blocks */
    .travel-inquiry-shell .ed-subbox {
        padding: 12px 14px;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
        margin-bottom: 12px;
    }

    .travel-inquiry-shell .ed-subbox:last-child { margin-bottom: 0; }

    .travel-inquiry-shell .ed-subbox-title {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--ed-navy);
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .travel-inquiry-shell .ed-cc-list {
        list-style: none;
        padding: 0;
        margin: 0 0 8px;
        max-height: 180px;
        overflow-y: auto;
        font-size: 12.5px;
    }

    .travel-inquiry-shell .ed-cc-list li {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 3px 0;
        color: var(--ed-text-primary);
    }

    .travel-inquiry-shell .ed-info-note {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 10px 12px;
        font-size: 12.5px;
        color: #1E40AF;
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        border-radius: 8px;
        line-height: 1.45;
    }

    .travel-inquiry-shell .ed-route-item {
        padding: 10px 12px;
        border-radius: 8px;
        border: 1px solid var(--ed-border);
        margin-bottom: 8px;
        font-size: 12.5px;
    }

    .travel-inquiry-shell .ed-route-item.is-valid {
        background: var(--ed-surface-muted);
        border-color: #BBF7D0;
    }

    .travel-inquiry-shell .ed-route-item.is-invalid {
        background: #FEF2F2;
        border-color: #FECACA;
    }

    /* Form Controls */
    .travel-inquiry-shell .form-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 6px;
    }

    .travel-inquiry-shell .form-control {
        height: 36px;
        font-size: 13.5px;
        color: var(--ed-text-primary);
        background-color: var(--ed-surface);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        padding: 0 12px;
    }

    .travel-inquiry-shell textarea.form-control {
        height: auto;
        padding: 10px 12px;
        line-height: 1.5;
    }

    .travel-inquiry-shell .form-control:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    .travel-inquiry-shell .form-text {
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-top: 4px;
    }

    @media (max-width: 575.98px) {
        .travel-inquiry-shell .ed-schedule-grid {
            grid-template-columns: 1fr;
        }
        .travel-inquiry-shell .ed-card-header,
        .travel-inquiry-shell .ed-card-body {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 travel-inquiry-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Travel Management</span>
        <span>/</span>
        <a href="{{ route('travel.requests.show', $travelRequest) }}">{{ $travelRequest->request_number }}</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Kirim Inquiry</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Kirim Inquiry ke Rekanan Vendor</h1>
                <span class="ed-count-chip">{{ $travelRequest->request_number }}</span>
            </div>
            <p class="ed-page-subtitle">
                Kirim permintaan penawaran harga perjalanan ke rekanan vendor aktif melalui integrasi Microsoft Graph.
            </p>
        </div>

        <a href="{{ route('travel.requests.show', $travelRequest) }}" class="ed-btn ed-btn-quiet">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Detail Permintaan</span>
        </a>
    </div>

    @if($errors->any())
        <div class="ed-alert-danger alert-dismissible fade show" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        {{-- Kolom Kiri: Ringkasan Permintaan & Daftar Penumpang --}}
        <div class="col-lg-7">

            {{-- Card 1: Ringkasan Permintaan Perjalanan --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Ringkasan Permintaan Perjalanan</h2>
                    <span class="ed-pill ed-pill-slate">
                        {{ $travelRequest->source_type === 'spd' ? 'Surat Perjalanan Dinas (SPD)' : 'Pengajuan Langsung Proyek' }}
                    </span>
                </div>

                <div class="ed-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="ed-field-label">No. Permintaan</div>
                            <div class="ed-field-value ed-mono">{{ $travelRequest->request_number }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="ed-field-label">Proyek</div>
                            <div class="ed-field-value" title="{{ $travelRequest->project ? ($travelRequest->project->cost_center ? $travelRequest->project->cost_center . ' - ' : '') . $travelRequest->project->name : 'General' }}">
                                {{ $travelRequest->project ? ($travelRequest->project->cost_center ? $travelRequest->project->cost_center . ' - ' : '') . $travelRequest->project->name : 'General' }}
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="ed-field-label">Rencana Tiket</div>
                            <div>
                                @if($travelRequest->ticket_booking_plan)
                                    <span class="ed-pill {{ $travelRequest->ticket_booking_plan === 'one_way' ? 'ed-pill-amber' : ($travelRequest->ticket_booking_plan === 'mixed' ? 'ed-pill-slate' : 'ed-pill-blue') }}">
                                        {{ $travelRequest->ticket_booking_plan_label }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="ed-field-label">Layanan yang Dibutuhkan</div>
                            <div class="d-flex flex-wrap gap-2">
                                @if($travelRequest->need_flight)
                                    <span class="ed-pill ed-pill-blue"><i class="bi bi-airplane"></i> Pesawat</span>
                                @endif
                                @if($travelRequest->need_hotel)
                                    <span class="ed-pill ed-pill-green"><i class="bi bi-building"></i> Hotel</span>
                                @endif
                                @if($travelRequest->need_local_transport)
                                    <span class="ed-pill ed-pill-amber"><i class="bi bi-car-front"></i> Transportasi</span>
                                @endif
                                @if(!$travelRequest->need_flight && !$travelRequest->need_hotel && !$travelRequest->need_local_transport)
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                        </div>

                        @if($travelRequest->preferred_airline || $travelRequest->preferred_hotel)
                            <div class="col-sm-6">
                                <div class="ed-field-label">Preferensi Perjalanan</div>
                                <div class="d-flex flex-wrap gap-2">
                                    @if($travelRequest->preferred_airline)
                                        <span class="ed-meta-chip">
                                            <i class="bi bi-airplane"></i> Maskapai: {{ $travelRequest->preferred_airline }}
                                        </span>
                                    @endif
                                    @if($travelRequest->preferred_hotel)
                                        <span class="ed-meta-chip">
                                            <i class="bi bi-building"></i> Hotel: {{ $travelRequest->preferred_hotel }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if($travelRequest->notes)
                            <div class="col-12">
                                <div class="ed-field-label">Catatan Tambahan</div>
                                <div class="ed-notes-box">{{ $travelRequest->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Card 2: Daftar Penumpang --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Daftar Penumpang</h2>
                    <span class="ed-count-chip">{{ $travelRequest->passengers->count() }} orang</span>
                </div>

                <div class="ed-card-body">
                    <div class="ed-passenger-list">
                        @forelse($travelRequest->passengers as $idx => $p)
                            @php
                                $origin = $p->origin ?? $travelRequest->origin;
                                $destination = $p->destination ?? $travelRequest->destination;
                                $depDate = $p->departure_date ?? $travelRequest->departure_date;
                                $depWindow = $p->departure_time_window ?? $travelRequest->departure_time_window;
                                $retDate = $p->return_date ?? $travelRequest->return_date;
                                $retWindow = $p->return_time_window ?? $travelRequest->return_time_window;
                                $plan = $p->ticket_booking_plan ?? $travelRequest->ticket_booking_plan ?? 'pp';
                                $isOneWay = ($plan === 'one_way');
                            @endphp
                            <div class="ed-passenger-item">
                                <div class="ed-passenger-head">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="ed-passenger-idx ed-mono">#{{ $idx + 1 }}</span>
                                        <span class="ed-passenger-name">{{ $p->passenger_name }}</span>
                                        @if($p->gender)
                                            <span style="font-size: 12.5px; color: var(--ed-text-muted);">({{ ucfirst($p->gender) }})</span>
                                        @endif
                                    </div>

                                    @if($isOneWay)
                                        <span class="ed-pill ed-pill-amber"><i class="bi bi-arrow-right"></i> One Way</span>
                                    @else
                                        <span class="ed-pill ed-pill-blue"><i class="bi bi-arrow-left-right"></i> PP</span>
                                    @endif
                                </div>

                                @if($origin || $destination)
                                    <div class="ed-route-line">
                                        <i class="bi bi-geo-alt" style="color: var(--ed-action);"></i>
                                        <span>{{ $origin }} &rarr; {{ $destination }}</span>
                                    </div>
                                @endif

                                <div class="ed-schedule-grid">
                                    <div>
                                        <div class="ed-field-label">Keberangkatan</div>
                                        <div class="ed-mono" style="font-weight: 500; color: var(--ed-text-primary);">
                                            {{ $depDate ? $depDate->format('d/m/Y') : '-' }}
                                            @if($depWindow)
                                                <span style="font-family: 'Inter', sans-serif; font-weight: 400; color: var(--ed-text-muted);">({{ $depWindow }})</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <div class="ed-field-label">Kepulangan</div>
                                        <div>
                                            @if($isOneWay)
                                                <span style="color: var(--ed-text-muted); font-style: italic;">Hanya tiket berangkat (One Way)</span>
                                            @elseif($retDate)
                                                <span class="ed-mono" style="font-weight: 500; color: var(--ed-text-primary);">{{ $retDate->format('d/m/Y') }}</span>
                                                @if($retWindow)
                                                    <span style="color: var(--ed-text-muted);">({{ $retWindow }})</span>
                                                @endif
                                            @else
                                                <span style="color: var(--ed-text-muted); font-style: italic;">Belum dijadwalkan</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @if($p->spd || $p->project || $p->spd?->project || $p->id_card_number || $p->phone_number || $p->specific_needs)
                                    <div class="ed-meta-row">
                                        @if($p->spd)
                                            <span class="ed-meta-chip ed-mono">
                                                <i class="bi bi-file-earmark-text"></i> SPD: {{ $p->spd->spd_number }}
                                            </span>
                                        @endif
                                        @if($p->project || $p->spd?->project)
                                            <span class="ed-meta-chip">
                                                <i class="bi bi-briefcase"></i> {{ $p->project?->name ?? $p->spd->project->name }}
                                            </span>
                                        @endif
                                        @if($p->id_card_number)
                                            <span class="ed-meta-chip ed-mono">
                                                <i class="bi bi-card-heading"></i> {{ strtoupper($p->id_card_type ?? 'KTP') }}: {{ $p->id_card_number }}
                                            </span>
                                        @endif
                                        @if($p->phone_number)
                                            <span class="ed-meta-chip ed-mono">
                                                <i class="bi bi-telephone"></i> {{ $p->phone_number }}
                                            </span>
                                        @endif
                                        @if($p->specific_needs)
                                            <span class="ed-pill ed-pill-amber">
                                                <i class="bi bi-info-circle"></i> {{ $p->specific_needs }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-4" style="color: var(--ed-text-muted);">
                                <i class="bi bi-people fs-3 d-block mb-2"></i>
                                Tidak ada data penumpang pada permintaan perjalanan ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Konfigurasi Email & Rekanan Vendor --}}
        <div class="col-lg-5">

            {{-- Card Konfigurasi Email Microsoft Graph --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Konfigurasi Pengiriman Email</h2>
                    <span class="ed-count-chip">Microsoft Graph</span>
                </div>

                <div class="ed-card-body">
                    <div class="ed-subbox">
                        <div class="ed-subbox-title">
                            <span>Pengirim (From)</span>
                        </div>
                        <div class="ed-mono" style="font-size: 13px; font-weight: 500; color: var(--ed-text-primary);">
                            {{ $hoSenderEmail ?? 'mia@rapidinfrastruktur.com' }}
                        </div>
                        <div style="font-size: 12px; color: var(--ed-text-muted); margin-top: 2px;">
                            Mailbox Operasional HR/GA Head Office &mdash; PT Rapid Infrastruktur Indonesia
                        </div>
                    </div>

                    <div class="ed-subbox">
                        <div class="ed-subbox-title">
                            <span>Tembusan (CC Otomatis)</span>
                            <span class="ed-count-chip">{{ count($ccRecipients ?? []) }} Penerima</span>
                        </div>

                        @if(!empty($ccRecipients))
                            <ul class="ed-cc-list">
                                @foreach($ccRecipients as $cc)
                                    <li>
                                        <i class="bi bi-envelope-at" style="color: var(--ed-action); flex-shrink: 0;"></i>
                                        <span class="text-truncate">
                                            <span class="ed-mono" style="font-weight: 500;">{{ $cc['emailAddress']['address'] }}</span>
                                            <span style="color: var(--ed-text-muted);">({{ $cc['emailAddress']['name'] }})</span>
                                            @if(strcasecmp($cc['emailAddress']['address'], \App\Services\Travel\MicrosoftGraphMailService::STATIC_CC_MAILBOX) === 0)
                                                <span class="ed-pill ed-pill-slate ms-1">CC Tetap</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                            <div style="font-size: 12px; color: var(--ed-text-muted); padding-top: 8px; border-top: 1px solid var(--ed-border);">
                                Seluruh employee dari SPD terkait dan CC tetap (<span class="ed-mono">{{ \App\Services\Travel\MicrosoftGraphMailService::STATIC_CC_MAILBOX }}</span>) otomatis menerima tembusan seluruh korespondensi vendor.
                            </div>
                        @else
                            <div style="font-size: 12.5px; color: #B91C1C;">
                                Belum ada email penerima CC yang terdaftar.
                            </div>
                        @endif
                    </div>

                    <div class="ed-info-note">
                        <i class="bi bi-info-circle" style="flex-shrink: 0; margin-top: 2px;"></i>
                        <div>
                            Inquiry dikirim dari mailbox HR/GA HO. Vendor akan membalas ke mailbox ini, dan balasan serta lampiran quotation akan dipantau serta disinkronkan otomatis oleh EIMS.
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card Rekanan Vendor Aktif & Routing Email per Kategori --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Rekanan Vendor Aktif &amp; Routing Kategori</h2>
                </div>

                <div class="ed-card-body">
                    <div class="ed-subbox d-flex align-items-center justify-content-between gap-2 flex-wrap">
                        <div>
                            <div class="ed-field-label">Vendor Aktif</div>
                            <div style="font-size: 14.5px; font-weight: 600; color: var(--ed-navy);">{{ $activeVendor->name }}</div>
                        </div>
                        <span class="ed-count-chip">{{ $activeVendor->code }}</span>
                    </div>

                    <div class="mb-3">
                        <div class="ed-field-label mb-2">Tujuan Email Inquiry per Kategori Layanan</div>
                        @foreach($categoryRoutes ?? [] as $route)
                            <div class="ed-route-item {{ $route['is_valid'] ? 'is-valid' : 'is-invalid' }}">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <span style="font-weight: 600; color: var(--ed-navy);">
                                        <i class="bi {{ $route['icon'] }} me-1" style="color: var(--ed-action);"></i>{{ $route['label'] }}
                                    </span>
                                    <span class="ed-pill {{ $route['is_valid'] ? 'ed-pill-green' : 'ed-pill-red' }}">
                                        {{ $route['is_valid'] ? count($route['passengers']) . ' Peserta' : 'Email Kategori Belum Diatur' }}
                                    </span>
                                </div>
                                <div>
                                    <span style="color: var(--ed-text-muted);">To:</span>
                                    <span class="ed-mono" style="font-weight: 500;">{{ $route['email_to'] ?: 'Belum tersedia pada Master Vendor' }}</span>
                                    @if($route['pic_name'])
                                        <span style="color: var(--ed-text-muted);">(PIC: {{ $route['pic_name'] }})</span>
                                    @endif
                                </div>
                                @if(!empty($route['cc_emails']))
                                    <div style="color: var(--ed-text-muted); margin-top: 2px;">
                                        CC Kategori: <span class="ed-mono">{{ implode(', ', $route['cc_emails']) }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach

                        @if(!empty($hasMissingCategoryContact))
                            <div class="ed-alert-danger mt-2 mb-0">
                                <div>
                                    <i class="bi bi-exclamation-octagon me-1"></i>
                                    Pengiriman ditolak hingga kontak email kategori yang dibutuhkan dilengkapi pada <strong>Master Vendor &rarr; Kontak Pemesanan per Kategori Layanan</strong>.
                                </div>
                            </div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('travel.inquiries.store') }}">
                        @csrf
                        <input type="hidden" name="travel_request_id" value="{{ $travelRequest->id }}">
                        <input type="hidden" name="vendor_id" value="{{ $activeVendor->id }}">
                        @if(!empty($selectedCategory))
                            <input type="hidden" name="service_category" value="{{ $selectedCategory }}">
                        @endif

                        <div class="mb-3">
                            <label for="deadline_at" class="form-label">Batas Waktu Penawaran (Deadline)</label>
                            <input
                                type="datetime-local"
                                id="deadline_at"
                                name="deadline_at"
                                class="form-control ed-mono @error('deadline_at') is-invalid @enderror"
                                value="{{ old('deadline_at', now()->addHours(6)->format('Y-m-d\TH:i')) }}"
                            >
                            @error('deadline_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Vendor diharapkan mengirim penawaran harga sebelum batas waktu ini.</div>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="form-label">Catatan Khusus untuk Vendor</label>
                            <textarea
                                id="notes"
                                name="notes"
                                class="form-control @error('notes') is-invalid @enderror"
                                rows="3"
                                placeholder="Instruksi tambahan untuk vendor..."
                            >{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-grid gap-2">
                            <button
                                type="submit"
                                class="ed-btn ed-btn-primary w-100"
                                {{ (empty($ccRecipients) || !empty($hasMissingCategoryContact)) ? 'disabled' : '' }}
                            >
                                <i class="bi bi-send"></i>
                                <span>Kirim Inquiry Sekarang ({{ count($categoryRoutes ?? []) }} Email Kategori)</span>
                            </button>
                            <a href="{{ route('travel.requests.show', $travelRequest) }}" class="ed-btn ed-btn-quiet w-100">
                                Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
