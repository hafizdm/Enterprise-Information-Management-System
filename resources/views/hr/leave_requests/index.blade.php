@extends('layouts.app')

@section('title', 'My Leave — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .leave-index-shell {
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

    .leave-index-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .leave-index-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .leave-index-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .leave-index-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .leave-index-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0 0 4px;
    }

    .leave-index-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .leave-index-shell .ed-btn {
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

    .leave-index-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .leave-index-shell .ed-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .leave-index-shell .ed-btn-sm i { font-size: 13px; }

    .leave-index-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .leave-index-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .leave-index-shell .ed-btn-primary:active {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
    }

    .leave-index-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .leave-index-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .leave-index-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .leave-index-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .leave-index-shell .ed-btn-outline-red {
        background-color: var(--ed-surface);
        border-color: #FECACA;
        color: #B91C1C;
    }

    .leave-index-shell .ed-btn-outline-red:hover {
        background-color: #FEF2F2;
        border-color: #FCA5A5;
        color: #991B1B;
    }

    .leave-index-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .leave-index-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .leave-index-shell .ed-card:last-child { margin-bottom: 0; }

    .leave-index-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .leave-index-shell .ed-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .leave-index-shell .ed-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
    }

    .leave-index-shell .ed-scroll-hint.is-visible { display: inline-flex; }

    .leave-index-shell .ed-alert-success {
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

    /* Balance card */
    .leave-index-shell .ed-balance {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 20px;
    }

    .leave-index-shell .ed-balance-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        background: #EFF6FF;
        color: var(--ed-action);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .leave-index-shell .ed-balance-label {
        font-size: 12.5px;
        color: var(--ed-text-secondary);
        margin: 0 0 2px;
    }

    .leave-index-shell .ed-balance-value {
        font-size: 22px;
        font-weight: 600;
        color: var(--ed-navy);
        line-height: 1.2;
        margin: 0;
    }

    .leave-index-shell .ed-balance-value span {
        font-size: 13px;
        font-weight: 400;
        color: var(--ed-text-muted);
        margin-left: 2px;
    }

    .leave-index-shell .ed-balance-note {
        font-size: 12px;
        color: var(--ed-text-muted);
        margin: 2px 0 0;
    }

    /* Status pills */
    .leave-index-shell .ed-pill {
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

    .leave-index-shell .ed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .leave-index-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .leave-index-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .leave-index-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .leave-index-shell .ed-pill-amber .ed-dot { background: #D97706; }
    .leave-index-shell .ed-pill-red { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .leave-index-shell .ed-pill-red .ed-dot { background: #DC2626; }
    .leave-index-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .leave-index-shell .ed-pill-slate .ed-dot { background: #64748B; }

    /* Table */
    .leave-index-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .leave-index-shell .ed-table {
        width: 100%;
        min-width: 860px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .leave-index-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 14px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .leave-index-shell .ed-table tbody td {
        padding: 12px 14px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .leave-index-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .leave-index-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .leave-index-shell .ed-nowrap { white-space: nowrap; }

    .leave-index-shell .ed-reason {
        max-width: 280px;
        color: var(--ed-text-secondary);
        line-height: 1.4;
        overflow-wrap: break-word;
    }

    .leave-index-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .leave-index-shell .ed-table thead th.ed-col-sticky-action { background: var(--ed-surface-muted); }
    .leave-index-shell .ed-table tbody tr:hover td.ed-col-sticky-action { background: #F8FAFC; }

    .leave-index-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .leave-index-shell .ed-empty {
        padding: 40px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .leave-index-shell .ed-empty i {
        display: block;
        font-size: 28px;
        color: #94A3B8;
        margin-bottom: 8px;
    }

    .leave-index-shell .ed-empty-title {
        font-size: 14px;
        font-weight: 500;
        color: var(--ed-text-primary);
        margin-bottom: 4px;
    }

    .leave-index-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
    }

    .leave-index-shell .leave-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .leave-index-shell .leave-pagination .page-link {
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

    .leave-index-shell .leave-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .leave-index-shell .leave-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .leave-index-shell .leave-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    @media (max-width: 575.98px) {
        .leave-index-shell .ed-page-header .ed-btn { width: 100%; }
        .leave-index-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
        .leave-index-shell .ed-card-header,
        .leave-index-shell .ed-card-footer { padding-left: 16px; padding-right: 16px; }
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

<div class="container-fluid px-3 px-md-4 py-4 leave-index-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>HR Management</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">My Leave</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <h1 class="ed-page-title">My Leave</h1>
            <p class="ed-page-subtitle">View your leave requests.</p>
        </div>

        <a href="{{ route('leave-requests.create') }}" class="ed-btn ed-btn-primary">
            <i class="bi bi-plus-lg"></i>
            <span>Leave Request</span>
        </a>
    </div>

    @if(session('success'))
        <div class="ed-alert-success" role="alert">
            <i class="bi bi-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Balance --}}
    <div class="ed-card" style="max-width: 380px;">
        <div class="ed-balance">
            <span class="ed-balance-icon"><i class="bi bi-calendar2-check"></i></span>
            <div>
                <p class="ed-balance-label">Remaining Annual Leave</p>
                <p class="ed-balance-value ed-mono">{{ $remainingAnnualLeave }}<span>days</span></p>
                <p class="ed-balance-note">Available annual leave balance</p>
            </div>
        </div>
    </div>

    {{-- Leave Requests Table --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">Leave Requests</h2>

            <span class="ed-scroll-hint" id="leaveScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll horizontally to view all columns</span>
            </span>
        </div>

        <div class="ed-table-wrap" id="leaveTableWrap">
            <table class="ed-table">
                <thead>
                    <tr>
                        <th style="padding-left: 20px;">Leave Type</th>
                        <th>First Date</th>
                        <th>Last Date</th>
                        <th>Total Days</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="ed-col-sticky-action">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($leaveRequests as $leave)
                        <tr>
                            <td class="ed-nowrap" style="padding-left: 20px;">
                                {{ $leaveTypeLabels[$leave->leave_type] ?? ucfirst($leave->leave_type) }}
                            </td>

                            <td class="ed-nowrap ed-mono" style="font-size: 12.5px;">
                                {{ $leave->first_date->format('d M Y') }}
                            </td>

                            <td class="ed-nowrap ed-mono" style="font-size: 12.5px;">
                                {{ $leave->last_date->format('d M Y') }}
                            </td>

                            <td class="ed-nowrap ed-mono" style="font-size: 12.5px;">
                                {{ $leave->total_days }} day(s)
                            </td>

                            <td>
                                <div class="ed-reason">{{ $leave->reason }}</div>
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
                                    <a href="{{ route('leave-requests.show', $leave) }}" class="ed-btn ed-btn-sm ed-btn-outline-blue" title="View leave request">
                                        <i class="bi bi-eye"></i>
                                        <span>View</span>
                                    </a>

                                    <a href="{{ route('leave-requests.pdf', $leave) }}" class="ed-btn ed-btn-sm ed-btn-quiet" target="_blank" title="Download PDF">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                        <span>PDF</span>
                                    </a>

                                    @if($leave->status === 'pending_manager')
                                        <button
                                            type="button"
                                            class="ed-btn ed-btn-sm ed-btn-outline-red"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteLeaveModal{{ $leave->id }}"
                                            title="Delete leave request"
                                        >
                                            <i class="bi bi-trash"></i>
                                            <span>Delete</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="ed-empty">
                                    <i class="bi bi-calendar-x"></i>
                                    <div class="ed-empty-title">No leave requests yet</div>
                                    <div style="font-size: 13px;">You do not have any leave requests yet.</div>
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

                    <nav aria-label="Leave pagination" class="leave-pagination">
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

{{-- Delete Modals (outside table for valid markup) --}}
@foreach($leaveRequests as $leave)
    @if($leave->status === 'pending_manager')
        <div
            class="modal fade"
            id="deleteLeaveModal{{ $leave->id }}"
            tabindex="-1"
            aria-labelledby="deleteLeaveModalLabel{{ $leave->id }}"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteLeaveModalLabel{{ $leave->id }}">Delete Leave Request?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-2">Are you sure you want to delete this leave request?</p>
                        <p class="text-muted small mb-0">This action cannot be undone.</p>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>

                        <form action="{{ route('leave-requests.destroy', $leave) }}" method="POST">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash"></i>
                                Delete Request
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endforeach

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('leaveTableWrap');
    const hint = document.getElementById('leaveScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        hint.classList.toggle('is-visible', wrap.scrollWidth > wrap.clientWidth + 2);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
