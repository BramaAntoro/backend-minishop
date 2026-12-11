<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function index(IndexOrderRequest $request): JsonResponse
    {
        $query = Order::query()->withCount('items');
        if ($search = $request->validated('search')) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($query) use ($escaped): void {
                foreach (['order_number', 'customer_name', 'customer_email'] as $column) {
                    $query->orWhereRaw("{$column} ILIKE ? ESCAPE E'\\\\'", ['%'.$escaped.'%']);
                }
            });
        }
        if ($status = $request->validated('status')) {
            $query->where('status', $status);
        }
        if ($from = $request->validated('date_from')) {
            $query->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        }
        if ($to = $request->validated('date_to')) {
            $query->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }
        $paginator = $query->orderBy($request->validated('sort', 'created_at'), $request->validated('direction', 'desc'))
            ->paginate(min((int) $request->validated('limit', 10), 100));

        return ApiResponse::paginated($paginator, OrderResource::class, 'Daftar order berhasil diambil.');
    }

    public function show(int $order): JsonResponse
    {
        $record = Order::with('items')->withCount('items')->findOrFail($order);

        return ApiResponse::success((new OrderResource($record))->resolve(), 'Detail order berhasil diambil.');
    }
}
