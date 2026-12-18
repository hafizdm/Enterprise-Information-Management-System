@extends('layouts.app')

@section('title', 'Buat Dokumen RFP Baru — EIMS')

@section('content')
<div class="container-fluid py-3">
    <!-- Breadcrumb & Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('travel.requests.index') }}">Travel Management</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('travel.rfps.index') }}">RFP &amp; Invoice</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Add RFP</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="bi bi-plus-circle me-2 text-primary"></i> Buat Request for Payment (RFP) Baru
            </h1>
            <p class="text-muted small mb-0">Kelompokkan satu atau beberapa Travel Order dari satu rekanan vendor ke dalam berkas pengajuan RFP &amp; Invoice.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('travel.rfps.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Batal &amp; Kembali
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle me-1"></i> Terjadi kesalahan validasi:</div>
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('travel.rfps.store') }}" enctype="multipart/form-data" id="rfpForm">
        @csrf

        <div class="row g-4">
            <!-- Kolom Kiri: Formulir Header RFP & Invoice -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 sticky-top" style="top: 20px; z-index: 10;">
                    <div class="card-header bg-white py-3">
                        <h5 class="card-title mb-0">Informasi RFP &amp; Invoice</h5>
                    </div>
                    <div class="card-body">
                        <!-- Rekanan Vendor -->
                        <div class="mb-3">
                            <label for="vendor_id" class="form-label small fw-semibold">
                                Rekanan Vendor <span class="text-danger">*</span>
                            </label>
                            <select name="vendor_id" id="vendor_id" class="form-select @error('vendor_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Rekanan Vendor --</option>
                                @foreach($vendors as $vendor)
                                    <option value="{{ $vendor->id }}" {{ (string) old('vendor_id', request('vendor_id')) === (string) $vendor->id ? 'selected' : '' }}>
                                        {{ $vendor->name }} ({{ $vendor->code }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">Satu RFP hanya dapat memuat Travel Order dari satu rekanan vendor.</div>
                            @error('vendor_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Vendor Credit Limit Info Box -->
                        <div id="vendorCreditBox" class="p-3 bg-light border rounded mb-3 d-none">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark"><i class="bi bi-shield-lock text-primary me-1"></i> Plafon Kredit Vendor</span>
                                <span id="creditLimitStatusBadge" class="badge bg-secondary small">Checking</span>
                            </div>
                            <div class="row g-2 small font-monospace">
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 11px;">Credit Limit:</span>
                                    <span id="creditLimitVal" class="fw-bold text-dark">Rp 0</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 11px;">Used Credit:</span>
                                    <span id="usedCreditVal" class="text-warning-emphasis">Rp 0</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 11px;">Available Credit:</span>
                                    <span id="availableCreditVal" class="fw-bold text-success">Rp 0</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 11px;">Requested DPP:</span>
                                    <span id="requestedCreditVal" class="text-primary">Rp 0</span>
                                </div>
                                <div class="col-12 pt-1 border-top">
                                    <span class="text-muted d-block" style="font-size: 11px;">Sisa Setelah Pengajuan:</span>
                                    <span id="remainingCreditVal" class="fw-bold">Rp 0</span>
                                </div>
                            </div>
                            <!-- Credit Limit Alerts -->
                            <div id="noCreditLimitAlert" class="alert alert-danger py-2 px-3 small mt-2 mb-0 d-none" role="alert">
                                <i class="bi bi-x-octagon-fill me-1"></i> Rekanan vendor ini belum memiliki Credit Limit aktif dari Finance. RFP tidak dapat dibuat sampai Finance menetapkan plafon kredit.
                            </div>
                            <div id="creditExceededAlert" class="alert alert-danger py-2 px-3 small mt-2 mb-0 d-none" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>HARD BLOCK:</strong> Total pengajuan DPP (<span id="alertRequestedVal"></span>) melebihi Available Credit (<span id="alertAvailableVal"></span>). Kekurangan plafon: <strong id="alertShortageVal"></strong>.
                            </div>
                        </div>

                        <!-- Nomor RFP -->
                        <div class="mb-3">
                            <label for="rfp_number" class="form-label small fw-semibold">
                                Nomor RFP <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="rfp_number" id="rfp_number" class="form-control font-monospace @error('rfp_number') is-invalid @enderror"
                                   placeholder="Contoh: RFP-GA-202611-001" value="{{ old('rfp_number') }}" required>
                            <div class="form-text small text-muted">Nomor unik RFP yang dimasukkan secara manual oleh GA HO.</div>
                            @error('rfp_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Tanggal RFP -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tanggal RFP</label>
                            <input type="text" class="form-control bg-light" value="{{ now()->format('d/m/Y') }}" readonly>
                            <div class="form-text small text-muted">Tanggal RFP ditetapkan secara otomatis oleh sistem.</div>
                        </div>

                        <!-- Nomor Invoice Vendor -->
                        <div class="mb-3">
                            <label for="invoice_number" class="form-label small fw-semibold">
                                Nomor Invoice Vendor <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="invoice_number" id="invoice_number" class="form-control font-monospace @error('invoice_number') is-invalid @enderror"
                                   placeholder="Contoh: INV/2026/XI/8891" value="{{ old('invoice_number') }}" required>
                            <div class="form-text small text-muted">Nomor invoice tagihan resmi dari vendor.</div>
                            @error('invoice_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Tanggal Jatuh Tempo / Due Date (Opsional) -->
                        <div class="mb-3">
                            <label for="due_date" class="form-label small fw-semibold">
                                Tanggal Jatuh Tempo (Due Date) <span class="badge bg-light text-muted border">Opsional</span>
                            </label>
                            <input type="date" name="due_date" id="due_date" class="form-control @error('due_date') is-invalid @enderror"
                                   value="{{ old('due_date') }}" min="{{ now()->toDateString() }}">
                            <div class="form-text small text-muted">Isi sesuai tanggal jatuh tempo pada invoice vendor jika tersedia. Dapat ditetapkan atau diubah oleh Finance.</div>
                            @error('due_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Berkas Invoice (Opsional) -->
                        <div class="mb-3">
                            <label for="invoice_file" class="form-label small fw-semibold">
                                Unggah Dokumen Invoice <span class="badge bg-light text-muted border">Opsional</span>
                            </label>
                            <input type="file" name="invoice_file" id="invoice_file" class="form-control @error('invoice_file') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                            <div class="form-text small text-muted">Format: PDF, JPG, PNG (Maks 10MB). Dapat diunggah menyusul.</div>
                            @error('invoice_file')
                                <div class="alert alert-danger py-2 px-3 small mt-2 mb-0" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $message }}
                                </div>
                            @enderror

                            <!-- Client-side File Size Warning -->
                            <div id="invoiceFileWarning" class="alert alert-danger py-2 px-3 small mt-2 mb-0 d-none" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                <span id="invoiceFileWarningText">Ukuran file melebihi batas maksimal 10 MB. Silakan kompres file atau pilih file lain.</span>
                            </div>

                            <!-- Client-side Valid File Info -->
                            <div id="invoiceFileInfo" class="p-2 bg-light border rounded small mt-2 d-none">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="text-truncate me-2">
                                        <i class="bi bi-file-earmark-check text-success me-1"></i>
                                        <span id="invoiceFileName" class="fw-semibold"></span>
                                    </div>
                                    <span id="invoiceFileSize" class="badge bg-white text-dark border font-monospace"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan Tambahan -->
                        <div class="mb-3">
                            <label for="notes" class="form-label small fw-semibold">Catatan Administratif</label>
                            <textarea name="notes" id="notes" class="form-control" rows="2" placeholder="Catatan opsional untuk Finance...">{{ old('notes') }}</textarea>
                        </div>

                        <hr class="my-3">

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="submitBtn" disabled>
                            <i class="bi bi-check2-circle me-1"></i> Simpan &amp; Buat RFP
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Pemilihan Travel Order & Kalkulasi Pajak -->
            <div class="col-lg-8">
                <!-- Travel Orders Selection Card -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="card-title mb-0">Pilih Travel Order yang Ditagihkan</h5>
                            <span class="text-muted small">Pilih minimal 1 Travel Order yang akan digabungkan ke dalam RFP ini.</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary fs-6" id="selectedCountBadge">0 Order Dipilih</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="selectAllCheckbox" disabled>
                                <label class="form-check-label small fw-semibold" for="selectAllCheckbox">
                                    Pilih Semua Travel Order untuk Vendor Ini
                                </label>
                            </div>
                            <div id="vendorFilterHint" class="text-muted small">
                                <i class="bi bi-info-circle me-1"></i> Silakan pilih Vendor di sebelah kiri terlebih dahulu.
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height: 520px; overflow-x: auto; overflow-y: auto;">
                            <table class="table table-hover table-bordered align-middle mb-0" id="ordersTable" style="min-width: 1320px;">
                                <thead class="table-light sticky-top text-nowrap" style="z-index: 5;">
                                    <tr>
                                        <th style="width: 45px;" class="text-center">#</th>
                                        <th>No. Travel Order</th>
                                        <th>Booking Code</th>
                                        <th>Passenger</th>
                                        <th>Rute</th>
                                        <th>Provider / Layanan</th>
                                        <th>Type Layanan</th>
                                        <th>Cost Center</th>
                                        <th class="text-end">Order Price</th>
                                        <th class="text-end" style="width: 210px; min-width: 200px;">DPP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $oldOrderIds = (array) old('travel_order_ids', []);
                                    @endphp
                                    @forelse($availableOrders as $order)
                                        @php
                                            $defaultDpp = (float) $order->amount;
                                            $formattedDefaultDpp = floor($defaultDpp) == $defaultDpp
                                                ? number_format($defaultDpp, 0, '.', '')
                                                : number_format($defaultDpp, 2, '.', '');
                                            $inputDppValue = old("dpp_amounts.{$order->id}", $formattedDefaultDpp);

                                            $orderSvc = $order->bookingService;
                                            $orderBooking = $orderSvc?->booking;
                                            $isActiveReservedOrder = $orderSvc
                                                && $orderSvc->status !== 'cancelled'
                                                && $orderBooking
                                                && in_array($orderBooking->status, ['confirmed', 'partially_issued', 'ticket_issued', 'verified', 'completed'], true)
                                                && $orderBooking->status !== 'cancelled';
                                            $orderReservedAmount = $isActiveReservedOrder ? (float) $orderSvc->actual_cost : 0.00;

                                            $typeBadges = [
                                                'flight' => 'bg-primary-subtle text-primary border-primary-subtle',
                                                'hotel' => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                                'ground_transport' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                                'other' => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                                            ];
                                            $tBadge = $typeBadges[$order->service_category] ?? 'bg-secondary-subtle text-secondary';
                                        @endphp
                                        <tr class="order-row vendor-{{ $order->vendor_id }}" data-vendor-id="{{ $order->vendor_id }}" style="display: none;">
                                            <td class="text-center">
                                                <input class="form-check-input order-checkbox" type="checkbox"
                                                       name="travel_order_ids[]"
                                                       value="{{ $order->id }}"
                                                       id="order_{{ $order->id }}"
                                                       data-order-id="{{ $order->id }}"
                                                       data-original-amount="{{ $order->amount }}"
                                                       data-reserved-amount="{{ number_format($orderReservedAmount, 2, '.', '') }}"
                                                       data-order-number="{{ $order->order_number }}"
                                                       data-vendor-id="{{ $order->vendor_id }}"
                                                       {{ in_array($order->id, $oldOrderIds) ? 'checked' : '' }}>
                                            </td>
                                            <td class="text-nowrap">
                                                <label for="order_{{ $order->id }}" class="fw-bold font-monospace text-decoration-none d-block cursor-pointer mb-0">
                                                    {{ $order->order_number }}
                                                </label>
                                            </td>
                                            <td class="text-nowrap font-monospace small">
                                                {{ $order->booking_code_display }}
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
                                                Rp {{ number_format($order->amount, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-light text-muted">Rp</span>
                                                    <input type="number"
                                                           name="dpp_amounts[{{ $order->id }}]"
                                                           id="dpp_input_{{ $order->id }}"
                                                           class="form-control text-end font-monospace fw-semibold dpp-input"
                                                           data-order-id="{{ $order->id }}"
                                                           value="{{ $inputDppValue }}"
                                                           min="0"
                                                           step="0.01"
                                                           aria-label="DPP {{ $order->order_number }}">
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr id="emptyOrdersRow">
                                            <td colspan="10" class="text-center py-5 text-muted">
                                                <i class="bi bi-check2-circle fs-1 text-success d-block mb-2"></i>
                                                Tidak ada Travel Order aktif yang belum tergabung dalam RFP. Seluruh Travel Order telah memiliki RFP.
                                            </td>
                                        </tr>
                                    @endforelse
                                    <tr id="noVendorSelectedRow">
                                        <td colspan="10" class="text-center py-5 text-muted">
                                            <i class="bi bi-building fs-1 d-block mb-2 text-secondary"></i>
                                            Pilih <strong>Rekanan Vendor</strong> pada panel kiri untuk menampilkan daftar Travel Order yang tersedia.
                                        </td>
                                    </tr>
                                    <tr id="noOrdersForVendorRow" style="display: none;">
                                        <td colspan="10" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                            Tidak ditemukan Travel Order yang tersedia untuk vendor yang dipilih.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Financial Breakdown Card: DPP, VAT & Total Expenses -->
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h5 class="card-title mb-0">Rincian Perhitungan DPP, VAT, dan Total Expenses</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Description</th>
                                        <th class="text-end" style="width: 250px;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody id="calculationBreakdownBody">
                                    <tr id="noOrderCalculatedRow">
                                        <td colspan="2" class="text-center py-3 text-muted fst-italic">
                                            Belum ada Travel Order yang dipilih.
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="table-light">
                                        <td class="fw-bold">Total DPP (Dasar Pengenaan Pajak)</td>
                                        <td class="text-end font-monospace fw-bold fs-6" id="displayTotalDpp">Rp 0</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">
                                            VAT / PPN (<span id="vatRatePercent">{{ $activeVatRate * 100 }}</span>%)
                                            <div class="small text-muted fst-italic mt-1">
                                                <i class="bi bi-info-circle me-1"></i> Perhitungan pajak otomatis berdasarkan konfigurasi Finance.
                                            </div>
                                        </td>
                                        <td class="text-end font-monospace text-muted" id="displayVatAmount">Rp 0</td>
                                    </tr>
                                    <tr class="table-primary-subtle">
                                        <td class="fw-bold fs-5 text-primary">TOTAL EXPENSES</td>
                                        <td class="text-end font-monospace fw-bold fs-5 text-primary" id="displayTotalExpenses">Rp 0</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const vatRate = {{ $activeVatRate }};
    const vendorCreditMap = @json($vendorCreditData ?? []);
    let currentTotalDpp = 0;
    const MAX_INVOICE_SIZE_BYTES = 10 * 1024 * 1024; // 10 MB
    let isInvoiceFileValid = true;

    const rfpForm = document.getElementById('rfpForm');
    const vendorSelect = document.getElementById('vendor_id');
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    const orderCheckboxes = document.querySelectorAll('.order-checkbox');
    const dppInputs = document.querySelectorAll('.dpp-input');
    const submitBtn = document.getElementById('submitBtn');
    const selectedCountBadge = document.getElementById('selectedCountBadge');
    const noVendorRow = document.getElementById('noVendorSelectedRow');
    const noOrdersForVendorRow = document.getElementById('noOrdersForVendorRow');
    const breakdownBody = document.getElementById('calculationBreakdownBody');
    const displayTotalDpp = document.getElementById('displayTotalDpp');
    const displayVatAmount = document.getElementById('displayVatAmount');
    const displayTotalExpenses = document.getElementById('displayTotalExpenses');
    const vendorFilterHint = document.getElementById('vendorFilterHint');

    const invoiceFileInput = document.getElementById('invoice_file');
    const invoiceFileWarning = document.getElementById('invoiceFileWarning');
    const invoiceFileWarningText = document.getElementById('invoiceFileWarningText');
    const invoiceFileInfo = document.getElementById('invoiceFileInfo');
    const invoiceFileName = document.getElementById('invoiceFileName');
    const invoiceFileSize = document.getElementById('invoiceFileSize');

    function formatRupiah(number) {
        return 'Rp ' + Number(number).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function formatFileSize(bytes) {
        if (bytes >= 1024 * 1024) {
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }
        return (bytes / 1024).toFixed(1) + ' KB';
    }

    function updateCreditLimitDisplay(totalDpp = 0) {
        const vendorCreditBox = document.getElementById('vendorCreditBox');
        const selectedVendor = vendorSelect.value;
        const noCreditLimitAlert = document.getElementById('noCreditLimitAlert');
        const creditExceededAlert = document.getElementById('creditExceededAlert');
        const creditLimitStatusBadge = document.getElementById('creditLimitStatusBadge');
        const remainingCreditVal = document.getElementById('remainingCreditVal');

        if (!selectedVendor || !vendorCreditBox) {
            if (vendorCreditBox) vendorCreditBox.classList.add('d-none');
            return true;
        }

        vendorCreditBox.classList.remove('d-none');
        const creditData = vendorCreditMap[selectedVendor] || null;

        if (!creditData || !creditData.has_limit) {
            if (creditLimitStatusBadge) {
                creditLimitStatusBadge.textContent = 'No Limit (Blocked)';
                creditLimitStatusBadge.className = 'badge bg-danger small';
            }
            document.getElementById('creditLimitVal').textContent = 'Rp 0';
            document.getElementById('usedCreditVal').textContent = 'Rp 0';
            document.getElementById('availableCreditVal').textContent = 'Rp 0';
            document.getElementById('requestedCreditVal').textContent = formatRupiah(totalDpp);
            if (remainingCreditVal) {
                remainingCreditVal.textContent = 'Rp 0';
                remainingCreditVal.className = 'fw-bold text-danger';
            }

            if (noCreditLimitAlert) noCreditLimitAlert.classList.remove('d-none');
            if (creditExceededAlert) creditExceededAlert.classList.add('d-none');
            return false;
        }

        const selectedCheckboxes = Array.from(orderCheckboxes).filter(cb => cb.checked && cb.closest('tr').style.display !== 'none');
        const selectedReserved = selectedCheckboxes.reduce((sum, cb) => {
            return sum + (parseFloat(cb.dataset.reservedAmount) || 0);
        }, 0);

        const totalReserved = Number(creditData.reserved_credit || 0);
        const remainingReserved = Math.max(0, Math.round((totalReserved - selectedReserved) * 100) / 100);
        const effectiveAvailable = Math.max(0, Math.round((Number(creditData.credit_limit || 0) - Number(creditData.used_credit || 0) - remainingReserved) * 100) / 100);

        if (noCreditLimitAlert) noCreditLimitAlert.classList.add('d-none');
        document.getElementById('creditLimitVal').textContent = formatRupiah(creditData.credit_limit);
        document.getElementById('usedCreditVal').textContent = formatRupiah(creditData.used_credit);
        document.getElementById('availableCreditVal').textContent = formatRupiah(effectiveAvailable);
        document.getElementById('requestedCreditVal').textContent = formatRupiah(totalDpp);

        const remaining = Math.round((effectiveAvailable - totalDpp) * 100) / 100;
        if (remainingCreditVal) {
            remainingCreditVal.textContent = formatRupiah(remaining);
        }

        if (totalDpp > effectiveAvailable) {
            if (creditLimitStatusBadge) {
                creditLimitStatusBadge.textContent = 'Limit Terlampaui';
                creditLimitStatusBadge.className = 'badge bg-danger small';
            }
            if (remainingCreditVal) {
                remainingCreditVal.className = 'fw-bold text-danger';
            }

            const shortage = Math.round((totalDpp - effectiveAvailable) * 100) / 100;
            const alertReq = document.getElementById('alertRequestedVal');
            const alertAvail = document.getElementById('alertAvailableVal');
            const alertShort = document.getElementById('alertShortageVal');
            if (alertReq) alertReq.textContent = formatRupiah(totalDpp);
            if (alertAvail) alertAvail.textContent = formatRupiah(effectiveAvailable);
            if (alertShort) alertShort.textContent = formatRupiah(shortage);

            if (creditExceededAlert) creditExceededAlert.classList.remove('d-none');
            return false;
        } else {
            if (creditLimitStatusBadge) {
                creditLimitStatusBadge.textContent = 'Plafon Cukup';
                creditLimitStatusBadge.className = 'badge bg-success small';
            }
            if (remainingCreditVal) {
                remainingCreditVal.className = 'fw-bold text-success';
            }
            if (creditExceededAlert) creditExceededAlert.classList.add('d-none');
            return true;
        }
    }

    function updateSubmitButtonState() {
        const selectedCheckboxes = Array.from(orderCheckboxes).filter(cb => cb.checked && cb.closest('tr').style.display !== 'none');
        const isCreditValid = updateCreditLimitDisplay(currentTotalDpp);
        submitBtn.disabled = (selectedCheckboxes.length === 0 || !vendorSelect.value || !isInvoiceFileValid || !isCreditValid);
    }

    function validateInvoiceFile() {
        if (!invoiceFileInput) {
            isInvoiceFileValid = true;
            updateSubmitButtonState();
            return;
        }

        const file = invoiceFileInput.files && invoiceFileInput.files[0];

        if (!file) {
            isInvoiceFileValid = true;
            invoiceFileInput.classList.remove('is-invalid');
            if (invoiceFileWarning) invoiceFileWarning.classList.add('d-none');
            if (invoiceFileInfo) invoiceFileInfo.classList.add('d-none');
            updateSubmitButtonState();
            return;
        }

        if (file.size > MAX_INVOICE_SIZE_BYTES) {
            isInvoiceFileValid = false;
            invoiceFileInput.classList.add('is-invalid');
            if (invoiceFileWarningText) {
                invoiceFileWarningText.textContent = 'Ukuran file melebihi batas maksimal 10 MB. Silakan kompres file atau pilih file lain.';
            }
            if (invoiceFileWarning) invoiceFileWarning.classList.remove('d-none');
            if (invoiceFileInfo) invoiceFileInfo.classList.add('d-none');
            updateSubmitButtonState();
            return;
        }

        isInvoiceFileValid = true;
        invoiceFileInput.classList.remove('is-invalid');
        if (invoiceFileWarning) invoiceFileWarning.classList.add('d-none');
        if (invoiceFileName) invoiceFileName.textContent = file.name;
        if (invoiceFileSize) invoiceFileSize.textContent = formatFileSize(file.size);
        if (invoiceFileInfo) invoiceFileInfo.classList.remove('d-none');
        updateSubmitButtonState();
    }

    function getOrderDppValue(orderId, fallbackAmount) {
        const inputEl = document.getElementById('dpp_input_' + orderId);
        if (!inputEl) {
            return parseFloat(fallbackAmount) || 0;
        }
        const val = parseFloat(inputEl.value);
        if (isNaN(val) || val < 0) {
            return 0;
        }
        return Math.round(val * 100) / 100;
    }

    function filterOrdersByVendor() {
        const selectedVendor = vendorSelect.value;
        let visibleCount = 0;

        selectAllCheckbox.checked = false;
        currentTotalDpp = 0;

        if (!selectedVendor) {
            if (noVendorRow) noVendorRow.style.display = '';
            if (noOrdersForVendorRow) noOrdersForVendorRow.style.display = 'none';
            selectAllCheckbox.disabled = true;
            vendorFilterHint.innerHTML = '<i class="bi bi-info-circle me-1"></i> Silakan pilih Vendor di sebelah kiri terlebih dahulu.';
            orderCheckboxes.forEach(cb => {
                cb.closest('tr').style.display = 'none';
                cb.checked = false;
            });
        } else {
            if (noVendorRow) noVendorRow.style.display = 'none';
            orderCheckboxes.forEach(cb => {
                const tr = cb.closest('tr');
                if (cb.dataset.vendorId === selectedVendor) {
                    tr.style.display = '';
                    visibleCount++;
                } else {
                    tr.style.display = 'none';
                    cb.checked = false;
                }
            });

            if (visibleCount === 0) {
                if (noOrdersForVendorRow) noOrdersForVendorRow.style.display = '';
                selectAllCheckbox.disabled = true;
                vendorFilterHint.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i> Tidak ada Travel Order tersedia untuk vendor ini.</span>';
            } else {
                if (noOrdersForVendorRow) noOrdersForVendorRow.style.display = 'none';
                selectAllCheckbox.disabled = false;
                vendorFilterHint.innerHTML = `<span class="text-success"><i class="bi bi-check-circle me-1"></i> Tersedia ${visibleCount} Travel Order siap diajukan.</span>`;
            }
        }

        recalculateTotals();
    }

    function recalculateTotals() {
        const selectedCheckboxes = Array.from(orderCheckboxes).filter(cb => cb.checked && cb.closest('tr').style.display !== 'none');
        let totalDpp = 0;
        let breakdownHtml = '';

        if (selectedCheckboxes.length === 0) {
            currentTotalDpp = 0;
            breakdownBody.innerHTML = `
                <tr>
                    <td colspan="2" class="text-center py-3 text-muted fst-italic">
                        Belum ada Travel Order yang dipilih.
                    </td>
                </tr>
            `;
            displayTotalDpp.textContent = 'Rp 0';
            displayVatAmount.textContent = 'Rp 0';
            displayTotalExpenses.textContent = 'Rp 0';
            selectedCountBadge.textContent = '0 Order Dipilih';
            updateSubmitButtonState();
            return;
        }

        selectedCheckboxes.forEach(cb => {
            const orderId = cb.value;
            const amount = getOrderDppValue(orderId, cb.dataset.originalAmount);
            totalDpp = Math.round((totalDpp + amount) * 100) / 100;
            breakdownHtml += `
                <tr>
                    <td>
                        <span class="fw-bold font-monospace">${cb.dataset.orderNumber}</span>
                    </td>
                    <td class="text-end font-monospace">${formatRupiah(amount)}</td>
                </tr>
            `;
        });

        currentTotalDpp = totalDpp;

        // VAT Calculation: Decimal rounded
        const vatAmount = Math.round(totalDpp * vatRate * 100) / 100;
        const totalExpenses = Math.round((totalDpp + vatAmount) * 100) / 100;

        breakdownBody.innerHTML = breakdownHtml;
        displayTotalDpp.textContent = formatRupiah(totalDpp);
        displayVatAmount.textContent = formatRupiah(vatAmount);
        displayTotalExpenses.textContent = formatRupiah(totalExpenses);
        selectedCountBadge.textContent = `${selectedCheckboxes.length} Order Dipilih`;

        updateSubmitButtonState();
    }

    vendorSelect.addEventListener('change', filterOrdersByVendor);

    selectAllCheckbox.addEventListener('change', function() {
        const selectedVendor = vendorSelect.value;
        orderCheckboxes.forEach(cb => {
            if (cb.dataset.vendorId === selectedVendor) {
                cb.checked = selectAllCheckbox.checked;
            }
        });
        recalculateTotals();
    });

    orderCheckboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            const selectedVendor = vendorSelect.value;
            const visibleCheckboxes = Array.from(orderCheckboxes).filter(c => c.dataset.vendorId === selectedVendor);
            const allChecked = visibleCheckboxes.length > 0 && visibleCheckboxes.every(c => c.checked);
            selectAllCheckbox.checked = allChecked;
            recalculateTotals();
        });
    });

    dppInputs.forEach(input => {
        input.addEventListener('input', recalculateTotals);
        input.addEventListener('change', recalculateTotals);
    });

    if (invoiceFileInput) {
        invoiceFileInput.addEventListener('change', validateInvoiceFile);
    }

    if (rfpForm) {
        rfpForm.addEventListener('submit', function(e) {
            validateInvoiceFile();
            if (!isInvoiceFileValid) {
                e.preventDefault();
            }
        });
    }

    document.getElementById('rfp_number').addEventListener('input', recalculateTotals);
    document.getElementById('invoice_number').addEventListener('input', recalculateTotals);

    // Initial run on page load
    if (vendorSelect.value) {
        filterOrdersByVendor();
    }
});
</script>
@endsection
