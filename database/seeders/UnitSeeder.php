<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'Pcs', 'symbol' => 'pcs'],
            ['name' => 'Dus', 'symbol' => 'dus'],
            ['name' => 'Pack', 'symbol' => 'pack'],
            ['name' => 'Kilogram', 'symbol' => 'kg'],
            ['name' => 'Karung', 'symbol' => 'krg'],
            ['name' => 'Liter', 'symbol' => 'L'],
            ['name' => 'Botol', 'symbol' => 'btl'],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                ['symbol' => $unit['symbol']],
                ['name' => $unit['name']]
            );
        }
    }
}
