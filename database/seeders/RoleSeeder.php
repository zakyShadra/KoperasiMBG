<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'direktur' => 'Direktur',
            'manager' => 'Manager',
            'finance' => 'Finance',
            'gudang' => 'Gudang',
        ];

        foreach ($roles as $name => $label) {
            Role::updateOrCreate(
                ['name' => $name],
                ['label' => $label],
            );
        }
    }
}
