@extends('layouts.app')

@section('title', 'Employee Detail — ' . ($employee->full_name ?: 'Employee') . ' — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .employee-detail-shell {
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

    .employee-detail-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Header */
    .employee-detail-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .employee-detail-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
        transition: color 150ms ease;
    }

    .employee-detail-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    .employee-detail-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .employee-detail-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .employee-detail-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0 0 4px 0;
    }

    .employee-detail-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .employee-detail-shell .ed-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Buttons */
    .employee-detail-shell .ed-btn {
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

    .employee-detail-shell .ed-btn i {
        font-size: 14px;
        line-height: 1;
    }

    .employee-detail-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .employee-detail-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .employee-detail-shell .ed-btn-primary:active {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
        color: #FFFFFF;
    }

    .employee-detail-shell .ed-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .employee-detail-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .employee-detail-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .employee-detail-shell .ed-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    /* Cards */
    .employee-detail-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .employee-detail-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        background: var(--ed-surface);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .employee-detail-shell .ed-card-title {
        font-size: 15.5px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .employee-detail-shell .ed-card-subtitle {
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin: 2px 0 0 0;
    }

    .employee-detail-shell .ed-card-body {
        padding: 20px;
    }

    /* Status Pills */
    .employee-detail-shell .ed-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.35;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .employee-detail-shell .ed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .employee-detail-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .employee-detail-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .employee-detail-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .employee-detail-shell .ed-pill-amber .ed-dot { background: #D97706; }
    .employee-detail-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .employee-detail-shell .ed-pill-slate .ed-dot { background: #64748B; }
    .employee-detail-shell .ed-pill-blue { background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE; }

    /* Profile Summary */
    .employee-detail-shell .ed-profile-layout {
        display: flex;
        align-items: flex-start;
        gap: 20px;
    }

    .employee-detail-shell .ed-avatar {
        width: 96px;
        height: 96px;
        border-radius: 8px;
        border: 1px solid var(--ed-border);
        object-fit: cover;
        flex-shrink: 0;
        background: var(--ed-surface-muted);
    }

    .employee-detail-shell .ed-avatar-fallback {
        width: 96px;
        height: 96px;
        border-radius: 8px;
        border: 1px solid var(--ed-border);
        background: var(--ed-surface-muted);
        color: #64748B;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        flex-shrink: 0;
    }

    .employee-detail-shell .ed-profile-main {
        flex: 1 1 auto;
        min-width: 0;
    }

    .employee-detail-shell .ed-profile-name-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .employee-detail-shell .ed-profile-name {
        font-size: 20px;
        font-weight: 600;
        color: var(--ed-text-primary);
        margin: 0;
        line-height: 1.3;
    }

    .employee-detail-shell .ed-profile-nik {
        font-size: 13px;
        color: var(--ed-text-secondary);
        margin-bottom: 14px;
    }

    .employee-detail-shell .ed-profile-meta {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        padding-top: 14px;
        border-top: 1px solid #F1F5F9;
    }

    /* Clean Key-Value Grid (no nested mini-cards) */
    .employee-detail-shell .ed-kv-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0 28px;
    }

    .employee-detail-shell .ed-kv-grid-3 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .employee-detail-shell .ed-kv-item {
        padding: 11px 0;
        border-bottom: 1px solid #F1F5F9;
        min-width: 0;
    }

    .employee-detail-shell .ed-kv-span-full {
        grid-column: 1 / -1;
    }

    .employee-detail-shell .ed-kv-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-muted);
        margin-bottom: 3px;
        line-height: 1.35;
    }

    .employee-detail-shell .ed-kv-value {
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.45;
        overflow-wrap: break-word;
        word-break: break-word;
    }

    .employee-detail-shell .ed-kv-value-muted {
        color: var(--ed-text-muted);
        font-weight: 400;
    }

    .employee-detail-shell .ed-empty-account {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 16px;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
    }

    @media (max-width: 991.98px) {
        .employee-detail-shell .ed-kv-grid-3 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .employee-detail-shell .ed-profile-layout {
            flex-direction: column;
            gap: 14px;
        }

        .employee-detail-shell .ed-profile-meta,
        .employee-detail-shell .ed-kv-grid,
        .employee-detail-shell .ed-kv-grid-3 {
            grid-template-columns: minmax(0, 1fr);
            gap: 0;
        }

        .employee-detail-shell .ed-profile-meta {
            gap: 12px;
        }
    }

    @media (max-width: 575.98px) {
        .employee-detail-shell .ed-header-actions {
            width: 100%;
        }

        .employee-detail-shell .ed-header-actions .ed-btn {
            flex: 1 1 auto;
        }

        .employee-detail-shell .ed-card-header,
        .employee-detail-shell .ed-card-body {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 employee-detail-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>HR Management</span>
        <span>/</span>
        <a href="{{ route('employees.index') }}">Employee Directory</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">{{ $employee->full_name ?: 'Employee Detail' }}</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <h1 class="ed-page-title">Employee Detail</h1>
            <p class="ed-page-subtitle">
                Employee profile, organizational placement, employment record, and system account access.
            </p>
        </div>

        <div class="ed-header-actions">
            <a href="{{ route('employees.index') }}" class="ed-btn ed-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Back</span>
            </a>

            @can('view', $employee)
                <button
                    type="button"
                    class="ed-btn ed-btn-quiet"
                    data-bs-toggle="modal"
                    data-bs-target="#digitalBusinessCardModal"
                >
                    <i class="bi bi-qr-code"></i>
                    <span>Digital Business Card</span>
                </button>
            @endcan

            @can('update', $employee)
                <a href="{{ route('employees.edit', $employee) }}" class="ed-btn ed-btn-primary">
                    <i class="bi bi-pencil"></i>
                    <span>Edit Employee</span>
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius: 8px; font-size: 13px;">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius: 8px; font-size: 13px;">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Profile Summary Card --}}
    <div class="ed-card">
        <div class="ed-card-body">
            <div class="ed-profile-layout">
                @if($employee->photo)
                    <img
                        src="{{ asset('storage/' . $employee->photo) }}"
                        alt="{{ $employee->full_name }}"
                        class="ed-avatar"
                    >
                @else
                    <div class="ed-avatar-fallback" aria-hidden="true">
                        <i class="bi bi-person"></i>
                    </div>
                @endif

                <div class="ed-profile-main">
                    <div class="ed-profile-name-row">
                        <h2 class="ed-profile-name">{{ $employee->full_name }}</h2>

                        @if($employee->employee_status === 'Permanent')
                            <span class="ed-pill ed-pill-green">
                                <span class="ed-dot"></span>
                                <span>Permanent</span>
                            </span>
                        @else
                            <span class="ed-pill ed-pill-amber">
                                <span class="ed-dot"></span>
                                <span>Contract</span>
                            </span>
                        @endif
                    </div>

                    <div class="ed-profile-nik">
                        Employee ID / NIK: <span class="ed-mono fw-semibold text-dark">{{ $employee->nik ?: '-' }}</span>
                    </div>

                    <div class="ed-profile-meta">
                        <div>
                            <div class="ed-kv-label">Position</div>
                            <div class="ed-kv-value">{{ $employee->position?->name ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="ed-kv-label">Division</div>
                            <div class="ed-kv-value">{{ $employee->division?->name ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="ed-kv-label">Project / Placement</div>
                            <div class="ed-kv-value">{{ $employee->project?->name ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Personal Information --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <div>
                <h2 class="ed-card-title">Personal Information</h2>
                <p class="ed-card-subtitle">Basic personal and demographic information</p>
            </div>
        </div>
        <div class="ed-card-body">
            <div class="ed-kv-grid">
                <div class="ed-kv-item">
                    <div class="ed-kv-label">Full Name</div>
                    <div class="ed-kv-value">{{ $employee->full_name ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">NIK</div>
                    <div class="ed-kv-value ed-mono">{{ $employee->nik ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">Birth Place</div>
                    <div class="ed-kv-value">{{ $employee->birth_place ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">Birth Date</div>
                    <div class="ed-kv-value ed-mono">{{ $employee->birth_date?->format('d F Y') ?? '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">Gender</div>
                    <div class="ed-kv-value">{{ $employee->gender ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">Religion</div>
                    <div class="ed-kv-value">{{ $employee->religion ?: '-' }}</div>
                </div>
                <div class="ed-kv-item ed-kv-span-full" style="border-bottom: 0; padding-bottom: 0;">
                    <div class="ed-kv-label">Address</div>
                    <div class="ed-kv-value">{{ $employee->address ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Contact & Identification --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <div>
                <h2 class="ed-card-title">Contact &amp; Identification</h2>
                <p class="ed-card-subtitle">Contact details and government identification</p>
            </div>
        </div>
        <div class="ed-card-body">
            <div class="ed-kv-grid ed-kv-grid-3">
                <div class="ed-kv-item">
                    <div class="ed-kv-label">Email Address</div>
                    <div class="ed-kv-value">{{ $employee->email ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">Phone Number</div>
                    <div class="ed-kv-value ed-mono">{{ $employee->phone_number ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">NIK KTP</div>
                    <div class="ed-kv-value ed-mono">{{ $employee->nik_ktp ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">NPWP</div>
                    <div class="ed-kv-value ed-mono">{{ $employee->npwp ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">BPJS Health</div>
                    <div class="ed-kv-value ed-mono">{{ $employee->bpjs_health ?: '-' }}</div>
                </div>
                <div class="ed-kv-item">
                    <div class="ed-kv-label">BPJS Employment</div>
                    <div class="ed-kv-value ed-mono">{{ $employee->bpjs_employment ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Organization & Employment --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="ed-card h-100 mb-0">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Organization</h2>
                        <p class="ed-card-subtitle">Organizational structure and reporting line</p>
                    </div>
                </div>
                <div class="ed-card-body">
                    <div class="ed-kv-grid" style="grid-template-columns: minmax(0, 1fr);">
                        <div class="ed-kv-item">
                            <div class="ed-kv-label">Division</div>
                            <div class="ed-kv-value">{{ $employee->division?->name ?? '-' }}</div>
                        </div>
                        <div class="ed-kv-item">
                            <div class="ed-kv-label">Position</div>
                            <div class="ed-kv-value">{{ $employee->position?->name ?? '-' }}</div>
                        </div>
                        <div class="ed-kv-item">
                            <div class="ed-kv-label">Project / Placement</div>
                            <div class="ed-kv-value">{{ $employee->project?->name ?? '-' }}</div>
                        </div>
                        <div class="ed-kv-item">
                            <div class="ed-kv-label">Cost Level</div>
                            <div class="ed-kv-value">{{ $employee->costLevel?->name ?? '-' }}</div>
                        </div>
                        <div class="ed-kv-item" style="border-bottom: 0; padding-bottom: 0;">
                            <div class="ed-kv-label">Report To</div>
                            <div class="ed-kv-value">{{ $employee->manager?->full_name ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ed-card h-100 mb-0">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Employment &amp; Leave</h2>
                        <p class="ed-card-subtitle">Employment status, contract period, and leave entitlement</p>
                    </div>
                </div>
                <div class="ed-card-body">
                    <div class="ed-kv-grid">
                        <div class="ed-kv-item">
                            <div class="ed-kv-label">Employee Status</div>
                            <div class="ed-kv-value">
                                @if($employee->employee_status === 'Permanent')
                                    <span class="ed-pill ed-pill-green">
                                        <span class="ed-dot"></span>
                                        <span>Permanent</span>
                                    </span>
                                @else
                                    <span class="ed-pill ed-pill-amber">
                                        <span class="ed-dot"></span>
                                        <span>Contract</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="ed-kv-item">
                            <div class="ed-kv-label">SPD Limit</div>
                            <div class="ed-kv-value ed-mono">{{ number_format($employee->spd_limit) }}</div>
                        </div>

                        @if($employee->employee_status === 'Contract')
                            <div class="ed-kv-item">
                                <div class="ed-kv-label">Contract Start Date</div>
                                <div class="ed-kv-value ed-mono">{{ $employee->contract_start_date?->format('d F Y') ?? '-' }}</div>
                            </div>
                            <div class="ed-kv-item">
                                <div class="ed-kv-label">Contract End Date</div>
                                <div class="ed-kv-value ed-mono">{{ $employee->contract_end_date?->format('d F Y') ?? '-' }}</div>
                            </div>
                        @endif

                        <div class="ed-kv-item">
                            <div class="ed-kv-label">Total Annual Leave</div>
                            <div class="ed-kv-value ed-mono">
                                {{ number_format($employee->total_annual_leave) }}
                                <span class="ed-kv-value-muted">days</span>
                            </div>
                        </div>
                        <div class="ed-kv-item">
                            <div class="ed-kv-label">Active Annual Leave</div>
                            <div class="ed-kv-value ed-mono">
                                {{ number_format($employee->total_annual_leave - $remainingAnnualLeave) }}
                                <span class="ed-kv-value-muted">days</span>
                            </div>
                        </div>
                        <div class="ed-kv-item ed-kv-span-full" style="border-bottom: 0; padding-bottom: 0;">
                            <div class="ed-kv-label">Remaining Annual Leave</div>
                            <div class="ed-kv-value ed-mono fw-semibold" style="color: #15803D; font-size: 15px;">
                                {{ number_format($remainingAnnualLeave) }}
                                <span class="fw-normal" style="font-size: 13px; color: #166534;">days</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Login Account --}}
    <div class="ed-card mb-0">
        <div class="ed-card-header">
            <div>
                <h2 class="ed-card-title">Login Account</h2>
                <p class="ed-card-subtitle">System access and assigned roles</p>
            </div>
        </div>
        <div class="ed-card-body">
            @if($employee->user)
                <div class="ed-kv-grid ed-kv-grid-3">
                    <div class="ed-kv-item" style="border-bottom: 0; padding-bottom: 0;">
                        <div class="ed-kv-label">Username</div>
                        <div class="ed-kv-value ed-mono">{{ $employee->user->username }}</div>
                    </div>
                    <div class="ed-kv-item" style="border-bottom: 0; padding-bottom: 0;">
                        <div class="ed-kv-label">Account Status</div>
                        <div class="ed-kv-value">
                            @if($employee->user->is_active)
                                <span class="ed-pill ed-pill-green">
                                    <span class="ed-dot"></span>
                                    <span>Active</span>
                                </span>
                            @else
                                <span class="ed-pill ed-pill-slate">
                                    <span class="ed-dot"></span>
                                    <span>Inactive</span>
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="ed-kv-item" style="border-bottom: 0; padding-bottom: 0;">
                        <div class="ed-kv-label">Assigned Role</div>
                        <div class="ed-kv-value d-flex flex-wrap gap-1 pt-1">
                            @forelse($employee->user->roles as $role)
                                <span class="ed-pill ed-pill-blue">{{ $role->name }}</span>
                            @empty
                                <span class="ed-kv-value-muted">No role assigned</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @else
                <div class="ed-empty-account">
                    <i class="bi bi-info-circle text-secondary fs-5"></i>
                    <div>
                        <div class="fw-semibold" style="font-size: 13.5px; color: #0F172A;">No Login Account</div>
                        <div class="text-muted" style="font-size: 12.5px;">This employee does not have a login account.</div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Digital Business Card Modal --}}
    @include('hr.employees.partials.business_card_modal')

</div>
@endsection
