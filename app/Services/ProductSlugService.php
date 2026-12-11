<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;

class ProductSlugService
{
    public function unique(string $name, ?Product $ignore = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            throw new \InvalidArgumentException('Nama produk harus mengandung huruf atau angka.');
        }
        $slug = $base;
        for ($suffix = 2; Product::withTrashed()->where('slug', $slug)->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))->exists(); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }
}
