<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $can = fn (string $permission) => $user->can($permission);

        // Each card only appears for admins allowed to open the section it links to.
        $stats = array_values(array_filter([
            $can('members.manage') ? ['label' => 'Families in directory', 'value' => Member::listed()->count(), 'note' => Member::where('is_verified', false)->count() . ' awaiting verification', 'route' => route('admin.resource.index', 'members')] : null,
            $can('users.view') ? ['label' => 'Website accounts', 'value' => User::count(), 'note' => User::where('created_at', '>=', now()->subDays(30))->count() . ' new in the last 30 days', 'route' => route('admin.users.index')] : null,
            $can('events.manage') ? ['label' => 'Upcoming events', 'value' => Event::where('event_date', '>=', today())->count(), 'note' => EventRegistration::count() . ' registrations in total', 'route' => route('admin.resource.index', ['events', 'when' => 'upcoming'])] : null,
            $can('businesses.manage') ? ['label' => 'Business listings', 'value' => Business::count(), 'note' => Business::where('is_verified', true)->count() . ' with member badge', 'route' => route('admin.resource.index', 'businesses')] : null,
            $can('messages.manage') ? ['label' => 'Unread messages', 'value' => ContactMessage::whereNull('read_at')->count(), 'note' => ContactMessage::count() . ' messages in total', 'route' => route('admin.messages.index', ['status' => 'unread'])] : null,
        ]));

        return view('admin.dashboard', [
            'stats' => $stats,
            'pending' => $can('members.manage') ? Member::with(['area', 'user'])->where('is_verified', false)->latest()->limit(5)->get() : collect(),
            'messages' => $can('messages.manage') ? ContactMessage::latest()->limit(5)->get() : collect(),
            'upcoming' => $can('events.manage') ? Event::withCount('registrations')->where('event_date', '>=', today())->orderBy('event_date')->limit(5)->get() : collect(),
            'activity' => $can('logs.view') ? ActivityLog::with('user')->latest('created_at')->latest('id')->limit(8)->get() : collect(),
        ]);
    }
}
