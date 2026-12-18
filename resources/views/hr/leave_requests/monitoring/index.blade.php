@extends('layouts.app')

@section('title', 'Leave Monitoring — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .leave-monitoring-shell {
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

    .leave-monitoring-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .leave-monitoring-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .leave-monitoring-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .leave-monitoring-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .leave-monitoring-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .leave-monitoring-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .leave-monitoring-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .leave-monitoring-shell .ed-count-chip {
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

    .leave-monitoring-shell .ed-btn {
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

    .leave-monitoring-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .leave-monitoring-shell .ed-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .leave-monitoring-shell .ed-btn-sm i { font-size: 13px; }

    .leave-monitoring-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .leave-monitoring-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .leave-monitoring-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .leave-monitoring-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .leave-monitoring-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .leave-monitoring-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .leave-monitoring-shell .ed-card:last-child { margin-bottom: 0; }

    .leave-monitoring-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .leave-monitoring-shell .ed-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .leave-monitoring-shell .ed-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
    }

    .leave-monitoring-shell .ed-scroll-hint.is-visible { display: inline-flex; }

    .leave-monitoring-shell .ed-alert-success {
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
    .leave-monitoring-shell .ed-pill {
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

    .leave-monitoring-shell .ed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .leave-monitoring-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .leave-monitoring-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .leave-monitoring-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .leave-monitoring-shell .ed-pill-amber .ed-dot { background: #D97706; }
    .leave-monitoring-shell .ed-pill-red { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .leave-monitoring-shell .ed-pill-red .ed-dot { background: #DC2626; }
    .leave-monitoring-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .leave-monitoring-shell .ed-pill-slate .ed-dot { background: #64748B; }

    /* Table */
    .leave-monitoring-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .leave-monitoring-shell .ed-table {
        width: 100%;
        min-width: 860px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .leave-monitoring-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 16px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .leave-monitoring-shell .ed-table tbody td {
        padding: 12px 16px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .leave-monitoring-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .leave-monitoring-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .leave-monitoring-shell .ed-nowrap { white-space: nowrap; }

    .leave-monitoring-shell .ed-emp-name {
        font-size: 13.5px;
        font-weight: 400;
        color: var(--ed-text-primary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .leave-monitoring-shell .ed-emp-nik {
        font-size: 12px;
        color: var(--ed-text-muted);
        line-height: 1.35;
        white-space: nowrap;
    }

    .leave-monitoring-shell .ed-date-main {
        font-size: 12.5px;
        color: var(--ed-text-primary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .leave-monitoring-shell .ed-date-sub {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        line-height: 1.35;
        white-space: nowrap;
    }

    .leave-monitoring-shell .ed-reason {
        max-width: 240px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: var(--ed-text-secondary);
        line-height: 1.4;
    }

    .leave-monitoring-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .leave-monitoring-shell .ed-table thead th.ed-col-sticky-action { background: var(--ed-surface-muted); }
    .leave-monitoring-shell .ed-table tbody tr:hover td.ed-col-sticky-action { background: #F8FAFC; }

    .leave-monitoring-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .leave-monitoring-shell .ed-empty {
        padding: 40px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .leave-monitoring-shell .ed-empty i {
        display: block;
        font-size: 28px;
        color: #94A3B8;
        margin-bottom: 8px;
    }

    .leave-monitoring-shell .ed-empty-title {
        font-size: 14px;
        font-weight: 500;
        color: var(--ed-text-primary);
        margin-bottom: 4px;
    }

    .leave-monitoring-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
    }

    .leave-monitoring-shell .leave-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .leave-monitoring-shell .leave-pagination .page-link {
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

    .leave-monitoring-shell .leave-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .leave-monitoring-shell .leave-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .leave-monitoring-shell .leave-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    @media (max-width: 575.98px) {
        .leave-monitoring-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
        .leave-monitoring-shell .ed-card-header,
        .leave-monitoring-shell .ed-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
@php
    $leaveTypeLabels = [
        'annual' => 'Annual Leave',
        'sick' => 'Sick Leave',
        'hajj' => 'Hajj Leave',
        'site' => 'Site Leave',
        'demobilization' => 'Demobilization Leave',
    ];
@endphp

<div class="container-fluid px-3 px-md-4 py-4 leave-monitoring-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>HR Management</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Leave Monitoring</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Leave Monitoring</h1>
                <span class="ed-count-chip">{{ $leaveRequests->total() }} Requests</span>
            </div>
            <p class="ed-page-subtitle">Monitor employee leave requests across the organization.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="ed-alert-success" role="alert">
            <i class="bi bi-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Leave Monitoring Table --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">Employee Leave Requests</h2>

            <span class="ed-scroll-hint" id="leaveMonitoringScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll horizontally to view all columns</span>
            </span>
        </div>

        <div class="ed-table-wrap" id="leaveMonitoringTableWrap">
            <table class="ed-table">
                <thead>
                    <tr>
                        <th style="padding-left: 20px;">Employee Name</th>
                        <th>NIK</th>
                        <th>Leave Type</th>
                        <th>Date</th>
                        <th>Days</th>
                        <th>Reason</th>
                        <th>Manager</th>
                        <th>Status</th>
                        <th class="ed-col-sticky-action">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($leaveRequests as $leave)
                        <tr>
                            <td class="ed-nowrap" style="padding-left: 20px;">
                                <span class="ed-emp-name">{{ $leave->employee?->full_name ?? '-' }}</span>
                            </td>

                            <td class="ed-nowrap ed-mono" style="font-size: 12.5px; color: #334155;">
                                {{ $leave->employee?->nik ?? '-' }}
                            </td>

                            <td class="ed-nowrap">
                                {{ $leaveTypeLabels[$leave->leave_type] ?? ucfirst($leave->leave_type) }}
                            </td>

                            <td>
                                <div class="ed-date-main ed-mono">{{ $leave->first_date->format('d M Y') }}</div>
                                <div class="ed-date-sub ed-mono">to {{ $leave->last_date->format('d M Y') }}</div>
                            </td>

                            <td class="ed-nowrap ed-mono" style="font-size: 12.5px;">
                                {{ $leave->total_days }} day(s)
                            </td>

                            <td>
                                <div class="ed-reason" title="{{ $leave->reason }}">
                                    {{ $leave->reason }}
                                </div>
                            </td>

                            <td class="ed-nowrap" style="color: #334155;">
                                {{ $leave->manager?->full_name ?? '-' }}
                            </td>

                            <td class="ed-nowrap">
                                @if($leave->status === 'pending_manager')
                                    <span class="ed-pill ed-pill-amber"><span class="ed-dot"></span><span>Pending Manager</span></span>
                                @elseif($leave->status === 'approved')
                                    <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Approved</span></span>
                                @elseif($leave->status === 'rejected')
                                    <span class="ed-pill ed-pill-red"><span class="ed-dot"></span><span>Rejected</span></span>
                                @else
                                    <span class="ed-pill ed-pill-slate"><span class="ed-dot"></span><span>{{ ucfirst($leave->status) }}</span></span>
                                @endif
                            </td>

                            <td class="ed-col-sticky-action">
                                <div class="ed-action-group">
                                    <a href="{{ route('leave-monitoring.show', $leave) }}" class="ed-btn ed-btn-sm ed-btn-outline-blue" title="View leave request">
                                        <i class="bi bi-eye"></i>
                                        <span>View</span>
                                    </a>

                                    <a href="{{ route('leave-requests.pdf', $leave) }}" class="ed-btn ed-btn-sm ed-btn-quiet" target="_blank" title="Download PDF">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                        <span>PDF</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="ed-empty">
                                    <i class="bi bi-calendar-x"></i>
                                    <div class="ed-empty-title">No leave requests found</div>
                                    <div style="font-size: 13px;">There are no employee leave requests to monitor yet.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($leaveRequests->hasPages())
            <div class="ed-card-footer">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                    <div class="text-muted ed-mono" style="font-size: 12px;">
                        Showing {{ $leaveRequests->firstItem() }}–{{ $leaveRequests->lastItem() }} of {{ $leaveRequests->total() }} requests
                    </div>

                    <nav aria-label="Leave monitoring pagination" class="leave-pagination">
                        <ul class="pagination">
                            @if ($leaveRequests->onFirstPage())
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link" aria-label="Previous"><i class="bi bi-chevron-left"></i></span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $leaveRequests->previousPageUrl() }}" rel="prev" aria-label="Previous"><i class="bi bi-chevron-left"></i></a>
                                </li>
                            @endif

                            @foreach ($leaveRequests->getUrlRange(1, $leaveRequests->lastPage()) as $page => $url)
                                @if ($page == $leaveRequests->currentPage())
                                    <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                                @else
                                    <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                                @endif
                            @endforeach

                            @if ($leaveRequests->hasMorePages())
                                <li class="page-item">
                                    <a class="page-link" href="{{ $leaveRequests->nextPageUrl() }}" rel="next" aria-label="Next"><i class="bi bi-chevron-right"></i></a>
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
    const wrap = document.getElementById('leaveMonitoringTableWrap');
    const hint = document.getElementById('leaveMonitoringScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        hint.classList.toggle('is-visible', wrap.scrollWidth > wrap.clientWidth + 2);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
