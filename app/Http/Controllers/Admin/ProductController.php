<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductSlugService;
use App\Support\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(IndexProductRequest $request): JsonResponse
    {
        $status = $request->validated('status', 'all');
        $query = Product::query()->with('category');
        if ($status === 'trashed') {
            $query->onlyTrashed();
        }
        if ($status === 'all') {
            $query->withTrashed();
        }
        if ($request->filled('search')) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $request->validated('search'));
            $query->whereRaw("name ILIKE ? ESCAPE E'\\\\'", ['%'.$escaped.'%']);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->validated('category_id'));
        }
        $paginator = $query->orderBy($request->validated('sort', 'created_at'), $request->validated('direction', 'desc'))
            ->paginate(min((int) $request->validated('limit', 10), 100));

        return ApiResponse::paginated($paginator, ProductResource::class, 'Daftar produk berhasil diambil.');
    }

    public function store(StoreProductRequest $request, ProductSlugService $slugs): JsonResponse
    {
        return $this->persist($request->validated(), null, $slugs, true);
    }

    public function show(int $product): JsonResponse
    {
        $record = Product::with('category')->findOrFail($product);

        return ApiResponse::success((new ProductResource($record))->resolve(), 'Detail produk berhasil diambil.');
    }

    public function update(UpdateProductRequest $request, int $product, ProductSlugService $slugs): JsonResponse
    {
        $record = Product::findOrFail($product);
        $data = $request->validated();
        if (isset($data['name']) && $data['name'] !== $record->name) {
            return $this->persist($data, $record, $slugs, false);
        }
        $record->update($data);

        return ApiResponse::success((new ProductResource($record->load('category')))->resolve(), 'Produk berhasil diperbarui.');
    }

    public function destroy(int $product): JsonResponse
    {
        $record = Product::findOrFail($product);
        $record->delete();

        return ApiResponse::success(null, 'Produk berhasil dihapus.');
    }

    private function persist(array $data, ?Product $record, ProductSlugService $slugs, bool $created): JsonResponse
    {
        if (isset($data['name']) && Str::slug($data['name']) === '') {
            return ApiResponse::error('Data yang diberikan tidak valid.', 422, ['name' => ['Nama produk harus mengandung huruf atau angka.']]);
        }
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $product = DB::transaction(function () use ($data, $record, $slugs): Product {
                    if (isset($data['name']) && ($record === null || $data['name'] !== $record->name)) {
                        $data['slug'] = $slugs->unique($data['name'], $record);
                    }
                    if ($record) {
                        $record->update($data);

                        return $record->load('category');
                    }

                    return Product::create($data)->load('category');
                });

                return $created
                    ? ApiResponse::created((new ProductResource($product))->resolve(), 'Produk berhasil dibuat.')
                    : ApiResponse::success((new ProductResource($product))->resolve(), 'Produk berhasil diperbarui.');
            } catch (QueryException $exception) {
                if ($attempt === 1 || ! str_contains($exception->getMessage(), 'products_slug_unique')) {
                    throw $exception;
                }
            }
        }

        return ApiResponse::serverError();
    }
}
