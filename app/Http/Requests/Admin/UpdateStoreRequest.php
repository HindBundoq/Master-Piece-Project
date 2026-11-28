<?php

namespace App\Http\Requests\Admin;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin edits the store profile (PUT /stores/{store}).
 * Status changes are NOT here: they have their own actions (approve, reject, pause, activate).
 */
class UpdateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        $storeId = $this->route('store')->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^\+[0-9]{9,15}$/'],
            'commercial_register_no' => ['nullable', 'string', 'max:50', Rule::unique('stores', 'commercial_register_no')->ignore($storeId)],
            'description' => ['nullable', 'string', 'max:2000'],
            // Only for approved stores; optional
            'plan' => ['sometimes', 'nullable', Rule::in(array_keys(config('togift.plans')))],
            'commission_rate' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'commercial_register_no' => 'commercial register number',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number, e.g. 0791234567.',
        ];
    }
}
