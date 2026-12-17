<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', 'max:255'],
            'type' => [
                'required',
                Rule::in(['payment.succeeded', 'payment.refunded']),
            ],
            'created' => ['required', 'integer', 'min:0'],
            'data' => ['required', 'array'],
            'data.contribution_id' => ['required', 'string', 'max:255'],
            'data.amount_cents' => ['required', 'integer', 'min:0'],
        ];
    }
}