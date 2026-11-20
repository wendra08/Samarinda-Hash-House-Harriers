<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Weekly Run', 'description' => 'Lari rutin mingguan SH3 (jarak fleksibel Short, Medium, atau Long sesuai stamina peserta)', 'distance_km' => null, 'sort_order' => 1],
            ['name' => 'Major Events', 'description' => 'Event utama / perayaan besar SH3', 'distance_km' => null, 'sort_order' => 2],
        ];

        $activeSlugs = [];
        foreach ($categories as $cat) {
            $slug = Str::slug($cat['name']);
            $activeSlugs[] = $slug;

            Category::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'distance_km' => $cat['distance_km'],
                    'sort_order' => $cat['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        Category::whereNotIn('slug', $activeSlugs)->update(['is_active' => false]);
    }
}
