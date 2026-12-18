@extends('layouts.app')

@section('title', 'Finance — Vendor Outstanding Report — EIMS')

@push('styles')
<style>
    #vendor-outstanding-report-page .vor-stat-card {
        background: #ffffff;
        border: 1px solid rgba(229, 231, 235, 0.85);
        border-radius: 12px;
        transition: box-shadow 0.2s ease, border-color 0.2s ease;
    }
    #vendor-outstanding-report-page .vor-stat-card:hover {
        border-color: rgba(209, 213, 219, 1);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
    }
    #vendor-outstanding-report-page .vor-stat-title {
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #6b7280;
    }
    #vendor-outstanding-report-page .vor-stat-value {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        font-feature-settings: "tnum";
        font-variant-numeric: tabular-nums;
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    #vendor-outstanding-report-page .vor-stat-subtext {
        font-size: 0.73rem;
        color: #9ca3af;
    }
    #vendor-outstanding-report-page .vor-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    #vendor-outstanding-report-page .vor-panel-card {
        background: #ffffff;
        border: 1px solid rgba(229, 231, 235, 0.85);
        border-radius: 12px;
    }
    #vendor-outstanding-report-page .vor-num {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
        white-space: nowrap;
    }
    #vendor-outstanding-report-page .vor-sort-link {
        color: inherit;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }
    #vendor-outstanding-report-page .vor-sort-link:hover {
        color: #2563eb;
    }
</style>
@endpush

@section('content')
@php
    $sortBy = $filters['sort_by'] ?? 'rfp_date';
    $sortDir = $filters['sort_dir'] ?? 'desc';

    $sortUrl = function (string $column) use ($sortBy, $sortDir) {
        $nextDir = ($sortBy === $column && $sortDir === 'desc') ? 'asc' : 'desc';
        return route('travel.finance.outstanding-report.index', array_merge(request()->query(), [
            'sort_by' => $column,
            'sort_dir' => $nextDir,
            'page' => 1,
        ]));
    };

    $sortIcon = function (string $column) use ($sortBy, $sortDir) {
        if ($sortBy !== $column) {
            return 'bi-arrow-down-up text-muted opacity-50';
        }
        return $sortDir === 'asc' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary';
    };

    $agingBadgeClass = function (string $bucket) {
        return match ($bucket) {
            '0_30' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            '31_60' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            '61_90' => 'bg-warning-subtle text-dark border border-warning',
            default => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        };
    };
@endphp

<div class="container-fluid py-3" id="vendor-outstanding-report-page">
    <!-- Breadcrumb & Page Header -->
    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('travel.finance.rfps.index') }}" class="text-decoration-none">Finance Monitoring RFP</a></li>
                    <li class="breadcrumb-item text-secondary">Vendor Financial Reports</li>
                    <li class="breadcrumb-item active" aria-current="page">Outstanding Report</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="h3 mb-0 text-dark fw-bold" style="letter-spacing: -0.02em;">Vendor Outstanding Report</h1>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 fw-medium" style="font-size: 0.75rem;">
                    <i class="bi bi-clock-history me-1"></i>Unpaid Payables
                </span>
                <span class="badge bg-light text-secondary border px-2 py-1 fw-medium" style="font-size: 0.75rem;">
                    <i class="bi bi-shield-check me-1 text-primary"></i>Finance Report
                </span>
            </div>
            <p class="text-muted small mt-1 mb-0">
                Monitoring tagihan RFP vendor yang belum dibayar, rekapitulasi per vendor, evaluasi limit kredit, dan analisis umur tagihan.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge bg-white text-dark border px-3 py-2 fw-normal shadow-sm" style="font-size: 0.78rem; border-radius: 8px;">
                <i class="bi bi-clock-history text-warning-emphasis me-1"></i>
                Status: <strong class="text-dark">UNPAID ONLY</strong>
                @if(!empty($filters['date_from']) || !empty($filters['date_to']))
                    <span class="text-muted ms-1">
                        ({{ !empty($filters['date_from']) ? \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') : 'Awal' }}
                        –
                        {{ !empty($filters['date_to']) ? \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') : 'Sekarang' }})
                    </span>
                @endif
            </span>

            @can('viewVendorOutstandingReport', \App\Models\Travel\TravelRfp::class)
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button"
                            class="btn btn-primary btn-sm shadow-sm d-inline-flex align-items-center gap-1"
                            id="vor-btn-send-email"
                            data-bs-toggle="modal"
                            data-bs-target="#vorSendEmailModal"
                            title="Pratinjau penerima dan kirim email laporan Outstanding PDF melalui antrean">
                        <i class="bi bi-envelope-paper"></i>
                        <span>Send Email</span>
                    </button>
                    <a href="{{ route('notification-settings.travel.delivery-logs.index') }}"
                       class="btn btn-outline-secondary btn-sm shadow-sm d-inline-flex align-items-center gap-1"
                       id="vor-btn-delivery-logs"
                       title="Lihat riwayat pengiriman email Vendor Outstanding Report">
                        <i class="bi bi-journal-check"></i>
                        <span>Delivery Log</span>
                    </a>
                    <a href="{{ route('travel.finance.outstanding-report.export.excel', request()->query()) }}"
                       class="btn btn-success btn-sm shadow-sm d-inline-flex align-items-center gap-1"
                       id="vor-btn-export-excel"
                       title="Export seluruh data sesuai filter aktif ke format Excel (.xlsx)">
                        <i class="bi bi-file-earmark-excel"></i>
                        <span>Export Excel (.xlsx)</span>
                    </a>
                    <a href="{{ route('travel.finance.outstanding-report.export.pdf', request()->query()) }}"
                       class="btn btn-danger btn-sm shadow-sm d-inline-flex align-items-center gap-1"
                       id="vor-btn-export-pdf"
                       title="Export seluruh data sesuai filter aktif ke format PDF (A4 Landscape)">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>Export PDF</span>
                    </a>
                </div>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-flex align-items-center justify-content-between gap-2 flex-wrap mb-4" role="alert">
            <div>
                <i class="bi bi-check-circle-fill me-1"></i>
                {{ session('success') }}
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('notification-settings.travel.delivery-logs.index') }}" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-journal-text me-1"></i>Lihat Delivery Log
                </a>
                <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-circle-fill me-1"></i>
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Bagian 1 – Summary Cards (4 Cards) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="vor-stat-card p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="vor-stat-title">Total Outstanding Payables</span>
                        <div class="vor-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-clock-history fs-5"></i>
                        </div>
                    </div>
                    <div class="vor-stat-value text-danger" id="summary-total-outstanding">
                        Rp {{ number_format($summary['total_outstanding_amount'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <div class="vor-stat-subtext mt-2 pt-2 border-top">
                    Total kewajiban kas (DPP + PPN) belum dibayar
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="vor-stat-card p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="vor-stat-title">Total Unpaid RFPs</span>
                        <div class="vor-icon-box bg-primary-subtle text-primary">
                            <i class="bi bi-file-earmark-text fs-5"></i>
                        </div>
                    </div>
                    <div class="vor-stat-value text-dark" id="summary-total-unpaid-rfp">
                        {{ number_format($summary['total_unpaid_rfp'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <div class="vor-stat-subtext mt-2 pt-2 border-top">
                    Jumlah dokumen RFP aktif belum dibayar
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="vor-stat-card p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="vor-stat-title">Total Outstanding DPP</span>
                        <div class="vor-icon-box bg-info-subtle text-info">
                            <i class="bi bi-calculator fs-5"></i>
                        </div>
                    </div>
                    <div class="vor-stat-value text-dark" id="summary-total-dpp">
                        Rp {{ number_format($summary['total_outstanding_dpp'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <div class="vor-stat-subtext mt-2 pt-2 border-top">
                    Dasar Pengenaan Pajak tagihan belum lunas
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="vor-stat-card p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="vor-stat-title">Total Outstanding VAT</span>
                        <div class="vor-icon-box bg-secondary-subtle text-secondary">
                            <i class="bi bi-receipt fs-5"></i>
                        </div>
                    </div>
                    <div class="vor-stat-value text-dark" id="summary-total-vat">
                        Rp {{ number_format($summary['total_outstanding_vat'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <div class="vor-stat-subtext mt-2 pt-2 border-top">
                    Pajak Pertambahan Nilai tagihan belum lunas
                </div>
            </div>
        </div>
    </div>

    <!-- Bagian 2 – Filter Panel -->
    <div class="vor-panel-card p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('travel.finance.outstanding-report.index') }}" id="filterForm">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="vendor_id" class="form-label small fw-semibold text-secondary mb-1">Vendor</label>
                    <select name="vendor_id" id="vendor_id" class="form-select form-select-sm">
                        <option value="">Semua Vendor</option>
                        @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" {{ (string)($filters['vendor_id'] ?? '') === (string)$vendor->id ? 'selected' : '' }}>
                                {{ $vendor->name }} ({{ $vendor->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="aging_bucket" class="form-label small fw-semibold text-secondary mb-1">Aging Bucket</label>
                    <select name="aging_bucket" id="aging_bucket" class="form-select form-select-sm">
                        @foreach($agingBuckets as $bucketKey => $bucketLabel)
                            <option value="{{ $bucketKey }}" {{ ($filters['aging_bucket'] ?? 'all') === $bucketKey ? 'selected' : '' }}>
                                {{ $bucketLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="date_from" class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal RFP</label>
                    <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] ?? '' }}">
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="date_to" class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal RFP</label>
                    <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] ?? '' }}">
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="search" class="form-label small fw-semibold text-secondary mb-1">Pencarian</label>
                    <input type="text" name="search" id="search" class="form-control form-control-sm" placeholder="RFP / Invoice..." value="{{ $filters['search'] ?? '' }}">
                </div>

                <div class="col-12 col-lg-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1" title="Terapkan Filter">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                    <a href="{{ route('travel.finance.outstanding-report.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Bagian 3 – Vendor Summary Table (Rekapitulasi per Vendor) -->
    <div class="vor-panel-card mb-4 shadow-sm overflow-hidden">
        <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom bg-light">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-building text-primary fs-5"></i>
                <h6 class="mb-0 fw-bold text-dark">Rekapitulasi Outstanding per Vendor</h6>
            </div>
            <span class="badge bg-white text-secondary border px-2 py-1 small fw-medium">
                {{ $vendorRecap->count() }} Vendor Terdaftar
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.83rem;">
                <thead class="table-light text-secondary border-bottom">
                    <tr>
                        <th class="ps-3 py-2">Vendor Name &amp; Code</th>
                        <th class="text-end py-2">Credit Limit</th>
                        <th class="text-end py-2">Reserved Credit</th>
                        <th class="text-end py-2">Used Credit</th>
                        <th class="text-end py-2">Available Credit</th>
                        <th class="text-center py-2">Jumlah RFP Unpaid</th>
                        <th class="text-end py-2">Total Outstanding</th>
                        <th class="pe-3 py-2">RFP Date Tertua</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vendorRecap as $recap)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold text-dark">{{ $recap['vendor_name'] }}</div>
                                <div class="text-secondary small">{{ $recap['vendor_code'] }}</div>
                                @if(!empty($recap['bank_name']))
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        <i class="bi bi-credit-card me-1"></i>{{ $recap['bank_name'] }} - {{ $recap['bank_account_number'] }} ({{ $recap['bank_account_holder'] }})
                                    </div>
                                @endif
                            </td>
                            <td class="text-end vor-num">
                                @if($recap['has_credit_limit'])
                                    Rp {{ number_format($recap['credit_limit'], 0, ',', '.') }}
                                @else
                                    <span class="text-muted fst-italic">Tanpa Limit</span>
                                @endif
                            </td>
                            <td class="text-end vor-num text-secondary">
                                Rp {{ number_format($recap['reserved_credit'], 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num text-secondary">
                                Rp {{ number_format($recap['used_credit'], 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num">
                                @if($recap['has_credit_limit'])
                                    <span class="{{ $recap['available_credit'] <= 0 ? 'text-danger fw-bold' : 'text-success fw-semibold' }}">
                                        Rp {{ number_format($recap['available_credit'], 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-secondary-subtle text-secondary-emphasis px-2 py-1">
                                    {{ $recap['unpaid_rfp_count'] }}
                                </span>
                            </td>
                            <td class="text-end vor-num fw-bold text-danger">
                                Rp {{ number_format($recap['total_outstanding'], 0, ',', '.') }}
                            </td>
                            <td class="pe-3">
                                <div class="fw-medium text-dark">{{ \Carbon\Carbon::parse($recap['oldest_rfp_date'])->format('d/m/Y') }}</div>
                                <span class="badge {{ $agingBadgeClass($recap['oldest_aging_bucket']) }} mt-1" style="font-size: 0.72rem;">
                                    {{ $recap['oldest_age_days'] }} hari ({{ $recap['oldest_aging_bucket_label'] }})
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <div class="py-2">
                                    <i class="bi bi-check-circle fs-3 text-success d-block mb-1"></i>
                                    Tidak ada data tagihan outstanding untuk kriteria vendor yang dipilih.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bagian 4 – Detailed Unpaid RFP Table (Rincian Tagihan RFP) -->
    <div class="vor-panel-card mb-4 shadow-sm overflow-hidden">
        <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom bg-light">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-list-check text-primary fs-5"></i>
                <h6 class="mb-0 fw-bold text-dark">Rincian Tagihan RFP Unpaid</h6>
            </div>
            <span class="badge bg-white text-secondary border px-2 py-1 small fw-medium">
                {{ $rfps->total() }} Dokumen Tagihan
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.83rem;">
                <thead class="table-light text-secondary border-bottom">
                    <tr>
                        <th class="ps-3 py-2 text-center" style="width: 45px;">No.</th>
                        <th class="py-2">
                            <a href="{{ $sortUrl('rfp_number') }}" class="vor-sort-link">
                                RFP Number <i class="bi {{ $sortIcon('rfp_number') }}"></i>
                            </a>
                        </th>
                        <th class="py-2">
                            <a href="{{ $sortUrl('rfp_date') }}" class="vor-sort-link">
                                RFP Date <i class="bi {{ $sortIcon('rfp_date') }}"></i>
                            </a>
                        </th>
                        <th class="py-2">RFP Age</th>
                        <th class="py-2">Due Date</th>
                        <th class="py-2">Vendor</th>
                        <th class="py-2">
                            <a href="{{ $sortUrl('invoice_number') }}" class="vor-sort-link">
                                Invoice Number <i class="bi {{ $sortIcon('invoice_number') }}"></i>
                            </a>
                        </th>
                        <th class="text-end py-2">
                            <a href="{{ $sortUrl('total_dpp') }}" class="vor-sort-link">
                                DPP <i class="bi {{ $sortIcon('total_dpp') }}"></i>
                            </a>
                        </th>
                        <th class="text-end py-2">
                            <a href="{{ $sortUrl('vat_amount') }}" class="vor-sort-link">
                                VAT <i class="bi {{ $sortIcon('vat_amount') }}"></i>
                            </a>
                        </th>
                        <th class="text-end py-2">
                            <a href="{{ $sortUrl('total_expenses') }}" class="vor-sort-link">
                                Total Expenses <i class="bi {{ $sortIcon('total_expenses') }}"></i>
                            </a>
                        </th>
                        <th class="py-2">Created By</th>
                        <th class="pe-3 py-2 text-center" style="width: 80px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rfps as $index => $rfp)
                        <tr>
                            <td class="ps-3 text-center text-muted vor-num">
                                {{ $rfps->firstItem() + $index }}
                            </td>
                            <td>
                                <a href="{{ route('travel.finance.rfps.show', $rfp) }}" class="fw-bold text-primary text-decoration-none">
                                    {{ $rfp->rfp_number }}
                                </a>
                            </td>
                            <td class="vor-num">
                                {{ \Carbon\Carbon::parse($rfp->rfp_date)->format('d/m/Y') }}
                            </td>
                            <td>
                                <span class="badge {{ $agingBadgeClass($rfp->aging_bucket) }} px-2 py-1">
                                    {{ $rfp->age_days }} hari ({{ $rfp->aging_bucket_label }})
                                </span>
                            </td>
                            <td class="vor-num">
                                @php $dueMeta = $rfp->due_status_meta; @endphp
                                @if($rfp->due_date)
                                    <div class="fw-semibold">{{ \Carbon\Carbon::parse($rfp->due_date)->format('d/m/Y') }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                                <div><span class="badge {{ $dueMeta['badge_class'] }}" style="font-size: 0.7rem;">{{ $dueMeta['label'] }}</span></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $rfp->vendor->name ?? '-' }}</div>
                                <div class="text-secondary small">{{ $rfp->vendor->code ?? '-' }}</div>
                            </td>
                            <td class="vor-num">
                                {{ $rfp->invoice_number }}
                            </td>
                            <td class="text-end vor-num">
                                Rp {{ number_format($rfp->total_dpp, 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num">
                                Rp {{ number_format($rfp->vat_amount, 0, ',', '.') }}
                            </td>
                            <td class="text-end vor-num fw-bold text-danger">
                                Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}
                            </td>
                            <td class="text-muted">
                                {{ $rfp->creator->employee->full_name ?? ($rfp->creator->username ?? 'GA HO') }}
                            </td>
                            <td class="pe-3 text-center">
                                <a href="{{ route('travel.finance.rfps.show', $rfp) }}" class="btn btn-sm btn-outline-primary px-2 py-1" title="Lihat Detail RFP &amp; Invoice">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">
                                <div class="py-2">
                                    <i class="bi bi-inbox fs-3 text-secondary d-block mb-1"></i>
                                    Tidak ada data tagihan RFP unpaid yang ditemukan untuk kriteria filter saat ini.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rfps->hasPages())
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top bg-light flex-wrap gap-2">
                <span class="small text-muted">
                    Menampilkan {{ $rfps->firstItem() }} s/d {{ $rfps->lastItem() }} dari {{ $rfps->total() }} data
                </span>
                <div>
                    {{ $rfps->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

@can('viewVendorOutstandingReport', \App\Models\Travel\TravelRfp::class)
    @php
        $previewData = $emailRecipientPreview ?? [
            'setting_exists' => false,
            'setting_active' => false,
            'is_deliverable' => false,
            'failure_reason' => 'Konfigurasi notifikasi belum tersedia.',
            'to_snapshots' => [],
            'cc_snapshots' => [],
        ];
        $previewToList = $previewData['to_snapshots'] ?? [];
        $previewCcList = $previewData['cc_snapshots'] ?? [];
        $canSendEmailNow = (bool) ($previewData['is_deliverable'] ?? false);
        $outstandingVendorCount = isset($vendorRecap) ? $vendorRecap->count() : 0;
        $unpaidRfpTotalCount = (int) ($summary['total_unpaid_rfp'] ?? 0);
        $outstandingAmountTotal = (float) ($summary['total_outstanding_amount'] ?? 0);
    @endphp

    <div class="modal fade" id="vorSendEmailModal" tabindex="-1" aria-labelledby="vorSendEmailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST" action="{{ route('travel.finance.outstanding-report.send-email') }}" id="vorSendEmailForm">
                    @csrf
                    <input type="hidden" name="client_request_token" value="{{ $manualSendToken ?? '' }}">
                    <input type="hidden" name="vendor_id" value="{{ $filters['vendor_id'] ?? '' }}">
                    <input type="hidden" name="aging_bucket" value="{{ $filters['aging_bucket'] ?? '' }}">
                    <input type="hidden" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                    <input type="hidden" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                    <input type="hidden" name="search" value="{{ $filters['search'] ?? '' }}">
                    <input type="hidden" name="sort_by" value="{{ $filters['sort_by'] ?? '' }}">
                    <input type="hidden" name="sort_dir" value="{{ $filters['sort_dir'] ?? '' }}">
                    <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 10 }}">

                    <div class="modal-header bg-light">
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="vorSendEmailModalLabel">
                                <i class="bi bi-envelope-paper text-primary me-1"></i>
                                Konfirmasi Pengiriman Email — Vendor Outstanding Report
                            </h5>
                            <div class="small text-muted mt-1">
                                Periksa ringkasan laporan dan daftar penerima aktif sebelum memasukkan permintaan ke antrean pengiriman.
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        @if(!$canSendEmailNow)
                            <div class="alert alert-danger d-flex align-items-start gap-2 mb-3" id="vorSendBlockedAlert">
                                <i class="bi bi-slash-circle-fill fs-5 mt-1"></i>
                                <div>
                                    @if(!($previewData['setting_exists'] ?? false) || !($previewData['setting_active'] ?? false))
                                        <div class="fw-semibold">Konfigurasi Notification Setting Tidak Aktif</div>
                                        <div class="small">
                                            {{ $previewData['failure_reason'] ?? 'Pengiriman email tidak dapat dilakukan karena konfigurasi Notification Setting sedang dinonaktifkan.' }}
                                        </div>
                                    @else
                                        <div class="fw-semibold">Tidak Terdapat Penerima Utama (TO) Aktif</div>
                                        <div class="small">
                                            {{ $previewData['failure_reason'] ?? 'Pengiriman email tidak dapat dilakukan karena belum ada penerima TO aktif yang terdaftar.' }}
                                        </div>
                                    @endif

                                    @can('notification-setting.view')
                                        <div class="mt-2">
                                            <a href="{{ route('notification-settings.travel.recipients.index') }}" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-gear me-1"></i>Kelola Notification Setting
                                            </a>
                                        </div>
                                    @endcan
                                </div>
                            </div>
                        @endif

                        {{-- Ringkasan Laporan yang Akan Dikirim --}}
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-md-4">
                                <div class="border rounded-3 p-3 bg-light h-100">
                                    <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.7rem;">Vendor Memiliki Outstanding</div>
                                    <div class="fs-5 fw-bold text-dark mt-1" id="vor-modal-vendor-count">
                                        {{ number_format($outstandingVendorCount, 0, ',', '.') }} Vendor
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="border rounded-3 p-3 bg-light h-100">
                                    <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.7rem;">Jumlah RFP UNPAID</div>
                                    <div class="fs-5 fw-bold text-primary mt-1" id="vor-modal-rfp-count">
                                        {{ number_format($unpaidRfpTotalCount, 0, ',', '.') }} RFP
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="border rounded-3 p-3 bg-light h-100">
                                    <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.7rem;">Total Nilai Outstanding</div>
                                    <div class="fs-5 fw-bold text-danger mt-1" id="vor-modal-outstanding-total">
                                        Rp {{ number_format($outstandingAmountTotal, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Informasi Lampiran PDF & Mekanisme Antrean --}}
                        <div class="alert alert-info py-2 px-3 small d-flex align-items-start gap-2 mb-3">
                            <i class="bi bi-file-earmark-pdf-fill text-danger fs-5 mt-1"></i>
                            <div>
                                <strong>Format Lampiran PDF (Asynchronous Queue):</strong>
                                Laporan Vendor Outstanding Report akan dibuat otomatis oleh worker antrean sebagai lampiran <strong>PDF (A4 Landscape)</strong> dan dikirimkan hanya kepada penerima terdaftar di bawah ini (tidak pernah dikirim ke alamat email vendor).
                                @if($unpaidRfpTotalCount === 0)
                                    <div class="mt-1 text-warning-emphasis fw-semibold">
                                        Catatan: Saat ini terdapat 0 RFP UNPAID pada filter aktif. Sesuai kebijakan laporan kosong, worker akan menandai pengiriman sebagai Dilewati (Skipped) apabila tidak ada tagihan UNPAID saat diproses.
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Pratinjau Penerima Aktif (TO & CC) --}}
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold small text-dark">
                                            <span class="badge bg-primary me-1">TO</span> Penerima Utama Aktif
                                        </span>
                                        <span class="badge bg-light text-dark border">{{ count($previewToList) }}</span>
                                    </div>
                                    @if(count($previewToList) > 0)
                                        <ul class="list-unstyled mb-0 small" id="vor-modal-to-list">
                                            @foreach($previewToList as $toRec)
                                                <li class="py-1 border-bottom last-border-0">
                                                    <div class="fw-semibold text-dark">{{ $toRec['name'] ?? $toRec['recipient_name'] ?? '-' }}</div>
                                                    <div class="text-muted font-monospace" style="font-size: 0.78rem;">{{ $toRec['email'] ?? '-' }}</div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="small text-danger fst-italic" id="vor-modal-to-empty">
                                            Belum ada penerima TO aktif. Pengiriman tidak dapat dilakukan.
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold small text-dark">
                                            <span class="badge bg-secondary me-1">CC</span> Penerima Tembusan Aktif
                                        </span>
                                        <span class="badge bg-light text-dark border">{{ count($previewCcList) }}</span>
                                    </div>
                                    @if(count($previewCcList) > 0)
                                        <ul class="list-unstyled mb-0 small" id="vor-modal-cc-list">
                                            @foreach($previewCcList as $ccRec)
                                                <li class="py-1 border-bottom last-border-0">
                                                    <div class="fw-semibold text-dark">{{ $ccRec['name'] ?? $ccRec['recipient_name'] ?? '-' }}</div>
                                                    <div class="text-muted font-monospace" style="font-size: 0.78rem;">{{ $ccRec['email'] ?? '-' }}</div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="small text-muted fst-italic" id="vor-modal-cc-empty">
                                            Tidak ada penerima CC aktif.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light justify-content-between">
                        <div class="small text-muted">
                            @can('notification-setting.view')
                                <a href="{{ route('notification-settings.travel.recipients.index') }}" class="text-decoration-none">
                                    <i class="bi bi-sliders me-1"></i>Ubah Daftar Penerima
                                </a>
                            @endcan
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button type="submit"
                                    class="btn btn-primary btn-sm px-3"
                                    id="vor-btn-confirm-send-email"
                                    @disabled(!$canSendEmailNow)>
                                <span id="vor-send-btn-icon"><i class="bi bi-send-check me-1"></i></span>
                                <span id="vor-send-btn-label">Konfirmasi &amp; Masuk Antrean</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sendForm = document.getElementById('vorSendEmailForm');
    const confirmBtn = document.getElementById('vor-btn-confirm-send-email');
    const btnLabel = document.getElementById('vor-send-btn-label');
    const btnIcon = document.getElementById('vor-send-btn-icon');

    if (sendForm && confirmBtn) {
        let isSubmitting = false;
        sendForm.addEventListener('submit', function (event) {
            if (isSubmitting || confirmBtn.disabled) {
                event.preventDefault();
                return;
            }
            isSubmitting = true;
            confirmBtn.disabled = true;
            if (btnIcon) {
                btnIcon.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>';
            }
            if (btnLabel) {
                btnLabel.textContent = 'Memproses Antrean...';
            }
        });
    }
});
</script>
@endpush
