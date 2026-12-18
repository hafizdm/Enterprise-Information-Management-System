@extends('layouts.app')

@section('title', 'Users & Roles — EIMS')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    .users-index-shell {
        --ed-navy: #142B4A;
        --ed-action: #2563EB;
        --ed-action-hover: #1D4ED8;
        --ed-action-active: #1E40AF;
        --ed-surface: #FFFFFF;
        --ed-surface-muted: #F8FAFC;
        --ed-border: #E2E8F0;
        --ed-border-strong: #CBD5E1;
        --ed-text-primary: #0F172A;
        --ed-text-secondary: #475569;
        --ed-text-muted: #64748B;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ed-text-primary);
        -webkit-font-smoothing: antialiased;
    }

    .users-index-shell .ed-mono {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Breadcrumb & Page Header */
    .users-index-shell .ed-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--ed-text-muted);
        margin-bottom: 8px;
    }

    .users-index-shell .ed-breadcrumb .ed-bc-active {
        color: var(--ed-text-primary);
        font-weight: 500;
    }

    .users-index-shell .ed-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .users-index-shell .ed-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .users-index-shell .ed-page-title {
        font-size: 24px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ed-navy);
        margin: 0;
    }

    .users-index-shell .ed-page-subtitle {
        font-size: 14px;
        color: var(--ed-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .users-index-shell .ed-count-chip {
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
    .users-index-shell .ed-btn {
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

    .users-index-shell .ed-btn i { font-size: 14px; line-height: 1; }

    .users-index-shell .ed-btn-sm {
        height: 30px;
        padding: 0 10px;
        font-size: 12.5px;
        border-radius: 6px;
    }

    .users-index-shell .ed-btn-sm i { font-size: 13px; }

    .users-index-shell .ed-btn-primary {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .users-index-shell .ed-btn-primary:hover {
        background-color: var(--ed-action-hover);
        border-color: var(--ed-action-hover);
        color: #FFFFFF;
    }

    .users-index-shell .ed-btn-primary:active {
        background-color: var(--ed-action-active);
        border-color: var(--ed-action-active);
    }

    .users-index-shell .ed-btn-quiet {
        background-color: var(--ed-surface);
        border-color: var(--ed-border-strong);
        color: #334155;
    }

    .users-index-shell .ed-btn-quiet:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .users-index-shell .ed-btn-outline-blue {
        background-color: var(--ed-surface);
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .users-index-shell .ed-btn-outline-blue:hover {
        background-color: #EFF6FF;
        border-color: #93C5FD;
        color: #1E40AF;
    }

    .users-index-shell .ed-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* Cards */
    .users-index-shell .ed-card {
        background: var(--ed-surface);
        border: 1px solid var(--ed-border);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .users-index-shell .ed-card:last-child { margin-bottom: 0; }

    .users-index-shell .ed-card-body {
        padding: 16px 20px;
    }

    .users-index-shell .ed-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--ed-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .users-index-shell .ed-card-title-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .users-index-shell .ed-card-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--ed-navy);
        margin: 0;
        line-height: 1.35;
    }

    .users-index-shell .ed-scroll-hint {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--ed-text-muted);
    }

    .users-index-shell .ed-scroll-hint.is-visible { display: inline-flex; }

    /* Search Form */
    .users-index-shell .ed-search-form {
        display: flex;
        align-items: flex-end;
        gap: 12px;
        flex-wrap: wrap;
    }

    .users-index-shell .ed-search-field {
        flex: 1 1 320px;
        min-width: 0;
    }

    .users-index-shell .ed-search-field .form-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 6px;
    }

    .users-index-shell .ed-search-field .input-group-text {
        height: 36px;
        background: var(--ed-surface);
        border: 1px solid var(--ed-border-strong);
        border-right: 0;
        border-radius: 8px 0 0 8px;
        color: var(--ed-text-muted);
    }

    .users-index-shell .ed-search-field .form-control {
        height: 36px;
        font-size: 13.5px;
        color: var(--ed-text-primary);
        border: 1px solid var(--ed-border-strong);
        border-left: 0;
        border-radius: 0 8px 8px 0;
        padding-left: 4px;
    }

    .users-index-shell .ed-search-field .form-control:focus {
        box-shadow: none;
        border-color: var(--ed-border-strong);
    }

    .users-index-shell .ed-search-field .input-group:focus-within {
        border-radius: 8px;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    .users-index-shell .ed-search-field .input-group:focus-within .input-group-text,
    .users-index-shell .ed-search-field .input-group:focus-within .form-control {
        border-color: var(--ed-action);
    }

    .users-index-shell .ed-search-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    /* Status & Role Badges */
    .users-index-shell .ed-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 500;
        line-height: 1;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .users-index-shell .ed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .users-index-shell .ed-pill-green { background: #F0FDF4; color: #15803D; border-color: #BBF7D0; }
    .users-index-shell .ed-pill-green .ed-dot { background: #16A34A; }
    .users-index-shell .ed-pill-red { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .users-index-shell .ed-pill-red .ed-dot { background: #DC2626; }

    .users-index-shell .ed-role-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        max-width: 340px;
    }

    .users-index-shell .ed-role-chip {
        display: inline-flex;
        align-items: center;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: var(--ed-surface-muted);
        border: 1px solid var(--ed-border);
        border-radius: 6px;
        padding: 3px 8px;
        line-height: 1.25;
        white-space: nowrap;
    }

    /* Table */
    .users-index-shell .ed-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .users-index-shell .ed-table {
        width: 100%;
        min-width: 820px;
        margin-bottom: 0;
        border-collapse: collapse;
    }

    .users-index-shell .ed-table thead th {
        background: var(--ed-surface-muted);
        color: var(--ed-text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 11px 16px;
        border-bottom: 1px solid var(--ed-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .users-index-shell .ed-table tbody td {
        padding: 12px 16px;
        font-size: 13px;
        color: var(--ed-text-primary);
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .users-index-shell .ed-table tbody tr:last-child td { border-bottom: 0; }
    .users-index-shell .ed-table tbody tr:hover td { background-color: #F8FAFC; }

    .users-index-shell .ed-emp-name {
        font-size: 13.5px;
        font-weight: 400;
        color: var(--ed-text-primary);
        line-height: 1.4;
        white-space: nowrap;
    }

    .users-index-shell .ed-emp-nik {
        font-size: 12px;
        color: var(--ed-text-muted);
        line-height: 1.35;
        white-space: nowrap;
    }

    .users-index-shell .ed-username {
        font-size: 13px;
        font-weight: 500;
        color: var(--ed-text-primary);
        white-space: nowrap;
    }

    .users-index-shell .ed-col-sticky-action {
        position: sticky;
        right: 0;
        background: var(--ed-surface);
        box-shadow: -6px 0 10px -6px rgba(15, 23, 42, 0.08);
        text-align: right;
        white-space: nowrap;
        padding-right: 20px !important;
    }

    .users-index-shell .ed-table thead th.ed-col-sticky-action { background: var(--ed-surface-muted); }
    .users-index-shell .ed-table tbody tr:hover td.ed-col-sticky-action { background: #F8FAFC; }

    .users-index-shell .ed-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .users-index-shell .ed-empty {
        padding: 44px 16px;
        text-align: center;
        color: var(--ed-text-muted);
    }

    .users-index-shell .ed-empty i {
        display: block;
        font-size: 28px;
        color: #94A3B8;
        margin-bottom: 8px;
    }

    .users-index-shell .ed-empty-title {
        font-size: 14px;
        font-weight: 500;
        color: var(--ed-text-primary);
        margin-bottom: 4px;
    }

    /* Footer / Pagination */
    .users-index-shell .ed-card-footer {
        padding: 12px 20px;
        border-top: 1px solid var(--ed-border);
        background: var(--ed-surface);
    }

    .users-index-shell .users-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin: 0;
    }

    .users-index-shell .users-pagination .page-link {
        min-width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 10px;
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

    .users-index-shell .users-pagination .page-link:hover {
        background-color: var(--ed-surface-muted);
        border-color: #94A3B8;
        color: var(--ed-text-primary);
    }

    .users-index-shell .users-pagination .page-item.active .page-link {
        background-color: var(--ed-action);
        border-color: var(--ed-action);
        color: #FFFFFF;
    }

    .users-index-shell .users-pagination .page-item.disabled .page-link {
        background-color: var(--ed-surface-muted);
        border-color: var(--ed-border);
        color: #94A3B8;
        pointer-events: none;
    }

    .users-index-shell .users-pagination .ed-page-ellipsis {
        display: inline-flex;
        align-items: center;
        height: 32px;
        padding: 0 4px;
        font-size: 13px;
        color: var(--ed-text-muted);
        user-select: none;
    }

    @media (max-width: 575.98px) {
        .users-index-shell .ed-page-header .ed-btn { width: 100%; }
        .users-index-shell .ed-search-actions { width: 100%; }
        .users-index-shell .ed-search-actions .ed-btn { flex: 1 1 auto; }
        .users-index-shell .ed-col-sticky-action {
            position: static;
            box-shadow: none;
        }
        .users-index-shell .ed-card-header,
        .users-index-shell .ed-card-body,
        .users-index-shell .ed-card-footer {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4 py-4 users-index-shell">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>System Administration</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Users &amp; Roles</span>
    </nav>

    {{-- Page Header --}}
    <div class="ed-page-header">
        <div>
            <div class="ed-title-row">
                <h1 class="ed-page-title">Users &amp; Roles</h1>
                <span class="ed-count-chip">{{ $users->total() }} Users</span>
            </div>
            <p class="ed-page-subtitle">
                Manage EIMS user accounts, role assignments, and access status.
            </p>
        </div>

        @can('create', \App\Models\User::class)
            <a href="{{ route('users.create') }}" class="ed-btn ed-btn-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Add User</span>
            </a>
        @endcan
    </div>

    {{-- Search Card --}}
    <div class="ed-card">
        <div class="ed-card-body">
            <form method="GET" action="{{ route('users.index') }}" class="ed-search-form" id="usersSearchForm">
                <input type="hidden" name="per_page" value="{{ $perPage ?? 10 }}">

                <div class="ed-search-field">
                    <label for="userSearchInput" class="form-label">Search User</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            id="userSearchInput"
                            name="search"
                            value="{{ $search }}"
                            class="form-control"
                            placeholder="Search by username, employee name, or NIK..."
                            aria-label="Search users"
                        >
                    </div>
                </div>

                <div class="ed-search-actions">
                    @if($search)
                        <a href="{{ route('users.index', ($perPage ?? 10) !== 10 ? ['per_page' => $perPage] : []) }}" class="ed-btn ed-btn-quiet" title="Clear search">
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

    {{-- Users Table Card --}}
    <div class="ed-card">
        <div class="ed-card-header">
            <div class="ed-card-title-group">
                <h2 class="ed-card-title">User Accounts</h2>

                @if($search)
                    <span class="ed-count-chip">Search: "{{ $search }}"</span>
                @endif

                <form method="GET" action="{{ route('users.index') }}" class="d-inline-flex align-items-center gap-2">
                    @if($search)
                        <input type="hidden" name="search" value="{{ $search }}">
                    @endif
                    <label for="usersPerPage" style="font-size: 12.5px; color: var(--ed-text-secondary); margin: 0;">Show</label>
                    <select
                        id="usersPerPage"
                        name="per_page"
                        class="form-select form-select-sm ed-mono"
                        style="width: auto; height: 30px; font-size: 12.5px; border-radius: 6px; padding: 0 28px 0 10px; background-position: right 8px center; appearance: none; -webkit-appearance: none; -moz-appearance: none;"
                        onchange="this.form.submit()"
                    >
                        @foreach(($allowedPerPage ?? [10, 25, 50, 100]) as $opt)
                            <option value="{{ $opt }}" @selected(($perPage ?? 10) == $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <span class="ed-scroll-hint" id="usersScrollHint">
                <i class="bi bi-arrow-left-right"></i>
                <span>Scroll horizontally to view all columns</span>
            </span>
        </div>

        <div class="ed-table-wrap" id="usersTableWrap">
            <table class="ed-table">
                <thead>
                    <tr>
                        <th style="padding-left: 20px;">Employee</th>
                        <th>Username</th>
                        <th>Roles</th>
                        <th>Status</th>
                        <th class="ed-col-sticky-action">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($users as $user)
                        <tr>
                            {{-- Employee --}}
                            <td style="padding-left: 20px;">
                                @if($user->employee)
                                    <div class="ed-emp-name">{{ $user->employee->full_name }}</div>
                                    <div class="ed-emp-nik ed-mono">NIK: {{ $user->employee->nik }}</div>
                                @else
                                    <span style="font-size: 12.5px; color: var(--ed-text-muted); font-style: italic;">No employee linked</span>
                                @endif
                            </td>

                            {{-- Username --}}
                            <td>
                                <span class="ed-username ed-mono">{{ $user->username }}</span>
                            </td>

                            {{-- Roles --}}
                            <td>
                                @if($user->roles->isNotEmpty())
                                    <div class="ed-role-list">
                                        @foreach($user->roles as $role)
                                            <span class="ed-role-chip">{{ $role->name }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="font-size: 12.5px; color: var(--ed-text-muted);">No role</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td>
                                @if($user->is_active)
                                    <span class="ed-pill ed-pill-green"><span class="ed-dot"></span><span>Active</span></span>
                                @else
                                    <span class="ed-pill ed-pill-red"><span class="ed-dot"></span><span>Inactive</span></span>
                                @endif
                            </td>

                            {{-- Action --}}
                            <td class="ed-col-sticky-action">
                                <div class="ed-action-group">
                                    @can('view', $user)
                                        <a href="{{ route('users.show', $user) }}" class="ed-btn ed-btn-sm ed-btn-outline-blue" title="View user" aria-label="View user">
                                            <i class="bi bi-eye"></i>
                                            <span>View</span>
                                        </a>
                                    @endcan

                                    @can('update', $user)
                                        <a href="{{ route('users.edit', $user) }}" class="ed-btn ed-btn-sm ed-btn-quiet" title="Edit user" aria-label="Edit user">
                                            <i class="bi bi-pencil"></i>
                                            <span>Edit</span>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="ed-empty">
                                    <i class="bi bi-people"></i>
                                    <div class="ed-empty-title">No users found</div>
                                    <div style="font-size: 13px;">
                                        @if($search)
                                            No users match "{{ $search }}".
                                        @else
                                            No user accounts have been created yet.
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Footer --}}
        @if($users->total() > 0)
            <div class="ed-card-footer">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                    <div class="text-muted ed-mono" style="font-size: 12px;">
                        Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} users
                    </div>

                    @if($users->hasPages())
                        @php
                            $currentPage = $users->currentPage();
                            $lastPage = $users->lastPage();
                            if ($lastPage <= 6) {
                                $pageItems = range(1, $lastPage);
                            } elseif ($currentPage <= 4) {
                                $pageItems = [1, 2, 3, 4, 5, '...', $lastPage];
                            } elseif ($currentPage >= $lastPage - 3) {
                                $pageItems = [1, '...', $lastPage - 4, $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
                            } else {
                                $pageItems = [$currentPage - 2, $currentPage - 1, $currentPage, $currentPage + 1, $currentPage + 2, '...', $lastPage];
                            }
                        @endphp
                        <nav class="users-pagination" aria-label="User pagination">
                            <ul class="pagination pagination-sm">
                                @if ($users->onFirstPage())
                                    <li class="page-item disabled" aria-disabled="true">
                                        <span class="page-link">Previous</span>
                                    </li>
                                @else
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $users->previousPageUrl() }}" rel="prev">Previous</a>
                                    </li>
                                @endif

                                @foreach ($pageItems as $item)
                                    @if ($item === '...')
                                        <li class="page-item disabled" aria-disabled="true">
                                            <span class="ed-page-ellipsis">...</span>
                                        </li>
                                    @elseif ($item == $currentPage)
                                        <li class="page-item active" aria-current="page"><span class="page-link">{{ $item }}</span></li>
                                    @else
                                        <li class="page-item"><a class="page-link" href="{{ $users->url($item) }}">{{ $item }}</a></li>
                                    @endif
                                @endforeach

                                @if ($users->hasMorePages())
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $users->nextPageUrl() }}" rel="next">Next</a>
                                    </li>
                                @else
                                    <li class="page-item disabled" aria-disabled="true">
                                        <span class="page-link">Next</span>
                                    </li>
                                @endif
                            </ul>
                        </nav>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrap = document.getElementById('usersTableWrap');
    const hint = document.getElementById('usersScrollHint');
    if (!wrap || !hint) return;

    function updateScrollHint() {
        hint.classList.toggle('is-visible', wrap.scrollWidth > wrap.clientWidth + 2);
    }

    updateScrollHint();
    window.addEventListener('resize', updateScrollHint);
});
</script>
@endsection
