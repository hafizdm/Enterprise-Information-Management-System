@extends('layouts.app')

@section('title', 'My SPD Report — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .spd-reports-shell {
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

    .spd-reports-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .spd-reports-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .spd-reports-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .spd-reports-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .spd-reports-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .spd-reports-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .spd-reports-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .spd-reports-shell .ed-count-chip {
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

    .spd-reports-shell .ed-btn {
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

    .spd-reports-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .spd-reports-shell .ed-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .spd-reports-shell .ed-btn-sm i { font-size: 13px; }

    .spd-reports-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .spd-reports-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .spd-reports-shell .ed-btn-primary:active {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
    }

    .spd-reports-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .spd-reports-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .spd-reports-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .spd-reports-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .spd-reports-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .spd-reports-shell .ed-info-banner {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 18px;
        margin-bottom: 20px;
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-left: 3px solid var(--ed-action);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .spd-reports-shell .ed-info-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #EFF6FF;
        color: var(--ed-action);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .spd-reports-shell .ed-info-title {
        font-size: 13.5px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0 0 2px;
    }

    .spd-reports-shell .ed-info-text {
        font-size: 13px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .spd-reports-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .spd-reports-shell .ed-card:last-child { margin-bottom: 0; }

    .spd-reports-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .spd-reports-shell .ed-card-title-group {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .spd-reports-shell .ed-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .spd-reports-shell .ed-card-subtitle {
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin: 0;
    }

    .spd-reports-shell .ed-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
    }

    .spd-reports-shell .ed-scroll-hint.is-visible { display: inline-flex; }

    .spd-reports-shell .ed-alert-success {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        margin-bottom: 20px;
        font-size: 13px;
        color: #15803D;
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
        border-radius: 8px;
    }

    /* Status pills */
    .spd-reports-shell .ed-pill {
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

    .spd-reports-shell .ed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .spd-reports-shell .ed-pill-blue { background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE; }
    .spd-reports-shell .ed-pill-blue .ed-dot { background: #2563EB; }
    .spd-reports-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .spd-reports-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .spd-reports-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .spd-reports-shell .ed-pill-amber .ed-dot { background: #D97706; }
    .spd-reports-shell .ed-pill-red { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .spd-reports-shell .ed-pill-red .ed-dot { background: #DC2626; }
    .spd-reports-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .spd-reports-shell .ed-pill-slate .ed-dot { background: #64748B; }

    /* Table */
    .spd-reports-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .spd-reports-shell .ed-table {
        width: 100%;
        min-width: 1040px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .spd-reports-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 12px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .spd-reports-shell .ed-table tbody td {
        padding: 12px 12px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .spd-reports-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .spd-reports-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .spd-reports-shell .ed-nowrap { white-space: nowrap; }

    .spd-reports-shell .ed-cell-main {
        font-size: 13px;
        font-weight: 400;
        color: var(--ed-text-primary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .spd-reports-shell .ed-cell-sub {
        font-size: 12px;
        color: var(--ed-text-muted);
        line-height: 1.35;
        white-space: nowrap;
    }

    .spd-reports-shell .ed-spd-number {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-action);
        line-height: 1.4;
        white-space: nowrap;
    }

    .spd-reports-shell .ed-amount {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .spd-reports-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .spd-reports-shell .ed-table thead th.ed-col-sticky-action { background: var(--ed-surface-muted); }
    .spd-reports-shell .ed-table tbody tr:hover td.ed-col-sticky-action { background: #F8FAFC; }

    .spd-reports-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .spd-reports-shell .ed-empty {
        padding: 44px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .spd-reports-shell .ed-empty i.ed-empty-icon {
        display: block;
        font-size: 30px;
        color: #94A3B8;
        margin-bottom: 10px;
    }

    .spd-reports-shell .ed-empty-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin-bottom: 4px;
    }

    .spd-reports-shell .ed-empty-desc {
        font-size: 13px;
        color: var(--ed-text-secondary);
        max-width: 460px;
        margin: 0 auto 16px;
        line-height: 1.5;
    }

    .spd-reports-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
    }

    .spd-reports-shell .spd-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .spd-reports-shell .spd-pagination .page-link {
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

    .spd-reports-shell .spd-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .spd-reports-shell .spd-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .spd-reports-shell .spd-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    @media (max-width: 575.98px) {
        .spd-reports-shell .ed-page-header .ed-btn { width: 100%; }
        .spd-reports-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
        .spd-reports-shell .ed-card-header,
        .spd-reports-shell .ed-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 spd-reports-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Travel &amp; SPD</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">My SPD Report</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">My SPD Report</h1>
                <span class="ed-count-chip">
                    {{ $reports->total() }} Report{{ $reports->total() !== 1 ? 's' : '' }}
                </span>
            </div>
            <p class="ed-page-subtitle">
                View and submit your business trip expense reports.
            </p>
        </div>

        @can('spd-report.create')
            <a href="{{ route('spd-reports.create') }}" class="ed-btn ed-btn-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Create SPD Report</span>
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="ed-alert-success" role="alert">
            <i class="bi bi-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Information Banner --}}
    <div class="ed-info-banner">
        <span class="ed-info-icon"><i class="bi bi-info-circle"></i></span>
        <div>
            <p class="ed-info-title">SPD Report Information</p>
            <p class="ed-info-text">
                Only SPD requests that have been fully approved are available for expense reporting.
                Each approved SPD can have one report only. Rejected reports can be resubmitted using the same SPD number.
            </p>
        </div>
    </div>

    {{-- Report List Card --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <div class="ed-card-title-group">
                <h2 class="ed-card-title">SPD Report History</h2>
                <p class="ed-card-subtitle">Your submitted business trip expense reports</p>
            </div>

            <span class="ed-scroll-hint" id="spdReportsScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll horizontally to view all columns</span>
            </span>
        </div>

        @if($reports->count() > 0)
            <div class="ed-table-wrap" id="spdReportsTableWrap">
                <table class="ed-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 20px;">No. SPD</th>
                            <th>Project</th>
                            <th>Destination</th>
                            <th>Actual Departure</th>
                            <th>Actual Return</th>
                            <th class="text-end">Expense Report</th>
                            <th>Report Status</th>
                            <th>Settlement</th>
                            <th class="ed-col-sticky-action">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($reports as $report)
                            @php
                                $expenseTotal = (float) $report->expense_report_total;
                            @endphp
                            <tr>
                                {{-- SPD Number --}}
                                <td style="padding-left: 20px;">
                                    <div class="ed-spd-number ed-mono">{{ $report->spd?->spd_number ?? '-' }}</div>
                                    <div class="ed-cell-sub">
                                        {{ $report->spd?->travel_type ? ucfirst($report->spd->travel_type) : '-' }}
                                    </div>
                                </td>

                                {{-- Project --}}
                                <td>
                                    <div class="ed-cell-main">{{ $report->spd?->project?->name ?? '-' }}</div>
                                    @if($report->spd?->project?->cost_center)
                                        <div class="ed-cell-sub ed-mono">Cost Center: {{ $report->spd->project->cost_center }}</div>
                                    @endif
                                </td>

                                {{-- Destination --}}
                                <td>
                                    <div class="ed-cell-main">{{ $report->spd?->from ?? '-' }}</div>
                                    <div class="ed-cell-sub">
                                        <i class="bi bi-arrow-right"></i>
                                        {{ $report->spd?->destination ?? '-' }}
                                    </div>
                                </td>

                                {{-- Actual Departure --}}
                                <td class="ed-nowrap ed-mono" style="font-size: 12.5px;">
                                    {{ $report->date_departure?->format('d M Y') ?? '-' }}
                                </td>

                                {{-- Actual Return --}}
                                <td class="ed-nowrap ed-mono" style="font-size: 12.5px;">
                                    {{ $report->date_return?->format('d M Y') ?? '-' }}
                                </td>

                                {{-- Expense Report Total --}}
                                <td class="text-end">
                                    <div class="ed-amount ed-mono">
                                        Rp {{ number_format(abs($expenseTotal), 0, ',', '.') }}
                                    </div>
                                    <div class="ed-cell-sub">
                                        @if($expenseTotal < 0)
                                            Company owes employee
                                        @elseif($expenseTotal > 0)
                                            Employee returns balance
                                        @else
                                            No balance
                                        @endif
                                    </div>
                                </td>

                                {{-- Report Status --}}
                                <td class="ed-nowrap">
                                    @switch($report->status_report)
                                        @case('submitted')
                                            <span class="ed-pill ed-pill-blue"><span class="ed-dot"></span><span>Submitted</span></span>
                                            @break
                                        @case('approved')
                                            <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Approved</span></span>
                                            @break
                                        @case('rejected')
                                            <span class="ed-pill ed-pill-red"><span class="ed-dot"></span><span>Rejected</span></span>
                                            @break
                                        @case('settled')
                                            <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Settled</span></span>
                                            @break
                                        @default
                                            <span class="ed-pill ed-pill-slate">
                                                <span class="ed-dot"></span>
                                                <span>{{ ucfirst(str_replace('_', ' ', $report->status_report ?? '-')) }}</span>
                                            </span>
                                    @endswitch
                                </td>

                                {{-- Settlement Status --}}
                                <td class="ed-nowrap">
                                    @switch($report->settlement_status)
                                        @case('reimburse')
                                            <span class="ed-pill ed-pill-amber"><span class="ed-dot"></span><span>Reimburse</span></span>
                                            @break
                                        @case('cash_clear')
                                            <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Cash Clear</span></span>
                                            @break
                                        @case('refund_employee')
                                            <span class="ed-pill ed-pill-red"><span class="ed-dot"></span><span>Refund Employee</span></span>
                                            @break
                                        @default
                                            <span class="text-muted">-</span>
                                    @endswitch
                                </td>

                                {{-- Action --}}
                                <td class="ed-col-sticky-action">
                                    <div class="ed-action-group">
                                        <a href="{{ route('spd-reports.show', $report) }}" class="ed-btn ed-btn-sm ed-btn-outline-blue" title="View Report">
                                            <i class="bi bi-eye"></i>
                                            <span>View</span>
                                        </a>

                                        <a href="{{ route('spd-reports.pdf', $report) }}" class="ed-btn ed-btn-sm ed-btn-quiet" target="_blank" title="View PDF">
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
                <i class="bi bi-receipt-cutoff ed-empty-icon"></i>
                <div class="ed-empty-title">No SPD Reports Yet</div>
                <p class="ed-empty-desc">
                    You don't have any submitted SPD reports yet.
                    Once your SPD has been fully approved, you can create an expense report from it.
                </p>

                @can('spd-report.create')
                    <a href="{{ route('spd-reports.create') }}" class="ed-btn ed-btn-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>Create SPD Report</span>
                    </a>
                @endcan
            </div>
        @endif

        {{-- Pagination --}}
        @if ($reports->hasPages())
            <div class="ed-card-footer">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                    <div class="text-muted ed-mono" style="font-size: 12px;">
                        Showing {{ $reports->firstItem() }}–{{ $reports->lastItem() }} of {{ $reports->total() }} reports
                    </div>

                    <nav aria-label="SPD Report pagination" class="spd-pagination">
                        <ul class="pagination">
                            @if ($reports->onFirstPage())
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link" aria-label="Previous"><i class="bi bi-chevron-left"></i></span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $reports->previousPageUrl() }}" rel="prev" aria-label="Previous"><i class="bi bi-chevron-left"></i></a>
                                </li>
                            @endif

                            @foreach ($reports->getUrlRange(max(1, $reports->currentPage() - 2), min($reports->lastPage(), $reports->currentPage() + 2)) as $page => $url)
                                @if ($page == $reports->currentPage())
                                    <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                                @else
                                    <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                                @endif
                            @endforeach

                            @if ($reports->hasMorePages())
                                <li class="page-item">
                                    <a class="page-link" href="{{ $reports->nextPageUrl() }}" rel="next" aria-label="Next"><i class="bi bi-chevron-right"></i></a>
                                </li>
                            @else
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link" aria-label="Next"><i class="bi bi-chevron-right"></i></span>
                                </li>
                            @endif
                        </ul>
                    </nav>
                </div>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('spdReportsTableWrap');
    const hint = document.getElementById('spdReportsScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        hint.classList.toggle('is-visible', wrap.scrollWidth > wrap.clientWidth + 2);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
