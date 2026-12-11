<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($request->routeIs('public.products.index')) {
            return [
                'id' => $this->id,
                'name' => $this->name,
                'slug' => $this->slug,
                'price' => $this->price,
                'image_url' => $this->image_url,
                'stock' => $this->stock,
                'created_at' => $this->created_at,
            ];
        }

        if ($request->routeIs('public.products.show')) {
            return [
                'id' => $this->id,
                'name' => $this->name,
                'slug' => $this->slug,
                'price' => $this->price,
                'description' => $this->description,
                'image_url' => $this->image_url,
                'stock' => $this->stock,
                'category' => [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                    'slug' => $this->category->slug,
                ],
                'created_at' => $this->created_at,
            ];
        }

        $data = [
            'id' => $this->id, 'name' => $this->name, 'slug' => $this->slug,
            'price' => $this->price, 'stock' => $this->stock, 'image_url' => $this->image_url,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id, 'name' => $this->category->name, 'slug' => $this->category->slug,
            ]),
            'created_at' => $this->created_at,
        ];
        if ($request->routeIs('admin.products.*')) {
            $data['description'] = $this->description;
            $data['deleted_at'] = $this->deleted_at;
        }

        return $data;
    }
}
