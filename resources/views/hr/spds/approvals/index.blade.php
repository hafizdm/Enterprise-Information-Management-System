@extends('layouts.app')

@section('title', 'SPD Approvals — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .spd-approvals-shell {
        --ed-navy: #142B4A;
        --ed-action: #2563EB;
        --ed-action-hover: #1D4ED8;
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
        max-width: 1440px;
    }

    .spd-approvals-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }

    /* Breadcrumb */
    .spd-approvals-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    .spd-approvals-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    .spd-approvals-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    .spd-approvals-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    /* Page Header */
    .spd-approvals-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .spd-approvals-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .spd-approvals-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .spd-approvals-shell .ed-page-subtitle {
        font-size: 13.5px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .spd-approvals-shell .ed-count-chip {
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
    .spd-approvals-shell .ed-btn {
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

    .spd-approvals-shell .ed-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .spd-approvals-shell .ed-btn-sm i {
        font-size: 13px;
        line-height: 1;
    }

    .spd-approvals-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .spd-approvals-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .spd-approvals-shell .ed-btn-outline-red {
        background-color: var(--ed-surface);
        border-color: #FECACA;
        color: #B91C1C;
    }

    .spd-approvals-shell .ed-btn-outline-red:hover {
        background-color: #FEF2F2;
        border-color: #FCA5A5;
        color: #991B1B;
    }

    .spd-approvals-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* Alerts */
    .spd-approvals-shell .ed-alert {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        margin-bottom: 16px;
        font-size: 13px;
        border-radius: 8px;
    }

    .spd-approvals-shell .ed-alert-body {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .spd-approvals-shell .ed-alert-success {
        color: #15803D;
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
    }

    .spd-approvals-shell .ed-alert-danger {
        color: #991B1B;
        background: #FEF2F2;
        border: 1px solid #FECACA;
    }

    /* Card */
    .spd-approvals-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .spd-approvals-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        background: var(--ed-surface);
    }

    .spd-approvals-shell .ed-card-title-group {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .spd-approvals-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .spd-approvals-shell .ed-card-subtitle {
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin: 0;
    }

    /* Status pills */
    .spd-approvals-shell .ed-pill {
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

    .spd-approvals-shell .ed-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .spd-approvals-shell .ed-pill-blue { background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE; }
    .spd-approvals-shell .ed-pill-blue .ed-dot { background: #2563EB; }
    .spd-approvals-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .spd-approvals-shell .ed-pill-amber .ed-dot { background: #D97706; }
    .spd-approvals-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .spd-approvals-shell .ed-pill-slate .ed-dot { background: #64748B; }

    /* Table */
    .spd-approvals-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .spd-approvals-shell .ed-table {
        width: 100%;
        min-width: 1040px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .spd-approvals-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 14px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .spd-approvals-shell .ed-table tbody td {
        padding: 12px 14px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .spd-approvals-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .spd-approvals-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .spd-approvals-shell .ed-emp-name {
        font-size: 13.5px;
        font-weight: 400;
        color: var(--ed-text-primary);
        white-space: nowrap;
        line-height: 1.35;
    }

    .spd-approvals-shell .ed-sub-meta {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        margin-top: 2px;
        white-space: nowrap;
    }

    .spd-approvals-shell .ed-amount {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-navy);
        white-space: nowrap;
    }

    .spd-approvals-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .spd-approvals-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .spd-approvals-shell .ed-table thead th.ed-col-sticky-action {
        background: var(--ed-surface-muted);
    }

    .spd-approvals-shell .ed-table tbody tr:hover td.ed-col-sticky-action {
        background: #F8FAFC;
    }

    /* Empty State */
    .spd-approvals-shell .ed-empty {
        padding: 44px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .spd-approvals-shell .ed-empty i.ed-empty-icon {
        display: block;
        font-size: 30px;
        color: #94A3B8;
        margin-bottom: 10px;
    }

    .spd-approvals-shell .ed-empty-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin-bottom: 4px;
    }

    .spd-approvals-shell .ed-empty-desc {
        font-size: 13px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    /* Footer & Pagination */
    .spd-approvals-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .spd-approvals-shell .spd-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .spd-approvals-shell .spd-pagination .page-link {
        min-width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 8px;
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
    }

    .spd-approvals-shell .spd-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .spd-approvals-shell .spd-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .spd-approvals-shell .spd-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    @media (max-width: 575.98px) {
        .spd-approvals-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 spd-approvals-shell">
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span>/</span>
        <span>SPD</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">SPD Approvals</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">SPD Approvals</h1>
                <span class="ed-count-chip">{{ number_format($spds->total(), 0, ',', '.') }} Pending</span>
            </div>
            <p class="ed-page-subtitle">
                Review business trip requests that require your approval.
            </p>
        </div>

        <div>
            <span class="ed-pill ed-pill-amber">
                <span class="ed-dot"></span>
                <span>Awaiting Action</span>
            </span>
        </div>
    </div>

    @if (session('success'))
        <div class="ed-alert ed-alert-success alert-dismissible fade show" role="alert">
            <div class="ed-alert-body">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="ed-alert ed-alert-danger alert-dismissible fade show" role="alert">
            <div class="ed-alert-body">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="ed-card">
        <div class="ed-card-header">
            <div class="ed-card-title-group">
                <h2 class="ed-card-title">Pending SPD Approvals</h2>
                <p class="ed-card-subtitle">
                    {{ $spds->total() }} request{{ $spds->total() != 1 ? 's' : '' }} require{{ $spds->total() == 1 ? 's' : '' }} your approval.
                </p>
            </div>
            <span class="ed-count-chip">
                {{ $spds->total() }} Request{{ $spds->total() !== 1 ? 's' : '' }}
            </span>
        </div>

        @if ($spds->count())
            <div class="ed-table-wrap">
                <table class="ed-table">
                    <thead>
                        <tr>
                            <th class="ps-3 text-center" style="width: 52px;">#</th>
                            <th>Employee</th>
                            <th>NIK</th>
                            <th>Project</th>
                            <th>Cost Center</th>
                            <th>Destination</th>
                            <th>Travel Date</th>
                            <th class="text-end">Balance Received</th>
                            <th>Approval Stage</th>
                            <th class="ed-col-sticky-action">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($spds as $spd)
                            <tr>
                                <td class="ps-3 text-center text-muted ed-mono">
                                    {{ $spds->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="ed-emp-name">{{ $spd->employee->full_name }}</div>
                                </td>

                                <td class="ed-mono text-secondary" style="white-space: nowrap;">
                                    {{ $spd->employee->nik ?? '-' }}
                                </td>

                                <td>
                                    <div class="fw-medium">{{ $spd->project->name }}</div>
                                </td>

                                <td class="ed-mono text-secondary" style="white-space: nowrap;">
                                    {{ $spd->project->cost_center ?? '-' }}
                                </td>

                                <td style="white-space: nowrap;">
                                    {{ $spd->destination }}
                                </td>

                                <td>
                                    <div class="ed-mono" style="white-space: nowrap;">
                                        {{ $spd->date_departure->format('d M Y') }}
                                    </div>
                                    <div class="ed-sub-meta ed-mono">
                                        to {{ $spd->date_return->format('d M Y') }}
                                    </div>
                                </td>

                                <td class="text-end ed-mono ed-amount">
                                    Rp {{ number_format($spd->balance_received, 0, ',', '.') }}
                                </td>

                                <td>
                                    @if ($spd->status === 'pending_manager')
                                        <span class="ed-pill ed-pill-amber">
                                            <span class="ed-dot"></span>
                                            <span>Manager Approval</span>
                                        </span>
                                    @elseif ($spd->status === 'pending_document')
                                        <span class="ed-pill ed-pill-blue">
                                            <span class="ed-dot"></span>
                                            <span>Cost Control Approval</span>
                                        </span>
                                    @else
                                        <span class="ed-pill ed-pill-slate">
                                            <span class="ed-dot"></span>
                                            <span>{{ ucfirst(str_replace('_', ' ', $spd->status)) }}</span>
                                        </span>
                                    @endif
                                </td>

                                <td class="ed-col-sticky-action">
                                    <div class="ed-action-group">
                                        <a href="{{ route('spd.approvals.show', $spd) }}"
                                           class="ed-btn ed-btn-sm ed-btn-outline-blue"
                                           title="Review SPD">
                                            <i class="bi bi-eye"></i>
                                            <span>Review</span>
                                        </a>
                                        <a href="{{ route('spds.pdf', $spd) }}"
                                           class="ed-btn ed-btn-sm ed-btn-outline-red"
                                           target="_blank"
                                           title="Download PDF">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                            <span>PDF</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ed-empty">
                <i class="bi bi-check2-circle ed-empty-icon"></i>
                <div class="ed-empty-title">No pending approvals</div>
                <p class="ed-empty-desc">
                    There are no SPD requests requiring your approval.
                </p>
            </div>
        @endif

        @if ($spds->total() > 0)
            <div class="ed-card-footer">
                <span class="small text-muted">
                    Showing <span class="ed-mono">{{ $spds->firstItem() }}&ndash;{{ $spds->lastItem() }}</span> of <span class="ed-mono">{{ $spds->total() }}</span> requests
                </span>
                @if ($spds->hasPages())
                    <div class="spd-pagination">
                        {{ $spds->onEachSide(1)->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
