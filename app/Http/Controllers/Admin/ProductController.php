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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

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
        if (isset($data['image']) || (isset($data['name']) && $data['name'] !== $record->name)) {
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
        $oldImageUrl = $record?->image_url;
        $storedPath = null;
        if (isset($data['image'])) {
            [$storedPath, $data['image_url']] = $this->uploadImage($data['image']);
            unset($data['image']);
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

                if ($storedPath !== null && $oldImageUrl !== null && $oldImageUrl !== $product->image_url) {
                    $this->deleteSupabaseImage($oldImageUrl);
                }

                return $created
                    ? ApiResponse::created((new ProductResource($product))->resolve(), 'Produk berhasil dibuat.')
                    : ApiResponse::success((new ProductResource($product))->resolve(), 'Produk berhasil diperbarui.');
            } catch (QueryException $exception) {
                if ($attempt === 1 || ! str_contains($exception->getMessage(), 'products_slug_unique')) {
                    if ($storedPath !== null) {
                        $this->deleteSupabaseObject($storedPath);
                    }
                    throw $exception;
                }
            } catch (Throwable $exception) {
                if ($storedPath !== null) {
                    $this->deleteSupabaseObject($storedPath);
                }
                throw $exception;
            }
        }

        return ApiResponse::serverError();
    }

    /** @return array{string, string} */
    private function uploadImage(UploadedFile $file): array
    {
        $path = 'products/'.Str::uuid().'.'.$file->extension();
        $config = config('services.supabase');
        $url = rtrim((string) $config['url'], '/').'/storage/v1/object/'.rawurlencode((string) $config['bucket']).'/'.$this->encodePath($path);
        $content = file_get_contents($file->getRealPath());
        if ($content === false) {
            throw new \RuntimeException('Gagal membaca file gambar.');
        }

        Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer '.$config['key'],
                'apikey' => $config['key'],
                'x-upsert' => 'false',
            ])
            ->withBody($content, $file->getMimeType() ?: 'application/octet-stream')
            ->post($url)
            ->throw();

        return [
            $path,
            rtrim((string) $config['url'], '/').'/storage/v1/object/public/'.rawurlencode((string) $config['bucket']).'/'.$this->encodePath($path),
        ];
    }

    private function deleteSupabaseImage(?string $imageUrl): void
    {
        $config = config('services.supabase');
        $prefix = rtrim((string) $config['url'], '/').'/storage/v1/object/public/'.rawurlencode((string) $config['bucket']).'/';
        if ($imageUrl && str_starts_with($imageUrl, $prefix)) {
            $this->deleteSupabaseObject(rawurldecode(substr($imageUrl, strlen($prefix))));
        }
    }

    private function deleteSupabaseObject(?string $path): void
    {
        if (! $path) {
            return;
        }

        $config = config('services.supabase');
        $url = rtrim((string) $config['url'], '/').'/storage/v1/object/'.rawurlencode((string) $config['bucket']).'/'.$this->encodePath($path);
        Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer '.$config['key'],
                'apikey' => $config['key'],
            ])
            ->delete($url);
    }

    private function encodePath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }
}
