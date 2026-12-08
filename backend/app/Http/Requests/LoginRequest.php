<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesMobile;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    use NormalizesMobile;

    protected function prepareForValidation(): void
    {
        $this->normalizeMobile();
    }

    public function rules(): array
    {
        return [
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return ['mobile.regex' => 'Enter a valid 10-digit mobile number.'];
    }
}
