@extends('layouts.app')

@section('title', 'Buat Permintaan Perjalanan Proyek')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .travel-request-create-shell {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
    }

    .travel-request-create-shell .trc-mono,
    .travel-request-create-shell input[type="date"],
    .travel-request-create-shell .pax-nik-input,
    .travel-request-create-shell .pax-phone-input {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Header & Breadcrumb */
    .travel-request-create-shell .trc-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }

    .travel-request-create-shell .trc-breadcrumb {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12.5px;
        color: #64748b;
    }

    .travel-request-create-shell .trc-page-header {
        margin-bottom: 20px;
    }

    .travel-request-create-shell .trc-page-title {
        font-size: 21px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.3;
        color: #0f172a;
        margin: 0 0 4px 0;
    }

    .travel-request-create-shell .trc-page-subtitle {
        font-size: 13px;
        color: #64748b;
        line-height: 1.5;
        margin: 0;
    }

    /* Surface Cards */
    .travel-request-create-shell .trc-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        margin-bottom: 20px;
    }

    .travel-request-create-shell .trc-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        border-radius: 12px 12px 0 0;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
    }

    .travel-request-create-shell .trc-card-header-text {
        min-width: 0;
        flex: 1 1 auto;
    }

    .travel-request-create-shell .trc-card-title {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.4;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .travel-request-create-shell .trc-step-num {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-size: 11px;
        font-weight: 600;
        color: #2563eb;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 6px;
        padding: 1px 6px;
        line-height: 1.5;
    }

    .travel-request-create-shell .trc-card-subtitle {
        font-size: 12.5px;
        color: #64748b;
        line-height: 1.45;
        margin-top: 4px;
        display: block;
    }

    .travel-request-create-shell .trc-card-body {
        padding: 18px 20px;
    }

    /* Sticky Sidebar */
    @media (min-width: 992px) {
        .travel-request-create-shell .trc-sticky-panel {
            position: sticky;
            top: 84px;
        }
    }

    /* Button System — Aligned with EIMS /travel/bookings & /travel/orders */
    .travel-request-create-shell .trc-btn {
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

    .travel-request-create-shell .trc-btn-sm {
        height: 32px;
        padding: 0 10px;
        font-size: 12.5px;
    }

    .travel-request-create-shell .trc-btn-primary {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .travel-request-create-shell .trc-btn-primary:hover {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    .travel-request-create-shell .trc-btn-primary:active {
        background-color: #1e40af;
        border-color: #1e40af;
        color: #ffffff;
    }

    .travel-request-create-shell .trc-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .travel-request-create-shell .trc-btn-quiet {
        background-color: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }

    .travel-request-create-shell .trc-btn-quiet:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .travel-request-create-shell .trc-btn-quiet:active {
        background-color: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .travel-request-create-shell .trc-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    .travel-request-create-shell .trc-btn-danger-ghost {
        background-color: #ffffff;
        border-color: #fecaca;
        color: #b91c1c;
    }

    .travel-request-create-shell .trc-btn-danger-ghost:hover {
        background-color: #fef2f2;
        border-color: #fca5a5;
        color: #991b1b;
    }

    .travel-request-create-shell .trc-btn-danger-ghost:active {
        background-color: #fee2e2;
        border-color: #f87171;
    }

    .travel-request-create-shell .trc-btn-danger-ghost:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.2);
    }

    .travel-request-create-shell .trc-btn:disabled,
    .travel-request-create-shell .trc-btn.disabled {
        opacity: 0.55;
        cursor: not-allowed;
        pointer-events: none;
    }

    /* Form Labels & Controls */
    .travel-request-create-shell .form-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
        line-height: 1.35;
    }

    .travel-request-create-shell .trc-optional {
        font-weight: 400;
        color: #94a3b8;
    }

    .travel-request-create-shell .form-control,
    .travel-request-create-shell .form-select {
        font-size: 13px;
        color: #0f172a;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 6px 11px;
        height: 36px;
        min-height: 36px;
        line-height: 1.4;
        box-shadow: none;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .travel-request-create-shell textarea.form-control {
        height: auto;
        min-height: 68px;
        padding: 8px 11px;
    }

    .travel-request-create-shell .form-control-sm,
    .travel-request-create-shell .form-select-sm {
        font-size: 13px;
        height: 34px;
        min-height: 34px;
        padding: 5px 10px;
        border-radius: 8px;
    }

    /* Fix double dropdown carets on Chrome/Edge customizable select */
    .travel-request-create-shell select.form-select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-position: right 0.7rem center !important;
        padding-right: 2.15rem !important;
    }

    .travel-request-create-shell select::picker-icon {
        display: none !important;
        content: none !important;
    }

    .travel-request-create-shell .form-control::placeholder {
        color: #94a3b8;
        font-family: 'Inter', sans-serif;
    }

    .travel-request-create-shell .form-control:focus,
    .travel-request-create-shell .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        outline: none;
    }

    .travel-request-create-shell .form-control[readonly],
    .travel-request-create-shell .form-control:disabled,
    .travel-request-create-shell .form-select:disabled {
        background-color: #f8fafc;
        color: #475569;
        border-color: #e2e8f0;
    }

    /* Passenger Item Cards */
    .travel-request-create-shell .passenger-item {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        margin-bottom: 16px;
        overflow: hidden;
    }

    .travel-request-create-shell .passenger-item:last-child {
        margin-bottom: 0;
    }

    .travel-request-create-shell .trc-pax-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .travel-request-create-shell .trc-pax-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .travel-request-create-shell .passenger-title {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
    }

    .travel-request-create-shell .trc-pax-body {
        padding: 16px;
    }

    /* Status / Service Pill Tags with 8px dot */
    .travel-request-create-shell .trc-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.4;
        border: 1px solid transparent;
    }

    .travel-request-create-shell .trc-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .travel-request-create-shell .trc-tag-blue {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .travel-request-create-shell .trc-tag-blue .trc-dot { background: #2563eb; }

    .travel-request-create-shell .trc-tag-green {
        background: #f0fdf4;
        color: #15803d;
        border-color: #bbf7d0;
    }
    .travel-request-create-shell .trc-tag-green .trc-dot { background: #16a34a; }

    .travel-request-create-shell .trc-tag-sky {
        background: #f0f9ff;
        color: #0369a1;
        border-color: #bae6fd;
    }
    .travel-request-create-shell .trc-tag-sky .trc-dot { background: #0284c7; }

    .travel-request-create-shell .trc-tag-amber {
        background: #fffbeb;
        color: #b45309;
        border-color: #fde68a;
    }
    .travel-request-create-shell .trc-tag-amber .trc-dot { background: #d97706; }

    .travel-request-create-shell .trc-tag-slate {
        background: #f8fafc;
        color: #475569;
        border-color: #e2e8f0;
    }
    .travel-request-create-shell .trc-tag-slate .trc-dot { background: #64748b; }

    /* Subsections inside Passenger Card */
    .travel-request-create-shell .trc-subsection-title {
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 6px;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .travel-request-create-shell .trc-service-selector-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
        margin-bottom: 16px;
    }

    /* Passenger Identity Grid */
    .travel-request-create-shell .pax-identity-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px 14px;
        align-items: stretch;
    }

    .travel-request-create-shell .pax-identity-field {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .travel-request-create-shell .pax-identity-field .form-control-sm,
    .travel-request-create-shell .pax-identity-field .form-select-sm {
        margin-top: auto;
    }

    /* Align inputs across columns in dynamic service sections when labels wrap */
    .travel-request-create-shell .service-section .row > [class*="col-"] {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .travel-request-create-shell .service-section .row > [class*="col-"] > .form-control,
    .travel-request-create-shell .service-section .row > [class*="col-"] > .form-select {
        margin-top: auto;
    }

    @media (min-width: 768px) {
        .travel-request-create-shell .pax-identity-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .travel-request-create-shell .pax-identity-span-tablet-2 {
            grid-column: span 2;
        }
    }

    @media (min-width: 992px) {
        .travel-request-create-shell .pax-identity-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .travel-request-create-shell .pax-identity-span-desktop-2 {
            grid-column: span 2;
        }

        .travel-request-create-shell .pax-identity-span-desktop-1 {
            grid-column: span 1;
        }
    }

    /* Info Note (replaces bright Bootstrap cyan alert) */
    .travel-request-create-shell .trc-info-note {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px;
        font-size: 12.5px;
        color: #475569;
        line-height: 1.5;
        display: flex;
        gap: 8px;
        align-items: flex-start;
        margin-bottom: 16px;
    }

    .travel-request-create-shell .trc-info-note i {
        color: #2563eb;
        font-size: 14px;
        margin-top: 2px;
        flex-shrink: 0;
    }

    @media (max-width: 575.98px) {
        .travel-request-create-shell .trc-card-header {
            flex-direction: column;
            align-items: stretch;
        }

        .travel-request-create-shell .trc-card-header .trc-btn {
            width: 100%;
        }

        .travel-request-create-shell .trc-card-body {
            padding: 14px 16px;
        }

        .travel-request-create-shell .trc-pax-body {
            padding: 14px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 travel-request-create-shell">
    <div class="trc-topbar">
        <div class="trc-breadcrumb">
            <a href="{{ route('travel.requests.index') }}" class="trc-btn trc-btn-quiet trc-btn-sm">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Antrean</span>
            </a>
            <span>/</span>
            <span>Buat Permintaan Perjalanan Proyek</span>
        </div>
    </div>

    <div class="trc-page-header">
        <h1 class="trc-page-title">Buat Permintaan Perjalanan Proyek</h1>
        <p class="trc-page-subtitle">Formulir pengajuan perjalanan dinas lapangan atau tim proyek. Setiap baris mewakili 1 peserta untuk 1 jenis layanan dengan jadwal dan rute mandiri.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px; font-size: 13px;">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('travel.requests.store') }}" id="projectTravelForm">
        @csrf
        <div class="row g-4">
            <div class="col-lg-8">
                {{-- 1. Data Proyek & Kebutuhan Layanan --}}
                <div class="trc-card">
                    <div class="trc-card-header">
                        <div class="trc-card-header-text">
                            <h5 class="trc-card-title">
                                <span class="trc-step-num">01</span>
                                <span>Data Proyek & Kebutuhan Layanan</span>
                            </h5>
                        </div>
                    </div>
                    <div class="trc-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Proyek</label>
                                <select name="project_id" class="form-select @error('project_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Proyek --</option>
                                    @foreach($projects as $project)
                                        <option value="{{ $project->id }}" {{ old('project_id') == $project->id ? 'selected' : '' }}>
                                            {{ $project->cost_center ?? '' }} - {{ $project->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Kategori Perjalanan</label>
                                <select name="travel_category" class="form-select" required>
                                    <option value="domestic" {{ old('travel_category') === 'domestic' ? 'selected' : '' }}>Domestik</option>
                                    <option value="international" {{ old('travel_category') === 'international' ? 'selected' : '' }}>Internasional</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Maskapai yang Diinginkan <span class="trc-optional">(Opsional)</span></label>
                                <input type="text" name="preferred_airline" class="form-control" value="{{ old('preferred_airline') }}" placeholder="Contoh: Garuda Indonesia, Citilink" maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Hotel yang Diinginkan <span class="trc-optional">(Opsional)</span></label>
                                <input type="text" name="preferred_hotel" class="form-control" value="{{ old('preferred_hotel') }}" placeholder="Contoh: Santika Premiere, Aston" maxlength="100">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Catatan Tambahan</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Catatan khusus, preferensi maskapai/hotel, atau keperluan proyek...">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Daftar Peserta & Kebutuhan Layanan (1 Baris = 1 Peserta untuk 1 Layanan) --}}
                <div class="trc-card" id="participantsCard">
                    <div class="trc-card-header">
                        <div class="trc-card-header-text">
                            <h5 class="trc-card-title">
                                <span class="trc-step-num">02</span>
                                <span>Daftar Penumpang & Layanan</span>
                            </h5>
                            <span class="trc-card-subtitle">Satu baris mewakili satu peserta untuk satu jenis layanan. Jika 1 orang membutuhkan Tiket Pesawat dan Hotel, tambahkan orang tersebut 2 kali dengan jenis layanan berbeda.</span>
                        </div>
                        <button type="button" class="trc-btn trc-btn-primary" id="addPassengerBtn">
                            <i class="bi bi-plus-lg"></i>
                            <span>Tambah Peserta</span>
                        </button>
                    </div>
                    <div class="trc-card-body" id="passengerList">
                        <div class="passenger-item" data-index="0">
                            <div class="trc-pax-header">
                                <div class="trc-pax-header-left">
                                    <h6 class="passenger-title">Peserta #1</h6>
                                    <span class="trc-tag trc-tag-blue service-badge">
                                        <span class="trc-dot"></span>Pesawat (Flight)
                                    </span>
                                </div>
                                <button type="button" class="trc-btn trc-btn-sm trc-btn-danger-ghost remove-passenger-btn d-none">
                                    <i class="bi bi-trash"></i>
                                    <span>Hapus</span>
                                </button>
                            </div>
                            <div class="trc-pax-body">
                                {{-- Identitas Peserta (Pengisian Manual) --}}
                                <div class="mb-3">
                                    <h6 class="trc-subsection-title">
                                        <i class="bi bi-person text-muted"></i>
                                        <span>Identitas Peserta</span>
                                    </h6>
                                    <div class="pax-identity-grid">
                                        {{-- Baris 1: Nama Lengkap (2 kol), Jenis Identitas (1 kol), Nomor Identitas (1 kol) --}}
                                        <div class="pax-identity-field pax-identity-span-tablet-2 pax-identity-span-desktop-2">
                                            <label class="form-label required">Nama Lengkap (Sesuai KTP/Paspor)</label>
                                            <input type="text" name="passengers[0][passenger_name]" class="form-control form-control-sm pax-name-input" required placeholder="Nama lengkap peserta">
                                        </div>
                                        <div class="pax-identity-field pax-identity-span-desktop-1">
                                            <label class="form-label required">Jenis Identitas</label>
                                            <select name="passengers[0][id_card_type]" class="form-select form-select-sm pax-id-type-select" required>
                                                <option value="ktp" selected>KTP</option>
                                                <option value="passport">Paspor</option>
                                            </select>
                                        </div>
                                        <div class="pax-identity-field pax-identity-span-desktop-1">
                                            <label class="form-label">Nomor Identitas (NIK/Paspor)</label>
                                            <input type="text" name="passengers[0][id_card_number]" class="form-control form-control-sm pax-nik-input" placeholder="Nomor KTP / Paspor">
                                        </div>

                                        {{-- Baris 2: Jenis Kelamin (1 kol), Tempat Lahir (1 kol), Tanggal Lahir (1 kol), Nomor Telepon / WhatsApp (1 kol) --}}
                                        <div class="pax-identity-field pax-identity-span-desktop-1">
                                            <label class="form-label">Jenis Kelamin</label>
                                            <select name="passengers[0][gender]" class="form-select form-select-sm pax-gender-select">
                                                <option value="">-- Pilih --</option>
                                                <option value="male">Laki-laki</option>
                                                <option value="female">Perempuan</option>
                                            </select>
                                        </div>
                                        <div class="pax-identity-field pax-identity-span-desktop-1">
                                            <label class="form-label">Tempat Lahir <span class="trc-optional">(Opsional)</span></label>
                                            <input type="text" name="passengers[0][place_of_birth]" class="form-control form-control-sm pax-pob-input" placeholder="Contoh: Jakarta">
                                        </div>
                                        <div class="pax-identity-field pax-identity-span-desktop-1">
                                            <label class="form-label">Tanggal Lahir <span class="trc-optional">(Opsional)</span></label>
                                            <input type="date" name="passengers[0][date_of_birth]" class="form-control form-control-sm pax-dob-input" placeholder="dd/mm/yyyy">
                                        </div>
                                        <div class="pax-identity-field pax-identity-span-desktop-1">
                                            <label class="form-label">Nomor Telepon / WhatsApp</label>
                                            <input type="text" name="passengers[0][phone_number]" class="form-control form-control-sm pax-phone-input" placeholder="Nomor kontak aktif">
                                        </div>

                                        {{-- Baris 3: Travel Purpose (2 kol), Kebutuhan Khusus (2 kol) --}}
                                        <div class="pax-identity-field pax-identity-span-desktop-2">
                                            <label class="form-label required">Travel Purpose</label>
                                            <select name="passengers[0][travel_purpose]" class="form-select form-select-sm pax-purpose-select" required>
                                                <option value="">-- Pilih Travel Purpose --</option>
                                                @foreach(\App\Enums\Travel\PassengerTravelPurpose::options() as $purposeVal => $purposeLabel)
                                                    <option value="{{ $purposeVal }}">{{ $purposeLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="pax-identity-field pax-identity-span-desktop-2">
                                            <label class="form-label">Kebutuhan Khusus <span class="trc-optional">(Opsional)</span></label>
                                            <input type="text" name="passengers[0][specific_needs]" class="form-control form-control-sm" placeholder="Misal: Bagasi ekstra, kursi roda">
                                        </div>
                                    </div>
                                </div>

                                {{-- Pilihan Jenis Layanan untuk Baris Ini --}}
                                <div class="trc-service-selector-box">
                                    <div class="row align-items-center g-2">
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold text-dark mb-0 required">
                                                <i class="bi bi-tag text-primary me-1"></i>Jenis Layanan untuk Baris Ini
                                            </label>
                                        </div>
                                        <div class="col-md-8">
                                            <select name="passengers[0][service_type]" class="form-select form-select-sm service-type-select fw-medium" required>
                                                <option value="flight" selected>Flight / Tiket Pesawat</option>
                                                <option value="hotel">Hotel / Penginapan</option>
                                                <option value="train">Kereta Api</option>
                                                <option value="bus">Bus Travel</option>
                                                <option value="car_rental">Rental Mobil</option>
                                                <option value="ferry">Kapal Laut</option>
                                                <option value="other">Layanan Lainnya</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                {{-- Form Dinamis: C.1 FLIGHT --}}
                                <div class="service-section service-section-flight">
                                    <h6 class="trc-subsection-title">
                                        <i class="bi bi-airplane text-muted"></i>
                                        <span>Rute & Jadwal Perjalanan</span>
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label required">Kota Asal (Origin)</label>
                                            <input type="text" name="passengers[0][origin]" class="form-control form-control-sm flight-input flight-field-req" required placeholder="Contoh: Jakarta (CGK)">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label required">Kota Tujuan (Destination)</label>
                                            <input type="text" name="passengers[0][destination]" class="form-control form-control-sm flight-input flight-field-req" required placeholder="Contoh: Balikpapan (BPN)">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label required">Rencana Pemesanan Tiket</label>
                                            <select name="passengers[0][ticket_booking_plan]" class="form-select form-select-sm flight-input ticket-plan-select flight-field-req" required>
                                                <option value="pp" selected>PP (Berangkat & Pulang)</option>
                                                <option value="one_way">One Way (Berangkat Saja)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3 departure-date-group">
                                            <label class="form-label required">Tanggal Berangkat</label>
                                            <input type="date" name="passengers[0][departure_date]" class="form-control form-control-sm flight-input departure-date-input flight-field-req" value="{{ date('Y-m-d') }}" required>
                                        </div>
                                        <div class="col-md-3 departure-time-group">
                                            <label class="form-label">Waktu Berangkat Pilihan</label>
                                            <input type="text" name="passengers[0][departure_time_window]" class="form-control form-control-sm flight-input" placeholder="Misal: 07:00 - 10:00">
                                        </div>
                                        <div class="col-md-3 return-date-group">
                                            <label class="form-label return-date-label required">Tanggal Kembali</label>
                                            <input type="date" name="passengers[0][return_date]" class="form-control form-control-sm flight-input return-date-input" required>
                                        </div>
                                        <div class="col-md-3 return-time-group">
                                            <label class="form-label return-time-label">Waktu Kembali Pilihan</label>
                                            <input type="text" name="passengers[0][return_time_window]" class="form-control form-control-sm flight-input return-time-input" placeholder="Misal: 16:00 - 19:00">
                                        </div>
                                    </div>
                                </div>

                                {{-- Form Dinamis: C.2 HOTEL --}}
                                <div class="service-section service-section-hotel d-none">
                                    <h6 class="trc-subsection-title">
                                        <i class="bi bi-building text-muted"></i>
                                        <span>Rincian Kebutuhan Hotel</span>
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label required">Kota / Lokasi Hotel</label>
                                            <input type="text" name="passengers[0][hotel_city]" class="form-control form-control-sm hotel-input hotel-field-req" placeholder="Contoh: Balikpapan" disabled>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label required">Tanggal Check-in</label>
                                            <input type="date" name="passengers[0][hotel_check_in]" class="form-control form-control-sm hotel-input hotel-field-req" value="{{ date('Y-m-d') }}" disabled>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label required">Tanggal Check-out</label>
                                            <input type="date" name="passengers[0][hotel_check_out]" class="form-control form-control-sm hotel-input hotel-field-req" disabled>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label required">Jumlah Kamar</label>
                                            <input type="number" min="1" step="1" name="passengers[0][hotel_rooms]" class="form-control form-control-sm hotel-input hotel-field-req trc-mono" value="1" disabled>
                                        </div>
                                    </div>
                                </div>

                                {{-- Form Dinamis: C.3 KERETA API / BUS / KAPAL LAUT --}}
                                <div class="service-section service-section-ground d-none">
                                    <h6 class="trc-subsection-title">
                                        <i class="bi bi-train-front text-muted"></i>
                                        <span>Rute & Jadwal Transportasi Darat / Laut</span>
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label required">Stasiun/Terminal/Pelabuhan Asal</label>
                                            <input type="text" name="passengers[0][ground_origin]" class="form-control form-control-sm ground-input ground-field-req" placeholder="Contoh: Stasiun Gambir" disabled>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label required">Stasiun/Terminal/Pelabuhan Tujuan</label>
                                            <input type="text" name="passengers[0][ground_destination]" class="form-control form-control-sm ground-input ground-field-req" placeholder="Contoh: Stasiun Bandung" disabled>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label required">Rencana Tiket</label>
                                            <select name="passengers[0][ground_plan]" class="form-select form-select-sm ground-input ground-ticket-plan ground-field-req" disabled>
                                                <option value="pp" selected>PP (Berangkat & Pulang)</option>
                                                <option value="one_way">One Way (Berangkat Saja)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3 ground-departure-date-group">
                                            <label class="form-label required">Tanggal Berangkat</label>
                                            <input type="date" name="passengers[0][ground_departure_date]" class="form-control form-control-sm ground-input ground-field-req" value="{{ date('Y-m-d') }}" disabled>
                                        </div>
                                        <div class="col-md-3 ground-departure-time-group">
                                            <label class="form-label">Waktu Berangkat Pilihan</label>
                                            <input type="text" name="passengers[0][ground_departure_time]" class="form-control form-control-sm ground-input" placeholder="Misal: 08:00 WIB" disabled>
                                        </div>
                                        <div class="col-md-3 ground-return-date-group">
                                            <label class="form-label ground-return-date-label required">Tanggal Kembali</label>
                                            <input type="date" name="passengers[0][ground_return_date]" class="form-control form-control-sm ground-input ground-return-date-input" disabled>
                                        </div>
                                        <div class="col-md-3 ground-return-time-group">
                                            <label class="form-label ground-return-time-label">Waktu Kembali Pilihan</label>
                                            <input type="text" name="passengers[0][ground_return_time]" class="form-control form-control-sm ground-input" placeholder="Misal: 17:00 WIB" disabled>
                                        </div>
                                    </div>
                                </div>

                                {{-- Form Dinamis: C.4 RENTAL MOBIL / LAINNYA --}}
                                <div class="service-section service-section-other d-none">
                                    <h6 class="trc-subsection-title">
                                        <i class="bi bi-car-front text-muted"></i>
                                        <span>Rincian Rental Mobil / Layanan Lainnya</span>
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label required">Lokasi / Rute / Keterangan Layanan</label>
                                            <input type="text" name="passengers[0][other_location]" class="form-control form-control-sm other-input other-field-req" placeholder="Contoh: Rental Avanza Bandara Sepinggan - Site IKN" disabled>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label required">Tanggal Mulai</label>
                                            <input type="date" name="passengers[0][other_start_date]" class="form-control form-control-sm other-input other-field-req" value="{{ date('Y-m-d') }}" disabled>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Tanggal Selesai</label>
                                            <input type="date" name="passengers[0][other_end_date]" class="form-control form-control-sm other-input" disabled>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="trc-card trc-sticky-panel">
                    <div class="trc-card-header">
                        <div class="trc-card-header-text">
                            <h5 class="trc-card-title">Informasi Pengajuan</h5>
                        </div>
                    </div>
                    <div class="trc-card-body">
                        <div class="mb-3">
                            <label class="form-label">Tanggal Pengajuan</label>
                            <input type="date" name="request_date" class="form-control trc-mono" value="{{ date('Y-m-d') }}" readonly>
                        </div>
                        <div class="trc-info-note">
                            <i class="bi bi-info-circle-fill"></i>
                            <span>Setelah disimpan, permintaan ini akan masuk ke <strong class="text-dark">Antrean Travel Terpusat</strong> untuk diproses oleh HR/GA Head Office.</span>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="trc-btn trc-btn-primary w-100">
                                <i class="bi bi-send"></i>
                                <span>Simpan & Kirim Permintaan</span>
                            </button>
                            <a href="{{ route('travel.requests.index') }}" class="trc-btn trc-btn-quiet w-100">
                                <span>Batal</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let nextIndex = 1;
    const addBtn = document.getElementById('addPassengerBtn');
    const container = document.getElementById('passengerList');

    function updateTransportPlan(card) {
        // Flight plan
        const flightPlan = card.querySelector('.ticket-plan-select');
        const flightDepDateGroup = card.querySelector('.departure-date-group');
        const flightDepTimeGroup = card.querySelector('.departure-time-group');
        const flightRetDate = card.querySelector('.return-date-input');
        const flightRetTime = card.querySelector('.return-time-input');
        const flightRetGroup = card.querySelector('.return-date-group');
        const flightRetTimeGroup = card.querySelector('.return-time-group');

        const secFlight = card.querySelector('.service-section-flight');
        const isFlightSectionActive = secFlight && !secFlight.classList.contains('d-none');

        if (flightPlan && flightRetDate && flightRetGroup && flightRetTimeGroup) {
            if (flightPlan.value === 'one_way') {
                // Sembunyikan sepenuhnya Tanggal Kembali dan Waktu Kembali Pilihan
                flightRetGroup.classList.add('d-none');
                flightRetTimeGroup.classList.add('d-none');
                flightRetDate.disabled = true;
                flightRetDate.removeAttribute('required');
                flightRetDate.value = '';
                if (flightRetTime) {
                    flightRetTime.disabled = true;
                    flightRetTime.value = '';
                }
                if (flightDepDateGroup) {
                    flightDepDateGroup.classList.remove('col-md-3');
                    flightDepDateGroup.classList.add('col-md-6');
                }
                if (flightDepTimeGroup) {
                    flightDepTimeGroup.classList.remove('col-md-3');
                    flightDepTimeGroup.classList.add('col-md-6');
                }
            } else {
                // Tampilkan seluruh field keberangkatan dan kedua field kembali
                flightRetGroup.classList.remove('d-none');
                flightRetTimeGroup.classList.remove('d-none');
                if (isFlightSectionActive) {
                    flightRetDate.disabled = false;
                    flightRetDate.setAttribute('required', 'required');
                    if (flightRetTime) flightRetTime.disabled = false;
                }
                if (flightDepDateGroup) {
                    flightDepDateGroup.classList.remove('col-md-6');
                    flightDepDateGroup.classList.add('col-md-3');
                }
                if (flightDepTimeGroup) {
                    flightDepTimeGroup.classList.remove('col-md-6');
                    flightDepTimeGroup.classList.add('col-md-3');
                }
            }
        }

        // Ground plan (Kereta / Bus / Kapal Laut)
        const groundPlan = card.querySelector('.ground-ticket-plan');
        const groundDepDateGroup = card.querySelector('.ground-departure-date-group');
        const groundDepTimeGroup = card.querySelector('.ground-departure-time-group');
        const groundRetDate = card.querySelector('.ground-return-date-input');
        const groundRetTime = card.querySelector('.ground-return-time-input');
        const groundRetGroup = card.querySelector('.ground-return-date-group');
        const groundRetTimeGroup = card.querySelector('.ground-return-time-group');

        const secGround = card.querySelector('.service-section-ground');
        const isGroundSectionActive = secGround && !secGround.classList.contains('d-none');

        if (groundPlan && groundRetDate && groundRetGroup) {
            if (groundPlan.value === 'one_way') {
                groundRetGroup.classList.add('d-none');
                if (groundRetTimeGroup) groundRetTimeGroup.classList.add('d-none');
                groundRetDate.disabled = true;
                groundRetDate.removeAttribute('required');
                groundRetDate.value = '';
                if (groundRetTime) {
                    groundRetTime.disabled = true;
                    groundRetTime.value = '';
                }
                if (groundDepDateGroup) {
                    groundDepDateGroup.classList.remove('col-md-3');
                    groundDepDateGroup.classList.add('col-md-6');
                }
                if (groundDepTimeGroup) {
                    groundDepTimeGroup.classList.remove('col-md-3');
                    groundDepTimeGroup.classList.add('col-md-6');
                }
            } else {
                groundRetGroup.classList.remove('d-none');
                if (groundRetTimeGroup) groundRetTimeGroup.classList.remove('d-none');
                if (isGroundSectionActive) {
                    groundRetDate.disabled = false;
                    groundRetDate.setAttribute('required', 'required');
                    if (groundRetTime) groundRetTime.disabled = false;
                }
                if (groundDepDateGroup) {
                    groundDepDateGroup.classList.remove('col-md-6');
                    groundDepDateGroup.classList.add('col-md-3');
                }
                if (groundDepTimeGroup) {
                    groundDepTimeGroup.classList.remove('col-md-6');
                    groundDepTimeGroup.classList.add('col-md-3');
                }
            }
        }
    }

    function updateRowService(card) {
        const serviceSelect = card.querySelector('.service-type-select');
        if (!serviceSelect) return;

        const val = serviceSelect.value;
        const badge = card.querySelector('.service-badge');

        // Update badge
        const badgeMap = {
            'flight': { label: 'Pesawat (Flight)', cls: 'trc-tag-blue' },
            'hotel': { label: 'Hotel / Penginapan', cls: 'trc-tag-green' },
            'train': { label: 'Kereta Api', cls: 'trc-tag-sky' },
            'bus': { label: 'Bus Travel', cls: 'trc-tag-amber' },
            'car_rental': { label: 'Rental Mobil', cls: 'trc-tag-slate' },
            'ferry': { label: 'Kapal Laut', cls: 'trc-tag-sky' },
            'other': { label: 'Layanan Lainnya', cls: 'trc-tag-slate' }
        };

        const bInfo = badgeMap[val] || badgeMap['flight'];
        if (badge) {
            badge.className = `trc-tag ${bInfo.cls} service-badge`;
            badge.innerHTML = `<span class="trc-dot"></span>${bInfo.label}`;
        }

        const secFlight = card.querySelector('.service-section-flight');
        const secHotel = card.querySelector('.service-section-hotel');
        const secGround = card.querySelector('.service-section-ground');
        const secOther = card.querySelector('.service-section-other');

        // Hide and disable all sections first
        [
            { el: secFlight, reqCls: '.flight-field-req' },
            { el: secHotel, reqCls: '.hotel-field-req' },
            { el: secGround, reqCls: '.ground-field-req' },
            { el: secOther, reqCls: '.other-field-req' }
        ].forEach(item => {
            if (item.el) {
                item.el.classList.add('d-none');
                item.el.querySelectorAll('input, select').forEach(input => {
                    input.disabled = true;
                    input.removeAttribute('required');
                });
            }
        });

        // Activate matching section
        let activeSec = secFlight;
        let activeReqCls = '.flight-field-req';

        if (val === 'hotel') {
            activeSec = secHotel;
            activeReqCls = '.hotel-field-req';
        } else if (['train', 'bus', 'ferry'].includes(val)) {
            activeSec = secGround;
            activeReqCls = '.ground-field-req';
        } else if (['car_rental', 'other'].includes(val)) {
            activeSec = secOther;
            activeReqCls = '.other-field-req';
        }

        if (activeSec) {
            activeSec.classList.remove('d-none');
            activeSec.querySelectorAll('input, select').forEach(input => {
                input.disabled = false;
                if (input.matches(activeReqCls)) {
                    input.setAttribute('required', 'required');
                }
            });
        }

        updateTransportPlan(card);
    }

    function attachCardListeners(card) {
        const svcSelect = card.querySelector('.service-type-select');
        if (svcSelect) {
            svcSelect.addEventListener('change', function () {
                updateRowService(card);
            });
        }

        const planSelect = card.querySelector('.ticket-plan-select');
        if (planSelect) {
            planSelect.addEventListener('change', function () {
                updateTransportPlan(card);
            });
        }

        const groundPlan = card.querySelector('.ground-ticket-plan');
        if (groundPlan) {
            groundPlan.addEventListener('change', function () {
                updateTransportPlan(card);
            });
        }

        updateRowService(card);
    }

    function reindexPassengers() {
        const items = container.querySelectorAll('.passenger-item');
        items.forEach((item, idx) => {
            item.setAttribute('data-index', idx);
            item.querySelector('.passenger-title').innerText = `Peserta #${idx + 1}`;
            const removeBtn = item.querySelector('.remove-passenger-btn');
            if (items.length === 1) {
                removeBtn.classList.add('d-none');
            } else {
                removeBtn.classList.remove('d-none');
            }

            item.querySelectorAll('input, select, textarea').forEach(input => {
                if (input.name) {
                    input.name = input.name.replace(/passengers\[\d+\]/, `passengers[${idx}]`);
                }
            });
        });
    }

    // Attach listeners to initial row #0
    const firstCard = container.querySelector('.passenger-item');
    if (firstCard) {
        attachCardListeners(firstCard);
    }

    // Add new participant row
    addBtn.addEventListener('click', function () {
        const items = container.querySelectorAll('.passenger-item');
        const first = items[0];
        if (!first) return;

        const clone = first.cloneNode(true);
        const idx = nextIndex++;
        clone.setAttribute('data-index', idx);
        clone.querySelector('.passenger-title').innerText = `Peserta #${idx + 1}`;
        clone.querySelector('.remove-passenger-btn').classList.remove('d-none');

        // Reset inputs in cloned card
        clone.querySelectorAll('input').forEach(input => {
            if (input.type === 'date' && !input.classList.contains('pax-dob-input')) {
                input.value = "{{ date('Y-m-d') }}";
            } else if (input.type === 'number') {
                input.value = '1';
            } else {
                input.value = '';
            }
        });

        clone.querySelectorAll('select').forEach(sel => {
            if (sel.classList.contains('service-type-select')) {
                sel.value = 'flight';
            } else if (sel.classList.contains('pax-id-type-select')) {
                sel.value = 'ktp';
            } else if (sel.classList.contains('ticket-plan-select') || sel.classList.contains('ground-ticket-plan')) {
                sel.value = 'pp';
            } else {
                sel.selectedIndex = 0;
            }
        });

        container.appendChild(clone);
        reindexPassengers();
        attachCardListeners(clone);
    });

    // Remove participant row
    container.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.remove-passenger-btn');
        if (removeBtn) {
            const item = removeBtn.closest('.passenger-item');
            if (container.querySelectorAll('.passenger-item').length > 1) {
                item.remove();
                reindexPassengers();
            } else {
                alert('Minimal satu peserta & layanan wajib didaftarkan.');
            }
        }
    });
});
</script>
@endsection
