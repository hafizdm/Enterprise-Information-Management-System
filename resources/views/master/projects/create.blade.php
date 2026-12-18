@extends('layouts.app')

@section('title', 'Add Project — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .project-form-shell {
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
        max-width: 820px;
        -webkit-font-smoothing: antialiased;
    }

    .project-form-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .project-form-shell .ed-breadcrumb a { color: var(--ed-text-muted); text-decoration: none; }
    .project-form-shell .ed-breadcrumb a:hover { color: var(--ed-action); text-decoration: underline; }
    .project-form-shell .ed-breadcrumb .ed-bc-active { color: var(--ed-text-primary); font-weight: 500; }

    .project-form-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .project-form-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0 0 4px;
    }

    .project-form-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    .project-form-shell .ed-btn {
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
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .project-form-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .project-form-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .project-form-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .project-form-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .project-form-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .project-form-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
    }

    .project-form-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
    }

    .project-form-shell .ed-card-body {
        padding: 20px;
    }

    .project-form-shell .form-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 6px;
    }

    .project-form-shell .form-label.required::after {
        content: ' *';
        color: #DC2626;
    }

    .project-form-shell .form-control,
    .project-form-shell .form-select {
        height: 36px;
        font-size: 13.5px;
        color: var(--ed-text-primary);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        padding: 0 12px;
    }

    .project-form-shell .form-control:focus,
    .project-form-shell .form-select:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    .project-form-shell .ed-card-footer {
        padding: 14px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface-muted);
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        flex-wrap: wrap;
    }

    @media (max-width: 575.98px) {
        .project-form-shell .ed-card-footer .ed-btn { width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 project-form-shell">

    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Master Data</span>
        <span>/</span>
        <a href="{{ route('projects.index') }}">Projects</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Add Project</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <h1 class="ed-page-title">Add Project</h1>
            <p class="ed-page-subtitle">Add new project master data, cost center, and document approver.</p>
        </div>

        <a href="{{ route('projects.index') }}" class="ed-btn ed-btn-quiet">
            <i class="bi bi-arrow-left"></i>
            <span>Back to Projects</span>
        </a>
    </div>

    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">Project Information</h2>
        </div>

        <form action="{{ route('projects.store') }}" method="POST">
            @csrf

            <div class="ed-card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label required">Project Name</label>
                        <input
                            type="text"
                            name="name"
                            id="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name') }}"
                            placeholder="Enter project name"
                            required
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="cost_center" class="form-label required">Cost Center</label>
                        <input
                            type="text"
                            name="cost_center"
                            id="cost_center"
                            class="form-control @error('cost_center') is-invalid @enderror"
                            value="{{ old('cost_center') }}"
                            placeholder="Enter cost center"
                            required
                        >
                        @error('cost_center')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="location" class="form-label required">Location</label>
                        <input
                            type="text"
                            name="location"
                            id="location"
                            class="form-control @error('location') is-invalid @enderror"
                            value="{{ old('location') }}"
                            placeholder="Enter project location"
                            required
                        >
                        @error('location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="approval_employee_id" class="form-label required">Approval Document</label>
                        <select
                            name="approval_employee_id"
                            id="approval_employee_id"
                            class="form-control @error('approval_employee_id') is-invalid @enderror"
                            style="padding: 0 10px;"
                            required
                        >
                            <option value="">Select Employee</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->id }}" {{ old('approval_employee_id') == $employee->id ? 'selected' : '' }}>
                                    {{ $employee->full_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('approval_employee_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="ed-card-footer">
                <a href="{{ route('projects.index') }}" class="ed-btn ed-btn-quiet">Cancel</a>
                <button type="submit" class="ed-btn ed-btn-primary">
                    <i class="bi bi-check-lg"></i>
                    <span>Save Project</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
