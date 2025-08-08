<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Cek apakah admin sudah ada
        $existingAdmin = User::where('email', 'admin@griyajahit.com')->first();

        if (!$existingAdmin) {
            User::create([
                'name' => 'Admin Griya Jahit',
                'email' => 'admin@griyajahit.com',
                'password' => Hash::make('password123'),
                'phone' => '081234567890',
                'address' => 'Pacitan',
                'is_admin' => true,
            ]);
            echo " Admin user berhasil dibuat!\n";
        } else {
            $existingAdmin->update(['is_admin' => true]);
            echo " User existing sudah diupdate menjadi admin!\n";
        }
    }
}
