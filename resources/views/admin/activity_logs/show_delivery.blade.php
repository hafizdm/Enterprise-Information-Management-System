@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">Detail Notification Delivery Log #{{ $log->id }}</h4>
            <p class="text-muted mb-0 small">
                Modul: <strong>{{ $log->module }}</strong> &bull;
                Tipe: <code>{{ $log->notification_type }}</code> &bull;
                Channel: <span class="text-uppercase">{{ $log->channel }}</span>
            </p>
        </div>
        <a href="{{ route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Delivery Logs
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 small">
                <div class="col-md-4"><strong>Status:</strong> {{ $statusLabels[$log->status] ?? $log->status }}</div>
                <div class="col-md-4"><strong>Trigger Type:</strong> {{ $triggerLabels[$log->trigger_type] ?? $log->trigger_type }}</div>
                <div class="col-md-4"><strong>Waktu Dibuat (WIB):</strong> {{ $log->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? 'Unavailable' }}</div>
                <div class="col-md-4"><strong>Sender Mailbox:</strong> {{ $log->attachment_meta['sender_email'] ?? 'Unavailable' }}</div>
                <div class="col-md-4"><strong>Dipicu Oleh:</strong> {{ $log->triggeredBy?->employee?->full_name ?? $log->triggeredBy?->username ?? 'Scheduler/System' }}</div>
                <div class="col-md-4"><strong>Delivery Key:</strong> <code>{{ $log->delivery_request_key }}</code></div>
                <div class="col-md-6"><strong>Subject:</strong> {{ $log->subject }}</div>
                <div class="col-md-6"><strong>Graph Status:</strong> {{ $log->graph_status ?? 'Unavailable' }} (Attempts: {{ $log->attempts }})</div>
                <div class="col-md-6"><strong>Graph Message ID:</strong> <code>{{ $log->graph_message_id ?? 'Unavailable' }}</code></div>
                <div class="col-md-6"><strong>Internet Message ID:</strong> <code>{{ $log->internet_message_id ?? 'Unavailable' }}</code></div>
                <div class="col-md-6"><strong>Sent At:</strong> {{ $log->sent_at ? $log->sent_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB' : 'Unavailable' }}</div>
                <div class="col-md-6"><strong>Failed At:</strong> {{ $log->failed_at ? $log->failed_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB' : 'Unavailable' }}</div>
                @if($sanitizedErrorMessage)
                    <div class="col-12">
                        <div class="alert alert-danger mb-0 py-2">
                            <strong>Error:</strong> {{ $sanitizedErrorMessage }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold small">Snapshot Penerima TO &amp; CC</div>
                <div class="card-body small">
                    <div class="fw-semibold mb-1">TO:</div>
                    <ul class="ps-3 mb-2">
                        @forelse($log->recipients_to_snapshot ?? [] as $r)
                            <li>{{ $r['name'] ?? '-' }} &lt;{{ $r['email'] ?? '-' }}&gt;</li>
                        @empty
                            <li class="text-muted">Unavailable</li>
                        @endforelse
                    </ul>
                    <div class="fw-semibold mb-1">CC:</div>
                    <ul class="ps-3 mb-0">
                        @forelse($log->recipients_cc_snapshot ?? [] as $r)
                            <li>{{ $r['name'] ?? '-' }} &lt;{{ $r['email'] ?? '-' }}&gt;</li>
                        @empty
                            <li class="text-muted">Unavailable</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold small">Attachment, Context &amp; Report Metadata</div>
                <div class="card-body">
                    @if(!empty($log->attachment_meta['size_bytes']))
                        <div class="small mb-2">
                            <strong>Ukuran Lampiran:</strong>
                            {{ number_format(((int) $log->attachment_meta['size_bytes']) / 1024, 1, ',', '.') }} KB
                        </div>
                    @endif
                    @php
                        $displayAttachmentMeta = is_array($log->attachment_meta)
                            ? \Illuminate\Support\Arr::except($log->attachment_meta, ['rendered_html_body'])
                            : null;
                    @endphp
                    <div class="small fw-semibold mb-1">Attachment / Sender Meta:</div>
                    <pre class="mb-2 small bg-light p-2 rounded">{{ !empty($displayAttachmentMeta) ? json_encode($displayAttachmentMeta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Unavailable' }}</pre>

                    @if(!empty($log->context_meta))
                        <div class="small fw-semibold mb-1 mt-2">Context &amp; Episode Meta:</div>
                        <pre class="mb-0 small bg-light p-2 rounded">{{ json_encode($log->context_meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
