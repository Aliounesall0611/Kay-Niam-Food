<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class KaayNiamSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'fatayas' => ['name' => 'Fatayas', 'order' => 10],
            'burgers' => ['name' => 'Burgers', 'order' => 20],
            'sandwichs' => ['name' => 'Sandwichs', 'order' => 30],
            'tacos' => ['name' => 'Tacos', 'order' => 40],
        ];

        foreach ($categories as $slug => $data) {
            Category::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'display_order' => $data['order'], 'is_active' => true],
            );
        }

        $products = [
            ['category' => 'fatayas', 'name' => 'Fataya complet', 'slug' => 'fataya-complet-500', 'price_xof' => 500, 'order' => 10],
            ['category' => 'fatayas', 'name' => 'Fataya complet grand', 'slug' => 'fataya-complet-800', 'price_xof' => 800, 'order' => 20],
            ['category' => 'burgers', 'name' => 'Burger', 'slug' => 'burger', 'price_xof' => 1500, 'order' => 10],
            ['category' => 'sandwichs', 'name' => 'Sandwich', 'slug' => 'sandwich', 'price_xof' => 1000, 'order' => 10],
            ['category' => 'tacos', 'name' => 'Tacos', 'slug' => 'tacos', 'price_xof' => 2000, 'order' => 10],
        ];

        foreach ($products as $data) {
            $category = Category::query()->where('slug', $data['category'])->firstOrFail();
            Product::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'category_id' => $category->id,
                    'name' => $data['name'],
                    'price_xof' => $data['price_xof'],
                    'display_order' => $data['order'],
                    'is_available' => true,
                    'is_featured' => in_array($data['slug'], ['burger', 'fataya-complet-500'], true),
                ],
            );
        }

        $settings = [
            'business.name' => 'Kaay Niam Food',
            'business.slogan' => 'Bon goût • Bonheur • Partage',
            'business.address' => 'À côté de la salle Diouf Khéweul Fitness, à Bambey',
            'business.currency' => 'XOF',
            'business.timezone' => 'Africa/Dakar',
            'orders.phone_validation_required' => true,
            'orders.delivery_enabled' => false,
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => str($key)->before('.')->toString()],
            );
        }
    }
}
