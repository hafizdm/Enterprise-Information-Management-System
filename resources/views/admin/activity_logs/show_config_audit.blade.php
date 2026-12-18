@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">Detail Configuration Audit #{{ $audit->id }}</h4>
            <p class="text-muted mb-0 small">{{ $audit->setting?->name ?? 'Unavailable' }}</p>
        </div>
        <a href="{{ route('admin.system-activity-logs.index', ['tab' => 'config_audit']) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body small">
            <div class="row g-3">
                <div class="col-md-4"><strong>Aktor:</strong> {{ $audit->actor?->employee?->full_name ?? $audit->actor?->username ?? 'System' }}</div>
                <div class="col-md-4"><strong>Waktu (WIB):</strong> {{ $audit->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</div>
                <div class="col-md-4"><strong>Action:</strong> <code>{{ $audit->action }}</code></div>
                <div class="col-12"><strong>Deskripsi:</strong> {{ $audit->description ?? '-' }}</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold small">Before Configuration (old_values)</div>
                <div class="card-body">
                    <pre class="mb-0 small bg-light p-2 rounded">{{ $audit->old_values ? json_encode($audit->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Unavailable' }}</pre>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold small">After Configuration (new_values)</div>
                <div class="card-body">
                    <pre class="mb-0 small bg-light p-2 rounded">{{ $audit->new_values ? json_encode($audit->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Unavailable' }}</pre>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
