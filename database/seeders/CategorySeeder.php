<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Bahan Pokok', 'description' => 'Beras, minyak goreng, gula, tepung, dan kebutuhan utama dapur MBG'],
            ['name' => 'Minuman & Susu', 'description' => 'Susu UHT, air mineral, teh, dan bahan minuman'],
            ['name' => 'Bumbu Dapur', 'description' => 'Garam, kecap, saus, dan penyedap masakan'],
            ['name' => 'Kemasan & Perlengkapan', 'description' => 'Wadah makanan, plastik kemasan, tisu, dan perlengkapan saji'],
            ['name' => 'Bahan Kering', 'description' => 'Mi kering, kacang-kacangan, dan bahan tahan lama'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description']]
            );
        }
    }
}
