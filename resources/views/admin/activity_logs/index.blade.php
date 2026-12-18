@extends('layouts.app')

@section('title', 'System Activity Log — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .system-activity-shell {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
    }

    .system-activity-shell .sal-mono,
    .system-activity-shell input[type="date"] {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Page Header */
    .system-activity-shell .sal-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: #64748b;
        margin-bottom: 8px;
    }

    .system-activity-shell .sal-breadcrumb .sal-bc-active {
        color: #0f172a;
        font-weight: 500;
    }

    .system-activity-shell .sal-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .system-activity-shell .sal-page-title {
        font-size: 21px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.3;
        color: #0f172a;
        margin: 0 0 4px 0;
    }

    .system-activity-shell .sal-page-subtitle {
        font-size: 13px;
        color: #64748b;
        line-height: 1.5;
        margin: 0;
    }

    /* Buttons — Aligned with EIMS Standard */
    .system-activity-shell .sal-btn {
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

    .system-activity-shell .sal-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .system-activity-shell .sal-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 7px;
    }

    .system-activity-shell .sal-btn-sm i {
        font-size: 13px;
    }

    .system-activity-shell .sal-btn-quiet {
        background-color: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }

    .system-activity-shell .sal-btn-quiet:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .system-activity-shell .sal-btn-quiet:active {
        background-color: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .system-activity-shell .sal-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    .system-activity-shell .sal-btn-outline-blue {
        background-color: #ffffff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .system-activity-shell .sal-btn-outline-blue:hover {
        background-color: #eff6ff;
        border-color: #93c5fd;
        color: #1e40af;
    }

    .system-activity-shell .sal-btn-outline-blue:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    /* Underline Tab Navigation */
    .system-activity-shell .sal-tabs {
        display: flex;
        align-items: center;
        gap: 4px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 20px;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
    }

    .system-activity-shell .sal-tab-link {
        display: inline-flex;
        align-items: center;
        padding: 10px 14px;
        font-size: 13px;
        font-weight: 500;
        color: #64748b;
        text-decoration: none;
        white-space: nowrap;
        border-bottom: 2px solid transparent;
        margin-bottom: -1px;
        transition: color 150ms ease, border-color 150ms ease;
    }

    .system-activity-shell .sal-tab-link:hover {
        color: #0f172a;
    }

    .system-activity-shell .sal-tab-link.is-active {
        color: #2563eb;
        font-weight: 600;
        border-bottom-color: #2563eb;
    }

    /* Cards */
    .system-activity-shell .sal-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .system-activity-shell .sal-card:last-child {
        margin-bottom: 0;
    }

    .system-activity-shell .sal-card-body {
        padding: 16px 20px;
    }

    /* Filter Form */
    .system-activity-shell .form-label {
        font-size: 12px;
        font-weight: 500;
        color: #475569;
        margin-bottom: 5px;
        line-height: 1.35;
    }

    .system-activity-shell .form-control,
    .system-activity-shell .form-select {
        font-size: 13px;
        color: #0f172a;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        height: 36px;
        min-height: 36px;
        padding: 6px 11px;
        line-height: 1.4;
        box-shadow: none;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .system-activity-shell select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding-right: 2.15rem !important;
    }

    .system-activity-shell select::picker-icon {
        display: none !important;
        content: none !important;
    }

    .system-activity-shell .form-control::placeholder {
        color: #94a3b8;
        font-family: 'Inter', sans-serif;
    }

    .system-activity-shell .form-control:focus,
    .system-activity-shell .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        outline: none;
    }

    /* Pills & Code Chips */
    .system-activity-shell .sal-pill {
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

    .system-activity-shell .sal-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .system-activity-shell .sal-pill-green { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .system-activity-shell .sal-pill-green .sal-dot { background: #16a34a; }
    .system-activity-shell .sal-pill-red { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .system-activity-shell .sal-pill-red .sal-dot { background: #dc2626; }
    .system-activity-shell .sal-pill-amber { background: #fffbeb; color: #b45309; border-color: #fde68a; }
    .system-activity-shell .sal-pill-amber .sal-dot { background: #d97706; }
    .system-activity-shell .sal-pill-sky { background: #f0f9ff; color: #0369a1; border-color: #bae6fd; }
    .system-activity-shell .sal-pill-sky .sal-dot { background: #0284c7; }
    .system-activity-shell .sal-pill-slate { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
    .system-activity-shell .sal-pill-slate .sal-dot { background: #64748b; }

    .system-activity-shell .sal-code-chip {
        display: inline-block;
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-size: 11.5px;
        font-weight: 500;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 2px 7px;
        white-space: nowrap;
    }

    /* Table */
    .system-activity-shell .sal-table-header-bar {
        padding: 12px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .system-activity-shell .sal-count-chip {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 2px 10px;
        white-space: nowrap;
    }

    .system-activity-shell .sal-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #64748b;
    }

    .system-activity-shell .sal-scroll-hint.is-visible {
        display: inline-flex;
    }

    .system-activity-shell .sal-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .system-activity-shell .sal-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .system-activity-shell .sal-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        vertical-align: middle;
    }

    .system-activity-shell .sal-table tbody td {
        padding: 11px 14px;
        font-size: 13px;
        color: #0f172a;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .system-activity-shell .sal-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .system-activity-shell .sal-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .system-activity-shell .sal-desc-cell {
        min-width: 220px;
        max-width: 360px;
        line-height: 1.45;
        color: #334155;
    }

    .system-activity-shell .sal-col-sticky-action {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 18px !important;
    }

    .system-activity-shell .sal-table thead th.sal-col-sticky-action {
        background: #f8fafc;
    }

    .system-activity-shell .sal-table tbody tr:hover td.sal-col-sticky-action {
        background: #f8fafc;
    }

    /* Footer / Pagination */
    .system-activity-shell .sal-card-footer {
        padding: 12px 20px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .system-activity-shell .pagination {
        gap: 4px;
        margin: 0;
    }

    .system-activity-shell .page-link {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12.5px;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 7px !important;
        padding: 5px 10px;
        line-height: 1.3;
    }

    .system-activity-shell .page-item.active .page-link {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .system-activity-shell .page-item.disabled .page-link {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        color: #94a3b8;
    }

    @media (max-width: 575.98px) {
        .system-activity-shell .sal-header-actions {
            width: 100%;
        }

        .system-activity-shell .sal-header-actions .sal-btn {
            width: 100%;
        }

        .system-activity-shell .sal-filter-actions {
            width: 100%;
        }

        .system-activity-shell .sal-filter-actions .sal-btn {
            flex: 1 1 0;
        }

        .system-activity-shell .sal-card-body,
        .system-activity-shell .sal-table-header-bar,
        .system-activity-shell .sal-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 system-activity-shell">
    {{-- Breadcrumb & Header --}}
    <nav aria-label="breadcrumb" class="sal-breadcrumb">
        <span>System Administration</span>
        <span>/</span>
        <span class="sal-bc-active">System Activity Log</span>
    </nav>

    <div class="sal-page-header">
        <div>
            <h1 class="sal-page-title">System Activity Log</h1>
            <p class="sal-page-subtitle">
                Pusat audit aktivitas EIMS, riwayat pengiriman notifikasi (Delivery Log), dan audit perubahan konfigurasi notifikasi.
            </p>
        </div>

        <div class="sal-header-actions">
            @can('notification-setting.view')
                <a href="{{ route('admin.notification-settings.index') }}" class="sal-btn sal-btn-quiet">
                    <i class="bi bi-bell"></i>
                    <span>Notification Settings</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Tabs --}}
    <nav class="sal-tabs" aria-label="Activity Log Tabs">
        <a class="sal-tab-link {{ $tab === 'all' ? 'is-active' : '' }}"
           href="{{ route('admin.system-activity-logs.index', ['tab' => 'all']) }}">
            All Activities
        </a>
        <a class="sal-tab-link {{ $tab === 'system' ? 'is-active' : '' }}"
           href="{{ route('admin.system-activity-logs.index', ['tab' => 'system']) }}">
            System Activities
        </a>
        <a class="sal-tab-link {{ $tab === 'delivery_logs' ? 'is-active' : '' }}"
           href="{{ route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']) }}">
            Notification Delivery Logs
        </a>
        <a class="sal-tab-link {{ $tab === 'config_audit' ? 'is-active' : '' }}"
           href="{{ route('admin.system-activity-logs.index', ['tab' => 'config_audit']) }}">
            Notification Configuration Audit
        </a>
    </nav>

    {{-- Filter Card --}}
    <div class="sal-card">
        <div class="sal-card-body">
            <form method="GET" action="{{ route('admin.system-activity-logs.index') }}" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="hidden" name="per_page" value="{{ $perPage ?? 20 }}">

                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>
                <div class="col-12 col-md-4 col-xl-2">
                    <label class="form-label">User</label>
                    <select name="user_id" class="form-select">
                        <option value="">Semua User</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected($filters['user_id'] === $u->id)>
                                {{ $u->employee?->full_name ?? $u->username }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(in_array($tab, ['all', 'system'], true))
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Modul</label>
                        <input type="text" name="module" class="form-control" value="{{ $filters['module'] }}" placeholder="Auth, User, Travel...">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Feature</label>
                        <input type="text" name="feature" class="form-control" value="{{ $filters['feature'] }}" placeholder="Feature...">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Action</label>
                        <input type="text" name="action" class="form-control" value="{{ $filters['action'] }}" placeholder="LOGIN, UPDATE...">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua</option>
                            <option value="success" @selected($filters['status'] === 'success')>Success</option>
                            <option value="failed" @selected($filters['status'] === 'failed')>Failed</option>
                            <option value="warning" @selected($filters['status'] === 'warning')>Warning</option>
                            @if($tab === 'all')
                                <option value="accepted_by_graph" @selected($filters['status'] === 'accepted_by_graph')>Accepted by Graph</option>
                                <option value="skipped" @selected($filters['status'] === 'skipped')>Skipped</option>
                            @endif
                        </select>
                    </div>
                @endif

                @if($tab === 'all')
                    <div class="col-12 col-md-4 col-xl-3">
                        <label class="form-label">Sumber Aktivitas</label>
                        <select name="source" class="form-select">
                            <option value="">Semua Sumber</option>
                            <option value="system" @selected($filters['source'] === 'system')>System Activity</option>
                            <option value="delivery" @selected($filters['source'] === 'delivery')>Delivery Log</option>
                            <option value="config_audit" @selected($filters['source'] === 'config_audit')>Configuration Audit</option>
                        </select>
                    </div>
                @endif

                @if($tab === 'delivery_logs')
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Modul</label>
                        <input type="text" name="module" class="form-control" value="{{ $filters['module'] }}" placeholder="travel">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Tipe Notifikasi</label>
                        <input type="text" name="notification_type" class="form-control" value="{{ $filters['notification_type'] }}" placeholder="outstanding_report">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Channel</label>
                        <input type="text" name="channel" class="form-control" value="{{ $filters['channel'] }}" placeholder="email">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Trigger</label>
                        <select name="trigger_type" class="form-select">
                            <option value="">Semua</option>
                            @foreach($deliveryTriggerLabels as $tKey => $tLabel)
                                <option value="{{ $tKey }}" @selected($filters['trigger_type'] === $tKey)>{{ $tLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Penerima</label>
                        <input type="text" name="recipient" class="form-control" value="{{ $filters['recipient'] }}" placeholder="email...">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Status Pengiriman</label>
                        <select name="status" class="form-select">
                            <option value="">Semua</option>
                            @foreach($deliveryStatusLabels as $sKey => $sLabel)
                                <option value="{{ $sKey }}" @selected($filters['status'] === $sKey)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($tab === 'config_audit')
                    <div class="col-12 col-md-4 col-xl-2">
                        <label class="form-label">Action</label>
                        <input type="text" name="action" class="form-control" value="{{ $filters['action'] }}" placeholder="RECIPIENT_ADDED...">
                    </div>
                @endif

                <div class="col-12 col-xl-auto ms-xl-auto d-flex justify-content-end gap-2 sal-filter-actions">
                    <a href="{{ route('admin.system-activity-logs.index', ['tab' => $tab]) }}" class="sal-btn sal-btn-quiet">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                    <button type="submit" class="sal-btn sal-btn-quiet">
                        <i class="bi bi-funnel"></i>
                        <span>Filter</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Table Card --}}
    @php
        $statusPillFor = static function (?string $st): string {
            return match ($st) {
                'success', 'accepted_by_graph' => 'sal-pill-green',
                'failed' => 'sal-pill-red',
                'warning' => 'sal-pill-amber',
                default => 'sal-pill-slate',
            };
        };
        $sourcePillFor = static function (?string $src): string {
            return match ($src) {
                'delivery' => 'sal-pill-sky',
                'config_audit' => 'sal-pill-amber',
                default => 'sal-pill-slate',
            };
        };
    @endphp

    <div class="sal-card">
        <div class="sal-table-header-bar">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="sal-count-chip">Total: {{ $records->total() }} records</span>

                <form method="GET" action="{{ route('admin.system-activity-logs.index') }}" class="d-inline-flex align-items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @foreach($filters as $fKey => $fVal)
                        @if($fVal !== null && $fVal !== '')
                            <input type="hidden" name="{{ $fKey }}" value="{{ $fVal }}">
                        @endif
                    @endforeach
                    <label for="salPerPage" style="font-size: 12.5px; color: var(--sal-text-secondary); margin: 0;">Show</label>
                    <select
                        id="salPerPage"
                        name="per_page"
                        class="form-select form-select-sm sal-mono"
                        style="width: auto; height: 30px; font-size: 12.5px; border-radius: 6px; padding-right: 28px;"
                        onchange="this.form.submit()"
                    >
                        @foreach(($allowedPerPage ?? [10, 20, 50, 100]) as $opt)
                            <option value="{{ $opt }}" @selected(($perPage ?? 20) == $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <span class="sal-scroll-hint" id="salScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Geser tabel ke kanan untuk melihat seluruh kolom</span>
            </span>
        </div>

        <div class="sal-table-wrap" id="salTableWrap">
            @if($tab === 'all')
                <table class="sal-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 20px;">Waktu (WIB)</th>
                            <th>Sumber</th>
                            <th>Aktor</th>
                            <th>Modul / Feature</th>
                            <th>Action</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <th class="sal-col-sticky-action">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $row)
                            @php
                                $detailUrl = match($row->source) {
                                    'delivery' => route('admin.system-activity-logs.delivery-logs.show', $row->source_id),
                                    'config_audit' => route('admin.system-activity-logs.config-audits.show', $row->source_id),
                                    default => route('admin.system-activity-logs.show', $row->source_id),
                                };
                            @endphp
                            <tr>
                                <td class="sal-mono text-nowrap small" style="padding-left: 20px; color: #334155;">
                                    {{ \Illuminate\Support\Carbon::parse($row->created_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                                </td>
                                <td>
                                    <span class="sal-pill {{ $sourcePillFor($row->source) }}">
                                        <span class="sal-dot"></span>
                                        <span>{{ strtoupper($row->source) }}</span>
                                    </span>
                                </td>
                                <td class="fw-medium">{{ $row->actor_display }}</td>
                                <td>
                                    <div class="fw-medium">{{ $row->module }}</div>
                                    <div class="text-muted small">{{ $row->feature }}</div>
                                </td>
                                <td><span class="sal-code-chip">{{ $row->action }}</span></td>
                                <td class="sal-desc-cell">{{ \Illuminate\Support\Str::limit($row->description ?? '-', 90) }}</td>
                                <td>
                                    <span class="sal-pill {{ $statusPillFor($row->status) }}">
                                        <span class="sal-dot"></span>
                                        <span>{{ $row->status }}</span>
                                    </span>
                                </td>
                                <td class="sal-col-sticky-action">
                                    <a href="{{ $detailUrl }}" class="sal-btn sal-btn-sm sal-btn-outline-blue">
                                        <i class="bi bi-eye"></i>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-5 text-muted">Tidak ada aktivitas tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($tab === 'system')
                <table class="sal-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 20px;">Waktu (WIB)</th>
                            <th>Aktor &amp; Role</th>
                            <th>Modul / Feature</th>
                            <th>Action</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <th class="sal-col-sticky-action">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $row)
                            <tr>
                                <td class="sal-mono text-nowrap small" style="padding-left: 20px; color: #334155;">
                                    {{ $row->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                                </td>
                                <td>
                                    <div class="fw-medium">{{ $row->actor_name ?? $row->user?->username ?? 'System' }}</div>
                                    <div class="text-muted small">{{ $row->actor_role ?? '-' }}</div>
                                </td>
                                <td>
                                    <div class="fw-medium">{{ $row->module }}</div>
                                    <div class="text-muted small">{{ $row->feature }}</div>
                                </td>
                                <td><span class="sal-code-chip">{{ $row->action }}</span></td>
                                <td class="sal-desc-cell">{{ \Illuminate\Support\Str::limit($row->description ?? '-', 90) }}</td>
                                <td>
                                    <span class="sal-pill {{ $statusPillFor($row->status) }}">
                                        <span class="sal-dot"></span>
                                        <span>{{ $row->status }}</span>
                                    </span>
                                </td>
                                <td class="sal-col-sticky-action">
                                    <a href="{{ route('admin.system-activity-logs.show', $row) }}" class="sal-btn sal-btn-sm sal-btn-outline-blue">
                                        <i class="bi bi-eye"></i>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted">Tidak ada aktivitas sistem tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($tab === 'delivery_logs')
                <table class="sal-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 20px;">Waktu (WIB)</th>
                            <th>Modul &amp; Tipe</th>
                            <th>Subject &amp; Penerima</th>
                            <th>Trigger</th>
                            <th>Status</th>
                            <th class="sal-col-sticky-action">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $log)
                            <tr>
                                <td class="sal-mono text-nowrap small" style="padding-left: 20px; color: #334155;">
                                    {{ $log->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                                </td>
                                <td>
                                    <div class="fw-medium text-uppercase small">{{ $log->module }} / {{ $log->channel }}</div>
                                    <div class="mt-1"><span class="sal-code-chip">{{ $log->notification_type }}</span></div>
                                </td>
                                <td class="sal-desc-cell">
                                    <div class="fw-medium text-dark">{{ \Illuminate\Support\Str::limit($log->subject, 70) }}</div>
                                    <div class="text-muted small sal-mono">TO: {{ count($log->recipients_to_snapshot ?? []) }} &bull; CC: {{ count($log->recipients_cc_snapshot ?? []) }}</div>
                                </td>
                                <td>{{ $deliveryTriggerLabels[$log->trigger_type] ?? $log->trigger_type }}</td>
                                <td>
                                    <span class="sal-pill {{ $statusPillFor($log->status) }}">
                                        <span class="sal-dot"></span>
                                        <span>{{ $deliveryStatusLabels[$log->status] ?? $log->status }}</span>
                                    </span>
                                </td>
                                <td class="sal-col-sticky-action">
                                    <a href="{{ route('admin.system-activity-logs.delivery-logs.show', $log) }}" class="sal-btn sal-btn-sm sal-btn-outline-blue">
                                        <i class="bi bi-eye"></i>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada Notification Delivery Log.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="sal-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 20px;">Waktu (WIB)</th>
                            <th>Aktor</th>
                            <th>Notification Setting</th>
                            <th>Action</th>
                            <th>Deskripsi</th>
                            <th class="sal-col-sticky-action">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $audit)
                            <tr>
                                <td class="sal-mono text-nowrap small" style="padding-left: 20px; color: #334155;">
                                    {{ $audit->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="fw-medium">{{ $audit->actor?->employee?->full_name ?? $audit->actor?->username ?? 'System' }}</td>
                                <td class="fw-medium">{{ $audit->setting?->name ?? 'Unavailable' }}</td>
                                <td><span class="sal-code-chip">{{ $audit->action }}</span></td>
                                <td class="sal-desc-cell">{{ \Illuminate\Support\Str::limit($audit->description ?? '-', 90) }}</td>
                                <td class="sal-col-sticky-action">
                                    <a href="{{ route('admin.system-activity-logs.config-audits.show', $audit) }}" class="sal-btn sal-btn-sm sal-btn-outline-blue">
                                        <i class="bi bi-eye"></i>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada catatan Configuration Audit.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        {{-- Pagination Footer --}}
        <div class="sal-card-footer">
            <div class="text-muted sal-mono" style="font-size: 12px;">
                @if($records->total() > 0)
                    Showing {{ $records->firstItem() }}–{{ $records->lastItem() }} of {{ $records->total() }} records
                @else
                    Showing 0–0 of 0 records
                @endif
            </div>

            @if($records->hasPages())
                @php
                    $currentPage = $records->currentPage();
                    $lastPage = $records->lastPage();
                    if ($lastPage <= 6) {
                        $pageItems = range(1, $lastPage);
                    } elseif ($currentPage <= 4) {
                        $pageItems = [1, 2, 3, 4, 5, '...', $lastPage];
                    } elseif ($currentPage >= $lastPage - 3) {
                        $pageItems = [1, '...', $lastPage - 4, $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
                    } else {
                        $pageItems = [$currentPage - 2, $currentPage - 1, $currentPage, $currentPage + 1, $currentPage + 2, '...', $lastPage];
                    }
                @endphp
                <nav aria-label="System Activity Pagination">
                    <ul class="pagination pagination-sm flex-wrap align-items-center">
                        @if ($records->onFirstPage())
                            <li class="page-item disabled" aria-disabled="true">
                                <span class="page-link">Previous</span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $records->previousPageUrl() }}" rel="prev">Previous</a>
                            </li>
                        @endif

                        @foreach ($pageItems as $item)
                            @if ($item === '...')
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="sal-page-ellipsis" style="display: inline-flex; align-items: center; height: 32px; padding: 0 4px; font-size: 13px; color: var(--sal-text-muted); user-select: none;">...</span>
                                </li>
                            @elseif ($item == $currentPage)
                                <li class="page-item active" aria-current="page"><span class="page-link">{{ $item }}</span></li>
                            @else
                                <li class="page-item"><a class="page-link" href="{{ $records->url($item) }}">{{ $item }}</a></li>
                            @endif
                        @endforeach

                        @if ($records->hasMorePages())
                            <li class="page-item">
                                <a class="page-link" href="{{ $records->nextPageUrl() }}" rel="next">Next</a>
                            </li>
                        @else
                            <li class="page-item disabled" aria-disabled="true">
                                <span class="page-link">Next</span>
                            </li>
                        @endif
                    </ul>
                </nav>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('salTableWrap');
    const hint = document.getElementById('salScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        const overflows = wrap.scrollWidth > wrap.clientWidth + 2;
        hint.classList.toggle('is-visible', overflows);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
