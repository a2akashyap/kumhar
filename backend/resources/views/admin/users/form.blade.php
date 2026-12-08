@extends('admin.layouts.app')
@section('title', $user ? 'Edit ' . $user->name : 'Add user')

@php
    $f = fn ($name) => $errors->has($name) ? 'is-invalid' : '';
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="crumb"><a href="{{ route('admin.users.index') }}">Users</a> ›</div>
            <h1>{{ $user ? 'Edit ' . $user->name : 'Add user' }}</h1>
        </div>
    </div>

    <form class="card" method="POST" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}" novalidate>
        @csrf
        @if ($user) @method('PUT') @endif
        <div class="card-body form-grid">
            <div class="field">
                <label for="name">Full name<span class="req" aria-hidden="true">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $user?->name) }}" required class="{{ $f('name') }}">
                @error('name')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="mobile">Mobile number<span class="req" aria-hidden="true">*</span></label>
                <input id="mobile" name="mobile" type="text" inputmode="numeric" value="{{ old('mobile', $user?->mobile) }}" required class="{{ $f('mobile') }}">
                <span class="help">Used to log in to the website.</span>
                @error('mobile')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" class="{{ $f('email') }}">
                <span class="help">Required for admin panel users; they can sign in with it.</span>
                @error('email')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="role_id">Role<span class="req" aria-hidden="true">*</span></label>
                <select id="role_id" name="role_id" required class="{{ $f('role_id') }}">
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((int) old('role_id', $user?->role_id ?? $roles->firstWhere('slug', 'member')?->id) === $role->id)>
                            {{ $role->name }}{{ $role->grantsAdminAccess() ? ' — admin panel access' : '' }}
                        </option>
                    @endforeach
                </select>
                @unless (auth()->user()->isSuperAdmin())
                    <span class="help">Only a Super Admin can give admin panel access.</span>
                @endunless
                @error('role_id')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password">{{ $user ? 'New password' : 'Password' }}@unless ($user)<span class="req" aria-hidden="true">*</span>@endunless</label>
                <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $f('password') }}">
                <span class="help">{{ $user ? 'Leave blank to keep the current password. ' : '' }}At least 8 characters with letters and numbers.</span>
                @error('password')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
            </div>
            <div class="field full">
                <input type="hidden" name="is_active" value="0">
                <label class="check">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user?->is_active ?? true))>
                    <span>Account is active <small>Deactivated users cannot sign in to the website or the admin panel.</small></span>
                </label>
            </div>
        </div>
        <div class="form-foot">
            <a class="btn btn-ghost" href="{{ $user ? route('admin.users.show', $user) : route('admin.users.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $user ? 'Save changes' : 'Create user' }}</button>
        </div>
    </form>
@endsection
