<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiResponse::unauthorized('Anda harus login terlebih dahulu.');
        }

        if ($user->role !== 'admin') {
            return ApiResponse::forbidden('Akses hanya tersedia untuk admin.');
        }

        return $next($request);
    }
}
