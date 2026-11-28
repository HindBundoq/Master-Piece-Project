<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create (POST /products) and update (POST /products/{id} with _method=PUT).
 * The form is sent as multipart/form-data because it contains an image file.
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isCreate = $this->isMethod('post') && ! $this->route('product');

        return [
            // Products can be added only to approved stores (active or paused)
            'store_id' => ['required', 'integer', Rule::exists('stores', 'id')->whereIn('status', ['active', 'paused'])],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999', 'decimal:0,3'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],

            // Image: required on create, optional on update (keep the old one)
            'image' => [$isCreate ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // Many-to-many: list of occasion ids
            'occasion_ids' => ['sometimes', 'array'],
            'occasion_ids.*' => ['integer', 'distinct', 'exists:occasions,id'],

            // Admin-only paid placement
            'featured_until' => ['sometimes', 'nullable', 'date', 'after:now'],
        ];
    }

    public function attributes(): array
    {
        return [
            'store_id' => 'store',
            'category_id' => 'category',
            'occasion_ids.*' => 'occasion',
        ];
    }

    public function messages(): array
    {
        return [
            'store_id.exists' => 'Choose an approved store (active or paused).',
            'image.max' => 'The image must not be larger than 2 MB.',
            'price.decimal' => 'The price can have up to 3 decimals (fils).',
        ];
    }
}
