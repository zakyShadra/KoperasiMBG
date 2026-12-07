<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['role' => 'direktur', 'nama' => 'Direktur Koperasi', 'email' => 'direktur@koperasi.test'],
            ['role' => 'manager', 'nama' => 'Manajer Koperasi', 'email' => 'manager@koperasi.test'],
            ['role' => 'finance', 'nama' => 'Staf Finance', 'email' => 'finance@koperasi.test'],
            ['role' => 'gudang', 'nama' => 'Staf Gudang', 'email' => 'gudang@koperasi.test'],
            ['role' => 'barista', 'nama' => 'Barista Warkop', 'email' => 'barista@koperasi.test'],
        ];

        foreach ($users as $user) {
            User::create([
                'ID_ROLE' => Role::where('NAMA_ROLE', $user['role'])->firstOrFail()->ID_ROLE,
                'NAMA' => $user['nama'],
                'EMAIL' => $user['email'],
                'PASSWORD' => 'koperasi123',
                'STATUS_AKTIF' => true,
            ]);
        }
    }
}
