<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1000', 'max:9999999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'image_url' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori wajib dipilih.', 'category_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'name.required' => 'Nama produk wajib diisi.', 'name.max' => 'Nama produk maksimal 150 karakter.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.', 'price.required' => 'Harga wajib diisi.',
            'price.min' => 'Harga minimal Rp1.000.', 'price.max' => 'Harga melebihi batas maksimum.',
            'price.regex' => 'Harga maksimal memiliki 2 angka desimal.', 'stock.required' => 'Stok wajib diisi.',
            'stock.integer' => 'Stok harus berupa bilangan bulat.', 'stock.min' => 'Stok tidak boleh negatif.',
            'stock.max' => 'Stok maksimal 1000000.', 'image_url.url' => 'URL gambar tidak valid.',
            'image_url.regex' => 'URL gambar harus menggunakan http atau https.', 'image_url.max' => 'URL gambar maksimal 2048 karakter.',
        ];
    }
}
