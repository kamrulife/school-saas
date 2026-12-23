<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'superadmin@surokkhait.com'],
            [
                'name' => 'Platform Super Admin',
                'username' => 'superadmin',
                'role' => User::ROLE_SUPER_ADMIN,
                'school_id' => null,
                'branch_id' => null,
                'password' => Hash::make('SuperAdmin@123'),
                'portal_password' => null,
            ]
        );
    }
}
