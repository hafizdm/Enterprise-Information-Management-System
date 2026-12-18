@extends('layouts.app')

@section('title', 'Daftar Booking Terkonfirmasi')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
    .travel-bookings-shell {
        --tb-surface: #ffffff;
        --tb-surface-muted: #f8fafc;
        --tb-border: #e2e8f0;
        --tb-border-strong: #cbd5e1;
        --tb-text-primary: #0f172a;
        --tb-text-secondary: #475569;
        --tb-text-muted: #64748b;
        --tb-accent: #2563eb;
        --tb-accent-soft: #eff6ff;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--tb-text-primary);
    }

    .travel-bookings-shell .tb-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .travel-bookings-shell .tb-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Header */
    .travel-bookings-shell .tb-page-title {
        font-size: 22px;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: -0.015em;
        color: var(--tb-text-primary);
    }

    .travel-bookings-shell .tb-page-subtitle {
        font-size: 13px;
        line-height: 1.5;
        color: var(--tb-text-secondary);
    }

    /* Buttons */
    .travel-bookings-shell .tb-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        font-size: 13px;
        font-weight: 500;
        border-radius: 8px;
        white-space: nowrap;
        transition: background-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    border-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    color 150ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .travel-bookings-shell .tb-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .travel-bookings-shell .tb-btn-quiet {
        background-color: var(--tb-surface);
        border: 1px solid var(--tb-border-strong);
        color: var(--tb-text-secondary);
    }

    .travel-bookings-shell .tb-btn-quiet:hover {
        background-color: var(--tb-surface-muted);
        border-color: #94a3b8;
        color: var(--tb-text-primary);
    }

    .travel-bookings-shell .tb-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 28px;
        padding: 4px 8px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.2;
        border-radius: 6px;
        text-align: center;
        white-space: normal;
        max-width: 88px;
    }

    /* Card */
    .travel-bookings-shell .tb-card {
        background-color: var(--tb-surface);
        border: 1px solid var(--tb-border);
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    /* Filter controls */
    .travel-bookings-shell .tb-filter-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--tb-text-muted);
        margin-bottom: 6px;
    }

    .travel-bookings-shell .form-select,
    .travel-bookings-shell .form-control {
        height: 36px;
        min-height: 36px;
        border-color: var(--tb-border-strong);
        border-radius: 8px;
        font-size: 13px;
        line-height: 1.4;
        color: var(--tb-text-primary);
        padding-top: 6px;
        padding-bottom: 6px;
    }

    .travel-bookings-shell .form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        padding-left: 10px;
        padding-right: 28px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Hide the inline native picker glyph rendered by newer Chromium builds (double caret) */
    .travel-bookings-shell select::picker-icon {
        display: none;
        content: none;
    }

    .travel-bookings-shell .form-select-sm {
        height: 30px;
        min-height: 30px;
        font-size: 12px;
        border-radius: 6px;
        padding-top: 3px;
        padding-bottom: 3px;
    }

    .travel-bookings-shell .form-select:focus,
    .travel-bookings-shell .form-control:focus {
        border-color: var(--tb-accent);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    /* Table */
    .travel-bookings-shell .tb-table {
        margin-bottom: 0;
    }

    .travel-bookings-shell .tb-table thead th {
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.3;
        color: var(--tb-text-muted);
        background-color: var(--tb-surface-muted);
        border-bottom: 1px solid var(--tb-border);
        padding: 9px 5px;
        vertical-align: bottom;
        white-space: normal;
    }

    .travel-bookings-shell .tb-table tbody td {
        padding: 10px 5px;
        font-size: 12.5px;
        line-height: 1.35;
        border-bottom: 1px solid var(--tb-border);
        vertical-align: middle;
    }

    .travel-bookings-shell .tb-table thead th:first-child,
    .travel-bookings-shell .tb-table tbody td:first-child {
        padding-left: 14px;
    }

    .travel-bookings-shell .tb-table thead th:last-child,
    .travel-bookings-shell .tb-table tbody td:last-child {
        padding-right: 14px;
    }

    .travel-bookings-shell .tb-table tbody tr:last-child td {
        border-bottom: 0;
    }

    @media (min-width: 1400px) {
        .travel-bookings-shell .tb-table thead th {
            font-size: 12px;
            padding: 10px 6px;
            white-space: nowrap;
        }
        .travel-bookings-shell .tb-table tbody td {
            padding: 10px 6px;
            font-size: 12.5px;
        }
    }

    /* Below the desktop breakpoint the table scrolls; keep the action column pinned and reachable */
    @media (max-width: 991.98px) {
        .travel-bookings-shell .tb-table {
            min-width: 940px;
        }
        .travel-bookings-shell .tb-table thead th {
            white-space: nowrap;
        }
        .travel-bookings-shell .tb-col-action {
            position: sticky;
            right: 0;
            z-index: 1;
            background-color: var(--tb-surface);
            box-shadow: -1px 0 0 var(--tb-border);
        }
        .travel-bookings-shell .tb-table thead .tb-col-action {
            background-color: var(--tb-surface-muted);
        }
    }

    .travel-bookings-shell .tb-booking-no {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 11.5px;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        color: var(--tb-text-primary);
        white-space: nowrap;
    }

    .travel-bookings-shell .tb-req-link {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 11.5px;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        color: var(--tb-accent);
        text-decoration: none;
        white-space: nowrap;
    }

    .travel-bookings-shell .tb-req-link:hover {
        text-decoration: underline;
    }

    .travel-bookings-shell .tb-amount {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 11.5px;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        color: var(--tb-text-primary);
        white-space: nowrap;
    }

    .travel-bookings-shell .tb-vendor {
        color: var(--tb-text-primary);
        overflow-wrap: normal;
        word-break: normal;
        hyphens: none;
    }

    @media (min-width: 1400px) {
        .travel-bookings-shell .tb-vendor {
            white-space: nowrap;
        }
    }

    /* Source tag: keep existing badge markup, render it as a quiet hairline tag */
    .travel-bookings-shell .tb-source .badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.4;
        border: 1px solid var(--tb-border);
        background-color: var(--tb-surface-muted) !important;
        color: var(--tb-text-secondary) !important;
    }

    .travel-bookings-shell .tb-source .badge.bg-info {
        background-color: var(--tb-accent-soft) !important;
        border-color: #dbeafe;
        color: #1d4ed8 !important;
    }

    /* Status */
    .travel-bookings-shell .tb-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.4;
        border: 1px solid var(--tb-border);
        background-color: var(--tb-surface-muted);
        color: var(--tb-text-secondary);
        white-space: nowrap;
    }

    .travel-bookings-shell .tb-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }

    .travel-bookings-shell .tb-status-confirmed { background-color: #fffbeb; border-color: #fde68a; color: #b45309; }
    .travel-bookings-shell .tb-status-confirmed .tb-dot { background-color: #d97706; }

    .travel-bookings-shell .tb-status-partial { background-color: #eef2ff; border-color: #c7d2fe; color: #3730a3; }
    .travel-bookings-shell .tb-status-partial .tb-dot { background-color: #4f46e5; }

    .travel-bookings-shell .tb-status-issued { background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
    .travel-bookings-shell .tb-status-issued .tb-dot { background-color: #2563eb; }

    .travel-bookings-shell .tb-status-verified { background-color: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
    .travel-bookings-shell .tb-status-verified .tb-dot { background-color: #16a34a; }

    .travel-bookings-shell .tb-status-completed { background-color: #f8fafc; border-color: #cbd5e1; color: #475569; }
    .travel-bookings-shell .tb-status-completed .tb-dot { background-color: #64748b; }

    .travel-bookings-shell .tb-status-cancelled { background-color: #fef2f2; border-color: #fecaca; color: #b91c1c; }
    .travel-bookings-shell .tb-status-cancelled .tb-dot { background-color: #dc2626; }

    .travel-bookings-shell .tb-files {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 4px;
        font-size: 11.5px;
        color: var(--tb-text-muted);
        white-space: nowrap;
    }

    .travel-bookings-shell .tb-files i {
        font-size: 12px;
        line-height: 1;
    }

    .travel-bookings-shell .tb-meta {
        font-size: 11.5px;
        color: var(--tb-text-muted);
    }
</style>
@endpush

@section('content')
@php
    $statusOptions = [
        'confirmed' => 'Confirmed',
        'ticket_issued' => 'Ticket issued',
        'verified' => 'Verified',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    $statusMetaMap = [
        'confirmed' => ['label' => 'Confirmed', 'class' => 'tb-status-confirmed'],
        'partially_issued' => ['label' => 'Partially issued', 'class' => 'tb-status-partial'],
        'ticket_issued' => ['label' => 'Ticket issued', 'class' => 'tb-status-issued'],
        'verified' => ['label' => 'Verified', 'class' => 'tb-status-verified'],
        'completed' => ['label' => 'Completed', 'class' => 'tb-status-completed'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'tb-status-cancelled'],
    ];
@endphp

<div class="container-fluid px-3 py-4 travel-bookings-shell">
    {{-- Header --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="min-w-0">
            <h1 class="tb-page-title mb-1">Daftar Booking Perjalanan (Confirmed Bookings)</h1>
            <p class="tb-page-subtitle mb-0">Booking yang telah dikonfirmasi dan menunggu issued tiket dari rekanan vendor.</p>
        </div>
        <div class="flex-shrink-0">
            <a href="{{ route('travel.requests.index') }}" class="btn tb-btn tb-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Antrean Travel</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Filter & Search Panel --}}
    <div class="tb-card p-3 mb-4">
        <form method="GET" action="{{ route('travel.bookings.index') }}" class="row g-2 g-md-3 align-items-end">
            <input type="hidden" name="per_page" value="{{ $perPage }}">
            <div class="col-12 col-md-3">
                <label class="form-label tb-filter-label">Status Booking</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    @foreach($statusOptions as $value => $label)
                        <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-7">
                <label class="form-label tb-filter-label">Cari</label>
                <input type="text" name="search" class="form-control" placeholder="No. Booking / No. Permintaan / Vendor / Penumpang..." value="{{ request('search') }}">
            </div>
            <div class="col-12 col-md-2 d-flex align-items-center gap-2">
                <button type="submit" class="btn tb-btn tb-btn-quiet flex-grow-1">
                    <i class="bi bi-funnel"></i>
                    <span>Filter</span>
                </button>
                @if(request()->filled('status') || request()->filled('search'))
                    <a href="{{ route('travel.bookings.index', ['per_page' => $perPage]) }}" class="btn tb-btn tb-btn-quiet px-2" title="Reset Filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="tb-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle tb-table">
                <thead>
                    <tr>
                        <th>No. Booking</th>
                        <th>Tanggal Booking</th>
                        <th>No. Permintaan</th>
                        <th>Jenis Pengajuan</th>
                        <th>Requestor</th>
                        <th>Vendor</th>
                        <th>Penumpang</th>
                        <th class="text-end">Total Biaya</th>
                        <th>Status</th>
                        <th class="text-end tb-col-action">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        @php
                            $requestorName = $booking->travelRequest?->creator?->employee?->full_name
                                ?? $booking->travelRequest?->spd?->creator?->employee?->full_name
                                ?? $booking->travelRequest?->spd?->employee?->full_name
                                ?? $booking->travelRequest?->spds?->first()?->employee?->full_name
                                ?? '-';

                            $statusMeta = $statusMetaMap[$booking->status]
                                ?? ['label' => ucfirst(str_replace('_', ' ', (string) $booking->status)), 'class' => 'tb-status-completed'];
                        @endphp
                        <tr>
                            <td>
                                <span class="tb-booking-no">{{ $booking->booking_number }}</span>
                            </td>
                            <td class="tb-tabular">
                                @if($booking->created_at)
                                    <span style="color: var(--tb-text-primary);">{{ $booking->created_at->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('travel.requests.show', $booking->travelRequest) }}" class="tb-req-link">
                                    {{ $booking->travelRequest->request_number }}
                                </a>
                            </td>
                            <td class="tb-source text-nowrap">
                                @if($booking->travelRequest->source_type === 'spd')
                                    <span class="badge bg-info text-dark">SPD</span>
                                @else
                                    <span class="badge bg-secondary">Proyek</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-medium" style="color: var(--tb-text-primary);">{{ $requestorName }}</div>
                            </td>
                            <td>
                                <div class="tb-vendor">{{ $booking->vendor->name }}</div>
                            </td>
                            <td class="text-nowrap tb-tabular" style="color: var(--tb-text-secondary);">
                                {{ $booking->travelRequest->passengers->count() }} orang
                            </td>
                            <td class="text-end">
                                <span class="tb-amount">Rp {{ number_format($booking->total_actual_amount, 0, ',', '.') }}</span>
                            </td>
                            <td>
                                <span class="tb-status-pill {{ $statusMeta['class'] }}">
                                    <span class="tb-dot"></span>
                                    <span>{{ $statusMeta['label'] }}</span>
                                </span>
                                @if($booking->tickets->count() > 0)
                                    <div>
                                        <span class="tb-files tb-tabular">
                                            <i class="bi bi-file-earmark-check"></i>{{ $booking->tickets->count() }} berkas
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="text-end tb-col-action">
                                <a href="{{ route('travel.bookings.show', $booking) }}" class="btn btn-outline-primary tb-action-btn">Detail & Verifikasi</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5" style="color: var(--tb-text-muted);">
                                Belum ada booking perjalanan terkonfirmasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Dynamic Server-Side Pagination Footer --}}
        <div class="bg-white py-3 px-3 border-top">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                {{-- Left: Record count information & Show Entries dropdown --}}
                <div class="d-flex flex-wrap align-items-center justify-content-center gap-3">
                    <div class="text-muted small tb-tabular">
                        @if($bookings->total() > 0)
                            Showing {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ $bookings->total() }} records
                        @else
                            Showing 0–0 of 0 records
                        @endif
                    </div>

                    <form method="GET" action="{{ route('travel.bookings.index') }}" class="d-inline-flex align-items-center gap-2">
                        @foreach(request()->except(['per_page', 'page']) as $k => $v)
                            @if(filled($v))
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <label for="per_page_select" class="small text-muted text-nowrap mb-0">Show</label>
                        <select name="per_page" id="per_page_select" class="form-select form-select-sm tb-tabular" style="width: auto; min-width: 64px;" onchange="this.form.submit()">
                            @foreach([5, 10, 25, 50, 100] as $opt)
                                <option value="{{ $opt }}" {{ $perPage == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span class="small text-muted text-nowrap">entries</span>
                    </form>
                </div>

                {{-- Right: Navigation controls (Previous, Page Numbers, Next) --}}
                <div>
                    <nav aria-label="Travel Bookings Pagination">
                        <ul class="pagination pagination-sm mb-0 tb-tabular">
                            {{-- Previous Page Link --}}
                            @if ($bookings->onFirstPage())
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link">Previous</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $bookings->previousPageUrl() }}" rel="prev">Previous</a>
                                </li>
                            @endif

                            {{-- Numbered Page Links --}}
                            @if ($bookings->lastPage() <= 1)
                                <li class="page-item active" aria-current="page"><span class="page-link">1</span></li>
                            @else
                                @foreach ($bookings->onEachSide(1)->links()->elements as $element)
                                    @if (is_string($element))
                                        <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                                    @endif

                                    @if (is_array($element))
                                        @foreach ($element as $page => $url)
                                            @if ($page == $bookings->currentPage())
                                                <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                                            @else
                                                <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                                            @endif
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif

                            {{-- Next Page Link --}}
                            @if ($bookings->hasMorePages())
                                <li class="page-item">
                                    <a class="page-link" href="{{ $bookings->nextPageUrl() }}" rel="next">Next</a>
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
