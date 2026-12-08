@extends('admin.layouts.app')
@section('title', 'Activity log')

@section('content')
    <div class="page-head">
        <div>
            <h1>Activity log</h1>
            <p>Sign-ins and every change made in the admin panel, newest first.</p>
        </div>
    </div>

    <div class="card">
        <form class="toolbar" method="GET" role="search">
            <div class="search">
                <label class="sr-only" for="q">Search</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search descriptions…">
            </div>
            <label class="sr-only" for="f-action">Action</label>
            <select id="f-action" name="action" data-autosubmit>
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="f-user">User</label>
            <select id="f-user" name="user" data-autosubmit>
                <option value="">All users</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((int) request('user') === $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <label for="f-from" class="sr-only">From</label>
            <input id="f-from" type="date" name="from" value="{{ request('from') }}" title="From date" @class(['is-invalid' => $errors->has('from')])>
            <label for="f-to" class="sr-only">To</label>
            <input id="f-to" type="date" name="to" value="{{ request('to') }}" title="To date" @class(['is-invalid' => $errors->has('to')])>
            <button class="btn btn-outline" type="submit">Filter</button>
            @if (request()->hasAny(['q', 'action', 'user', 'from', 'to']))<a class="btn btn-ghost" href="{{ route('admin.logs.index') }}">Clear</a>@endif
        </form>

        <div class="count-line">{{ $logs->total() }} {{ Str::plural('entry', $logs->total()) }}</div>

        @if ($logs->isEmpty())
            <div class="empty">No activity matches these filters.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th scope="col">When</th><th scope="col">User</th><th scope="col">Action</th><th scope="col">Description</th><th scope="col">IP address</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td title="{{ $log->created_at->diffForHumans() }}" style="white-space:nowrap">{{ $log->created_at->format('d M Y, g:i A') }}</td>
                            <td>
                                @if ($log->user && auth()->user()->can('users.view'))
                                    <a href="{{ route('admin.users.show', $log->user) }}">{{ $log->user->name }}</a>
                                @else
                                    {{ $log->user?->name ?? '—' }}
                                @endif
                            </td>
                            <td><span @class(['log-action', 'badge', 'badge-red' => str_contains($log->action, 'failed') || $log->action === 'deleted', 'badge-grey' => ! (str_contains($log->action, 'failed') || $log->action === 'deleted')])>{{ $log->action }}</span></td>
                            <td>
                                {{ $log->description }}
                                @if ($log->properties)
                                    <div class="log-props">
                                        @foreach ($log->properties as $key => $value)
                                            @if ($key !== 'record'){{ str_replace('_', ' ', $key) }}: {{ is_array($value) ? implode(', ', $value) : $value }}@if (! $loop->last) · @endif @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td><code>{{ $log->ip_address ?? '—' }}</code></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $logs->links() }}
        @endif
    </div>
@endsection
