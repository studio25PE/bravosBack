<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@bravos.pe'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('BravosAdmin2024!'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $superAdmin->assignRole('superadmin');

        $this->command->info('SuperAdmin created:');
        $this->command->info('  Email: admin@bravos.pe');
        $this->command->info('  Password: BravosAdmin2024!');
        $this->command->warn('  Please change this password immediately in production!');
    }
}
