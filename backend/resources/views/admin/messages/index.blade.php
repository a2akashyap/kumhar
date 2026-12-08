@extends('admin.layouts.app')
@section('title', 'Contact messages')

@section('content')
    <div class="page-head">
        <div>
            <h1>Contact messages</h1>
            <p>Submissions from the website's contact form. {{ $unread }} unread.</p>
        </div>
    </div>

    <div class="card">
        <form class="toolbar" method="GET" role="search">
            <div class="search">
                <label class="sr-only" for="q">Search messages</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search name, email, mobile or message…">
            </div>
            <label class="sr-only" for="f-topic">Topic</label>
            <select id="f-topic" name="topic" data-autosubmit>
                <option value="">All topics</option>
                @foreach ($topics as $topic)
                    <option @selected(request('topic') === $topic)>{{ $topic }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="f-status">Status</label>
            <select id="f-status" name="status" data-autosubmit>
                <option value="">Read and unread</option>
                <option value="unread" @selected(request('status') === 'unread')>Unread</option>
                <option value="read" @selected(request('status') === 'read')>Read</option>
            </select>
            <button class="btn btn-outline" type="submit">Search</button>
            @if (request()->hasAny(['q', 'topic', 'status']))<a class="btn btn-ghost" href="{{ route('admin.messages.index') }}">Clear</a>@endif
        </form>

        <div class="count-line">{{ $messages->total() }} {{ Str::plural('message', $messages->total()) }}</div>

        @if ($messages->isEmpty())
            <div class="empty">No messages found.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th scope="col">From</th><th scope="col">Topic</th><th scope="col">Message</th><th scope="col">Received</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($messages as $message)
                        <tr @class(['row-unread' => ! $message->read_at])>
                            <td>
                                <a href="{{ route('admin.messages.show', $message) }}">{{ $message->name }}</a>
                                @unless ($message->read_at)<span class="badge badge-blue">New</span>@endunless
                                <small class="list-sub muted">{{ $message->mobile ?? $message->email ?? '' }}</small>
                            </td>
                            <td><span class="badge">{{ $message->topic }}</span></td>
                            <td>{{ Str::limit($message->message, 90) }}</td>
                            <td title="{{ $message->created_at->format('d M Y, g:i A') }}">{{ $message->created_at->diffForHumans() }}</td>
                            <td class="actions-cell">
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.messages.show', $message) }}">Open</a>
                                <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Delete this message from {{ $message->name }}?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $messages->links() }}
        @endif
    </div>
@endsection
