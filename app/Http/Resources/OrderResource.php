<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id, 'order_number' => $this->order_number,
            'customer_name' => $this->customer_name, 'customer_email' => $this->customer_email,
            'total_amount' => $this->total_amount, 'status' => $this->status,
            'created_at' => $this->created_at, 'items_count' => $this->items_count,
        ];
        if ($this->relationLoaded('items')) {
            $data['updated_at'] = $this->updated_at;
            $data['items'] = OrderItemResource::collection($this->items)->resolve();
        }

        return $data;
    }
}
