{{-- Travel Finance Dashboard (UNSLOP Enterprise Redesign) --}}
@php
    $kpi = $financeData['kpi'] ?? null;
    $periodMeta = $financeData['period_meta'] ?? null;
    $currentPreset = $periodMeta['preset'] ?? 'this_year';
    $trend = $financeData['trend'] ?? null;
    $costCenterData = $financeData['cost_center_breakdown'] ?? null;
@endphp

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
@endpush

<style>
    #travel-finance-dashboard-section {
        --ed-surface: #FFFFFF;
        --ed-surface-muted: #F8FAFC;
        --ed-border: #E2E8F0;
        --ed-border-strong: #CBD5E1;
        --ed-navy: #142B4A;
        --ed-action: #2563EB;
        --ed-action-hover: #1D4ED8;
        --ed-text-primary: #0F172A;
        --ed-text-secondary: #475569;
        --ed-text-muted: #64748B;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ed-text-primary);
        max-width: 1440px;
    }

    #travel-finance-dashboard-section .fd-num {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
        white-space: nowrap;
    }

    #travel-finance-dashboard-section .fd-header-wrap {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 18px;
    }

    #travel-finance-dashboard-section .fd-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 4px;
    }

    #travel-finance-dashboard-section .fd-section-title {
        font-size: 20px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.25;
    }

    #travel-finance-dashboard-section .fd-access-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        white-space: nowrap;
    }

    #travel-finance-dashboard-section .fd-section-subtitle {
        font-size: 13.5px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    /* Filter group */
    #travel-finance-dashboard-section .fd-filter-group {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    #travel-finance-dashboard-section .fd-control {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 36px;
        padding: 0 12px;
        background: var(--ed-surface);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        font-size: 13px;
        line-height: 1;
        color: var(--ed-text-primary);
        white-space: nowrap;
    }

    #travel-finance-dashboard-section .fd-control .bi {
        font-size: 14px;
        line-height: 1;
        flex-shrink: 0;
    }

    #travel-finance-dashboard-section .fd-control-range {
        color: var(--ed-text-secondary);
        font-weight: 500;
        font-size: 12.5px;
        background: var(--ed-surface-muted);
        border-color: var(--ed-border);
    }

    #travel-finance-dashboard-section .fd-control-range .bi {
        color: var(--ed-text-muted);
    }

    #travel-finance-dashboard-section .fd-control-btn {
        font-weight: 500;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease;
    }

    #travel-finance-dashboard-section .fd-control-btn:hover,
    #travel-finance-dashboard-section .fd-control-btn:focus {
        border-color: #94A3B8;
        background: var(--ed-surface-muted);
    }

    #travel-finance-dashboard-section .fd-control-btn::after {
        margin-left: 4px;
        vertical-align: 0.15em;
    }

    #travel-finance-dashboard-section .fd-dropdown-menu .dropdown-item {
        padding: 6px 14px;
        font-size: 13px;
    }

    #travel-finance-dashboard-section .fd-subform-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        padding: 10px 14px;
        margin-bottom: 16px;
    }

    #travel-finance-dashboard-section .fd-gap-sm { gap: 6px; }

    /* KPI Summary Cards */
    #travel-finance-dashboard-section .finance-stat-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        padding: 16px 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color 150ms ease;
    }

    #travel-finance-dashboard-section .finance-stat-card:hover {
        border-color: var(--ed-border-strong);
    }

    #travel-finance-dashboard-section .finance-stat-title {
        font-size: 12px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        line-height: 1.3;
        white-space: nowrap;
    }

    #travel-finance-dashboard-section .finance-icon-box {
        width: 30px;
        height: 30px;
        border-radius: 7px;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }

    #travel-finance-dashboard-section .finance-stat-value {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-feature-settings: "tnum";
        font-variant-numeric: tabular-nums;
        font-size: 18px;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #travel-finance-dashboard-section .finance-stat-subtext {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        line-height: 1.4;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Panel Cards (Expense Trend & Cost Center Breakdown) */
    #travel-finance-dashboard-section .finance-panel-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        padding: 18px 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    #travel-finance-dashboard-section .fd-panel-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    #travel-finance-dashboard-section .fd-panel-subtitle {
        font-size: 12px;
        color: var(--ed-text-muted);
        margin: 2px 0 0;
        line-height: 1.4;
    }

    #travel-finance-dashboard-section .fd-meta-chip {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        font-size: 11.5px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        white-space: nowrap;
    }

    #travel-finance-dashboard-section .fd-chart-wrap {
        position: relative;
        flex: 1 1 auto;
        min-height: 270px;
        width: 100%;
    }

    #travel-finance-dashboard-section .fd-panel-footnote {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #F1F5F9;
        font-size: 11.5px;
        color: var(--ed-text-muted);
        line-height: 1.45;
    }

    /* Cost Center Table */
    #travel-finance-dashboard-section .fd-cc-scroll {
        max-height: 360px;
        overflow-x: auto;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }

    #travel-finance-dashboard-section .fd-cc-table {
        table-layout: fixed;
        width: 100%;
        min-width: 0;
        margin-bottom: 0;
    }

    #travel-finance-dashboard-section .table-finance-minimal th {
        font-size: 11.5px;
        font-weight: 600;
        color: var(--ed-text-secondary);
        background: var(--ed-surface-muted);
        border-top: none;
        border-bottom: 1px solid var(--ed-border);
        padding: 9px 8px;
        white-space: nowrap;
    }

    #travel-finance-dashboard-section .table-finance-minimal td {
        font-size: 12.5px;
        padding: 10px 8px;
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    #travel-finance-dashboard-section .fd-cc-table th:first-child,
    #travel-finance-dashboard-section .fd-cc-table td:first-child { padding-left: 4px; }
    #travel-finance-dashboard-section .fd-cc-table th:last-child,
    #travel-finance-dashboard-section .fd-cc-table td:last-child { padding-right: 4px; }

    #travel-finance-dashboard-section .fd-cc-name {
        font-weight: 500;
        color: var(--ed-text-primary);
        overflow-wrap: anywhere;
        line-height: 1.35;
    }

    #travel-finance-dashboard-section .fd-share {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    #travel-finance-dashboard-section .fd-share-track {
        flex: 1 1 auto;
        min-width: 24px;
        height: 6px;
        background: #EEF2F6;
        border-radius: 999px;
        overflow: hidden;
    }

    #travel-finance-dashboard-section .fd-share-fill {
        height: 100%;
        background: var(--ed-action);
        border-radius: 999px;
    }

    #travel-finance-dashboard-section .fd-share-pct {
        flex: 0 0 auto;
        min-width: 46px;
        text-align: right;
        font-size: 11.5px;
        font-weight: 600;
        color: var(--ed-text-secondary);
    }

    #travel-finance-dashboard-section .fd-cc-table tfoot td {
        border-top: 1px solid var(--ed-border);
        border-bottom: none;
        padding-top: 11px;
        padding-bottom: 4px;
        font-weight: 600;
        color: var(--ed-navy);
    }

    @media (max-width: 575.98px) {
        #travel-finance-dashboard-section .fd-filter-group {
            width: 100%;
        }
        #travel-finance-dashboard-section .fd-control {
            width: 100%;
            justify-content: space-between;
        }
        #travel-finance-dashboard-section .fd-filter-group .dropdown {
            width: 100%;
        }
        #travel-finance-dashboard-section .fd-cc-table {
            min-width: 400px;
        }
    }
</style>

<div id="travel-finance-dashboard-section" class="mb-4">
    {{-- Top Header & Compact Single Dropdown Period Filter --}}
    <div class="fd-header-wrap">
        <div>
            <div class="fd-title-row">
                <h2 class="fd-section-title">Travel Finance Dashboard</h2>
                <span class="fd-access-chip">
                    <i class="bi bi-shield-lock text-primary"></i>
                    <span>Finance &amp; Executive Access</span>
                </span>
            </div>
            <p class="fd-section-subtitle">
                Corporate travel expense monitoring, vendor payables, and project allocations.
            </p>
        </div>

        {{-- Integrated filter group: [ date range ] [ period dropdown ] --}}
        <div class="fd-filter-group">
            @if($periodMeta)
                <div class="fd-control fd-control-range fd-num" aria-label="Rentang tanggal aktif">
                    <i class="bi bi-calendar-event" aria-hidden="true"></i>
                    <span>{{ \Carbon\Carbon::parse($periodMeta['start_date'])->format('d M Y') }} – {{ \Carbon\Carbon::parse($periodMeta['end_date'])->format('d M Y') }}</span>
                </div>
            @endif

            <div class="dropdown">
                <button class="fd-control fd-control-btn dropdown-toggle"
                        type="button" id="periodDropdownMenu" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-calendar3 text-primary" aria-hidden="true"></i>
                    <span>
                        @if($currentPreset === 'all')
                            Semua Periode
                        @elseif($currentPreset === 'this_year')
                            Tahun Ini ({{ $periodMeta['year'] ?? date('Y') }})
                        @elseif($currentPreset === 'monthly')
                            Bulanan ({{ \Carbon\Carbon::parse($periodMeta['start_date'])->translatedFormat('M Y') }})
                        @elseif($currentPreset === 'weekly')
                            Mingguan
                        @elseif($currentPreset === 'daily')
                            Harian ({{ \Carbon\Carbon::parse($periodMeta['start_date'])->format('d M Y') }})
                        @else
                            {{ $periodMeta['label'] ?? 'Pilih Periode' }}
                        @endif
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end fd-dropdown-menu shadow-sm border py-1" aria-labelledby="periodDropdownMenu" style="min-width: 200px;">
                    <li><h6 class="dropdown-header text-uppercase text-muted" style="font-size: 0.68rem; letter-spacing: 0.04em;">Periode Laporan</h6></li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center justify-content-between {{ $currentPreset === 'all' ? 'active' : '' }}"
                           href="{{ route('dashboard', ['finance_period' => 'all']) }}">
                            <span><i class="bi bi-globe me-2 text-muted"></i>All</span>
                            @if($currentPreset === 'all') <i class="bi bi-check2"></i> @endif
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center justify-content-between {{ $currentPreset === 'this_year' ? 'active' : '' }}"
                           href="{{ route('dashboard', ['finance_period' => 'this_year']) }}">
                            <span><i class="bi bi-calendar4-range me-2 text-muted"></i>This Year</span>
                            @if($currentPreset === 'this_year') <i class="bi bi-check2"></i> @endif
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center justify-content-between {{ $currentPreset === 'monthly' ? 'active' : '' }}"
                           href="#" onclick="event.preventDefault(); showPeriodSubform('monthly');">
                            <span><i class="bi bi-calendar-month me-2 text-muted"></i>Monthly</span>
                            @if($currentPreset === 'monthly') <i class="bi bi-check2"></i> @endif
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center justify-content-between {{ $currentPreset === 'weekly' ? 'active' : '' }}"
                           href="#" onclick="event.preventDefault(); showPeriodSubform('weekly');">
                            <span><i class="bi bi-calendar-week me-2 text-muted"></i>Weekly</span>
                            @if($currentPreset === 'weekly') <i class="bi bi-check2"></i> @endif
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center justify-content-between {{ $currentPreset === 'daily' ? 'active' : '' }}"
                           href="#" onclick="event.preventDefault(); showPeriodSubform('daily');">
                            <span><i class="bi bi-calendar-day me-2 text-muted"></i>Daily</span>
                            @if($currentPreset === 'daily') <i class="bi bi-check2"></i> @endif
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Interactive Sub-Selectors for Monthly, Weekly, Daily --}}
    <div id="periodSubformMonthly" class="fd-subform-card {{ $currentPreset === 'monthly' ? '' : 'd-none' }}">
        <form action="{{ route('dashboard') }}" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="finance_period" value="monthly">
            <div class="col-auto">
                <span class="small text-muted fw-semibold"><i class="bi bi-calendar-month me-1"></i>Pilih Bulan:</span>
            </div>
            <div class="col-auto">
                <input type="month" name="finance_month" class="form-control form-control-sm"
                       value="{{ $periodMeta['month'] ?? date('Y-m') }}" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">Terapkan</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="hideAllPeriodSubforms()">Tutup</button>
            </div>
        </form>
    </div>

    <div id="periodSubformWeekly" class="fd-subform-card {{ $currentPreset === 'weekly' ? '' : 'd-none' }}">
        <form action="{{ route('dashboard') }}" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="finance_period" value="weekly">
            <div class="col-auto">
                <span class="small text-muted fw-semibold"><i class="bi bi-calendar-week me-1"></i>Pilih Minggu:</span>
            </div>
            <div class="col-auto">
                <input type="week" name="finance_week" class="form-control form-control-sm"
                       value="{{ $periodMeta['week'] ?? date('o-\WW') }}" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">Terapkan</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="hideAllPeriodSubforms()">Tutup</button>
            </div>
        </form>
    </div>

    <div id="periodSubformDaily" class="fd-subform-card {{ $currentPreset === 'daily' ? '' : 'd-none' }}">
        <form action="{{ route('dashboard') }}" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="finance_period" value="daily">
            <div class="col-auto">
                <span class="small text-muted fw-semibold"><i class="bi bi-calendar-day me-1"></i>Pilih Tanggal:</span>
            </div>
            <div class="col-auto">
                <input type="date" name="finance_date" class="form-control form-control-sm"
                       value="{{ $periodMeta['date'] ?? date('Y-m-d') }}" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">Terapkan</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="hideAllPeriodSubforms()">Tutup</button>
            </div>
        </form>
    </div>

    @if(isset($financeData['filter_error']))
        <div class="alert alert-warning py-2 px-3 mb-3 small d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill text-warning"></i>
            <span>{{ $financeData['filter_error'] }}</span>
        </div>
    @endif

    {{-- ========================================================= --}}
    {{-- 5 KPI CARDS ROW (UNSLOP Enterprise Redesign)              --}}
    {{-- ========================================================= --}}
    <div class="row g-3 mb-4">
        {{-- Card 1: Total Invoiced Expenses --}}
        <div class="col-12 col-sm-6 col-xl">
            <div class="finance-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="finance-stat-title">Total Invoiced</span>
                    <div class="finance-icon-box text-primary">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
                <div>
                    <div class="finance-stat-value text-dark" id="finance-kpi-total-invoiced">
                        @if($kpi)
                            Rp&nbsp;{{ number_format($kpi['total_invoiced'], 0, ',', '.') }}
                        @else
                            Rp&nbsp;0
                        @endif
                    </div>
                    <div class="finance-stat-subtext mt-1">
                        Unpaid &amp; Paid (rfp_date)
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Paid Expenses --}}
        <div class="col-12 col-sm-6 col-xl">
            <div class="finance-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="finance-stat-title">Paid Expenses</span>
                    <div class="finance-icon-box text-success">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <div>
                    <div class="finance-stat-value text-success" id="finance-kpi-paid-expenses">
                        @if($kpi)
                            Rp&nbsp;{{ number_format($kpi['paid_expenses'], 0, ',', '.') }}
                        @else
                            Rp&nbsp;0
                        @endif
                    </div>
                    <div class="finance-stat-subtext mt-1">
                        Kas Keluar (paid_at)
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 3: Current Outstanding Payables --}}
        <div class="col-12 col-sm-6 col-xl">
            <div class="finance-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="finance-stat-title">Current Outstanding</span>
                    <div class="finance-icon-box text-danger">
                        <i class="bi bi-exclamation-octagon"></i>
                    </div>
                </div>
                <div>
                    <div class="finance-stat-value text-danger" id="finance-kpi-current-outstanding">
                        @if($kpi)
                            Rp&nbsp;{{ number_format($kpi['current_outstanding'], 0, ',', '.') }}
                        @else
                            Rp&nbsp;0
                        @endif
                    </div>
                    <div class="finance-stat-subtext mt-1">
                        Seluruh RFP Unpaid saat ini
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 4: Historical Outstanding Payables --}}
        <div class="col-12 col-sm-6 col-xl">
            <div class="finance-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="finance-stat-title">Outstanding (Cut-off)</span>
                    <div class="finance-icon-box" style="color: #B45309;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
                <div>
                    <div class="finance-stat-value text-dark" id="finance-kpi-historical-outstanding">
                        @if($kpi)
                            Rp&nbsp;{{ number_format($kpi['historical_outstanding'], 0, ',', '.') }}
                        @else
                            Rp&nbsp;0
                        @endif
                    </div>
                    <div class="finance-stat-subtext mt-1">
                        Per {{ \Carbon\Carbon::parse($periodMeta['end_date'])->format('d M Y') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 5: Total VAT (PPN) --}}
        <div class="col-12 col-sm-6 col-xl">
            <div class="finance-stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="finance-stat-title">Total VAT (PPN)</span>
                    <div class="finance-icon-box text-secondary">
                        <i class="bi bi-percent"></i>
                    </div>
                </div>
                <div>
                    <div class="finance-stat-value text-secondary" id="finance-kpi-vat">
                        @if($kpi)
                            Rp&nbsp;{{ number_format($kpi['total_vat'], 0, ',', '.') }}
                        @else
                            Rp&nbsp;0
                        @endif
                    </div>
                    <div class="finance-stat-subtext mt-1">
                        PPN Masukan Terverifikasi
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- EXPENSE ANALYTICS & COST CENTER ROW                       --}}
    {{-- ========================================================= --}}
    <div class="row g-3 mb-4">
        {{-- Component A: Expense Trend --}}
        <div class="col-12 col-lg-7">
            <div class="finance-panel-card h-100 d-flex flex-column">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h3 class="fd-panel-title">Expense Trend</h3>
                        <p class="fd-panel-subtitle">
                            Perbandingan <strong>Paid – Payment Date</strong> (<code>paid_at</code>) vs <strong>Unpaid – Invoice Date</strong> (<code>rfp_date</code>)
                        </p>
                    </div>
                    <span class="fd-meta-chip fd-num">
                        Agregasi: {{ ucfirst($periodMeta['granularity'] ?? 'month') }}
                    </span>
                </div>

                {{-- Chart Canvas Container --}}
                <div class="fd-chart-wrap">
                    <canvas id="travelFinanceExpenseTrendChart"></canvas>
                </div>

                {{-- Subtle Informational Note --}}
                <div class="fd-panel-footnote">
                    <i class="bi bi-info-circle" style="margin-top: 2px; flex-shrink: 0;"></i>
                    <span>Kedua seri menggunakan basis tanggal berbeda (arus kas keluar vs tagihan belum lunas). Total nominal tidak merepresentasikan total invoice terbit bulanan.</span>
                </div>
            </div>
        </div>

        {{-- Component B: Cost Center Breakdown --}}
        <div class="col-12 col-lg-5">
            <div class="finance-panel-card h-100 d-flex flex-column">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h3 class="fd-panel-title">Cost Center Breakdown</h3>
                        <p class="fd-panel-subtitle">Distribusi DPP per Project / HO</p>
                    </div>
                    <span class="fd-meta-chip">DPP Murni (No VAT)</span>
                </div>

                {{-- Minimalist Table --}}
                <div class="table-responsive fd-cc-scroll flex-grow-1">
                    <table class="table table-finance-minimal fd-cc-table align-middle mb-0">
                        <colgroup>
                            <col style="width: 40%;">
                            <col style="width: 28%;">
                            <col style="width: 32%;">
                        </colgroup>
                        <thead class="sticky-top">
                            <tr>
                                <th>Cost Center</th>
                                <th class="text-end">Total DPP</th>
                                <th class="text-end">Porsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($costCenterData && count($costCenterData['items']) > 0)
                                @foreach($costCenterData['items'] as $item)
                                    <tr>
                                        <td class="fd-cc-name">
                                            {{ $item['cost_center'] }}
                                        </td>
                                        <td class="text-end fd-num fw-medium text-dark">
                                            Rp&nbsp;{{ number_format($item['total_dpp'], 0, ',', '.') }}
                                        </td>
                                        <td class="text-end">
                                            <div class="fd-share">
                                                <div class="fd-share-track">
                                                    <div class="fd-share-fill" role="progressbar"
                                                         style="width: {{ $item['percentage'] }}%;"
                                                         aria-valuenow="{{ $item['percentage'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                                <span class="fd-share-pct fd-num">{{ number_format($item['percentage'], 2) }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-4 d-block text-secondary opacity-50 mb-1"></i>
                                        <span class="small">Tidak ada alokasi biaya pada periode ini.</span>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                        @if($costCenterData && count($costCenterData['items']) > 0)
                            <tfoot>
                                <tr>
                                    <td>Total Terdistribusi</td>
                                    <td class="text-end text-primary fd-num">
                                        Rp&nbsp;{{ number_format($costCenterData['total_dpp'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-end fd-num">100.00%</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                {{-- Discrepancy Note if any --}}
                @if($costCenterData && $costCenterData['discrepancy'] > 0)
                    <div class="mt-2 pt-2 border-top d-flex align-items-center fd-gap-sm text-warning" style="font-size: 11.5px;">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>Selisih Unallocated: Rp&nbsp;{{ number_format($costCenterData['discrepancy'], 0, ',', '.') }} (RFP tanpa detail Order)</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    function showPeriodSubform(type) {
        hideAllPeriodSubforms();
        const el = document.getElementById('periodSubform' + type.charAt(0).toUpperCase() + type.slice(1));
        if (el) {
            el.classList.remove('d-none');
        }
    }

    function hideAllPeriodSubforms() {
        ['Monthly', 'Weekly', 'Daily'].forEach(function(t) {
            const el = document.getElementById('periodSubform' + t);
            if (el) el.classList.add('d-none');
        });
    }
</script>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const trendCanvas = document.getElementById('travelFinanceExpenseTrendChart');
        if (!trendCanvas) return;

        const trendData = @json($trend ?? ['labels' => [], 'paid_series' => [], 'unpaid_series' => []]);

        new Chart(trendCanvas, {
            type: 'bar',
            data: {
                labels: trendData.labels || [],
                datasets: [
                    {
                        label: 'Paid – Payment Date',
                        data: trendData.paid_series || [],
                        backgroundColor: '#10b981',
                        borderRadius: 4,
                        maxBarThickness: 28,
                    },
                    {
                        label: 'Unpaid – Invoice Date',
                        data: trendData.unpaid_series || [],
                        backgroundColor: '#f43f5e',
                        borderRadius: 4,
                        maxBarThickness: 28,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 10,
                            boxHeight: 10,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 12,
                            font: {
                                size: 11.5,
                                family: "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif"
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 10,
                        titleFont: { size: 12, weight: '600' },
                        bodyFont: { size: 11.5 },
                        cornerRadius: 6,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: { size: 11 },
                            color: '#64748B'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#F1F5F9',
                            drawBorder: false
                        },
                        ticks: {
                            font: { size: 11 },
                            color: '#64748B',
                            callback: function(value) {
                                if (value >= 1000000000) {
                                    return (value / 1000000000).toFixed(1) + ' M';
                                } else if (value >= 1000000) {
                                    return (value / 1000000).toFixed(0) + ' Jt';
                                }
                                return value;
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
