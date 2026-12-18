@extends('layouts.app')

@section('title', 'Cost Levels — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .cost-levels-shell {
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

    .cost-levels-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Page Header */
    .cost-levels-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .cost-levels-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .cost-levels-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .cost-levels-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .cost-levels-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .cost-levels-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .cost-levels-shell .ed-count-chip {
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
    .cost-levels-shell .ed-btn {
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

    .cost-levels-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .cost-levels-shell .ed-btn-sm {
        height: 30px;
        padding: 0 8px;
        font-size: 12px;
        border-radius: 6px;
    }

    .cost-levels-shell .ed-btn-sm i { font-size: 13px; }

    .cost-levels-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .cost-levels-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .cost-levels-shell .ed-btn-primary:active {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
    }

    .cost-levels-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .cost-levels-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .cost-levels-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .cost-levels-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .cost-levels-shell .ed-btn-outline-red {
        background-color: var(--ed-surface);
        border-color: #FECACA;
        color: #B91C1C;
    }

    .cost-levels-shell .ed-btn-outline-red:hover {
        background-color: #FEF2F2;
        border-color: #FCA5A5;
        color: #991B1B;
    }

    .cost-levels-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* Alert */
    .cost-levels-shell .ed-alert-success {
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

    .cost-levels-shell .ed-alert-body {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Card */
    .cost-levels-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .cost-levels-shell .ed-card:last-child { margin-bottom: 0; }

    .cost-levels-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .cost-levels-shell .ed-card-title-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .cost-levels-shell .ed-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .cost-levels-shell .ed-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
    }

    .cost-levels-shell .ed-scroll-hint.is-visible { display: inline-flex; }

    /* Status pills */
    .cost-levels-shell .ed-pill {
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

    .cost-levels-shell .ed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .cost-levels-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .cost-levels-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .cost-levels-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .cost-levels-shell .ed-pill-slate .ed-dot { background: #64748B; }

    /* Table */
    .cost-levels-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .cost-levels-shell .ed-table {
        width: 100%;
        min-width: 860px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .cost-levels-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 10px 10px;
        border-bottom: 1px solid var(--ed-border);
        line-height: 1.3;
        vertical-align: middle;
    }

    .cost-levels-shell .ed-table tbody td {
        padding: 11px 10px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .cost-levels-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .cost-levels-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .cost-levels-shell .ed-level-name {
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-text-primary);
        white-space: nowrap;
    }

    .cost-levels-shell .ed-amount {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-text-primary);
        white-space: nowrap;
    }

    .cost-levels-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .cost-levels-shell .ed-table thead th.ed-col-sticky-action { background: var(--ed-surface-muted); }
    .cost-levels-shell .ed-table tbody tr:hover td.ed-col-sticky-action { background: #F8FAFC; }

    .cost-levels-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .cost-levels-shell .ed-empty {
        padding: 48px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .cost-levels-shell .ed-empty i.ed-empty-icon {
        display: block;
        font-size: 30px;
        color: #94A3B8;
        margin-bottom: 10px;
    }

    .cost-levels-shell .ed-empty-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin-bottom: 4px;
    }

    .cost-levels-shell .ed-empty-desc {
        font-size: 13px;
        color: var(--ed-text-secondary);
        margin: 0 0 16px;
    }

    /* Footer / Pagination */
    .cost-levels-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface);
    }

    .cost-levels-shell .cl-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .cost-levels-shell .cl-pagination .page-link {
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

    .cost-levels-shell .cl-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .cost-levels-shell .cl-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .cost-levels-shell .cl-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    .cost-levels-shell .cl-pagination .ed-page-ellipsis {
        display: inline-flex;
        align-items: center;
        height: 32px;
        padding: 0 4px;
        font-size: 13px;
        color: var(--ed-text-muted);
        user-select: none;
    }

    @media (max-width: 575.98px) {
        .cost-levels-shell .ed-page-header .ed-btn { width: 100%; }
        .cost-levels-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
        .cost-levels-shell .ed-card-header,
        .cost-levels-shell .ed-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 cost-levels-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Master Data</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Cost Levels</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Cost Levels</h1>
                <span class="ed-count-chip">{{ $costLevels->total() }} Levels</span>
            </div>
            <p class="ed-page-subtitle">
                Manage employee travel cost levels and daily meal and allowance rates.
            </p>
        </div>

        @can('cost-level.create')
            <a href="{{ route('cost-levels.create') }}" class="ed-btn ed-btn-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Add Cost Level</span>
            </a>
        @endcan
    </div>

    @if(session('success'))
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
                <h2 class="ed-card-title">Travel Cost Level Rates</h2>

                @if($costLevels->total() > 0)
                    <form method="GET" action="{{ route('cost-levels.index') }}" class="d-inline-flex align-items-center gap-2">
                        <label for="costLevelsPerPage" style="font-size: 12.5px; color: var(--ed-text-secondary); margin: 0;">Show</label>
                        <select
                            id="costLevelsPerPage"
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

            <span class="ed-scroll-hint" id="costLevelsScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll horizontally to view all columns</span>
            </span>
        </div>

        @if($costLevels->count())
            <div class="ed-table-wrap" id="costLevelsTableWrap">
                <table class="ed-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 20px;">Cost Level</th>
                            <th class="text-end">Meals Domestic</th>
                            <th class="text-end">Allowance Domestic</th>
                            <th class="text-end">Meals International</th>
                            <th class="text-end">Allowance International</th>
                            <th>Status</th>
                            <th class="ed-col-sticky-action">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($costLevels as $costLevel)
                            <tr>
                                <td style="padding-left: 20px;">
                                    <span class="ed-level-name">{{ $costLevel->name }}</span>
                                </td>

                                <td class="text-end">
                                    <span class="ed-amount ed-mono">Rp {{ number_format($costLevel->meals_domestic, 0, ',', '.') }}</span>
                                </td>

                                <td class="text-end">
                                    <span class="ed-amount ed-mono">Rp {{ number_format($costLevel->allowance_domestic, 0, ',', '.') }}</span>
                                </td>

                                <td class="text-end">
                                    <span class="ed-amount ed-mono">${{ number_format($costLevel->meals_international, 2, '.', ',') }}</span>
                                </td>

                                <td class="text-end">
                                    <span class="ed-amount ed-mono">${{ number_format($costLevel->allowance_international, 2, '.', ',') }}</span>
                                </td>

                                <td>
                                    @if($costLevel->is_active)
                                        <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Active</span></span>
                                    @else
                                        <span class="ed-pill ed-pill-slate"><span class="ed-dot"></span><span>Inactive</span></span>
                                    @endif
                                </td>

                                <td class="ed-col-sticky-action">
                                    <div class="ed-action-group">
                                        @can('cost-level.view')
                                            <a href="{{ route('cost-levels.show', $costLevel) }}" class="ed-btn ed-btn-sm ed-btn-outline-blue" title="View cost level" aria-label="View cost level">
                                                <i class="bi bi-eye"></i>
                                                <span>View</span>
                                            </a>
                                        @endcan

                                        @can('cost-level.update')
                                            <a href="{{ route('cost-levels.edit', $costLevel) }}" class="ed-btn ed-btn-sm ed-btn-quiet" title="Edit cost level" aria-label="Edit cost level">
                                                <i class="bi bi-pencil"></i>
                                                <span>Edit</span>
                                            </a>
                                        @endcan

                                        @can('cost-level.delete')
                                            <form action="{{ route('cost-levels.destroy', $costLevel) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="ed-btn ed-btn-sm ed-btn-outline-red"
                                                    title="Delete cost level"
                                                    aria-label="Delete cost level"
                                                    onclick="return confirm('Are you sure you want to delete this Cost Level?');"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                    <span>Delete</span>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ed-empty">
                <i class="bi bi-layers ed-empty-icon"></i>
                <div class="ed-empty-title">No Cost Levels Found</div>
                <p class="ed-empty-desc">No cost levels have been created yet.</p>

                @can('cost-level.create')
                    <a href="{{ route('cost-levels.create') }}" class="ed-btn ed-btn-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>Add Cost Level</span>
                    </a>
                @endcan
            </div>
        @endif

        @if($costLevels->total() > 0)
            <div class="ed-card-footer">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                    <div class="text-muted ed-mono" style="font-size: 12px;">
                        Showing {{ $costLevels->firstItem() }}–{{ $costLevels->lastItem() }} of {{ $costLevels->total() }} cost levels
                    </div>

                    @if($costLevels->hasPages())
                        @php
                            $currentPage = $costLevels->currentPage();
                            $lastPage = $costLevels->lastPage();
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
                        <nav class="cl-pagination" aria-label="Cost Level pagination">
                            <ul class="pagination pagination-sm">
                                @if ($costLevels->onFirstPage())
                                    <li class="page-item disabled" aria-disabled="true">
                                        <span class="page-link">Previous</span>
                                    </li>
                                @else
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $costLevels->previousPageUrl() }}" rel="prev">Previous</a>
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
                                        <li class="page-item"><a class="page-link" href="{{ $costLevels->url($item) }}">{{ $item }}</a></li>
                                    @endif
                                @endforeach

                                @if ($costLevels->hasMorePages())
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $costLevels->nextPageUrl() }}" rel="next">Next</a>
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
    const wrap = document.getElementById('costLevelsTableWrap');
    const hint = document.getElementById('costLevelsScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        hint.classList.toggle('is-visible', wrap.scrollWidth > wrap.clientWidth + 2);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
