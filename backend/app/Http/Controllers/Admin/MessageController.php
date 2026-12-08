<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactMessageRequest;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Contact form submissions from the website. */
class MessageController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('messages.manage');

        $query = ContactMessage::query();
        if ($term = trim((string) $request->query('q'))) {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhere('mobile', 'like', $like)->orWhere('message', 'like', $like));
        }
        if (in_array($request->query('topic'), ContactMessageRequest::TOPICS, true)) {
            $query->where('topic', $request->query('topic'));
        }
        if ($request->query('status') === 'unread') {
            $query->whereNull('read_at');
        } elseif ($request->query('status') === 'read') {
            $query->whereNotNull('read_at');
        }

        return view('admin.messages.index', [
            'messages' => $query->latest()->paginate(20)->withQueryString(),
            'topics' => ContactMessageRequest::TOPICS,
            'unread' => ContactMessage::whereNull('read_at')->count(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        Gate::authorize('messages.manage');

        if (! $message->read_at) {
            $message->forceFill(['read_at' => now()])->save();
        }

        return view('admin.messages.show', ['message' => $message]);
    }

    public function toggleRead(ContactMessage $message): RedirectResponse
    {
        Gate::authorize('messages.manage');

        $message->forceFill(['read_at' => $message->read_at ? null : now()])->save();

        return redirect()->route('admin.messages.index')->with('success', 'Message from ' . $message->name . ' marked as ' . ($message->read_at ? 'read.' : 'unread.'));
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        Gate::authorize('messages.manage');

        $message->delete();
        ActivityLog::record('deleted', "Deleted contact message from {$message->name} ({$message->topic})", $message);

        return redirect()->route('admin.messages.index')->with('success', "Message from {$message->name} was deleted.");
    }
}
