<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAllocationRunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        return [
            'supersedes_id' => ['nullable', 'integer', 'exists:allocation_runs,id'],
            'reason' => ['nullable', 'required_with:supersedes_id', 'string', 'max:1000'],
        ];
    }
}
