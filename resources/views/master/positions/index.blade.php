@extends('layouts.app')

@section('title', 'Positions — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .positions-index-shell {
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
        -webkit-font-smoothing: antialiased;
    }

    .positions-index-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Page Header */
    .positions-index-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .positions-index-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .positions-index-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .positions-index-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .positions-index-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .positions-index-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .positions-index-shell .ed-count-chip {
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

    /* Buttons */
    .positions-index-shell .ed-btn {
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

    .positions-index-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .positions-index-shell .ed-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .positions-index-shell .ed-btn-sm i { font-size: 13px; }

    .positions-index-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .positions-index-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .positions-index-shell .ed-btn-primary:active {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
    }

    .positions-index-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .positions-index-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .positions-index-shell .ed-btn-outline-red {
        background-color: var(--ed-surface);
        border-color: #FECACA;
        color: #B91C1C;
    }

    .positions-index-shell .ed-btn-outline-red:hover {
        background-color: #FEF2F2;
        border-color: #FCA5A5;
        color: #991B1B;
    }

    .positions-index-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* Alert */
    .positions-index-shell .ed-alert-success {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        margin-bottom: 20px;
        font-size: 13px;
        color: #15803D;
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
        border-radius: 8px;
    }

    .positions-index-shell .ed-alert-body {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Card */
    .positions-index-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .positions-index-shell .ed-card:last-child { margin-bottom: 0; }

    .positions-index-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .positions-index-shell .ed-card-title-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .positions-index-shell .ed-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .positions-index-shell .ed-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
    }

    .positions-index-shell .ed-scroll-hint.is-visible { display: inline-flex; }

    /* Table */
    .positions-index-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .positions-index-shell .ed-table {
        width: 100%;
        min-width: 780px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .positions-index-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 14px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .positions-index-shell .ed-table tbody td {
        padding: 12px 14px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .positions-index-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .positions-index-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .positions-index-shell .ed-position-name {
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .positions-index-shell .ed-div-chip {
        display: inline-block;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        padding: 3px 9px;
        line-height: 1.3;
        white-space: nowrap;
    }

    .positions-index-shell .ed-description {
        font-size: 13px;
        color: var(--ed-text-secondary);
        line-height: 1.45;
        max-width: 380px;
        overflow-wrap: break-word;
    }

    .positions-index-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .positions-index-shell .ed-table thead th.ed-col-sticky-action { background: var(--ed-surface-muted); }
    .positions-index-shell .ed-table tbody tr:hover td.ed-col-sticky-action { background: #F8FAFC; }

    .positions-index-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .positions-index-shell .ed-empty {
        padding: 48px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .positions-index-shell .ed-empty i.ed-empty-icon {
        display: block;
        font-size: 30px;
        color: #94A3B8;
        margin-bottom: 10px;
    }

    .positions-index-shell .ed-empty-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin-bottom: 4px;
    }

    .positions-index-shell .ed-empty-desc {
        font-size: 13px;
        color: var(--ed-text-secondary);
        margin: 0 0 16px;
    }

    /* Footer / Pagination */
    .positions-index-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface);
    }

    .positions-index-shell .pos-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .positions-index-shell .pos-pagination .page-link {
        min-width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 10px;
        border: 1px solid var(--ed-border-strong);
        border-radius: 6px !important;
        background: var(--ed-surface);
        color: #334155;
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12.5px;
        font-weight: 500;
        line-height: 1;
        text-decoration: none;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .positions-index-shell .pos-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .positions-index-shell .pos-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .positions-index-shell .pos-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    .positions-index-shell .pos-pagination .ed-page-ellipsis {
        display: inline-flex;
        align-items: center;
        height: 32px;
        padding: 0 4px;
        font-size: 13px;
        color: var(--ed-text-muted);
        user-select: none;
    }

    @media (max-width: 575.98px) {
        .positions-index-shell .ed-page-header .ed-btn { width: 100%; }
        .positions-index-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
        .positions-index-shell .ed-card-header,
        .positions-index-shell .ed-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 positions-index-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Master Data</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Positions</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Positions</h1>
                <span class="ed-count-chip">{{ $positions->total() }} Positions</span>
            </div>
            <p class="ed-page-subtitle">
                Manage employee positions, division assignments, and role descriptions.
            </p>
        </div>

        <a href="{{ route('positions.create') }}" class="ed-btn ed-btn-primary">
            <i class="bi bi-plus-lg"></i>
            <span>Add Position</span>
        </a>
    </div>

    @if (session('success'))
        <div class="ed-alert-success alert-dismissible fade show" role="alert">
            <div class="ed-alert-body">
                <i class="bi bi-check-circle"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="ed-card">
        <div class="ed-card-header">
            <div class="ed-card-title-group">
                <h2 class="ed-card-title">Position Directory</h2>

                @if($positions->total() > 0)
                    <form method="GET" action="{{ route('positions.index') }}" class="d-inline-flex align-items-center gap-2">
                        <label for="positionsPerPage" style="font-size: 12.5px; color: var(--ed-text-secondary); margin: 0;">Show</label>
                        <select
                            id="positionsPerPage"
                            name="per_page"
                            class="ed-mono"
                            style="height: 30px; font-size: 12.5px; font-weight: 500; color: var(--ed-text-primary); background: var(--ed-surface); border: 1px solid var(--ed-border-strong); border-radius: 6px; padding: 0 8px; cursor: pointer;"
                            onchange="this.form.submit()"
                        >
                            @foreach(($allowedPerPage ?? [10, 25, 50, 100]) as $opt)
                                <option value="{{ $opt }}" @selected(($perPage ?? 10) == $opt)>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>

            <span class="ed-scroll-hint" id="positionsScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll horizontally to view all columns</span>
            </span>
        </div>

        <div class="ed-table-wrap" id="positionsTableWrap">
            <table class="ed-table">
                <thead>
                    <tr>
                        <th style="padding-left: 20px; width: 64px;">No.</th>
                        <th>Position</th>
                        <th>Division</th>
                        <th>Description</th>
                        <th class="ed-col-sticky-action">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($positions as $index => $position)
                        <tr>
                            <td class="ed-mono" style="padding-left: 20px; color: var(--ed-text-muted); font-size: 12.5px;">
                                {{ $positions->firstItem() !== null ? $positions->firstItem() + $index : $index + 1 }}
                            </td>

                            <td>
                                <span class="ed-position-name">{{ $position->name }}</span>
                            </td>

                            <td>
                                @if ($position->division)
                                    <span class="ed-div-chip">{{ $position->division->name }}</span>
                                @else
                                    <span style="color: var(--ed-text-muted);">—</span>
                                @endif
                            </td>

                            <td>
                                @if ($position->description)
                                    <div class="ed-description">{{ $position->description }}</div>
                                @else
                                    <span style="color: var(--ed-text-muted);">—</span>
                                @endif
                            </td>

                            <td class="ed-col-sticky-action">
                                <div class="ed-action-group">
                                    <a href="{{ route('positions.edit', $position) }}" class="ed-btn ed-btn-sm ed-btn-quiet" title="Edit position" aria-label="Edit position">
                                        <i class="bi bi-pencil"></i>
                                        <span>Edit</span>
                                    </a>

                                    <form
                                        action="{{ route('positions.destroy', $position) }}"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Are you sure you want to delete this position?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ed-btn ed-btn-sm ed-btn-outline-red" title="Delete position" aria-label="Delete position">
                                            <i class="bi bi-trash"></i>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="ed-empty">
                                    <i class="bi bi-person-badge ed-empty-icon"></i>
                                    <div class="ed-empty-title">No Position Found</div>
                                    <p class="ed-empty-desc">There are currently no position records.</p>
                                    <a href="{{ route('positions.create') }}" class="ed-btn ed-btn-primary">
                                        <i class="bi bi-plus-lg"></i>
                                        <span>Add First Position</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($positions->total() > 0)
            <div class="ed-card-footer">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                    <div class="text-muted ed-mono" style="font-size: 12px;">
                        Showing {{ $positions->firstItem() }}–{{ $positions->lastItem() }} of {{ $positions->total() }} positions
                    </div>

                    @if ($positions->hasPages())
                        @php
                            $currentPage = $positions->currentPage();
                            $lastPage = $positions->lastPage();
                            if ($lastPage <= 6) {
                                $pageItems = range(1, $lastPage);
                            } elseif ($currentPage <= 4) {
                                $pageItems = [1, 2, 3, 4, 5, '...', $lastPage];
                            } elseif ($currentPage >= $lastPage - 3) {
                                $pageItems = [1, '...', $lastPage - 4, $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
                            } else {
                                $pageItems = [$currentPage - 2, $currentPage - 1, $currentPage, $currentPage + 1, $currentPage + 2, '...', $lastPage];
                            }
                        @endphp
                        <nav class="pos-pagination" aria-label="Position pagination">
                            <ul class="pagination pagination-sm">
                                @if ($positions->onFirstPage())
                                    <li class="page-item disabled" aria-disabled="true">
                                        <span class="page-link">Previous</span>
                                    </li>
                                @else
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $positions->previousPageUrl() }}" rel="prev">Previous</a>
                                    </li>
                                @endif

                                @foreach ($pageItems as $item)
                                    @if ($item === '...')
                                        <li class="page-item disabled" aria-disabled="true">
                                            <span class="ed-page-ellipsis">...</span>
                                        </li>
                                    @elseif ($item == $currentPage)
                                        <li class="page-item active" aria-current="page"><span class="page-link">{{ $item }}</span></li>
                                    @else
                                        <li class="page-item"><a class="page-link" href="{{ $positions->url($item) }}">{{ $item }}</a></li>
                                    @endif
                                @endforeach

                                @if ($positions->hasMorePages())
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $positions->nextPageUrl() }}" rel="next">Next</a>
                                    </li>
                                @else
                                    <li class="page-item disabled" aria-disabled="true">
                                        <span class="page-link">Next</span>
                                    </li>
                                @endif
                            </ul>
                        </nav>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('positionsTableWrap');
    const hint = document.getElementById('positionsScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        hint.classList.toggle('is-visible', wrap.scrollWidth > wrap.clientWidth + 2);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
