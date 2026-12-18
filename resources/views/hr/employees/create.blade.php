@extends('layouts.app')

@section('title', 'Add Employee — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .employee-create-shell {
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
        --ed-danger: #DC2626;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ed-text-primary);
        -webkit-font-smoothing: antialiased;
    }

    .employee-create-shell .ed-form-container {
        max-width: 1080px;
    }

    .employee-create-shell .ed-mono,
    .employee-create-shell input[type="date"],
    .employee-create-shell input[type="number"] {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Header */
    .employee-create-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .employee-create-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
        transition: color 150ms ease;
    }

    .employee-create-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    .employee-create-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .employee-create-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .employee-create-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0 0 4px 0;
    }

    .employee-create-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    /* Buttons */
    .employee-create-shell .ed-btn {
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

    .employee-create-shell .ed-btn i {
        font-size: 14px;
        line-height: 1;
    }

    .employee-create-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .employee-create-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .employee-create-shell .ed-btn-primary:active {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
        color: #FFFFFF;
    }

    .employee-create-shell .ed-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .employee-create-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .employee-create-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .employee-create-shell .ed-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    /* Cards */
    .employee-create-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .employee-create-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        background: var(--ed-surface);
    }

    .employee-create-shell .ed-card-title {
        font-size: 15.5px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .employee-create-shell .ed-card-subtitle {
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin: 2px 0 0 0;
    }

    .employee-create-shell .ed-card-body {
        padding: 20px;
    }

    /* Form Controls */
    .employee-create-shell .form-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
        line-height: 1.35;
    }

    .employee-create-shell .ed-required {
        color: var(--ed-danger);
        margin-left: 2px;
    }

    .employee-create-shell .form-control,
    .employee-create-shell .form-select {
        font-size: 13px;
        color: var(--ed-text-primary);
        background-color: var(--ed-surface);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        height: 36px;
        min-height: 36px;
        padding: 6px 11px;
        line-height: 1.4;
        box-shadow: none;
        transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
    }

    .employee-create-shell textarea.form-control {
        height: auto;
        min-height: 82px;
        padding: 8px 11px;
    }

    .employee-create-shell input[type="file"].form-control {
        padding: 6px 10px;
    }

    .employee-create-shell select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding-right: 2.15rem !important;
    }

    .employee-create-shell select::picker-icon {
        display: none !important;
        content: none !important;
    }

    .employee-create-shell .form-control::placeholder {
        color: #94A3B8;
        font-family: 'Inter', sans-serif;
    }

    .employee-create-shell .form-control:focus,
    .employee-create-shell .form-select:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        outline: none;
    }

    .employee-create-shell .form-control:disabled,
    .employee-create-shell .form-select:disabled {
        background-color: #F1F5F9;
        border-color: var(--ed-border);
        color: #94A3B8;
        cursor: not-allowed;
    }

    .employee-create-shell .form-control.is-invalid,
    .employee-create-shell .form-select.is-invalid {
        border-color: var(--ed-danger);
    }

    .employee-create-shell .form-control.is-invalid:focus,
    .employee-create-shell .form-select.is-invalid:focus {
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
    }

    .employee-create-shell .invalid-feedback {
        font-size: 12px;
        color: var(--ed-danger);
        margin-top: 4px;
    }

    .employee-create-shell .ed-help-text {
        display: block;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-top: 5px;
        line-height: 1.4;
    }

    .employee-create-shell .ed-account-box {
        padding: 12px 14px;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
    }

    .employee-create-shell .form-check-input:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    .employee-create-shell .form-check-input:checked {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
    }

    /* Form Actions Bar */
    .employee-create-shell .ed-form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        padding-top: 4px;
        margin-bottom: 16px;
    }

    @media (max-width: 575.98px) {
        .employee-create-shell .ed-page-header .ed-btn {
            width: 100%;
        }

        .employee-create-shell .ed-form-actions {
            flex-direction: column-reverse;
            align-items: stretch;
        }

        .employee-create-shell .ed-form-actions .ed-btn {
            width: 100%;
        }

        .employee-create-shell .ed-card-header,
        .employee-create-shell .ed-card-body {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 employee-create-shell">
    <div class="ed-form-container">

        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="ed-breadcrumb">
            <span>HR Management</span>
            <span>/</span>
            <a href="{{ route('employees.index') }}">Employee Directory</a>
            <span>/</span>
            <span class="ed-bc-active" aria-current="page">Add Employee</span>
        </nav>

        {{-- Page Header --}}
        <div class="ed-page-header">
            <div>
                <h1 class="ed-page-title">Add Employee</h1>
                <p class="ed-page-subtitle">Create a new employee master record, organizational placement, and optional login account.</p>
            </div>

            <a href="{{ route('employees.index') }}" class="ed-btn ed-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Back to Directory</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger mb-4" role="alert" style="border-radius: 8px; font-size: 13px;">
                <div class="fw-semibold mb-1">
                    <i class="bi bi-exclamation-triangle me-1"></i> Please check the following errors:
                </div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('employees.store') }}"
            enctype="multipart/form-data"
        >
            @csrf

            {{-- Personal Information --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Personal Information</h2>
                    <p class="ed-card-subtitle">Employee identity and demographic details</p>
                </div>

                <div class="ed-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="nik" class="form-label">NIK <span class="ed-required">*</span></label>
                            <input
                                type="text"
                                id="nik"
                                name="nik"
                                class="form-control ed-mono @error('nik') is-invalid @enderror"
                                value="{{ old('nik') }}"
                                required
                            >
                            @error('nik')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-8">
                            <label for="full_name" class="form-label">Full Name <span class="ed-required">*</span></label>
                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                class="form-control @error('full_name') is-invalid @enderror"
                                value="{{ old('full_name') }}"
                                required
                            >
                            @error('full_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="birth_place" class="form-label">Birth Place</label>
                            <input
                                type="text"
                                id="birth_place"
                                name="birth_place"
                                class="form-control @error('birth_place') is-invalid @enderror"
                                value="{{ old('birth_place') }}"
                            >
                            @error('birth_place')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="birth_date" class="form-label">Birth Date</label>
                            <input
                                type="date"
                                id="birth_date"
                                name="birth_date"
                                class="form-control @error('birth_date') is-invalid @enderror"
                                value="{{ old('birth_date') }}"
                            >
                            @error('birth_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="religion" class="form-label">Religion <span class="ed-required">*</span></label>
                            <select
                                id="religion"
                                name="religion"
                                class="form-select @error('religion') is-invalid @enderror"
                                required
                            >
                                <option value="">Select Religion</option>
                                @foreach ([
                                    'Islam',
                                    'Hindu',
                                    'Buddha',
                                    'Kristen',
                                    'Katolik',
                                    'Kong Hu Cu'
                                ] as $religion)
                                    <option value="{{ $religion }}" @selected(old('religion') === $religion)>
                                        {{ $religion }}
                                    </option>
                                @endforeach
                            </select>
                            @error('religion')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="gender" class="form-label">Gender <span class="ed-required">*</span></label>
                            <select
                                id="gender"
                                name="gender"
                                class="form-select @error('gender') is-invalid @enderror"
                                required
                            >
                                <option value="">Select Gender</option>
                                <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                                <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                            </select>
                            @error('gender')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="address" class="form-label">Address</label>
                            <textarea
                                id="address"
                                name="address"
                                rows="3"
                                class="form-control @error('address') is-invalid @enderror"
                            >{{ old('address') }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Contact & Identification --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Contact &amp; Identification</h2>
                    <p class="ed-card-subtitle">Contact information and government registration numbers</p>
                </div>

                <div class="ed-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="email" class="form-label">Email <span class="ed-required">*</span></label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                required
                            >
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <input
                                type="text"
                                id="phone_number"
                                name="phone_number"
                                class="form-control ed-mono @error('phone_number') is-invalid @enderror"
                                value="{{ old('phone_number') }}"
                            >
                            @error('phone_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="nik_ktp" class="form-label">NIK KTP</label>
                            <input
                                type="text"
                                id="nik_ktp"
                                name="nik_ktp"
                                class="form-control ed-mono @error('nik_ktp') is-invalid @enderror"
                                value="{{ old('nik_ktp') }}"
                                placeholder="16 digit NIK KTP"
                                maxlength="30"
                            >
                            @error('nik_ktp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="npwp" class="form-label">NPWP</label>
                            <input
                                type="text"
                                id="npwp"
                                name="npwp"
                                class="form-control ed-mono @error('npwp') is-invalid @enderror"
                                value="{{ old('npwp') }}"
                            >
                            @error('npwp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="bpjs_health" class="form-label">BPJS Health</label>
                            <input
                                type="text"
                                id="bpjs_health"
                                name="bpjs_health"
                                class="form-control ed-mono @error('bpjs_health') is-invalid @enderror"
                                value="{{ old('bpjs_health') }}"
                            >
                            @error('bpjs_health')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="bpjs_employment" class="form-label">BPJS Employment</label>
                            <input
                                type="text"
                                id="bpjs_employment"
                                name="bpjs_employment"
                                class="form-control ed-mono @error('bpjs_employment') is-invalid @enderror"
                                value="{{ old('bpjs_employment') }}"
                            >
                            @error('bpjs_employment')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Organization --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Organization</h2>
                    <p class="ed-card-subtitle">Division, position, project placement, and reporting line</p>
                </div>

                <div class="ed-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="division_id" class="form-label">Division <span class="ed-required">*</span></label>
                            <select
                                name="division_id"
                                id="division_id"
                                class="form-select @error('division_id') is-invalid @enderror"
                                required
                            >
                                <option value="">Select Division</option>
                                @foreach ($divisions as $division)
                                    <option value="{{ $division->id }}" @selected(old('division_id') == $division->id)>
                                        {{ $division->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('division_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="position_id" class="form-label">Position <span class="ed-required">*</span></label>
                            <select
                                name="position_id"
                                id="position_id"
                                class="form-select @error('position_id') is-invalid @enderror"
                                required
                                disabled
                            >
                                <option value="">Select Position</option>
                                @foreach ($positions as $position)
                                    <option
                                        value="{{ $position->id }}"
                                        data-division-id="{{ $position->division_id }}"
                                        @selected(old('position_id') == $position->id)
                                    >
                                        {{ $position->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('position_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="project_id" class="form-label">Project</label>
                            <select
                                id="project_id"
                                name="project_id"
                                class="form-select @error('project_id') is-invalid @enderror"
                            >
                                <option value="">No Project</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>
                                        {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="cost_level_id" class="form-label">Cost Level <span class="ed-required">*</span></label>
                            <select
                                id="cost_level_id"
                                name="cost_level_id"
                                class="form-select @error('cost_level_id') is-invalid @enderror"
                                required
                            >
                                <option value="">Select Cost Level</option>
                                @foreach ($costLevels as $costLevel)
                                    <option value="{{ $costLevel->id }}" @selected(old('cost_level_id') == $costLevel->id)>
                                        {{ $costLevel->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('cost_level_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="report_to" class="form-label">Report To</label>
                            <select
                                id="report_to"
                                name="report_to"
                                class="form-select @error('report_to') is-invalid @enderror"
                            >
                                <option value="">No Manager</option>
                                @foreach ($managers as $manager)
                                    <option value="{{ $manager->id }}" @selected(old('report_to') == $manager->id)>
                                        {{ $manager->full_name }} — {{ $manager->nik }}
                                    </option>
                                @endforeach
                            </select>
                            @error('report_to')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Employment --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Employment</h2>
                    <p class="ed-card-subtitle">Employment status, contract period, SPD limit, and leave quota</p>
                </div>

                <div class="ed-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="employee_status" class="form-label">Employee Status <span class="ed-required">*</span></label>
                            <select
                                name="employee_status"
                                id="employee_status"
                                class="form-select @error('employee_status') is-invalid @enderror"
                                required
                            >
                                <option value="">Select Status</option>
                                <option value="Contract" @selected(old('employee_status') === 'Contract')>Contract</option>
                                <option value="Permanent" @selected(old('employee_status') === 'Permanent')>Permanent</option>
                            </select>
                            @error('employee_status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 contract-field">
                            <label for="contract_start_date" class="form-label">Contract Start Date</label>
                            <input
                                type="date"
                                id="contract_start_date"
                                name="contract_start_date"
                                class="form-control @error('contract_start_date') is-invalid @enderror"
                                value="{{ old('contract_start_date') }}"
                            >
                            @error('contract_start_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 contract-field">
                            <label for="contract_end_date" class="form-label">Contract End Date</label>
                            <input
                                type="date"
                                id="contract_end_date"
                                name="contract_end_date"
                                class="form-control @error('contract_end_date') is-invalid @enderror"
                                value="{{ old('contract_end_date') }}"
                            >
                            @error('contract_end_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="spd_limit" class="form-label">SPD Limit <span class="ed-required">*</span></label>
                            <input
                                type="number"
                                id="spd_limit"
                                name="spd_limit"
                                class="form-control @error('spd_limit') is-invalid @enderror"
                                min="0"
                                step="0.01"
                                value="{{ old('spd_limit', 0) }}"
                                required
                            >
                            @error('spd_limit')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="total_annual_leave" class="form-label">Total Annual Leave <span class="ed-required">*</span></label>
                            <input
                                type="number"
                                id="total_annual_leave"
                                name="total_annual_leave"
                                class="form-control @error('total_annual_leave') is-invalid @enderror"
                                min="0"
                                max="366"
                                step="0.5"
                                value="{{ old('total_annual_leave', 12) }}"
                                required
                            >
                            @error('total_annual_leave')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Photo & Login Account --}}
            <div class="ed-card">
                <div class="ed-card-header">
                    <h2 class="ed-card-title">Photo &amp; Login Account</h2>
                    <p class="ed-card-subtitle">Profile photo upload and optional system login provisioning</p>
                </div>

                <div class="ed-card-body">
                    <div class="row g-3 align-items-start">
                        <div class="col-md-6">
                            <label for="photo" class="form-label">Photo</label>
                            <input
                                type="file"
                                id="photo"
                                name="photo"
                                class="form-control @error('photo') is-invalid @enderror"
                                accept=".jpg,.jpeg,.png,.webp"
                            >
                            @error('photo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <span class="ed-help-text">Accepted formats: JPG, JPEG, PNG, WEBP (maximum 2 MB).</span>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">System Account</label>
                            <div class="ed-account-box">
                                <div class="form-check mb-0">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="create_account"
                                        value="1"
                                        id="create_account"
                                        @checked(old('create_account'))
                                    >
                                    <label class="form-check-label fw-medium" style="font-size: 13px;" for="create_account">
                                        Create Login Account
                                    </label>
                                </div>
                                <span class="ed-help-text">
                                    Username will use the employee NIK. Temporary password will be generated for first login.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="ed-form-actions">
                <a href="{{ route('employees.index') }}" class="ed-btn ed-btn-quiet">
                    <span>Cancel</span>
                </a>

                <button type="submit" class="ed-btn ed-btn-primary">
                    <i class="bi bi-check-lg"></i>
                    <span>Save Employee</span>
                </button>
            </div>

        </form>

    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleContractFields() {
        const status = document.getElementById('employee_status').value;
        const fields = document.querySelectorAll('.contract-field');

        fields.forEach(field => {
            field.style.display = status === 'Contract' ? '' : 'none';
        });
    }

    document
        .getElementById('employee_status')
        .addEventListener('change', toggleContractFields);

    toggleContractFields();

    const divisionSelect = document.getElementById('division_id');
    const positionSelect = document.getElementById('position_id');

    function filterPositions() {
        const divisionId = divisionSelect.value;
        const currentPosition = positionSelect.value;

        positionSelect.value = '';

        Array.from(positionSelect.options).forEach(option => {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            option.hidden = option.dataset.divisionId !== divisionId;
        });

        if (currentPosition) {
            const selectedOption = positionSelect.querySelector(
                `option[value="${currentPosition}"]`
            );

            if (selectedOption && !selectedOption.hidden) {
                positionSelect.value = currentPosition;
            }
        }

        positionSelect.disabled = !divisionId;
    }

    divisionSelect.addEventListener('change', filterPositions);

    filterPositions();
</script>
@endpush
