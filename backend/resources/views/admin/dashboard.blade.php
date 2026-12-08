@extends('admin.layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1>Namaste, {{ Str::before(auth()->user()->name, ' ') }}</h1>
            <p>Here is what is happening on the website.</p>
        </div>
    </div>

    @if ($stats)
        <div class="stats">
            @foreach ($stats as $stat)
                <a class="card stat" href="{{ $stat['route'] }}">
                    <div class="l">{{ $stat['label'] }}</div>
                    <div class="v">{{ number_format($stat['value']) }}</div>
                    <small>{{ $stat['note'] }}</small>
                </a>
            @endforeach
        </div>
    @endif

    <div class="grid-2">
        @can('members.manage')
            <section class="card">
                <div class="card-head">
                    <h2>Awaiting verification</h2>
                    <a href="{{ route('admin.resource.index', ['members', 'status' => 'pending']) }}">View all</a>
                </div>
                @if ($pending->isEmpty())
                    <div class="empty">No new registrations to verify.</div>
                @else
                    <ul class="list">
                        @foreach ($pending as $member)
                            <li>
                                <div>
                                    <a href="{{ route('admin.resource.show', ['members', $member->id]) }}"><strong>{{ $member->name }}</strong></a>
                                    <small class="list-sub muted">{{ $member->area?->name ?? 'Area not set' }} · {{ $member->user?->mobile ?? 'no account' }} · {{ $member->created_at->diffForHumans() }}</small>
                                </div>
                                <form method="POST" action="{{ route('admin.resource.toggle', ['members', $member->id, 'is_verified']) }}" data-confirm="Verify {{ $member->name }}? Their family will appear in the public directory.">
                                    @csrf
                                    <button class="btn btn-outline btn-sm" type="submit">Verify</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endcan

        @can('messages.manage')
            <section class="card">
                <div class="card-head">
                    <h2>Latest messages</h2>
                    <a href="{{ route('admin.messages.index') }}">View all</a>
                </div>
                @if ($messages->isEmpty())
                    <div class="empty">No messages yet.</div>
                @else
                    <ul class="list">
                        @foreach ($messages as $message)
                            <li>
                                <div>
                                    <a href="{{ route('admin.messages.show', $message) }}">@if (! $message->read_at)<strong>{{ $message->name }}</strong>@else{{ $message->name }}@endif</a>
                                    <small class="list-sub muted">{{ Str::limit($message->message, 70) }}</small>
                                </div>
                                <div style="text-align:right">
                                    <span class="badge">{{ $message->topic }}</span>
                                    <small class="list-sub">{{ $message->created_at->diffForHumans() }}</small>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endcan

        @can('events.manage')
            <section class="card">
                <div class="card-head">
                    <h2>Upcoming events</h2>
                    <a href="{{ route('admin.resource.create', 'events') }}">+ Add event</a>
                </div>
                @if ($upcoming->isEmpty())
                    <div class="empty">No upcoming events. Add one so the Home page has something to show.</div>
                @else
                    <ul class="list">
                        @foreach ($upcoming as $event)
                            <li>
                                <div>
                                    <a href="{{ route('admin.resource.show', ['events', $event->id]) }}"><strong>{{ $event->title }}</strong></a>
                                    <small class="list-sub muted">{{ $event->event_date->format('D, d M Y') }} · {{ $event->event_time }}</small>
                                </div>
                                <span class="badge badge-gold">{{ $event->registrations_count }} registered</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endcan

        @can('logs.view')
            <section class="card">
                <div class="card-head">
                    <h2>Recent activity</h2>
                    <a href="{{ route('admin.logs.index') }}">Full log</a>
                </div>
                @if ($activity->isEmpty())
                    <div class="empty">No activity recorded yet.</div>
                @else
                    <ul class="list">
                        @foreach ($activity as $log)
                            <li>
                                <div>
                                    {{ $log->description }}
                                    <small class="list-sub muted">{{ $log->user?->name ?? 'System' }}</small>
                                </div>
                                <small title="{{ $log->created_at->format('d M Y, g:i A') }}">{{ $log->created_at->diffForHumans() }}</small>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endcan
    </div>
@endsection
