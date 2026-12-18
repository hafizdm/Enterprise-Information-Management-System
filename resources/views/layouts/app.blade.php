<!DOCTYPE html>

<html lang="en">

<head>

<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    @yield('title', 'EIMS')
</title>


<!-- ========================================================= -->
<!-- Bootstrap 5 -->
<!-- ========================================================= -->

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<!-- ========================================================= -->
<!-- Bootstrap Icons -->
<!-- ========================================================= -->

<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>

<script>
    try {
        if (window.localStorage && localStorage.getItem('eims_sidebar_collapsed') === '1') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    } catch (e) {}
</script>

<style>

    /*
    |--------------------------------------------------------------------------
    | General
    |--------------------------------------------------------------------------
    */

    :root {
        --eims-sidebar-width: 250px;
        --eims-sidebar-collapsed-width: 76px;
    }

    body {
        background-color: #f5f7fb;
    }


    /*
    |--------------------------------------------------------------------------
    | Navbar
    |--------------------------------------------------------------------------
    */

    .main-navbar {
        height: 64px;

        background: #ffffff;

        border-bottom: 1px solid #e5e7eb;
    }


    .brand {
        font-size: 20px;

        font-weight: 700;

        color: #2563eb;

        text-decoration: none;
    }

    .sidebar-brand-header {
        height: 64px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 13px 0 24px;
        border-bottom: 1px solid #e5e7eb;
        background: #ffffff;
    }

    .sidebar-toggle-btn {
        width: 38px;
        height: 38px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        background: #ffffff;
        color: #374151;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .sidebar-toggle-btn:hover,
    .sidebar-toggle-btn:focus-visible {
        background: #f3f4f6;
        color: #2563eb;
        border-color: #d1d5db;
    }


    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    */

    .sidebar {
        position: fixed;

        top: 0;
        left: 0;
        bottom: 0;

        width: var(--eims-sidebar-width);

        background: #ffffff;

        border-right: 1px solid #e5e7eb;

        display: flex;
        flex-direction: column;

        overflow: hidden;

        padding: 0;

        z-index: 1055;
    }

    .sidebar-body {
        flex: 1 1 auto;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 12px 15px 20px 15px;
    }

    .sidebar-body > .sidebar-section:first-child {
        margin-top: 8px;
    }

    html.sidebar-transitions .sidebar {
        transition: width 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }


    .sidebar-section {
        font-size: 11px;

        font-weight: 700;

        color: #9ca3af;

        text-transform: uppercase;

        margin-top: 20px;

        margin-bottom: 8px;

        padding-left: 12px;

        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }


    /*
    |--------------------------------------------------------------------------
    | Sidebar Navigation Link
    |--------------------------------------------------------------------------
    */

    .sidebar .nav-link {
        display: flex;

        align-items: center;

        gap: 10px;

        color: #4b5563;

        padding: 10px 12px;

        margin-bottom: 3px;

        border-radius: 7px;

        font-size: 14px;

        white-space: nowrap;
        position: relative;
    }


    .sidebar .nav-link:hover {
        background-color: #f3f4f6;

        color: #2563eb;
    }


    .sidebar .nav-link.active {
        background-color: #eff6ff;

        color: #2563eb;

        font-weight: 600;
    }


    .sidebar .nav-link i {
        font-size: 17px;

        width: 20px;

        text-align: center;

        flex-shrink: 0;
    }

    .sidebar .nav-link-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }


    /*
    |--------------------------------------------------------------------------
    | Sidebar Disabled Link
    |--------------------------------------------------------------------------
    */

    .sidebar .nav-link.text-muted {
        color: #9ca3af !important;

        cursor: default;
    }


    .sidebar .nav-link.text-muted:hover {
        background-color: transparent;

        color: #9ca3af !important;
    }


    /*
    |--------------------------------------------------------------------------
    | Sidebar Group Button
    |--------------------------------------------------------------------------
    */

    .sidebar .nav-group-button {
        display: flex;

        align-items: center;

        justify-content: space-between;

        width: 100%;

        border: none;

        background: transparent;

        color: #4b5563;

        padding: 10px 12px;

        margin-bottom: 3px;

        border-radius: 7px;

        font-size: 14px;

        text-align: left;

        cursor: pointer;

        position: relative;
    }


    .sidebar .nav-group-button:hover {
        background-color: #f3f4f6;

        color: #2563eb;
    }

    .sidebar .nav-group-button.has-active-child {
        color: #2563eb;
        font-weight: 600;
    }


    .sidebar .nav-group-label {
        display: flex;

        align-items: center;

        gap: 10px;

        min-width: 0;
    }


    .sidebar .nav-group-label i {
        font-size: 17px;

        width: 20px;

        text-align: center;

        flex-shrink: 0;
    }


    /*
    |--------------------------------------------------------------------------
    | Sidebar Group Arrow
    |--------------------------------------------------------------------------
    */

    .sidebar .nav-group-arrow {
        font-size: 12px;

        transition: transform 0.2s ease;

        flex-shrink: 0;
    }


    .sidebar .nav-group-button[aria-expanded="true"]
    .nav-group-arrow {
        transform: rotate(90deg);
    }


    /*
    |--------------------------------------------------------------------------
    | Sidebar Submenu
    |--------------------------------------------------------------------------
    */

    .sidebar .submenu {
        padding-left: 20px;

        margin-bottom: 5px;
    }


    .sidebar .submenu .nav-link {
        font-size: 13px;

        padding: 8px 12px;
    }


    .sidebar .submenu .nav-link i {
        font-size: 15px;
    }


    /*
    |--------------------------------------------------------------------------
    | Main Content
    |--------------------------------------------------------------------------
    */

    .main-content {
        margin-left: var(--eims-sidebar-width);
        padding-top: 64px;
        min-height: 100vh;
        min-width: 0;
        box-sizing: border-box;
    }

    html.sidebar-transitions .main-content {
        transition: margin-left 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /*
    |--------------------------------------------------------------------------
    | Desktop Collapsed Sidebar Mode (>= 992px)
    |--------------------------------------------------------------------------
    */

    @media (min-width: 992px) {
        .main-navbar {
            left: var(--eims-sidebar-width);
            right: 0;
        }

        html.sidebar-transitions .main-navbar {
            transition: left 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        html.sidebar-collapsed .main-navbar {
            left: var(--eims-sidebar-collapsed-width);
        }

        html.sidebar-collapsed .sidebar {
            width: var(--eims-sidebar-collapsed-width);
        }

        html.sidebar-collapsed .sidebar-brand-header {
            padding: 0;
            justify-content: center;
        }

        html.sidebar-collapsed .sidebar-brand-header .brand {
            display: none !important;
        }

        html.sidebar-collapsed .sidebar-body {
            padding: 16px 10px;
        }

        html.sidebar-collapsed .main-content {
            margin-left: var(--eims-sidebar-collapsed-width);
        }

        html.sidebar-collapsed .sidebar-section {
            display: none;
        }

        html.sidebar-collapsed .sidebar-body > nav.nav + .sidebar-section + nav.nav,
        html.sidebar-collapsed .sidebar-body > nav.nav ~ nav.nav {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #f1f5f9;
        }

        html.sidebar-collapsed .sidebar .nav-link-text,
        html.sidebar-collapsed .sidebar .nav-group-arrow {
            display: none !important;
        }

        html.sidebar-collapsed .sidebar .submenu {
            display: none !important;
        }

        html.sidebar-collapsed .sidebar .nav-link,
        html.sidebar-collapsed .sidebar .nav-group-button {
            justify-content: center;
            width: 44px;
            height: 44px;
            padding: 0;
            margin: 0 auto 4px auto;
            border-radius: 8px;
            gap: 0;
        }

        html.sidebar-collapsed .sidebar .nav-group-label {
            justify-content: center;
            gap: 0;
        }

        html.sidebar-collapsed .sidebar .nav-link.active,
        html.sidebar-collapsed .sidebar .nav-group-button.has-active-child {
            background-color: #eff6ff;
            color: #2563eb;
        }

        html.sidebar-collapsed .sidebar .nav-link.active::before,
        html.sidebar-collapsed .sidebar .nav-group-button.has-active-child::before {
            content: '';
            position: absolute;
            left: -10px;
            top: 8px;
            bottom: 8px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background-color: #2563eb;
        }

        html.sidebar-collapsed .sidebar .nav-group-button.flyout-open {
            background-color: #f3f4f6;
            color: #2563eb;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Floating Tooltip & Submenu Flyout (Collapsed Desktop Mode)
    |--------------------------------------------------------------------------
    */

    .sidebar-floating-tooltip {
        position: fixed;
        z-index: 1070;
        background: #0f172a;
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 500;
        line-height: 1.35;
        padding: 6px 10px;
        border-radius: 6px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.16);
        pointer-events: none;
        white-space: nowrap;
        opacity: 0;
        visibility: hidden;
        transform: translateX(-4px);
        transition: opacity 0.12s ease, transform 0.12s ease, visibility 0.12s ease;
    }

    .sidebar-floating-tooltip.show {
        opacity: 1;
        visibility: visible;
        transform: translateX(0);
    }

    .sidebar-floating-tooltip::before {
        content: '';
        position: absolute;
        left: -4px;
        top: 50%;
        transform: translateY(-50%) rotate(45deg);
        width: 8px;
        height: 8px;
        background: #0f172a;
    }

    .sidebar-floating-flyout {
        position: fixed;
        z-index: 1065;
        min-width: 215px;
        max-width: 260px;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12), 0 4px 10px -4px rgba(15, 23, 42, 0.06);
        padding: 6px;
        opacity: 0;
        visibility: hidden;
        transform: translateX(-4px);
        transition: opacity 0.14s ease, transform 0.14s ease, visibility 0.14s ease;
    }

    .sidebar-floating-flyout.show {
        opacity: 1;
        visibility: visible;
        transform: translateX(0);
    }

    .sidebar-floating-flyout-header {
        font-size: 11.5px;
        font-weight: 700;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 6px 10px 6px 10px;
        margin-bottom: 4px;
        border-bottom: 1px solid #f1f5f9;
    }

    .sidebar-floating-flyout .flyout-link {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 10px;
        border-radius: 7px;
        color: #374151;
        text-decoration: none;
        font-size: 13.5px;
        font-weight: 500;
        margin-bottom: 2px;
        transition: background-color 0.12s ease, color 0.12s ease;
    }

    .sidebar-floating-flyout .flyout-link:last-child {
        margin-bottom: 0;
    }

    .sidebar-floating-flyout .flyout-link:hover {
        background-color: #f3f4f6;
        color: #2563eb;
    }

    .sidebar-floating-flyout .flyout-link.active {
        background-color: #eff6ff;
        color: #2563eb;
        font-weight: 600;
    }

    .sidebar-floating-flyout .flyout-link i {
        font-size: 15px;
        width: 18px;
        text-align: center;
        flex-shrink: 0;
    }


    .content-wrapper {
        min-width: 0;
        box-sizing: border-box;
    }


    .main-navbar {
        z-index: 1050;
    }


    .main-navbar .container-fluid,
    .main-navbar .d-flex {
        min-width: 0;
    }


    .main-navbar .dropdown-menu {
        z-index: 1060;
    }


    .content-wrapper {
        padding: 30px;
    }


    /*
    |--------------------------------------------------------------------------
    | Page Header
    |--------------------------------------------------------------------------
    */

    .page-title {
        font-size: 26px;

        font-weight: 700;

        margin-bottom: 5px;
    }


    .page-description {
        color: #6b7280;

        margin-bottom: 25px;
    }


    /*
    |--------------------------------------------------------------------------
    | Cards
    |--------------------------------------------------------------------------
    */

    .card {
        border: none;

        border-radius: 10px;

        box-shadow:
            0 2px 8px rgba(0, 0, 0, 0.04);
    }


    /*
    |--------------------------------------------------------------------------
    | Responsive Layout
    |--------------------------------------------------------------------------
    */

    .sidebar-backdrop {
        display: none;
    }


    @media (max-width: 991.98px) {

        .main-navbar {
            left: 0;
            right: 0;
            z-index: 1040;
        }

        .sidebar {
            position: fixed;

            top: 0;
            left: 0;
            bottom: 0;

            width: min(280px, 85vw);

            z-index: 1060;

            background: #ffffff;

            transform: translateX(-100%);

            transition: transform 0.25s ease;

            overflow: hidden;

            box-shadow: none;
        }


        .sidebar.show {
            transform: translateX(0);

            box-shadow: 4px 0 16px rgba(0, 0, 0, 0.08);
        }


        .sidebar-backdrop.show {
            display: block;

            position: fixed;

            inset: 0;

            z-index: 1055;

            background: rgba(15, 23, 42, 0.35);
        }


        .main-content {
            margin-left: 0;

            width: 100%;

            min-width: 0;

            padding-top: 64px;
        }


        .content-wrapper {
            width: 100%;

            min-width: 0;

            padding: 20px 16px;

            box-sizing: border-box;
        }


        .main-navbar .container-fluid {
            padding-left: 12px !important;

            padding-right: 12px !important;

            gap: 8px;
        }


        .main-navbar .d-flex.align-items-center.gap-3 {
            gap: 8px !important;

            min-width: 0;
        }


        .main-navbar .dropdown-toggle {
            max-width: 45vw;

            overflow: hidden;

            text-overflow: ellipsis;

            white-space: nowrap;
        }


        .page-title {
            font-size: 22px;

            overflow-wrap: anywhere;
        }


        .page-description {
            overflow-wrap: anywhere;
        }

    }


    @media (max-width: 575.98px) {

        .content-wrapper {
            padding: 16px 12px;
        }


        .main-navbar .btn:not(.sidebar-toggle-btn) {
            padding: 8px 10px;
        }


        .brand {
            font-size: 19px;
        }

    }

</style>


@stack('styles')


</head>

<body>

<!-- ========================================================= -->

<!-- TOP NAVBAR -->

<!-- ========================================================= -->

<nav class="navbar fixed-top main-navbar">


<div class="container-fluid px-4">


    <!-- ===================================================== -->
    <!-- LEFT (Mobile/Tablet only; on Desktop, EIMS & Hamburger live inside the Sidebar panel header) -->
    <!-- ===================================================== -->

    <div class="d-flex align-items-center d-lg-none">

        <button
            id="mobileSidebarToggleBtn"
            class="btn sidebar-toggle-btn me-2"
            type="button"
            aria-label="Toggle navigation sidebar"
            aria-controls="sidebar"
            aria-expanded="false"
            onclick="toggleSidebar()"
        >
            <i id="mobileSidebarToggleIcon" class="bi bi-list fs-5"></i>
        </button>

        <a
            href="{{ url('/') }}"
            class="brand"
        >
            EIMS
        </a>

    </div>


    <!-- ===================================================== -->
    <!-- RIGHT -->
    <!-- ===================================================== -->

    <div class="d-flex align-items-center gap-3 ms-auto">


        <!-- Notification -->

        <button
            class="btn btn-light position-relative"
            type="button"
        >

            <i class="bi bi-bell"></i>

        </button>


        <!-- User -->

        <div class="dropdown">

            <button
                class="btn btn-light dropdown-toggle"
                type="button"
                data-bs-toggle="dropdown"
            >

                <i class="bi bi-person-circle me-1"></i>

                {{ auth()->user()->username }}

            </button>


            <ul class="dropdown-menu dropdown-menu-end">


                <!-- Profile -->

                <li>

                    <a
                        class="dropdown-item"
                        href="#"
                    >

                        <i class="bi bi-person me-2"></i>

                        Profile

                    </a>

                </li>


                <!-- Settings -->

                <li>

                    <a
                        class="dropdown-item"
                        href="#"
                    >

                        <i class="bi bi-gear me-2"></i>

                        Settings

                    </a>

                </li>


                <li>

                    <hr class="dropdown-divider">

                </li>


                <!-- Logout -->

                <li>

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                    >

                        @csrf

                        <button
                            type="submit"
                            class="dropdown-item"
                        >

                            <i class="bi bi-box-arrow-right me-2"></i>

                            Logout

                        </button>

                    </form>

                </li>

            </ul>

        </div>

    </div>

</div>


</nav>

<!-- ========================================================= -->

<!-- SIDEBAR -->

<!-- ========================================================= -->

<div
    id="sidebarBackdrop"
    class="sidebar-backdrop"
    onclick="closeMobileDrawer()"
></div>

<aside
    id="sidebar"
    class="sidebar"
>

<div class="sidebar-brand-header">
    <a
        href="{{ url('/') }}"
        class="brand"
    >
        EIMS
    </a>

    <button
        id="sidebarToggleBtn"
        class="btn sidebar-toggle-btn"
        type="button"
        aria-label="Toggle navigation sidebar"
        aria-controls="sidebar"
        aria-expanded="true"
        onclick="toggleSidebar()"
    >
        <i id="sidebarToggleIcon" class="bi bi-list fs-5"></i>
    </button>
</div>

<div id="sidebarBody" class="sidebar-body">


<!-- ===================================================== -->
<!-- GENERAL -->
<!-- ===================================================== -->

<div class="sidebar-section">
    General
</div>


<nav class="nav flex-column">

    <a
        href="{{ url('/') }}"
        class="nav-link {{ request()->is('/') ? 'active' : '' }}"
    >

        <i class="bi bi-speedometer2"></i>

        <span class="nav-link-text">Dashboard</span>

    </a>

</nav>


<!-- ===================================================== -->
<!-- MASTER DATA -->
<!-- SYSTEM ADMINISTRATOR ONLY -->
<!-- ===================================================== -->

@if(auth()->user()->hasRole('System Administrator'))

    <div class="sidebar-section">
        Master Data
    </div>


    <nav class="nav flex-column">


        <!-- Division -->

        <a
            href="{{ route('divisions.index') }}"
            class="nav-link {{ request()->is('divisions*') ? 'active' : '' }}"
        >

            <i class="bi bi-diagram-3"></i>

            <span class="nav-link-text">Division</span>

        </a>


        <!-- Position -->

        <a
            href="{{ route('positions.index') }}"
            class="nav-link {{ request()->is('positions*') ? 'active' : '' }}"
        >

            <i class="bi bi-person-badge"></i>

            <span class="nav-link-text">Position</span>

        </a>


        <!-- Project -->

        <a
            href="{{ route('projects.index') }}"
            class="nav-link {{ request()->is('projects*') ? 'active' : '' }}"
        >

            <i class="bi bi-building"></i>

            <span class="nav-link-text">Project</span>

        </a>


        <!-- Cost Levels -->

        <a
            href="{{ route('cost-levels.index') }}"
            class="nav-link {{ request()->is('cost-levels*') ? 'active' : '' }}"
        >

            <i class="bi bi-cash-stack"></i>

            <span class="nav-link-text">Cost Levels</span>

        </a>


        <!-- Vendor Travel -->

        <a
            href="{{ route('travel.vendors.index') }}"
            class="nav-link {{ request()->is('travel/vendors*') ? 'active' : '' }}"
        >

            <i class="bi bi-building"></i>

            <span class="nav-link-text">Vendor Travel</span>

        </a>

    </nav>

@endif


<!-- ===================================================== -->
<!-- TRAVEL MANAGEMENT -->
<!-- ===================================================== -->

@php
    $user = auth()->user();
    $isAdmin = $user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management']);
    $isHrd = $user->hasRole('HRD');
    $isSite = $user->hasRole('HR/GA Site');
    $isGaHo = $user->hasRole('GA HO');
    $isFinance = $user->hasRole('Finance');

    $canSeeTravelSection = !$isAdmin && (
        $isHrd ||
        $isSite ||
        $isGaHo ||
        $isFinance ||
        $user->can('travel.view-queue') ||
        $user->can('travel.site-request') ||
        $user->can('travel.rfp-create') ||
        $user->can('travel.rfp-monitor') ||
        $user->can('travel.vendor-payment-report-view') ||
        $user->can('travel.vendor-outstanding-report-view') ||
        $user->can('travel.vendor-credit-limit-view')
    );
@endphp

@if($canSeeTravelSection)

    <div id="travelManagementSection" class="sidebar-section">
        Travel Management
    </div>

    <nav class="nav flex-column">

        <!-- Antrean Travel (HRD, Site) -->
        @if(!$isAdmin && ($isHrd || $isSite || $user->can('travel.view-queue') || $user->can('travel.site-request')))
            <a
                href="{{ route('travel.requests.index') }}"
                class="nav-link {{ request()->is('travel/requests*') ? 'active' : '' }}"
            >
                <i class="bi bi-airplane"></i>
                <span class="nav-link-text">Antrean Travel</span>
            </a>
        @endif

        <!-- Confirmed Bookings (HRD only) -->
        @if(!$isAdmin && ($isHrd || $user->can('travel.final-booking') || $user->can('travel.manage')))
            <a
                href="{{ route('travel.bookings.index') }}"
                class="nav-link {{ request()->is('travel/bookings*') ? 'active' : '' }}"
            >
                <i class="bi bi-journal-check"></i>
                <span class="nav-link-text">Booking &amp; Tiket</span>
            </a>
        @endif

        <!-- Travel Orders (HRD only - Strictly NOT for GA HO, Finance, or Admin) -->
        @if(!$isAdmin && !$isGaHo && !$isFinance && ($isHrd || $user->can('travel.manage')))
            <a
                href="{{ route('travel.orders.index') }}"
                class="nav-link {{ request()->is('travel/orders*') ? 'active' : '' }}"
            >
                <i class="bi bi-receipt"></i>
                <span class="nav-link-text">Travel Orders</span>
            </a>
        @endif

        <!-- RFP & Invoice (GA HO only - Strictly NOT for Finance or Admin) -->
        @if(!$isAdmin && !$isFinance && ($isGaHo || ($user->can('travel.rfp-create') && !$isHrd && !$isSite)))
            <a
                href="{{ route('travel.rfps.index') }}"
                class="nav-link {{ request()->is('travel/rfps*') && !request()->is('travel/finance*') ? 'active' : '' }}"
            >
                <i class="bi bi-file-earmark-text"></i>
                <span class="nav-link-text">RFP &amp; Invoice</span>
            </a>
        @endif

        <!-- Finance RFP & Invoice Monitoring (Finance only - Strictly NOT for GA HO, HRD, Site, or Admin) -->
        @if(!$isAdmin && !$isGaHo && !$isHrd && !$isSite && ($isFinance || $user->can('travel.rfp-monitor')))
            <a
                href="{{ route('travel.finance.rfps.index') }}"
                class="nav-link {{ request()->is('travel/finance/rfps*') ? 'active' : '' }}"
            >
                <i class="bi bi-cash-coin"></i>
                <span class="nav-link-text">Monitoring RFP &amp; Invoice</span>
            </a>
        @endif

        {{-- Vendor Financial Reports (Finance only - Strictly NOT for BOD, Admin, GA HO, HRD, or Site) --}}
        @if(!$isAdmin && !$isGaHo && !$isHrd && !$isSite && ($isFinance || $user->can('travel.vendor-payment-report-view') || $user->can('travel.vendor-outstanding-report-view')))
            @php
                $isFinancialReportsOpen = request()->is('travel/finance/payment-report*') || request()->is('travel/finance/outstanding-report*');
            @endphp

            <button
                type="button"
                class="nav-group-button {{ $isFinancialReportsOpen ? 'active has-active-child text-primary fw-semibold' : '' }}"
                data-bs-toggle="collapse"
                data-bs-target="#vendorFinancialReportsSubmenu"
                aria-expanded="{{ $isFinancialReportsOpen ? 'true' : 'false' }}"
            >
                <span class="nav-group-label">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span class="nav-link-text">Vendor Financial Reports</span>
                </span>
                <i class="bi bi-chevron-right nav-group-arrow"></i>
            </button>

            <div
                id="vendorFinancialReportsSubmenu"
                class="collapse submenu {{ $isFinancialReportsOpen ? 'show' : '' }}"
            >
                <a
                    href="{{ route('travel.finance.payment-report.index') }}"
                    class="nav-link {{ request()->is('travel/finance/payment-report*') ? 'active' : '' }}"
                    title="Vendor Payment Report"
                >
                    <i class="bi bi-file-earmark-check"></i>
                    <span class="nav-link-text">Payment Report</span>
                </a>

                <a
                    href="{{ route('travel.finance.outstanding-report.index') }}"
                    class="nav-link {{ request()->is('travel/finance/outstanding-report*') ? 'active' : '' }}"
                    title="Vendor Outstanding Report"
                >
                    <i class="bi bi-clock-history"></i>
                    <span class="nav-link-text">Outstanding Report</span>
                </a>
            </div>
        @endif

        <!-- Vendor Travel (HRD, GA HO, Finance) -->
        @if(!$isAdmin && ($user->can('travel.vendor-manage') || $user->can('travel.vendor-credit-limit-view')))
            <a
                href="{{ route('travel.vendors.index') }}"
                class="nav-link {{ request()->is('travel/vendors*') ? 'active' : '' }}"
            >
                <i class="bi bi-building"></i>
                <span class="nav-link-text">Vendor Travel</span>
            </a>
        @endif

    </nav>

@endif

<!-- ===================================================== -->
<!-- HR -->
<!-- ===================================================== -->

@if(
    auth()->user()->hasRole('Employee') ||
    auth()->user()->hasRole('Employee Approval') ||
    auth()->user()->hasRole('HRD')
)

    <div class="sidebar-section">
        HR
    </div>


    <nav class="nav flex-column">


        <!-- ================================================= -->
        <!-- EMPLOYEE -->
        <!-- HRD ONLY -->
        <!-- ================================================= -->

        @if(auth()->user()->hasRole('HRD'))

            <a
                href="{{ route('employees.index') }}"
                class="nav-link {{ request()->is('employees*') ? 'active' : '' }}"
            >

                <i class="bi bi-person"></i>

                <span class="nav-link-text">Employee</span>

            </a>

        @endif


        <!-- ================================================= -->
        <!-- LEAVE -->
        <!-- ================================================= -->

        @php

            $leaveOpen =
                request()->is('leave-requests*') ||
                request()->is('leave-monitoring*') ||
                request()->is('leave-approvals*');

        @endphp


        <button
            type="button"
            class="nav-group-button {{ $leaveOpen ? 'active has-active-child' : '' }}"
            data-bs-toggle="collapse"
            data-bs-target="#leaveSubmenu"
            aria-expanded="{{ $leaveOpen ? 'true' : 'false' }}"
        >

            <span class="nav-group-label">

                <i class="bi bi-calendar-check"></i>

                <span class="nav-link-text">Leave</span>

            </span>


            <i class="bi bi-chevron-right nav-group-arrow"></i>

        </button>


        <div
            id="leaveSubmenu"
            class="collapse submenu {{ $leaveOpen ? 'show' : '' }}"
        >


            <!-- ================================================= -->
            <!-- MY LEAVE -->
            <!-- Employee / Employee Approval -->
            <!-- ================================================= -->

            @if(
                auth()->user()->hasRole('Employee') ||
                auth()->user()->hasRole('Employee Approval')
            )

                <a
                    href="{{ route('leave-requests.index') }}"
                    class="nav-link {{ request()->is('leave-requests*') ? 'active' : '' }}"
                >

                    <i class="bi bi-calendar-check"></i>

                    <span class="nav-link-text">My Leave</span>

                </a>

            @endif


            <!-- ================================================= -->
            <!-- LEAVE MONITORING -->
            <!-- HRD ONLY -->
            <!-- ================================================= -->

            @if(auth()->user()->hasRole('HRD'))

                <a
                    href="{{ route('leave-monitoring.index') }}"
                    class="nav-link {{ request()->is('leave-monitoring*') ? 'active' : '' }}"
                >

                    <i class="bi bi-eye"></i>

                    <span class="nav-link-text">Leave Monitoring</span>

                </a>

            @endif


            <!-- ================================================= -->
            <!-- LEAVE APPROVAL -->
            <!-- EMPLOYEE APPROVAL ONLY -->
            <!-- ================================================= -->

            @if(auth()->user()->hasRole('Employee Approval'))

                <a
                    href="{{ route('leave-approvals.index') }}"
                    class="nav-link {{ request()->is('leave-approvals*') ? 'active' : '' }}"
                >

                    <i class="bi bi-check2-square"></i>

                    <span class="nav-link-text">Leave Approval</span>

                </a>

            @endif

        </div>


        <!-- ================================================= -->
        <!-- SPD -->
        <!-- ================================================= -->

        @php

            $spdOpen =
                request()->is('spds*') ||
                request()->is('spd-approvals*') ||
                request()->is('spd-reports*') ||
                request()->is('spd-report-approvals*') ||
                request()->is('spd-report-monitoring*');

        @endphp


        <button
            type="button"
            class="nav-group-button {{ $spdOpen ? 'active has-active-child' : '' }}"
            data-bs-toggle="collapse"
            data-bs-target="#spdSubmenu"
            aria-expanded="{{ $spdOpen ? 'true' : 'false' }}"
        >

            <span class="nav-group-label">

                <i class="bi bi-file-earmark-text"></i>

                <span class="nav-link-text">SPD</span>

            </span>


            <i class="bi bi-chevron-right nav-group-arrow"></i>

        </button>


        <div
            id="spdSubmenu"
            class="collapse submenu {{ $spdOpen ? 'show' : '' }}"
        >


            <!-- ================================================= -->
            <!-- ADD SPD -->
            <!-- HRD ONLY -->
            <!-- ================================================= -->

            @if(auth()->user()->hasRole('HRD'))

                <a
                    href="{{ route('spds.index') }}"
                    class="nav-link {{ request()->is('spds*') ? 'active' : '' }}"
                >

                    <i class="bi bi-file-earmark-plus"></i>

                    <span class="nav-link-text">Add SPD</span>

                </a>

            @endif


            <!-- ================================================= -->
            <!-- SPD APPROVAL -->
            <!-- EMPLOYEE APPROVAL ONLY -->
            <!-- ================================================= -->

            @if(auth()->user()->hasRole('Employee Approval'))

                <a
                    href="{{ route('spd.approvals.index') }}"
                    class="nav-link {{ request()->is('spd-approvals*') ? 'active' : '' }}"
                >

                    <i class="bi bi-file-earmark-check"></i>

                    <span class="nav-link-text">SPD Approval</span>

                </a>

            @endif


            <!-- ================================================= -->
            <!-- SPD REPORT -->
            <!-- EMPLOYEE ONLY -->
            <!-- ================================================= -->

            @if(auth()->user()->hasRole('Employee'))

                <a
                    href="{{ route('spd-reports.index') }}"
                    class="nav-link {{ request()->is('spd-reports*') ? 'active' : '' }}"
                >

                    <i class="bi bi-file-earmark-bar-graph"></i>

                    <span class="nav-link-text">Add SPD Report</span>

                </a>

            @endif


            <!-- ================================================= -->
            <!-- SPD REPORT APPROVAL -->
            <!-- EMPLOYEE APPROVAL ONLY -->
            <!-- ================================================= -->

            @if(auth()->user()->hasRole('Employee Approval'))

                <a
                    href="{{ route('spd-report-approvals.index') }}"
                    class="nav-link {{ request()->is('spd-report-approvals*') ? 'active' : '' }}"
                >

                    <i class="bi bi-file-earmark-check-fill"></i>

                    <span class="nav-link-text">SPD Report Approval</span>

                </a>

            @endif


            <!-- ================================================= -->
            <!-- SPD REPORT MONITORING -->
            <!-- HRD ONLY -->
            <!-- ================================================= -->

            @if(auth()->user()->hasRole('HRD'))

                <a
                    href="{{ route('spd-report-monitoring.index') }}"
                    class="nav-link {{ request()->is('spd-report-monitoring*') ? 'active' : '' }}"
                >

                    <i class="bi bi-eye"></i>

                    <span class="nav-link-text">SPD Report Monitoring</span>

                </a>

            @endif

        </div>


        <!-- ================================================= -->
        <!-- ATTENDANCE -->
        <!-- FUTURE -->
        <!-- ================================================= -->

        <a
            href="#"
            class="nav-link text-muted"
        >

            <i class="bi bi-calendar-check"></i>

            <span class="nav-link-text">Attendance</span>

        </a>


        <!-- ================================================= -->
        <!-- TIMESHEET -->
        <!-- FUTURE -->
        <!-- ================================================= -->

        <a
            href="#"
            class="nav-link text-muted"
        >

            <i class="bi bi-clock"></i>

            <span class="nav-link-text">Timesheet</span>

        </a>

    </nav>

@endif


<!-- ========================================================= -->
<!-- TRANSACTION -->
<!-- TEMPORARILY HIDDEN -->
<!-- ========================================================= -->


<!-- ========================================================= -->
<!-- REPORTS -->
<!-- TEMPORARILY HIDDEN -->
<!-- ========================================================= -->


<!-- ========================================================= -->
<!-- SYSTEM -->
<!-- SYSTEM ADMINISTRATOR ONLY -->
<!-- ========================================================= -->

@if(auth()->user()->hasRole('System Administrator'))

    <div class="sidebar-section">
        System Administration
    </div>


    <nav class="nav flex-column">


        <!-- ================================================= -->
        <!-- USERS & ROLES -->
        <!-- ================================================= -->

        @can('user.view')

            <a
                href="{{ route('users.index') }}"
                class="nav-link {{ request()->is('users*') ? 'active' : '' }}"
            >

                <i class="bi bi-person-gear"></i>

                <span class="nav-link-text">Users &amp; Roles</span>

            </a>

        @endcan


        <!-- ================================================= -->
        <!-- NOTIFICATION SETTINGS -->
        <!-- ================================================= -->

        @can('notification-setting.view')

            <a
                href="{{ route('admin.notification-settings.index') }}"
                class="nav-link {{ request()->is('admin/notification-settings*') ? 'active' : '' }}"
            >

                <i class="bi bi-bell-fill"></i>

                <span class="nav-link-text">Notification Settings</span>

            </a>

        @endcan


        <!-- ================================================= -->
        <!-- SYSTEM ACTIVITY LOG -->
        <!-- ================================================= -->

        @php
            $salPermExists = \Spatie\Permission\Models\Permission::where('name', 'system-activity-log.view')
                ->where('guard_name', 'web')
                ->exists();
        @endphp

        @if(!$salPermExists || auth()->user()->can('system-activity-log.view'))

            <a
                href="{{ route('admin.system-activity-logs.index') }}"
                class="nav-link {{ request()->is('admin/system-activity-logs*') ? 'active' : '' }}"
            >

                <i class="bi bi-clock-history"></i>

                <span class="nav-link-text">System Activity Log</span>

            </a>

        @endif

    </nav>

@endif

</div>
</aside>

<!-- Floating Tooltip & Submenu Flyout for Desktop Collapsed Sidebar -->
<div id="sidebarFloatingTooltip" class="sidebar-floating-tooltip" role="tooltip" aria-hidden="true"></div>
<div id="sidebarFloatingFlyout" class="sidebar-floating-flyout" role="menu" aria-hidden="true"></div>

<!-- ========================================================= -->

<!-- MAIN CONTENT -->

<!-- ========================================================= -->

<main class="main-content">


<div class="content-wrapper">

    @yield('content')

</div>


</main>

<!-- ========================================================= -->

<!-- BOOTSTRAP JS -->

<!-- ========================================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

<script>
    (function () {
        const STORAGE_KEY = 'eims_sidebar_collapsed';
        const DESKTOP_BREAKPOINT = 992;

        const sidebar = document.getElementById('sidebar');
        const sidebarBody = document.getElementById('sidebarBody');
        const backdrop = document.getElementById('sidebarBackdrop');
        const toggleBtn = document.getElementById('sidebarToggleBtn');
        const toggleIcon = document.getElementById('sidebarToggleIcon');
        const mobileToggleBtn = document.getElementById('mobileSidebarToggleBtn');
        const mobileToggleIcon = document.getElementById('mobileSidebarToggleIcon');
        const tooltipEl = document.getElementById('sidebarFloatingTooltip');
        const flyoutEl = document.getElementById('sidebarFloatingFlyout');

        let activeFlyoutBtn = null;
        let flyoutPinned = false;
        let flyoutCloseTimer = null;
        let isSyntheticResize = false;

        function isDesktopViewport() {
            return window.innerWidth >= DESKTOP_BREAKPOINT;
        }

        function isDesktopCollapsed() {
            return isDesktopViewport() && document.documentElement.classList.contains('sidebar-collapsed');
        }

        function saveCollapsedPreference(collapsed) {
            try {
                if (window.localStorage) {
                    localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
                }
            } catch (e) {}
        }

        function clearFlyoutTimer() {
            if (flyoutCloseTimer) {
                clearTimeout(flyoutCloseTimer);
                flyoutCloseTimer = null;
            }
        }

        function hideTooltip() {
            if (!tooltipEl) return;
            tooltipEl.classList.remove('show');
            tooltipEl.setAttribute('aria-hidden', 'true');
        }

        function showTooltip(targetEl) {
            if (!tooltipEl || !sidebar || !isDesktopCollapsed()) return;
            const textSpan = targetEl.querySelector('.nav-link-text');
            const label = textSpan ? textSpan.textContent.trim() : (targetEl.textContent || '').trim();
            if (!label) return;

            tooltipEl.textContent = label;
            tooltipEl.classList.add('show');
            tooltipEl.setAttribute('aria-hidden', 'false');

            const sidebarRect = sidebar.getBoundingClientRect();
            const itemRect = targetEl.getBoundingClientRect();
            const tipRect = tooltipEl.getBoundingClientRect();

            const left = Math.round(sidebarRect.right + 10);
            const rawTop = itemRect.top + (itemRect.height / 2) - (tipRect.height / 2);
            const clampedTop = Math.round(Math.min(Math.max(8, rawTop), window.innerHeight - tipRect.height - 8));

            tooltipEl.style.left = left + 'px';
            tooltipEl.style.top = clampedTop + 'px';
        }

        function hideFlyout() {
            clearFlyoutTimer();
            flyoutPinned = false;
            if (activeFlyoutBtn) {
                activeFlyoutBtn.classList.remove('flyout-open');
                activeFlyoutBtn = null;
            }
            if (flyoutEl) {
                flyoutEl.classList.remove('show');
                flyoutEl.setAttribute('aria-hidden', 'true');
                flyoutEl.innerHTML = '';
            }
        }

        function scheduleHideFlyout(delayMs) {
            clearFlyoutTimer();
            flyoutCloseTimer = setTimeout(function () {
                if (!flyoutPinned) {
                    hideFlyout();
                }
            }, delayMs || 170);
        }

        function openFlyout(btn, pin) {
            if (!flyoutEl || !sidebar || !isDesktopCollapsed()) return;
            clearFlyoutTimer();
            hideTooltip();

            const targetSelector = btn.getAttribute('data-bs-target') || btn.getAttribute('data-eims-target');
            if (!targetSelector) return;

            const submenuEl = document.querySelector(targetSelector);
            if (!submenuEl) return;

            const childLinks = submenuEl.querySelectorAll('a.nav-link');
            if (!childLinks.length) return;

            if (activeFlyoutBtn && activeFlyoutBtn !== btn) {
                activeFlyoutBtn.classList.remove('flyout-open');
            }

            activeFlyoutBtn = btn;
            flyoutPinned = Boolean(pin);
            btn.classList.add('flyout-open');

            const titleSpan = btn.querySelector('.nav-link-text');
            const groupTitle = titleSpan ? titleSpan.textContent.trim() : 'Menu';

            flyoutEl.innerHTML = '';

            const headerDiv = document.createElement('div');
            headerDiv.className = 'sidebar-floating-flyout-header';
            headerDiv.textContent = groupTitle;
            flyoutEl.appendChild(headerDiv);

            childLinks.forEach(function (srcLink) {
                const itemLink = document.createElement('a');
                itemLink.href = srcLink.getAttribute('href') || '#';
                itemLink.className = 'flyout-link' + (srcLink.classList.contains('active') ? ' active' : '');
                itemLink.setAttribute('role', 'menuitem');

                const srcIcon = srcLink.querySelector('i');
                if (srcIcon) {
                    const iconClone = document.createElement('i');
                    iconClone.className = srcIcon.className;
                    itemLink.appendChild(iconClone);
                }

                const srcText = srcLink.querySelector('.nav-link-text');
                const textNode = document.createElement('span');
                textNode.textContent = srcText ? srcText.textContent.trim() : srcLink.textContent.trim();
                itemLink.appendChild(textNode);

                flyoutEl.appendChild(itemLink);
            });

            flyoutEl.classList.add('show');
            flyoutEl.setAttribute('aria-hidden', 'false');

            const sidebarRect = sidebar.getBoundingClientRect();
            const btnRect = btn.getBoundingClientRect();
            const flyoutRect = flyoutEl.getBoundingClientRect();

            const left = Math.round(sidebarRect.right + 8);
            const rawTop = btnRect.top - 4;
            const clampedTop = Math.round(Math.min(Math.max(70, rawTop), window.innerHeight - flyoutRect.height - 12));

            flyoutEl.style.left = left + 'px';
            flyoutEl.style.top = clampedTop + 'px';
        }

        function syncCollapseTriggers() {
            if (!sidebar) return;
            const groupBtns = sidebar.querySelectorAll('.nav-group-button');
            const collapsed = isDesktopCollapsed();

            groupBtns.forEach(function (btn) {
                if (collapsed) {
                    if (btn.getAttribute('data-bs-toggle') === 'collapse') {
                        btn.setAttribute('data-eims-bs-toggle', 'collapse');
                        btn.removeAttribute('data-bs-toggle');
                    }
                } else {
                    if (btn.getAttribute('data-eims-bs-toggle') === 'collapse') {
                        btn.setAttribute('data-bs-toggle', 'collapse');
                        btn.removeAttribute('data-eims-bs-toggle');
                    }
                }
            });
        }

        function syncToggleButtonState() {
            if (!sidebar) return;

            if (isDesktopViewport()) {
                const collapsed = document.documentElement.classList.contains('sidebar-collapsed');
                if (toggleBtn && toggleIcon) {
                    toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                    toggleBtn.setAttribute('title', collapsed ? 'Perluas sidebar navigasi' : 'Perkecil sidebar navigasi');
                    toggleIcon.className = collapsed ? 'bi bi-text-indent-right fs-5' : 'bi bi-list fs-5';
                }
            } else {
                const drawerOpen = sidebar.classList.contains('show');
                if (toggleBtn && toggleIcon) {
                    toggleBtn.setAttribute('aria-expanded', drawerOpen ? 'true' : 'false');
                    toggleBtn.setAttribute('title', drawerOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                    toggleIcon.className = drawerOpen ? 'bi bi-x-lg fs-5' : 'bi bi-list fs-5';
                }
                if (mobileToggleBtn && mobileToggleIcon) {
                    mobileToggleBtn.setAttribute('aria-expanded', drawerOpen ? 'true' : 'false');
                    mobileToggleBtn.setAttribute('title', drawerOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                    mobileToggleIcon.className = drawerOpen ? 'bi bi-x-lg fs-5' : 'bi bi-list fs-5';
                }
            }
        }

        window.closeMobileDrawer = function () {
            if (!sidebar || !backdrop) return;
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
            document.body.style.overflow = '';
            syncToggleButtonState();
        };

        window.toggleSidebar = function (forceState) {
            if (!sidebar || !backdrop) return;

            if (isDesktopViewport()) {
                const currentlyCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
                const nextCollapsed = typeof forceState === 'boolean' ? !forceState : !currentlyCollapsed;

                hideTooltip();
                hideFlyout();

                document.documentElement.classList.toggle('sidebar-collapsed', nextCollapsed);
                saveCollapsedPreference(nextCollapsed);
                syncCollapseTriggers();
                syncToggleButtonState();

                setTimeout(function () {
                    isSyntheticResize = true;
                    window.dispatchEvent(new Event('resize'));
                    isSyntheticResize = false;
                }, 220);
            } else {
                const shouldOpen = typeof forceState === 'boolean'
                    ? forceState
                    : !sidebar.classList.contains('show');

                sidebar.classList.toggle('show', shouldOpen);
                backdrop.classList.toggle('show', shouldOpen);
                document.body.style.overflow = shouldOpen ? 'hidden' : '';
                syncToggleButtonState();
            }
        };

        if (sidebar) {
            const topLevelLinks = sidebar.querySelectorAll('.sidebar-body > nav > a.nav-link');
            topLevelLinks.forEach(function (link) {
                link.addEventListener('mouseenter', function () {
                    if (isDesktopCollapsed()) {
                        if (!flyoutPinned) hideFlyout();
                        showTooltip(link);
                    }
                });
                link.addEventListener('mouseleave', hideTooltip);
                link.addEventListener('focus', function () {
                    if (isDesktopCollapsed()) {
                        showTooltip(link);
                    }
                });
                link.addEventListener('blur', hideTooltip);
                link.addEventListener('touchstart', function () {
                    if (isDesktopCollapsed()) {
                        showTooltip(link);
                        setTimeout(hideTooltip, 1600);
                    }
                }, { passive: true });
            });

            const groupButtons = sidebar.querySelectorAll('.nav-group-button');
            groupButtons.forEach(function (btn) {
                btn.addEventListener('mouseenter', function () {
                    if (isDesktopCollapsed()) {
                        openFlyout(btn, flyoutPinned && activeFlyoutBtn === btn);
                    }
                });

                btn.addEventListener('mouseleave', function () {
                    if (isDesktopCollapsed() && !flyoutPinned) {
                        scheduleHideFlyout(180);
                    }
                });

                btn.addEventListener('click', function (e) {
                    if (!isDesktopCollapsed()) return;
                    e.preventDefault();
                    e.stopPropagation();

                    if (activeFlyoutBtn === btn && flyoutPinned) {
                        hideFlyout();
                    } else {
                        openFlyout(btn, true);
                        if (e.detail === 0 && flyoutEl) {
                            const firstItem = flyoutEl.querySelector('.flyout-link');
                            if (firstItem) firstItem.focus();
                        }
                    }
                });
            });

            sidebar.addEventListener('click', function (e) {
                const link = e.target.closest('a.nav-link');
                if (!link) return;

                const href = link.getAttribute('href') || '';
                if (href === '#' || link.classList.contains('text-muted')) {
                    e.preventDefault();
                    return;
                }

                if (!isDesktopViewport() && sidebar.classList.contains('show')) {
                    window.closeMobileDrawer();
                }
            });

            const scrollTarget = sidebarBody || sidebar;
            scrollTarget.addEventListener('scroll', function () {
                hideTooltip();
                if (!flyoutPinned) {
                    hideFlyout();
                }
            }, { passive: true });
        }

        if (flyoutEl) {
            flyoutEl.addEventListener('mouseenter', clearFlyoutTimer);
            flyoutEl.addEventListener('mouseleave', function () {
                if (!flyoutPinned) {
                    scheduleHideFlyout(160);
                }
            });
        }

        document.addEventListener('click', function (e) {
            if (!activeFlyoutBtn || !flyoutEl) return;
            if (flyoutEl.contains(e.target) || activeFlyoutBtn.contains(e.target)) return;
            hideFlyout();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                hideTooltip();
                hideFlyout();
                if (!isDesktopViewport() && sidebar && sidebar.classList.contains('show')) {
                    window.closeMobileDrawer();
                }
            }
        });

        window.addEventListener('resize', function () {
            if (isSyntheticResize) return;

            hideTooltip();
            hideFlyout();

            if (isDesktopViewport() && sidebar && sidebar.classList.contains('show')) {
                window.closeMobileDrawer();
            }

            syncCollapseTriggers();
            syncToggleButtonState();
        });

        syncCollapseTriggers();
        syncToggleButtonState();

        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                document.documentElement.classList.add('sidebar-transitions');
            });
        });
    })();
</script>

@stack('scripts')

</body>

</html>
