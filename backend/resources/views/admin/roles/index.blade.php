@extends('admin.layouts.app')
@section('title', 'Roles & permissions')

@section('content')
    <div class="page-head">
        <div>
            <h1>Roles &amp; permissions</h1>
            <p>Each user has one role; a role decides which parts of the admin panel they can use.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.roles.create') }}">+ Add role</a>
    </div>

    <div class="alert alert-info">
        <div><strong>Super Admin</strong> always has every permission, including managing roles. That permission cannot be given to any other role,
            and only a Super Admin can give someone a role with admin panel access.</div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th scope="col">Role</th><th scope="col">Description</th><th scope="col">Permissions</th><th scope="col">Users</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                @foreach ($roles as $role)
                    <tr>
                        <td><strong>{{ $role->name }}</strong> @if ($role->is_system)<span class="badge badge-grey">Built-in</span>@endif</td>
                        <td>{{ $role->description ?? '—' }}</td>
                        <td>{{ $role->isSuperAdmin() ? 'All' : $role->permissions_count . ' of ' . ($permissionTotal - count(\App\Models\Permission::SUPER_ADMIN_ONLY)) }}</td>
                        <td><a href="{{ route('admin.users.index', ['role' => $role->slug]) }}">{{ $role->users_count }}</a></td>
                        <td class="actions-cell">
                            <a class="btn btn-outline btn-sm" href="{{ route('admin.roles.edit', $role) }}">{{ $role->is_system ? 'View' : 'Edit' }}</a>
                            @unless ($role->is_system)
                                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Delete the role “{{ $role->name }}”?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit" @disabled($role->users_count > 0) @if ($role->users_count) title="Move its users to another role first" @endif>Delete</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
