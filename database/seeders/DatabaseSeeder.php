<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Hanya buat akun admin
        \App\Models\User::updateOrCreate([
            'email' => 'admin@gmail.com'
        ], [
            'name' => 'Admin',
            'password' => bcrypt('admin123'),
            'role' => 'admin',
            'approved' => true,
        ]);
            \App\Models\User::updateOrCreate([
                'email' => 'admin@gmail.com'
            ], [
                'name' => 'Admin',
                'password' => bcrypt('admin123'), // Use bcrypt for password hashing
                'role' => 'admin',
                'approved' => true,
            ]);
        }
}
