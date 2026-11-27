<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Dashboard
            'dashboard.view',

            // Passports
            'passports.view',
            'passports.view_unmasked',
            'passports.create',
            'passports.approve_duplicate_exception',
            'passports.print_qr',

            // Documents
            'documents.upload',
            'documents.download',

            // Foreign Agencies & Diplomatic Missions
            'agencies.view',
            'agencies.manage',

            // Physical Storage
            'storage.view',
            'storage.manage_structure',
            'storage.assign',
            'storage.reconcile',

            // Custody & Movement
            'custody.view',
            'custody.initiate',
            'custody.acknowledge',
            'custody.approve_external',
            'custody.return',

            // Investigations & Holds
            'investigations.view',
            'investigations.create',
            'investigations.update',
            'investigations.manage_holds',
            'investigations.lift_holds',

            // Release Management
            'releases.view',
            'releases.create',
            'releases.verify',
            'releases.approve',
            'releases.execute',

            // Reports & Analytics
            'reports.view',
            'reports.export',

            // Audit Trail
            'audit.view',
            'audit.verify',

            // User & System Management
            'users.view',
            'users.manage',
            'settings.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roleMatrix = [
            'Super Admin' => $permissions,

            'System Administrator' => $permissions,

            'Unit Commander' => [
                'dashboard.view',
                'passports.view', 'passports.view_unmasked', 'passports.create', 'passports.approve_duplicate_exception', 'passports.print_qr',
                'documents.upload', 'documents.download',
                'agencies.view', 'agencies.manage',
                'storage.view', 'storage.manage_structure', 'storage.assign', 'storage.reconcile',
                'custody.view', 'custody.initiate', 'custody.acknowledge', 'custody.approve_external', 'custody.return',
                'investigations.view', 'investigations.create', 'investigations.update', 'investigations.manage_holds', 'investigations.lift_holds',
                'releases.view', 'releases.create', 'releases.verify', 'releases.approve', 'releases.execute',
                'reports.view', 'reports.export',
                'audit.view', 'audit.verify',
                'users.view',
            ],

            'Records Officer' => [
                'dashboard.view',
                'passports.view', 'passports.view_unmasked', 'passports.create', 'passports.print_qr',
                'documents.upload', 'documents.download',
                'agencies.view', 'agencies.manage',
                'storage.view', 'storage.assign',
                'custody.view', 'custody.acknowledge',
                'reports.view', 'reports.export',
            ],

            'Custody Officer' => [
                'dashboard.view',
                'passports.view', 'passports.print_qr',
                'documents.upload', 'documents.download',
                'agencies.view',
                'storage.view', 'storage.manage_structure', 'storage.assign', 'storage.reconcile',
                'custody.view', 'custody.initiate', 'custody.acknowledge', 'custody.return',
                'reports.view',
            ],

            'Investigating Officer' => [
                'dashboard.view',
                'passports.view', 'passports.view_unmasked',
                'documents.upload', 'documents.download',
                'agencies.view',
                'storage.view',
                'custody.view', 'custody.initiate', 'custody.acknowledge',
                'investigations.view', 'investigations.create', 'investigations.update', 'investigations.manage_holds',
                'reports.view',
            ],

            'Release Officer' => [
                'dashboard.view',
                'passports.view', 'passports.view_unmasked',
                'documents.upload', 'documents.download',
                'agencies.view',
                'storage.view',
                'custody.view', 'custody.acknowledge',
                'investigations.view',
                'releases.view', 'releases.create', 'releases.verify', 'releases.execute',
                'reports.view',
            ],

            'Audit Officer' => [
                'dashboard.view',
                'passports.view', 'passports.view_unmasked',
                'documents.download',
                'agencies.view',
                'storage.view',
                'custody.view',
                'investigations.view',
                'releases.view',
                'reports.view', 'reports.export',
                'audit.view', 'audit.verify',
                'users.view',
            ],
        ];

        foreach ($roleMatrix as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($rolePermissions);
        }
    }
}
