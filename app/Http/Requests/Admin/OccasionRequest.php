<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Same idea as CategoryRequest, for the occasions table.
 */
class OccasionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('occasion')?->id;

        return [
            'name_en' => ['required', 'string', 'max:100', Rule::unique('occasions', 'name_en')->ignore($id)],
            'name_ar' => ['required', 'string', 'max:100', Rule::unique('occasions', 'name_ar')->ignore($id)],
            'icon' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name_en' => 'English name',
            'name_ar' => 'Arabic name',
        ];
    }
}
