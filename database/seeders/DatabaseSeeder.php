<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/** The starting categories, only when there are none. Products are added in the dashboard. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Category::exists()) {
            return;
        }
        foreach (['Bags', 'Leather goods', 'Clothing', 'Skincare', 'Home care', 'Food', 'Gifts and branding'] as $i => $name) {
            Category::create(['name' => $name, 'slug' => Category::uniqueSlug($name), 'sort' => $i]);
        }
    }
}
