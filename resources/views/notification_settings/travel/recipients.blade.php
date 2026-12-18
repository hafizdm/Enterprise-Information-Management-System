@extends('layouts.app')

@section('title', 'Email Recipient - Travel Notification Setting - EIMS')

@section('content')
@php
    $activeFreq = old('frequency_type', $schedule?->frequency_type ?? 'weekly');
    $activeMonthlyType = old('monthly_type', $schedule?->monthly_type ?? 'day_of_month');
    $activeTime = old('time_of_day', $schedule ? substr((string) $schedule->time_of_day, 0, 5) : '08:00');
    $activeAnchorDate = old(
        'anchor_date',
        $schedule?->anchor_date ? $schedule->anchor_date->format('Y-m-d') : ''
    );
    $scheduleActiveChecked = old('is_active') !== null
        ? (bool) old('is_active')
        : (bool) ($schedule?->is_active ?? true);
    $sendWhenEmptyChecked = old('send_when_empty') !== null
        ? (bool) old('send_when_empty')
        : (bool) ($schedule?->send_when_empty ?? false);

    $toActiveCount = count($resolved['to'] ?? []);
    $ccActiveCount = count($resolved['cc'] ?? []);
    $tzDisplay = $scheduleTimezone === 'Asia/Jakarta' ? 'Asia/Jakarta (WIB)' : $scheduleTimezone;
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item text-muted">Notification Setting</li>
                <li class="breadcrumb-item text-muted">Travel Management</li>
                <li class="breadcrumb-item active fw-semibold text-primary" aria-current="page">Email Recipient</li>
            </ol>
        </nav>
        <h4 class="mb-1 fw-bold">Email Recipient — Vendor Outstanding Report</h4>
        <p class="text-muted mb-0 small">
            Kelola penerima email dinamis (TO &amp; CC) serta jadwal pengiriman berkala untuk laporan <strong>Vendor Outstanding Report</strong> pada modul Travel Management.
        </p>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="{{ route('notification-settings.travel.delivery-logs.index') }}"
           class="btn btn-outline-secondary shadow-sm"
           id="btnOpenDeliveryLogs">
            <i class="bi bi-journal-check me-1"></i>
            Delivery Log
        </a>
        @if($canManage)
            <button type="button"
                    class="btn btn-primary shadow-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#createRecipientModal"
                    id="btnOpenAddRecipientModal">
                <i class="bi bi-person-plus me-1"></i>
                Tambah Penerima
            </button>
        @endif
    </div>
</div>

{{-- Sub-navigation Tabs --}}
<ul class="nav nav-pills gap-2 mb-4">
    <li class="nav-item">
        <a class="nav-link active" aria-current="page" href="{{ route('notification-settings.travel.recipients.index') }}">
            <i class="bi bi-envelope-check me-1"></i>Email Recipient &amp; Schedule
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link bg-white border text-dark" href="{{ route('notification-settings.travel.delivery-logs.index') }}">
            <i class="bi bi-journal-check me-1"></i>Delivery Log
        </a>
    </li>
</ul>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill me-1"></i>
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-octagon-fill me-1"></i>
            Terdapat kesalahan pada data yang dimasukkan:
        </div>
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Summary Status Cards --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100 border-start border-4 {{ $resolved['is_deliverable'] ? 'border-success' : 'border-warning' }}">
            <div class="card-body">
                <div class="text-uppercase text-muted small fw-semibold mb-1">Status Kesiapan Penerima</div>
                @if($resolved['is_deliverable'])
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-success-subtle text-success px-2 py-1">
                            <i class="bi bi-check-circle-fill me-1"></i> Siap Digunakan
                        </span>
                    </div>
                    <p class="text-muted small mb-0">
                        Tersedia minimal 1 penerima utama (TO) aktif untuk menerima laporan PDF.
                    </p>
                @else
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-warning-subtle text-warning-emphasis px-2 py-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Belum Siap
                        </span>
                    </div>
                    <p class="text-muted small mb-0">
                        {{ $resolved['failure_reason'] ?? 'Tambahkan minimal 1 penerima TO berstatus aktif.' }}
                    </p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-uppercase text-muted small fw-semibold mb-2">Ringkasan Penerima Aktif</div>
                <div class="d-flex align-items-center gap-4">
                    <div>
                        <span class="fs-4 fw-bold text-primary">{{ $toActiveCount }}</span>
                        <span class="badge bg-primary-subtle text-primary ms-1">TO Aktif</span>
                    </div>
                    <div class="vr"></div>
                    <div>
                        <span class="fs-4 fw-bold text-secondary">{{ $ccActiveCount }}</span>
                        <span class="badge bg-secondary-subtle text-secondary ms-1">CC Aktif</span>
                    </div>
                </div>
                <div class="text-muted small mt-2">
                    Total terdaftar: {{ $recipients->count() }} alamat email
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100 border-start border-4 {{ ($schedule && $schedule->is_active) ? 'border-primary' : 'border-secondary' }}">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="text-uppercase text-muted small fw-semibold">Jadwal Berikutnya (Next Run)</span>
                    @if(!$schedule)
                        <span class="badge bg-light text-muted border">Belum Diatur</span>
                    @elseif($schedule->is_active)
                        <span class="badge bg-primary-subtle text-primary">Jadwal Aktif</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary">Jadwal Nonaktif</span>
                    @endif
                </div>

                @if($schedule && $schedule->is_active && $nextRunLocal)
                    <div class="fw-bold text-dark fs-6 mb-1" id="nextRunDisplayValue">
                        <i class="bi bi-calendar-event text-primary me-1"></i>
                        {{ $nextRunLocal->format('d/m/Y H:i') }}
                        <span class="small fw-normal text-muted">({{ $tzDisplay }})</span>
                    </div>
                    <div class="text-muted small">{{ $scheduleSummary }}</div>
                @elseif($schedule && !$schedule->is_active)
                    <div class="text-muted small mt-1" id="nextRunDisplayValue">
                        Pengiriman terjadwal sedang dinonaktifkan.
                    </div>
                    @if($scheduleSummary)
                        <div class="text-muted small fst-italic">Konfigurasi tersimpan: {{ $scheduleSummary }}</div>
                    @endif
                @else
                    <div class="text-muted small mt-1" id="nextRunDisplayValue">
                        Belum ada jadwal pengiriman otomatis yang disimpan.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Section 1: Recipient Management Table --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0 fw-semibold">
                <i class="bi bi-envelope-at text-primary me-2"></i>
                Daftar Penerima Email (TO &amp; CC)
            </h5>
            <small class="text-muted">Mendukung alamat email karyawan internal, email eksternal, maupun shared mailbox departemen.</small>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 90px;">Tipe</th>
                        <th>Nama Penerima</th>
                        <th>Alamat Email</th>
                        <th style="width: 120px;">Status</th>
                        <th style="width: 220px;">Informasi Audit</th>
                        @if($canManage)
                            <th class="text-end pe-3" style="width: 190px;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($recipients as $rec)
                        <tr>
                            <td class="ps-3">
                                @if($rec->recipient_type === 'to')
                                    <span class="badge bg-primary px-2 py-1">TO</span>
                                @else
                                    <span class="badge bg-info text-dark px-2 py-1">CC</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $rec->name }}</div>
                                @if($rec->employee)
                                    <span class="badge bg-light text-secondary border small">
                                        <i class="bi bi-person-badge me-1"></i>Karyawan: {{ $rec->employee->nik }}
                                    </span>
                                @endif
                                @if($rec->notes)
                                    <div class="text-muted small mt-1">{{ $rec->notes }}</div>
                                @endif
                            </td>
                            <td>
                                <code class="text-dark bg-light px-2 py-1 rounded border">{{ $rec->email }}</code>
                            </td>
                            <td>
                                @if($rec->is_active)
                                    <span class="badge bg-success-subtle text-success px-2 py-1">
                                        <i class="bi bi-check-circle-fill me-1"></i>Aktif
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                        <i class="bi bi-slash-circle me-1"></i>Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="small text-muted">
                                @if($rec->updater)
                                    <div>Oleh: <strong>{{ $rec->updater->username }}</strong></div>
                                @elseif($rec->creator)
                                    <div>Oleh: <strong>{{ $rec->creator->username }}</strong></div>
                                @endif
                                @if($rec->updated_at)
                                    <div>{{ $rec->updated_at->copy()->setTimezone($scheduleTimezone)->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            @if($canManage)
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editRecipientModal-{{ $rec->id }}"
                                                title="Ubah Penerima">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </button>

                                        <form method="POST"
                                              action="{{ route('notification-settings.travel.recipients.toggle', $rec) }}"
                                              class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-sm {{ $rec->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                                    title="{{ $rec->is_active ? 'Nonaktifkan Penerima' : 'Aktifkan Penerima' }}">
                                                @if($rec->is_active)
                                                    <i class="bi bi-pause-circle"></i> Nonaktifkan
                                                @else
                                                    <i class="bi bi-check-circle"></i> Aktifkan
                                                @endif
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Belum ada alamat email penerima yang dikonfigurasi untuk <strong>Vendor Outstanding Report</strong>.
                                @if($canManage)
                                    <div class="mt-2">
                                        <button type="button"
                                                class="btn btn-sm btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#createRecipientModal">
                                            <i class="bi bi-plus-lg me-1"></i> Tambah Penerima Pertama
                                        </button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Section 2: Dynamic Schedule Configuration --}}
<div class="card border-0 shadow-sm mb-4" id="scheduleConfigSection">
    <div class="card-header bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <h5 class="mb-0 fw-semibold">
                <i class="bi bi-clock-history text-primary me-2"></i>
                Pengaturan Jadwal Pengiriman Otomatis (Dynamic Schedule)
            </h5>
            <small class="text-muted">Atur frekuensi pengiriman otomatis tanpa perubahan kode. Zona waktu jadwal: <strong>{{ $tzDisplay }}</strong>.</small>
        </div>

        @if($canManage && $schedule)
            <form method="POST" action="{{ route('notification-settings.travel.schedule.toggle') }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="btn btn-sm {{ $schedule->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                    @if($schedule->is_active)
                        <i class="bi bi-toggle-on me-1"></i> Nonaktifkan Jadwal
                    @else
                        <i class="bi bi-toggle-off me-1"></i> Aktifkan Jadwal
                    @endif
                </button>
            </form>
        @endif
    </div>

    <div class="card-body">
        <div class="alert alert-light border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
            <div>
                <div class="small text-muted">Informasi Eksekusi Terjadwal</div>
                @if($schedule && $schedule->is_active && $nextRunLocal)
                    <div class="fw-semibold text-dark">
                        Jadwal Pengiriman Berikutnya:
                        <span class="text-primary">{{ $nextRunLocal->format('Y-m-d H:i:s') }}</span>
                        <span class="badge bg-light text-dark border ms-1">{{ $tzDisplay }}</span>
                    </div>
                    <div class="small text-muted">{{ $scheduleSummary }}</div>
                @elseif($schedule && !$schedule->is_active)
                    <div class="fw-semibold text-secondary">Status Jadwal: Nonaktif (Tidak ada Next Run aktif)</div>
                    @if($scheduleSummary)
                        <div class="small text-muted">Aturan terakhir: {{ $scheduleSummary }}</div>
                    @endif
                @else
                    <div class="fw-semibold text-secondary">Jadwal belum dikonfigurasi.</div>
                @endif
            </div>

            @if($lastRunLocal)
                <div class="text-md-end small text-muted">
                    <div>Eksekusi Terakhir:</div>
                    <div class="fw-semibold">{{ $lastRunLocal->format('d/m/Y H:i:s') }} ({{ $tzDisplay }})</div>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('notification-settings.travel.schedule.update') }}" id="scheduleConfigForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="_from_schedule_form" value="1">
            <input type="hidden" name="timezone" value="{{ $scheduleTimezone }}">

            <fieldset {{ !$canManage ? 'disabled' : '' }}>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="frequency_type" class="form-label fw-semibold">Frekuensi Pengiriman <span class="text-danger">*</span></label>
                        <select name="frequency_type" id="frequency_type" class="form-select" required>
                            <option value="weekly" {{ $activeFreq === 'weekly' ? 'selected' : '' }}>Mingguan (Weekly)</option>
                            <option value="biweekly" {{ $activeFreq === 'biweekly' ? 'selected' : '' }}>Dua Mingguan / 14 Hari (Biweekly)</option>
                            <option value="monthly" {{ $activeFreq === 'monthly' ? 'selected' : '' }}>Bulanan (Monthly)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="time_of_day" class="form-label fw-semibold">Jam Pengiriman <span class="text-danger">*</span></label>
                        <input type="time"
                               name="time_of_day"
                               id="time_of_day"
                               class="form-control"
                               value="{{ $activeTime }}"
                               required>
                        <div class="form-text">Format 24 jam sesuai zona waktu {{ $tzDisplay }}.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Zona Waktu Jadwal</label>
                        <input type="text" class="form-control bg-light" value="{{ $tzDisplay }}" readonly>
                    </div>

                    {{-- Weekly Options --}}
                    <div class="col-md-6 schedule-freq-group {{ $activeFreq !== 'weekly' ? 'd-none' : '' }}" id="groupWeekly">
                        <label for="day_of_week" class="form-label fw-semibold">Hari Pengiriman (Mingguan) <span class="text-danger">*</span></label>
                        <select name="day_of_week" id="day_of_week" class="form-select">
                            @foreach($dayOfWeekOptions as $isoDay => $dayLabel)
                                <option value="{{ $isoDay }}" {{ (int) old('day_of_week', $schedule?->day_of_week ?? 1) === $isoDay ? 'selected' : '' }}>
                                    {{ $dayLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Biweekly Options --}}
                    <div class="col-md-6 schedule-freq-group {{ $activeFreq !== 'biweekly' ? 'd-none' : '' }}" id="groupBiweekly">
                        <label for="anchor_date" class="form-label fw-semibold">Tanggal Acuan / Anchor Date (Dua Mingguan) <span class="text-danger">*</span></label>
                        <input type="date"
                               name="anchor_date"
                               id="anchor_date"
                               class="form-control"
                               value="{{ $activeAnchorDate }}">
                        <div class="form-text">Siklus 14 hari dihitung secara konsisten dari tanggal acuan ini.</div>
                    </div>

                    {{-- Monthly Options --}}
                    <div class="col-12 schedule-freq-group {{ $activeFreq !== 'monthly' ? 'd-none' : '' }}" id="groupMonthly">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="monthly_type" class="form-label fw-semibold">Mode Jadwal Bulanan <span class="text-danger">*</span></label>
                                <select name="monthly_type" id="monthly_type" class="form-select">
                                    <option value="day_of_month" {{ $activeMonthlyType === 'day_of_month' ? 'selected' : '' }}>
                                        Tanggal Tertentu (1–31)
                                    </option>
                                    <option value="day_pattern" {{ $activeMonthlyType === 'day_pattern' ? 'selected' : '' }}>
                                        Pola Urutan Hari (Ordinal Weekday)
                                    </option>
                                </select>
                            </div>

                            <div class="col-md-4 {{ $activeMonthlyType !== 'day_of_month' ? 'd-none' : '' }}" id="subGroupDayOfMonth">
                                <label for="day_of_month" class="form-label fw-semibold">Tanggal Kalender (1–31) <span class="text-danger">*</span></label>
                                <select name="day_of_month" id="day_of_month" class="form-select">
                                    @for($d = 1; $d <= 31; $d++)
                                        <option value="{{ $d }}" {{ (int) old('day_of_month', $schedule?->day_of_month ?? 1) === $d ? 'selected' : '' }}>
                                            Tanggal {{ $d }}
                                        </option>
                                    @endfor
                                </select>
                                <div class="form-text">Otomatis menyesuaikan akhir bulan untuk bulan dengan 28/29/30 hari.</div>
                            </div>

                            <div class="col-md-4 {{ $activeMonthlyType !== 'day_pattern' ? 'd-none' : '' }}" id="subGroupMonthlyOrdinal">
                                <label for="monthly_week_ordinal" class="form-label fw-semibold">Urutan Minggu <span class="text-danger">*</span></label>
                                <select name="monthly_week_ordinal" id="monthly_week_ordinal" class="form-select">
                                    @foreach($ordinalOptions as $ordKey => $ordLabel)
                                        <option value="{{ $ordKey }}" {{ old('monthly_week_ordinal', $schedule?->monthly_week_ordinal ?? 'first') === $ordKey ? 'selected' : '' }}>
                                            {{ $ordLabel }} ({{ ucfirst($ordKey) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4 {{ $activeMonthlyType !== 'day_pattern' ? 'd-none' : '' }}" id="subGroupMonthlyWeekday">
                                <label for="monthly_day_of_week" class="form-label fw-semibold">Hari dalam Bulan <span class="text-danger">*</span></label>
                                <select name="monthly_day_of_week" id="monthly_day_of_week" class="form-select">
                                    @foreach($dayOfWeekOptions as $isoDay => $dayLabel)
                                        <option value="{{ $isoDay }}" {{ (int) old('monthly_day_of_week', $schedule?->monthly_day_of_week ?? 1) === $isoDay ? 'selected' : '' }}>
                                            {{ $dayLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 pt-2">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input"
                                   type="checkbox"
                                   role="switch"
                                   id="schedule_is_active"
                                   name="is_active"
                                   value="1"
                                   {{ $scheduleActiveChecked ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="schedule_is_active">
                                Aktifkan Jadwal Pengiriman Otomatis
                            </label>
                        </div>

                        <div class="form-check form-switch">
                            <input type="hidden" name="send_when_empty" value="0">
                            <input class="form-check-input"
                                   type="checkbox"
                                   role="switch"
                                   id="schedule_send_when_empty"
                                   name="send_when_empty"
                                   value="1"
                                   {{ $sendWhenEmptyChecked ? 'checked' : '' }}>
                            <label class="form-check-label text-muted" for="schedule_send_when_empty">
                                Tetap kirim laporan meskipun tidak ada tagihan RFP Unpaid (nilai Outstanding Rp 0)
                            </label>
                        </div>
                    </div>
                </div>

                @if($canManage)
                    <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Simpan Pengaturan Jadwal
                        </button>
                    </div>
                @endif
            </fieldset>
        </form>
    </div>
</div>

@if($canManage)
    {{-- Create Recipient Modal --}}
    <div class="modal fade" id="createRecipientModal" tabindex="-1" aria-labelledby="createRecipientModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('notification-settings.travel.recipients.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="_form_context" value="create_recipient">

                <div class="modal-header">
                    <h5 class="modal-title fw-semibold" id="createRecipientModalLabel">
                        <i class="bi bi-person-plus text-primary me-1"></i> Tambah Penerima Email
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="quickEmployeePicker" class="form-label small text-muted">
                            Isi Cepat dari Data Karyawan Internal (Opsional)
                        </label>
                        <select id="quickEmployeePicker" name="employee_id" class="form-select form-select-sm">
                            <option value="">-- Ketik Manual (Internal / Eksternal / Shared Mailbox) --</option>
                            @foreach($internalEmployees as $emp)
                                <option value="{{ $emp->id }}"
                                        data-name="{{ $emp->full_name }}"
                                        data-email="{{ strtolower(trim($emp->email)) }}">
                                    {{ $emp->full_name }} ({{ $emp->nik }}) — {{ strtolower(trim($emp->email)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="create_recipient_type" class="form-label fw-semibold">Tipe Penerima <span class="text-danger">*</span></label>
                        <select name="recipient_type" id="create_recipient_type" class="form-select" required>
                            <option value="to" {{ old('_form_context') === 'create_recipient' && old('recipient_type') === 'cc' ? '' : 'selected' }}>
                                TO — Penerima Utama (Internal Finance / Tujuan Utama)
                            </option>
                            <option value="cc" {{ old('_form_context') === 'create_recipient' && old('recipient_type') === 'cc' ? 'selected' : '' }}>
                                CC — Penerima Tembusan (GA HO / Salinan)
                            </option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="create_name" class="form-label fw-semibold">Nama Penerima / Mailbox <span class="text-danger">*</span></label>
                        <input type="text"
                               name="name"
                               id="create_name"
                               class="form-control"
                               maxlength="255"
                               placeholder="Contoh: Finance HO / Dewi Finance"
                               value="{{ old('_form_context') === 'create_recipient' ? old('name') : '' }}"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="create_email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email"
                               name="email"
                               id="create_email"
                               class="form-control"
                               maxlength="255"
                               placeholder="Contoh: finance@rapidinfrastruktur.com"
                               value="{{ old('_form_context') === 'create_recipient' ? old('email') : '' }}"
                               required>
                        <div class="form-text">Mendukung email internal, eksternal, maupun shared mailbox.</div>
                    </div>

                    <div class="mb-3">
                        <label for="create_notes" class="form-label fw-semibold">Catatan (Opsional)</label>
                        <input type="text"
                               name="notes"
                               id="create_notes"
                               class="form-control"
                               maxlength="255"
                               placeholder="Keterangan jabatan atau unit"
                               value="{{ old('_form_context') === 'create_recipient' ? old('notes') : '' }}">
                    </div>

                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="create_is_active"
                               name="is_active"
                               value="1"
                               checked>
                        <label class="form-check-label" for="create_is_active">Langsung aktifkan penerima ini</label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Penerima</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Modals per Recipient --}}
    @foreach($recipients as $rec)
        <div class="modal fade" id="editRecipientModal-{{ $rec->id }}" tabindex="-1" aria-labelledby="editRecipientModalLabel-{{ $rec->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('notification-settings.travel.recipients.update', $rec) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form_context" value="edit_recipient_{{ $rec->id }}">

                    <div class="modal-header">
                        <h5 class="modal-title fw-semibold" id="editRecipientModalLabel-{{ $rec->id }}">
                            <i class="bi bi-pencil-square text-primary me-1"></i> Ubah Penerima Email
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tipe Penerima <span class="text-danger">*</span></label>
                            <select name="recipient_type" class="form-select" required>
                                <option value="to" {{ $rec->recipient_type === 'to' ? 'selected' : '' }}>TO — Penerima Utama</option>
                                <option value="cc" {{ $rec->recipient_type === 'cc' ? 'selected' : '' }}>CC — Penerima Tembusan</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Penerima / Mailbox <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="name"
                                   class="form-control"
                                   maxlength="255"
                                   value="{{ $rec->name }}"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                            <input type="email"
                                   name="email"
                                   class="form-control"
                                   maxlength="255"
                                   value="{{ $rec->email }}"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Catatan (Opsional)</label>
                            <input type="text"
                                   name="notes"
                                   class="form-control"
                                   maxlength="255"
                                   value="{{ $rec->notes }}">
                        </div>

                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input"
                                   type="checkbox"
                                   role="switch"
                                   id="edit_is_active_{{ $rec->id }}"
                                   name="is_active"
                                   value="1"
                                   {{ $rec->is_active ? 'checked' : '' }}>
                            <label class="form-check-label" for="edit_is_active_{{ $rec->id }}">Status Aktif</label>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const freqSelect = document.getElementById('frequency_type');
    const monthlyTypeSelect = document.getElementById('monthly_type');
    const groupWeekly = document.getElementById('groupWeekly');
    const groupBiweekly = document.getElementById('groupBiweekly');
    const groupMonthly = document.getElementById('groupMonthly');
    const subDayOfMonth = document.getElementById('subGroupDayOfMonth');
    const subMonthlyOrdinal = document.getElementById('subGroupMonthlyOrdinal');
    const subMonthlyWeekday = document.getElementById('subGroupMonthlyWeekday');

    function syncScheduleFields() {
        if (!freqSelect) return;
        const freq = freqSelect.value;

        groupWeekly?.classList.toggle('d-none', freq !== 'weekly');
        groupBiweekly?.classList.toggle('d-none', freq !== 'biweekly');
        groupMonthly?.classList.toggle('d-none', freq !== 'monthly');

        if (monthlyTypeSelect) {
            const mType = monthlyTypeSelect.value;
            subDayOfMonth?.classList.toggle('d-none', mType !== 'day_of_month');
            subMonthlyOrdinal?.classList.toggle('d-none', mType !== 'day_pattern');
            subMonthlyWeekday?.classList.toggle('d-none', mType !== 'day_pattern');
        }
    }

    freqSelect?.addEventListener('change', syncScheduleFields);
    monthlyTypeSelect?.addEventListener('change', syncScheduleFields);
    syncScheduleFields();

    // Quick-fill employee helper on Add Recipient modal
    const empPicker = document.getElementById('quickEmployeePicker');
    const createName = document.getElementById('create_name');
    const createEmail = document.getElementById('create_email');

    empPicker?.addEventListener('change', function () {
        const selected = empPicker.options[empPicker.selectedIndex];
        if (!selected || !selected.value) return;
        const empName = selected.getAttribute('data-name') || '';
        const empEmail = selected.getAttribute('data-email') || '';
        if (createName && empName) createName.value = empName;
        if (createEmail && empEmail) createEmail.value = empEmail;
    });

    createEmail?.addEventListener('input', function () {
        if (!empPicker || !empPicker.value) return;
        const selected = empPicker.options[empPicker.selectedIndex];
        const empEmail = (selected?.getAttribute('data-email') || '').toLowerCase();
        if (createEmail.value.trim().toLowerCase() !== empEmail) {
            empPicker.value = '';
        }
    });
});
</script>
@endsection
