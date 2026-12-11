<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexCategoryRequest;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryDeletionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(IndexCategoryRequest $request): JsonResponse
    {
        $query = Category::withCount('products');
        if ($search = $request->validated('search')) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->whereRaw("name ILIKE ? ESCAPE E'\\\\'", ['%'.$escaped.'%']);
        }
        $paginator = $query->orderBy($request->validated('sort', 'created_at'), $request->validated('direction', 'desc'))
            ->paginate(min((int) $request->validated('limit', 10), 100));

        return ApiResponse::paginated($paginator, CategoryResource::class, 'Daftar kategori berhasil diambil.');
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $name = $request->validated('name');
        $slug = Str::slug($name);
        if (Category::where('slug', $slug)->exists()) {
            return ApiResponse::error('Data yang diberikan tidak valid.', 422, ['name' => ['Nama kategori sudah digunakan.']]);
        }
        $category = Category::create(compact('name', 'slug'))->loadCount('products');

        return ApiResponse::created((new CategoryResource($category))->resolve(), 'Kategori berhasil dibuat.');
    }

    public function show(int $category): JsonResponse
    {
        $record = Category::withCount('products')->findOrFail($category);

        return ApiResponse::success((new CategoryResource($record))->resolve(), 'Detail kategori berhasil diambil.');
    }

    public function update(UpdateCategoryRequest $request, int $category): JsonResponse
    {
        $record = Category::findOrFail($category);
        $name = $request->validated('name');
        $slug = Str::slug($name);
        if (Category::where('slug', $slug)->where('id', '!=', $record->id)->exists()) {
            return ApiResponse::error('Data yang diberikan tidak valid.', 422, ['name' => ['Nama kategori sudah digunakan.']]);
        }
        $record->update(compact('name', 'slug'));
        $record->loadCount('products');

        return ApiResponse::success((new CategoryResource($record))->resolve(), 'Kategori berhasil diperbarui.');
    }

    public function destroy(Request $request, int $category, CategoryDeletionService $service): JsonResponse
    {
        $confirm = $request->query('confirm');
        if ($confirm === 'true') {
            $request->merge(['confirm' => true]);
        }
        $validated = Validator::make($request->query(), ['confirm' => ['sometimes', 'boolean']])->validate();
        $result = $service->delete($category, $validated['confirm'] ?? false);
        if ($result['status'] === 409) {
            return ApiResponse::conflict($result['message'], $result['data'] ?? null);
        }

        return ApiResponse::success(null, $result['message']);
    }
}
