<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function checkout(array $data): Order
    {
        $items = $data['items'];
        usort($items, fn (array $left, array $right): int => $left['product_id'] <=> $right['product_id']);

        return DB::transaction(function () use ($data, $items): Order {
            $products = Product::query()->whereIn('id', array_column($items, 'product_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $errors = [];
            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $originalIndex = collect($data['items'])->search(fn (array $source): bool => $source['product_id'] === $item['product_id']);
                if ($product === null) {
                    $errors["items.{$originalIndex}.product_id"][] = 'Produk tidak ditemukan atau sudah tidak tersedia.';
                } elseif ($product->stock < $item['quantity']) {
                    $errors["items.{$originalIndex}.quantity"][] = $product->stock === 0
                        ? "Stok {$product->name} habis."
                        : "Stok {$product->name} tidak mencukupi. Tersisa {$product->stock}.";
                }
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $totalCents = 0;
            $snapshots = [];
            foreach ($data['items'] as $index => $item) {
                $product = $products->get($item['product_id']);
                [$whole, $fraction] = array_pad(explode('.', (string) $product->price, 2), 2, '0');
                $priceCents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
                $subtotalCents = $priceCents * $item['quantity'];
                $totalCents += $subtotalCents;
                $snapshots[$index] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'price' => sprintf('%d.%02d', intdiv($priceCents, 100), $priceCents % 100),
                    'subtotal' => sprintf('%d.%02d', intdiv($subtotalCents, 100), $subtotalCents % 100),
                ];
            }
            $total = sprintf('%d.%02d', intdiv($totalCents, 100), $totalCents % 100);

            for ($attempt = 0; $attempt < 5; $attempt++) {
                try {
                    $order = Order::create([
                        'order_number' => 'ORD-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)),
                        'customer_name' => $data['customer_name'],
                        'customer_email' => $data['customer_email'],
                        'total_amount' => $total,
                        'status' => 'completed',
                    ]);
                    break;
                } catch (QueryException $exception) {
                    if ($attempt === 4 || ! str_contains($exception->getMessage(), 'orders_order_number_unique')) {
                        throw $exception;
                    }
                }
            }

            foreach ($snapshots as $snapshot) {
                $order->items()->create([
                    'product_id' => $snapshot['product']->id,
                    'product_name' => $snapshot['product']->name,
                    'price' => $snapshot['price'],
                    'quantity' => $snapshot['quantity'],
                    'subtotal' => $snapshot['subtotal'],
                ]);
                $snapshot['product']->decrement('stock', $snapshot['quantity']);
            }

            return $order->load('items');
        }, 3);
    }
}
