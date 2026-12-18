@extends('layouts.app')

@section('title', 'Master Vendor Travel - EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .vendor-index-shell {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
    }

    .vendor-index-shell .vi-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Page Header */
    .vendor-index-shell .vi-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .vendor-index-shell .vi-page-title {
        font-size: 21px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.3;
        color: #0f172a;
        margin: 0 0 4px 0;
    }

    .vendor-index-shell .vi-page-subtitle {
        font-size: 13px;
        color: #64748b;
        line-height: 1.5;
        margin: 0;
    }

    /* Buttons — Aligned with EIMS Standard */
    .vendor-index-shell .vi-btn {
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

    .vendor-index-shell .vi-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .vendor-index-shell .vi-btn-primary {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .vendor-index-shell .vi-btn-primary:hover {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    .vendor-index-shell .vi-btn-primary:active {
        background-color: #1e40af;
        border-color: #1e40af;
        color: #ffffff;
    }

    .vendor-index-shell .vi-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .vendor-index-shell .vi-btn-quiet {
        background-color: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }

    .vendor-index-shell .vi-btn-quiet:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .vendor-index-shell .vi-btn-quiet:active {
        background-color: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .vendor-index-shell .vi-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    /* Compact Table Action Buttons */
    .vendor-index-shell .vi-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease;
    }

    .vendor-index-shell .vi-action-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .vendor-index-shell .vi-action-btn-blue {
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .vendor-index-shell .vi-action-btn-blue:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1e40af;
    }

    /* Cards */
    .vendor-index-shell .vi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .vendor-index-shell .vi-card:last-child {
        margin-bottom: 0;
    }

    .vendor-index-shell .vi-active-banner {
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        border-left: 3px solid #16a34a;
    }

    .vendor-index-shell .vi-active-name {
        font-size: 15px;
        font-weight: 600;
        color: #0f172a;
        margin: 6px 0 4px 0;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .vendor-index-shell .vi-active-meta {
        display: flex;
        align-items: center;
        gap: 8px 16px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: #64748b;
        overflow-wrap: anywhere;
    }

    .vendor-index-shell .vi-warning-banner {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 20px;
        font-size: 13px;
        color: #92400e;
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    /* Pills & Chips */
    .vendor-index-shell .vi-pill {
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

    .vendor-index-shell .vi-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .vendor-index-shell .vi-pill-green { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .vendor-index-shell .vi-pill-green .vi-dot { background: #16a34a; }
    .vendor-index-shell .vi-pill-slate { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
    .vendor-index-shell .vi-pill-slate .vi-dot { background: #64748b; }

    .vendor-index-shell .vi-chip {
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

    /* Filter Bar */
    .vendor-index-shell .vi-filter-bar {
        padding: 16px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
    }

    .vendor-index-shell .form-control,
    .vendor-index-shell .form-select {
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

    .vendor-index-shell .input-group .form-control {
        height: 36px;
        min-height: 36px;
    }

    .vendor-index-shell .input-group-text {
        font-size: 13px;
        color: #64748b;
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        height: 36px;
        padding: 0 11px;
        border-radius: 8px 0 0 8px;
    }

    .vendor-index-shell .input-group > .form-control {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }

    .vendor-index-shell select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding-right: 2.15rem !important;
    }

    .vendor-index-shell select::picker-icon {
        display: none !important;
        content: none !important;
    }

    .vendor-index-shell .form-control::placeholder {
        color: #94a3b8;
    }

    .vendor-index-shell .form-control:focus,
    .vendor-index-shell .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        outline: none;
    }

    /* Table */
    .vendor-index-shell .vi-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .vendor-index-shell .vi-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .vendor-index-shell .vi-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        vertical-align: middle;
    }

    .vendor-index-shell .vi-table tbody td {
        padding: 12px 14px;
        font-size: 13px;
        color: #0f172a;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .vendor-index-shell .vi-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .vendor-index-shell .vi-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .vendor-index-shell .vi-vendor-link {
        font-weight: 600;
        color: #2563eb;
        text-decoration: none;
    }

    .vendor-index-shell .vi-vendor-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }

    .vendor-index-shell .vi-col-sticky-action {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: center;
        white-space: nowrap;
    }

    .vendor-index-shell .vi-table thead th.vi-col-sticky-action {
        background: #f8fafc;
    }

    .vendor-index-shell .vi-table tbody tr:hover td.vi-col-sticky-action {
        background: #f8fafc;
    }

    .vendor-index-shell .vi-pagination-wrap {
        padding: 12px 20px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
    }

    @media (max-width: 575.98px) {
        .vendor-index-shell .vi-page-header .vi-btn,
        .vendor-index-shell .vi-active-banner .vi-btn {
            width: 100%;
        }

        .vendor-index-shell .vi-active-banner,
        .vendor-index-shell .vi-filter-bar {
            padding: 14px 16px;
        }
    }
</style>
@endpush

@section('content')

<div class="vendor-index-shell">

    {{-- Page Header --}}
    <div class="vi-page-header">
        <div>
            <h1 class="vi-page-title">Vendor Travel</h1>
            <p class="vi-page-subtitle">Kelola master rekanan biro perjalanan (Travel Agency) &amp; vendor aktif</p>
        </div>

        @can('travel.vendor-manage')
            <a href="{{ route('travel.vendors.create') }}" class="vi-btn vi-btn-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Vendor</span>
            </a>
        @endcan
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

    {{-- Active Vendor Banner --}}
    @if($activeVendor)
        <div class="vi-card">
            <div class="vi-active-banner">
                <div style="min-width: 0; flex: 1 1 auto;">
                    <span class="vi-pill vi-pill-green">
                        <span class="vi-dot"></span>
                        <span>Rekanan Aktif Saat Ini</span>
                    </span>
                    <div class="vi-active-name">
                        <span>{{ $activeVendor->name }}</span>
                        <span class="vi-chip">{{ $activeVendor->code }}</span>
                    </div>
                    <div class="vi-active-meta">
                        <span><i class="bi bi-person me-1"></i>Kontak: {{ $activeVendor->contact_person ?? '-' }}</span>
                        <span><i class="bi bi-telephone me-1"></i>Telepon: <span class="vi-mono">{{ $activeVendor->phone ?? '-' }}</span></span>
                        <span><i class="bi bi-envelope me-1"></i>Email: {{ $activeVendor->email ?? '-' }}</span>
                    </div>
                </div>
                <a href="{{ route('travel.vendors.show', $activeVendor) }}" class="vi-btn vi-btn-quiet">
                    <span>Lihat Detail Rekanan</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    @else
        <div class="vi-warning-banner" role="alert">
            <i class="bi bi-exclamation-circle mt-1"></i>
            <div>
                <strong>Perhatian:</strong> Belum ada vendor yang diaktifkan sebagai rekanan utama untuk pemesanan tiket baru.
            </div>
        </div>
    @endif

    {{-- Search, Filter & Table Card --}}
    <div class="vi-card">
        <div class="vi-filter-bar">
            <form method="GET" action="{{ route('travel.vendors.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Cari kode, nama, kontak, telepon, email..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="1" {{ $status === '1' ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ $status === '0' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="vi-btn vi-btn-quiet flex-grow-1 flex-md-grow-0">
                        <i class="bi bi-funnel"></i>
                        <span>Filter</span>
                    </button>
                    @if($search || ($status !== null && $status !== ''))
                        <a href="{{ route('travel.vendors.index') }}" class="vi-btn vi-btn-quiet flex-grow-1 flex-md-grow-0">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <div class="vi-table-wrap">
            <table class="vi-table">
                <thead>
                    <tr>
                        <th style="width: 52px; padding-left: 20px;">#</th>
                        <th>Kode</th>
                        <th>Nama Vendor</th>
                        <th>Kontak &amp; Telepon</th>
                        <th>Status</th>
                        <th>Akun Portal</th>
                        <th class="vi-col-sticky-action" style="width: 110px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vendors as $vendor)
                        <tr>
                            <td class="vi-mono text-muted" style="padding-left: 20px;">
                                {{ $loop->iteration + ($vendors->currentPage() - 1) * $vendors->perPage() }}
                            </td>
                            <td>
                                <span class="vi-chip">{{ $vendor->code }}</span>
                            </td>
                            <td style="min-width: 160px;">
                                <a href="{{ route('travel.vendors.show', $vendor) }}" class="vi-vendor-link">
                                    {{ $vendor->name }}
                                </a>
                            </td>
                            <td style="min-width: 150px;">
                                <div class="fw-medium">{{ $vendor->contact_person ?? '-' }}</div>
                                <div class="text-muted vi-mono" style="font-size: 12px;">{{ $vendor->phone ?? '-' }}</div>
                            </td>
                            <td>
                                @if($vendor->is_active)
                                    <span class="vi-pill vi-pill-green">
                                        <span class="vi-dot"></span>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="vi-pill vi-pill-slate">
                                        <span class="vi-dot"></span>
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="vi-chip">
                                    <i class="bi bi-people text-muted"></i>
                                    <span>{{ $vendor->users_count }} Akun</span>
                                </span>
                            </td>
                            <td class="vi-col-sticky-action">
                                <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                    <a href="{{ route('travel.vendors.show', $vendor) }}" class="vi-action-btn vi-action-btn-blue" title="Detail" aria-label="Detail {{ $vendor->name }}">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @can('travel.vendor-manage')
                                        <a href="{{ route('travel.vendors.edit', $vendor) }}" class="vi-action-btn" title="Edit" aria-label="Edit {{ $vendor->name }}">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-building-x fs-2 d-block mb-2 text-secondary"></i>
                                Belum ada data vendor travel yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($vendors->hasPages())
            <div class="vi-pagination-wrap">
                {{ $vendors->links() }}
            </div>
        @endif
    </div>

</div>

@endsection
