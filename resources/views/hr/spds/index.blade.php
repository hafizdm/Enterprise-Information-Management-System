@extends('layouts.app')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .spd-index-shell {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
    }

    .spd-index-shell .si-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Page Header */
    .spd-index-shell .si-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .spd-index-shell .si-page-title {
        font-size: 21px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.3;
        color: #0f172a;
        margin: 0 0 4px 0;
    }

    .spd-index-shell .si-page-subtitle {
        font-size: 13px;
        color: #64748b;
        line-height: 1.5;
        margin: 0;
    }

    /* Buttons — Aligned with EIMS Standard */
    .spd-index-shell .si-btn {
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

    .spd-index-shell .si-btn-primary {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .spd-index-shell .si-btn-primary:hover {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    .spd-index-shell .si-btn-primary:active {
        background-color: #1e40af;
        border-color: #1e40af;
        color: #ffffff;
    }

    .spd-index-shell .si-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* Compact Action Buttons in Table */
    .spd-index-shell .si-action-btn {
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

    .spd-index-shell .si-action-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .spd-index-shell .si-action-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    .spd-index-shell .si-action-btn-blue {
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .spd-index-shell .si-action-btn-blue:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1e40af;
    }

    .spd-index-shell .si-action-btn-danger {
        border-color: #fecaca;
        color: #b91c1c;
    }

    .spd-index-shell .si-action-btn-danger:hover {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #991b1b;
    }

    /* Surface Card */
    .spd-index-shell .si-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }

    .spd-index-shell .si-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .spd-index-shell .si-card-title-group {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .spd-index-shell .si-card-title {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
        line-height: 1.4;
    }

    .spd-index-shell .si-count-chip {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 2px 10px;
        white-space: nowrap;
    }

    .spd-index-shell .si-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #64748b;
    }

    .spd-index-shell .si-scroll-hint.is-visible {
        display: inline-flex;
    }

    /* Pills (8px dot signature) */
    .spd-index-shell .si-pill {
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

    .spd-index-shell .si-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .spd-index-shell .si-pill-green { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .spd-index-shell .si-pill-green .si-dot { background: #16a34a; }
    .spd-index-shell .si-pill-amber { background: #fffbeb; color: #b45309; border-color: #fde68a; }
    .spd-index-shell .si-pill-amber .si-dot { background: #d97706; }
    .spd-index-shell .si-pill-red { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .spd-index-shell .si-pill-red .si-dot { background: #dc2626; }
    .spd-index-shell .si-pill-slate { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
    .spd-index-shell .si-pill-slate .si-dot { background: #64748b; }

    .spd-index-shell .si-days-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 11.5px;
        font-weight: 500;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 2px 8px;
        white-space: nowrap;
    }

    /* Data Table */
    .spd-index-shell .si-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .spd-index-shell .si-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .spd-index-shell .si-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        padding: 10px 12px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        vertical-align: middle;
    }

    .spd-index-shell .si-table tbody td {
        padding: 11px 12px;
        font-size: 13px;
        color: #0f172a;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .spd-index-shell .si-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .spd-index-shell .si-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .spd-index-shell .si-spd-link {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12.5px;
        font-weight: 600;
        color: #2563eb;
        text-decoration: none;
        white-space: nowrap;
    }

    .spd-index-shell .si-spd-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }

    .spd-index-shell .si-col-employee {
        min-width: 145px;
        font-weight: 600;
        color: #0f172a;
    }

    .spd-index-shell .si-col-costcenter {
        min-width: 155px;
        font-size: 12.5px;
        color: #475569;
    }

    .spd-index-shell .si-col-route {
        min-width: 105px;
        color: #334155;
    }

    .spd-index-shell .si-col-date {
        white-space: nowrap;
        font-size: 12.5px;
        color: #334155;
    }

    .spd-index-shell .si-col-amount {
        white-space: nowrap;
        text-align: right;
        font-weight: 600;
        color: #0f172a;
    }

    .spd-index-shell .si-col-sticky-action {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 16px !important;
    }

    .spd-index-shell .si-table thead th.si-col-sticky-action {
        background: #f8fafc;
    }

    .spd-index-shell .si-table tbody tr:hover td.si-col-sticky-action {
        background: #f8fafc;
    }

    /* Empty State */
    .spd-index-shell .si-empty {
        padding: 48px 20px;
        text-align: center;
    }

    .spd-index-shell .si-empty-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        margin-bottom: 12px;
    }

    /* Footer / Pagination */
    .spd-index-shell .si-card-footer {
        padding: 12px 20px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .spd-index-shell .pagination {
        gap: 4px;
        margin: 0;
    }

    .spd-index-shell .page-link {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12.5px;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 7px !important;
        padding: 5px 10px;
        line-height: 1.3;
    }

    .spd-index-shell .page-item.active .page-link {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .spd-index-shell .page-item.disabled .page-link {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        color: #94a3b8;
    }

    @media (max-width: 575.98px) {
        .spd-index-shell .si-page-header .si-btn {
            width: 100%;
        }

        .spd-index-shell .si-card-header,
        .spd-index-shell .si-card-footer {
            padding: 12px 16px;
        }
    }
</style>
@endpush

@section('content')

<div class="spd-index-shell">

    {{-- Page Header --}}
    <div class="si-page-header">
        <div>
            <h1 class="si-page-title">SPD Management</h1>
            <p class="si-page-subtitle">Manage employee business trip requests</p>
        </div>

        @can('spd.create')
            <a href="{{ route('spds.create') }}" class="si-btn si-btn-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Create SPD</span>
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 10px; font-size: 13px;">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px; font-size: 13px;">
            <i class="bi bi-exclamation-circle me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- SPD Table Card --}}
    <div class="si-card">
        <div class="si-card-header">
            <div class="si-card-title-group">
                <h2 class="si-card-title">Business Trip Requests</h2>
                <span class="si-count-chip">
                    {{ $spds->total() }} SPD request{{ $spds->total() != 1 ? 's' : '' }}
                </span>
            </div>

            <span class="si-scroll-hint" id="spdScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll table horizontally to view all columns</span>
            </span>
        </div>

        <div class="si-table-wrap" id="spdTableWrap">
            <table class="si-table" id="spdTable">
                <thead>
                    <tr>
                        <th style="width: 48px; padding-left: 20px;">#</th>
                        <th>No. SPD</th>
                        <th>Employee</th>
                        <th>NIK</th>
                        <th>Cost Center</th>
                        <th>From</th>
                        <th>Destination</th>
                        <th>Departure</th>
                        <th>Return</th>
                        <th class="text-center">Days</th>
                        <th class="text-end">Balance Received</th>
                        <th>Status</th>
                        <th class="si-col-sticky-action">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($spds as $spd)
                        @php
                            [$statusLabel, $statusCls] = match ($spd->status) {
                                'pending_manager' => ['Pending Manager', 'si-pill-amber'],
                                'pending_document' => ['Pending Cost Control', 'si-pill-amber'],
                                'approved' => ['Approved', 'si-pill-green'],
                                'rejected' => ['Rejected', 'si-pill-red'],
                                default => [ucfirst(str_replace('_', ' ', $spd->status)), 'si-pill-slate'],
                            };
                        @endphp
                        <tr>
                            <td class="si-mono text-muted" style="padding-left: 20px;">
                                {{ $spds->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <a href="{{ route('spds.show', $spd) }}" class="si-spd-link">
                                    {{ $spd->spd_number }}
                                </a>
                            </td>

                            <td class="si-col-employee">
                                {{ $spd->employee->full_name }}
                            </td>

                            <td class="si-mono text-muted" style="white-space: nowrap; font-size: 12.5px;">
                                {{ $spd->employee->nik ?? '-' }}
                            </td>

                            <td class="si-col-costcenter">
                                {{ $spd->project->cost_center ?? '-' }}
                            </td>

                            <td class="si-col-route">
                                {{ $spd->from }}
                            </td>

                            <td class="si-col-route">
                                {{ $spd->destination }}
                            </td>

                            <td class="si-col-date si-mono">
                                {{ $spd->date_departure->format('d M Y') }}
                            </td>

                            <td class="si-col-date si-mono">
                                {{ $spd->date_return->format('d M Y') }}
                            </td>

                            <td class="text-center">
                                <span class="si-days-chip">
                                    {{ $spd->total_days }} {{ $spd->total_days == 1 ? 'day' : 'days' }}
                                </span>
                            </td>

                            <td class="si-col-amount si-mono">
                                Rp {{ number_format($spd->balance_received, 0, ',', '.') }}
                            </td>

                            <td>
                                <span class="si-pill {{ $statusCls }}">
                                    <span class="si-dot"></span>
                                    <span>{{ $statusLabel }}</span>
                                </span>
                            </td>

                            <td class="si-col-sticky-action">
                                <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                    <a
                                        href="{{ route('spds.show', $spd) }}"
                                        class="si-action-btn si-action-btn-blue"
                                        title="View SPD"
                                        aria-label="View SPD {{ $spd->spd_number }}"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <a
                                        href="{{ route('spds.pdf', $spd) }}"
                                        class="si-action-btn si-action-btn-danger"
                                        target="_blank"
                                        title="Download PDF"
                                        aria-label="Download PDF {{ $spd->spd_number }}"
                                    >
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>

                                    @if ($spd->status === 'pending_manager')
                                        @can('spd.delete')
                                            <form
                                                action="{{ route('spds.destroy', $spd) }}"
                                                method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Are you sure you want to delete this SPD? The employee SPD limit will be returned.');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="si-action-btn si-action-btn-danger"
                                                    title="Delete SPD"
                                                    aria-label="Delete SPD {{ $spd->spd_number }}"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13">
                                <div class="si-empty">
                                    <div class="si-empty-icon">
                                        <i class="bi bi-file-earmark-text"></i>
                                    </div>
                                    <h3 class="mb-1" style="font-size: 15px; font-weight: 600; color: #0f172a;">
                                        No SPD requests found
                                    </h3>
                                    <p class="mb-0 text-muted" style="font-size: 13px;">
                                        There are no business trip requests available yet.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($spds->hasPages())
            <div class="si-card-footer">
                <small class="text-muted si-mono" style="font-size: 12px;">
                    Showing <strong class="text-dark">{{ $spds->firstItem() }}</strong> to
                    <strong class="text-dark">{{ $spds->lastItem() }}</strong> of
                    <strong class="text-dark">{{ $spds->total() }}</strong> results
                </small>

                <nav aria-label="SPD pagination">
                    <ul class="pagination pagination-sm">
                        @if ($spds->onFirstPage())
                            <li class="page-item disabled">
                                <span class="page-link"><i class="bi bi-chevron-left"></i></span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $spds->previousPageUrl() }}" aria-label="Previous">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                        @endif

                        @foreach ($spds->getUrlRange(max(1, $spds->currentPage() - 2), min($spds->lastPage(), $spds->currentPage() + 2)) as $page => $url)
                            @if ($page == $spds->currentPage())
                                <li class="page-item active" aria-current="page">
                                    <span class="page-link">{{ $page }}</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                </li>
                            @endif
                        @endforeach

                        @if ($spds->hasMorePages())
                            <li class="page-item">
                                <a class="page-link" href="{{ $spds->nextPageUrl() }}" aria-label="Next">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        @else
                            <li class="page-item disabled">
                                <span class="page-link"><i class="bi bi-chevron-right"></i></span>
                            </li>
                        @endif
                    </ul>
                </nav>
            </div>
        @endif
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('spdTableWrap');
    const hint = document.getElementById('spdScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        const overflows = wrap.scrollWidth > wrap.clientWidth + 2;
        hint.classList.toggle('is-visible', overflows);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>

@endsection
