@extends('layouts.app')

@section('title', $setting->name . ' - Notification Settings - EIMS')

@push('styles')
<style>
    .notif-detail-shell {
        --notif-bg: #f5f7fb;
        --notif-surface: #ffffff;
        --notif-surface-muted: #f8fafc;
        --notif-border: #e2e8f0;
        --notif-border-strong: #cbd5e1;
        --notif-text-primary: #0f172a;
        --notif-text-secondary: #475569;
        --notif-text-muted: #64748b;
        --notif-accent: #2563eb;
        --notif-accent-soft: #eff6ff;
        --notif-positive: #16a34a;
        --notif-positive-soft: #f0fdf4;
        --notif-warning: #d97706;
        --notif-warning-soft: #fffbeb;
        --notif-danger: #dc2626;
        --notif-danger-soft: #fef2f2;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--notif-text-primary);
    }

    .notif-detail-shell .notif-mono,
    .notif-detail-shell code {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
        color: #334155;
        background-color: var(--notif-surface-muted);
        border: 1px solid var(--notif-border);
        border-radius: 4px;
        padding: 1px 6px;
        font-size: 12px;
        line-height: 1.5;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .notif-detail-shell .notif-tabular {
        font-variant-numeric: tabular-nums;
    }

    .notif-detail-shell .notif-page-title {
        font-size: 22px;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: -0.015em;
        color: var(--notif-text-primary);
    }

    .notif-detail-shell .notif-page-subtitle {
        font-size: 13px;
        line-height: 1.5;
        color: var(--notif-text-secondary);
    }

    .notif-detail-shell .notif-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    @media (min-width: 1200px) {
        .notif-detail-shell .notif-header-actions {
            flex-wrap: nowrap;
            flex-shrink: 0;
        }
    }

    .notif-detail-shell .notif-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        font-size: 13px;
        font-weight: 500;
        border-radius: 8px;
        white-space: nowrap;
        transition: background-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    border-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    color 150ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .notif-detail-shell .notif-btn i {
        font-size: 15px;
        line-height: 1;
    }

    .notif-detail-shell .notif-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12px;
        border-radius: 6px;
    }

    .notif-detail-shell .notif-btn-quiet {
        background-color: var(--notif-surface);
        border: 1px solid var(--notif-border-strong);
        color: var(--notif-text-secondary);
    }

    .notif-detail-shell .notif-btn-quiet:hover {
        background-color: var(--notif-surface-muted);
        border-color: #94a3b8;
        color: var(--notif-text-primary);
    }

    .notif-detail-shell .notif-card {
        background-color: var(--notif-surface);
        border: 1px solid var(--notif-border);
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .notif-detail-shell .notif-card-header {
        background-color: var(--notif-surface);
        border-bottom: 1px solid var(--notif-border);
        padding: 14px 20px;
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
    }

    .notif-detail-shell .notif-card-title {
        font-size: 14px;
        font-weight: 600;
        color: var(--notif-text-primary);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }

    .notif-detail-shell .notif-card-title i {
        font-size: 16px;
        color: var(--notif-text-muted);
        line-height: 1;
    }

    .notif-detail-shell .notif-card-desc {
        font-size: 12px;
        color: var(--notif-text-muted);
        margin-top: 2px;
    }

    .notif-detail-shell .notif-meta-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--notif-text-muted);
        margin-bottom: 4px;
    }

    .notif-detail-shell .notif-meta-value {
        font-size: 13px;
        font-weight: 500;
        color: var(--notif-text-primary);
    }

    .notif-detail-shell .notif-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }

    .notif-detail-shell .notif-dot-success { background-color: var(--notif-positive); }
    .notif-detail-shell .notif-dot-warning { background-color: var(--notif-warning); }
    .notif-detail-shell .notif-dot-danger { background-color: var(--notif-danger); }
    .notif-detail-shell .notif-dot-primary { background-color: var(--notif-accent); }
    .notif-detail-shell .notif-dot-muted { background-color: #94a3b8; }

    .notif-detail-shell .notif-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        border: 1px solid var(--notif-border);
        background-color: var(--notif-surface-muted);
        color: var(--notif-text-secondary);
        white-space: nowrap;
    }

    .notif-detail-shell .notif-status-pill.is-success {
        background-color: var(--notif-positive-soft);
        border-color: #bbf7d0;
        color: #15803d;
    }

    .notif-detail-shell .notif-status-pill.is-warning {
        background-color: var(--notif-warning-soft);
        border-color: #fde68a;
        color: #b45309;
    }

    .notif-detail-shell .notif-status-pill.is-danger {
        background-color: var(--notif-danger-soft);
        border-color: #fecaca;
        color: #b91c1c;
    }

    .notif-detail-shell .notif-status-pill.is-primary {
        background-color: var(--notif-accent-soft);
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .notif-detail-shell .notif-kpi-figure {
        font-size: 24px;
        font-weight: 600;
        line-height: 1.1;
        letter-spacing: -0.02em;
        color: var(--notif-text-primary);
        font-variant-numeric: tabular-nums;
    }

    .notif-detail-shell .notif-table th {
        font-size: 12px;
        font-weight: 500;
        color: var(--notif-text-muted);
        background-color: var(--notif-surface-muted);
        border-bottom: 1px solid var(--notif-border);
        padding: 10px 14px;
        white-space: nowrap;
    }

    .notif-detail-shell .notif-table td {
        padding: 12px 14px;
        font-size: 13px;
        border-bottom: 1px solid var(--notif-border);
        vertical-align: middle;
    }

    .notif-detail-shell .notif-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .notif-detail-shell .notif-email-text {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12px;
        color: var(--notif-text-primary);
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .notif-detail-shell .notif-form-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--notif-text-secondary);
        margin-bottom: 6px;
    }

    .notif-detail-shell .form-select,
    .notif-detail-shell .form-control {
        border-color: var(--notif-border-strong);
        border-radius: 8px;
        font-size: 13px;
        color: var(--notif-text-primary);
    }

    .notif-detail-shell .form-select {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        line-height: 1.5;
        min-height: 34px;
        padding-top: 5px;
        padding-bottom: 5px;
    }

    @media (min-width: 992px) {
        .notif-detail-shell .notif-audit-table {
            table-layout: fixed;
            width: 100%;
        }
    }

    .notif-detail-shell .notif-audit-action {
        display: inline-block;
        font-size: 11px;
        white-space: nowrap;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .notif-detail-shell .form-select:focus,
    .notif-detail-shell .form-control:focus {
        border-color: var(--notif-accent);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .notif-detail-shell .notif-placeholder-chip {
        display: inline-block;
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12px;
        color: #1e40af;
        background-color: var(--notif-accent-soft);
        border: 1px solid #dbeafe;
        border-radius: 6px;
        padding: 2px 8px;
    }

    .notif-detail-shell .notif-alert {
        border-radius: 10px;
        border: 1px solid var(--notif-border);
        padding: 12px 16px;
        font-size: 13px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    .notif-detail-shell .notif-alert i {
        font-size: 16px;
        line-height: 1.4;
        flex-shrink: 0;
    }

    .notif-detail-shell .notif-alert-warning {
        background-color: var(--notif-warning-soft);
        border-color: #fde68a;
        color: #92400e;
    }

    .notif-detail-shell .notif-alert-info {
        background-color: var(--notif-accent-soft);
        border-color: #bfdbfe;
        color: #1e3a8a;
    }
</style>
@endpush

@section('content')
@php
    $toActiveCount = count($resolved['to_snapshots'] ?? []);
    $ccActiveCount = count($resolved['cc_snapshots'] ?? []);
    $toTotalCount = $recipients->where('recipient_type', 'to')->count();
    $ccTotalCount = $recipients->where('recipient_type', 'cc')->count();
    $tzDisplay = $scheduleTimezone === 'Asia/Jakarta' ? 'Asia/Jakarta (WIB)' : $scheduleTimezone;

    $def = $definition ?? [];
    $supportsSchedule = (bool) ($def['supports_schedule'] ?? true);
    $supportsTemplate = (bool) ($def['supports_template'] ?? false);
    $supportsThreshold = (bool) ($def['supports_threshold'] ?? false);
    $allowedFrequencies = $def['allowed_frequencies'] ?? ['daily', 'weekly', 'biweekly', 'monthly'];
    $allowedPlaceholders = $def['allowed_placeholders'] ?? [];
    $defaultTemplate = $def['default_template'] ?? ['subject' => '', 'intro' => '', 'outro' => ''];
    $thresholdSchema = $def['threshold_schema'] ?? [];

    $savedTemplate = is_array($setting->template_config) ? $setting->template_config : [];
    $hasCustomTemplate = !empty($savedTemplate);
    $savedThreshold = is_array($setting->threshold_config) ? $setting->threshold_config : [];
    $activeWarnPct = $savedThreshold['warning_usage_percent'] ?? ($thresholdSchema['warning_usage_percent']['default'] ?? 80);
    $activeRecPct = $savedThreshold['recovery_usage_percent'] ?? ($thresholdSchema['recovery_usage_percent']['default'] ?? 75);
    $isDynamicRequestorType = in_array($setting->notification_type, ['request_approved', 'request_revision_requested', 'request_cancelled'], true);
    $emptyDataContext = $setting->notification_type === 'rfp_due_date_reminder' ? '0 Unpaid RFP' : '0 data kandidat';
@endphp

<div class="container-fluid py-3 notif-detail-shell">
    {{-- Header & Actions --}}
    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-start gap-3 mb-4">
        <div class="min-w-0">
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb small mb-0" style="font-size: 12px;">
                    <li class="breadcrumb-item text-muted">System Administration</li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('admin.notification-settings.index') }}" class="text-decoration-none text-secondary">Notification Settings</a>
                    </li>
                    <li class="breadcrumb-item active fw-medium text-primary" aria-current="page">{{ $setting->name }}</li>
                </ol>
            </nav>
            <h1 class="notif-page-title mb-1">{{ $setting->name }}</h1>
            <p class="notif-page-subtitle mb-0">
                {{ $setting->description ?: 'Kelola penerima email dinamis (TO & CC) serta jadwal pengiriman berkala.' }}
            </p>
        </div>

        <div class="notif-header-actions">
            <a href="{{ route('admin.notification-settings.index') }}" class="btn notif-btn notif-btn-quiet">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali</span>
            </a>
            <a href="{{ route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']) }}"
               class="btn notif-btn notif-btn-quiet"
               id="btnOpenDeliveryLogs">
                <i class="bi bi-journal-check"></i>
                <span>Delivery Log</span>
            </a>
            @if($canManage)
                <form method="POST" action="{{ route('admin.notification-settings.toggle', $setting) }}" class="d-inline">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $setting->is_active ? 0 : 1 }}">
                    <button type="submit" class="btn notif-btn {{ $setting->is_active ? 'btn-outline-danger' : 'btn-success' }}">
                        <i class="bi {{ $setting->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                        <span>{{ $setting->is_active ? 'Nonaktifkan Master Setting' : 'Aktifkan Master Setting' }}</span>
                    </button>
                </form>
                <button type="button"
                        class="btn btn-primary notif-btn"
                        data-bs-toggle="modal"
                        data-bs-target="#addRecipientModal"
                        onclick="presetRecipientType('to')"
                        id="btnOpenAddRecipientModal">
                    <i class="bi bi-person-plus"></i>
                    <span>Tambah Penerima</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Flash & Validation Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <div class="fw-semibold mb-1">
                <i class="bi bi-exclamation-octagon-fill me-2"></i>Terdapat kesalahan pada data yang dimasukkan:
            </div>
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(!$setting->is_active)
        <div class="notif-alert notif-alert-warning mb-3" role="alert">
            <i class="bi bi-exclamation-triangle"></i>
            <div>
                <strong>Master Notifikasi Nonaktif:</strong> Selama status master nonaktif, pengiriman manual maupun terjadwal untuk notifikasi ini akan diblokir.
            </div>
        </div>
    @endif

    @if($isDynamicRequestorType)
        <div class="notif-alert notif-alert-info mb-3" role="alert">
            <i class="bi bi-info-circle"></i>
            <div>
                <strong>Penerima Otomatis per Transaksi (Dynamic Requestor):</strong>
                Penerima utama (<strong>TO</strong>) untuk notifikasi keputusan Travel Request ini ditentukan otomatis oleh sistem berdasarkan <strong>email Employee Requestor</strong> pada masing-masing Travel Request. Administrator tidak perlu menambahkan email Requestor secara manual satu per satu.
            </div>
        </div>
    @endif

    {{-- Metadata Strip --}}
    <div class="notif-card mb-4">
        <div class="p-3 px-4">
            <div class="row g-3 align-items-center">
                <div class="col-6 col-md-3">
                    <div class="notif-meta-label">Modul</div>
                    <div class="notif-meta-value">{{ $supportedModules[$setting->module] ?? strtoupper($setting->module) }}</div>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="notif-meta-label">Notification Type</div>
                    <div><code>{{ $setting->notification_type }}</code></div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="notif-meta-label">Channel</div>
                    <div class="notif-meta-value">{{ ucfirst(strtolower($setting->channel)) }}</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="notif-meta-label">Status Master</div>
                    <div>
                        <span class="notif-status-pill {{ $setting->is_active ? 'is-success' : 'is-danger' }}">
                            <span class="notif-dot {{ $setting->is_active ? 'notif-dot-success' : 'notif-dot-danger' }}"></span>
                            {{ $setting->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </div>
                <div class="col-12 col-md-2 text-md-end">
                    <div class="notif-meta-label">Terakhir Diubah</div>
                    <div class="notif-meta-value notif-mono d-inline-block">{{ $setting->updater?->username ?? $setting->creator?->username ?? 'System' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3 Summary Status Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="notif-card h-100 p-3 px-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="notif-meta-label mb-0">Status Kesiapan Penerima</span>
                    @if($resolved['is_deliverable'])
                        <span class="notif-status-pill is-success">
                            <span class="notif-dot notif-dot-success"></span>
                            Siap Dikirim
                        </span>
                    @else
                        <span class="notif-status-pill is-warning">
                            <span class="notif-dot notif-dot-warning"></span>
                            Belum Siap
                        </span>
                    @endif
                </div>
                <p class="mb-0" style="font-size: 13px; color: var(--notif-text-secondary); line-height: 1.5;">
                    @if($resolved['is_deliverable'])
                        Tersedia minimal 1 penerima utama (TO) aktif dan master setting aktif.
                    @else
                        {{ $resolved['failure_reason'] ?? 'Tambahkan minimal 1 penerima TO berstatus aktif.' }}
                    @endif
                </p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="notif-card h-100 p-3 px-4">
                <div class="notif-meta-label mb-2">Ringkasan Penerima Aktif</div>
                <div class="d-flex align-items-center gap-4">
                    <div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="notif-kpi-figure">{{ $toActiveCount }}</span>
                            <span class="notif-status-pill is-primary">TO Aktif</span>
                        </div>
                        <div class="notif-tabular mt-1" style="font-size: 12px; color: var(--notif-text-muted);">
                            {{ $toTotalCount }} terdaftar
                        </div>
                    </div>
                    <div class="vr" style="opacity: 0.15;"></div>
                    <div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="notif-kpi-figure">{{ $ccActiveCount }}</span>
                            <span class="notif-status-pill">CC Aktif</span>
                        </div>
                        <div class="notif-tabular mt-1" style="font-size: 12px; color: var(--notif-text-muted);">
                            {{ $ccTotalCount }} terdaftar
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            @if($supportsSchedule)
                <div class="notif-card h-100 p-3 px-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="notif-meta-label mb-0">Jadwal Berikutnya (Next Run)</span>
                        @if(!$schedule)
                            <span class="notif-status-pill">
                                <span class="notif-dot notif-dot-muted"></span>
                                Belum Diatur
                            </span>
                        @elseif($schedule->is_active)
                            <span class="notif-status-pill is-primary">
                                <span class="notif-dot notif-dot-primary"></span>
                                Jadwal Aktif
                            </span>
                        @else
                            <span class="notif-status-pill">
                                <span class="notif-dot notif-dot-muted"></span>
                                Jadwal Nonaktif
                            </span>
                        @endif
                    </div>

                    @if($schedule && $schedule->is_active && $nextRunLocal)
                        <div class="fw-semibold notif-tabular mb-1" id="nextRunDisplayValue" style="font-size: 15px; color: var(--notif-text-primary);">
                            <i class="bi bi-calendar-event text-primary me-1"></i>
                            {{ $nextRunLocal->format('d/m/Y H:i') }}
                            <span class="fw-normal" style="font-size: 12px; color: var(--notif-text-muted);">({{ $tzDisplay }})</span>
                        </div>
                        <div style="font-size: 12px; color: var(--notif-text-secondary);">{{ $scheduleSummary }}</div>
                    @elseif($schedule && !$schedule->is_active)
                        <div id="nextRunDisplayValue" style="font-size: 13px; color: var(--notif-text-secondary);">
                            Pengiriman terjadwal sedang dinonaktifkan.
                        </div>
                        @if($scheduleSummary)
                            <div class="mt-1" style="font-size: 12px; color: var(--notif-text-muted);">Konfigurasi: {{ $scheduleSummary }}</div>
                        @endif
                    @else
                        <div id="nextRunDisplayValue" style="font-size: 13px; color: var(--notif-text-secondary);">
                            Belum ada jadwal pengiriman otomatis yang disimpan.
                        </div>
                    @endif
                </div>
            @elseif($supportsThreshold)
                <div class="notif-card h-100 p-3 px-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="notif-meta-label mb-0">Ambang Batas Episode</span>
                        <span class="notif-status-pill is-warning">
                            <span class="notif-dot notif-dot-warning"></span>
                            Anti-Spam Aktif
                        </span>
                    </div>
                    <div class="fw-semibold notif-tabular mb-1" style="font-size: 15px; color: var(--notif-text-primary);">
                        Warning &ge; {{ $activeWarnPct }}% &bull; Recovery &le; {{ $activeRecPct }}%
                    </div>
                    <div style="font-size: 12px; color: var(--notif-text-secondary);">
                        Satu notifikasi per episode pelanggaran hingga penggunaan kembali pulih.
                    </div>
                </div>
            @else
                <div class="notif-card h-100 p-3 px-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="notif-meta-label mb-0">Mode Pemicu (Trigger)</span>
                        <span class="notif-status-pill is-primary">
                            <span class="notif-dot notif-dot-primary"></span>
                            Event-Driven
                        </span>
                    </div>
                    <div class="fw-semibold mb-1" style="font-size: 15px; color: var(--notif-text-primary);">Dipicu Otomatis oleh Transaksi</div>
                    <div style="font-size: 12px; color: var(--notif-text-secondary);">
                        Menggabungkan penerima dinamis transaksi dengan daftar TO &amp; CC aktif.
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="row g-4 align-items-start">
        {{-- Left Column: Recipients & Configuration Audit --}}
        <div class="col-lg-7">
            {{-- Recipient Management Card --}}
            <div class="notif-card mb-4">
                <div class="notif-card-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                    <div class="min-w-0">
                        <h2 class="notif-card-title">
                            <i class="bi bi-envelope-at"></i>
                            <span>Daftar Penerima Email (TO &amp; CC)</span>
                        </h2>
                        <div class="notif-card-desc">Mendukung alamat email karyawan internal, email eksternal, maupun shared mailbox departemen.</div>
                    </div>
                    @if($canManage)
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <button type="button"
                                    class="btn btn-outline-primary notif-btn notif-btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#addRecipientModal"
                                    onclick="presetRecipientType('to')">
                                <i class="bi bi-plus-lg"></i>
                                <span>Tambah TO</span>
                            </button>
                            <button type="button"
                                    class="btn notif-btn notif-btn-sm notif-btn-quiet"
                                    data-bs-toggle="modal"
                                    data-bs-target="#addRecipientModal"
                                    onclick="presetRecipientType('cc')">
                                <i class="bi bi-plus-lg"></i>
                                <span>Tambah CC</span>
                            </button>
                        </div>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover notif-table mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Tipe</th>
                                <th>Penerima &amp; Alamat Email</th>
                                <th>Status</th>
                                @if($canManage)
                                    <th class="text-end pe-3">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recipients as $rec)
                                <tr>
                                    <td class="ps-3 text-nowrap">
                                        <span class="notif-status-pill {{ $rec->recipient_type === 'to' ? 'is-primary' : '' }}">
                                            {{ strtoupper($rec->recipient_type) }}
                                        </span>
                                    </td>
                                    <td class="min-w-0">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <span class="fw-semibold text-dark">{{ $rec->name }}</span>
                                            @if($rec->employee)
                                                <span class="notif-mono" style="font-size: 11px;">NIK: {{ $rec->employee->nik }}</span>
                                            @endif
                                        </div>
                                        <div class="notif-email-text">{{ $rec->email }}</div>
                                        @if($rec->notes)
                                            <div class="mt-1" style="font-size: 12px; color: var(--notif-text-muted);">{{ $rec->notes }}</div>
                                        @endif
                                        @if($rec->updater || $rec->creator || $rec->updated_at)
                                            <div class="mt-1 notif-tabular" style="font-size: 11px; color: var(--notif-text-muted);">
                                                @if($rec->updater)
                                                    Diubah oleh {{ $rec->updater->username }}
                                                @elseif($rec->creator)
                                                    Ditambah oleh {{ $rec->creator->username }}
                                                @endif
                                                @if($rec->updated_at)
                                                    &bull; {{ $rec->updated_at->copy()->setTimezone($scheduleTimezone)->format('d/m/Y H:i') }}
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        @if($rec->is_active)
                                            <span class="notif-status-pill is-success">
                                                <span class="notif-dot notif-dot-success"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="notif-status-pill">
                                                <span class="notif-dot notif-dot-muted"></span>
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    @if($canManage)
                                        <td class="text-end pe-3 text-nowrap">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <button type="button"
                                                        class="btn notif-btn notif-btn-sm notif-btn-quiet"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editRecipientModal{{ $rec->id }}">
                                                    <i class="bi bi-pencil-square"></i>
                                                    <span>Edit</span>
                                                </button>
                                                <form method="POST" action="{{ route('admin.notification-settings.recipients.toggle', [$setting, $rec]) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="is_active" value="{{ $rec->is_active ? 0 : 1 }}">
                                                    <button type="submit" class="btn notif-btn notif-btn-sm {{ $rec->is_active ? 'notif-btn-quiet' : 'btn-outline-success' }}">
                                                        {{ $rec->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManage ? 4 : 3 }}" class="text-center py-5" style="color: var(--notif-text-muted);">
                                        <i class="bi bi-inbox d-block mb-2" style="font-size: 24px;"></i>
                                        Belum ada alamat email penerima yang dikonfigurasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Configuration Audit History Card --}}
            <div class="notif-card">
                <div class="notif-card-header d-flex justify-content-between align-items-center">
                    <h2 class="notif-card-title">
                        <i class="bi bi-shield-check"></i>
                        <span>Riwayat Perubahan Konfigurasi (Audit Trail)</span>
                    </h2>
                    <a href="{{ route('admin.system-activity-logs.index', ['tab' => 'config_audit']) }}" class="text-decoration-none fw-medium" style="font-size: 12px;">Lihat Semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table notif-table notif-audit-table mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3" style="width: 118px;">Waktu (WIB)</th>
                                <th style="width: 155px;">Aktor &amp; Aksi</th>
                                <th>Deskripsi &amp; Perubahan</th>
                                <th class="text-end pe-3" style="width: 76px;">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentAudits as $audit)
                                <tr>
                                    <td class="ps-3 text-nowrap notif-tabular" style="font-size: 12px; color: var(--notif-text-secondary);">
                                        {{ $audit->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                    </td>
                                    <td>
                                        <div class="fw-medium text-dark text-truncate" style="font-size: 13px;" title="{{ $audit->actor?->employee?->full_name ?? $audit->actor?->username ?? 'System' }}">{{ $audit->actor?->employee?->full_name ?? $audit->actor?->username ?? 'System' }}</div>
                                        <div class="mt-1"><code class="notif-audit-action" title="{{ $audit->action }}">{{ $audit->action }}</code></div>
                                    </td>
                                    <td class="min-w-0">
                                        <div style="font-size: 13px; color: var(--notif-text-primary);">{{ $audit->description }}</div>
                                        @if($audit->old_values || $audit->new_values)
                                            <div class="mt-1 d-flex flex-column gap-1" style="font-size: 12px; color: var(--notif-text-muted);">
                                                @if($audit->old_values)
                                                    <div class="text-break">Before: <code>{{ \Illuminate\Support\Str::limit(json_encode($audit->old_values), 60) }}</code></div>
                                                @endif
                                                @if($audit->new_values)
                                                    <div class="text-break">After: <code>{{ \Illuminate\Support\Str::limit(json_encode($audit->new_values), 60) }}</code></div>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3 text-nowrap">
                                        <a href="{{ route('admin.system-activity-logs.config-audits.show', $audit) }}" class="btn notif-btn notif-btn-sm notif-btn-quiet">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4" style="color: var(--notif-text-muted);">Belum ada catatan perubahan konfigurasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right Column: Capability-Based Panels (Schedule, Threshold, Template) --}}
        <div class="col-lg-5">
            @if($supportsSchedule)
                <div class="notif-card mb-4" id="scheduleConfigCard">
                    <div class="notif-card-header d-flex justify-content-between align-items-center gap-2">
                        <h2 class="notif-card-title">
                            <i class="bi bi-calendar2-week"></i>
                            <span>Konfigurasi Jadwal Pengiriman</span>
                        </h2>
                        @if($canManage && $schedule)
                            <form method="POST" action="{{ route('admin.notification-settings.schedule.toggle', $setting) }}" class="flex-shrink-0">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $schedule->is_active ? 0 : 1 }}">
                                <button type="submit" class="btn notif-btn notif-btn-sm {{ $schedule->is_active ? 'notif-btn-quiet' : 'btn-outline-success' }}">
                                    {{ $schedule->is_active ? 'Nonaktifkan Jadwal' : 'Aktifkan Jadwal' }}
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="p-3 px-4">
                        <form method="POST" action="{{ route('admin.notification-settings.schedule.update', $setting) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_from_schedule_form" value="1">
                            <input type="hidden" name="timezone" value="{{ $scheduleTimezone }}">

                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label notif-form-label">Frekuensi</label>
                                    @php $freq = old('frequency_type', $schedule?->frequency_type ?? 'weekly'); @endphp
                                    <select name="frequency_type" id="adminFreqSelect" class="form-select form-select-sm" @disabled(!$canManage)>
                                        @if(in_array('daily', $allowedFrequencies, true))
                                            <option value="daily" @selected($freq === 'daily')>Harian (Daily)</option>
                                        @endif
                                        @if(in_array('weekly', $allowedFrequencies, true))
                                            <option value="weekly" @selected($freq === 'weekly')>Mingguan (Weekly)</option>
                                        @endif
                                        @if(in_array('biweekly', $allowedFrequencies, true))
                                            <option value="biweekly" @selected($freq === 'biweekly')>Dua Mingguan (Biweekly - 14 Hari)</option>
                                        @endif
                                        @if(in_array('monthly', $allowedFrequencies, true))
                                            <option value="monthly" @selected($freq === 'monthly')>Bulanan (Monthly)</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label notif-form-label">Jam Pengiriman ({{ $scheduleTimezone === 'Asia/Jakarta' ? 'WIB' : $scheduleTimezone }})</label>
                                    <input type="time" name="time_of_day" class="form-control form-control-sm notif-tabular"
                                           value="{{ old('time_of_day', $schedule ? substr((string) $schedule->time_of_day, 0, 5) : '08:00') }}" @disabled(!$canManage)>
                                </div>
                            </div>

                            <div class="mb-3" id="adminWeeklyFields">
                                <label class="form-label notif-form-label">Hari Pengiriman</label>
                                @php $dow = (int) old('day_of_week', $schedule?->day_of_week ?? 1); @endphp
                                <select name="day_of_week" class="form-select form-select-sm" @disabled(!$canManage)>
                                    @foreach($dayOfWeekOptions as $num => $label)
                                        <option value="{{ $num }}" @selected($dow === $num)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3" id="adminBiweeklyFields">
                                <label class="form-label notif-form-label">Tanggal Acuan (Anchor Date)</label>
                                <input type="date" name="anchor_date" class="form-control form-control-sm"
                                       value="{{ old('anchor_date', $schedule?->anchor_date?->format('Y-m-d')) }}" @disabled(!$canManage)>
                            </div>

                            <div id="adminMonthlyFields">
                                @php $mType = old('monthly_type', $schedule?->monthly_type ?? 'day_of_month'); @endphp
                                <div class="mb-3">
                                    <label class="form-label notif-form-label">Tipe Jadwal Bulanan</label>
                                    <select name="monthly_type" id="adminMonthlyTypeSelect" class="form-select form-select-sm" @disabled(!$canManage)>
                                        <option value="day_of_month" @selected($mType === 'day_of_month')>Tanggal Kalender (1-31)</option>
                                        <option value="day_pattern" @selected($mType === 'day_pattern')>Pola Hari &amp; Urutan Minggu</option>
                                    </select>
                                </div>
                                <div class="mb-3" id="adminDomField">
                                    <label class="form-label notif-form-label">Tanggal (1-31)</label>
                                    <input type="number" min="1" max="31" name="day_of_month" class="form-control form-control-sm"
                                           value="{{ old('day_of_month', $schedule?->day_of_month ?? 1) }}" @disabled(!$canManage)>
                                </div>
                                <div class="row g-2 mb-3" id="adminPatternFields">
                                    <div class="col-6">
                                        <label class="form-label notif-form-label">Urutan Minggu</label>
                                        @php $ord = old('monthly_week_ordinal', $schedule?->monthly_week_ordinal ?? 'first'); @endphp
                                        <select name="monthly_week_ordinal" class="form-select form-select-sm" @disabled(!$canManage)>
                                            @foreach($ordinalOptions as $ordKey => $ordLabel)
                                                <option value="{{ $ordKey }}" @selected($ord === $ordKey)>{{ $ordLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label notif-form-label">Hari</label>
                                        @php $mdow = (int) old('monthly_day_of_week', $schedule?->monthly_day_of_week ?? 1); @endphp
                                        <select name="monthly_day_of_week" class="form-select form-select-sm" @disabled(!$canManage)>
                                            @foreach($dayOfWeekOptions as $num => $label)
                                                <option value="{{ $num }}" @selected($mdow === $num)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="adminSchedActive"
                                       @checked(old('is_active', $schedule?->is_active ?? true)) @disabled(!$canManage)>
                                <label class="form-check-label" style="font-size: 13px;" for="adminSchedActive">Aktifkan Jadwal Otomatis</label>
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="send_when_empty" value="1" id="adminSendWhenEmpty"
                                       @checked(old('send_when_empty', $schedule?->send_when_empty ?? false)) @disabled(!$canManage)>
                                <label class="form-check-label" style="font-size: 13px;" for="adminSendWhenEmpty">Tetap kirim jika data kosong ({{ $emptyDataContext }})</label>
                            </div>

                            @if($lastRunLocal)
                                <div class="notif-tabular mb-3" style="font-size: 12px; color: var(--notif-text-muted);">
                                    <i class="bi bi-clock-history me-1"></i>Eksekusi terakhir: <strong>{{ $lastRunLocal->format('d/m/Y H:i') }} WIB</strong>
                                </div>
                            @endif

                            @if($canManage)
                                <button type="submit" class="btn btn-primary notif-btn w-100">
                                    <i class="bi bi-save"></i>
                                    <span>Simpan Pengaturan Jadwal</span>
                                </button>
                            @endif
                        </form>
                    </div>
                </div>
            @endif

            @if($supportsThreshold)
                <div class="notif-card mb-4" id="thresholdConfigCard">
                    <div class="notif-card-header d-flex justify-content-between align-items-center gap-2">
                        <h2 class="notif-card-title">
                            <i class="bi bi-speedometer2"></i>
                            <span>Konfigurasi Ambang Batas (Threshold)</span>
                        </h2>
                        <span class="notif-status-pill is-warning">
                            <span class="notif-dot notif-dot-warning"></span>
                            Episode Anti-Spam
                        </span>
                    </div>
                    <div class="p-3 px-4">
                        <form method="POST" action="{{ route('admin.notification-settings.threshold.update', $setting) }}">
                            @csrf
                            @method('PUT')
                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label notif-form-label">Batas Warning (%)</label>
                                    <input type="number" step="0.01" min="1" max="100" name="warning_usage_percent"
                                           class="form-control form-control-sm notif-tabular"
                                           value="{{ old('warning_usage_percent', $activeWarnPct) }}"
                                           @disabled(!$canManage) required>
                                    <div class="form-text" style="font-size: 12px; color: var(--notif-text-muted);">Peringatan dikirim saat &ge; nilai ini.</div>
                                </div>
                                <div class="col-6">
                                    <label class="form-label notif-form-label">Batas Recovery (%)</label>
                                    <input type="number" step="0.01" min="0" max="99" name="recovery_usage_percent"
                                           class="form-control form-control-sm notif-tabular"
                                           value="{{ old('recovery_usage_percent', $activeRecPct) }}"
                                           @disabled(!$canManage) required>
                                    <div class="form-text" style="font-size: 12px; color: var(--notif-text-muted);">Episode pulih saat &le; nilai ini.</div>
                                </div>
                            </div>
                            <div class="p-2 px-3 rounded mb-3" style="background-color: var(--notif-surface-muted); border: 1px solid var(--notif-border); font-size: 12px; color: var(--notif-text-secondary);">
                                <i class="bi bi-info-circle me-1"></i>
                                Rentang histeresis di antara batas Recovery dan Warning mempertahankan status episode sebelumnya untuk mencegah spam notifikasi berulang.
                            </div>
                            @if($canManage)
                                <button type="submit" class="btn btn-primary notif-btn w-100">
                                    <i class="bi bi-save"></i>
                                    <span>Simpan Ambang Batas</span>
                                </button>
                            @endif
                        </form>
                    </div>
                </div>
            @endif

            @if($supportsTemplate)
                <div class="notif-card mb-4" id="templateConfigCard">
                    <div class="notif-card-header d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <h2 class="notif-card-title">
                                <i class="bi bi-file-earmark-richtext"></i>
                                <span>Konfigurasi Template Email</span>
                            </h2>
                            <div class="notif-card-desc">Tabel ringkasan finansial &amp; lampiran PDF tetap dikendalikan oleh kode sistem.</div>
                        </div>
                        @if($hasCustomTemplate)
                            <span class="notif-status-pill is-primary">Kustom Aktif</span>
                        @else
                            <span class="notif-status-pill">Default Sistem</span>
                        @endif
                    </div>
                    <div class="p-3 px-4">
                        <form method="POST" action="{{ route('admin.notification-settings.template.update', $setting) }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label notif-form-label">Subject Email</label>
                                <input type="text" name="subject" maxlength="200" class="form-control form-control-sm"
                                       placeholder="{{ $defaultTemplate['subject'] ?? '' }}"
                                       value="{{ old('subject', $savedTemplate['subject'] ?? '') }}"
                                       @disabled(!$canManage)>
                            </div>

                            <div class="mb-3">
                                <label class="form-label notif-form-label">Paragraf Pembuka (Intro)</label>
                                <textarea name="intro" rows="2" maxlength="2000" class="form-control form-control-sm"
                                          placeholder="{{ $defaultTemplate['intro'] ?? '' }}"
                                          @disabled(!$canManage)>{{ old('intro', $savedTemplate['intro'] ?? '') }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label notif-form-label">Paragraf Penutup (Outro)</label>
                                <textarea name="outro" rows="2" maxlength="2000" class="form-control form-control-sm"
                                          placeholder="{{ $defaultTemplate['outro'] ?? '' }}"
                                          @disabled(!$canManage)>{{ old('outro', $savedTemplate['outro'] ?? '') }}</textarea>
                            </div>

                            @if(!empty($allowedPlaceholders))
                                <div class="mb-3 p-3 rounded" style="background-color: var(--notif-surface-muted); border: 1px solid var(--notif-border);">
                                    <div class="notif-meta-label mb-2">Placeholder Resmi yang Diizinkan</div>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($allowedPlaceholders as $phKey => $phDesc)
                                            <span class="notif-placeholder-chip" title="{{ $phDesc }}">&#123;&#123;{{ $phKey }}&#125;&#125;</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if($canManage)
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary notif-btn flex-grow-1">
                                        <i class="bi bi-save"></i>
                                        <span>Simpan Template</span>
                                    </button>
                                </div>
                            @endif
                        </form>

                        @if($canManage && $hasCustomTemplate)
                            <form method="POST" action="{{ route('admin.notification-settings.template.reset', $setting) }}" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn notif-btn notif-btn-quiet w-100">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                    <span>Reset ke Default Sistem</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@if($canManage)
    {{-- Add Recipient Modal --}}
    <div class="modal fade" id="addRecipientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.notification-settings.recipients.store', $setting) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold">Tambah Penerima Notifikasi</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label notif-form-label">Tipe Penerima</label>
                        <select name="recipient_type" id="adminAddRecType" class="form-select form-select-sm" required>
                            <option value="to">TO (Penerima Utama)</option>
                            <option value="cc">CC (Tembusan)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label notif-form-label">Pilih Karyawan Internal (Opsional)</label>
                        <select id="adminEmpPreset" class="form-select form-select-sm">
                            <option value="">-- Input Manual / Shared Mailbox --</option>
                            @foreach($internalEmployees as $emp)
                                <option value="{{ $emp->id }}" data-name="{{ $emp->full_name }}" data-email="{{ $emp->email }}">
                                    {{ $emp->full_name }} ({{ $emp->email }})
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="employee_id" id="adminEmpIdInput">
                    </div>
                    <div class="mb-3">
                        <label class="form-label notif-form-label">Nama Penerima</label>
                        <input type="text" name="name" id="adminRecNameInput" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label notif-form-label">Alamat Email</label>
                        <input type="email" name="email" id="adminRecEmailInput" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label notif-form-label">Catatan (Opsional)</label>
                        <input type="text" name="notes" class="form-control form-control-sm">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="adminAddRecActive" checked>
                        <label class="form-check-label small" for="adminAddRecActive">Aktifkan Penerima</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Penerima</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Recipient Modals --}}
    @foreach($recipients as $rec)
        <div class="modal fade" id="editRecipientModal{{ $rec->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.notification-settings.recipients.update', [$setting, $rec]) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h6 class="modal-title fw-semibold">Edit Penerima ({{ strtoupper($rec->recipient_type) }})</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label notif-form-label">Tipe Penerima</label>
                            <select name="recipient_type" class="form-select form-select-sm" required>
                                <option value="to" @selected($rec->recipient_type === 'to')>TO (Penerima Utama)</option>
                                <option value="cc" @selected($rec->recipient_type === 'cc')>CC (Tembusan)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label notif-form-label">Nama Penerima</label>
                            <input type="text" name="name" class="form-control form-control-sm" value="{{ $rec->name }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label notif-form-label">Alamat Email</label>
                            <input type="email" name="email" class="form-control form-control-sm" value="{{ $rec->email }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label notif-form-label">Catatan</label>
                            <input type="text" name="notes" class="form-control form-control-sm" value="{{ $rec->notes }}">
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="adminEditRecActive{{ $rec->id }}" @checked($rec->is_active)>
                            <label class="form-check-label small" for="adminEditRecActive{{ $rec->id }}">Status Aktif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif

<script>
function presetRecipientType(type) {
    const sel = document.getElementById('adminAddRecType');
    if (sel && (type === 'to' || type === 'cc')) {
        sel.value = type;
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const freqSelect = document.getElementById('adminFreqSelect');
    const weeklyFields = document.getElementById('adminWeeklyFields');
    const biweeklyFields = document.getElementById('adminBiweeklyFields');
    const monthlyFields = document.getElementById('adminMonthlyFields');
    const monthlyTypeSelect = document.getElementById('adminMonthlyTypeSelect');
    const domField = document.getElementById('adminDomField');
    const patternFields = document.getElementById('adminPatternFields');

    function syncScheduleFields() {
        if (!freqSelect) return;
        const val = freqSelect.value;
        weeklyFields.style.display = val === 'weekly' ? '' : 'none';
        biweeklyFields.style.display = val === 'biweekly' ? '' : 'none';
        monthlyFields.style.display = val === 'monthly' ? '' : 'none';
        if (monthlyTypeSelect) {
            const mt = monthlyTypeSelect.value;
            domField.style.display = mt === 'day_of_month' ? '' : 'none';
            patternFields.style.display = mt === 'day_pattern' ? '' : 'none';
        }
    }

    if (freqSelect) {
        freqSelect.addEventListener('change', syncScheduleFields);
    }
    if (monthlyTypeSelect) {
        monthlyTypeSelect.addEventListener('change', syncScheduleFields);
    }
    syncScheduleFields();

    const empPreset = document.getElementById('adminEmpPreset');
    if (empPreset) {
        empPreset.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            document.getElementById('adminEmpIdInput').value = this.value || '';
            if (this.value && opt) {
                document.getElementById('adminRecNameInput').value = opt.dataset.name || '';
                document.getElementById('adminRecEmailInput').value = opt.dataset.email || '';
            }
        });
    }
});
</script>
@endsection
