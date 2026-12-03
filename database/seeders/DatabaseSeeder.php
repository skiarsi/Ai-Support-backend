<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();


        app()[PermissionRegistrar::class]->forgetCachedPermissions();


        $user = User::firstOrCreate(
            ['email' => 'sa@sa.com'],
            [
                'name'     => 'Saeed Kiarsi',
                'password' => 'password',
            ]
        );



        $superadminRole = Role::firstOrCreate([
            'name' => 'SUPERADMIN',
            'guard_name' => 'api',
        ]);

        $adminRole = Role::firstOrCreate([
            'name' => 'ADMIN',
            'guard_name' => 'api',
        ]);

        $userRole = Role::firstOrCreate([
            'name' => 'USER',
            'guard_name' => 'api',
        ]);



        $user->assignRole($superadminRole);

        $manageticketpermission = Permission::firstOrCreate([
            'name' => 'manage tickets',
            'guard_name' => 'api',
        ]);

        $superadminRole->givePermissionTo($manageticketpermission);
        $adminRole->givePermissionTo($manageticketpermission);

    }
}
