@extends('layouts.app')

@section('title', 'Notification Settings - System Administration - EIMS')

@section('content')
@php
    $salPermExists = \Spatie\Permission\Models\Permission::where('name', 'system-activity-log.view')
        ->where('guard_name', 'web')
        ->exists();
@endphp

<div class="container-fluid py-3">
    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item text-muted">System Administration</li>
                    <li class="breadcrumb-item active fw-medium text-primary" aria-current="page">Notification Settings</li>
                </ol>
            </nav>
            <h4 class="mb-1 fw-semibold text-dark" style="letter-spacing: -0.01em;">Notification Settings</h4>
            <p class="text-muted mb-0 small">
                Pengelolaan terpusat konfigurasi notifikasi lintas modul EIMS (khusus System Administrator).
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if(!$salPermExists || auth()->user()->can('system-activity-log.view'))
                <a href="{{ route('admin.system-activity-logs.index', ['tab' => 'config_audit']) }}"
                   class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 bg-white">
                    <i class="bi bi-shield-check"></i>
                    <span>Configuration Audit Trail</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Unified Clean Table Card --}}
    <div class="card border-0 shadow-sm notif-table-card">
        {{-- Top Search & Filter Toolbar --}}
        <div class="card-header bg-white border-bottom py-3 px-4">
            <form method="GET" action="{{ route('admin.notification-settings.index') }}" class="row g-2 align-items-center justify-content-between">
                <div class="col-12 col-lg-7 d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="max-width: 300px;">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text"
                               name="search"
                               class="form-control border-start-0 ps-0"
                               value="{{ $search }}"
                               placeholder="Cari nama, deskripsi, atau modul..."
                               aria-label="Cari notifikasi">
                    </div>

                    <select name="module" id="moduleFilter" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Filter Modul">
                        <option value="">Semua Modul</option>
                        @foreach($supportedModules as $modKey => $modLabel)
                            <option value="{{ $modKey }}" @selected($selectedModule === $modKey)>
                                {{ $modLabel }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>

                    @if($selectedModule !== '' || $search !== '')
                        <a href="{{ route('admin.notification-settings.index', ['per_page' => $perPage]) }}"
                           class="btn btn-sm btn-light border text-muted">
                            Reset
                        </a>
                    @endif
                </div>

                <div class="col-12 col-lg-auto d-flex align-items-center justify-content-lg-end gap-2">
                    <label for="perPageFilter" class="col-form-label small text-muted mb-0">Tampilkan:</label>
                    <select name="per_page" id="perPageFilter" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        @foreach($allowedPerPage as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>

        {{-- Table with Horizontal Scroll & Generous Column Spacing --}}
        <div class="table-responsive" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
            <table class="table align-middle mb-0 notif-ref-table" style="min-width: 1220px;">
                <thead>
                    <tr>
                        <th style="width: 64px;">No.</th>
                        <th style="width: 170px;">Modul</th>
                        <th style="min-width: 240px;">Nama Notifikasi</th>
                        <th style="min-width: 300px; max-width: 420px;">Deskripsi Notifikasi</th>
                        <th style="width: 185px;">Tipe / Channel</th>
                        <th style="width: 145px;">Penerima Aktif</th>
                        <th style="width: 165px;">Jadwal</th>
                        <th style="width: 130px;">Status Master</th>
                        <th style="width: 225px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($settings as $setting)
                        <tr>
                            <td class="text-muted small">
                                {{ ($settings->firstItem() ?? 1) + $loop->index }}
                            </td>
                            <td class="text-nowrap">
                                <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary fw-medium px-2 py-1">
                                    {{ $supportedModules[$setting->module] ?? strtoupper($setting->module) }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark" style="font-size: 0.9rem;">
                                    {{ $setting->name }}
                                </span>
                            </td>
                            <td class="text-secondary small" style="min-width: 300px; max-width: 420px; white-space: normal; line-height: 1.5;">
                                {{ $setting->description ?: '-' }}
                            </td>
                            <td class="small text-nowrap">
                                <div class="text-dark fw-medium">{{ $setting->notification_type }}</div>
                                <div class="text-muted text-uppercase" style="font-size: 0.72rem;">{{ $setting->channel }}</div>
                            </td>
                            <td class="small text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <span class="badge bg-light text-dark border fw-medium">TO: {{ $setting->active_to_count }}</span>
                                    <span class="badge bg-light text-secondary border fw-medium">CC: {{ $setting->active_cc_count }}</span>
                                </div>
                            </td>
                            <td class="small text-nowrap">
                                @if($setting->schedule)
                                    <span class="badge rounded-pill {{ $setting->schedule->is_active ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary' }} fw-medium px-2 py-1">
                                        {{ strtoupper($setting->schedule->frequency_type) }}
                                        ({{ $setting->schedule->is_active ? 'Aktif' : 'Nonaktif' }})
                                    </span>
                                @else
                                    <span class="text-muted fst-italic">Belum diatur</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if($setting->is_active)
                                    <span class="badge rounded-pill bg-success bg-opacity-10 text-success fw-medium px-2 py-1">
                                        <i class="bi bi-dot"></i>Aktif
                                    </span>
                                @else
                                    <span class="badge rounded-pill bg-danger bg-opacity-10 text-danger fw-medium px-2 py-1">
                                        <i class="bi bi-dot"></i>Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <div class="d-inline-flex align-items-center justify-content-start gap-2">
                                    @if($canManage)
                                        <form method="POST" action="{{ route('admin.notification-settings.toggle', $setting) }}" class="d-inline m-0">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $setting->is_active ? 0 : 1 }}">
                                            <button type="submit"
                                                    class="btn btn-sm {{ $setting->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }} px-2 py-1">
                                                {{ $setting->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.notification-settings.show', $setting) }}"
                                       class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 px-3 py-1 fw-medium notif-manage-btn">
                                        <i class="bi bi-sliders"></i>
                                        <span>Kelola</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Tidak ada konfigurasi notifikasi yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Minimalist Pagination Footer --}}
        @if($settings->total() > 0)
            <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing <strong>{{ $settings->firstItem() }}</strong>–<strong>{{ $settings->lastItem() }}</strong>
                    of <strong>{{ $settings->total() }}</strong> entries
                </div>

                @if($settings->hasPages())
                    <div class="notif-pagination-wrap">
                        {{ $settings->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

<style>
    .notif-table-card {
        border-radius: 0.65rem;
        overflow: hidden;
    }
    .notif-ref-table th,
    .notif-ref-table td {
        text-align: left;
        padding-left: 1.15rem;
        padding-right: 1.15rem;
    }
    .notif-ref-table th:first-child,
    .notif-ref-table td:first-child {
        padding-left: 1.35rem;
    }
    .notif-ref-table th:last-child,
    .notif-ref-table td:last-child {
        padding-right: 1.35rem;
    }
    .notif-ref-table thead th {
        background-color: #eef4ff;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 600;
        border-bottom: 1px solid #dbeafe;
        padding-top: 0.9rem;
        padding-bottom: 0.9rem;
        vertical-align: middle;
        white-space: nowrap;
        cursor: default;
    }
    .notif-ref-table tbody tr {
        background-color: #ffffff;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.12s ease;
    }
    .notif-ref-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .notif-ref-table tbody td {
        padding-top: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .notif-manage-btn {
        transition: transform 0.12s ease, box-shadow 0.12s ease;
        white-space: nowrap;
    }
    .notif-manage-btn:hover,
    .notif-manage-btn:focus-visible {
        transform: translateY(-1px);
        box-shadow: 0 0.25rem 0.5rem rgba(13, 110, 253, 0.22);
    }
    .notif-pagination-wrap .pagination {
        margin-bottom: 0;
    }
</style>
@endsection
