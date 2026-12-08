<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesMobile;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use NormalizesMobile;

    protected function prepareForValidation(): void
    {
        $this->normalizeMobile();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'area' => ['nullable', 'string', 'exists:areas,name'],
            'profession' => ['nullable', 'string', 'max:120'],
            'plan' => ['required', 'in:Family,Individual'],
            'family' => ['nullable', 'string', 'max:2000'],
            'agree' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
            'mobile.unique' => 'This mobile number is already registered. Please log in.',
            'agree.accepted' => 'Please confirm to continue.',
        ];
    }
}
