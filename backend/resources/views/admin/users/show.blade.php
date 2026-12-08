@extends('admin.layouts.app')
@section('title', $user->name)

@section('content')
    <div class="page-head">
        <div>
            <div class="crumb"><a href="{{ route('admin.users.index') }}">Users</a> ›</div>
            <h1>{{ $user->name }}</h1>
            <p>
                <span @class(['badge', 'badge-gold' => $user->canAccessAdmin(), 'badge-grey' => ! $user->canAccessAdmin()])>{{ $user->role?->name ?? 'No role' }}</span>
                {!! $user->is_active ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-red">Deactivated</span>' !!}
            </p>
        </div>
        <div class="actions">
            @if ($canManage)
                <a class="btn btn-primary" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                <form method="POST" action="{{ route('admin.users.toggle', $user) }}"
                      data-confirm="{{ $user->is_active ? "Deactivate {$user->name}? They will be signed out and unable to log in." : "Activate {$user->name}? They will be able to log in again." }}">
                    @csrf
                    <button @class(['btn', 'btn-danger' => $user->is_active, 'btn-outline' => ! $user->is_active]) type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
            @elseif ($user->is(auth()->user()))
                <a class="btn btn-outline" href="{{ route('admin.account.edit') }}">Edit my account</a>
            @endif
        </div>
    </div>

    <div class="grid-2">
        <section class="card">
            <div class="card-head"><h2>Account</h2></div>
            <dl class="details">
                <dt>Mobile</dt><dd>{{ $user->mobile }}</dd>
                <dt>Email</dt><dd>{{ $user->email ?? '—' }}</dd>
                <dt>Role</dt><dd>{{ $user->role?->name ?? '—' }}</dd>
                <dt>Joined</dt><dd>{{ $user->created_at->format('d M Y, g:i A') }}</dd>
                <dt>Last sign-in</dt><dd>{{ $user->last_login_at?->format('d M Y, g:i A') ?? 'Never' }}</dd>
            </dl>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Directory entry</h2>
                @if ($user->member && auth()->user()->can('members.manage'))
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.resource.show', ['members', $user->member->id]) }}">Open</a>
                @endif
            </div>
            @if ($user->member)
                <dl class="details">
                    <dt>Family</dt><dd>{{ $user->member->name }} ({{ $user->member->plan }})</dd>
                    <dt>Area</dt><dd>{{ $user->member->area?->name ?? '—' }}</dd>
                    <dt>Status</dt>
                    <dd>{!! $user->member->is_verified ? '<span class="badge badge-green">Verified</span>' : '<span class="badge badge-gold">Pending verification</span>' !!}
                        {!! $user->member->is_visible ? '' : ' <span class="badge badge-grey">Hidden from directory</span>' !!}</dd>
                </dl>
            @else
                <div class="empty">This account has no family in the member directory.</div>
            @endif
        </section>

        <section class="card">
            <div class="card-head"><h2>Event registrations</h2></div>
            @if ($events->isEmpty())
                <div class="empty">Not registered for any events.</div>
            @else
                <ul class="list">
                    @foreach ($events as $event)
                        <li><span>{{ $event->title }}</span><small>{{ $event->event_date->format('d M Y') }}</small></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card">
            <div class="card-head"><h2>Recent activity</h2></div>
            @if ($activity->isEmpty())
                <div class="empty">No activity recorded.</div>
            @else
                <ul class="list">
                    @foreach ($activity as $log)
                        <li><span>{{ $log->description }}</span><small title="{{ $log->created_at->format('d M Y, g:i A') }}">{{ $log->created_at->diffForHumans() }}</small></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
