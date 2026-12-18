@extends('layouts.app')

@section('title', 'Employee Directory — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .employee-directory-shell {
        --ed-navy: #142B4A;
        --ed-action: #2563EB;
        --ed-action-hover: #1D4ED8;
        --ed-action-active: #1E40AF;
        --ed-bg: #F5F7FA;
        --ed-surface: #FFFFFF;
        --ed-surface-muted: #F8FAFC;
        --ed-border: #E2E8F0;
        --ed-border-strong: #CBD5E1;
        --ed-text-primary: #0F172A;
        --ed-text-secondary: #475569;
        --ed-text-muted: #64748B;
        --ed-success: #16A34A;
        --ed-warning: #D97706;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ed-text-primary);
        -webkit-font-smoothing: antialiased;
    }

    .employee-directory-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Page Header */
    .employee-directory-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .employee-directory-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .employee-directory-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .employee-directory-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .employee-directory-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .employee-directory-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .employee-directory-shell .ed-count-chip {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        padding: 3px 10px;
        white-space: nowrap;
    }

    /* Buttons */
    .employee-directory-shell .ed-btn {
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

    .employee-directory-shell .ed-btn i {
        font-size: 14px;
        line-height: 1;
    }

    .employee-directory-shell .ed-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .employee-directory-shell .ed-btn-sm i {
        font-size: 13px;
    }

    .employee-directory-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .employee-directory-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .employee-directory-shell .ed-btn-primary:active {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
        color: #FFFFFF;
    }

    .employee-directory-shell .ed-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .employee-directory-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .employee-directory-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .employee-directory-shell .ed-btn-quiet:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25);
    }

    .employee-directory-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .employee-directory-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .employee-directory-shell .ed-btn-outline-blue:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    /* Surface Cards */
    .employee-directory-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .employee-directory-shell .ed-card:last-child {
        margin-bottom: 0;
    }

    .employee-directory-shell .ed-card-body {
        padding: 16px 20px;
    }

    .employee-directory-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        background: var(--ed-surface);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .employee-directory-shell .ed-card-title-group {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .employee-directory-shell .ed-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .employee-directory-shell .ed-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
    }

    .employee-directory-shell .ed-scroll-hint.is-visible {
        display: inline-flex;
    }

    /* Search Form */
    .employee-directory-shell .ed-search-form {
        display: flex;
        align-items: flex-end;
        gap: 12px;
        flex-wrap: wrap;
    }

    .employee-directory-shell .ed-search-field {
        flex: 1 1 320px;
        min-width: 0;
    }

    .employee-directory-shell .ed-search-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    .employee-directory-shell .form-label {
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
        line-height: 1.35;
    }

    .employee-directory-shell .form-control {
        font-size: 13px;
        color: var(--ed-text-primary);
        background-color: var(--ed-surface);
        border: 1px solid var(--ed-border-strong);
        border-radius: 8px;
        height: 36px;
        min-height: 36px;
        padding: 6px 11px;
        line-height: 1.4;
        box-shadow: none;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .employee-directory-shell .input-group .form-control {
        height: 36px;
        min-height: 36px;
    }

    .employee-directory-shell .input-group-text {
        font-size: 13px;
        color: var(--ed-text-muted);
        background-color: var(--ed-surface-muted);
        border: 1px solid var(--ed-border-strong);
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
        height: 36px;
        padding: 0 10px;
    }

    .employee-directory-shell .input-group > .form-control:not(:first-child) {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }

    .employee-directory-shell .form-control::placeholder {
        color: #94A3B8;
    }

    .employee-directory-shell .form-control:focus {
        border-color: var(--ed-action);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        outline: none;
    }

    /* Status Badges */
    .employee-directory-shell .ed-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.35;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .employee-directory-shell .ed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .employee-directory-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .employee-directory-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .employee-directory-shell .ed-pill-amber { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
    .employee-directory-shell .ed-pill-amber .ed-dot { background: #D97706; }
    .employee-directory-shell .ed-pill-slate { background: #F8FAFC; color: #475569; border-color: #E2E8F0; }
    .employee-directory-shell .ed-pill-slate .ed-dot { background: #64748B; }

    /* Table */
    .employee-directory-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .employee-directory-shell .ed-table {
        width: 100%;
        min-width: 880px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .employee-directory-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 14px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .employee-directory-shell .ed-table tbody td {
        padding: 12px 14px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .employee-directory-shell .ed-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .employee-directory-shell .ed-table tbody tr:hover td {
        background-color: #F8FAFC;
    }

    .employee-directory-shell .ed-emp-name {
        font-size: 13.5px;
        font-weight: 400;
        color: var(--ed-text-primary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .employee-directory-shell .ed-emp-email {
        font-size: 12.5px;
        color: var(--ed-text-secondary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .employee-directory-shell .ed-org-text {
        font-size: 13px;
        color: #334155;
        line-height: 1.4;
        white-space: nowrap;
    }

    .employee-directory-shell .ed-project-tag {
        display: inline-block;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        padding: 2px 8px;
        line-height: 1.4;
        white-space: nowrap;
    }

    .employee-directory-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .employee-directory-shell .ed-table thead th.ed-col-sticky-action {
        background: var(--ed-surface-muted);
    }

    .employee-directory-shell .ed-table tbody tr:hover td.ed-col-sticky-action {
        background: #F8FAFC;
    }

    .employee-directory-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    /* Footer / Pagination */
    .employee-directory-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface);
    }

    .employee-directory-shell .employee-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .employee-directory-shell .employee-pagination .page-link {
        min-width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 8px;
        border: 1px solid var(--ed-border-strong);
        border-radius: 6px !important;
        background: var(--ed-surface);
        color: #334155;
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 12.5px;
        font-weight: 500;
        line-height: 1;
        text-decoration: none;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .employee-directory-shell .employee-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .employee-directory-shell .employee-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .employee-directory-shell .employee-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    .employee-directory-shell .employee-pagination .page-link:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    @media (max-width: 575.98px) {
        .employee-directory-shell .ed-page-header .ed-btn {
            width: 100%;
        }

        .employee-directory-shell .ed-search-actions {
            width: 100%;
        }

        .employee-directory-shell .ed-search-actions .ed-btn {
            flex: 1 1 auto;
        }

        .employee-directory-shell .ed-card-header,
        .employee-directory-shell .ed-card-body,
        .employee-directory-shell .ed-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 employee-directory-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>HR Management</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Employee Directory</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Employee Directory</h1>
                <span class="ed-count-chip">{{ $employees->total() }} Employees</span>
            </div>
            <p class="ed-page-subtitle">
                Manage employee master data, organizational placement, and account access.
            </p>
        </div>

        @can('employee.create')
            <a href="{{ route('employees.create') }}" class="ed-btn ed-btn-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Add Employee</span>
            </a>
        @endcan
    </div>

    {{-- Search Card --}}
    <div class="ed-card">
        <div class="ed-card-body">
            <form method="GET" action="{{ route('employees.index') }}" class="ed-search-form" id="employeeSearchForm">
                <div class="ed-search-field">
                    <label for="employeeSearch" class="form-label">Search Employee</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            id="employeeSearch"
                            name="search"
                            class="form-control"
                            placeholder="Search by NIK, name, or email..."
                            value="{{ $search }}"
                        >
                    </div>
                </div>

                <div class="ed-search-actions">
                    @if($search)
                        <a href="{{ route('employees.index') }}" class="ed-btn ed-btn-quiet" title="Clear search">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                    <button type="submit" class="ed-btn ed-btn-primary">
                        <i class="bi bi-search"></i>
                        <span>Search</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Employee Directory Table Card --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <div class="ed-card-title-group">
                <h2 class="ed-card-title">Employee Master Data</h2>
                @if($search)
                    <span class="ed-count-chip">
                        Search: "{{ $search }}"
                    </span>
                @endif
            </div>

            <span class="ed-scroll-hint" id="employeeScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll horizontally to view all columns</span>
            </span>
        </div>

        <div class="ed-table-wrap" id="employeeTableWrap">
            <table class="ed-table" id="employeeTable">
                <thead>
                    <tr>
                        <th style="padding-left: 16px; min-width: 130px;">Employee Name</th>
                        <th style="min-width: 90px;">NIK</th>
                        <th style="min-width: 140px;">Email</th>
                        <th style="min-width: 100px;">Division</th>
                        <th style="min-width: 125px;">Position</th>
                        <th style="min-width: 110px;">Project</th>
                        <th style="min-width: 90px;">Status</th>
                        <th style="min-width: 90px;">Account</th>
                        <th class="ed-col-sticky-action" style="width: 125px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            {{-- Employee Name --}}
                            <td style="padding-left: 16px;">
                                <div class="ed-emp-name">{{ $employee->full_name }}</div>
                            </td>

                            {{-- NIK --}}
                            <td class="ed-mono text-nowrap" style="font-size: 12.5px; color: #334155;">
                                {{ $employee->nik }}
                            </td>

                            {{-- Email --}}
                            <td>
                                @if($employee->email)
                                    <span class="ed-emp-email">{{ $employee->email }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            {{-- Division --}}
                            <td>
                                <span class="ed-org-text">{{ $employee->division?->name ?? '-' }}</span>
                            </td>

                            {{-- Position --}}
                            <td>
                                <span class="ed-org-text">{{ $employee->position?->name ?? '-' }}</span>
                            </td>

                            {{-- Project --}}
                            <td>
                                @if($employee->project)
                                    <span class="ed-project-tag">{{ $employee->project->name }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            {{-- Employee Status --}}
                            <td class="text-nowrap">
                                @if ($employee->employee_status === 'Permanent')
                                    <span class="ed-pill ed-pill-green">
                                        <span class="ed-dot"></span>
                                        <span>Permanent</span>
                                    </span>
                                @else
                                    <span class="ed-pill ed-pill-amber">
                                        <span class="ed-dot"></span>
                                        <span>Contract</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Account --}}
                            <td class="text-nowrap">
                                @if ($employee->user)
                                    <span class="ed-pill ed-pill-green">
                                        <span class="ed-dot"></span>
                                        <span>Active</span>
                                    </span>
                                @else
                                    <span class="ed-pill ed-pill-slate">
                                        <span class="ed-dot"></span>
                                        <span>No Account</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Action --}}
                            <td class="ed-col-sticky-action">
                                <div class="ed-action-group">
                                    <a href="{{ route('employees.show', $employee) }}" class="ed-btn ed-btn-sm ed-btn-outline-blue" title="View employee">
                                        <i class="bi bi-eye"></i>
                                        <span>View</span>
                                    </a>

                                    @can('update', $employee)
                                        <a href="{{ route('employees.edit', $employee) }}" class="ed-btn ed-btn-sm ed-btn-quiet" title="Edit employee">
                                            <i class="bi bi-pencil"></i>
                                            <span>Edit</span>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-2 d-block mb-2 text-secondary"></i>
                                <div class="fw-semibold text-dark mb-1">No employees found</div>
                                <div class="small mb-2">
                                    @if($search)
                                        No employees match your search criteria "{{ $search }}".
                                    @else
                                        There are no employee records available yet.
                                    @endif
                                </div>
                                @if($search)
                                    <a href="{{ route('employees.index') }}" class="ed-btn ed-btn-sm ed-btn-quiet mt-1">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                        <span>Reset Search</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($employees->hasPages())
            <div class="ed-card-footer">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                    <div class="text-muted ed-mono" style="font-size: 12px;">
                        Showing {{ $employees->firstItem() }}–{{ $employees->lastItem() }} of {{ $employees->total() }} employees
                    </div>

                    <nav aria-label="Employee pagination" class="employee-pagination">
                        <ul class="pagination">
                            {{-- Previous --}}
                            @if ($employees->onFirstPage())
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link" aria-label="Previous"><i class="bi bi-chevron-left"></i></span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $employees->previousPageUrl() }}" rel="prev" aria-label="Previous">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                            @endif

                            {{-- Page Numbers --}}
                            @foreach ($employees->getUrlRange(1, $employees->lastPage()) as $page => $url)
                                @if ($page == $employees->currentPage())
                                    <li class="page-item active" aria-current="page">
                                        <span class="page-link">{{ $page }}</span>
                                    </li>
                                @else
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                    </li>
                                @endif
                            @endforeach

                            {{-- Next --}}
                            @if ($employees->hasMorePages())
                                <li class="page-item">
                                    <a class="page-link" href="{{ $employees->nextPageUrl() }}" rel="next" aria-label="Next">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            @else
                                <li class="page-item disabled" aria-disabled="true">
                                    <span class="page-link" aria-label="Next"><i class="bi bi-chevron-right"></i></span>
                                </li>
                            @endif
                        </ul>
                    </nav>
                </div>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('employeeTableWrap');
    const hint = document.getElementById('employeeScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        const overflows = wrap.scrollWidth > wrap.clientWidth + 2;
        hint.classList.toggle('is-visible', overflows);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
