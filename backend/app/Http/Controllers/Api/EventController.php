<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        return EventResource::collection(Event::orderBy('event_date')->get());
    }

    public function register(Request $request, Event $event): JsonResponse
    {
        if ($event->event_date->isBefore(today())) {
            return response()->json(['message' => 'This event has already taken place.'], 422);
        }

        $registration = $event->registrations()->firstOrCreate(['user_id' => $request->user()->id]);

        return response()->json([
            'message' => $registration->wasRecentlyCreated ? 'Registered.' : 'You are already registered.',
            'title' => $event->title,
            'alreadyRegistered' => ! $registration->wasRecentlyCreated,
        ], $registration->wasRecentlyCreated ? 201 : 200);
    }
}
