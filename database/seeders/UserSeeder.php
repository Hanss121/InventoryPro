<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run()
    {
        // Admin
        User::updateOrCreate(
            ['email' => 'adminabroof@gmail.com'],
            [
                'name' => 'Ab Roof',
                'password' => Hash::make('adminabroof123'),
                'role' => 'admin',
            ]
        );

        // Kasir
        User::updateOrCreate(
            ['email' => 'kasirabroof@gmail.com'],
            [
                'name' => 'Mbk Indah',
                'password' => Hash::make('kasirabroof123'),
                'role' => 'kasir',
            ]
        );
    }
}
