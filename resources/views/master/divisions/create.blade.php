@extends('layouts.app')

@section('title', 'Add Division — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .division-form-shell {
        --ed-surface: #FFFFFF;
        --ed-surface-muted: #F8FAFC;
        --ed-border: #E2E8F0;
        --ed-border-strong: #CBD5E1;
        --ed-navy: #142B4A;
        --ed-action: #2563EB;
        --ed-action-hover: #1D4ED8;
        --ed-text-primary: #0F172A;
        --ed-text-secondary: #475569;
        --ed-text-muted: #64748B;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ed-text-primary);
        max-width: 760px;
    }

    .division-form-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    .division-form-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    .division-form-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    .division-form-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .division-form-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    .division-form-shell .ed-page-title {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ed-navy);
        margin: 0 0 4px;
        line-height: 1.25;
    }

    .division-form-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    .division-form-shell .ed-btn {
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

    .division-form-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .division-form-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .division-form-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .division-form-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .division-form-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .division-form-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
    }

    .division-form-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
    }

    .division-form-shell .ed-card-body {
        padding: 20px;
    }

    .division-form-shell .form-label {
        font-size: 13px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 6px;
    }

    .division-form-shell .form-label.required::after {
        content: ' *';
        color: #DC2626;
    }

    .division-form-shell .form-control {
        height: 36px;
        font-size: 13.5px;
        color: var(--ed-text-primary);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        padding: 0 12px;
    }

    .division-form-shell .ed-code-input {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 13px;
    }

    .division-form-shell textarea.form-control {
        height: auto;
        padding: 10px 12px;
        line-height: 1.5;
    }

    .division-form-shell .form-control:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    .division-form-shell .ed-status-box {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 8px;
    }

    .division-form-shell .ed-card-footer {
        padding: 14px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface-muted);
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        flex-wrap: wrap;
    }

    @media (max-width: 575.98px) {
        .division-form-shell .ed-card-footer .ed-btn { width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 division-form-shell">

    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Master Data</span>
        <span>/</span>
        <a href="{{ route('divisions.index') }}">Divisions</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Add Division</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <h1 class="ed-page-title">Add Division</h1>
            <p class="ed-page-subtitle">Create a new company division and set its operational status.</p>
        </div>

        <a href="{{ route('divisions.index') }}" class="ed-btn ed-btn-quiet">
            <i class="bi bi-arrow-left"></i>
            <span>Back to Divisions</span>
        </a>
    </div>

    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">Division Information</h2>
        </div>

        <form action="{{ route('divisions.store') }}" method="POST">
            @csrf

            <div class="ed-card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="code" class="form-label required">Division Code</label>
                        <input
                            type="text"
                            id="code"
                            name="code"
                            class="form-control ed-code-input @error('code') is-invalid @enderror"
                            value="{{ old('code') }}"
                            placeholder="Example: IT"
                            maxlength="20"
                            required
                        >
                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="name" class="form-label required">Division Name</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name') }}"
                            placeholder="Example: Information Technology"
                            maxlength="100"
                            required
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea
                            id="description"
                            name="description"
                            class="form-control @error('description') is-invalid @enderror"
                            rows="4"
                            placeholder="Enter division responsibilities and scope..."
                        >{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="ed-status-box">
                            <input type="hidden" name="is_active" value="0">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                class="form-check-input m-0"
                                id="is_active"
                                {{ old('is_active', true) ? 'checked' : '' }}
                            >
                            <label class="form-check-label" for="is_active" style="font-size: 13.5px; font-weight: 500; cursor: pointer;">
                                Active
                                <span style="font-weight: 400; color: var(--ed-text-muted); margin-left: 4px;">— Available for position and employee assignment</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ed-card-footer">
                <a href="{{ route('divisions.index') }}" class="ed-btn ed-btn-quiet">
                    Cancel
                </a>
                <button type="submit" class="ed-btn ed-btn-primary">
                    <i class="bi bi-check-lg"></i>
                    <span>Save Division</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
