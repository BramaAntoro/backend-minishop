<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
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
        $required = $this->isMethod('PUT') ? 'required' : 'sometimes';

        return [
            'category_id' => [$required, 'integer', 'exists:categories,id'],
            'name' => [$required, 'string', 'max:150'],
            'description' => [$required, 'nullable', 'string', 'max:5000'],
            'price' => [$required, 'numeric', 'min:1000', 'max:9999999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'stock' => [$required, 'integer', 'min:0', 'max:1000000'],
            'image_url' => [$required, 'nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
        ];
    }

    public function messages(): array
    {
        return [
            'price.min' => 'Harga minimal Rp1.000.',
            'price.max' => 'Harga melebihi batas maksimum.',
            'price.regex' => 'Harga maksimal memiliki 2 angka desimal.',
        ];
    }
}
