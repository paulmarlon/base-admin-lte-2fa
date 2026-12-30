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
        $guard = config('auth.defaults.guard', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionsByModule = [
            'periods' => [
                'periods.view',
                'periods.create',
                'periods.update',
                'periods.activate',
                'periods.close',
            ],
            'users' => [
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'users.restore',
                'users.assign_role',
                'users.assign_period',
            ],
            'audit' => [
                'audit.view',
                'audit.export',
            ],
        ];

        $allPermissions = collect($permissionsByModule)->flatten()->values();

        foreach ($allPermissions as $permissionName) {
            Permission::findOrCreate($permissionName, $guard);
        }

        $superAdmin = Role::findOrCreate('super_admin', $guard);
        $admin = Role::findOrCreate('admin', $guard);
        $supervisor = Role::findOrCreate('supervisor', $guard);
        $user = Role::findOrCreate('user', $guard);

        $superAdmin->syncPermissions($allPermissions->all());

        $admin->syncPermissions([
            'periods.view',
            'periods.update',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.restore',
            'users.assign_role',
            'users.assign_period',
            'audit.view',
        ]);

        $supervisor->syncPermissions([
            'periods.view',
            'users.view',
            'audit.view',
        ]);

        $user->syncPermissions([
            'periods.view',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
