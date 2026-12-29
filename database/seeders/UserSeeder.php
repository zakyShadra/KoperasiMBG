<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Direktur', 'email' => 'direktur@koperasi.test', 'role' => 'direktur'],
            ['name' => 'Manager', 'email' => 'manager@koperasi.test', 'role' => 'manager'],
            ['name' => 'Finance', 'email' => 'finance@koperasi.test', 'role' => 'finance'],
            ['name' => 'Gudang', 'email' => 'gudang@koperasi.test', 'role' => 'gudang'],
        ];

        foreach ($users as $data) {
            $role = Role::where('name', $data['role'])->firstOrFail();

            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'role_id' => $role->id,
                    'password' => Hash::make('koperasi123'),
                ],
            );
        }
    }
}
