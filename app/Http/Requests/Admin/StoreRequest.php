<?php

namespace App\Http\Requests\Admin;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin creates a store directly (POST /stores): the store + its owner account.
 * A store created by the admin is approved right away, so plan + commission are required.
 */
class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Runs BEFORE validation: clean the input first, then validate the clean value. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            // Store
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^\+[0-9]{9,15}$/'],
            'commercial_register_no' => ['nullable', 'string', 'max:50', 'unique:stores,commercial_register_no'],
            'description' => ['nullable', 'string', 'max:2000'],
            'plan' => ['required', Rule::in(array_keys(config('togift.plans')))],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],

            // Owner account
            'owner_first_name' => ['required', 'string', 'max:50'],
            'owner_last_name' => ['required', 'string', 'max:50'],
            'owner_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:8'],
        ];
    }

    public function attributes(): array
    {
        return [
            'commercial_register_no' => 'commercial register number',
            'owner_email' => 'owner email',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number, e.g. 0791234567.',
        ];
    }
}
