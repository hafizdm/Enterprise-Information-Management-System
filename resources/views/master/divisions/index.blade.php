@extends('layouts.app')

@section('title', 'Divisions — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .divisions-index-shell {
        --ed-bg: #F4F6F9;
        --ed-surface: #FFFFFF;
        --ed-surface-muted: #F8FAFC;
        --ed-border: #E2E8F0;
        --ed-border-strong: #CBD5E1;
        --ed-navy: #142B4A;
        --ed-action: #2563EB;
        --ed-action-hover: #1D4ED8;
        --ed-text-primary: #0F172A;
        --ed-text-secondary: #475569;
        --ed-text-muted: #64748B;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ed-text-primary);
        max-width: 1440px;
    }

    .divisions-index-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-variant-numeric: tabular-nums;
    }

    .divisions-index-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    .divisions-index-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .divisions-index-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    .divisions-index-shell .ed-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 4px;
    }

    .divisions-index-shell .ed-page-title {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.25;
    }

    .divisions-index-shell .ed-count-chip {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
    }

    .divisions-index-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    .divisions-index-shell .ed-btn {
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
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .divisions-index-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .divisions-index-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .divisions-index-shell .ed-btn-row {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 30px;
        padding: 0 10px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 6px;
        border: 1px solid var(--ed-border);
        background: var(--ed-surface);
        color: var(--ed-text-secondary);
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .divisions-index-shell .ed-btn-row:hover {
        background: var(--ed-surface-muted);
        border-color: var(--ed-border-strong);
        color: var(--ed-text-primary);
    }

    .divisions-index-shell .ed-btn-row-edit:hover {
        border-color: #BFDBFE;
        background: #EFF6FF;
        color: var(--ed-action-hover);
    }

    .divisions-index-shell .ed-btn-row-danger {
        color: #B91C1C;
    }

    .divisions-index-shell .ed-btn-row-danger:hover {
        background: #FEF2F2;
        border-color: #FECACA;
        color: #991B1B;
    }

    .divisions-index-shell .ed-alert {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        border-radius: 8px;
        border: 1px solid #BBF7D0;
        background: #F0FDF4;
        color: #166534;
        font-size: 13.5px;
        margin-bottom: 16px;
    }

    .divisions-index-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .divisions-index-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .divisions-index-shell .ed-card-title-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .divisions-index-shell .ed-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .divisions-index-shell .ed-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
    }

    .divisions-index-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .divisions-index-shell .ed-table {
        width: 100%;
        min-width: 820px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .divisions-index-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 14px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .divisions-index-shell .ed-table tbody td {
        padding: 12px 14px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .divisions-index-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .divisions-index-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .divisions-index-shell .ed-code-chip {
        display: inline-block;
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-navy);
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        padding: 3px 8px;
        line-height: 1.3;
        white-space: nowrap;
    }

    .divisions-index-shell .ed-division-name {
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .divisions-index-shell .ed-desc-text {
        color: var(--ed-text-secondary);
        font-size: 13px;
        line-height: 1.45;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        max-width: 400px;
    }

    .divisions-index-shell .ed-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.3;
        white-space: nowrap;
    }

    .divisions-index-shell .ed-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .divisions-index-shell .ed-status-active {
        background: #ECFDF5;
        color: #15803D;
        border: 1px solid #BBF7D0;
    }

    .divisions-index-shell .ed-status-active .ed-status-dot {
        background: #16A34A;
    }

    .divisions-index-shell .ed-status-inactive {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        border: 1px solid var(--ed-border);
    }

    .divisions-index-shell .ed-status-inactive .ed-status-dot {
        background: #94A3B8;
    }

    .divisions-index-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -8px rgba(15, 23, 42, 0.14);
        z-index: 2;
        text-align: right;
    }

    .divisions-index-shell .ed-table thead th.ed-col-sticky-action { background: var(--ed-surface-muted); }
    .divisions-index-shell .ed-table tbody tr:hover td.ed-col-sticky-action { background: #F8FAFC; }

    .divisions-index-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .divisions-index-shell .ed-empty {
        padding: 48px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .divisions-index-shell .ed-empty i.ed-empty-icon {
        display: block;
        font-size: 30px;
        color: #94A3B8;
        margin-bottom: 10px;
    }

    .divisions-index-shell .ed-empty-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin-bottom: 4px;
    }

    .divisions-index-shell .ed-empty-desc {
        font-size: 13px;
        color: var(--ed-text-secondary);
        margin: 0 0 16px;
    }

    .divisions-index-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface);
    }

    .divisions-index-shell .div-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .divisions-index-shell .div-pagination .page-link {
        height: 32px;
        min-width: 32px;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        text-decoration: none;
    }

    .divisions-index-shell .div-pagination .page-link:hover {
        background: var(--ed-surface-muted);
        border-color: var(--ed-border-strong);
        color: var(--ed-text-primary);
    }

    .divisions-index-shell .div-pagination .page-item.active .page-link {
        background: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .divisions-index-shell .div-pagination .page-item.disabled .page-link {
        color: #94A3B8;
        background: var(--ed-surface-muted);
        border-color: var(--ed-border);
        pointer-events: none;
    }

    .divisions-index-shell .div-pagination .ed-page-ellipsis {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 32px;
        padding: 0 4px;
        font-size: 13px;
        font-weight: 600;
        color: var(--ed-text-muted);
        user-select: none;
    }

    @media (max-width: 575.98px) {
        .divisions-index-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
        .divisions-index-shell .ed-page-header .ed-btn {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 divisions-index-shell">

    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Master Data</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Divisions</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Divisions</h1>
                <span class="ed-count-chip ed-mono">
                    {{ number_format($divisions->total()) }} {{ $divisions->total() === 1 ? 'Division' : 'Divisions' }}
                </span>
            </div>
            <p class="ed-page-subtitle">Manage company divisions, codes, and operational status.</p>
        </div>

        <a href="{{ route('divisions.create') }}" class="ed-btn ed-btn-primary">
            <i class="bi bi-plus-lg"></i>
            <span>Add Division</span>
        </a>
    </div>

    @if(session('success'))
        <div class="ed-alert alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="font-size: 11px;"></button>
        </div>
    @endif

    <div class="ed-card">
        <div class="ed-card-header">
            <div class="ed-card-title-group">
                <h2 class="ed-card-title">Division Directory</h2>

                @if($divisions->total() > 0)
                    <form method="GET" action="{{ route('divisions.index') }}" class="d-inline-flex align-items-center gap-2">
                        <label for="divisionsPerPage" style="font-size: 12.5px; color: var(--ed-text-secondary); margin: 0;">Show</label>
                        <select
                            id="divisionsPerPage"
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

            <span class="ed-scroll-hint" id="divisionsScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll horizontally to view all columns</span>
            </span>
        </div>

        @if($divisions->count() > 0)
            <div class="ed-table-wrap" id="divisionsTableWrap">
                <table class="ed-table">
                    <thead>
                        <tr>
                            <th style="width: 56px; padding-left: 20px;">No.</th>
                            <th style="width: 130px;">Code</th>
                            <th style="min-width: 190px;">Division</th>
                            <th style="min-width: 240px;">Description</th>
                            <th style="width: 115px;">Status</th>
                            <th class="ed-col-sticky-action" style="padding-right: 20px; width: 210px;">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($divisions as $index => $division)
                            <tr>
                                <td class="ed-mono" style="padding-left: 20px; color: var(--ed-text-muted);">
                                    {{ $divisions->firstItem() !== null ? $divisions->firstItem() + $index : $index + 1 }}
                                </td>

                                <td>
                                    <span class="ed-code-chip">{{ $division->code }}</span>
                                </td>

                                <td>
                                    <div class="ed-division-name">{{ $division->name }}</div>
                                </td>

                                <td>
                                    @if($division->description)
                                        <span class="ed-desc-text" title="{{ $division->description }}">{{ $division->description }}</span>
                                    @else
                                        <span style="color: var(--ed-text-muted);">—</span>
                                    @endif
                                </td>

                                <td>
                                    @if($division->is_active)
                                        <span class="ed-status-pill ed-status-active">
                                            <span class="ed-status-dot"></span>
                                            <span>Active</span>
                                        </span>
                                    @else
                                        <span class="ed-status-pill ed-status-inactive">
                                            <span class="ed-status-dot"></span>
                                            <span>Inactive</span>
                                        </span>
                                    @endif
                                </td>

                                <td class="ed-col-sticky-action" style="padding-right: 20px;">
                                    <div class="ed-action-group">
                                        <a
                                            href="{{ route('divisions.show', $division) }}"
                                            class="ed-btn-row"
                                            title="View division"
                                            aria-label="View {{ $division->name }}"
                                        >
                                            <i class="bi bi-eye"></i>
                                            <span>View</span>
                                        </a>

                                        <a
                                            href="{{ route('divisions.edit', $division) }}"
                                            class="ed-btn-row ed-btn-row-edit"
                                            title="Edit division"
                                            aria-label="Edit {{ $division->name }}"
                                        >
                                            <i class="bi bi-pencil"></i>
                                            <span>Edit</span>
                                        </a>

                                        <form
                                            action="{{ route('divisions.destroy', $division) }}"
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Are you sure you want to delete this division?');"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="ed-btn-row ed-btn-row-danger"
                                                title="Delete division"
                                                aria-label="Delete {{ $division->name }}"
                                            >
                                                <i class="bi bi-trash"></i>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ed-empty">
                <i class="bi bi-diagram-3 ed-empty-icon"></i>
                <div class="ed-empty-title">No Divisions Found</div>
                <p class="ed-empty-desc">There are currently no division records in the directory.</p>
                <a href="{{ route('divisions.create') }}" class="ed-btn ed-btn-primary">
                    <i class="bi bi-plus-lg"></i>
                    <span>Add First Division</span>
                </a>
            </div>
        @endif

        @if($divisions->total() > 0)
            @php
                $currentPage = $divisions->currentPage();
                $lastPage = $divisions->lastPage();
                if ($lastPage <= 6) {
                    $windowStart = 1;
                    $windowEnd = $lastPage;
                    $showTrailingEllipsis = false;
                } elseif ($currentPage <= 4) {
                    $windowStart = 1;
                    $windowEnd = 5;
                    $showTrailingEllipsis = true;
                } elseif ($currentPage >= $lastPage - 3) {
                    $windowStart = $lastPage - 4;
                    $windowEnd = $lastPage;
                    $showTrailingEllipsis = false;
                } else {
                    $windowStart = $currentPage - 2;
                    $windowEnd = $currentPage + 2;
                    $showTrailingEllipsis = true;
                }
            @endphp
            <div class="ed-card-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div style="font-size: 12.5px; color: var(--ed-text-secondary);">
                    Showing
                    <span class="ed-mono" style="font-weight: 600; color: var(--ed-text-primary);">{{ number_format($divisions->firstItem()) }}–{{ number_format($divisions->lastItem()) }}</span>
                    of
                    <span class="ed-mono" style="font-weight: 600; color: var(--ed-text-primary);">{{ number_format($divisions->total()) }}</span>
                    {{ $divisions->total() === 1 ? 'division' : 'divisions' }}
                </div>

                @if($divisions->hasPages())
                    <nav class="div-pagination" aria-label="Division pagination">
                        <ul class="pagination pagination-sm">
                            <li class="page-item {{ $divisions->onFirstPage() ? 'disabled' : '' }}">
                                @if($divisions->onFirstPage())
                                    <span class="page-link">Previous</span>
                                @else
                                    <a class="page-link" href="{{ $divisions->previousPageUrl() }}" rel="prev">Previous</a>
                                @endif
                            </li>

                            @if($windowStart > 1)
                                <li class="page-item">
                                    <a class="page-link ed-mono" href="{{ $divisions->url(1) }}">1</a>
                                </li>
                            @endif

                            @for($page = $windowStart; $page <= $windowEnd; $page++)
                                <li class="page-item {{ $page === $currentPage ? 'active' : '' }}">
                                    @if($page === $currentPage)
                                        <span class="page-link ed-mono">{{ $page }}</span>
                                    @else
                                        <a class="page-link ed-mono" href="{{ $divisions->url($page) }}">{{ $page }}</a>
                                    @endif
                                </li>
                            @endfor

                            @if($showTrailingEllipsis && $windowEnd < $lastPage)
                                <li class="page-item disabled" aria-hidden="true">
                                    <span class="ed-page-ellipsis">...</span>
                                </li>
                                <li class="page-item">
                                    <a class="page-link ed-mono" href="{{ $divisions->url($lastPage) }}">{{ $lastPage }}</a>
                                </li>
                            @endif

                            <li class="page-item {{ !$divisions->hasMorePages() ? 'disabled' : '' }}">
                                @if($divisions->hasMorePages())
                                    <a class="page-link" href="{{ $divisions->nextPageUrl() }}" rel="next">Next</a>
                                @else
                                    <span class="page-link">Next</span>
                                @endif
                            </li>
                        </ul>
                    </nav>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('divisionsTableWrap');
    const hint = document.getElementById('divisionsScrollHint');

    function syncScrollHint() {
        if (!wrap || !hint) return;
        hint.style.display = wrap.scrollWidth > wrap.clientWidth + 2 ? 'inline-flex' : 'none';
    }

    syncScrollHint();
    window.addEventListener('resize', syncScrollHint);
});
</script>
@endpush
