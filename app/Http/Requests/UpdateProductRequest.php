<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'image_url' => [$required, 'nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i', Rule::prohibitedIf(fn (): bool => $this->hasFile('image'))],
            'image' => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', Rule::prohibitedIf(fn (): bool => $this->filled('image_url'))],
        ];
    }

    public function messages(): array
    {
        return [
            'price.min' => 'Harga minimal Rp1.000.',
            'price.max' => 'Harga melebihi batas maksimum.',
            'price.regex' => 'Harga maksimal memiliki 2 angka desimal.',
            'image.file' => 'File gambar tidak valid.', 'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.', 'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'image.uploaded' => 'Ukuran gambar melebihi batas upload server (maksimal 2 MB).',
            'image_url.prohibited' => 'Pilih URL gambar atau upload file, jangan keduanya.',
            'image.prohibited' => 'Pilih upload file atau URL gambar, jangan keduanya.',
        ];
    }
}
