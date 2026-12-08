@extends('admin.layouts.app')
@section('title', $role ? $role->name : 'Add role')

@php
    $locked = $role?->is_system;
    $selected = collect(old('permissions', $role?->permissions->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="crumb"><a href="{{ route('admin.roles.index') }}">Roles &amp; permissions</a> ›</div>
            <h1>{{ $role ? $role->name : 'Add role' }}</h1>
        </div>
    </div>

    @if ($locked)
        <div class="alert alert-info">
            <div>{{ $role->name }} is a built-in role. Its name and permissions are fixed{{ $role->isSuperAdmin() ? ' (it holds every permission)' : ' (website access only, so public sign-ups can never reach the admin panel)' }}; you can still change the description.</div>
        </div>
    @endif

    <form class="card" method="POST" action="{{ $role ? route('admin.roles.update', $role) : route('admin.roles.store') }}" novalidate>
        @csrf
        @if ($role) @method('PUT') @endif
        <div class="card-body form-grid">
            <div class="field">
                <label for="name">Role name @unless ($locked)<span class="req" aria-hidden="true">*</span>@endunless</label>
                <input id="name" name="name" type="text" value="{{ old('name', $role?->name) }}" @disabled($locked) @class(['is-invalid' => $errors->has('name')])>
                @error('name')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="description">Description</label>
                <input id="description" name="description" type="text" value="{{ old('description', $role?->description) }}" @class(['is-invalid' => $errors->has('description')])>
                @error('description')<span class="error">{{ $message }}</span>@enderror
            </div>

            <div class="field full">
                <span id="perm-label"><strong>Permissions</strong></span>
                @error('permissions.*')<span class="error">{{ $message }}</span>@enderror
                <div class="perm-grid" role="group" aria-labelledby="perm-label">
                    @foreach ($groups as $group => $permissions)
                        <fieldset>
                            <legend>{{ $group }}</legend>
                            @foreach ($permissions as $permission)
                                <label class="check" style="margin:8px 0">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                           @checked($role?->isSuperAdmin() || $selected->contains($permission->id)) @disabled($locked)>
                                    <span>{{ $permission->name }} <small>{{ $permission->description }}</small></span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
                <span class="help">Give “Access admin panel” to any role that should sign in to the admin panel.</span>
            </div>
        </div>
        <div class="form-foot">
            <a class="btn btn-ghost" href="{{ route('admin.roles.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $role ? 'Save changes' : 'Create role' }}</button>
        </div>
    </form>
@endsection
