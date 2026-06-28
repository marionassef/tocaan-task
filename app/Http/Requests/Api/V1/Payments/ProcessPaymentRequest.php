<?php

namespace App\Http\Requests\Api\V1\Payments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $methods = (array) config('payment-gateways.gateways', []);

        return [
            'payment_method' => ['sometimes', 'string', Rule::in($methods)],
            'idempotency_key' => ['sometimes', 'string', 'max:128'],
            'metadata' => ['sometimes', 'array'],
            'simulate_failure' => ['sometimes', 'boolean'],
            'last4' => ['sometimes', 'string', 'size:4'],
            'payer_email' => ['sometimes', 'email'],
        ];
    }
}
