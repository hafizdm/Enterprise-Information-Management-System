@extends('layouts.app')

@section('title', 'SPD Report Approval — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .spd-approval-shell {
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

    .spd-approval-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }

    /* Breadcrumb */
    .spd-approval-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    .spd-approval-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    .spd-approval-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    .spd-approval-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    /* Page Header */
    .spd-approval-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .spd-approval-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .spd-approval-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .spd-approval-shell .ed-page-subtitle {
        font-size: 13.5px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .spd-approval-shell .ed-count-chip {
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
    .spd-approval-shell .ed-btn {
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

    .spd-approval-shell .ed-btn-sm {
        height: 30px;
        padding: 0 11px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .spd-approval-shell .ed-btn-sm i {
        font-size: 13px;
        line-height: 1;
    }

    .spd-approval-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .spd-approval-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .spd-approval-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* Alerts */
    .spd-approval-shell .ed-alert {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        margin-bottom: 16px;
        font-size: 13px;
        border-radius: 8px;
    }

    .spd-approval-shell .ed-alert-body {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .spd-approval-shell .ed-alert-success {
        color: #15803D;
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
    }

    .spd-approval-shell .ed-alert-danger {
        color: #991B1B;
        background: #FEF2F2;
        border: 1px solid #FECACA;
    }

    /* Card */
    .spd-approval-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .spd-approval-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        background: var(--ed-surface);
    }

    .spd-approval-shell .ed-card-title-group {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .spd-approval-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .spd-approval-shell .ed-card-subtitle {
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin: 0;
    }

    /* Status pills */
    .spd-approval-shell .ed-pill {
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

    .spd-approval-shell .ed-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .spd-approval-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .spd-approval-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .spd-approval-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .spd-approval-shell .ed-pill-amber .ed-dot { background: #D97706; }
    .spd-approval-shell .ed-pill-red { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .spd-approval-shell .ed-pill-red .ed-dot { background: #DC2626; }
    .spd-approval-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .spd-approval-shell .ed-pill-slate .ed-dot { background: #64748B; }

    /* Table */
    .spd-approval-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .spd-approval-shell .ed-table {
        width: 100%;
        min-width: 960px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .spd-approval-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 14px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .spd-approval-shell .ed-table tbody td {
        padding: 12px 14px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .spd-approval-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .spd-approval-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .spd-approval-shell .ed-emp-name {
        font-size: 13.5px;
        font-weight: 400;
        color: var(--ed-text-primary);
        white-space: nowrap;
        line-height: 1.35;
    }

    .spd-approval-shell .ed-sub-meta {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        margin-top: 2px;
        white-space: nowrap;
    }

    .spd-approval-shell .ed-amount {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-navy);
        white-space: nowrap;
    }

    .spd-approval-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .spd-approval-shell .ed-table thead th.ed-col-sticky-action {
        background: var(--ed-surface-muted);
    }

    .spd-approval-shell .ed-table tbody tr:hover td.ed-col-sticky-action {
        background: #F8FAFC;
    }

    /* Empty State */
    .spd-approval-shell .ed-empty {
        padding: 44px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .spd-approval-shell .ed-empty i.ed-empty-icon {
        display: block;
        font-size: 30px;
        color: #94A3B8;
        margin-bottom: 10px;
    }

    .spd-approval-shell .ed-empty-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin-bottom: 4px;
    }

    .spd-approval-shell .ed-empty-desc {
        font-size: 13px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    /* Footer & Pagination */
    .spd-approval-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .spd-approval-shell .spd-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .spd-approval-shell .spd-pagination .page-link {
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

    .spd-approval-shell .spd-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .spd-approval-shell .spd-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .spd-approval-shell .spd-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    @media (max-width: 575.98px) {
        .spd-approval-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 spd-approval-shell">
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span>/</span>
        <span>SPD</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">SPD Report Approval</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">SPD Report Approval</h1>
                <span class="ed-count-chip">{{ number_format($reports->total(), 0, ',', '.') }} Pending</span>
            </div>
            <p class="ed-page-subtitle">
                Review and approve SPD reports submitted by your subordinates.
            </p>
        </div>

        <div>
            <span class="ed-pill ed-pill-amber">
                <span class="ed-dot"></span>
                <span>Pending Manager Approval</span>
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="ed-alert ed-alert-success alert-dismissible fade show" role="alert">
            <div class="ed-alert-body">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="ed-alert ed-alert-danger alert-dismissible fade show" role="alert">
            <div class="ed-alert-body">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="ed-alert ed-alert-danger" role="alert">
            <div>
                <div class="fw-semibold mb-1">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    Please check the following errors:
                </div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="ed-card">
        <div class="ed-card-header">
            <div class="ed-card-title-group">
                <h2 class="ed-card-title">Reports Waiting for Approval</h2>
                <p class="ed-card-subtitle">Only submitted reports from your direct subordinates are displayed.</p>
            </div>
            <span class="ed-count-chip">
                {{ $reports->total() }} Report{{ $reports->total() !== 1 ? 's' : '' }}
            </span>
        </div>

        @if($reports->count())
            <div class="ed-table-wrap">
                <table class="ed-table">
                    <thead>
                        <tr>
                            <th class="ps-3">Employee</th>
                            <th>Project</th>
                            <th>Period</th>
                            <th class="text-end">Days</th>
                            <th class="text-end">Expense Balance</th>
                            <th class="text-end">Settlement</th>
                            <th>Submitted</th>
                            <th class="ed-col-sticky-action">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reports as $report)
                            <tr>
                                <td class="ps-3">
                                    <div class="ed-emp-name">{{ $report->employee->full_name ?? '-' }}</div>
                                    @if($report->employee?->nik)
                                        <div class="ed-sub-meta ed-mono">{{ $report->employee->nik }}</div>
                                    @endif
                                </td>

                                <td>
                                    <div class="fw-medium">{{ $report->spd->project->name ?? '-' }}</div>
                                    @if($report->spd->project?->cost_center)
                                        <div class="ed-sub-meta ed-mono">{{ $report->spd->project->cost_center }}</div>
                                    @endif
                                </td>

                                <td>
                                    <div class="ed-mono" style="white-space: nowrap;">
                                        {{ optional($report->date_departure)->format('d M Y') }}
                                    </div>
                                    <div class="ed-sub-meta ed-mono">
                                        to {{ optional($report->date_return)->format('d M Y') }}
                                    </div>
                                </td>

                                <td class="text-end ed-mono" style="white-space: nowrap;">
                                    {{ $report->total_days }} day{{ $report->total_days != 1 ? 's' : '' }}
                                </td>

                                <td class="text-end ed-mono ed-amount">
                                    Rp {{ number_format((float) $report->expense_balance, 0, ',', '.') }}
                                </td>

                                <td class="text-end">
                                    @if($report->settlement_status === 'reimburse')
                                        <span class="ed-pill ed-pill-red">
                                            <span class="ed-dot"></span>
                                            <span>Reimburse</span>
                                        </span>
                                    @elseif($report->settlement_status === 'refund_employee')
                                        <span class="ed-pill ed-pill-amber">
                                            <span class="ed-dot"></span>
                                            <span>Refund Employee</span>
                                        </span>
                                    @elseif($report->settlement_status === 'cash_clear')
                                        <span class="ed-pill ed-pill-green">
                                            <span class="ed-dot"></span>
                                            <span>Cash Clear</span>
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                <td>
                                    @if($report->submitted_at)
                                        <div class="ed-mono" style="white-space: nowrap;">
                                            {{ $report->submitted_at->format('d M Y') }}
                                        </div>
                                        <div class="ed-sub-meta ed-mono">
                                            {{ $report->submitted_at->format('H:i') }}
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                <td class="ed-col-sticky-action">
                                    <a href="{{ route('spd-report-approvals.show', $report) }}"
                                       class="ed-btn ed-btn-sm ed-btn-outline-blue">
                                        <i class="bi bi-eye"></i>
                                        <span>Review</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ed-empty">
                <i class="bi bi-clipboard-check ed-empty-icon"></i>
                <div class="ed-empty-title">No SPD Reports Pending Approval</div>
                <p class="ed-empty-desc">
                    There are currently no submitted SPD reports waiting for your approval.
                </p>
            </div>
        @endif

        @if($reports->total() > 0)
            <div class="ed-card-footer">
                <span class="small text-muted">
                    Showing <span class="ed-mono">{{ $reports->firstItem() }}&ndash;{{ $reports->lastItem() }}</span> of <span class="ed-mono">{{ $reports->total() }}</span> reports
                </span>
                @if($reports->hasPages())
                    <div class="spd-pagination">
                        {{ $reports->onEachSide(1)->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
