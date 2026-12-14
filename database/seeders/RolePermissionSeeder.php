<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        // User / Global folders & layers
        'folders.create',
        'folders.edit',
        'folders.delete',
        'layers.create',
        'layers.edit',
        'layers.delete',

        // Workspace folders & layers
        'workspace.folders.create',
        'workspace.folders.edit',
        'workspace.folders.delete',
        'workspace.layers.create',
        'workspace.layers.edit',
        'workspace.layers.delete',

        // Users & Permissions
        'users.manage',
        'permissions.manage',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $superAdmin = Role::findOrCreate('super-admin', 'web');
        $superAdmin->syncPermissions(self::PERMISSIONS);

        $member = Role::findOrCreate('member', 'web');
        $member->syncPermissions([
            'folders.create',
            'folders.edit',
            'folders.delete',
            'layers.create',
            'layers.edit',
            'layers.delete',
            'workspace.folders.create',
            'workspace.folders.edit',
            'workspace.folders.delete',
            'workspace.layers.create',
            'workspace.layers.edit',
            'workspace.layers.delete',
        ]);
    }
}
