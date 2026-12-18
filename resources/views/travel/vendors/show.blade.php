@extends('layouts.app')

@section('title', 'Detail Vendor - ' . $vendor->name . ' - EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .vendor-detail-shell {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
    }

    .vendor-detail-shell .vd-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Page Header */
    .vendor-detail-shell .vd-topbar {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 12px;
        font-size: 12.5px;
        color: #64748b;
    }

    .vendor-detail-shell .vd-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .vendor-detail-shell .vd-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .vendor-detail-shell .vd-page-title {
        font-size: 21px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.3;
        color: #0f172a;
        margin: 0;
    }

    .vendor-detail-shell .vd-page-meta {
        font-size: 13px;
        color: #64748b;
        margin: 4px 0 0 0;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .vendor-detail-shell .vd-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Buttons — Aligned with EIMS Standard */
    .vendor-detail-shell .vd-btn {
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

    .vendor-detail-shell .vd-btn-sm {
        height: 32px;
        padding: 0 12px;
        font-size: 12.5px;
    }

    .vendor-detail-shell .vd-btn-primary {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .vendor-detail-shell .vd-btn-primary:hover {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    .vendor-detail-shell .vd-btn-primary:active {
        background-color: #1e40af;
        border-color: #1e40af;
        color: #ffffff;
    }

    .vendor-detail-shell .vd-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .vendor-detail-shell .vd-btn-quiet {
        background-color: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }

    .vendor-detail-shell .vd-btn-quiet:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .vendor-detail-shell .vd-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    .vendor-detail-shell .vd-btn-outline-blue {
        background-color: #ffffff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .vendor-detail-shell .vd-btn-outline-blue:hover {
        background-color: #eff6ff;
        border-color: #93c5fd;
        color: #1e40af;
    }

    .vendor-detail-shell .vd-btn-success {
        background-color: #16a34a;
        border-color: #16a34a;
        color: #ffffff;
    }

    .vendor-detail-shell .vd-btn-success:hover {
        background-color: #15803d;
        border-color: #15803d;
        color: #ffffff;
    }

    .vendor-detail-shell .vd-btn-danger-ghost {
        background-color: #ffffff;
        border-color: #fecaca;
        color: #b91c1c;
    }

    .vendor-detail-shell .vd-btn-danger-ghost:hover {
        background-color: #fef2f2;
        border-color: #fca5a5;
        color: #991b1b;
    }

    /* Pills & Chips */
    .vendor-detail-shell .vd-pill {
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

    .vendor-detail-shell .vd-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .vendor-detail-shell .vd-pill-green { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .vendor-detail-shell .vd-pill-green .vd-dot { background: #16a34a; }
    .vendor-detail-shell .vd-pill-blue { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .vendor-detail-shell .vd-pill-blue .vd-dot { background: #2563eb; }
    .vendor-detail-shell .vd-pill-sky { background: #f0f9ff; color: #0369a1; border-color: #bae6fd; }
    .vendor-detail-shell .vd-pill-sky .vd-dot { background: #0284c7; }
    .vendor-detail-shell .vd-pill-amber { background: #fffbeb; color: #b45309; border-color: #fde68a; }
    .vendor-detail-shell .vd-pill-amber .vd-dot { background: #d97706; }
    .vendor-detail-shell .vd-pill-slate { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
    .vendor-detail-shell .vd-pill-slate .vd-dot { background: #64748b; }

    .vendor-detail-shell .vd-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 2px 8px;
        white-space: nowrap;
    }

    /* Cards */
    .vendor-detail-shell .vd-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .vendor-detail-shell .vd-card-h100 {
        height: 100%;
        margin-bottom: 0;
    }

    .vendor-detail-shell .vd-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .vendor-detail-shell .vd-card-title {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
        line-height: 1.4;
    }

    .vendor-detail-shell .vd-card-desc {
        font-size: 12.5px;
        color: #64748b;
        margin: 2px 0 0 0;
        line-height: 1.45;
    }

    .vendor-detail-shell .vd-card-body {
        padding: 18px 20px;
    }

    /* Key-Value Grid (Zero mobile overflow) */
    .vendor-detail-shell .vd-kv-label {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 3px;
    }

    .vendor-detail-shell .vd-kv-value {
        font-size: 13.5px;
        font-weight: 500;
        color: #0f172a;
        line-height: 1.45;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    /* Neutral Callout Notes */
    .vendor-detail-shell .vd-info-note {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px 14px;
        font-size: 13px;
        color: #334155;
        line-height: 1.55;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        overflow-wrap: anywhere;
    }

    .vendor-detail-shell .vd-info-note i {
        color: #2563eb;
        font-size: 15px;
        margin-top: 2px;
        flex-shrink: 0;
    }

    .vendor-detail-shell .vd-warn-note {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 8px;
        padding: 12px 14px;
        font-size: 13px;
        color: #92400e;
        line-height: 1.55;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 18px;
    }

    /* Credit Limit Summary KPIs */
    .vendor-detail-shell .vd-kpi-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        height: 100%;
    }

    .vendor-detail-shell .vd-kpi-value {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 18px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.3;
        color: #0f172a;
    }

    .vendor-detail-shell .vd-progress {
        height: 8px;
        background-color: #f1f5f9;
        border-radius: 999px;
        overflow: hidden;
    }

    .vendor-detail-shell .vd-subsection-title {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        margin: 0 0 12px 0;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* Tables */
    .vendor-detail-shell .vd-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .vendor-detail-shell .vd-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .vendor-detail-shell .vd-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        vertical-align: middle;
    }

    .vendor-detail-shell .vd-table tbody td {
        padding: 11px 14px;
        font-size: 13px;
        color: #0f172a;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .vendor-detail-shell .vd-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .vendor-detail-shell .vd-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    /* Danger Zone */
    .vendor-detail-shell .vd-danger-card {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    @media (max-width: 575.98px) {
        .vendor-detail-shell .vd-header-actions {
            width: 100%;
            flex-direction: column;
            align-items: stretch;
        }

        .vendor-detail-shell .vd-header-actions .vd-btn {
            width: 100%;
        }

        .vendor-detail-shell .vd-card-header,
        .vendor-detail-shell .vd-card-body {
            padding: 14px 16px;
        }
    }
</style>
@endpush

@section('content')

<div class="vendor-detail-shell">

    {{-- Topbar Back Button --}}
    <div class="vd-topbar">
        <a href="{{ route('travel.vendors.index') }}" class="vd-btn vd-btn-quiet vd-btn-sm">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Vendor</span>
        </a>
        <span>/</span>
        <span class="vd-mono text-dark fw-medium">{{ $vendor->code }}</span>
    </div>

    {{-- Page Header --}}
    <div class="vd-page-header">
        <div>
            <div class="vd-title-row">
                <h1 class="vd-page-title">{{ $vendor->name }}</h1>
                @if($vendor->is_active)
                    <span class="vd-pill vd-pill-green">
                        <span class="vd-dot"></span>
                        <span>Rekanan Utama Aktif</span>
                    </span>
                @else
                    <span class="vd-pill vd-pill-slate">
                        <span class="vd-dot"></span>
                        <span>Nonaktif</span>
                    </span>
                @endif
            </div>
            <div class="vd-page-meta">
                <span>Kode Rekanan:</span>
                <span class="vd-chip">{{ $vendor->code }}</span>
            </div>
        </div>

        <div class="vd-header-actions">
            @can('travel.vendor-manage')
                @if(!$vendor->is_active)
                    <button type="button" class="vd-btn vd-btn-success" data-bs-toggle="modal" data-bs-target="#activateModal">
                        <i class="bi bi-check-circle"></i>
                        <span>Aktifkan Rekanan Utama</span>
                    </button>
                @endif

                <a href="{{ route('travel.vendors.edit', $vendor) }}" class="vd-btn vd-btn-outline-blue">
                    <i class="bi bi-pencil"></i>
                    <span>Edit Data</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 10px; font-size: 13px;">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px; font-size: 13px;">
            <i class="bi bi-exclamation-triangle me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Informasi Rekanan & Rekening Bank Pembayaran --}}
    <div class="row g-4 mb-4">
        <div class="col-md-7">
            <div class="vd-card vd-card-h100">
                <div class="vd-card-header">
                    <h2 class="vd-card-title">Informasi Rekanan</h2>
                </div>
                <div class="vd-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <span class="vd-kv-label">Nama Rekanan</span>
                            <div class="vd-kv-value fw-semibold">{{ $vendor->name }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="vd-kv-label">Status Booking</span>
                            <div class="vd-kv-value">
                                @if($vendor->is_active)
                                    <span class="vd-pill vd-pill-green">
                                        <span class="vd-dot"></span>
                                        <span>Aktif (Menerima Booking Baru)</span>
                                    </span>
                                @else
                                    <span class="vd-pill vd-pill-slate">
                                        <span class="vd-dot"></span>
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <span class="vd-kv-label">Contact Person (PIC)</span>
                            <div class="vd-kv-value">{{ $vendor->contact_person ?? '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="vd-kv-label">Nomor Telepon</span>
                            <div class="vd-kv-value vd-mono">{{ $vendor->phone ?? '-' }}</div>
                        </div>
                        <div class="col-12">
                            <span class="vd-kv-label">Email Operasional</span>
                            <div class="vd-kv-value">
                                @if($vendor->email)
                                    <a href="mailto:{{ $vendor->email }}" class="text-decoration-none" style="color: #2563eb;">{{ $vendor->email }}</a>
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <span class="vd-kv-label">Alamat Kantor</span>
                            <div class="vd-kv-value">{{ $vendor->address ?? '-' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="vd-kv-label">Catatan</span>
                            <div class="vd-kv-value">{{ $vendor->notes ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="vd-card vd-card-h100">
                <div class="vd-card-header">
                    <h2 class="vd-card-title">Rekening Bank Pembayaran</h2>
                </div>
                <div class="vd-card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <span class="vd-kv-label">Nama Bank</span>
                            <div class="vd-kv-value fw-semibold">{{ $vendor->bank_name ?? '-' }}</div>
                        </div>
                        <div class="col-12">
                            <span class="vd-kv-label">Nomor Rekening</span>
                            <div class="vd-kv-value vd-mono fw-semibold">{{ $vendor->bank_account_number ?? '-' }}</div>
                        </div>
                        <div class="col-12">
                            <span class="vd-kv-label">Atas Nama</span>
                            <div class="vd-kv-value">{{ $vendor->bank_account_holder ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Saluran Komunikasi Resmi Vendor --}}
    <div class="vd-card">
        <div class="vd-card-header">
            <h2 class="vd-card-title">Saluran Komunikasi Resmi Vendor</h2>
        </div>
        <div class="vd-card-body">
            <div class="vd-info-note">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    Mitra rekanan vendor <strong class="text-dark">tidak memiliki akun login EIMS</strong>. Seluruh proses pengiriman inquiry, penerimaan penawaran (quotation), dan penerbitan tiket/voucher dilakukan melalui komunikasi email resmi ke:
                    <strong class="d-block mt-1 vd-mono text-dark">{{ $vendor->email ?? 'Email belum diatur' }}</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- Vendor Credit Limit --}}
    @can('viewCreditLimit', $vendor)
        <div class="vd-card">
            <div class="vd-card-header">
                <div>
                    <h2 class="vd-card-title">Vendor Credit Limit</h2>
                    <p class="vd-card-desc">Plafon kredit operasional tagihan rekanan vendor perjalanan.</p>
                </div>
                @can('manageCreditLimit', $vendor)
                    <button type="button" class="vd-btn vd-btn-primary vd-btn-sm" data-bs-toggle="modal" data-bs-target="#creditLimitModal">
                        <i class="bi bi-sliders"></i>
                        <span>Atur Credit Limit</span>
                    </button>
                @endcan
            </div>
            <div class="vd-card-body">
                @if(!empty($creditSummary['has_limit']))
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-sm-6">
                            <div class="vd-kpi-box">
                                <span class="vd-kv-label">Credit Limit (Plafon)</span>
                                <div class="vd-kpi-value">
                                    Rp {{ number_format($creditSummary['credit_limit'], 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="vd-kpi-box">
                                <span class="vd-kv-label">Used Credit (RFP UNPAID)</span>
                                <div class="vd-kpi-value" style="color: #b45309;">
                                    Rp {{ number_format($creditSummary['used_credit'], 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="vd-kpi-box">
                                <span class="vd-kv-label">Available Credit (Sisa Plafon)</span>
                                @php
                                    $availColor = $creditSummary['available_credit'] > 0 ? '#15803d' : ($creditSummary['available_credit'] == 0 ? '#475569' : '#b91c1c');
                                @endphp
                                <div class="vd-kpi-value" style="color: {{ $availColor }};">
                                    Rp {{ number_format($creditSummary['available_credit'], 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="vd-kpi-box">
                                <span class="vd-kv-label">Tanggal Efektif Limit</span>
                                <div class="vd-kpi-value" style="font-size: 16px; margin-top: 2px;">
                                    {{ $creditSummary['effective_date'] ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Visual Usage Progress Bar --}}
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-medium text-muted">Penggunaan Plafon Kredit</span>
                            <span class="small fw-semibold vd-mono text-dark">{{ $creditSummary['usage_percentage'] }}%</span>
                        </div>
                        @php
                            $barColor = $creditSummary['usage_percentage'] >= 90 ? '#dc2626' : ($creditSummary['usage_percentage'] >= 70 ? '#d97706' : '#2563eb');
                        @endphp
                        <div class="vd-progress">
                            <div role="progressbar"
                                style="height: 100%; width: {{ min($creditSummary['usage_percentage'], 100) }}%; background-color: {{ $barColor }}; border-radius: 999px;"
                                aria-valuenow="{{ $creditSummary['usage_percentage'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        @if(!empty($creditSummary['notes']))
                            <div class="mt-2 small text-muted">
                                <i class="bi bi-info-circle me-1"></i> Catatan Plafon: {{ $creditSummary['notes'] }}
                            </div>
                        @endif
                    </div>
                @else
                    <div class="vd-warn-note">
                        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                        <div>
                            <strong>Plafon Kredit Belum Ditetapkan</strong> — Rekanan vendor ini belum memiliki Credit Limit aktif.
                            @can('manageCreditLimit', $vendor)
                                Silakan klik tombol <strong>Atur Credit Limit</strong> di atas untuk menetapkan plafon kredit awal agar vendor dapat digunakan dalam pembuatan RFP.
                            @else
                                Hubungi Administrator untuk menetapkan Credit Limit sebelum membuat pengajuan RFP untuk vendor ini.
                            @endcan
                        </div>
                    </div>
                @endif

                {{-- Riwayat Perubahan Credit Limit --}}
                <h3 class="vd-subsection-title">
                    <i class="bi bi-clock-history text-muted"></i>
                    <span>Riwayat Perubahan Credit Limit</span>
                </h3>
                <div class="vd-table-wrap border rounded-3">
                    <table class="vd-table">
                        <thead>
                            <tr>
                                <th style="width: 44px;" class="text-center">#</th>
                                <th>Tanggal &amp; Waktu</th>
                                <th>Tanggal Efektif</th>
                                <th class="text-end">Limit Sebelumnya</th>
                                <th class="text-end">Limit Baru</th>
                                <th>Alasan Perubahan</th>
                                <th>Diubah Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($vendor->creditLimitHistories as $hIdx => $history)
                                <tr>
                                    <td class="text-center vd-mono text-muted">{{ $hIdx + 1 }}</td>
                                    <td class="text-nowrap vd-mono small">{{ $history->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="text-nowrap vd-mono small">{{ $history->effective_date?->format('d/m/Y') }}</td>
                                    <td class="text-end vd-mono text-nowrap small text-muted">Rp {{ number_format($history->previous_limit, 0, ',', '.') }}</td>
                                    <td class="text-end vd-mono text-nowrap fw-semibold">Rp {{ number_format($history->new_limit, 0, ',', '.') }}</td>
                                    <td style="min-width: 180px;">{{ $history->reason }}</td>
                                    <td class="fw-medium vd-mono small">{{ $history->changedBy?->username ?? 'User #' . $history->changed_by }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">Belum ada riwayat perubahan limit kredit untuk vendor ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @can('manageCreditLimit', $vendor)
            {{-- Modal Atur Credit Limit --}}
            <div class="modal fade" id="creditLimitModal" tabindex="-1" aria-labelledby="creditLimitModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                        <form method="POST" action="{{ route('travel.vendors.credit-limit.update', $vendor) }}">
                            @csrf
                            <div class="modal-header" style="border-bottom: 1px solid #e2e8f0;">
                                <h6 class="modal-title fw-semibold" id="creditLimitModalLabel">
                                    Atur Credit Limit — {{ $vendor->name }}
                                </h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                @if(!empty($creditSummary['used_credit']) && $creditSummary['used_credit'] > 0)
                                    <div class="vd-info-note mb-3">
                                        <i class="bi bi-info-circle-fill"></i>
                                        <div>
                                            Saat ini terdapat tagihan RFP UNPAID sebesar <strong class="vd-mono">Rp {{ number_format($creditSummary['used_credit'], 0, ',', '.') }}</strong>. Plafon kredit baru tidak boleh lebih rendah dari nominal tagihan berjalan tersebut.
                                        </div>
                                    </div>
                                @endif

                                <div class="mb-3">
                                    <label for="modal_credit_limit" class="form-label small fw-medium">Plafon Kredit (IDR) <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" step="1000" min="0" name="credit_limit" id="modal_credit_limit" class="form-control vd-mono" value="{{ old('credit_limit', $creditSummary['credit_limit'] ?? 0) }}" required>
                                    </div>
                                    <div class="form-text small">Masukkan nominal angka positif tanpa titik atau koma desimal.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="modal_effective_date" class="form-label small fw-medium">Tanggal Efektif <span class="text-danger">*</span></label>
                                    <input type="date" name="effective_date" id="modal_effective_date" class="form-control form-control-sm vd-mono" value="{{ old('effective_date', date('Y-m-d')) }}" required>
                                </div>

                                <div class="mb-3">
                                    <label for="modal_reason" class="form-label small fw-medium">Alasan Penetapan / Perubahan Plafon <span class="text-danger">*</span></label>
                                    <textarea name="reason" id="modal_reason" class="form-control form-control-sm" rows="3" placeholder="Contoh: Penetapan limit awal rekanan tahun berjalan..." required>{{ old('reason') }}</textarea>
                                </div>

                                <div class="mb-2">
                                    <label for="modal_notes" class="form-label small fw-medium">Catatan Finansial Tambahan (Opsional)</label>
                                    <textarea name="notes" id="modal_notes" class="form-control form-control-sm" rows="2" placeholder="Catatan internal Finance...">{{ old('notes', $creditSummary['notes'] ?? '') }}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer" style="border-top: 1px solid #e2e8f0; background: #f8fafc;">
                                <button type="button" class="vd-btn vd-btn-quiet vd-btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="vd-btn vd-btn-primary vd-btn-sm">
                                    <i class="bi bi-check-circle"></i>
                                    <span>Simpan Credit Limit</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endcan
    @endcan

    {{-- Kontak Pemesanan Per Kategori Layanan --}}
    <div class="vd-card">
        <div class="vd-card-header">
            <div>
                <h2 class="vd-card-title">Kontak Pemesanan Per Kategori Layanan</h2>
                <p class="vd-card-desc">Konfigurasi alamat email tujuan konfirmasi pemesanan untuk setiap kategori layanan. Jika belum dikonfigurasi, sistem menggunakan email operasional vendor sebagai fallback.</p>
            </div>
            @can('travel.vendor-manage')
                <a href="{{ route('travel.vendors.edit', $vendor) }}" class="vd-btn vd-btn-outline-blue vd-btn-sm">
                    <i class="bi bi-pencil"></i>
                    <span>Edit Kontak Kategori</span>
                </a>
            @endcan
        </div>
        <div class="vd-table-wrap">
            <table class="vd-table">
                <thead>
                    <tr>
                        <th style="min-width: 195px;">Kategori Layanan</th>
                        <th style="min-width: 140px;">PIC Kategori</th>
                        <th style="min-width: 210px;">Email Tujuan (To)</th>
                        <th style="min-width: 180px;">Email Tembusan (CC)</th>
                        <th>Catatan</th>
                        <th style="width: 140px;" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $categoryRows = [
                            'flight' => ['label' => 'Pesawat (Flight)', 'cls' => 'vd-pill-blue'],
                            'hotel' => ['label' => 'Hotel & Akomodasi', 'cls' => 'vd-pill-sky'],
                            'ground_transport' => ['label' => 'Transportasi Darat & Laut', 'cls' => 'vd-pill-amber'],
                            'other' => ['label' => 'Layanan Lainnya (Other)', 'cls' => 'vd-pill-slate'],
                        ];
                    @endphp
                    @foreach($categoryRows as $catKey => $catMeta)
                        @php
                            $contact = $vendor->getContactForCategory($catKey);
                            $effectiveEmail = $vendor->getEmailToForCategory($catKey);
                        @endphp
                        <tr>
                            <td>
                                <span class="vd-pill {{ $catMeta['cls'] }}">
                                    <span class="vd-dot"></span>
                                    <span>{{ $catMeta['label'] }}</span>
                                </span>
                            </td>
                            <td>
                                {{ $contact?->pic_name ?: '-' }}
                            </td>
                            <td>
                                @if($contact && $contact->email_to)
                                    <span class="fw-medium text-dark vd-mono small">{{ $contact->email_to }}</span>
                                @else
                                    <span class="text-muted vd-mono small">{{ $effectiveEmail ?? '-' }}</span>
                                @endif
                            </td>
                            <td>
                                @if($contact && $contact->email_cc)
                                    <span class="small vd-mono text-muted">{{ $contact->email_cc }}</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="small text-muted">{{ $contact?->notes ?: '-' }}</span>
                            </td>
                            <td class="text-center">
                                @if($contact && $contact->email_to)
                                    <span class="vd-pill vd-pill-green">
                                        <span class="vd-dot"></span>
                                        <span>Terkonfigurasi</span>
                                    </span>
                                @else
                                    <span class="vd-pill vd-pill-slate">
                                        <span class="vd-dot"></span>
                                        <span>Fallback Utama</span>
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat Status Aktivasi Rekanan --}}
    <div class="vd-card">
        <div class="vd-card-header">
            <h2 class="vd-card-title">Riwayat Status Aktivasi Rekanan</h2>
        </div>
        <div class="vd-table-wrap">
            <table class="vd-table">
                <thead>
                    <tr>
                        <th style="width: 50px;" class="text-center">#</th>
                        <th>Tanggal Efektif</th>
                        <th>Tanggal Nonaktif</th>
                        <th>Petugas (Aktor)</th>
                        <th>Alasan &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vendor->activeHistories as $h)
                        <tr>
                            <td class="text-center vd-mono text-muted">{{ $loop->iteration }}</td>
                            <td class="fw-medium vd-mono small">{{ $h->effective_date?->format('d M Y') }}</td>
                            <td>
                                @if($h->deactivated_date)
                                    <span class="vd-mono small">{{ $h->deactivated_date->format('d M Y') }}</span>
                                @else
                                    <span class="vd-pill vd-pill-green">
                                        <span class="vd-dot"></span>
                                        <span>Sedang Berlangsung</span>
                                    </span>
                                @endif
                            </td>
                            <td class="vd-mono small">{{ $h->changedByUser?->username ?? '-' }}</td>
                            <td>{{ $h->reason }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat aktivasi rekanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('travel.vendor-manage')
        @if(!$vendor->is_active && $vendor->users->count() === 0)
            <div class="vd-danger-card">
                <div>
                    <h3 class="mb-1" style="font-size: 14px; font-weight: 600; color: #991b1b;">Hapus Data Rekanan</h3>
                    <p class="text-muted small mb-0">Vendor yang tidak aktif dan tidak memiliki akun pengguna portal dapat dihapus dari master data.</p>
                </div>
                <form method="POST" action="{{ route('travel.vendors.destroy', $vendor) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data vendor ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="vd-btn vd-btn-danger-ghost vd-btn-sm">
                        <i class="bi bi-trash"></i>
                        <span>Hapus Vendor</span>
                    </button>
                </form>
            </div>
        @endif

        {{-- Modal Aktivasi Vendor --}}
        <div class="modal fade" id="activateModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                    <form method="POST" action="{{ route('travel.vendors.activate', $vendor) }}">
                        @csrf
                        <div class="modal-header" style="border-bottom: 1px solid #e2e8f0;">
                            <h5 class="modal-title fw-semibold" style="font-size: 15px;">Aktivasi Rekanan Utama</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted">
                                Mengaktifkan vendor <strong class="text-dark">{{ $vendor->name }}</strong> akan secara otomatis menonaktifkan vendor aktif sebelumnya.
                                Hanya ada <strong class="text-dark">satu vendor aktif</strong> yang dapat menerima proses pemesanan tiket baru.
                            </p>
                            <div class="mb-3">
                                <label class="form-label small fw-medium">Tanggal Efektif <span class="text-danger">*</span></label>
                                <input type="date" name="effective_date" class="form-control form-control-sm vd-mono" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-medium">Alasan Penetapan / Perubahan Rekanan <span class="text-danger">*</span></label>
                                <textarea name="reason" rows="3" class="form-control form-control-sm" placeholder="Jelaskan alasan penunjukan vendor aktif ini..." required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer" style="border-top: 1px solid #e2e8f0; background: #f8fafc;">
                            <button type="button" class="vd-btn vd-btn-quiet vd-btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="vd-btn vd-btn-success vd-btn-sm">
                                <i class="bi bi-check-circle"></i>
                                <span>Konfirmasi Aktivasi</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

</div>

@endsection
