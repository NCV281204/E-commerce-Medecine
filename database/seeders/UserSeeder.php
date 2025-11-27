<?php

namespace Database\Seeders;

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create or update super admin user
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@meetheng.com'],
            [
                'name'              => 'Super Admin',
                'password'          => bcrypt('Phe@k1601'),
                'phone'             => '016 466 831',
                'address'           => 'Phnom Penh, Cambodia',
                'email_verified_at' => now(),
            ]
        );

        // Assign super admin role
        $superAdmin->assignRole(RolesEnum::SUPER_ADMIN->value);

        // Create or update a default admin user
        $admin = User::updateOrCreate(
            ['email' => 'admin@meetheng.com'],
            [
                'name'              => 'Store Admin',
                'password'          => bcrypt('Phe@k1601'),
                'phone'             => '017 000 001',
                'address'           => 'Phnom Penh, Cambodia',
                'email_verified_at' => now(),
            ]
        );
        $admin->assignRole(RolesEnum::ADMIN->value);

        // Create or update a default manager user
        $manager = User::updateOrCreate(
            ['email' => 'manager@meetheng.com'],
            [
                'name'              => 'Store Manager',
                'password'          => bcrypt('Phe@k1601'),
                'phone'             => '017 000 002',
                'address'           => 'Phnom Penh, Cambodia',
                'email_verified_at' => now(),
            ]
        );
        $manager->assignRole(RolesEnum::MANAGER->value);

        // (Optional) Create or update a demo customer user
        $customer = User::updateOrCreate(
            ['email' => 'customer@meetheng.com'],
            [
                'name'              => 'Demo Customer',
                'password'          => bcrypt('Phe@k1601'),
                'phone'             => '017 000 003',
                'address'           => 'Phnom Penh, Cambodia',
                'email_verified_at' => now(),
            ]
        );
        $customer->assignRole(RolesEnum::CUSTOMER->value);
    }
}

 