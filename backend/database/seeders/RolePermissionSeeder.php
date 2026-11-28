<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'dashboard.view', 'label' => 'View dashboard', 'group' => 'dashboard'],
            ['name' => 'clients.view', 'label' => 'View clients', 'group' => 'clients'],
            ['name' => 'clients.manage', 'label' => 'Manage clients', 'group' => 'clients'],
            ['name' => 'engagements.view', 'label' => 'View engagements', 'group' => 'engagements'],
            ['name' => 'engagements.manage', 'label' => 'Manage engagements', 'group' => 'engagements'],
            ['name' => 'users.manage', 'label' => 'Manage users', 'group' => 'admin'],
            ['name' => 'settings.manage', 'label' => 'Manage settings', 'group' => 'admin'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }

        $admin = Role::query()->updateOrCreate(
            ['name' => 'admin'],
            ['label' => 'Administrator', 'description' => 'Full platform access']
        );

        $consultant = Role::query()->updateOrCreate(
            ['name' => 'consultant'],
            ['label' => 'Consultant', 'description' => 'Primary consulting operator']
        );

        $viewer = Role::query()->updateOrCreate(
            ['name' => 'viewer'],
            ['label' => 'Viewer', 'description' => 'Read-only access']
        );

        $all = Permission::query()->pluck('id');
        $admin->permissions()->sync($all);

        $consultantPerms = Permission::query()
            ->whereIn('name', [
                'dashboard.view',
                'clients.view',
                'clients.manage',
                'engagements.view',
                'engagements.manage',
            ])
            ->pluck('id');
        $consultant->permissions()->sync($consultantPerms);

        $viewerPerms = Permission::query()
            ->whereIn('name', [
                'dashboard.view',
                'clients.view',
                'engagements.view',
            ])
            ->pluck('id');
        $viewer->permissions()->sync($viewerPerms);
    }
}
