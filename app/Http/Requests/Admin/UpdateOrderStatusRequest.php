<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /orders/{order}/status  { status, cancel_reason }
 * The admin moves an order forward, marks it delivered, or cancels it.
 */
class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['preparing', 'handed_to_delivery', 'delivered', 'cancelled'])],
            'cancel_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'cancel_reason' => 'cancel reason',
        ];
    }
}
