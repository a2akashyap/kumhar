<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesMobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'mobile')->ignore($this->user()->id)],
            'family' => ['nullable', 'string', 'max:2000'],
            'visible' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
            'mobile.unique' => 'This mobile number is used by another account.',
        ];
    }
}
