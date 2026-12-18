@extends('layouts.app')

@section('title', 'Delivery Log - Vendor Outstanding Report - EIMS')

@section('content')
@php
    $statusBadgeClass = static function (?string $status): string {
        return match ($status) {
            'queued' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'processing' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            'accepted_by_graph' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'skipped' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            'failed' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            default => 'bg-light text-dark border',
        };
    };

    $formatWib = static function ($dt): string {
        if (!$dt) {
            return '-';
        }
        return \Illuminate\Support\Carbon::parse($dt)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB';
    };

    $formatBytes = static function ($bytes): string {
        if ($bytes === null || $bytes === '') {
            return '-';
        }
        $size = (int) $bytes;
        if ($size >= 1048576) {
            return number_format($size / 1048576, 2, ',', '.') . ' MB (' . number_format($size, 0, ',', '.') . ' bytes)';
        }
        if ($size >= 1024) {
            return number_format($size / 1024, 1, ',', '.') . ' KB (' . number_format($size, 0, ',', '.') . ' bytes)';
        }
        return number_format($size, 0, ',', '.') . ' bytes';
    };
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item text-muted">Notification Setting</li>
                <li class="breadcrumb-item text-muted">Travel Management</li>
                <li class="breadcrumb-item active fw-semibold text-primary" aria-current="page">Delivery Log</li>
            </ol>
        </nav>
        <h4 class="mb-1 fw-bold">Delivery Log — Vendor Outstanding Report</h4>
        <p class="text-muted mb-0 small">
            Riwayat antrean dan pengiriman email laporan <strong>Vendor Outstanding Report</strong> (manual maupun terjadwal) beserta snapshot penerima.
        </p>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        @can('viewVendorOutstandingReport', \App\Models\Travel\TravelRfp::class)
            <a href="{{ route('travel.finance.outstanding-report.index') }}" class="btn btn-outline-primary btn-sm shadow-sm">
                <i class="bi bi-bar-chart-line me-1"></i>Ke Halaman Outstanding Report
            </a>
        @endcan
        @can('notification-setting.view')
            <a href="{{ route('notification-settings.travel.recipients.index') }}" class="btn btn-outline-secondary btn-sm shadow-sm">
                <i class="bi bi-envelope-check me-1"></i>Kelola Email Recipient &amp; Jadwal
            </a>
        @endcan
    </div>
</div>

{{-- Sub-navigation Tabs --}}
@can('notification-setting.view')
    <ul class="nav nav-pills gap-2 mb-4">
        <li class="nav-item">
            <a class="nav-link bg-white border text-dark" href="{{ route('notification-settings.travel.recipients.index') }}">
                <i class="bi bi-envelope-check me-1"></i>Email Recipient &amp; Schedule
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="{{ route('notification-settings.travel.delivery-logs.index') }}">
                <i class="bi bi-journal-check me-1"></i>Delivery Log
            </a>
        </li>
    </ul>
@endcan

{{-- Microsoft Graph HTTP 202 Semantic Honesty Notice --}}
<div class="alert alert-info py-2 px-3 small d-flex align-items-start gap-2 mb-4 shadow-sm">
    <i class="bi bi-info-circle-fill fs-5 mt-1"></i>
    <div>
        <strong>Keterangan Status Pengiriman:</strong>
        Status <strong>Diterima Microsoft Graph</strong> menandakan bahwa permintaan pengiriman email beserta lampiran PDF telah diterima oleh pipeline Microsoft Graph (<code>HTTP 202 Accepted</code>), bukan jaminan bahwa email telah masuk ke kotak masuk (<em>inbox</em>) masing-masing penerima.
    </div>
</div>

{{-- Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem;">Total Permintaan</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($summaryCounts['total'] ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
            <div class="card-body py-3">
                <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem;">Menunggu / Diproses</div>
                <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ number_format($summaryCounts['in_queue'] ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem;">Diterima Microsoft Graph</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ number_format($summaryCounts['accepted_by_graph'] ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
            <div class="card-body py-3">
                <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem;">Gagal / Dilewati</div>
                <div class="fs-4 fw-bold text-danger mt-1">
                    {{ number_format(($summaryCounts['failed'] ?? 0) + ($summaryCounts['skipped'] ?? 0), 0, ',', '.') }}
                    <span class="small fw-normal text-muted" style="font-size: 0.78rem;">
                        ({{ $summaryCounts['failed'] ?? 0 }} gagal, {{ $summaryCounts['skipped'] ?? 0 }} dilewati)
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filter Bar --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('notification-settings.travel.delivery-logs.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label for="filter-status" class="form-label small fw-semibold text-secondary mb-1">Status</label>
                <select name="status" id="filter-status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach($statusLabels as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected(($filters['status'] ?? '') === $statusKey)>
                            {{ $statusLabel }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label for="filter-trigger" class="form-label small fw-semibold text-secondary mb-1">Trigger</label>
                <select name="trigger_type" id="filter-trigger" class="form-select form-select-sm">
                    <option value="">Semua Trigger</option>
                    @foreach($triggerLabels as $triggerKey => $triggerLabel)
                        <option value="{{ $triggerKey }}" @selected(($filters['trigger_type'] ?? '') === $triggerKey)>
                            {{ $triggerLabel }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label for="filter-search" class="form-label small fw-semibold text-secondary mb-1">Cari Kunci / Subjek</label>
                <input type="text"
                       name="search"
                       id="filter-search"
                       value="{{ $filters['search'] ?? '' }}"
                       class="form-control form-control-sm"
                       placeholder="delivery_request_key, subjek, atau graph_status...">
            </div>
            <div class="col-6 col-md-1">
                <label for="filter-per-page" class="form-label small fw-semibold text-secondary mb-1">Baris</label>
                <select name="per_page" id="filter-per-page" class="form-select form-select-sm">
                    @foreach($allowedPerPage as $sizeOption)
                        <option value="{{ $sizeOption }}" @selected((int) ($filters['per_page'] ?? 15) === $sizeOption)>
                            {{ $sizeOption }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                @if(($filters['status'] ?? '') !== '' || ($filters['trigger_type'] ?? '') !== '' || ($filters['search'] ?? '') !== '')
                    <a href="{{ route('notification-settings.travel.delivery-logs.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- Delivery Log Table --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small" id="deliveryLogsTable">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Waktu Request</th>
                    <th>Trigger</th>
                    <th class="text-end">Total Outstanding</th>
                    <th class="text-center">Jumlah RFP</th>
                    <th>TO</th>
                    <th>CC</th>
                    <th>Status</th>
                    <th class="text-center">Attempts</th>
                    <th>Waktu Proses</th>
                    <th class="pe-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $toList = is_array($log->recipients_to_snapshot) ? $log->recipients_to_snapshot : [];
                        $ccList = is_array($log->recipients_cc_snapshot) ? $log->recipients_cc_snapshot : [];
                        $statusText = $statusLabels[$log->status] ?? $log->status;
                        $triggerText = $triggerLabels[$log->trigger_type] ?? ucfirst((string) $log->trigger_type);
                        $processedTime = $log->sent_at ?? $log->failed_at;
                        $triggerActor = $log->triggeredBy?->employee?->full_name
                            ?? $log->triggeredBy?->username
                            ?? ($log->trigger_type === 'scheduled' ? 'Sistem Scheduler' : '-');
                    @endphp
                    <tr>
                        <td class="ps-3 text-nowrap">
                            <div class="fw-semibold text-dark">{{ $formatWib($log->created_at) }}</div>
                            <div class="text-muted font-monospace" style="font-size: 0.72rem;" title="{{ $log->delivery_request_key }}">
                                {{ \Illuminate\Support\Str::limit($log->delivery_request_key, 28) }}
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $log->trigger_type === 'manual' ? 'bg-primary-subtle text-primary-emphasis border border-primary-subtle' : 'bg-dark-subtle text-dark border' }}">
                                {{ $triggerText }}
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.74rem;">{{ $triggerActor }}</div>
                        </td>
                        <td class="text-end fw-semibold text-nowrap">
                            @if($log->total_outstanding_amount !== null)
                                Rp {{ number_format((float) $log->total_outstanding_amount, 0, ',', '.') }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center text-nowrap">
                            @if($log->unpaid_rfp_count !== null)
                                <span class="fw-semibold">{{ number_format((int) $log->unpaid_rfp_count, 0, ',', '.') }}</span> RFP
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td style="min-width: 170px;">
                            @if(count($toList) > 0)
                                @foreach(array_slice($toList, 0, 2) as $rec)
                                    @php $recDisplayName = $rec['name'] ?? $rec['recipient_name'] ?? $rec['email'] ?? '-'; @endphp
                                    <div class="text-truncate" style="max-width: 210px;" title="{{ $recDisplayName . ' <' . ($rec['email'] ?? '') . '>' }}">
                                        <span class="fw-medium text-dark">{{ $recDisplayName }}</span>
                                        <span class="text-muted font-monospace" style="font-size: 0.72rem;">&lt;{{ $rec['email'] ?? '-' }}&gt;</span>
                                    </div>
                                @endforeach
                                @if(count($toList) > 2)
                                    <span class="badge bg-light text-secondary border mt-1">+{{ count($toList) - 2 }} lainnya</span>
                                @endif
                            @else
                                <span class="text-muted fst-italic">Kosong (0)</span>
                            @endif
                        </td>
                        <td style="min-width: 150px;">
                            @if(count($ccList) > 0)
                                @foreach(array_slice($ccList, 0, 2) as $rec)
                                    @php $recDisplayName = $rec['name'] ?? $rec['recipient_name'] ?? $rec['email'] ?? '-'; @endphp
                                    <div class="text-truncate" style="max-width: 190px;" title="{{ $recDisplayName . ' <' . ($rec['email'] ?? '') . '>' }}">
                                        <span class="text-dark">{{ $recDisplayName }}</span>
                                        <span class="text-muted font-monospace" style="font-size: 0.72rem;">&lt;{{ $rec['email'] ?? '-' }}&gt;</span>
                                    </div>
                                @endforeach
                                @if(count($ccList) > 2)
                                    <span class="badge bg-light text-secondary border mt-1">+{{ count($ccList) - 2 }} lainnya</span>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $statusBadgeClass($log->status) }} px-2 py-1">
                                {{ $statusText }}
                            </span>
                            @if($log->graph_status)
                                <div class="text-muted font-monospace mt-1" style="font-size: 0.7rem;">
                                    {{ $log->graph_status }}
                                </div>
                            @endif
                        </td>
                        <td class="text-center fw-semibold">
                            {{ (int) $log->attempts }}
                        </td>
                        <td class="text-nowrap">
                            {{ $formatWib($processedTime) }}
                        </td>
                        <td class="pe-3 text-center text-nowrap">
                            <div class="d-inline-flex align-items-center gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary px-2 py-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deliveryLogModal-{{ $log->id }}"
                                        title="Pratinjau cepat detail pengiriman">
                                    <i class="bi bi-card-list"></i>
                                </button>
                                <a href="{{ route('notification-settings.travel.delivery-logs.show', $log) }}"
                                   class="btn btn-sm btn-primary px-2 py-1">
                                    Detail
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-2 text-secondary"></i>
                            Belum ada riwayat pengiriman email Vendor Outstanding Report yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
            <span class="small text-muted">
                Menampilkan {{ $logs->firstItem() }} s/d {{ $logs->lastItem() }} dari {{ $logs->total() }} log pengiriman
            </span>
            <div>
                {{ $logs->links() }}
            </div>
        </div>
    @endif
</div>

{{-- Quick Detail Modals --}}
@foreach($logs as $log)
    @php
        $modalToList = is_array($log->recipients_to_snapshot) ? $log->recipients_to_snapshot : [];
        $modalCcList = is_array($log->recipients_cc_snapshot) ? $log->recipients_cc_snapshot : [];
        $modalMeta = is_array($log->attachment_meta) ? $log->attachment_meta : [];
        $modalStatusText = $statusLabels[$log->status] ?? $log->status;
        $modalTriggerText = $triggerLabels[$log->trigger_type] ?? ucfirst((string) $log->trigger_type);
        $modalActor = $log->triggeredBy
            ? (($log->triggeredBy->employee?->full_name ?? $log->triggeredBy->username) . ($log->triggeredBy->email ? ' (' . $log->triggeredBy->email . ')' : ''))
            : ($log->trigger_type === 'scheduled' ? 'Sistem Scheduler Otomatis' : '-');
    @endphp
    <div class="modal fade" id="deliveryLogModal-{{ $log->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">Detail Delivery Log #{{ $log->id }}</h5>
                        <div class="small text-muted font-monospace">{{ $log->delivery_request_key }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="text-muted">Status Pengiriman</div>
                            <div>
                                <span class="badge {{ $statusBadgeClass($log->status) }} px-2 py-1">{{ $modalStatusText }}</span>
                                @if($log->graph_status)
                                    <code class="ms-1">{{ $log->graph_status }}</code>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Trigger &amp; Pemicu</div>
                            <div class="fw-semibold">{{ $modalTriggerText }} — {{ $modalActor }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Waktu Permintaan</div>
                            <div class="fw-semibold">{{ $formatWib($log->created_at) }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Waktu Selesai / Gagal</div>
                            <div class="fw-semibold">
                                @if($log->sent_at)
                                    Selesai: {{ $formatWib($log->sent_at) }}
                                @elseif($log->failed_at)
                                    Gagal: {{ $formatWib($log->failed_at) }}
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted">Subjek Email</div>
                            <div class="fw-semibold text-dark">{{ $log->subject ?? '-' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted">Jumlah RFP UNPAID</div>
                            <div class="fw-semibold">{{ $log->unpaid_rfp_count !== null ? number_format((int) $log->unpaid_rfp_count, 0, ',', '.') . ' RFP' : '-' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted">Total Outstanding</div>
                            <div class="fw-semibold text-danger">
                                {{ $log->total_outstanding_amount !== null ? 'Rp ' . number_format((float) $log->total_outstanding_amount, 0, ',', '.') : '-' }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted">Percobaan (Attempts)</div>
                            <div class="fw-semibold">{{ (int) $log->attempts }}</div>
                        </div>
                    </div>

                    <hr>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="fw-semibold mb-1">Snapshot Penerima TO ({{ count($modalToList) }})</div>
                            @forelse($modalToList as $rec)
                                <div>{{ $rec['name'] ?? $rec['recipient_name'] ?? '-' }} <span class="text-muted font-monospace">&lt;{{ $rec['email'] ?? '-' }}&gt;</span></div>
                            @empty
                                <div class="text-muted fst-italic">Tidak ada penerima TO</div>
                            @endforelse
                        </div>
                        <div class="col-md-6">
                            <div class="fw-semibold mb-1">Snapshot Penerima CC ({{ count($modalCcList) }})</div>
                            @forelse($modalCcList as $rec)
                                <div>{{ $rec['name'] ?? $rec['recipient_name'] ?? '-' }} <span class="text-muted font-monospace">&lt;{{ $rec['email'] ?? '-' }}&gt;</span></div>
                            @empty
                                <div class="text-muted fst-italic">Tidak ada penerima CC</div>
                            @endforelse
                        </div>
                    </div>

                    <hr>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <div class="text-muted">Nama File Lampiran PDF</div>
                            <div class="font-monospace">{{ $modalMeta['filename'] ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Ukuran Lampiran PDF</div>
                            <div>{{ $formatBytes($modalMeta['size_bytes'] ?? null) }}</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted">SHA-256 Hash Lampiran</div>
                            <div class="font-monospace text-break">{{ $modalMeta['sha256'] ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Graph Message ID</div>
                            <div class="font-monospace text-break">{{ $log->graph_message_id ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Internet Message ID</div>
                            <div class="font-monospace text-break">{{ $log->internet_message_id ?? '-' }}</div>
                        </div>
                    </div>

                    @if($log->sanitized_error_message)
                        <div class="alert alert-danger mt-3 mb-0">
                            <div class="fw-semibold mb-1">Pesan Kendala / Keterangan Status (Tersanitasi):</div>
                            <div class="font-monospace text-break">{{ $log->sanitized_error_message }}</div>
                        </div>
                    @endif
                </div>
                <div class="modal-footer bg-light">
                    <a href="{{ route('notification-settings.travel.delivery-logs.show', $log) }}" class="btn btn-primary btn-sm">
                        Buka Halaman Detail Lengkap
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection
