@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')

<style>

    .activity-icon {
        width: 40px;
        height: 40px;

        min-width: 40px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 50%;
    }

    .admin-dashboard-shell {
        --ed-bg: #F4F6F9;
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

    .admin-dashboard-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-variant-numeric: tabular-nums;
    }

    .admin-dashboard-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin-bottom: 10px;
    }

    .admin-dashboard-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .admin-dashboard-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    .admin-dashboard-shell .ed-page-title {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ed-navy);
        margin: 0 0 4px;
        line-height: 1.25;
    }

    .admin-dashboard-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        margin: 0;
    }

    .admin-dashboard-shell .ed-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .admin-dashboard-shell .ed-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        font-size: 13px;
        font-weight: 500;
        line-height: 1;
        border-radius: 8px;
        border: 1px solid transparent;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .admin-dashboard-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .admin-dashboard-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .admin-dashboard-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .admin-dashboard-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .admin-dashboard-shell .ed-kpi-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        padding: 18px 20px;
        height: 100%;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .admin-dashboard-shell .ed-kpi-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }

    .admin-dashboard-shell .ed-kpi-label {
        font-size: 12.5px;
        font-weight: 500;
        color: var(--ed-text-secondary);
    }

    .admin-dashboard-shell .ed-kpi-icon {
        width: 30px;
        height: 30px;
        border-radius: 7px;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        color: var(--ed-navy);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .admin-dashboard-shell .ed-kpi-value {
        font-size: 26px;
        font-weight: 600;
        color: var(--ed-navy);
        line-height: 1.2;
        margin-bottom: 6px;
    }

    .admin-dashboard-shell .ed-kpi-meta {
        font-size: 12px;
        color: var(--ed-text-muted);
        line-height: 1.4;
    }

    .admin-dashboard-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .admin-dashboard-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .admin-dashboard-shell .ed-card-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .admin-dashboard-shell .ed-card-subtitle {
        font-size: 12.5px;
        color: var(--ed-text-muted);
        margin: 2px 0 0;
    }

    .admin-dashboard-shell .ed-card-body {
        padding: 20px;
        flex: 1 1 auto;
    }

    .admin-dashboard-shell .ed-chart-box {
        position: relative;
        height: 290px;
        width: 100%;
    }

    .admin-dashboard-shell .ed-link-quiet {
        font-size: 12.5px;
        font-weight: 500;
        color: var(--ed-action);
        text-decoration: none;
        white-space: nowrap;
    }

    .admin-dashboard-shell .ed-link-quiet:hover {
        text-decoration: underline;
    }

    .admin-dashboard-shell .ed-meta-chip {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        font-size: 11.5px;
        font-weight: 500;
        color: var(--ed-text-secondary);
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
    }

    .admin-dashboard-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .admin-dashboard-shell .ed-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .admin-dashboard-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 10px 14px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
    }

    .admin-dashboard-shell .ed-table tbody td {
        padding: 11px 14px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .admin-dashboard-shell .ed-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .admin-dashboard-shell .ed-table tbody tr:hover td {
        background: #F8FAFC;
    }

    .admin-dashboard-shell .ed-user-link {
        font-weight: 500;
        color: var(--ed-text-primary);
        text-decoration: none;
    }

    .admin-dashboard-shell .ed-user-link:hover {
        color: var(--ed-action);
        text-decoration: underline;
    }

    .admin-dashboard-shell .ed-role-chip {
        display: inline-block;
        font-size: 11.5px;
        font-weight: 500;
        color: #334155;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 5px;
        padding: 2px 7px;
        white-space: nowrap;
    }

    .admin-dashboard-shell .ed-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 500;
        white-space: nowrap;
    }

    .admin-dashboard-shell .ed-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
    }

    .admin-dashboard-shell .ed-status-active {
        background: #ECFDF5;
        color: #15803D;
        border: 1px solid #BBF7D0;
    }

    .admin-dashboard-shell .ed-status-active .ed-status-dot {
        background: #16A34A;
    }

    .admin-dashboard-shell .ed-status-inactive {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        border: 1px solid var(--ed-border);
    }

    .admin-dashboard-shell .ed-status-inactive .ed-status-dot {
        background: #94A3B8;
    }

    .admin-dashboard-shell .ed-status-warning {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
    }

    .admin-dashboard-shell .ed-status-warning .ed-status-dot {
        background: #D97706;
    }

    .admin-dashboard-shell .ed-status-info {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
    }

    .admin-dashboard-shell .ed-status-info .ed-status-dot {
        background: #2563EB;
    }

    .hrd-dashboard-shell .ed-op-list {
        display: flex;
        flex-direction: column;
    }

    .hrd-dashboard-shell .ed-op-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 20px;
        border-bottom: 1px solid #F1F5F9;
        text-decoration: none;
        color: inherit;
        transition: background-color 150ms ease;
    }

    .hrd-dashboard-shell .ed-op-row:last-child {
        border-bottom: 0;
    }

    .hrd-dashboard-shell .ed-op-row:hover {
        background: #F8FAFC;
    }

    .hrd-dashboard-shell .ed-op-title {
        font-size: 13.5px;
        font-weight: 500;
        color: var(--ed-text-primary);
        line-height: 1.35;
    }

    .hrd-dashboard-shell .ed-op-sub {
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-top: 2px;
    }

    .admin-dashboard-shell .ed-activity-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 20px;
        border-bottom: 1px solid #F1F5F9;
        text-decoration: none;
        color: inherit;
        transition: background-color 150ms ease;
    }

    .admin-dashboard-shell .ed-activity-item:last-child {
        border-bottom: 0;
    }

    .admin-dashboard-shell .ed-activity-item:hover {
        background: #F8FAFC;
    }

    .admin-dashboard-shell .ed-activity-top {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 3px;
    }

    .admin-dashboard-shell .ed-activity-actor {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-text-primary);
    }

    .admin-dashboard-shell .ed-action-chip {
        font-size: 11px;
        font-weight: 500;
        color: var(--ed-navy);
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 4px;
        padding: 1px 6px;
    }

    .admin-dashboard-shell .ed-activity-desc {
        font-size: 12.5px;
        color: var(--ed-text-secondary);
        line-height: 1.4;
    }

    .admin-dashboard-shell .ed-activity-time {
        font-size: 11.5px;
        color: var(--ed-text-muted);
        white-space: nowrap;
        flex-shrink: 0;
    }

    .admin-dashboard-shell .ed-empty-inline {
        padding: 36px 20px;
        text-align: center;
        font-size: 13px;
        color: var(--ed-text-muted);
    }

    @media (max-width: 575.98px) {
        .admin-dashboard-shell .ed-header-actions {
            width: 100%;
        }
        .admin-dashboard-shell .ed-header-actions .ed-btn {
            flex: 1 1 auto;
        }
        .admin-dashboard-shell .ed-activity-item {
            flex-direction: column;
            gap: 4px;
        }
    }

</style>

@endpush

@section('content')

    @if(auth()->user()?->hasRole('System Administrator') && !empty($adminData))
        @include('dashboard._admin_section')
    @elseif(auth()->user()?->hasRole('HRD') && !empty($hrdData) && !auth()->user()?->can('travel.finance-dashboard-view'))
        @include('dashboard._hrd_section')
    @else
        <!-- Page Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom" style="border-color: #E2E8F0 !important;">

            <div>
                <h1 class="page-title mb-1" style="color: #142B4A; font-size: 22px; font-weight: 700;">Dashboard</h1>

                <p class="page-description mb-0" style="color: #64748B; font-size: 13.5px;">
                    Overview of your organization's information and activities.
                </p>
            </div>

            <div class="text-muted small" style="font-size: 12.5px;">
                <i class="bi bi-calendar3 me-1"></i>
                {{ now()->format('F Y') }}
            </div>

        </div>
    @endif

    {{-- Travel Finance Dashboard Section (Visible only to users with travel.finance-dashboard-view) --}}
    @if(auth()->user()?->can('travel.finance-dashboard-view') && !empty($financeData))
        @include('dashboard._finance_section')
    @endif

    {{-- GENERAL DASHBOARD WIDGETS (Hidden for role Finance, System Administrator, and dedicated HRD Dashboard) --}}
    @unless(auth()->user()?->hasAnyRole(['Finance', 'System Administrator']) || (auth()->user()?->hasRole('HRD') && !empty($hrdData) && !auth()->user()?->can('travel.finance-dashboard-view')))
    <!-- ========================================================= -->
    <!-- KPI CARDS -->
    <!-- ========================================================= -->

    <div class="row g-4 mb-4">

        <!-- Employees -->
        <div class="col-12 col-sm-6 col-xl-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>

                            <p class="text-muted small mb-2">
                                Total Employees
                            </p>

                            <h3 class="fw-bold mb-2">
                                248
                            </h3>

                            <span class="text-success small">
                                <i class="bi bi-arrow-up"></i>
                                8.2%
                            </span>

                            <span class="text-muted small">
                                vs last month
                            </span>

                        </div>

                        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3">

                            <i class="bi bi-people fs-4"></i>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- Projects -->
        <div class="col-12 col-sm-6 col-xl-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>

                            <p class="text-muted small mb-2">
                                Active Projects
                            </p>

                            <h3 class="fw-bold mb-2">
                                36
                            </h3>

                            <span class="text-success small">
                                <i class="bi bi-arrow-up"></i>
                                4.5%
                            </span>

                            <span class="text-muted small">
                                vs last month
                            </span>

                        </div>

                        <div class="bg-success bg-opacity-10 text-success rounded-3 p-3">

                            <i class="bi bi-building fs-4"></i>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- Requests -->
        <div class="col-12 col-sm-6 col-xl-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>

                            <p class="text-muted small mb-2">
                                Pending Requests
                            </p>

                            <h3 class="fw-bold mb-2">
                                42
                            </h3>

                            <span class="text-danger small">
                                <i class="bi bi-arrow-down"></i>
                                5.2%
                            </span>

                            <span class="text-muted small">
                                vs last month
                            </span>

                        </div>

                        <div class="bg-warning bg-opacity-10 text-warning rounded-3 p-3">

                            <i class="bi bi-hourglass-split fs-4"></i>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- Documents -->
        <div class="col-12 col-sm-6 col-xl-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>

                            <p class="text-muted small mb-2">
                                Total Documents
                            </p>

                            <h3 class="fw-bold mb-2">
                                1,284
                            </h3>

                            <span class="text-success small">
                                <i class="bi bi-arrow-up"></i>
                                12.4%
                            </span>

                            <span class="text-muted small">
                                vs last month
                            </span>

                        </div>

                        <div class="bg-info bg-opacity-10 text-info rounded-3 p-3">

                            <i class="bi bi-file-earmark-text fs-4"></i>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- ========================================================= -->
    <!-- CHARTS -->
    <!-- ========================================================= -->

    <div class="row g-4 mb-4">

        <!-- Request Overview -->

        <div class="col-12 col-xl-7">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div>

                            <h5 class="fw-bold mb-1">
                                Request Overview
                            </h5>

                            <p class="text-muted small mb-0">
                                Request activity by status
                            </p>

                        </div>

                        <button class="btn btn-sm btn-light">
                            <i class="bi bi-three-dots"></i>
                        </button>

                    </div>

                    <div style="height: 300px;">
                        <canvas id="requestChart"></canvas>
                    </div>

                </div>

            </div>

        </div>


        <!-- Project Status -->

        <div class="col-12 col-xl-5">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div>

                            <h5 class="fw-bold mb-1">
                                Project Status
                            </h5>

                            <p class="text-muted small mb-0">
                                Current project distribution
                            </p>

                        </div>

                        <button class="btn btn-sm btn-light">
                            <i class="bi bi-three-dots"></i>
                        </button>

                    </div>

                    <div style="height: 300px;">
                        <canvas id="projectChart"></canvas>
                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- ========================================================= -->
    <!-- EMPLOYEES BY DEPARTMENT -->
    <!-- ========================================================= -->

    <div class="row g-4 mb-4">

        <div class="col-12">

            <div class="card">

                <div class="card-body">

                    <div class="mb-4">

                        <h5 class="fw-bold mb-1">
                            Employees by Department
                        </h5>

                        <p class="text-muted small mb-0">
                            Employee distribution across departments
                        </p>

                    </div>

                    <div style="height: 320px;">
                        <canvas id="departmentChart"></canvas>
                    </div>

                </div>

            </div>

        </div>

    </div>
    @endunless

    <!-- ========================================================= -->
    <!-- RECENT ACTIVITIES -->
    <!-- ========================================================= -->
    @unless(auth()->user()?->hasRole('System Administrator') || (auth()->user()?->hasRole('HRD') && !empty($hrdData) && !auth()->user()?->can('travel.finance-dashboard-view')))
    <div class="row g-4">

        <!-- Recent Activities -->

        <div class="col-12 {{ auth()->user()?->hasRole('Finance') ? 'col-12' : 'col-xl-7' }}">

            <div class="card" style="border: 1px solid #E2E8F0; border-radius: 10px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div>

                            <h5 class="fw-bold mb-1">
                                Recent Activities
                            </h5>

                            <p class="text-muted small mb-0">
                                @if(auth()->user()?->hasRole('Finance'))
                                    Aktivitas terbaru akun Anda
                                @else
                                    Latest activities in EIMS
                                @endif
                            </p>

                        </div>

                        @unless(auth()->user()?->hasRole('Finance'))
                        <a href="#" class="small text-decoration-none">
                            View all
                        </a>
                        @endunless

                    </div>


                    <div class="list-group list-group-flush">

                        @if(auth()->user()?->hasRole('Finance'))
                            {{-- User-Specific Activities for Finance --}}
                            @php
                                $userActivities = $financeData['recent_activities'] ?? [];
                            @endphp

                            @forelse($userActivities as $act)
                                <div class="list-group-item px-0 py-3">
                                    <div class="d-flex align-items-start">
                                        <div class="activity-icon bg-{{ $act['badge_color'] }} bg-opacity-10 text-{{ $act['badge_color'] }} me-3">
                                            <i class="bi {{ $act['icon'] }}"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold">
                                                {{ $act['title'] }}
                                            </div>
                                            <div class="text-muted small">
                                                {{ $act['description'] }}
                                            </div>
                                            <div class="text-muted small mt-1">
                                                <i class="bi bi-clock me-1"></i>{{ $act['time_ago'] }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-clock-history fs-3 d-block text-secondary opacity-50 mb-2"></i>
                                    <p class="mb-0 small">Belum ada aktivitas terbaru.</p>
                                </div>
                            @endforelse
                        @else
                            {{-- General Recent Activities for other roles --}}
                            <div class="list-group-item px-0 py-3">

                                <div class="d-flex">

                                    <div class="activity-icon bg-success bg-opacity-10 text-success me-3">
                                        <i class="bi bi-check-lg"></i>
                                    </div>

                                    <div>

                                        <div class="fw-semibold">
                                            Purchase Request approved
                                        </div>

                                        <div class="text-muted small">
                                            PR-2026-0012 was approved by Finance
                                        </div>

                                        <div class="text-muted small mt-1">
                                            10 minutes ago
                                        </div>

                                    </div>

                                </div>

                            </div>


                            <div class="list-group-item px-0 py-3">

                                <div class="d-flex">

                                   <div class="activity-icon bg-primary bg-opacity-10 text-primary me-3">
                                        <i class="bi bi-person-plus"></i>
                                    </div>

                                    <div>

                                        <div class="fw-semibold">
                                            New employee added
                                        </div>

                                        <div class="text-muted small">
                                            Employee profile has been created
                                        </div>

                                        <div class="text-muted small mt-1">
                                            35 minutes ago
                                        </div>

                                    </div>

                                </div>

                            </div>


                            <div class="list-group-item px-0 py-3">

                                <div class="d-flex">

                                  <div class="activity-icon bg-info bg-opacity-10 text-info me-3">
                                        <i class="bi bi-building"></i>
                                    </div>

                                    <div>

                                        <div class="fw-semibold">
                                            Project updated
                                        </div>

                                        <div class="text-muted small">
                                            Project information has been updated
                                        </div>

                                        <div class="text-muted small mt-1">
                                            1 hour ago
                                        </div>

                                    </div>

                                </div>

                            </div>


                            <div class="list-group-item px-0 py-3">

                                <div class="d-flex">

                                   <div class="activity-icon bg-warning bg-opacity-10 text-warning me-3">
                                        <i class="bi bi-file-earmark-plus"></i>
                                    </div>

                                    <div>

                                        <div class="fw-semibold">
                                            New document uploaded
                                        </div>

                                        <div class="text-muted small">
                                            Company Policy 2026.pdf
                                        </div>

                                        <div class="text-muted small mt-1">
                                            2 hours ago
                                        </div>

                                    </div>

                                </div>

                            </div>
                        @endif

                    </div>

                </div>

            </div>

        </div>


        {{-- Quick Actions (Hidden for role Finance) --}}
        @unless(auth()->user()?->hasRole('Finance'))
        <div class="col-12 col-xl-5">

            <div class="card">

                <div class="card-body">

                    <div class="mb-4">

                        <h5 class="fw-bold mb-1">
                            Quick Actions
                        </h5>

                        <p class="text-muted small mb-0">
                            Frequently used actions
                        </p>

                    </div>


                    <div class="d-grid gap-3">

                        <a href="{{ route('projects.create') }}"
                           class="btn btn-light text-start p-3">

                            <i class="bi bi-building text-primary me-2"></i>

                            Create New Project

                            <i class="bi bi-chevron-right float-end mt-1"></i>

                        </a>


                        <a href="{{ route('divisions.create') }}"
                           class="btn btn-light text-start p-3">

                            <i class="bi bi-diagram-3 text-primary me-2"></i>

                            Add Division

                            <i class="bi bi-chevron-right float-end mt-1"></i>

                        </a>


                        <a href="{{ route('positions.create') }}"
                           class="btn btn-light text-start p-3">

                            <i class="bi bi-person-badge text-primary me-2"></i>

                            Add Position

                            <i class="bi bi-chevron-right float-end mt-1"></i>

                        </a>


                        <button type="button"
                                class="btn btn-light text-start p-3">

                            <i class="bi bi-file-earmark-plus text-primary me-2"></i>

                            Create Request

                            <i class="bi bi-chevron-right float-end mt-1"></i>

                        </button>

                    </div>

                </div>

            </div>

        </div>
        @endunless

    </div>
    @endunless

@endsection


@push('scripts')

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

@if(auth()->user()?->hasRole('System Administrator') && !empty($adminData))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('adminRoleChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const labels = @json($adminData['role_chart']['labels'] ?? []);
    const counts = @json($adminData['role_chart']['user_counts'] ?? []);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Users',
                data: counts,
                backgroundColor: '#2563EB',
                borderRadius: 5,
                barThickness: 18
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            const val = ctx.parsed.x ?? 0;
                            return val + (val === 1 ? ' user' : ' users');
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: '#64748B',
                        font: { size: 11 }
                    },
                    grid: {
                        color: '#F1F5F9'
                    }
                },
                y: {
                    ticks: {
                        color: '#334155',
                        font: { size: 12, weight: '500' }
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>
@endif

@if(auth()->user()?->hasRole('HRD') && !empty($hrdData) && !auth()->user()?->can('travel.finance-dashboard-view'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('hrdDivisionChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const labels = @json($hrdData['division_chart']['labels'] ?? []);
    const counts = @json($hrdData['division_chart']['counts'] ?? []);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Karyawan',
                data: counts,
                backgroundColor: '#2563EB',
                borderRadius: 5,
                barThickness: 18
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: function (items) {
                            const idx = items?.[0]?.dataIndex;
                            return idx !== undefined ? (labels[idx] || '') : '';
                        },
                        label: function (ctx) {
                            const val = ctx.parsed.x ?? 0;
                            return val + ' karyawan';
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: '#64748B',
                        font: { size: 11 }
                    },
                    grid: {
                        color: '#F1F5F9'
                    }
                },
                y: {
                    ticks: {
                        color: '#334155',
                        font: { size: 12, weight: '500' },
                        callback: function (value) {
                            const label = this.getLabelForValue(value) || '';
                            const maxLen = window.innerWidth < 576 ? 18 : 28;
                            return label.length > maxLen ? label.slice(0, maxLen - 1) + '…' : label;
                        }
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>
@endif

@unless(auth()->user()?->hasAnyRole(['Finance', 'System Administrator']) || (auth()->user()?->hasRole('HRD') && !empty($hrdData) && !auth()->user()?->can('travel.finance-dashboard-view')))
<script>

    // =========================================================
    // REQUEST CHART
    // =========================================================

    new Chart(
        document.getElementById('requestChart'),
        {
            type: 'bar',

            data: {
                labels: [
                    'Pending',
                    'In Progress',
                    'Approved',
                    'Rejected',
                    'Completed'
                ],

                datasets: [{
                    label: 'Requests',

                    data: [
                        42,
                        28,
                        156,
                        12,
                        94
                    ],

                    borderWidth: 0,

                    borderRadius: 6
                }]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {

                    y: {
                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        }
                    }

                }

            }

        }
    );


    // =========================================================
    // PROJECT CHART
    // =========================================================

    new Chart(
        document.getElementById('projectChart'),
        {
            type: 'doughnut',

            data: {

                labels: [
                    'On Track',
                    'At Risk',
                    'Delayed',
                    'Completed'
                ],

                datasets: [{

                    data: [
                        24,
                        7,
                        5,
                        18
                    ],

                    borderWidth: 0

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '65%',

                plugins: {

                    legend: {
                        position: 'bottom'
                    }

                }

            }

        }
    );


    // =========================================================
    // DEPARTMENT CHART
    // =========================================================

    new Chart(
        document.getElementById('departmentChart'),
        {
            type: 'bar',

            data: {

                labels: [
                    'Operations',
                    'Engineering',
                    'IT',
                    'Finance',
                    'Human Capital',
                    'GA',
                    'Procurement'
                ],

                datasets: [{

                    label: 'Employees',

                    data: [
                        86,
                        42,
                        32,
                        28,
                        24,
                        21,
                        15
                    ],

                    borderWidth: 0,

                    borderRadius: 6

                }]

            },

            options: {

                indexAxis: 'y',

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    x: {
                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }
                    },

                    y: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        }
    );

</script>
@endunless

@endpush