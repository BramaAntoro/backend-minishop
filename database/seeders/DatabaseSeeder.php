<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@minishop.com'], [
            'name' => 'Admin', 'password' => Hash::make('password'), 'role' => 'admin',
        ]);

        $categories = collect(['Adventure', 'Camping', 'Climbing', 'Cycling', 'Travel'])->mapWithKeys(
            fn (string $name) => [$name => Category::firstOrCreate(['slug' => str($name)->slug()], ['name' => $name])]
        );

        foreach (range(1, 10) as $number) {
            $name = "Outdoor Gear {$number}";
            Product::updateOrCreate(['slug' => str($name)->slug()], [
                'category_id' => $categories->values()[($number - 1) % $categories->count()]->id,
                'name' => $name,
                'description' => "Dummy product {$number} for the minishop.",
                'price' => 25000 + ($number * 15000),
                'image_url' => "https://picsum.photos/seed/minishop-{$number}/800/600",
                'stock' => match ($number) {
                    1 => 0, 2 => 2, default => 10 + $number
                },
            ]);
        }
    }
}
