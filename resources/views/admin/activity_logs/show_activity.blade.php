@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">Detail System Activity #{{ $activity->id }}</h4>
            <p class="text-muted mb-0 small">{{ $activity->module }} &bull; {{ $activity->feature }}</p>
        </div>
        <a href="{{ route('admin.system-activity-logs.index', ['tab' => 'system']) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 small">
                <div class="col-md-4"><strong>Aktor:</strong> {{ $activity->actor_name ?? $activity->user?->username ?? 'System' }} ({{ $activity->actor_role ?? 'Unavailable' }})</div>
                <div class="col-md-4"><strong>Waktu (WIB):</strong> {{ $activity->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</div>
                <div class="col-md-4"><strong>Status:</strong> <span class="badge bg-secondary">{{ $activity->status }}</span></div>
                <div class="col-md-4"><strong>Action:</strong> <code>{{ $activity->action }}</code></div>
                <div class="col-md-4"><strong>Entity:</strong> {{ $activity->subject_type ?? 'Unavailable' }} {{ $activity->subject_id ? '#' . $activity->subject_id : '' }}</div>
                <div class="col-md-4"><strong>IP Address:</strong> {{ $activity->ip_address ?? 'Unavailable' }}</div>
                <div class="col-md-6"><strong>Correlation ID:</strong> <code>{{ $activity->correlation_id ?? 'Unavailable' }}</code></div>
                <div class="col-md-6"><strong>User Agent:</strong> {{ $activity->user_agent ?? 'Unavailable' }}</div>
                <div class="col-12"><strong>Deskripsi:</strong> {{ $activity->description ?? '-' }}</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold small">Before Values (old_values)</div>
                <div class="card-body">
                    <pre class="mb-0 small bg-light p-2 rounded">{{ $activity->old_values ? json_encode($activity->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Unavailable' }}</pre>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold small">After Values (new_values)</div>
                <div class="card-body">
                    <pre class="mb-0 small bg-light p-2 rounded">{{ $activity->new_values ? json_encode($activity->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Unavailable' }}</pre>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
