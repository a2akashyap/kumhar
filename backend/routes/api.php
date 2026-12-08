<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

// Public, read-only content
Route::get('site', [ContentController::class, 'site']);
Route::get('areas', [ContentController::class, 'areas']);
Route::get('committee', [ContentController::class, 'committee']);
Route::get('hero-slides', [ContentController::class, 'heroSlides']);
Route::get('gallery',[ContentController::class, 'gallery']);
Route::get('announcements', [ContentController::class, 'announcements']);
Route::get('news', [ContentController::class, 'news']);
Route::get('events', [EventController::class, 'index']);
Route::get('members', [MemberController::class, 'index']);
Route::get('businesses', [BusinessController::class, 'index']);

// Public forms (rate limited)
Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:10,1');
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('chat', [ChatController::class, 'store'])->middleware('throttle:20,1');

// Authenticated member routes
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [ProfileController::class, 'show']);
    Route::put('me', [ProfileController::class, 'update']);
    Route::post('events/{event}/register', [EventController::class, 'register']);
});
