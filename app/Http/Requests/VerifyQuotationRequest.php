<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Logistics', 'Finance') ?? false;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:verified,rejected'],
            'catatan' => ['nullable', 'required_if:decision,rejected', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
