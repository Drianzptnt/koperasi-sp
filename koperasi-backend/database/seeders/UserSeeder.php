<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nama' => 'Dewan Pengawas',
            'username' => 'supervisor',
            'email' => 'supervisor@koperasi.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
            'role' => 'supervisor',
            'status' => 'active',
        ]);

        User::create([
            'nama' => 'Penanggung Jawab Koperasi',
            'username' => 'penanggungjawab',
            'email' => 'pj@koperasi.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567891',
            'role' => 'penanggung_jawab',
            'status' => 'active',
        ]);

        User::create([
            'nama' => 'Anggota Koperasi',
            'username' => 'anggota',
            'email' => 'anggota@koperasi.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567892',
            'role' => 'anggota',
            'status' => 'active',
        ]);
    }
}
