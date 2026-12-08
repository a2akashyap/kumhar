<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesMobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactMessageRequest extends FormRequest
{
    use NormalizesMobile;

    public const TOPICS = ['Membership', 'Events', 'Dharamshala booking', 'Business listing', 'Other'];

    protected function prepareForValidation(): void
    {
        $this->normalizeMobile();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'topic' => ['required', Rule::in(self::TOPICS)],
            'message' => ['required', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return ['mobile.regex' => 'Enter a valid 10-digit mobile number.'];
    }
}
