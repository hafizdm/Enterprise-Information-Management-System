@extends('layouts.app')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .spd-detail-shell {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
    }

    .spd-detail-shell .sd-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Header */
    .spd-detail-shell .sd-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .spd-detail-shell .sd-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .spd-detail-shell .sd-page-title {
        font-size: 21px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.3;
        margin: 0;
    }

    .spd-detail-shell .sd-page-subtitle {
        font-size: 13px;
        color: #64748b;
        margin: 4px 0 0 0;
        line-height: 1.5;
    }

    /* Buttons */
    .spd-detail-shell .sd-btn {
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
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease;
    }

    .spd-detail-shell .sd-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .spd-detail-shell .sd-btn:active {
        background: #f1f5f9;
    }

    .spd-detail-shell .sd-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    /* Pills with 8px dot */
    .spd-detail-shell .sd-pill {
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

    .spd-detail-shell .sd-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .spd-detail-shell .sd-pill-green { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .spd-detail-shell .sd-pill-green .sd-dot { background: #16a34a; }
    .spd-detail-shell .sd-pill-amber { background: #fffbeb; color: #b45309; border-color: #fde68a; }
    .spd-detail-shell .sd-pill-amber .sd-dot { background: #d97706; }
    .spd-detail-shell .sd-pill-red { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .spd-detail-shell .sd-pill-red .sd-dot { background: #dc2626; }
    .spd-detail-shell .sd-pill-blue { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .spd-detail-shell .sd-pill-blue .sd-dot { background: #2563eb; }
    .spd-detail-shell .sd-pill-slate { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
    .spd-detail-shell .sd-pill-slate .sd-dot { background: #64748b; }

    /* Cards */
    .spd-detail-shell .sd-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
    }

    .spd-detail-shell .sd-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .spd-detail-shell .sd-card-title {
        font-size: 14px;
        font-weight: 600;
        margin: 0;
        line-height: 1.4;
    }

    .spd-detail-shell .sd-card-desc {
        font-size: 12.5px;
        color: #64748b;
        margin: 2px 0 0 0;
    }

    .spd-detail-shell .sd-card-body {
        padding: 18px 20px;
    }

    /* Key / value */
    .spd-detail-shell .sd-kv-label {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 3px;
    }

    .spd-detail-shell .sd-kv-value {
        font-size: 13.5px;
        font-weight: 500;
        color: #0f172a;
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .spd-detail-shell .sd-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 2px 10px;
    }

    /* Route strip */
    .spd-detail-shell .sd-route {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
        align-items: center;
        gap: 16px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 18px;
    }

    .spd-detail-shell .sd-route-place {
        font-size: 16px;
        font-weight: 600;
        letter-spacing: -0.01em;
        overflow-wrap: anywhere;
    }

    .spd-detail-shell .sd-route-arrow {
        color: #94a3b8;
        font-size: 18px;
    }

    .spd-detail-shell .sd-route-end {
        text-align: right;
    }

    /* Total */
    .spd-detail-shell .sd-total {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 18px;
    }

    .spd-detail-shell .sd-total-value {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 22px;
        font-weight: 600;
        letter-spacing: -0.02em;
        color: #0f172a;
    }

    /* Approval steps */
    .spd-detail-shell .sd-step {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        height: 100%;
    }

    .spd-detail-shell .sd-step-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        flex-wrap: wrap;
    }

    .spd-detail-shell .sd-reject-box {
        margin-top: 12px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 12.5px;
        color: #475569;
    }

    .spd-detail-shell .sd-reject-box strong {
        display: block;
        color: #b91c1c;
        font-weight: 600;
        margin-bottom: 2px;
    }

    @media (max-width: 575.98px) {
        .spd-detail-shell .sd-page-header .sd-btn { width: 100%; }
        .spd-detail-shell .sd-card-header,
        .spd-detail-shell .sd-card-body { padding-left: 16px; padding-right: 16px; }
        .spd-detail-shell .sd-route {
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
        }
        .spd-detail-shell .sd-route-arrow { transform: rotate(90deg); justify-self: start; }
        .spd-detail-shell .sd-route-end { text-align: left; }
    }
</style>
@endpush

@section('content')

@php
    $currencySymbol = $spd->travel_type === 'international' ? '$' : 'Rp';

    [$statusLabel, $statusCls] = match ($spd->status) {
        'pending_manager' => ['Pending Manager', 'sd-pill-amber'],
        'pending_document' => ['Pending Cost Control', 'sd-pill-amber'],
        'approved' => ['Approved', 'sd-pill-green'],
        'rejected' => ['Rejected', 'sd-pill-red'],
        default => [ucfirst(str_replace('_', ' ', $spd->status)), 'sd-pill-slate'],
    };
@endphp

<div class="spd-detail-shell">

{{-- Page Header --}}
<div class="sd-page-header">
    <div>
        <div class="sd-title-row">
            <h1 class="sd-page-title">SPD Detail</h1>
            <span class="sd-pill {{ $statusCls }}">
                <span class="sd-dot"></span>
                <span>{{ $statusLabel }}</span>
            </span>
        </div>
        <p class="sd-page-subtitle">Business trip request details and approval information</p>
    </div>

    <a href="{{ route('spds.index') }}" class="sd-btn">
        <i class="bi bi-arrow-left"></i>
        <span>Back</span>
    </a>
</div>


{{-- Employee & Project --}}
<div class="row g-4 mb-4">

    {{-- Employee Information --}}
    <div class="col-xl-6">
        <div class="sd-card">
            <div class="sd-card-header">
                <div>
                    <h2 class="sd-card-title">Employee Information</h2>
                    <p class="sd-card-desc">Employee assigned to this SPD</p>
                </div>
            </div>
            <div class="sd-card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Employee Name</span>
                        <div class="sd-kv-value">{{ $spd->employee->full_name ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">NIK</span>
                        <div class="sd-kv-value sd-mono">{{ $spd->employee->nik ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Division</span>
                        <div class="sd-kv-value">{{ $spd->employee->division->name ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Position</span>
                        <div class="sd-kv-value">{{ $spd->employee->position->name ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Cost Level</span>
                        <div class="sd-kv-value">
                            @if ($spd->employee->costLevel)
                                <span class="sd-chip">{{ $spd->employee->costLevel->name }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Current SPD Limit</span>
                        <div class="sd-kv-value sd-mono">{{ number_format($spd->employee->spd_limit, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Project Information --}}
    <div class="col-xl-6">
        <div class="sd-card">
            <div class="sd-card-header">
                <div>
                    <h2 class="sd-card-title">Project Information</h2>
                    <p class="sd-card-desc">Project and cost control assignment</p>
                </div>
            </div>
            <div class="sd-card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Project</span>
                        <div class="sd-kv-value">{{ $spd->project->name ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Cost Center</span>
                        <div class="sd-kv-value sd-mono">{{ $spd->project->cost_center ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Project Location</span>
                        <div class="sd-kv-value">{{ $spd->project->location ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Cost Control</span>
                        <div class="sd-kv-value">{{ $spd->approvalDocument->full_name ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Manager</span>
                        <div class="sd-kv-value">{{ $spd->manager->full_name ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="sd-kv-label">Created By</span>
                        <div class="sd-kv-value sd-mono">{{ $spd->creator->username ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>


{{-- Travel Information --}}
<div class="sd-card mb-4" style="height:auto;">
    <div class="sd-card-header">
        <div>
            <h2 class="sd-card-title">Travel Information</h2>
            <p class="sd-card-desc">Business trip schedule and transportation details</p>
        </div>
    </div>
    <div class="sd-card-body">

        {{-- Route --}}
        <div class="sd-route">
            <div>
                <span class="sd-kv-label">From</span>
                <div class="sd-route-place">{{ $spd->from ?? '-' }}</div>
            </div>
            <i class="bi bi-arrow-right sd-route-arrow"></i>
            <div class="sd-route-end">
                <span class="sd-kv-label">Destination</span>
                <div class="sd-route-place">{{ $spd->destination ?? '-' }}</div>
            </div>
        </div>

        <div class="row g-3">
            {{-- Travel Type --}}
            <div class="col-6 col-md-4 col-xl-3">
                <span class="sd-kv-label">Travel Type</span>
                <div class="sd-kv-value">
                    @if ($spd->travel_type === 'domestic')
                        <span class="sd-chip"><i class="bi bi-geo-alt"></i>Domestic</span>
                    @else
                        <span class="sd-chip"><i class="bi bi-globe"></i>International</span>
                    @endif
                </div>
            </div>

            {{-- Transportation --}}
            <div class="col-6 col-md-4 col-xl-3">
                <span class="sd-kv-label">Transportation</span>
                <div class="sd-kv-value">
                    @switch($spd->transportation)
                        @case('car')
                            <i class="bi bi-car-front me-1 text-muted"></i>Car
                            @break
                        @case('plane')
                            <i class="bi bi-airplane me-1 text-muted"></i>Plane
                            @break
                        @case('ship')
                            <i class="bi bi-water me-1 text-muted"></i>Ship
                            @break
                        @default
                            <i class="bi bi-three-dots me-1 text-muted"></i>Other
                    @endswitch
                </div>
            </div>

            {{-- Date Departure --}}
            <div class="col-6 col-md-4 col-xl-3">
                <span class="sd-kv-label">Date Departure</span>
                <div class="sd-kv-value sd-mono">{{ $spd->date_departure?->format('d M Y') ?? '-' }}</div>
            </div>

            {{-- Date Return --}}
            <div class="col-6 col-md-4 col-xl-3">
                <span class="sd-kv-label">Date Return</span>
                <div class="sd-kv-value sd-mono">{{ $spd->date_return?->format('d M Y') ?? '-' }}</div>
            </div>

            {{-- Duration --}}
            <div class="col-6 col-md-4 col-xl-3">
                <span class="sd-kv-label">Duration</span>
                <div class="sd-kv-value sd-mono">
                    {{ $spd->total_days }} {{ $spd->total_days == 1 ? 'Day' : 'Days' }}
                </div>
            </div>

            {{-- Advance Payment --}}
            <div class="col-6 col-md-4 col-xl-3">
                <span class="sd-kv-label">Advance Payment</span>
                <div class="sd-kv-value">
                    @if ($spd->advance_payment)
                        <span class="sd-pill sd-pill-green"><span class="sd-dot"></span>Yes</span>
                    @else
                        <span class="sd-pill sd-pill-slate"><span class="sd-dot"></span>No</span>
                    @endif
                </div>
            </div>

            {{-- Rencana Pemesanan Tiket --}}
            <div class="col-12 col-md-4 col-xl-6">
                <span class="sd-kv-label">Rencana Pemesanan Tiket</span>
                <div class="sd-kv-value">
                    @if (($spd->ticket_booking_plan ?? 'pp') === 'one_way')
                        <span class="sd-pill sd-pill-amber"><span class="sd-dot"></span>One Way (Tiket Berangkat Saja)</span>
                    @else
                        <span class="sd-pill sd-pill-blue"><span class="sd-dot"></span>PP (Tiket Berangkat dan Pulang)</span>
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>


{{-- Financial Information --}}
<div class="sd-card mb-4" style="height:auto;">
    <div class="sd-card-header">
        <div>
            <h2 class="sd-card-title">Financial Information</h2>
            <p class="sd-card-desc">Allowance and estimated business trip costs</p>
        </div>
    </div>
    <div class="sd-card-body">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <span class="sd-kv-label">Meals / Day</span>
                <div class="sd-kv-value sd-mono">{{ $currencySymbol }} {{ number_format($spd->meals_per_day, 2, ',', '.') }}</div>
            </div>
            <div class="col-6 col-md-3">
                <span class="sd-kv-label">Allowance / Day</span>
                <div class="sd-kv-value sd-mono">{{ $currencySymbol }} {{ number_format($spd->allowance_per_day, 2, ',', '.') }}</div>
            </div>
            <div class="col-6 col-md-3">
                <span class="sd-kv-label">Local Transport</span>
                <div class="sd-kv-value sd-mono">{{ $currencySymbol }} {{ number_format($spd->local_transport, 2, ',', '.') }}</div>
            </div>
            <div class="col-6 col-md-3">
                <span class="sd-kv-label">Contingencies</span>
                <div class="sd-kv-value sd-mono">{{ $currencySymbol }} {{ number_format($spd->contingencies, 2, ',', '.') }}</div>
            </div>
        </div>

        <div class="sd-total">
            <div>
                <span class="sd-kv-label mb-0">Total Balance Received</span>
                <div class="text-muted" style="font-size:12.5px;">Meals + Allowance + Local Transport + Contingencies</div>
            </div>
            <div class="sd-total-value">{{ $currencySymbol }} {{ number_format($spd->balance_received, 2, ',', '.') }}</div>
        </div>
    </div>
</div>


{{-- Purpose & Note --}}
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="sd-card">
            <div class="sd-card-header">
                <h2 class="sd-card-title">Purpose</h2>
            </div>
            <div class="sd-card-body">
                <div class="sd-kv-value fw-normal" style="white-space: pre-line; color:#334155;">{{ $spd->purpose }}</div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sd-card">
            <div class="sd-card-header">
                <h2 class="sd-card-title">Note</h2>
            </div>
            <div class="sd-card-body">
                @if ($spd->note)
                    <div class="sd-kv-value fw-normal" style="white-space: pre-line; color:#334155;">{{ $spd->note }}</div>
                @else
                    <div class="text-muted" style="font-size:13px;">No additional notes.</div>
                @endif
            </div>
        </div>
    </div>
</div>


{{-- Approval & Monitoring --}}
<div class="sd-card mb-4" style="height:auto;">
    <div class="sd-card-header">
        <div>
            <h2 class="sd-card-title">Approval &amp; Monitoring</h2>
            <p class="sd-card-desc">Approval status for each workflow stage</p>
        </div>
    </div>
    <div class="sd-card-body">
        <div class="row g-3">

            {{-- Manager Approval --}}
            <div class="col-lg-6">
                <div class="sd-step">
                    <div class="sd-step-head">
                        <div>
                            <span class="sd-kv-label">Step 1</span>
                            <div class="sd-kv-value">Manager Approval</div>
                            <div class="text-muted" style="font-size:12.5px;">{{ $spd->manager->full_name ?? '-' }}</div>
                        </div>

                        @if ($spd->manager_approved_at)
                            <span class="sd-pill sd-pill-green"><span class="sd-dot"></span>Approved</span>
                        @elseif ($spd->status === 'rejected' && $spd->manager_rejection_reason)
                            <span class="sd-pill sd-pill-red"><span class="sd-dot"></span>Rejected</span>
                        @else
                            <span class="sd-pill sd-pill-amber"><span class="sd-dot"></span>Pending</span>
                        @endif
                    </div>

                    @if ($spd->manager_approved_at)
                        <div class="mt-3">
                            <span class="sd-kv-label">Approved on</span>
                            <div class="sd-kv-value sd-mono">{{ $spd->manager_approved_at->format('d M Y, H:i') }}</div>
                        </div>
                    @endif

                    @if ($spd->manager_rejection_reason)
                        <div class="sd-reject-box">
                            <strong>Rejection Reason</strong>
                            {{ $spd->manager_rejection_reason }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Cost Control Approval --}}
            <div class="col-lg-6">
                <div class="sd-step">
                    <div class="sd-step-head">
                        <div>
                            <span class="sd-kv-label">Step 2</span>
                            <div class="sd-kv-value">Cost Control Approval</div>
                            <div class="text-muted" style="font-size:12.5px;">{{ $spd->approvalDocument->full_name ?? '-' }}</div>
                        </div>

                        @if ($spd->document_approved_at)
                            <span class="sd-pill sd-pill-green"><span class="sd-dot"></span>Approved</span>
                        @elseif ($spd->status === 'rejected' && $spd->document_rejection_reason)
                            <span class="sd-pill sd-pill-red"><span class="sd-dot"></span>Rejected</span>
                        @else
                            <span class="sd-pill sd-pill-amber"><span class="sd-dot"></span>Pending</span>
                        @endif
                    </div>

                    @if ($spd->document_approved_at)
                        <div class="mt-3">
                            <span class="sd-kv-label">Approved on</span>
                            <div class="sd-kv-value sd-mono">{{ $spd->document_approved_at->format('d M Y, H:i') }}</div>
                        </div>
                    @endif

                    @if ($spd->document_rejection_reason)
                        <div class="sd-reject-box">
                            <strong>Rejection Reason</strong>
                            {{ $spd->document_rejection_reason }}
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>


{{-- Request Information --}}
<div class="sd-card" style="height:auto;">
    <div class="sd-card-header">
        <h2 class="sd-card-title">Request Information</h2>
    </div>
    <div class="sd-card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <span class="sd-kv-label">Created By</span>
                <div class="sd-kv-value sd-mono">{{ $spd->creator->username ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <span class="sd-kv-label">Created At</span>
                <div class="sd-kv-value sd-mono">{{ $spd->created_at?->format('d M Y, H:i') ?? '-' }}</div>
            </div>
        </div>
    </div>
</div>

</div>

@endsection
