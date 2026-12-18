@php
    $summary = $adminData['summary'] ?? [];
    $roles = $adminData['roles'] ?? collect();
    $roleChart = $adminData['role_chart'] ?? ['labels' => [], 'user_counts' => [], 'permission_counts' => []];
    $recentUsers = $adminData['recent_users'] ?? collect();
    $recentSystemLogs = $adminData['recent_system_logs'] ?? collect();
@endphp

<div class="admin-dashboard-shell">
    <nav aria-label="breadcrumb" class="ed-breadcrumb">
        <span>System Administration</span>
        <span>/</span>
        <span class="ed-bc-active" aria-current="page">Dashboard</span>
    </nav>

    <div class="ed-page-header">
        <div>
            <h1 class="ed-page-title">Administrator Dashboard</h1>
            <p class="ed-page-subtitle">Overview of user accounts, role assignments, and authorization governance.</p>
        </div>

        <div class="ed-header-actions">
            <a href="{{ route('admin.system-activity-logs.index', ['module' => 'User Management']) }}" class="ed-btn ed-btn-quiet">
                <i class="bi bi-clock-history"></i>
                <span>Activity Log</span>
            </a>
            <a href="{{ route('users.index') }}" class="ed-btn ed-btn-primary">
                <i class="bi bi-people"></i>
                <span>Manage Users &amp; Roles</span>
            </a>
        </div>
    </div>

    {{-- Row 1: Summary Metrics (Strictly from Users, Roles, Permissions) --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ed-kpi-card">
                <div class="ed-kpi-head">
                    <span class="ed-kpi-label">Total Users</span>
                    <span class="ed-kpi-icon"><i class="bi bi-people"></i></span>
                </div>
                <div class="ed-kpi-value ed-mono">{{ number_format($summary['total_users'] ?? 0) }}</div>
                <div class="ed-kpi-meta">
                    <span class="ed-mono">{{ number_format($summary['active_users'] ?? 0) }}</span> Active ·
                    <span class="ed-mono">{{ number_format($summary['inactive_users'] ?? 0) }}</span> Inactive
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ed-kpi-card">
                <div class="ed-kpi-head">
                    <span class="ed-kpi-label">Active Accounts</span>
                    <span class="ed-kpi-icon"><i class="bi bi-person-check"></i></span>
                </div>
                <div class="ed-kpi-value ed-mono">{{ number_format($summary['active_users'] ?? 0) }}</div>
                <div class="ed-kpi-meta">
                    <span class="ed-mono">{{ number_format($summary['active_rate'] ?? 0, 1) }}%</span> active rate ·
                    <span class="ed-mono">{{ number_format($summary['must_change_password_users'] ?? 0) }}</span> pending password reset
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ed-kpi-card">
                <div class="ed-kpi-head">
                    <span class="ed-kpi-label">Total Roles</span>
                    <span class="ed-kpi-icon"><i class="bi bi-shield-lock"></i></span>
                </div>
                <div class="ed-kpi-value ed-mono">{{ number_format($summary['total_roles'] ?? 0) }}</div>
                <div class="ed-kpi-meta">
                    <span class="ed-mono">{{ number_format($summary['roles_with_users'] ?? 0) }}</span> roles assigned to users
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ed-kpi-card">
                <div class="ed-kpi-head">
                    <span class="ed-kpi-label">Total Permissions</span>
                    <span class="ed-kpi-icon"><i class="bi bi-key"></i></span>
                </div>
                <div class="ed-kpi-value ed-mono">{{ number_format($summary['total_permissions'] ?? 0) }}</div>
                <div class="ed-kpi-meta">
                    Across <span class="ed-mono">{{ number_format($summary['permission_groups_count'] ?? 0) }}</span> module groups
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: Authorization Overview --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-7">
            <div class="ed-card h-100">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Users by Role</h2>
                        <p class="ed-card-subtitle">Distribution of user accounts across configured authorization roles.</p>
                    </div>
                    @if(($summary['users_without_roles'] ?? 0) > 0)
                        <span class="ed-meta-chip ed-mono">
                            {{ number_format($summary['users_without_roles']) }} unassigned
                        </span>
                    @endif
                </div>
                <div class="ed-card-body">
                    @if($roles->count() > 0)
                        <div class="ed-chart-box">
                            <canvas id="adminRoleChart"></canvas>
                        </div>
                    @else
                        <div class="ed-empty-inline">No roles configured.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="ed-card h-100">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Role &amp; Permission Coverage</h2>
                        <p class="ed-card-subtitle">Assigned users and permissions per role.</p>
                    </div>
                    <a href="{{ route('users.index') }}" class="ed-link-quiet">View Users</a>
                </div>
                <div class="ed-table-wrap">
                    <table class="ed-table">
                        <thead>
                            <tr>
                                <th style="padding-left: 20px;">Role</th>
                                <th class="text-end" style="width: 90px;">Users</th>
                                <th class="text-end" style="width: 110px; padding-right: 20px;">Permissions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $role)
                                <tr>
                                    <td style="padding-left: 20px; font-weight: 500;">{{ $role->name }}</td>
                                    <td class="text-end ed-mono">{{ number_format($role->users_count) }}</td>
                                    <td class="text-end ed-mono" style="padding-right: 20px; color: var(--ed-text-secondary);">
                                        {{ number_format($role->permissions_count) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4" style="color: var(--ed-text-muted);">
                                        No roles found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3: Recent User Accounts & Recent System Activity Log --}}
    <div class="row g-3">
        <div class="col-12 col-xl-6">
            <div class="ed-card h-100">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Recent User Accounts</h2>
                        <p class="ed-card-subtitle">Latest user accounts registered in Users &amp; Roles.</p>
                    </div>
                    <a href="{{ route('users.index') }}" class="ed-link-quiet">All Users</a>
                </div>
                <div class="ed-table-wrap">
                    <table class="ed-table">
                        <thead>
                            <tr>
                                <th style="padding-left: 20px;">User</th>
                                <th>Roles</th>
                                <th style="width: 100px; padding-right: 20px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentUsers as $account)
                                <tr>
                                    <td style="padding-left: 20px;">
                                        <a href="{{ route('users.show', $account) }}" class="ed-user-link">
                                            {{ $account->employee?->full_name ?? $account->username }}
                                        </a>
                                        <div class="ed-mono" style="font-size: 11.5px; color: var(--ed-text-muted);">
                                            {{ $account->username }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @forelse($account->roles as $role)
                                                <span class="ed-role-chip">{{ $role->name }}</span>
                                            @empty
                                                <span style="font-size: 12px; color: var(--ed-text-muted);">No role</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td style="padding-right: 20px;">
                                        @if($account->is_active)
                                            <span class="ed-status-pill ed-status-active">
                                                <span class="ed-status-dot"></span>
                                                <span>Active</span>
                                            </span>
                                        @else
                                            <span class="ed-status-pill ed-status-inactive">
                                                <span class="ed-status-dot"></span>
                                                <span>Inactive</span>
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4" style="color: var(--ed-text-muted);">
                                        No user accounts found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="ed-card h-100">
                <div class="ed-card-header">
                    <div>
                        <h2 class="ed-card-title">Recent System Activity Log</h2>
                        <p class="ed-card-subtitle">Latest recorded activities across EIMS modules.</p>
                    </div>
                    <a href="{{ route('admin.system-activity-logs.index') }}" class="ed-link-quiet">View All</a>
                </div>
                <div class="ed-card-body p-0">
                    @forelse($recentSystemLogs as $log)
                        <a href="{{ route('admin.system-activity-logs.show', $log) }}" class="ed-activity-item">
                            <div class="ed-activity-main">
                                <div class="ed-activity-top">
                                    <span class="ed-activity-actor">{{ $log->user?->employee?->full_name ?? $log->actor_name ?? 'System' }}</span>
                                    @if($log->module)
                                        <span class="ed-role-chip">{{ $log->module }}</span>
                                    @endif
                                    <span class="ed-action-chip ed-mono">{{ $log->action }}</span>
                                </div>
                                <div class="ed-activity-desc">{{ $log->description }}</div>
                            </div>
                            <div class="ed-activity-time ed-mono">
                                {{ $log->created_at?->format('d M Y H:i') ?? '—' }}
                            </div>
                        </a>
                    @empty
                        <div class="ed-empty-inline">
                            No system activity recorded yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
