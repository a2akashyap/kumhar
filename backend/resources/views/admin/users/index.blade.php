@extends('admin.layouts.app')
@section('title', 'Users')

@section('content')
    <div class="page-head">
        <div>
            <h1>Users</h1>
            <p>Website accounts and admin panel users.</p>
        </div>
        @can('users.manage')
            <a class="btn btn-primary" href="{{ route('admin.users.create') }}">+ Add user</a>
        @endcan
    </div>

    <div class="card">
        <form class="toolbar" method="GET" role="search">
            <div class="search">
                <label class="sr-only" for="q">Search users</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search name, mobile or email…">
            </div>
            <label class="sr-only" for="f-role">Role</label>
            <select id="f-role" name="role" data-autosubmit>
                <option value="">All roles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="f-status">Status</label>
            <select id="f-status" name="status" data-autosubmit>
                <option value="">Any status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Deactivated</option>
            </select>
            <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="dir" value="{{ $direction }}">
            <button class="btn btn-outline" type="submit">Search</button>
            @if (request()->hasAny(['q', 'role', 'status']))<a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Clear</a>@endif
        </form>

        <div class="count-line">{{ $users->total() }} {{ Str::plural('user', $users->total()) }}</div>

        @if ($users->isEmpty())
            <div class="empty">No users match your search.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th scope="col">@include('admin.partials.sort', ['key' => 'name', 'label' => 'Name'])</th>
                        <th scope="col">Mobile</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">@include('admin.partials.sort', ['key' => 'last_login', 'label' => 'Last sign-in'])</th>
                        <th scope="col">@include('admin.partials.sort', ['key' => 'newest', 'label' => 'Joined'])</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($users as $user)
                        <tr @class(['row-muted' => ! $user->is_active])>
                            <td><a href="{{ route('admin.users.show', $user) }}"><strong>{{ $user->name }}</strong></a>@if ($user->is(auth()->user())) <span class="badge badge-blue">You</span>@endif</td>
                            <td>{{ $user->mobile }}</td>
                            <td>{{ $user->email ?? '—' }}</td>
                            <td><span @class(['badge', 'badge-gold' => $user->canAccessAdmin(), 'badge-grey' => ! $user->canAccessAdmin()])>{{ $user->role?->name ?? 'No role' }}</span></td>
                            <td>{!! $user->is_active ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-red">Deactivated</span>' !!}</td>
                            <td>{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td>{{ $user->created_at->format('d M Y') }}</td>
                            <td class="actions-cell">
                                <a class="btn btn-ghost btn-sm" href="{{ route('admin.users.show', $user) }}">View</a>
                                @if (\App\Admin\UserGuard::canManage(auth()->user(), $user))
                                    <a class="btn btn-outline btn-sm" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        @endif
    </div>
@endsection
