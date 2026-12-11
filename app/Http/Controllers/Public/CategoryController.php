<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()->withCount('products')->orderBy('name')->get();

        return ApiResponse::success(CategoryResource::collection($categories)->resolve(), 'Daftar kategori berhasil diambil.');
    }
}
