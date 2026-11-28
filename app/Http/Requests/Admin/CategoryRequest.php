<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating (POST) and updating (PUT) a category.
 * If validation fails, Laravel returns 422 + the errors as JSON automatically.
 */
class CategoryRequest extends FormRequest
{
    /**
     * Who is allowed? The "admin" middleware already checked the role,
     * so every request that reaches here is from an admin.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // On update, the route gives us the category: ignore it in the unique check
        $id = $this->route('category')?->id;

        return [
            'name_en' => ['required', 'string', 'max:100', Rule::unique('categories', 'name_en')->ignore($id)],
            'name_ar' => ['required', 'string', 'max:100', Rule::unique('categories', 'name_ar')->ignore($id)],
            'icon' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /** Friendly names in the error messages: "The English name has already been taken." */
    public function attributes(): array
    {
        return [
            'name_en' => 'English name',
            'name_ar' => 'Arabic name',
        ];
    }
}
