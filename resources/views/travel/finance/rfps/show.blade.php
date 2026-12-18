@extends('layouts.app')

@section('title', 'Finance — Detail RFP #' . $rfp->rfp_number . ' — EIMS')

@section('content')
<div class="container-fluid py-3">
    <!-- Breadcrumb & Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('travel.requests.index') }}">Travel Management</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('travel.finance.rfps.index') }}">Finance Monitoring RFP</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $rfp->rfp_number }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="h3 mb-0 text-gray-800 font-monospace">{{ $rfp->rfp_number }}</h1>
                @php
                    $statusBadges = [
                        'unpaid' => 'bg-warning text-dark',
                        'paid' => 'bg-success text-white',
                        'cancelled' => 'bg-danger text-white',
                    ];
                    $statusBadge = $statusBadges[$rfp->status] ?? 'bg-secondary text-white';
                @endphp
                <span class="badge {{ $statusBadge }} fs-6">
                    {{ strtoupper($rfp->status) }}
                </span>
            </div>
            @php
                $creatorName = $rfp->creator?->employee?->full_name
                    ?: ($rfp->creator?->full_name ?: ($rfp->creator?->username ?? 'GA HO'));
            @endphp
            <p class="text-muted small mb-0 mt-1">
                Diterbitkan pada {{ $rfp->rfp_date->format('d/m/Y') }} &bull; Dibuat oleh <strong>{{ $creatorName }}</strong> &bull; Vendor: <strong>{{ $rfp->vendor->name }} ({{ $rfp->vendor->code }})</strong>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('travel.finance.rfps.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Monitoring Finance
            </a>
            @if($rfp->status === 'unpaid')
                @can('markAsPaid', $rfp)
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#markAsPaidDetailModal">
                        <i class="bi bi-check2-circle me-1"></i> Konfirmasi Pembayaran (Mark as Paid)
                    </button>
                @endcan
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> Terjadi kesalahan:
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($rfp->status === 'paid')
        <div class="alert alert-success d-flex align-items-center shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill fs-4 me-3"></i>
            <div>
                <strong>Tagihan LUNAS (PAID)</strong> — Pembayaran telah dikonfirmasi pada 
                <strong>{{ $rfp->paid_at ? $rfp->paid_at->format('d/m/Y H:i') : 'Data tidak tersedia' }}</strong> 
                oleh <strong>{{ $rfp->paidBy?->employee?->full_name ?: ($rfp->paidBy?->full_name ?: ($rfp->paidBy?->username ?? 'Finance')) }}</strong>.
            </div>
        </div>
    @endif

    <!-- Row 1: Informasi Pengajuan RFP & Berkas/Rekening Vendor + Aksi Finance -->
    <div class="row g-4 mb-4">
        <!-- Kolom Kiri: Header Card Info RFP & Vendor -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0">Informasi Pengajuan RFP &amp; Tagihan Invoice</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Nomor RFP</label>
                            <span class="fw-bold font-monospace fs-6">{{ $rfp->rfp_number }}</span>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Tanggal RFP</label>
                            <span class="fw-semibold">{{ $rfp->rfp_date->format('d/m/Y') }}</span>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Tanggal Jatuh Tempo (Due Date)</label>
                            @php $dueMeta = $rfp->due_status_meta; @endphp
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-semibold font-monospace">{{ $rfp->due_date ? $rfp->due_date->format('d/m/Y') : '-' }}</span>
                                @if($rfp->status === 'unpaid')
                                    <span class="badge {{ $dueMeta['badge_class'] }}">{{ $dueMeta['label'] }}</span>
                                @endif
                                @can('updateDueDate', $rfp)
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#updateDueDateModal">
                                        <i class="bi bi-calendar-event me-1"></i> {{ $rfp->due_date ? 'Ubah' : 'Atur Due Date' }}
                                    </button>
                                @endcan
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Nomor Invoice Vendor</label>
                            <span class="fw-bold font-monospace">{{ $rfp->invoice_number }}</span>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Rekanan Vendor</label>
                            <span class="fw-bold">{{ $rfp->vendor->name }}</span>
                            <span class="text-muted small">({{ $rfp->vendor->code }})</span>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Cost Center Proyek</label>
                            <span class="fw-semibold">{{ $rfp->cost_center_display }}</span>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Status Pembayaran</label>
                            <span class="badge {{ $statusBadge }}">
                                {{ strtoupper($rfp->status) }}
                            </span>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Tanggal Pembayaran</label>
                            @if($rfp->status === 'paid')
                                @if($rfp->paid_at)
                                    <span class="fw-semibold font-monospace text-success">{{ $rfp->paid_at->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="text-muted fst-italic">Data tidak tersedia</span>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">Dikonfirmasi Oleh</label>
                            @if($rfp->status === 'paid')
                                <span class="fw-semibold">{{ $rfp->paidBy?->employee?->full_name ?: ($rfp->paidBy?->full_name ?: ($rfp->paidBy?->username ?? 'Finance')) }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </div>
                        @if($rfp->notes)
                            <div class="col-12">
                                <label class="text-muted small d-block">Catatan Administratif</label>
                                <div class="p-2 bg-light rounded small">{{ $rfp->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Dokumen Invoice, Rekening Vendor, & Aksi Pembayaran Finance -->
        <div class="col-lg-6">
            <!-- Dokumen Invoice Card -->
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Berkas Dokumen Invoice</h5>
                </div>
                <div class="card-body">
                    @if($rfp->invoice_file_path)
                        <div class="p-3 bg-light rounded border mb-0">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark-pdf fs-2 text-danger"></i>
                                <div class="overflow-hidden">
                                    <div class="fw-bold text-truncate" style="max-width: 320px;" title="{{ $rfp->invoice_file_name }}">
                                        {{ $rfp->invoice_file_name }}
                                    </div>
                                    <div class="small text-muted">No: {{ $rfp->invoice_number }}</div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="{{ route('travel.rfps.invoice.download', $rfp) }}" class="btn btn-outline-primary btn-sm w-100" target="_blank">
                                    <i class="bi bi-download me-1"></i> Unduh Dokumen Invoice
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning small mb-0">
                            <i class="bi bi-exclamation-circle me-1"></i> Berkas invoice fisik/scan belum diunggah oleh GA HO.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Rekening Vendor Card -->
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0">Rekening Pembayaran Vendor</h5>
                </div>
                <div class="card-body">
                    <div class="fw-bold">{{ $rfp->vendor->name }}</div>
                    <div class="text-muted small mb-2">Kode Vendor: {{ $rfp->vendor->code }}</div>
                    @if($rfp->vendor->bank_name)
                        <div class="p-2 bg-light rounded small">
                            <div>Bank: <strong>{{ $rfp->vendor->bank_name }}</strong></div>
                            <div>No. Rekening: <strong class="font-monospace">{{ $rfp->vendor->bank_account_number }}</strong></div>
                            <div>Atas Nama: <strong>{{ $rfp->vendor->bank_account_holder }}</strong></div>
                        </div>
                    @else
                        <div class="text-muted small fst-italic">Data rekening bank belum tercatat pada Master Vendor.</div>
                    @endif
                </div>
            </div>

            <!-- Konfirmasi Pembayaran Finance Action Card -->
            @if($rfp->status === 'unpaid')
                @can('markAsPaid', $rfp)
                    <div class="card shadow-sm border-0 border-top border-success border-3">
                        <div class="card-body">
                            <h6 class="fw-bold text-success mb-2">
                                <i class="bi bi-cash-stack me-1"></i> Aksi Pembayaran Finance
                            </h6>
                            <p class="small text-muted mb-3">
                                Pastikan dana telah ditransfer kepada rekening vendor rekanan sebelum menandai status RFP sebagai Lunas.
                            </p>
                            <button type="button" class="btn btn-success btn-sm w-100 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#markAsPaidDetailModal">
                                <i class="bi bi-check2-circle me-1"></i> Konfirmasi Lunas (Mark as Paid)
                            </button>
                        </div>
                    </div>
                @endcan
            @endif
        </div>
    </div>

    <!-- Row 2: Card Penuh (Full Width) Rincian RFP & Tagihan -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="card-title mb-0">Rincian RFP &amp; Tagihan</h5>
                    <span class="badge bg-light text-dark border">{{ $rfp->travelOrders->count() }} Travel Order</span>
                </div>
                <div class="card-body p-0">
                    <!-- Bagian A: Tabel Rincian Travel Order (Horizontal) -->
                    <div class="table-responsive" style="overflow-x: auto; max-width: 100%;">
                        <table class="table table-hover table-bordered align-middle mb-0 text-nowrap" style="min-width: 1250px;">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 45px;" class="text-center">No.</th>
                                    <th>No. Travel Order</th>
                                    <th>No. Tiket / Kode Booking</th>
                                    <th>Passenger</th>
                                    <th>Route</th>
                                    <th>Provider / Layanan</th>
                                    <th>Type Layanan</th>
                                    <th>Cost Center</th>
                                    <th class="text-end">Order Price</th>
                                    <th class="text-end">DPP Aktual</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rfp->travelOrders as $index => $order)
                                    @php
                                        $typeBadges = [
                                            'flight' => 'bg-primary-subtle text-primary border-primary-subtle',
                                            'hotel' => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                            'ground_transport' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                            'other' => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                                        ];
                                        $tBadge = $typeBadges[$order->service_category] ?? 'bg-secondary-subtle text-secondary';
                                        $actualDpp = (float) $order->invoice_dpp_amount;
                                        $origAmount = (float) $order->amount;
                                        $ticketCode = $order->activeTicket?->ticket_number
                                            ?: ($order->tickets->pluck('ticket_number')->filter()->first() ?? null);
                                        $bookingCode = $order->booking?->booking_number
                                            ?: ($order->bookingService?->booking_reference ?? null);
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td class="text-nowrap">
                                            @can('view', $order)
                                                <a href="{{ route('travel.orders.show', $order) }}" class="fw-bold font-monospace text-decoration-none" target="_blank" title="Buka Detail Travel Order">
                                                    {{ $order->order_number }} <i class="bi bi-box-arrow-up-right small"></i>
                                                </a>
                                            @else
                                                <span class="fw-bold font-monospace">{{ $order->order_number }}</span>
                                            @endcan
                                        </td>
                                        <td class="text-nowrap font-monospace small">
                                            @if($ticketCode && $bookingCode && $ticketCode !== $bookingCode)
                                                <div class="fw-semibold">{{ $ticketCode }}</div>
                                                <div class="text-muted" style="font-size: 11px;">{{ $bookingCode }}</div>
                                            @elseif($ticketCode)
                                                <span class="fw-semibold">{{ $ticketCode }}</span>
                                            @elseif($bookingCode)
                                                <span class="fw-semibold">{{ $bookingCode }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="small fw-semibold">
                                            {{ $order->passenger_names }}
                                        </td>
                                        <td class="small text-nowrap">
                                            {{ $order->route_display }}
                                        </td>
                                        <td class="small fw-semibold">
                                            {{ $order->provider_display }}
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="badge {{ $tBadge }} border small">
                                                {{ $order->type_order_display }}
                                            </span>
                                        </td>
                                        <td class="small text-nowrap">
                                            {{ $order->project_cost_center_display }}
                                        </td>
                                        <td class="text-end font-monospace text-muted bg-light-subtle text-nowrap">
                                            Rp {{ number_format($origAmount, 0, ',', '.') }}
                                        </td>
                                        <td class="text-end font-monospace fw-bold text-primary text-nowrap">
                                            Rp {{ number_format($actualDpp, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center py-4 text-muted">
                                            Tidak ada Travel Order yang terhubung.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Bagian B: Ringkasan Perhitungan Pajak & Tagihan -->
                    <div class="p-3 border-top bg-light-subtle">
                        <div class="row align-items-start g-4">
                            <!-- Kiri: Snapshot Konfigurasi Pajak (Data Historis) -->
                            <div class="col-md-6 col-lg-7">
                                @if(!empty($rfp->tax_config_snapshot))
                                    <div class="p-3 bg-white rounded border shadow-none">
                                        <div class="text-muted small fw-semibold mb-2 d-flex align-items-center gap-1">
                                            <i class="bi bi-shield-check text-success"></i> Snapshot Konfigurasi Pajak
                                            <span class="badge bg-light text-dark border ms-auto small" style="font-size: 10px;">Data Historis</span>
                                        </div>
                                        <div class="text-muted small" style="font-size: 12px; line-height: 1.6;">
                                            <div>&bull; <strong>Jenis Pajak:</strong> {{ $rfp->tax_config_snapshot['tax_name'] ?? 'PPN' }}</div>
                                            <div>&bull; <strong>Tarif Pajak:</strong> {{ $rfp->tax_config_snapshot['rate_percentage'] ?? (($rfp->vat_rate * 100).'%') }} (Nilai desimal: {{ $rfp->vat_rate }})</div>
                                            <div>&bull; <strong>Formula Perhitungan:</strong> <code>{{ $rfp->tax_config_snapshot['formula'] ?? 'round(total_dpp * vat_rate, 2)' }}</code></div>
                                            <div>&bull; <strong>Tanggal Kalkulasi:</strong> {{ isset($rfp->tax_config_snapshot['calculated_at']) ? \Carbon\Carbon::parse($rfp->tax_config_snapshot['calculated_at'])->format('d/m/Y H:i') : '-' }}</div>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Kanan: Ringkasan Tagihan -->
                            <div class="col-md-6 col-lg-5 ms-auto">
                                <div class="bg-white p-3 rounded border">
                                    <h6 class="fw-bold mb-3 pb-2 border-bottom text-gray-800">Ringkasan Tagihan</h6>
                                    <table class="table table-sm table-borderless mb-0">
                                        <tbody>
                                            <tr>
                                                <td class="text-muted py-1">Total DPP:</td>
                                                <td class="text-end font-monospace fw-bold py-1">
                                                    Rp {{ number_format($rfp->total_dpp, 0, ',', '.') }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted py-1">
                                                    VAT / PPN ({{ $rfp->vat_rate * 100 }}%):
                                                </td>
                                                <td class="text-end font-monospace text-muted py-1">
                                                    Rp {{ number_format($rfp->vat_amount, 0, ',', '.') }}
                                                </td>
                                            </tr>
                                            <tr class="border-top">
                                                <td class="fw-bold fs-5 text-primary pt-2 pb-1">TOTAL EXPENSES:</td>
                                                <td class="text-end font-monospace fw-bold fs-5 text-primary pt-2 pb-1">
                                                    Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 3: Riwayat Perubahan Status & Audit Pembayaran -->
    <div class="row g-4">
        <div class="col-12">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0">Riwayat Perubahan Status &amp; Audit Pembayaran</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th style="width: 40px;" class="text-center">No.</th>
                                    <th>Tanggal &amp; Waktu</th>
                                    <th>Status Sebelum</th>
                                    <th>Status Sesudah</th>
                                    <th>User Eksekutor</th>
                                    <th>Tanggal Bayar</th>
                                    <th>Catatan Pembayaran</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @forelse($rfp->statusHistories as $hIndex => $hist)
                                    <tr>
                                        <td class="text-center">{{ $hIndex + 1 }}</td>
                                        <td class="text-nowrap">{{ $hist->created_at->format('d/m/Y H:i:s') }}</td>
                                        <td>
                                            <span class="badge bg-secondary text-uppercase">{{ $hist->from_status }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success text-uppercase">{{ $hist->to_status }}</span>
                                        </td>
                                        <td class="fw-semibold">
                                            {{ $hist->changedBy?->employee?->full_name ?: ($hist->changedBy?->full_name ?: ($hist->changedBy?->username ?? 'User #' . $hist->changed_by)) }}
                                        </td>
                                        <td class="text-nowrap">{{ $hist->payment_date ? $hist->payment_date->format('d/m/Y') : '-' }}</td>
                                        <td>{{ $hist->notes ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-3 text-muted">
                                            Belum ada catatan riwayat perubahan status pembayaran untuk RFP ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($rfp->status === 'unpaid')
    @can('markAsPaid', $rfp)
        <!-- Modal Konfirmasi Mark as Paid -->
        <div class="modal fade" id="markAsPaidDetailModal" tabindex="-1" aria-labelledby="markAsPaidDetailModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('travel.finance.rfps.mark-as-paid', $rfp) }}">
                        @csrf
                        <div class="modal-header bg-success text-white">
                            <h6 class="modal-title" id="markAsPaidDetailModalLabel">
                                <i class="bi bi-cash-coin me-1"></i> Konfirmasi Pelunasan RFP #{{ $rfp->rfp_number }}
                            </h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-info py-2 px-3 small mb-3">
                                <i class="bi bi-info-circle me-1"></i> Tindakan ini akan mengonfirmasi bahwa pembayaran sebesar <strong>Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}</strong> telah dibayarkan oleh Finance, mencatat tanggal pembayaran hari ini, dan mengubah status seluruh Travel Order terkait menjadi <strong>PAID</strong>.
                            </div>

                            <dl class="row mb-3 small">
                                <dt class="col-sm-4 text-muted">No. RFP:</dt>
                                <dd class="col-sm-8 font-monospace fw-bold">{{ $rfp->rfp_number }}</dd>

                                <dt class="col-sm-4 text-muted">No. Invoice:</dt>
                                <dd class="col-sm-8 font-monospace">{{ $rfp->invoice_number }}</dd>

                                <dt class="col-sm-4 text-muted">Vendor:</dt>
                                <dd class="col-sm-8 fw-semibold">{{ $rfp->vendor->name }}</dd>

                                <dt class="col-sm-4 text-muted">Total Invoice:</dt>
                                <dd class="col-sm-8 font-monospace fw-bold text-success fs-6">
                                    Rp {{ number_format($rfp->total_expenses, 0, ',', '.') }}
                                </dd>
                            </dl>

                            <div class="mb-2">
                                <label for="detail_notes" class="form-label small fw-semibold">Catatan Pembayaran / Referensi Transaksi (Opsional):</label>
                                <textarea name="notes" id="detail_notes" class="form-control form-control-sm" rows="3" placeholder="Contoh: Transfer via Mandiri Giro, Ref No. TRX-998234"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="bi bi-check-circle me-1"></i> Konfirmasi Lunas (Mark as Paid)
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endif

@can('updateDueDate', $rfp)
    <!-- Modal Atur / Ubah Due Date -->
    <div class="modal fade" id="updateDueDateModal" tabindex="-1" aria-labelledby="updateDueDateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('travel.finance.rfps.due-date.update', $rfp) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header bg-primary text-white">
                        <h6 class="modal-title" id="updateDueDateModalLabel">
                            <i class="bi bi-calendar-event me-1"></i> Atur / Ubah Due Date RFP #{{ $rfp->rfp_number }}
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="finance_due_date" class="form-label small fw-semibold">Tanggal Jatuh Tempo (Due Date)</label>
                            <input type="date" name="due_date" id="finance_due_date" class="form-control form-control-sm"
                                   value="{{ old('due_date', $rfp->due_date?->format('Y-m-d')) }}"
                                   min="{{ $rfp->rfp_date->toDateString() }}">
                            <div class="form-text small text-muted">Minimal {{ $rfp->rfp_date->format('d/m/Y') }}. Kosongkan bila ingin menghapus tanggal jatuh tempo.</div>
                        </div>
                        <div class="mb-2">
                            <label for="due_date_notes" class="form-label small fw-semibold">Catatan Perubahan (Opsional)</label>
                            <textarea name="notes" id="due_date_notes" class="form-control form-control-sm" rows="2" placeholder="Contoh: Disesuaikan dengan syarat TOP 30 hari pada invoice vendor."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-save me-1"></i> Simpan Due Date
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan
@endsection
