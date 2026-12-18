@extends('layouts.app')

@section('title', 'Input Penawaran Harga Rekanan — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .quotation-create-shell {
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
        max-width: 1320px;
        -webkit-font-smoothing: antialiased;
    }

    .quotation-create-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .quotation-create-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .quotation-create-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    .quotation-create-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
        text-decoration: underline;
    }

    .quotation-create-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .quotation-create-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .quotation-create-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .quotation-create-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .quotation-create-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .quotation-create-shell .ed-count-chip {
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

    .quotation-create-shell .ed-btn {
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

    .quotation-create-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .quotation-create-shell .ed-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .quotation-create-shell .ed-btn-sm i { font-size: 13px; }

    .quotation-create-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .quotation-create-shell .ed-btn-primary:hover:not(:disabled) {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .quotation-create-shell .ed-btn-primary:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .quotation-create-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .quotation-create-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .quotation-create-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .quotation-create-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .quotation-create-shell .ed-btn-outline-red {
        background-color: var(--ed-surface);
        border-color: #FECACA;
        color: #B91C1C;
    }

    .quotation-create-shell .ed-btn-outline-red:hover {
        background-color: #FEF2F2;
        border-color: #FCA5A5;
        color: #991B1B;
    }

    .quotation-create-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .quotation-create-shell .ed-alert-danger {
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

    .quotation-create-shell .ed-alert-danger ul {
        margin: 0;
        padding-left: 18px;
    }

    /* Cards */
    .quotation-create-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 16px;
        overflow: hidden;
    }

    .quotation-create-shell .ed-card:last-child { margin-bottom: 0; }

    .quotation-create-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .quotation-create-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .quotation-create-shell .ed-card-subtitle {
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin: 3px 0 0;
        line-height: 1.45;
    }

    .quotation-create-shell .ed-card-body {
        padding: 18px 20px;
    }

    /* Pills */
    .quotation-create-shell .ed-pill {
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

    .quotation-create-shell .ed-pill-blue { background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE; }
    .quotation-create-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .quotation-create-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .quotation-create-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }

    /* Form Controls */
    .quotation-create-shell .form-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
    }

    .quotation-create-shell .form-label.required::after {
        content: ' *';
        color: #DC2626;
    }

    .quotation-create-shell .form-control,
    .quotation-create-shell .form-select {
        height: 36px;
        font-size: 13.5px;
        color: var(--ed-text-primary);
        background-color: var(--ed-surface);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        padding: 0 12px;
    }

    .quotation-create-shell .form-control-sm,
    .quotation-create-shell .form-select-sm {
        height: 34px;
        font-size: 13px;
        border-radius: 6px;
        padding: 0 10px;
    }

    .quotation-create-shell textarea.form-control {
        height: auto;
        padding: 10px 12px;
        line-height: 1.5;
    }

    .quotation-create-shell .form-control:focus,
    .quotation-create-shell .form-select:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    /* Dynamic Service Items */
    .quotation-create-shell .ed-service-item {
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        padding: 16px;
        margin-bottom: 14px;
    }

    .quotation-create-shell .ed-service-item:last-child { margin-bottom: 0; }

    .quotation-create-shell .ed-service-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        padding-bottom: 10px;
        margin-bottom: 12px;
        border-bottom: 1px solid var(--ed-border);
    }

    .quotation-create-shell .ed-service-title {
        font-size: 14px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
    }

    .quotation-create-shell .ed-service-subcard {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
        padding: 14px 16px;
    }

    .quotation-create-shell .ed-service-subcard.is-individual {
        border-left: 3px solid var(--ed-action);
    }

    .quotation-create-shell .ed-service-subcard.is-shared {
        border-left: 3px solid #64748B;
    }

    .quotation-create-shell .ed-route-info {
        padding: 8px 12px;
        margin-bottom: 12px;
        font-size: 12.5px;
        color: #1E40AF;
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        border-radius: 8px;
    }

    /* Right Summary Column */
    .quotation-create-shell .ed-total-amount {
        font-size: 26px;
        font-weight: 600;
        color: var(--ed-navy);
        line-height: 1.2;
        margin: 2px 0 4px;
    }

    .quotation-create-shell .ed-pax-summary-box {
        padding: 12px 14px;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
        margin-bottom: 14px;
        font-size: 12.5px;
    }

    .quotation-create-shell .ed-pax-summary-item {
        padding-bottom: 8px;
        margin-bottom: 8px;
        border-bottom: 1px solid var(--ed-border);
    }

    .quotation-create-shell .ed-pax-summary-item:last-child {
        padding-bottom: 0;
        margin-bottom: 0;
        border-bottom: 0;
    }

    .quotation-create-shell .ed-info-note {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 10px 12px;
        margin-bottom: 16px;
        font-size: 12.5px;
        color: #1E40AF;
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        border-radius: 8px;
        line-height: 1.45;
    }

    @media (max-width: 575.98px) {
        .quotation-create-shell .ed-card-header,
        .quotation-create-shell .ed-card-body {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
@php
    $passengers = $inquiry->category_passengers->isNotEmpty()
        ? $inquiry->category_passengers
        : ($inquiry->travelRequest->passengers ?? collect());

    $passengerOptions = $passengers->map(function ($p) {
        $idLabel = strtoupper($p->id_card_type ?? 'KTP') . ' ' . ($p->id_card_number ?: '-');
        $idNumber = $p->id_card_number ?: '-';
        $isHotelGuest = ($p->ticket_booking_plan ?? null) === 'hotel';
        if ($isHotelGuest) {
            $depRoute = 'Hotel: ' . ($p->destination ?: '-');
            $retRoute = '-';
            $plan = 'one_way';
            $planLabel = 'Hotel';
            $depDisplay = $p->departure_date ? $p->departure_date->format('d/m/Y') : '-';
            $retDisplay = $p->return_date ? $p->return_date->format('d/m/Y') : '-';
        } else {
            $hasRoute = !empty($p->origin) && !empty($p->destination);
            $depRoute = $hasRoute ? "{$p->origin} → {$p->destination}" : 'Belum tersedia';
            $retRoute = $hasRoute ? "{$p->destination} → {$p->origin}" : 'Belum tersedia';
            $plan = ($p->ticket_booking_plan ?? 'pp') === 'one_way' ? 'one_way' : 'pp';
            $planLabel = $plan === 'one_way' ? 'One Way' : 'PP';
            $depDisplay = $p->departure_date
                ? $p->departure_date->format('d/m/Y') . ($p->departure_time_window ? " ({$p->departure_time_window})" : '')
                : 'Belum tersedia';
            $retDisplay = $plan === 'one_way'
                ? '-'
                : ($p->return_date
                    ? $p->return_date->format('d/m/Y') . ($p->return_time_window ? " ({$p->return_time_window})" : '')
                    : 'Belum tersedia');
        }

        return [
            'id' => $p->id,
            'name' => $p->passenger_name,
            'id_label' => $idLabel,
            'id_number' => $idNumber,
            'plan_code' => $plan,
            'plan' => $planLabel,
            'dep_route' => $depRoute,
            'ret_route' => $retRoute,
            'dep_date' => $p->departure_date ? $p->departure_date->format('Y-m-d') : '',
            'ret_date' => ($plan !== 'one_way' && $p->return_date) ? $p->return_date->format('Y-m-d') : '',
            'dep_display' => $depDisplay,
            'ret_display' => $retDisplay,
        ];
    })->values();

    $passengerSegmentOptions = collect();
    foreach ($passengerOptions as $po) {
        $passengerSegmentOptions->push([
            'key' => "{$po['id']}:departure",
            'passenger_id' => $po['id'],
            'segment' => 'departure',
            'name' => $po['name'],
            'id_number' => $po['id_number'],
            'route' => $po['dep_route'],
            'date_iso' => $po['dep_date'],
            'date_display' => $po['dep_display'],
            'dropdown_label' => "{$po['name']} — ({$po['id_number']}) — {$po['dep_route']}",
        ]);

        if ($po['plan_code'] === 'pp') {
            $passengerSegmentOptions->push([
                'key' => "{$po['id']}:return",
                'passenger_id' => $po['id'],
                'segment' => 'return',
                'name' => $po['name'],
                'id_number' => $po['id_number'],
                'route' => $po['ret_route'],
                'date_iso' => $po['ret_date'],
                'date_display' => $po['ret_display'],
                'dropdown_label' => "{$po['name']} — ({$po['id_number']}) — {$po['ret_route']}",
            ]);
        }
    }
    $passengerSegmentOptions = $passengerSegmentOptions->values();
@endphp

<div class="container-fluid px-3 px-md-4 py-4 quotation-create-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Travel Management</span>
        <span>/</span>
        <a href="{{ route('travel.inquiries.show', $inquiry) }}">{{ $inquiry->inquiry_number }}</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Input Penawaran</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Input Penawaran Rekanan (Quotation)</h1>
                <span class="ed-pill ed-pill-blue">
                    <i class="bi {{ $inquiry->category_icon }}"></i>
                    <span>{{ $inquiry->category_label }}</span>
                </span>
            </div>
            <p class="ed-page-subtitle">
                Input penawaran harga yang diterima dari rekanan vendor
                <strong>{{ $inquiry->vendor->name }}</strong> via email untuk inquiry
                <span class="ed-mono">{{ $inquiry->inquiry_number }}</span>.
            </p>
        </div>

        <a href="{{ route('travel.inquiries.show', $inquiry) }}" class="ed-btn ed-btn-quiet">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Detail Inquiry</span>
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

    <form method="POST" action="{{ route('travel.quotations.store', $inquiry) }}" id="quotationForm">
        @csrf

        <template id="paxSegmentOptionsTemplate">
            <option value="">-- Pilih Penumpang &amp; Rute Perjalanan --</option>
            @foreach($passengerSegmentOptions as $segOpt)
                <option value="{{ $segOpt['key'] }}"
                        data-passenger-id="{{ $segOpt['passenger_id'] }}"
                        data-segment="{{ $segOpt['segment'] }}"
                        data-route="{{ $segOpt['route'] }}"
                        data-date-iso="{{ $segOpt['date_iso'] }}"
                        data-date-display="{{ $segOpt['date_display'] }}">
                    {{ $segOpt['dropdown_label'] }}
                </option>
            @endforeach
        </template>

        <div class="row g-4">
            <div class="col-lg-8">
                {{-- 1. Data Paket Alternatif Penawaran --}}
                <div class="ed-card">
                    <div class="ed-card-header">
                        <h2 class="ed-card-title">1. Data Paket Alternatif Penawaran</h2>
                    </div>

                    <div class="ed-card-body">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="package_name" class="form-label required">Nama Paket / Opsi</label>
                                <input
                                    type="text"
                                    id="package_name"
                                    name="package_name"
                                    class="form-control @error('package_name') is-invalid @enderror"
                                    placeholder="Contoh: Opsi A - Garuda (Pergi) + Lion Air (Pulang)"
                                    value="{{ old('package_name') }}"
                                    required
                                >
                                @error('package_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-5">
                                <label for="valid_until" class="form-label required">Masa Berlaku Penawaran (Valid Until)</label>
                                <input
                                    type="datetime-local"
                                    id="valid_until"
                                    name="valid_until"
                                    class="form-control ed-mono @error('valid_until') is-invalid @enderror"
                                    value="{{ old('valid_until', now()->addHours(12)->format('Y-m-d\TH:i')) }}"
                                    required
                                >
                                @error('valid_until')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="vendor_notes" class="form-label">Catatan Tambahan dari Vendor</label>
                                <textarea
                                    id="vendor_notes"
                                    name="vendor_notes"
                                    class="form-control @error('vendor_notes') is-invalid @enderror"
                                    rows="2"
                                    placeholder="Ketentuan refund, batas waktu issued tiket, bagasi termasuk..."
                                >{{ old('vendor_notes') }}</textarea>
                                @error('vendor_notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Rincian Layanan & Tarif --}}
                <div class="ed-card">
                    <div class="ed-card-header">
                        <div>
                            <h2 class="ed-card-title">2. Rincian Layanan &amp; Tarif (Services)</h2>
                            <p class="ed-card-subtitle">
                                Satu baris layanan individual mewakili satu penumpang dan satu rute segmen perjalanan.
                                Untuk penumpang <strong>PP</strong>, tambahkan baris layanan terpisah untuk rute berangkat dan rute pulang.
                            </p>
                        </div>

                        <button type="button" class="ed-btn ed-btn-sm ed-btn-outline-blue" id="addServiceBtn">
                            <i class="bi bi-plus-lg"></i>
                            <span>Tambah Layanan</span>
                        </button>
                    </div>

                    <div class="ed-card-body" id="serviceList">
                        {{-- Service items rendered dynamically --}}
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="ed-card sticky-top" style="top: 20px;">
                    <div class="ed-card-header">
                        <h2 class="ed-card-title">Ringkasan Penawaran</h2>
                    </div>

                    <div class="ed-card-body">
                        <div class="mb-3">
                            <div style="font-size: 12px; font-weight: 500; color: var(--ed-text-muted);">
                                Total Estimasi Biaya Paket
                            </div>
                            <div class="ed-total-amount ed-mono" id="totalEstimatedCost">Rp 0</div>
                            <div style="font-size: 12px; color: var(--ed-text-muted); line-height: 1.4;">
                                Total mencakup seluruh baris tiket individual dan layanan bersama (dihitung satu kali).
                            </div>
                        </div>

                        <div class="ed-pax-summary-box">
                            <div style="font-weight: 600; color: var(--ed-navy); margin-bottom: 8px;">
                                Daftar Penumpang ({{ $passengerOptions->count() }})
                            </div>

                            @if($passengerOptions->isNotEmpty())
                                @foreach($passengerOptions as $po)
                                    <div class="ed-pax-summary-item">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <span style="font-weight: 500; color: var(--ed-text-primary);">{{ $po['name'] }}</span>
                                            <span class="ed-pill {{ $po['plan_code'] === 'one_way' ? 'ed-pill-amber' : 'ed-pill-blue' }}" style="font-size: 11px; padding: 3px 8px;">
                                                {{ $po['plan'] }}
                                            </span>
                                        </div>
                                        <div class="ed-mono" style="font-size: 11.5px; color: var(--ed-text-muted);">{{ $po['id_label'] }}</div>
                                        <div style="font-size: 11.5px; color: var(--ed-text-secondary);">
                                            Berangkat: {{ $po['dep_route'] }} ({{ $po['dep_display'] }})
                                        </div>
                                        @if($po['plan_code'] === 'pp')
                                            <div style="font-size: 11.5px; color: var(--ed-text-secondary);">
                                                Pulang: {{ $po['ret_route'] }} ({{ $po['ret_display'] }})
                                            </div>
                                        @endif
                                        <div class="pax-running-subtotal ed-mono mt-1" data-passenger-id="{{ $po['id'] }}" style="font-size: 11.5px; font-weight: 600; color: var(--ed-action); display: none;">
                                            Subtotal Tiket: <span class="pax-running-amount">Rp 0</span>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <span style="color: #B91C1C;">Belum ada data penumpang pada Travel Request ini.</span>
                            @endif
                        </div>

                        <div class="ed-info-note">
                            <i class="bi bi-info-circle" style="flex-shrink: 0; margin-top: 2px;"></i>
                            <div>
                                Setelah disimpan, paket penawaran ini dapat dibandingkan dan dipilih di halaman <strong>Evaluasi Penawaran</strong>.
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="ed-btn ed-btn-primary w-100" {{ $passengerOptions->isEmpty() ? 'disabled' : '' }}>
                                <i class="bi bi-save"></i>
                                <span>Simpan Paket Penawaran</span>
                            </button>
                            <a href="{{ route('travel.inquiries.show', $inquiry) }}" class="ed-btn ed-btn-quiet w-100">
                                Batal
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const PASSENGERS = @json($passengerOptions);
    const SEGMENT_OPTIONS = @json($passengerSegmentOptions);
    const INDIVIDUAL_TYPES = ['flight', 'train', 'bus', 'ferry'];
    const OLD_SERVICES = @json(array_values(old('services', [])));
    @php
        $defaultServiceType = match ($inquiry->service_category) {
            'hotel' => 'hotel',
            'ground_transport' => 'train',
            'other' => 'other',
            default => 'flight',
        };
    @endphp
    const DEFAULT_SERVICE_TYPE = @json($defaultServiceType);

    let serviceCounter = 0;
    const container = document.getElementById('serviceList');
    const addBtn = document.getElementById('addServiceBtn');
    const totalDisplay = document.getElementById('totalEstimatedCost');
    const form = document.getElementById('quotationForm');

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function findPassengerById(id) {
        const numId = parseInt(id, 10);
        return PASSENGERS.find(p => p.id === numId) || null;
    }

    function findSegmentOptionByKey(key) {
        return SEGMENT_OPTIONS.find(opt => opt.key === String(key)) || null;
    }

    function calculateTotal() {
        let total = 0;
        const perPassengerTotals = {};

        container.querySelectorAll('.service-item').forEach(item => {
            const type = item.querySelector('.service-type-select').value;
            const isIndividual = INDIVIDUAL_TYPES.includes(type);
            if (isIndividual) {
                const costInput = item.querySelector('.ind-cost');
                const cost = (costInput && !costInput.disabled) ? (parseFloat(costInput.value) || 0) : 0;
                total += cost;

                const paxHidden = item.querySelector('.ind-pax-id-hidden');
                const paxId = paxHidden && !paxHidden.disabled ? parseInt(paxHidden.value, 10) : NaN;
                if (!isNaN(paxId)) {
                    perPassengerTotals[paxId] = (perPassengerTotals[paxId] || 0) + cost;
                }
            } else {
                const sharedInput = item.querySelector('.shared-cost');
                total += (sharedInput && !sharedInput.disabled) ? (parseFloat(sharedInput.value) || 0) : 0;
            }
        });

        totalDisplay.innerText = 'Rp ' + total.toLocaleString('id-ID');

        document.querySelectorAll('.pax-running-subtotal').forEach(el => {
            const paxId = parseInt(el.getAttribute('data-passenger-id'), 10);
            if (Object.prototype.hasOwnProperty.call(perPassengerTotals, paxId)) {
                el.style.display = 'block';
                el.querySelector('.pax-running-amount').innerText = 'Rp ' + perPassengerTotals[paxId].toLocaleString('id-ID');
            } else {
                el.style.display = 'none';
            }
        });
    }

    function renumberServices() {
        const items = container.querySelectorAll('.service-item');
        items.forEach((item, idx) => {
            item.querySelector('.service-title').innerText = `Layanan #${idx + 1}`;
            const removeBtn = item.querySelector('.remove-service-btn');
            if (removeBtn) {
                removeBtn.style.display = items.length > 1 ? 'inline-flex' : 'none';
            }
        });
    }

    function syncIndividualSelection(item) {
        const typeSelect = item.querySelector('.service-type-select');
        if (!INDIVIDUAL_TYPES.includes(typeSelect.value)) {
            return;
        }

        const segSelect = item.querySelector('.pax-segment-select');
        const selectedKey = segSelect ? segSelect.value : '';
        const opt = findSegmentOptionByKey(selectedKey);

        const paxHidden = item.querySelector('.ind-pax-id-hidden');
        const segHidden = item.querySelector('.ind-trip-segment-hidden');
        const dateHidden = item.querySelector('.ind-service-date-hidden');
        const infoBox = item.querySelector('.ind-route-date-info');

        if (!opt) {
            if (paxHidden) paxHidden.value = '';
            if (segHidden) segHidden.value = '';
            if (dateHidden) dateHidden.value = '';
            if (infoBox) {
                infoBox.innerHTML = '<span style="color: var(--ed-text-muted); font-style: italic;">Pilih penumpang pada dropdown di atas untuk melihat rute dan tanggal perjalanan.</span>';
            }
        } else {
            if (paxHidden) paxHidden.value = opt.passenger_id;
            if (segHidden) segHidden.value = opt.segment;
            if (dateHidden) dateHidden.value = opt.date_iso || '';
            if (infoBox) {
                infoBox.innerHTML = `<i class="bi bi-signpost-split me-1"></i> <strong>Rute:</strong> ${escapeHtml(opt.route)} &bull; <strong>Tanggal:</strong> <span class="ed-mono">${escapeHtml(opt.date_display)}</span>`;
            }
        }

        calculateTotal();
    }

    function updateSharedSummary(item) {
        const checkedBoxes = Array.from(item.querySelectorAll('.pax-multi-checkbox:checked'));
        const summarySpan = item.querySelector('.pax-multi-summary');
        if (!summarySpan) return;

        if (checkedBoxes.length === 0) {
            summarySpan.textContent = '-- Pilih Penumpang (1 atau lebih) --';
            summarySpan.classList.add('text-muted');
        } else {
            const names = checkedBoxes.map(cb => {
                const pax = findPassengerById(cb.value);
                return pax ? pax.name : '';
            }).filter(Boolean);
            summarySpan.textContent = checkedBoxes.length === PASSENGERS.length && PASSENGERS.length > 1
                ? `Semua Penumpang (${checkedBoxes.length} orang): ${names.join(', ')}`
                : `${checkedBoxes.length} Penumpang: ${names.join(', ')}`;
            summarySpan.classList.remove('text-muted');
        }
    }

    function setContainerInputsDisabled(el, disabled) {
        if (!el) return;
        el.querySelectorAll('input, select, textarea').forEach(inp => {
            inp.disabled = disabled;
            if (disabled) {
                inp.required = false;
            }
        });
    }

    function syncServiceMode(item) {
        const typeSelect = item.querySelector('.service-type-select');
        const type = typeSelect.value;
        const isIndividual = INDIVIDUAL_TYPES.includes(type);
        const isHotel = type === 'hotel';

        const indWrapper = item.querySelector('.individual-service-wrapper');
        const sharedWrapper = item.querySelector('.shared-service-wrapper');
        const paxModeBadge = item.querySelector('.pax-mode-badge');

        if (isIndividual) {
            indWrapper.classList.remove('d-none');
            sharedWrapper.classList.add('d-none');
            setContainerInputsDisabled(sharedWrapper, true);
            setContainerInputsDisabled(indWrapper, false);

            indWrapper.querySelector('.pax-segment-select').required = true;
            indWrapper.querySelector('.ind-service-name').required = true;
            indWrapper.querySelector('.ind-cost').required = true;

            paxModeBadge.textContent = 'Tiket Individual (1 Penumpang / Segmen)';
            paxModeBadge.className = 'ed-pill ed-pill-blue pax-mode-badge';

            syncIndividualSelection(item);
        } else {
            indWrapper.classList.add('d-none');
            sharedWrapper.classList.remove('d-none');
            setContainerInputsDisabled(indWrapper, true);
            setContainerInputsDisabled(sharedWrapper, false);

            sharedWrapper.querySelector('.shared-service-name').required = true;
            sharedWrapper.querySelector('.shared-cost').required = true;

            paxModeBadge.textContent = 'Layanan Bersama (1 atau Beberapa Penumpang)';
            paxModeBadge.className = 'ed-pill ed-pill-green pax-mode-badge';

            const hotelSched = sharedWrapper.querySelector('.schedule-hotel-fields');
            const transSched = sharedWrapper.querySelector('.schedule-transport-fields');

            if (isHotel) {
                hotelSched.classList.remove('d-none');
                transSched.classList.add('d-none');
                setContainerInputsDisabled(transSched, true);
                setContainerInputsDisabled(hotelSched, false);
                hotelSched.querySelector('.hotel-checkin-input').required = true;
                hotelSched.querySelector('.hotel-checkout-input').required = true;
                sharedWrapper.querySelector('.shared-service-name').placeholder = 'Contoh: Hotel Santika Premiere';
            } else {
                hotelSched.classList.add('d-none');
                transSched.classList.remove('d-none');
                setContainerInputsDisabled(hotelSched, true);
                setContainerInputsDisabled(transSched, false);
                transSched.querySelector('.transport-date-input').required = true;
                sharedWrapper.querySelector('.shared-service-name').placeholder = type === 'car_rental'
                    ? 'Contoh: Rental Mobil Innova + Driver'
                    : 'Masukkan nama layanan bersama...';
            }
        }

        calculateTotal();
    }

    function resolveInitialSegmentKey(data, isFreshDefault) {
        if (data && data.passenger_segment && findSegmentOptionByKey(data.passenger_segment)) {
            return String(data.passenger_segment);
        }

        if (data && Array.isArray(data.passenger_ids) && data.passenger_ids.length === 1 && data.passenger_ids[0]) {
            const seg = data.trip_segment === 'return' ? 'return' : 'departure';
            const candidate = `${parseInt(data.passenger_ids[0], 10)}:${seg}`;
            if (findSegmentOptionByKey(candidate)) {
                return candidate;
            }
        }

        if (isFreshDefault && SEGMENT_OPTIONS.length === 1) {
            return SEGMENT_OPTIONS[0].key;
        }

        return '';
    }

    function buildServiceItem(initialData = null, isFreshDefault = false) {
        const idx = serviceCounter++;
        const data = initialData || {};
        const serviceType = data.service_type || DEFAULT_SERVICE_TYPE;

        const selectedSegmentKey = resolveInitialSegmentKey(data, isFreshDefault);
        const segmentOptionsHtml = [
            '<option value="">-- Pilih Penumpang &amp; Rute Perjalanan --</option>',
            ...SEGMENT_OPTIONS.map(opt => {
                const isSel = selectedSegmentKey === opt.key ? 'selected' : '';
                return `<option value="${escapeHtml(opt.key)}" data-passenger-id="${opt.passenger_id}" data-segment="${escapeHtml(opt.segment)}" ${isSel}>${escapeHtml(opt.dropdown_label)}</option>`;
            })
        ].join('');

        const selectedPaxIds = Array.isArray(data.passenger_ids)
            ? data.passenger_ids.map(v => parseInt(v, 10)).filter(v => !isNaN(v))
            : (PASSENGERS.length === 1 ? [PASSENGERS[0].id] : []);

        const multiCheckboxesHtml = PASSENGERS.map(p => {
            const isChecked = selectedPaxIds.includes(p.id) ? 'checked' : '';
            const cbId = `svc_${idx}_pax_${p.id}`;
            return `
                <div class="form-check py-1 px-2 border-bottom border-light">
                    <input class="form-check-input pax-multi-checkbox ms-0 me-2" type="checkbox" name="services[${idx}][passenger_ids][]" value="${p.id}" id="${cbId}" ${isChecked}>
                    <label class="form-check-label small w-100" for="${cbId}" style="cursor:pointer;">
                        <div class="fw-medium text-dark">${escapeHtml(p.name)} <span class="ed-pill ed-pill-slate" style="font-size:11px; padding:2px 6px;">${escapeHtml(p.plan)}</span></div>
                        <div class="text-muted" style="font-size:11px;">${escapeHtml(p.id_label)} &bull; ${escapeHtml(p.dep_route)}</div>
                    </label>
                </div>
            `;
        }).join('');

        const wrapper = document.createElement('div');
        wrapper.className = 'service-item ed-service-item';
        wrapper.setAttribute('data-service-index', idx);
        wrapper.innerHTML = `
            <div class="ed-service-head">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h3 class="ed-service-title service-title">Layanan #</h3>
                    <span class="ed-pill ed-pill-blue pax-mode-badge">Tiket Individual (1 Penumpang / Segmen)</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="ed-btn ed-btn-sm ed-btn-quiet duplicate-service-btn" title="Duplikat baris layanan ini">
                        <i class="bi bi-copy"></i>
                        <span>Duplikat</span>
                    </button>
                    <button type="button" class="ed-btn ed-btn-sm ed-btn-outline-red remove-service-btn">
                        <i class="bi bi-trash"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-md-5">
                    <label class="form-label required">Jenis Layanan</label>
                    <select name="services[${idx}][service_type]" class="form-select form-select-sm service-type-select" required>
                        <optgroup label="Tiket Individual (1 Penumpang / Segmen)">
                            <option value="flight" ${serviceType === 'flight' ? 'selected' : ''}>Tiket Pesawat (Flight)</option>
                            <option value="train" ${serviceType === 'train' ? 'selected' : ''}>Kereta Api (Train)</option>
                            <option value="bus" ${serviceType === 'bus' ? 'selected' : ''}>Bus Travel (Bus)</option>
                            <option value="ferry" ${serviceType === 'ferry' ? 'selected' : ''}>Kapal Laut (Ferry)</option>
                        </optgroup>
                        <optgroup label="Layanan Bersama (Multi-Penumpang)">
                            <option value="hotel" ${serviceType === 'hotel' ? 'selected' : ''}>Hotel / Penginapan</option>
                            <option value="car_rental" ${serviceType === 'car_rental' ? 'selected' : ''}>Rental Mobil / Transport</option>
                            <option value="other" ${serviceType === 'other' ? 'selected' : ''}>Transportasi / Lainnya</option>
                        </optgroup>
                    </select>
                </div>
            </div>

            <!-- INDIVIDUAL TICKET WRAPPER (1 Baris = 1 Penumpang + 1 Segmen Perjalanan) -->
            <div class="individual-service-wrapper ed-service-subcard is-individual">
                <input type="hidden" name="services[${idx}][passenger_ids][]" class="ind-pax-id-hidden" value="">
                <input type="hidden" name="services[${idx}][trip_segment]" class="ind-trip-segment-hidden" value="">
                <input type="hidden" name="services[${idx}][service_date]" class="ind-service-date-hidden" value="${escapeHtml(data.service_date || '')}">

                <div class="mb-2">
                    <label class="form-label required">Penumpang</label>
                    <select name="services[${idx}][passenger_segment]" class="form-select form-select-sm pax-segment-select">
                        ${segmentOptionsHtml}
                    </select>
                </div>

                <div class="ind-route-date-info ed-route-info"></div>

                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label required">Maskapai / Operator</label>
                        <input type="text" name="services[${idx}][service_name]" class="form-control form-control-sm ind-service-name" value="${escapeHtml(data.service_name || '')}" placeholder="Contoh: Garuda Indonesia / Lion Air">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nomor Penerbangan (Opsional)</label>
                        <input type="text" name="services[${idx}][flight_number]" class="form-control form-control-sm ind-flight-number ed-mono" value="${escapeHtml(data.flight_number || '')}" placeholder="Contoh: GA-582 / JT-610">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jam Layanan</label>
                        <input type="text" name="services[${idx}][service_time]" class="form-control form-control-sm ind-service-time" value="${escapeHtml(data.service_time || '')}" placeholder="Contoh: 10:00 WIB">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Detail Layanan</label>
                        <input type="text" name="services[${idx}][service_details]" class="form-control form-control-sm ind-service-details" value="${escapeHtml(data.service_details || '')}" placeholder="Contoh: Ekonomi, Bagasi 20kg">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required">Biaya (Rp)</label>
                        <input type="number" step="0.01" min="0" name="services[${idx}][estimated_cost]" class="form-control form-control-sm service-cost ind-cost ed-mono" value="${escapeHtml(data.estimated_cost ?? '')}" placeholder="0">
                    </div>
                </div>
            </div>

            <!-- SHARED SERVICE WRAPPER (Hotel / Car Rental / Other) -->
            <div class="shared-service-wrapper ed-service-subcard is-shared d-none">
                <div class="row g-2">
                    <div class="col-md-8">
                        <label class="form-label required">Nama Layanan Bersama / Hotel / Transport</label>
                        <input type="text" name="services[${idx}][service_name]" class="form-control form-control-sm shared-service-name" value="${escapeHtml(data.service_name || '')}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required">Biaya Layanan (Rp)</label>
                        <input type="number" step="0.01" min="0" name="services[${idx}][estimated_cost]" class="form-control form-control-sm service-cost shared-cost ed-mono" value="${escapeHtml(data.estimated_cost ?? '')}" placeholder="0">
                    </div>

                    <div class="col-12 mt-2">
                        <label class="form-label required">Penumpang yang Menggunakan (1 atau Beberapa)</label>
                        <div class="dropdown w-100">
                            <button class="form-select form-select-sm text-start bg-white d-flex justify-content-between align-items-center" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                <span class="pax-multi-summary text-truncate text-muted">-- Pilih Penumpang (1 atau lebih) --</span>
                            </button>
                            <div class="dropdown-menu w-100 p-2 shadow-sm" style="max-height: 240px; overflow-y: auto;">
                                <div class="d-flex justify-content-between align-items-center pb-1 mb-1 border-bottom">
                                    <span class="small fw-semibold text-muted">Penumpang Travel Request</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none select-all-pax-btn">Pilih Semua</button>
                                </div>
                                ${multiCheckboxesHtml}
                            </div>
                        </div>
                    </div>

                    <div class="col-12 mt-2">
                        <!-- Hotel Schedule -->
                        <div class="schedule-hotel-fields row g-2 d-none">
                            <div class="col-md-3">
                                <label class="form-label required">Tanggal Check-In</label>
                                <input type="date" name="services[${idx}][service_date]" class="form-control form-control-sm hotel-checkin-input ed-mono" value="${escapeHtml(data.service_date || '')}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label required">Tanggal Check-Out</label>
                                <input type="date" name="services[${idx}][service_end_date]" class="form-control form-control-sm hotel-checkout-input ed-mono" value="${escapeHtml(data.service_end_date || '')}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Detail / Rincian Kamar</label>
                                <input type="text" name="services[${idx}][service_details]" class="form-control form-control-sm shared-details-hotel" value="${escapeHtml(data.service_details || '')}" placeholder="Contoh: 1 Kamar Twin Bed termasuk sarapan">
                            </div>
                        </div>

                        <!-- Transport / Other Schedule -->
                        <div class="schedule-transport-fields row g-2 d-none">
                            <div class="col-md-3">
                                <label class="form-label required">Tanggal Penggunaan</label>
                                <input type="date" name="services[${idx}][service_date]" class="form-control form-control-sm transport-date-input ed-mono" value="${escapeHtml(data.service_date || '')}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Selesai (Opsional)</label>
                                <input type="date" name="services[${idx}][service_end_date]" class="form-control form-control-sm transport-end-date-input ed-mono" value="${escapeHtml(data.service_end_date || '')}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Waktu Penggunaan</label>
                                <input type="text" name="services[${idx}][service_time]" class="form-control form-control-sm transport-time-input" value="${escapeHtml(data.service_time || '')}" placeholder="Contoh: 08:00 WIB">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Detail Layanan</label>
                                <input type="text" name="services[${idx}][service_details]" class="form-control form-control-sm shared-details-transport" value="${escapeHtml(data.service_details || '')}" placeholder="Rute / driver / catatan...">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        container.appendChild(wrapper);
        syncServiceMode(wrapper);
        updateSharedSummary(wrapper);
        renumberServices();
        calculateTotal();
        return wrapper;
    }

    container.addEventListener('input', function (e) {
        if (e.target.classList.contains('service-cost')) {
            calculateTotal();
        }
    });

    container.addEventListener('change', function (e) {
        const item = e.target.closest('.service-item');
        if (!item) return;

        if (e.target.classList.contains('service-type-select')) {
            syncServiceMode(item);
        } else if (e.target.classList.contains('pax-segment-select')) {
            syncIndividualSelection(item);
        } else if (e.target.classList.contains('pax-multi-checkbox')) {
            updateSharedSummary(item);
        }
    });

    container.addEventListener('click', function (e) {
        const selectAllBtn = e.target.closest('.select-all-pax-btn');
        if (selectAllBtn) {
            const item = selectAllBtn.closest('.service-item');
            const checkboxes = item.querySelectorAll('.pax-multi-checkbox');
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            checkboxes.forEach(cb => cb.checked = !allChecked);
            updateSharedSummary(item);
            return;
        }

        const dupBtn = e.target.closest('.duplicate-service-btn');
        if (dupBtn) {
            const item = dupBtn.closest('.service-item');
            const type = item.querySelector('.service-type-select').value;
            const isIndividual = INDIVIDUAL_TYPES.includes(type);

            if (isIndividual) {
                buildServiceItem({
                    service_type: type,
                    service_name: item.querySelector('.ind-service-name').value,
                    flight_number: item.querySelector('.ind-flight-number').value,
                    service_time: item.querySelector('.ind-service-time').value,
                    service_details: item.querySelector('.ind-service-details').value,
                    estimated_cost: item.querySelector('.ind-cost').value,
                    passenger_segment: '',
                    passenger_ids: [],
                });
            } else {
                const activeDate = item.querySelector('.schedule-hotel-fields:not(.d-none) .hotel-checkin-input')?.value
                    || item.querySelector('.schedule-transport-fields:not(.d-none) .transport-date-input')?.value || '';
                const activeEndDate = item.querySelector('.schedule-hotel-fields:not(.d-none) .hotel-checkout-input')?.value
                    || item.querySelector('.schedule-transport-fields:not(.d-none) .transport-end-date-input')?.value || '';
                const activeDetails = item.querySelector('.schedule-hotel-fields:not(.d-none) .shared-details-hotel')?.value
                    || item.querySelector('.schedule-transport-fields:not(.d-none) .shared-details-transport')?.value || '';
                const activeTime = item.querySelector('.transport-time-input')?.value || '';

                buildServiceItem({
                    service_type: type,
                    service_name: item.querySelector('.shared-service-name').value,
                    estimated_cost: item.querySelector('.shared-cost').value,
                    service_date: activeDate,
                    service_end_date: activeEndDate,
                    service_time: activeTime,
                    service_details: activeDetails,
                    passenger_ids: [],
                });
            }
            return;
        }

        const removeBtn = e.target.closest('.remove-service-btn');
        if (removeBtn) {
            const items = container.querySelectorAll('.service-item');
            if (items.length <= 1) return;
            removeBtn.closest('.service-item').remove();
            renumberServices();
            calculateTotal();
        }
    });

    addBtn.addEventListener('click', function () {
        buildServiceItem();
    });

    form.addEventListener('submit', function (e) {
        const items = container.querySelectorAll('.service-item');
        for (const item of items) {
            const type = item.querySelector('.service-type-select').value;
            if (!INDIVIDUAL_TYPES.includes(type)) {
                const checkedCount = item.querySelectorAll('.pax-multi-checkbox:checked').length;
                if (checkedCount === 0) {
                    e.preventDefault();
                    const title = item.querySelector('.service-title').innerText;
                    alert(`Silakan pilih minimal 1 penumpang pada ${title}.`);
                    const dropdownBtn = item.querySelector('.shared-service-wrapper button[data-bs-toggle="dropdown"]');
                    if (dropdownBtn) dropdownBtn.click();
                    return;
                }
            }
        }
    });

    // Restore old input 1-to-1 per service row
    if (Array.isArray(OLD_SERVICES) && OLD_SERVICES.length > 0) {
        OLD_SERVICES.forEach(cur => {
            buildServiceItem(cur);
        });
    } else {
        buildServiceItem(null, true);
    }
});
</script>
@endsection
