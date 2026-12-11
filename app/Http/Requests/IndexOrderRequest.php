<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexOrderRequest extends FormRequest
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
            'status' => ['sometimes', 'in:pending,completed,cancelled'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1'],
            'sort' => ['sometimes', 'in:created_at,total_amount'],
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
        return [
            'search.string' => 'Pencarian harus berupa teks.',
            'status.in' => 'Status order tidak valid.',
            'date_from.date_format' => 'Tanggal awal harus berformat YYYY-MM-DD.',
            'date_to.date_format' => 'Tanggal akhir harus berformat YYYY-MM-DD.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'page.integer' => 'Halaman harus berupa angka.', 'page.min' => 'Halaman minimal 1.',
            'limit.integer' => 'Batas data harus berupa angka.', 'limit.min' => 'Batas data minimal 1.',
            'sort.in' => 'Pengurutan order tidak valid.', 'direction.in' => 'Arah pengurutan harus asc atau desc.',
        ];
    }
}
