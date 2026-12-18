<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Permissions
        |--------------------------------------------------------------------------
        */

        $permissions = [
            // Dashboard
            'dashboard.view',

            // Employee
            'employee.view-own',
            'employee.update-own',
            'employee.view-any',
            'employee.create',
            'employee.update-any',
            'employee.delete',

            // User
            'user.view',
            'user.create',
            'user.update',
            'user.delete',

            // Role
            'role.view',
            'role.create',
            'role.update',
            'role.delete',

            // Permission
            'permission.view',
            'permission.manage',

            // SPD
            'spd.view-own',
            'spd.create',
            'spd.approve',
            'spd.view-any',
            'spd.delete',

            // SPD Report
            'spd-report.view-own',
            'spd-report.create',
            'spd-report.view-approval',
            'spd-report.approve',
            'spd-report.reject',
            'spd-report.view-any',

            // Cost Level
            'cost-level.view',
            'cost-level.create',
            'cost-level.update',
            'cost-level.delete',

            // Cash Advance
            'ca.view-own',
            'ca.create',
            'ca.approve',

            // RFP
            'rfp.view-own',
            'rfp.create',
            'rfp.approve',

            // Leave
            'leave.view-own',
            'leave.view-any',
            'leave.create',
            'leave.approve',

            // Reports
            'report.view',
            'report.export',

            // Travel Management (Booking Phase)
            'travel.view-queue',
            'travel.site-request',
            'travel.select-quotation',
            'travel.manage',
            'travel.vendor-manage',
            'travel.inquiry',
            'travel.review-quotation',
            'travel.final-booking',
            'travel.verify-ticket',
            'travel.rfp-view',
            'travel.rfp-create',
            'travel.rfp-manage',
            'travel.rfp-monitor',
            'travel.rfp-mark-paid',
            'travel.vendor-credit-limit-view',
            'travel.vendor-credit-limit-manage',
            'travel.finance-dashboard-view',
            'travel.vendor-payment-report-view',
            'travel.vendor-outstanding-report-view',

            // Dynamic Notification Setting & System Activity Log (System Administrator only)
            'notification-setting.view',
            'notification-setting.manage',
            'system-activity-log.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Roles
        |--------------------------------------------------------------------------
        */

        $roles = [
            'System Administrator',
            'Employee',
            'Employee Approval',
            'Finance',
            'HRD',
            'Document Control',
            'Board of Director',
            'HR/GA Site',
            'GA HO',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Role Permissions
        |--------------------------------------------------------------------------
        */

        // Travel operational permissions (booking queues, RFP lifecycle) and executive finance dashboard reserved for HRD, GA HO, Site, Finance, and BOD
        $travelOperationalPermissions = [
            'travel.view-queue',
            'travel.site-request',
            'travel.select-quotation',
            'travel.manage',
            'travel.inquiry',
            'travel.review-quotation',
            'travel.final-booking',
            'travel.verify-ticket',
            'travel.rfp-view',
            'travel.rfp-create',
            'travel.rfp-manage',
            'travel.rfp-monitor',
            'travel.rfp-mark-paid',
            'travel.finance-dashboard-view',
            'travel.vendor-payment-report-view',
            'travel.vendor-outstanding-report-view',
        ];

        $rolePermissions = [
            'System Administrator' => array_values(array_diff($permissions, $travelOperationalPermissions)),

            'Employee' => [
                'dashboard.view',

                'employee.view-own',
                'employee.update-own',

                'spd.view-own',

                'spd-report.view-own',
                'spd-report.create',

                'ca.view-own',
                'ca.create',

                'rfp.view-own',
                'rfp.create',

                'leave.view-own',
                'leave.create',
            ],

            'Employee Approval' => [
                'dashboard.view',

                'employee.view-any',

                'spd.view-own',
                'spd.approve',

                'spd-report.view-approval',
                'spd-report.approve',
                'spd-report.reject',

                'ca.approve',

                'rfp.approve',

                'leave.approve',
            ],

            'Finance' => [
                'dashboard.view',

                'employee.view-own',
                'employee.update-own',

                'spd.view-own',

                'ca.view-own',
                'ca.approve',

                'rfp.view-own',
                'rfp.approve',

                'report.view',
                'report.export',

                'travel.rfp-view',
                'travel.rfp-monitor',
                'travel.rfp-mark-paid',
                'travel.vendor-credit-limit-view',
                'travel.finance-dashboard-view',
                'travel.vendor-payment-report-view',
                'travel.vendor-outstanding-report-view',
            ],

            'HRD' => [
                'dashboard.view',

                'employee.view-any',
                'employee.create',
                'employee.update-any',
                'employee.delete',

                'spd.view-any',
                'spd.create',
                'spd.delete',

                'spd-report.view-any',

                'leave.view-any',

                'report.view',
                'report.export',

                'travel.view-queue',
                'travel.manage',
                'travel.inquiry',
                'travel.review-quotation',
                'travel.final-booking',
                'travel.verify-ticket',
                'travel.site-request',
                'travel.select-quotation',
                'travel.vendor-credit-limit-view',
            ],

            'GA HO' => [
                'dashboard.view',
                'employee.view-own',
                'spd.view-own',
                'travel.rfp-view',
                'travel.rfp-create',
                'travel.rfp-manage',
                'travel.vendor-credit-limit-view',
            ],

            'Document Control' => [
                'dashboard.view',

                'employee.view-any',

                'rfp.view-own',
                'rfp.approve',

                'report.view',
                'report.export',
            ],

            'Board of Director' => [
                'dashboard.view',

                'employee.view-any',

                'report.view',
                'report.export',

                'travel.finance-dashboard-view',
            ],

            'HR/GA Site' => [
                'dashboard.view',
                'spd.view-own',
                'travel.view-queue',
                'travel.site-request',
                'travel.select-quotation',
            ],
        ];

        // Ensure deprecated Travel Vendor role and permissions are removed
        Role::where('name', 'Travel Vendor')->delete();
        Permission::whereIn('name', [
            'travel.vendor-portal',
            'travel.vendor-quotation-submit',
            'travel.vendor-ticket-upload',
        ])->delete();

        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role) {
                $role->syncPermissions($permissionNames);
            }
        }
    }
}

