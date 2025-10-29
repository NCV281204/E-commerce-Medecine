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
        // Create super admin user
        $superAdmin = User::create([
            'name'      => 'Kea Visal',
            'email'     => 'visal.kea@gmail.com',
            'password'  => bcrypt('Phe@k1601'),
            'phone'     => '016 466 831',
            'address'   => 'Phnom Penh, Cambodia',
        ]);

        // Assign super admin role
        $superAdmin->assignRole(RolesEnum::SUPER_ADMIN->value);
    }
}

 