<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'mdmhddin@gmail.com'],
            [
                'name' => 'Mohiuddin',
                'password' => Hash::make('password'),
            ]
        );

        $user->assignRole('Admin');
    }
}
