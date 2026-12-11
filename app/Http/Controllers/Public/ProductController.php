<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexPublicProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(IndexPublicProductRequest $request): JsonResponse
    {
        $query = Product::query()->with('category')->search($request->validated('search'));
        if ($slug = $request->validated('category')) {
            $query->whereHas('category', fn ($category) => $category->where('slug', $slug));
        }
        $paginator = $query->orderBy($request->validated('sort', 'created_at'), $request->validated('direction', 'desc'))
            ->paginate(min((int) $request->validated('limit', 12), 100));

        return ApiResponse::paginated($paginator, ProductResource::class, 'Daftar produk berhasil diambil.');
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::with('category')->where('slug', $slug)->firstOrFail();

        return ApiResponse::success((new ProductResource($product))->resolve(), 'Detail produk berhasil diambil.');
    }
}
