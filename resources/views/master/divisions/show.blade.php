@extends('layouts.app')

@section('title', 'Division Detail — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .division-detail-shell {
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

    .division-detail-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-variant-numeric: tabular-nums;
    }

    .division-detail-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    .division-detail-shell .ed-breadcrumb a {
        color: var(--ed-text-muted);
        text-decoration: none;
    }

    .division-detail-shell .ed-breadcrumb a:hover {
        color: var(--ed-action);
    }

    .division-detail-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .division-detail-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    .division-detail-shell .ed-page-title {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ed-navy);
        margin: 0 0 4px;
        line-height: 1.25;
    }

    .division-detail-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    .division-detail-shell .ed-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .division-detail-shell .ed-btn {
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

    .division-detail-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .division-detail-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .division-detail-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .division-detail-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .division-detail-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .division-detail-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .division-detail-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
    }

    .division-detail-shell .ed-card-body {
        padding: 20px;
    }

    .division-detail-shell .ed-detail-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-muted);
        margin-bottom: 4px;
    }

    .division-detail-shell .ed-detail-value {
        font-size: 14px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.5;
    }

    .division-detail-shell .ed-code-chip {
        display: inline-block;
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12.5px;
        font-weight: 500;
        color: var(--ed-navy);
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        padding: 3px 9px;
    }

    .division-detail-shell .ed-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.3;
    }

    .division-detail-shell .ed-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
    }

    .division-detail-shell .ed-status-active {
        background: #ECFDF5;
        color: #15803D;
        border: 1px solid #BBF7D0;
    }

    .division-detail-shell .ed-status-active .ed-status-dot {
        background: #16A34A;
    }

    .division-detail-shell .ed-status-inactive {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        border: 1px solid var(--ed-border);
    }

    .division-detail-shell .ed-status-inactive .ed-status-dot {
        background: #94A3B8;
    }

    .division-detail-shell .ed-meta-row {
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #F1F5F9;
    }

    @media (max-width: 575.98px) {
        .division-detail-shell .ed-header-actions {
            width: 100%;
        }
        .division-detail-shell .ed-header-actions .ed-btn {
            flex: 1 1 auto;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 division-detail-shell">

    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>Master Data</span>
        <span>/</span>
        <a href="{{ route('divisions.index') }}">Divisions</a>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Division Detail</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <h1 class="ed-page-title">Division Detail</h1>
            <p class="ed-page-subtitle">View division profile, code, and operational status.</p>
        </div>

        <div class="ed-header-actions">
            <a href="{{ route('divisions.index') }}" class="ed-btn ed-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Back to Divisions</span>
            </a>
            <a href="{{ route('divisions.edit', $division) }}" class="ed-btn ed-btn-primary">
                <i class="bi bi-pencil"></i>
                <span>Edit Division</span>
            </a>
        </div>
    </div>

    <div class="ed-card">
        <div class="ed-card-header">
            <h2 class="ed-card-title">Division Information</h2>
            @if($division->is_active)
                <span class="ed-status-pill ed-status-active">
                    <span class="ed-status-dot"></span>
                    <span>Active</span>
                </span>
            @else
                <span class="ed-status-pill ed-status-inactive">
                    <span class="ed-status-dot"></span>
                    <span>Inactive</span>
                </span>
            @endif
        </div>

        <div class="ed-card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="ed-detail-label">Division ID</div>
                    <div class="ed-detail-value ed-mono">#{{ $division->id }}</div>
                </div>

                <div class="col-md-4">
                    <div class="ed-detail-label">Division Code</div>
                    <div class="ed-detail-value">
                        <span class="ed-code-chip">{{ $division->code }}</span>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="ed-detail-label">Division Name</div>
                    <div class="ed-detail-value">{{ $division->name }}</div>
                </div>

                <div class="col-12">
                    <div class="ed-detail-label">Description</div>
                    <div class="ed-detail-value" style="font-weight: 400; color: var(--ed-text-secondary);">
                        {{ $division->description ?: '—' }}
                    </div>
                </div>
            </div>

            <div class="row g-3 ed-meta-row">
                <div class="col-md-6">
                    <div class="ed-detail-label">Created At</div>
                    <div class="ed-detail-value ed-mono" style="font-size: 13px; color: var(--ed-text-secondary);">
                        {{ $division->created_at?->format('d M Y H:i') ?? '—' }}
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="ed-detail-label">Updated At</div>
                    <div class="ed-detail-value ed-mono" style="font-size: 13px; color: var(--ed-text-secondary);">
                        {{ $division->updated_at?->format('d M Y H:i') ?? '—' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
