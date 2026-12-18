@extends('layouts.app')

@section('title', 'Leave Request Detail — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .leave-detail-shell {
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
        max-width: 1080px;
        -webkit-font-smoothing: antialiased;
    }

    .leave-detail-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    .leave-detail-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .leave-detail-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    .leave-detail-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
        text-decoration: underline;
    }

    .leave-detail-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .leave-detail-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .leave-detail-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .leave-detail-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .leave-detail-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .leave-detail-shell .ed-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .leave-detail-shell .ed-btn {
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

    .leave-detail-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .leave-detail-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .leave-detail-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .leave-detail-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .leave-detail-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .leave-detail-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* Cards */
    .leave-detail-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 16px;
        overflow: hidden;
    }

    .leave-detail-shell .ed-card:last-child { margin-bottom: 0; }

    .leave-detail-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        background: var(--ed-surface);
    }

    .leave-detail-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .leave-detail-shell .ed-card-body {
        padding: 18px 20px;
    }

    /* Field Grid */
    .leave-detail-shell .ed-field-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-muted);
        margin-bottom: 4px;
    }

    .leave-detail-shell .ed-field-value {
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.45;
        overflow-wrap: break-word;
    }

    .leave-detail-shell .ed-reason-box {
        padding: 12px 14px;
        font-size: 13.5px;
        color: var(--ed-text-primary);
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
        line-height: 1.5;
        overflow-wrap: break-word;
    }

    .leave-detail-shell .ed-alert-danger {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        font-size: 13.5px;
        color: #991B1B;
        background: #FEF2F2;
        border: 1px solid #FECACA;
        border-radius: 8px;
        line-height: 1.5;
    }

    .leave-detail-shell .ed-alert-danger i {
        color: #DC2626;
        font-size: 16px;
        flex-shrink: 0;
        margin-top: 1px;
    }

    /* Status pills */
    .leave-detail-shell .ed-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1;
        padding: 5px 10px;
        border-radius: 999px;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .leave-detail-shell .ed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .leave-detail-shell .ed-pill-blue { background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE; }
    .leave-detail-shell .ed-pill-blue .ed-dot { background: #2563EB; }
    .leave-detail-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .leave-detail-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .leave-detail-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .leave-detail-shell .ed-pill-amber .ed-dot { background: #D97706; }
    .leave-detail-shell .ed-pill-red { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .leave-detail-shell .ed-pill-red .ed-dot { background: #DC2626; }
    .leave-detail-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .leave-detail-shell .ed-pill-slate .ed-dot { background: #64748B; }

    .leave-detail-shell .ed-monitoring-row {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .leave-detail-shell .ed-monitoring-note {
        font-size: 13.5px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    @media (max-width: 575.98px) {
        .leave-detail-shell .ed-header-actions {
            width: 100%;
        }
        .leave-detail-shell .ed-header-actions .ed-btn {
            flex: 1 1 auto;
        }
        .leave-detail-shell .ed-card-header,
        .leave-detail-shell .ed-card-body {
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

<div class="container-fluid px-3 px-md-4 py-4 leave-detail-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>HR Management</span>
        <span>/</span>
        <a href="{{ route('leave-monitoring.index') }}">Leave Monitoring</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Leave Request Detail</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Leave Request Detail</h1>
                @if($leaveRequest->status === 'pending_manager')
                    <span class="ed-pill ed-pill-amber"><span class="ed-dot"></span><span>Pending Manager</span></span>
                @elseif($leaveRequest->status === 'approved')
                    <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Approved</span></span>
                @elseif($leaveRequest->status === 'rejected')
                    <span class="ed-pill ed-pill-red"><span class="ed-dot"></span><span>Rejected</span></span>
                @else
                    <span class="ed-pill ed-pill-slate"><span class="ed-dot"></span><span>{{ ucfirst($leaveRequest->status) }}</span></span>
                @endif
            </div>
            <p class="ed-page-subtitle">
                View employee leave request information and approval status.
            </p>
        </div>

        <div class="ed-header-actions">
            <a href="{{ route('leave-monitoring.index') }}" class="ed-btn ed-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Back to Monitoring</span>
            </a>

            <a href="{{ route('leave-requests.pdf', $leaveRequest) }}" class="ed-btn ed-btn-outline-blue" target="_blank">
                <i class="bi bi-file-earmark-pdf"></i>
                <span>Download PDF</span>
            </a>
        </div>
    </div>

    {{-- Employee Information --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">Employee Information</h2>
        </div>

        <div class="ed-card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="ed-field-label">Employee Name</div>
                    <div class="ed-field-value">{{ $leaveRequest->employee?->full_name ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <div class="ed-field-label">NIK</div>
                    <div class="ed-field-value ed-mono">{{ $leaveRequest->employee?->nik ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <div class="ed-field-label">Manager</div>
                    <div class="ed-field-value">{{ $leaveRequest->manager?->full_name ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Leave Information --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">Leave Information</h2>
        </div>

        <div class="ed-card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="ed-field-label">Leave Type</div>
                    <div class="ed-field-value">
                        {{ $leaveTypeLabels[$leaveRequest->leave_type] ?? ucfirst($leaveRequest->leave_type) }}
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="ed-field-label">Status</div>
                    <div>
                        @if($leaveRequest->status === 'pending_manager')
                            <span class="ed-pill ed-pill-amber"><span class="ed-dot"></span><span>Pending Manager</span></span>
                        @elseif($leaveRequest->status === 'approved')
                            <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Approved</span></span>
                        @elseif($leaveRequest->status === 'rejected')
                            <span class="ed-pill ed-pill-red"><span class="ed-dot"></span><span>Rejected</span></span>
                        @else
                            <span class="ed-pill ed-pill-slate"><span class="ed-dot"></span><span>{{ ucfirst($leaveRequest->status) }}</span></span>
                        @endif
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="ed-field-label">Total Working Days</div>
                    <div class="ed-field-value ed-mono">{{ $leaveRequest->total_days }} days</div>
                </div>

                <div class="col-md-4">
                    <div class="ed-field-label">First Date</div>
                    <div class="ed-field-value ed-mono">{{ $leaveRequest->first_date->format('d M Y') }}</div>
                </div>

                <div class="col-md-4">
                    <div class="ed-field-label">Last Date</div>
                    <div class="ed-field-value ed-mono">{{ $leaveRequest->last_date->format('d M Y') }}</div>
                </div>

                <div class="col-md-4">
                    <div class="ed-field-label">Submitted</div>
                    <div class="ed-field-value ed-mono">{{ $leaveRequest->created_at?->format('d M Y H:i') ?? '-' }}</div>
                </div>

                <div class="col-12">
                    <div class="ed-field-label">Reason</div>
                    <div class="ed-reason-box">{{ $leaveRequest->reason ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Manager Approval --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">Manager Approval</h2>
        </div>

        <div class="ed-card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="ed-field-label">Manager</div>
                    <div class="ed-field-value">{{ $leaveRequest->manager?->full_name ?? '-' }}</div>
                </div>

                <div class="col-md-6">
                    <div class="ed-field-label">Approval Status</div>
                    <div>
                        @if($leaveRequest->status === 'approved')
                            <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Approved</span></span>
                            <div class="ed-mono mt-2" style="font-size: 12px; color: var(--ed-text-muted);">
                                Approved at {{ $leaveRequest->manager_approved_at?->format('d M Y H:i') ?? '-' }}
                            </div>
                        @elseif($leaveRequest->status === 'rejected')
                            <span class="ed-pill ed-pill-red"><span class="ed-dot"></span><span>Rejected</span></span>
                        @else
                            <span class="ed-pill ed-pill-amber"><span class="ed-dot"></span><span>Pending Approval</span></span>
                        @endif
                    </div>
                </div>
            </div>

            @if($leaveRequest->status === 'rejected')
                <div class="mt-3">
                    <div class="ed-field-label">Manager Rejection Reason</div>
                    <div class="ed-alert-danger">
                        <i class="bi bi-exclamation-circle"></i>
                        <span>{{ $leaveRequest->manager_rejection_reason ?: '-' }}</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- HRD Monitoring --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">HRD Monitoring</h2>
        </div>

        <div class="ed-card-body">
            <div class="ed-monitoring-row">
                <span class="ed-pill ed-pill-blue"><span class="ed-dot"></span><span>Monitoring</span></span>
                <p class="ed-monitoring-note">This leave request is available for HRD monitoring.</p>
            </div>
        </div>
    </div>

</div>
@endsection
