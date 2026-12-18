@extends('layouts.app')

@section('title', 'Central Travel Queue')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
    .travel-queue-shell {
        --tq-bg: #f5f7fb;
        --tq-surface: #ffffff;
        --tq-surface-muted: #f8fafc;
        --tq-border: #e2e8f0;
        --tq-border-strong: #cbd5e1;
        --tq-text-primary: #0f172a;
        --tq-text-secondary: #475569;
        --tq-text-muted: #64748b;
        --tq-accent: #2563eb;
        --tq-accent-soft: #eff6ff;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--tq-text-primary);
    }

    .travel-queue-shell .tq-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .travel-queue-shell .tq-tabular {
        font-variant-numeric: tabular-nums;
    }

    .travel-queue-shell .tq-page-title {
        font-size: 22px;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: -0.015em;
        color: var(--tq-text-primary);
    }

    .travel-queue-shell .tq-page-subtitle {
        font-size: 13px;
        line-height: 1.5;
        color: var(--tq-text-secondary);
    }

    .travel-queue-shell .tq-btn {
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

    .travel-queue-shell .tq-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .travel-queue-shell .tq-btn-sm {
        height: 28px;
        padding: 0 7px;
        font-size: 12px;
        border-radius: 6px;
        gap: 4px;
    }

    .travel-queue-shell .tq-btn-sm i {
        font-size: 13px;
    }

    .travel-queue-shell .tq-btn-quiet {
        background-color: var(--tq-surface);
        border: 1px solid var(--tq-border-strong);
        color: var(--tq-text-secondary);
    }

    .travel-queue-shell .tq-btn-quiet:hover {
        background-color: var(--tq-surface-muted);
        border-color: #94a3b8;
        color: var(--tq-text-primary);
    }

    .travel-queue-shell .tq-spd-counter {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 12px;
        background-color: var(--tq-surface);
        border: 1px solid var(--tq-border);
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        color: var(--tq-text-secondary);
        white-space: nowrap;
    }

    .travel-queue-shell .tq-spd-counter i {
        font-size: 15px;
        color: var(--tq-text-muted);
        line-height: 1;
    }

    .travel-queue-shell .tq-card {
        background-color: var(--tq-surface);
        border: 1px solid var(--tq-border);
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .travel-queue-shell .tq-filter-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--tq-text-muted);
        margin-bottom: 6px;
    }

    .travel-queue-shell .form-select,
    .travel-queue-shell .form-control {
        height: 36px;
        min-height: 36px;
        border-color: var(--tq-border-strong);
        border-radius: 8px;
        font-size: 13px;
        line-height: 1.4;
        color: var(--tq-text-primary);
        padding-top: 6px;
        padding-bottom: 6px;
    }

    .travel-queue-shell .form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        padding-left: 10px;
        padding-right: 24px;
    }

    .travel-queue-shell .form-select-sm {
        height: 30px;
        min-height: 30px;
        font-size: 12px;
        border-radius: 6px;
        padding-top: 3px;
        padding-bottom: 3px;
    }

    .travel-queue-shell .form-select:focus,
    .travel-queue-shell .form-control:focus {
        border-color: var(--tq-accent);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .travel-queue-shell .tq-table {
        margin-bottom: 0;
    }

    @media (max-width: 991.98px) {
        .travel-queue-shell .tq-table {
            min-width: 780px;
        }
    }

    .travel-queue-shell .tq-table thead th {
        font-size: 11.5px;
        font-weight: 500;
        color: var(--tq-text-muted);
        background-color: var(--tq-surface-muted);
        border-bottom: 1px solid var(--tq-border);
        padding: 10px 8px;
        white-space: nowrap;
    }

    .travel-queue-shell .tq-table tbody td {
        padding: 10px 8px;
        font-size: 12.5px;
        border-bottom: 1px solid var(--tq-border);
        vertical-align: middle;
    }

    @media (min-width: 1400px) {
        .travel-queue-shell .tq-table thead th {
            font-size: 12px;
            padding: 10px 12px;
        }
        .travel-queue-shell .tq-table tbody td {
            padding: 11px 12px;
            font-size: 13px;
        }
    }

    .travel-queue-shell .tq-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .travel-queue-shell .tq-req-link {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12.5px;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        color: var(--tq-accent);
        text-decoration: none;
        white-space: nowrap;
    }

    .travel-queue-shell .tq-req-link:hover {
        text-decoration: underline;
    }

    .travel-queue-shell .tq-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        background-color: var(--tq-surface-muted);
        border: 1px solid var(--tq-border);
        color: var(--tq-text-secondary);
        white-space: nowrap;
    }

    .travel-queue-shell .tq-tag i {
        font-size: 12px;
        color: var(--tq-text-muted);
        line-height: 1;
    }

    .travel-queue-shell .tq-tag-spd {
        background-color: var(--tq-accent-soft);
        border-color: #dbeafe;
        color: #1d4ed8;
    }

    .travel-queue-shell .tq-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        border: 1px solid var(--tq-border);
        background-color: var(--tq-surface-muted);
        color: var(--tq-text-secondary);
        white-space: nowrap;
    }

    .travel-queue-shell .tq-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }

    .travel-queue-shell .tq-status-pending { background-color: #fffbeb; border-color: #fde68a; color: #b45309; }
    .travel-queue-shell .tq-status-pending .tq-dot { background-color: #d97706; }

    .travel-queue-shell .tq-status-inquiry { background-color: #eef2ff; border-color: #c7d2fe; color: #3730a3; }
    .travel-queue-shell .tq-status-inquiry .tq-dot { background-color: #4f46e5; }

    .travel-queue-shell .tq-status-quoted { background-color: #ecfeff; border-color: #a5f3fc; color: #0e7490; }
    .travel-queue-shell .tq-status-quoted .tq-dot { background-color: #0891b2; }

    .travel-queue-shell .tq-status-approved { background-color: #f0fdfa; border-color: #99f6e4; color: #0f766e; }
    .travel-queue-shell .tq-status-approved .tq-dot { background-color: #0d9488; }

    .travel-queue-shell .tq-status-booked { background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
    .travel-queue-shell .tq-status-booked .tq-dot { background-color: #2563eb; }

    .travel-queue-shell .tq-status-issued { background-color: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
    .travel-queue-shell .tq-status-issued .tq-dot { background-color: #16a34a; }

    .travel-queue-shell .tq-status-completed { background-color: #f8fafc; border-color: #cbd5e1; color: #475569; }
    .travel-queue-shell .tq-status-completed .tq-dot { background-color: #64748b; }

    .travel-queue-shell .tq-status-cancelled { background-color: #fef2f2; border-color: #fecaca; color: #b91c1c; }
    .travel-queue-shell .tq-status-cancelled .tq-dot { background-color: #dc2626; }
</style>
@endpush

@section('content')
@php
    $hasActiveFilters = request()->filled('status')
        || request()->filled('source_type')
        || request()->filled('project_id')
        || request()->filled('search');
@endphp

<div class="container-fluid px-3 px-md-4 py-4 travel-queue-shell">
    {{-- 1. Header & Action Toolbar --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div class="min-w-0">
            <h1 class="tq-page-title mb-1">Antrean Permintaan Perjalanan (Travel Queue)</h1>
            <p class="tq-page-subtitle mb-0">Antrean terpusat untuk permintaan perjalanan dari SPD Approved dan Pengajuan Proyek.</p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            @can('mergeSpds', \App\Models\Travel\TravelRequest::class)
                <span class="tq-spd-counter tq-tabular">
                    <i class="bi bi-ticket-perforated"></i>
                    <span>{{ $availableSpdCount ?? $mergeableSpds->count() }} SPD Available</span>
                </span>
            @endcan
            @can('create', \App\Models\Travel\TravelRequest::class)
                <a href="{{ route('travel.requests.create') }}" class="btn tq-btn tq-btn-quiet">
                    <i class="bi bi-plus-lg"></i>
                    <span>Travel Project</span>
                </a>
            @endcan
            @can('mergeSpds', \App\Models\Travel\TravelRequest::class)
                <button type="button" class="btn btn-primary tq-btn" data-bs-toggle="modal" data-bs-target="#mergeSpdsModal">
                    <i class="bi bi-plus-lg"></i>
                    <span>SPD Request Travel</span>
                </button>
            @endcan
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
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- 2. Panel Filter --}}
    <div class="tq-card p-3 mb-4">
        <form method="GET" action="{{ route('travel.requests.index') }}" class="row g-2 g-md-3 align-items-end">
            <input type="hidden" name="per_page" value="{{ $perPage }}">
            <div class="col-6 col-md-2">
                <label class="form-label tq-filter-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="in_inquiry" {{ request('status') === 'in_inquiry' ? 'selected' : '' }}>In Inquiry</option>
                    <option value="quoted" {{ request('status') === 'quoted' ? 'selected' : '' }}>Quoted</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved / Selected</option>
                    <option value="booked" {{ request('status') === 'booked' ? 'selected' : '' }}>Booked</option>
                    <option value="ticket_issued" {{ request('status') === 'ticket_issued' ? 'selected' : '' }}>Ticket Issued</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label tq-filter-label">Sumber</label>
                <select name="source_type" class="form-select">
                    <option value="">Semua Sumber</option>
                    <option value="spd" {{ request('source_type') === 'spd' ? 'selected' : '' }}>SPD Approved</option>
                    <option value="project" {{ request('source_type') === 'project' ? 'selected' : '' }}>Project Request</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label tq-filter-label">Proyek</label>
                <select name="project_id" class="form-select">
                    <option value="">Semua Proyek</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" {{ request('project_id') == $p->id ? 'selected' : '' }}>{{ $p->cost_center ?? '' }} - {{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label tq-filter-label">Cari</label>
                <input type="text" name="search" class="form-control" placeholder="No. Permintaan / Rute / Nama..." value="{{ request('search') }}">
            </div>
            <div class="col-12 col-md-2 d-flex align-items-center gap-2">
                <button type="submit" class="btn tq-btn tq-btn-quiet flex-grow-1">
                    <i class="bi bi-funnel"></i>
                    <span>Filter</span>
                </button>
                @if($hasActiveFilters)
                    <a href="{{ route('travel.requests.index', ['per_page' => $perPage]) }}" class="btn tq-btn tq-btn-quiet px-2" title="Reset Filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- 3. Tabel Antrean --}}
    <div class="tq-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle tq-table">
                <thead>
                    <tr>
                        <th class="ps-3">No. Permintaan</th>
                        <th>Project / Dept</th>
                        <th>Requestor</th>
                        <th>Sumber</th>
                        <th>Penumpang</th>
                        <th>Layanan</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($travelRequests as $tr)
                        @php
                            $requestorName = $tr->creator?->employee?->full_name
                                ?? $tr->spd?->creator?->employee?->full_name
                                ?? $tr->spd?->employee?->full_name
                                ?? $tr->spds?->first()?->employee?->full_name
                                ?? '-';

                            $statusMeta = [
                                'pending' => ['label' => 'Pending', 'class' => 'tq-status-pending'],
                                'in_inquiry' => ['label' => 'In Inquiry', 'class' => 'tq-status-inquiry'],
                                'quoted' => ['label' => 'Quoted', 'class' => 'tq-status-quoted'],
                                'approved' => ['label' => 'Approved', 'class' => 'tq-status-approved'],
                                'booked' => ['label' => 'Booked', 'class' => 'tq-status-booked'],
                                'ticket_issued' => ['label' => 'Ticket Issued', 'class' => 'tq-status-issued'],
                                'completed' => ['label' => 'Completed', 'class' => 'tq-status-completed'],
                                'cancelled' => ['label' => 'Cancelled', 'class' => 'tq-status-cancelled'],
                            ][$tr->status] ?? ['label' => ucwords(str_replace('_', ' ', $tr->status)), 'class' => 'tq-status-completed'];
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('travel.requests.show', $tr) }}" class="tq-req-link">
                                    {{ $tr->request_number }}
                                </a>
                            </td>
                            <td>
                                @if($tr->project)
                                    <div class="fw-medium text-dark">{{ $tr->project->name }}</div>
                                @elseif($tr->source_type === 'spd' && $tr->spd?->employee?->division)
                                    <div class="fw-medium text-dark">{{ $tr->spd->employee->division->name }}</div>
                                @elseif($tr->creator?->employee?->division)
                                    <div class="fw-medium text-dark">{{ $tr->creator->employee->division->name }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="text-dark">{{ $requestorName }}</span>
                            </td>
                            <td class="text-nowrap">
                                @if($tr->source_type === 'spd')
                                    <span class="tq-tag tq-tag-spd">SPD</span>
                                @else
                                    <span class="tq-tag">Proyek</span>
                                @endif
                            </td>
                            <td class="text-nowrap tq-tabular" style="color: var(--tq-text-secondary);">
                                <i class="bi bi-people me-1" style="color: var(--tq-text-muted);"></i>{{ $tr->passengers->count() }} Orang
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @if($tr->need_flight || ($tr->spd && $tr->spd->transportation === 'plane'))
                                        <span class="tq-tag" title="Pesawat"><i class="bi bi-airplane"></i>Pesawat</span>
                                    @elseif($tr->spd && $tr->spd->transportation === 'train')
                                        <span class="tq-tag" title="Kereta"><i class="bi bi-train-front"></i>Kereta</span>
                                    @elseif($tr->spd && $tr->spd->transportation === 'bus')
                                        <span class="tq-tag" title="Bus"><i class="bi bi-bus-front"></i>Bus</span>
                                    @elseif($tr->spd && $tr->spd->transportation === 'ship')
                                        <span class="tq-tag" title="Kapal"><i class="bi bi-tsunami"></i>Kapal</span>
                                    @endif
                                    @if($tr->need_hotel)
                                        <span class="tq-tag" title="Hotel"><i class="bi bi-building"></i>Hotel</span>
                                    @endif
                                    @if($tr->need_local_transport || ($tr->spd && $tr->spd->transportation === 'car'))
                                        <span class="tq-tag" title="Transport"><i class="bi bi-car-front"></i>Transport</span>
                                    @endif
                                    @if(!$tr->need_flight && !$tr->need_hotel && !$tr->need_local_transport && (!$tr->spd || empty($tr->spd->transportation)))
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <span class="tq-status-pill {{ $statusMeta['class'] }}">
                                    <span class="tq-dot"></span>
                                    <span>{{ $statusMeta['label'] }}</span>
                                </span>
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('travel.requests.show', $tr) }}" class="btn btn-outline-primary tq-btn tq-btn-sm">
                                        <i class="bi bi-eye"></i>
                                        <span>Detail</span>
                                    </a>
                                    @can('delete', $tr)
                                        <form method="POST" action="{{ route('travel.requests.destroy', $tr) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus Permintaan Perjalanan {{ $tr->request_number }} (Sumber: {{ $tr->source_type === 'spd' ? 'SPD' : 'Proyek' }})?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger tq-btn tq-btn-sm" title="Hapus Permintaan">
                                                <i class="bi bi-trash"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5" style="color: var(--tq-text-muted);">
                                Belum ada permintaan perjalanan dalam antrean.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 4. Dynamic Pagination --}}
        <div class="bg-white py-3 px-3 border-top">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <form method="GET" action="{{ route('travel.requests.index') }}" class="d-inline-flex align-items-center gap-2">
                        @foreach(request()->except(['per_page', 'page']) as $k => $v)
                            @if(filled($v))
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <label for="per_page_select" class="small text-muted text-nowrap mb-0">Show</label>
                        <select name="per_page" id="per_page_select" class="form-select form-select-sm tq-tabular" style="width: auto;" onchange="this.form.submit()">
                            @foreach([5, 10, 25, 50, 100] as $opt)
                                <option value="{{ $opt }}" {{ $perPage == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span class="small text-muted text-nowrap">entries</span>
                    </form>

                    <div class="text-muted small tq-tabular">
                        @if($travelRequests->total() > 0)
                            Showing {{ $travelRequests->firstItem() }}–{{ $travelRequests->lastItem() }} of {{ $travelRequests->total() }} records
                        @else
                            Showing 0–0 of 0 records
                        @endif
                    </div>
                </div>

                <div>
                    <nav aria-label="Travel Queue Pagination">
                        <ul class="pagination pagination-sm mb-0 tq-tabular">
                            {{-- Previous Page Link --}}
                            @if ($travelRequests->onFirstPage())
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link">Previous</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $travelRequests->previousPageUrl() }}" rel="prev">Previous</a>
                                </li>
                            @endif

                            {{-- Numbered Page Links --}}
                            @if ($travelRequests->lastPage() <= 1)
                                <li class="page-item active" aria-current="page"><span class="page-link">1</span></li>
                            @else
                                @foreach ($travelRequests->onEachSide(1)->links()->elements as $element)
                                    @if (is_string($element))
                                        <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                                    @endif

                                    @if (is_array($element))
                                        @foreach ($element as $page => $url)
                                            @if ($page == $travelRequests->currentPage())
                                                <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                                            @else
                                                <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                                            @endif
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif

                            {{-- Next Page Link --}}
                            @if ($travelRequests->hasMorePages())
                                <li class="page-item">
                                    <a class="page-link" href="{{ $travelRequests->nextPageUrl() }}" rel="next">Next</a>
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

@can('mergeSpds', \App\Models\Travel\TravelRequest::class)
<div class="modal fade" id="mergeSpdsModal" tabindex="-1" aria-labelledby="mergeSpdsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <form method="POST" action="{{ route('travel.requests.merge-spds') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="mergeSpdsModalLabel">Form SPD Request Travel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Pilih satu atau beberapa SPD berstatus <strong>Approved</strong> (dapat berasal dari proyek, departemen, rute, tanggal, maupun rencana tiket PP / One Way yang berbeda) untuk digabungkan ke dalam satu Travel Request.
                </p>
                @if(isset($mergeableSpds) && $mergeableSpds->count() > 0)
                    <div class="table-responsive border rounded mb-3" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 40px;" class="text-center">Pilih</th>
                                    <th>No. SPD</th>
                                    <th>Karyawan</th>
                                    <th>Proyek</th>
                                    <th>Rute</th>
                                    <th>Jadwal</th>
                                    <th>Rencana Tiket</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($mergeableSpds as $mSpd)
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" name="spd_ids[]" value="{{ $mSpd->id }}" class="form-check-input" id="merge_spd_{{ $mSpd->id }}">
                                        </td>
                                        <td><label for="merge_spd_{{ $mSpd->id }}" class="fw-semibold mb-0 cursor-pointer">{{ $mSpd->spd_number }}</label></td>
                                        <td>{{ $mSpd->employee?->full_name ?? '-' }}</td>
                                        <td>{{ $mSpd->project?->name ?? '-' }}</td>
                                        <td class="small">{{ $mSpd->from }} &rarr; {{ $mSpd->destination }}</td>
                                        <td class="small text-nowrap">
                                            {{ $mSpd->date_departure?->format('d/m/Y') }}
                                            @if(($mSpd->ticket_booking_plan ?? 'pp') !== 'one_way' && $mSpd->date_return)
                                                - {{ $mSpd->date_return?->format('d/m/Y') }}
                                            @endif
                                        </td>
                                        <td>
                                            @if(($mSpd->ticket_booking_plan ?? 'pp') === 'one_way')
                                                <span class="badge bg-warning text-dark">One Way</span>
                                            @else
                                                <span class="badge bg-info text-dark">PP</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">Catatan Penggabungan (Opsional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan untuk tim vendor atau dokumentasi internal..."></textarea>
                    </div>
                @else
                    <div class="alert alert-info mb-0">
                        Tidak ada SPD Approved yang tersedia untuk digabungkan saat ini (semua SPD Approved sudah diproses dalam Travel Request aktif).
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                @if(isset($mergeableSpds) && $mergeableSpds->count() > 0)
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-diagram-3 me-1"></i> Gabungkan SPD Terpilih
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
@endcan
@endsection
