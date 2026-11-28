<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /stores/{store}/approve  { plan, commission_rate } */
class ApproveStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', Rule::in(array_keys(config('togift.plans')))],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
        ];
    }
}
