<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\DB;

class CategoryDeletionService
{
    public function delete(int $categoryId, bool $confirm): array
    {
        return DB::transaction(function () use ($categoryId, $confirm): array {
            $category = Category::query()->lockForUpdate()->findOrFail($categoryId);
            if ($category->products()->exists()) {
                return ['status' => 409, 'message' => 'Kategori tidak dapat dihapus karena masih memiliki produk. Pindahkan atau hapus produk tersebut terlebih dahulu.'];
            }
            $trashed = $category->products()->onlyTrashed();
            $count = (clone $trashed)->count();
            if ($count > 0 && ! $confirm) {
                return ['status' => 409, 'message' => 'Kategori ini masih dipakai oleh produk yang sudah dihapus (soft delete). Jika dilanjutkan, produk tersebut akan dihapus permanen. Lanjutkan?', 'data' => ['requires_confirmation' => true, 'trashed_products_count' => $count]];
            }
            if ($count > 0) {
                $trashed->forceDelete();
            }
            $category->delete();

            return ['status' => 200, 'message' => 'Kategori berhasil dihapus.'];
        });
    }
}
