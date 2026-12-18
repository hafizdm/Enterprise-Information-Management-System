@php
    $summary = $hrdData['summary'] ?? [];
    $divisionChart = $hrdData['division_chart'] ?? ['labels' => [], 'counts' => []];
    $pendingActions = $hrdData['pending_actions'] ?? collect();
    $recentActivities = $hrdData['recent_activities'] ?? collect();
    $recentEmployees = $hrdData['recent_employees'] ?? collect();
@endphp

<div id="hrd-dashboard-section" class="admin-dashboard-shell hrd-dashboard-shell">
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>HR Management</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Dashboard</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <h1 class="ed-page-title">HRD Dashboard</h1>
            <p class="ed-page-subtitle">Ringkasan data karyawan, pengajuan cuti, perjalanan dinas (SPD), dan antrean travel.</p>
        </div>

        <div class="ed-header-actions">
            <a href="{{ route('leave-monitoring.index') }}" class="ed-btn ed-btn-quiet">
                <i class="bi bi-calendar-check"></i>
                <span>Leave Monitoring</span>
            </a>
            <a href="{{ route('travel.requests.index') }}" class="ed-btn ed-btn-quiet">
                <i class="bi bi-airplane"></i>
                <span>Antrean Travel</span>
            </a>
            <a href="{{ route('employees.index') }}" class="ed-btn ed-btn-primary">
                <i class="bi bi-people"></i>
                <span>Employee Directory</span>
            </a>
        </div>
    </div>

    {{-- Row 1: 4 Proportional KPI Cards (100% Real Database Data) --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ed-kpi-card">
                <div class="ed-kpi-head">
                    <span class="ed-kpi-label">Total Employees</span>
                    <span class="ed-kpi-icon"><i class="bi bi-people"></i></span>
                </div>
                <div class="ed-kpi-value ed-mono">{{ number_format($summary['total_employees'] ?? 0) }}</div>
                <div class="ed-kpi-meta">
                    <span class="ed-mono">{{ number_format($summary['permanent_employees'] ?? 0) }}</span> Permanent ·
                    <span class="ed-mono">{{ number_format($summary['linked_active_accounts'] ?? 0) }}</span> Akun Aktif
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ed-kpi-card">
                <div class="ed-kpi-head">
                    <span class="ed-kpi-label">Leave Requests</span>
                    <span class="ed-kpi-icon"><i class="bi bi-calendar-check"></i></span>
                </div>
                <div class="ed-kpi-value ed-mono">{{ number_format($summary['total_leave_requests'] ?? 0) }}</div>
                <div class="ed-kpi-meta">
                    <span class="ed-mono">{{ number_format($summary['leave_pending'] ?? 0) }}</span> Pending ·
                    <span class="ed-mono">{{ number_format($summary['leave_approved'] ?? 0) }}</span> Disetujui ·
                    <span class="ed-mono">{{ number_format($summary['leave_rejected'] ?? 0) }}</span> Ditolak
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ed-kpi-card">
                <div class="ed-kpi-head">
                    <span class="ed-kpi-label">Antrean Travel</span>
                    <span class="ed-kpi-icon"><i class="bi bi-airplane"></i></span>
                </div>
                <div class="ed-kpi-value ed-mono">{{ number_format($summary['travel_queue_pending'] ?? 0) }}</div>
                <div class="ed-kpi-meta">
                    Perlu proses ·
                    <span class="ed-mono">{{ number_format($summary['travel_booked'] ?? 0) }}</span> Booked ·
                    <span class="ed-mono">{{ number_format($summary['travel_ticket_issued'] ?? 0) }}</span> Ticket Issued
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ed-kpi-card">
                <div class="ed-kpi-head">
                    <span class="ed-kpi-label">SPD &amp; Laporan</span>
                    <span class="ed-kpi-icon"><i class="bi bi-file-earmark-text"></i></span>
                </div>
                <div class="ed-kpi-value ed-mono">{{ number_format($summary['total_spds'] ?? 0) }}</div>
                <div class="ed-kpi-meta">
                    <span class="ed-mono">{{ number_format($summary['spd_approved'] ?? 0) }}</span> SPD Disetujui ·
                    <span class="ed-mono">{{ number_format($summary['spd_reports_approved'] ?? 0) }}</span> Laporan Selesai
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: Employee Distribution & Operational Status Summary --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-7">
            <div class="ed-card h-100">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Distribusi Karyawan per Divisi</h2>
                        <p class="ed-card-subtitle">Jumlah karyawan aktif berdasarkan struktur divisi saat ini.</p>
                    </div>
                    <span class="ed-meta-chip ed-mono">
                        {{ number_format($summary['total_divisions'] ?? 0) }} divisi
                    </span>
                </div>
                <div class="ed-card-body">
                    @if(count($divisionChart['labels'] ?? []) > 0)
                        <div class="ed-chart-box">
                            <canvas id="hrdDivisionChart"></canvas>
                        </div>
                    @else
                        <div class="ed-empty-inline">Belum ada data divisi karyawan.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="ed-card h-100">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Ringkasan Status Operasional</h2>
                        <p class="ed-card-subtitle">Status proses Leave, SPD, dan Travel Booking.</p>
                    </div>
                </div>
                <div class="ed-card-body p-0">
                    <div class="ed-op-list">
                        <a href="{{ route('leave-monitoring.index') }}" class="ed-op-row">
                            <div>
                                <div class="ed-op-title">Cuti Menunggu Persetujuan</div>
                                <div class="ed-op-sub">Status Pending Manager / HR</div>
                            </div>
                            <span class="ed-status-pill {{ ($summary['leave_pending'] ?? 0) > 0 ? 'ed-status-warning' : 'ed-status-inactive' }} ed-mono">
                                {{ number_format($summary['leave_pending'] ?? 0) }}
                            </span>
                        </a>

                        <a href="{{ route('travel.requests.index') }}" class="ed-op-row">
                            <div>
                                <div class="ed-op-title">Antrean Travel Aktif</div>
                                <div class="ed-op-sub">Pending, In Inquiry, atau Quoted</div>
                            </div>
                            <span class="ed-status-pill {{ ($summary['travel_queue_pending'] ?? 0) > 0 ? 'ed-status-info' : 'ed-status-inactive' }} ed-mono">
                                {{ number_format($summary['travel_queue_pending'] ?? 0) }}
                            </span>
                        </a>

                        <a href="{{ route('travel.bookings.index') }}" class="ed-op-row">
                            <div>
                                <div class="ed-op-title">Booking Menunggu Tiket / Verifikasi</div>
                                <div class="ed-op-sub">
                                    <span class="ed-mono">{{ number_format($summary['booking_verified'] ?? 0) }}</span> sudah terverifikasi
                                </div>
                            </div>
                            <span class="ed-status-pill {{ ($summary['booking_pending_verification'] ?? 0) > 0 ? 'ed-status-warning' : 'ed-status-active' }} ed-mono">
                                {{ number_format($summary['booking_pending_verification'] ?? 0) }}
                            </span>
                        </a>

                        <a href="{{ route('spds.index') }}" class="ed-op-row">
                            <div>
                                <div class="ed-op-title">SPD Dalam Proses Persetujuan</div>
                                <div class="ed-op-sub">
                                    <span class="ed-mono">{{ number_format($summary['spd_approved'] ?? 0) }}</span> disetujui ·
                                    <span class="ed-mono">{{ number_format($summary['spd_rejected'] ?? 0) }}</span> ditolak
                                </div>
                            </div>
                            <span class="ed-status-pill {{ ($summary['spd_pending'] ?? 0) > 0 ? 'ed-status-warning' : 'ed-status-inactive' }} ed-mono">
                                {{ number_format($summary['spd_pending'] ?? 0) }}
                            </span>
                        </a>

                        <a href="{{ route('spd-report-monitoring.index') }}" class="ed-op-row">
                            <div>
                                <div class="ed-op-title">Laporan Realisasi SPD Disetujui</div>
                                <div class="ed-op-sub">Arsip laporan perjalanan dinas selesai</div>
                            </div>
                            <span class="ed-status-pill ed-status-active ed-mono">
                                {{ number_format($summary['spd_reports_approved'] ?? 0) }}
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3: Pending Actions & Recent HRD Activities --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-6">
            <div class="ed-card h-100">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Pending Actions</h2>
                        <p class="ed-card-subtitle">Pengajuan yang memerlukan tindak lanjut HRD.</p>
                    </div>
                    <span class="ed-meta-chip ed-mono">{{ $pendingActions->count() }} item</span>
                </div>
                <div class="ed-card-body p-0">
                    @forelse($pendingActions as $item)
                        <a href="{{ $item['url'] }}" class="ed-activity-item">
                            <div class="min-w-0">
                                <div class="ed-activity-top">
                                    <span class="ed-action-chip">{{ $item['module'] }}</span>
                                    <span class="ed-activity-actor">{{ $item['title'] }}</span>
                                </div>
                                <div class="ed-activity-desc">{{ $item['subtitle'] }}</div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <span class="ed-status-pill {{ $item['status_tone'] === 'info' ? 'ed-status-info' : 'ed-status-warning' }}">
                                    <span class="ed-status-dot"></span>
                                    {{ $item['status_label'] }}
                                </span>
                                @if($item['timestamp'])
                                    <div class="ed-activity-time ed-mono mt-1">
                                        {{ $item['timestamp']->format('d M Y') }}
                                    </div>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="ed-empty-inline">
                            Tidak ada pengajuan tertunda yang memerlukan tindak lanjut saat ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="ed-card h-100">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Recent HRD Activities</h2>
                        <p class="ed-card-subtitle">Pembaruan terbaru pada modul Cuti, SPD, dan Travel.</p>
                    </div>
                </div>
                <div class="ed-card-body p-0">
                    @forelse($recentActivities as $act)
                        <a href="{{ $act['url'] }}" class="ed-activity-item">
                            <div class="min-w-0">
                                <div class="ed-activity-top">
                                    <span class="ed-action-chip">{{ $act['module'] }}</span>
                                    <span class="ed-activity-actor">{{ $act['actor'] }}</span>
                                    <span class="ed-activity-time ed-mono">{{ $act['action'] }}</span>
                                </div>
                                <div class="ed-activity-desc">{{ $act['description'] }}</div>
                            </div>
                            <div class="ed-activity-time ed-mono">
                                {{ $act['timestamp'] ? $act['timestamp']->diffForHumans() : '-' }}
                            </div>
                        </a>
                    @empty
                        <div class="ed-empty-inline">Belum ada aktivitas HRD tercatat.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Row 4: Recent Employee Information --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <div>
                <h2 class="ed-card-title">Informasi Karyawan Terbaru</h2>
                <p class="ed-card-subtitle">Data karyawan terbaru yang terdaftar pada direktori EIMS.</p>
            </div>
            <a href="{{ route('employees.index') }}" class="ed-link-action">
                Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="ed-card-body p-0">
            <div class="table-responsive">
                <table class="table ed-table">
                    <thead>
                        <tr>
                            <th>Nama Karyawan</th>
                            <th>NIK</th>
                            <th>Divisi</th>
                            <th>Jabatan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentEmployees as $emp)
                            <tr>
                                <td>
                                    <span class="fw-medium" style="color: #0F172A;">{{ $emp->full_name }}</span>
                                </td>
                                <td class="ed-mono" style="color: #475569;">{{ $emp->nik ?? '-' }}</td>
                                <td>{{ $emp->division->name ?? '-' }}</td>
                                <td>{{ $emp->position->name ?? '-' }}</td>
                                <td>
                                    @php $isPermanent = ($emp->employee_status === 'Permanent'); @endphp
                                    <span class="ed-status-pill {{ $isPermanent ? 'ed-status-active' : 'ed-status-inactive' }}">
                                        <span class="ed-status-dot"></span>
                                        {{ $emp->employee_status ?: 'Unspecified' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('employees.show', $emp) }}" class="ed-link-action">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="ed-empty-inline">Belum ada data karyawan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
