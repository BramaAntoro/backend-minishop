<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexPublicProductRequest extends FormRequest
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
            'search' => ['sometimes', 'string'],
            'category' => ['sometimes', 'string'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1'],
            'sort' => ['sometimes', 'in:name,price,created_at'],
            'direction' => ['sometimes', 'in:asc,desc'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_numeric($this->input('limit'))) {
            $this->merge(['limit' => min((int) $this->input('limit'), 100)]);
        }
    }

    public function messages(): array
    {
        return ['search.string' => 'Pencarian harus berupa teks.', 'page.integer' => 'Halaman harus berupa angka.', 'page.min' => 'Halaman minimal 1.', 'limit.integer' => 'Jumlah data per halaman harus berupa angka.', 'limit.min' => 'Jumlah data per halaman minimal 1.', 'sort.in' => 'Pengurutan produk tidak valid.', 'direction.in' => 'Arah pengurutan harus asc atau desc.'];
    }
}
