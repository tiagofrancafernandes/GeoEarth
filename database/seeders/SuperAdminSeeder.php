<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@mail.com'],
            [
                'name' => 'Super Admin',
                'password' => 'power@123',
            ]
        );
        $admin->syncRoles(['super-admin']);

        $workspace = Workspace::updateOrCreate(
            ['slug' => 'super-admin-workspace'],
            [
                'name' => 'Admin Workspace',
                'owner_id' => $admin->id,
                'is_personal' => true,
            ]
        );

        $workspace->members()->syncWithoutDetaching([
            $admin->id => ['role' => Workspace::ROLE_OWNER],
        ]);
    }
}
