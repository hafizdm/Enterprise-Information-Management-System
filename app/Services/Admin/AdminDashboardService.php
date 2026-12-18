<?php

namespace App\Services\Admin;

use App\Models\SystemActivityLog;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminDashboardService
{
    /**
     * Build dashboard summary strictly from User, Role, Permission, and User Management activity data.
     */
    public function getDashboardData(): array
    {
        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $inactiveUsers = User::where('is_active', false)->count();
        $mustChangePasswordUsers = User::where('must_change_password', true)->count();
        $usersWithoutRoles = User::doesntHave('roles')->count();
        $activeRate = $totalUsers > 0 ? round(($activeUsers / $totalUsers) * 100, 1) : 0.0;

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount(['users', 'permissions'])
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->get();

        $totalRoles = $roles->count();
        $rolesWithUsers = $roles->where('users_count', '>', 0)->count();

        $permissionNames = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name');

        $totalPermissions = $permissionNames->count();
        $permissionGroupsCount = $permissionNames
            ->map(fn (string $name) => str_contains($name, '.') ? explode('.', $name, 2)[0] : 'general')
            ->unique()
            ->count();

        $recentUsers = User::query()
            ->with(['employee', 'roles'])
            ->latest()
            ->limit(6)
            ->get();

        $recentSystemLogs = SystemActivityLog::query()
            ->with('user.employee')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return [
            'summary' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'inactive_users' => $inactiveUsers,
                'active_rate' => $activeRate,
                'must_change_password_users' => $mustChangePasswordUsers,
                'users_without_roles' => $usersWithoutRoles,
                'total_roles' => $totalRoles,
                'roles_with_users' => $rolesWithUsers,
                'total_permissions' => $totalPermissions,
                'permission_groups_count' => $permissionGroupsCount,
            ],
            'roles' => $roles,
            'role_chart' => [
                'labels' => $roles->pluck('name')->values()->all(),
                'user_counts' => $roles->pluck('users_count')->map(fn ($v) => (int) $v)->values()->all(),
                'permission_counts' => $roles->pluck('permissions_count')->map(fn ($v) => (int) $v)->values()->all(),
            ],
            'recent_users' => $recentUsers,
            'recent_system_logs' => $recentSystemLogs,
        ];
    }
}
