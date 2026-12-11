<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_email' => ['required', 'email', 'max:150'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_name' => is_string($this->input('customer_name')) ? trim($this->input('customer_name')) : $this->input('customer_name'),
            'customer_email' => is_string($this->input('customer_email')) ? strtolower(trim($this->input('customer_email'))) : $this->input('customer_email'),
        ]);
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Nama pelanggan wajib diisi.', 'customer_name.string' => 'Nama pelanggan harus berupa teks.',
            'customer_name.max' => 'Nama pelanggan maksimal 100 karakter.', 'customer_email.required' => 'Email pelanggan wajib diisi.',
            'customer_email.email' => 'Format email pelanggan tidak valid.', 'customer_email.max' => 'Email pelanggan maksimal 150 karakter.',
            'items.required' => 'Item pesanan wajib diisi.', 'items.array' => 'Item pesanan harus berupa daftar.', 'items.min' => 'Minimal harus ada satu item.',
            'items.*.product_id.required' => 'Produk wajib dipilih.', 'items.*.product_id.integer' => 'ID produk harus berupa angka bulat.',
            'items.*.product_id.distinct' => 'Produk tidak boleh dipilih lebih dari satu kali.',
            'items.*.quantity.required' => 'Jumlah produk wajib diisi.', 'items.*.quantity.integer' => 'Jumlah produk harus berupa angka bulat.',
            'items.*.quantity.min' => 'Jumlah produk minimal 1.', 'items.*.quantity.max' => 'Jumlah produk maksimal 1000.',
        ];
    }
}
