<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::all();
        if ($products->isEmpty()) {
            $category = Category::firstOrCreate(['slug' => 'sample'], ['name' => 'Sample']);
            $products = collect([Product::create(['category_id' => $category->id, 'name' => 'Sample Product', 'slug' => 'sample-product', 'description' => 'Sample', 'price' => 1000, 'stock' => 10])]);
        }
        foreach (range(1, 15) as $index) {
            $order = Order::create([
                'order_number' => 'DEV-'.str_pad((string) $index, 5, '0', STR_PAD_LEFT),
                'customer_name' => fake()->name(), 'customer_email' => fake()->safeEmail(),
                'total_amount' => 0, 'status' => ['pending', 'completed', 'cancelled'][($index - 1) % 3],
                'created_at' => Carbon::now()->subDays($index), 'updated_at' => Carbon::now()->subDays($index),
            ]);
            $total = 0;
            foreach (range(1, ($index % 4) + 1) as $itemNumber) {
                $product = $products[($index + $itemNumber - 2) % $products->count()];
                $price = (float) $product->price;
                $quantity = $itemNumber;
                $subtotal = $price * $quantity;
                $order->items()->create([
                    'product_id' => $index === 1 && $itemNumber === 1 ? null : $product->id,
                    'product_name' => $product->name, 'price' => $price,
                    'quantity' => $quantity, 'subtotal' => $subtotal,
                ]);
                $total += $subtotal;
            }
            $order->update(['total_amount' => $total]);
        }
    }
}
