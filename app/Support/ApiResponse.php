<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'Berhasil.', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function created(mixed $data = null, string $message = 'Data berhasil dibuat.'): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function paginated(LengthAwarePaginator $paginator, string $resourceClass, string $message = 'Data berhasil diambil.'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resourceClass::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
            'links' => [
                'next' => $paginator->nextPageUrl(),
                'prev' => $paginator->previousPageUrl(),
            ],
        ]);
    }

    public static function error(string $message, int $status, ?array $errors = null): JsonResponse
    {
        $response = [
            'message' => $message,
        ];

        if ($status === 422) {
            $response['errors'] = $errors ?? [];
        }

        return response()->json($response, $status);
    }

    public static function conflict(string $message, ?array $data = null): JsonResponse
    {
        $response = ['success' => false, 'message' => $message];
        if ($data !== null) {
            $response['data'] = $data;
        }

        return response()->json($response, 409);
    }

    public static function unauthorized(string $message = 'Anda tidak belum login, harap login terlebih dahulu.'): JsonResponse
    {
        return self::error($message, 401);
    }

    public static function forbidden(string $message = 'Anda tidak memiliki izin untuk melakukan tindakan ini.'): JsonResponse
    {
        return self::error($message, 403);
    }

    public static function notFound(string $message = 'Data tidak ditemukan.'): JsonResponse
    {
        return self::error($message, 404);
    }

    public static function serverError(string $message = 'Terjadi kesalahan di server. Silakan coba lagi beberapa saat lagi.'): JsonResponse
    {
        return self::error($message, 500);
    }
}
