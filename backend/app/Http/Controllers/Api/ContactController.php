<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    public function store(ContactMessageRequest $request): JsonResponse
    {
        if (! Setting::read('contact_form_open')) {
            return response()->json(['message' => 'The contact form is closed at the moment. Please call or email the samaj office.'], 403);
        }

        ContactMessage::create($request->validated());

        return response()->json(['message' => 'Thank you! Your message has been received.'], 201);
    }
}
