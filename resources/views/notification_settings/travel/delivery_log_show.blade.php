@extends('layouts.app')

@section('title', 'Detail Delivery Log #' . $log->id . ' - EIMS')

@section('content')
@php
    $statusBadgeClass = match ($log->status) {
        'queued' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        'processing' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
        'accepted_by_graph' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        'skipped' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        'failed' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        default => 'bg-light text-dark border',
    };

    $statusText = $statusLabels[$log->status] ?? $log->status;
    $triggerText = $triggerLabels[$log->trigger_type] ?? ucfirst((string) $log->trigger_type);

    $formatWib = static function ($dt): string {
        if (!$dt) {
            return '-';
        }
        return \Illuminate\Support\Carbon::parse($dt)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB';
    };

    $toSnapshots = is_array($log->recipients_to_snapshot) ? $log->recipients_to_snapshot : [];
    $ccSnapshots = is_array($log->recipients_cc_snapshot) ? $log->recipients_cc_snapshot : [];
    $meta = is_array($log->attachment_meta) ? $log->attachment_meta : [];
    $metaFilters = is_array($meta['filters'] ?? null) ? $meta['filters'] : [];

    $sizeBytes = $meta['size_bytes'] ?? null;
    if ($sizeBytes !== null && $sizeBytes !== '') {
        $bytesInt = (int) $sizeBytes;
        $formattedSize = $bytesInt >= 1024
            ? number_format($bytesInt / 1024, 1, ',', '.') . ' KB (' . number_format($bytesInt, 0, ',', '.') . ' bytes)'
            : number_format($bytesInt, 0, ',', '.') . ' bytes';
    } else {
        $formattedSize = '-';
    }

    $triggeredUserLabel = $log->triggeredBy
        ? (($log->triggeredBy->employee?->full_name ?? $log->triggeredBy->username)
            . ($log->triggeredBy->email ? ' (' . $log->triggeredBy->email . ')' : ''))
        : ($log->trigger_type === 'scheduled' ? 'Sistem Scheduler Otomatis' : '-');
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item text-muted">Notification Setting</li>
                <li class="breadcrumb-item text-muted">Travel Management</li>
                <li class="breadcrumb-item">
                    <a href="{{ route('notification-settings.travel.delivery-logs.index') }}" class="text-decoration-none">Delivery Log</a>
                </li>
                <li class="breadcrumb-item active fw-semibold text-primary" aria-current="page">Detail #{{ $log->id }}</li>
            </ol>
        </nav>
        <h4 class="mb-1 fw-bold">Detail Delivery Log #{{ $log->id }}</h4>
        <p class="text-muted mb-0 small font-monospace">{{ $log->delivery_request_key }}</p>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="{{ route('notification-settings.travel.delivery-logs.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Delivery Log
        </a>
        @can('viewVendorOutstandingReport', \App\Models\Travel\TravelRfp::class)
            <a href="{{ route('travel.finance.outstanding-report.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-bar-chart-line me-1"></i>Ke Outstanding Report
            </a>
        @endcan
    </div>
</div>

@if($log->status === 'accepted_by_graph')
    <div class="alert alert-info py-2 px-3 small d-flex align-items-start gap-2 mb-4 shadow-sm">
        <i class="bi bi-info-circle-fill fs-5 mt-1"></i>
        <div>
            Status <strong>Diterima Microsoft Graph</strong> menandakan permintaan pengiriman email beserta lampiran PDF telah diterima oleh server Microsoft Graph (<code>HTTP 202 Accepted</code>), bukan konfirmasi bahwa email telah masuk ke inbox penerima akhir.
        </div>
    </div>
@endif

@if($sanitizedErrorMessage)
    <div class="alert {{ $log->status === 'skipped' ? 'alert-secondary' : 'alert-danger' }} shadow-sm mb-4" id="deliveryLogErrorBox">
        <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            {{ $log->status === 'skipped' ? 'Alasan Pengiriman Dilewati:' : 'Pesan Error / Kendala Pengiriman (Tersanitasi):' }}
        </div>
        <div class="small font-monospace text-break">{{ $sanitizedErrorMessage }}</div>
    </div>
@endif

<div class="row g-4">
    {{-- Kolom Kiri: Identitas Request & Status Graph --}}
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold">
                    <i class="bi bi-hdd-network text-primary me-1"></i>
                    Informasi Permintaan &amp; Status Pengiriman
                </h6>
            </div>
            <div class="card-body small">
                <dl class="row mb-0 gy-2">
                    <dt class="col-sm-5 text-muted">Delivery Request Key</dt>
                    <dd class="col-sm-7 font-monospace text-break fw-semibold" id="detail-delivery-request-key">{{ $log->delivery_request_key }}</dd>

                    <dt class="col-sm-5 text-muted">Waktu Permintaan</dt>
                    <dd class="col-sm-7 fw-semibold">{{ $formatWib($log->created_at) }}</dd>

                    <dt class="col-sm-5 text-muted">Tipe Trigger</dt>
                    <dd class="col-sm-7">
                        <span class="badge {{ $log->trigger_type === 'manual' ? 'bg-primary-subtle text-primary-emphasis border border-primary-subtle' : 'bg-dark-subtle text-dark border' }}">
                            {{ $triggerText }}
                        </span>
                        <code class="ms-1">{{ $log->trigger_type }}</code>
                    </dd>

                    <dt class="col-sm-5 text-muted">User Pemicu</dt>
                    <dd class="col-sm-7 fw-semibold" id="detail-triggered-by">{{ $triggeredUserLabel }}</dd>

                    <dt class="col-sm-5 text-muted">Subjek Email</dt>
                    <dd class="col-sm-7 fw-semibold text-dark" id="detail-subject">{{ $log->subject ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Status</dt>
                    <dd class="col-sm-7">
                        <span class="badge {{ $statusBadgeClass }} px-2 py-1" id="detail-status-label">{{ $statusText }}</span>
                    </dd>

                    <dt class="col-sm-5 text-muted">Graph Status</dt>
                    <dd class="col-sm-7 font-monospace" id="detail-graph-status">{{ $log->graph_status ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Jumlah Percobaan (Attempts)</dt>
                    <dd class="col-sm-7 fw-semibold" id="detail-attempts">{{ (int) $log->attempts }}</dd>

                    <dt class="col-sm-5 text-muted">Graph Message ID</dt>
                    <dd class="col-sm-7 font-monospace text-break" id="detail-graph-message-id">{{ $log->graph_message_id ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Internet Message ID</dt>
                    <dd class="col-sm-7 font-monospace text-break" id="detail-internet-message-id">{{ $log->internet_message_id ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Waktu Diterima Graph (Sent At)</dt>
                    <dd class="col-sm-7">{{ $formatWib($log->sent_at) }}</dd>

                    <dt class="col-sm-5 text-muted">Waktu Gagal (Failed At)</dt>
                    <dd class="col-sm-7">{{ $formatWib($log->failed_at) }}</dd>
                </dl>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Ringkasan Data, Lampiran PDF & Snapshot Penerima --}}
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold">
                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                    Ringkasan Outstanding &amp; Metadata Lampiran PDF
                </h6>
            </div>
            <div class="card-body small">
                <dl class="row mb-0 gy-2">
                    <dt class="col-sm-5 text-muted">Jumlah RFP UNPAID</dt>
                    <dd class="col-sm-7 fw-bold text-primary" id="detail-unpaid-rfp-count">
                        {{ $log->unpaid_rfp_count !== null ? number_format((int) $log->unpaid_rfp_count, 0, ',', '.') . ' RFP' : '-' }}
                    </dd>

                    <dt class="col-sm-5 text-muted">Total Nilai Outstanding</dt>
                    <dd class="col-sm-7 fw-bold text-danger" id="detail-total-outstanding">
                        {{ $log->total_outstanding_amount !== null ? 'Rp ' . number_format((float) $log->total_outstanding_amount, 0, ',', '.') : '-' }}
                    </dd>

                    <dt class="col-sm-5 text-muted">Nama File PDF</dt>
                    <dd class="col-sm-7 font-monospace text-break" id="detail-pdf-filename">{{ $meta['filename'] ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Ukuran File PDF</dt>
                    <dd class="col-sm-7" id="detail-pdf-size">{{ $formattedSize }}</dd>

                    <dt class="col-sm-5 text-muted">SHA-256 Hash PDF</dt>
                    <dd class="col-sm-7 font-monospace text-break" id="detail-pdf-hash">{{ $meta['sha256'] ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Kebijakan Kirim Saat Kosong</dt>
                    <dd class="col-sm-7">{{ !empty($meta['send_when_empty']) ? 'Ya (send_when_empty = true)' : 'Tidak (dilewati bila 0 RFP UNPAID)' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold">
                    <i class="bi bi-people text-success me-1"></i>
                    Snapshot Penerima Saat Permintaan Dibuat
                </h6>
            </div>
            <div class="card-body small">
                <div class="mb-3">
                    <div class="fw-semibold mb-2">
                        <span class="badge bg-primary me-1">TO</span> Penerima Utama ({{ count($toSnapshots) }})
                    </div>
                    @if(count($toSnapshots) > 0)
                        <ul class="list-group list-group-flush border rounded-2" id="detail-to-snapshot-list">
                            @foreach($toSnapshots as $rec)
                                <li class="list-group-item py-2 d-flex justify-content-between align-items-center flex-wrap gap-1">
                                    <span class="fw-semibold text-dark">{{ $rec['name'] ?? $rec['recipient_name'] ?? '-' }}</span>
                                    <span class="font-monospace text-muted">{{ $rec['email'] ?? '-' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-muted fst-italic">Tidak ada penerima TO pada snapshot ini.</div>
                    @endif
                </div>

                <div>
                    <div class="fw-semibold mb-2">
                        <span class="badge bg-secondary me-1">CC</span> Penerima Tembusan ({{ count($ccSnapshots) }})
                    </div>
                    @if(count($ccSnapshots) > 0)
                        <ul class="list-group list-group-flush border rounded-2" id="detail-cc-snapshot-list">
                            @foreach($ccSnapshots as $rec)
                                <li class="list-group-item py-2 d-flex justify-content-between align-items-center flex-wrap gap-1">
                                    <span class="fw-semibold text-dark">{{ $rec['name'] ?? $rec['recipient_name'] ?? '-' }}</span>
                                    <span class="font-monospace text-muted">{{ $rec['email'] ?? '-' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-muted fst-italic">Tidak ada penerima CC pada snapshot ini.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
