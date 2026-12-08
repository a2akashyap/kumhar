@extends('admin.layouts.app')
@section('title', 'My account')

@section('content')
    <div class="page-head">
        <div>
            <h1>My account</h1>
            <p>Signed in as {{ $user->role?->name }}. Your role can only be changed by a Super Admin.</p>
        </div>
    </div>

    <form class="card" method="POST" action="{{ route('admin.account.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="card-body form-grid">
            <div class="field">
                <label for="name">Full name<span class="req" aria-hidden="true">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required @class(['is-invalid' => $errors->has('name')])>
                @error('name')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="email">Email<span class="req" aria-hidden="true">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required @class(['is-invalid' => $errors->has('email')])>
                @error('email')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="mobile">Mobile number</label>
                <input id="mobile" type="text" value="{{ $user->mobile }}" disabled>
            </div>
            <div class="field"></div>
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" @class(['is-invalid' => $errors->has('password')])>
                <span class="help">Leave blank to keep your password. Changing it signs you out on other devices.</span>
                @error('password')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
            </div>
            <div class="field full">
                <label for="current_password">Current password<span class="req" aria-hidden="true">*</span></label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" @class(['is-invalid' => $errors->has('current_password')]) style="max-width:420px">
                <span class="help">Needed to confirm any change.</span>
                @error('current_password')<span class="error">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="form-foot">
            <button class="btn btn-primary" type="submit">Save changes</button>
        </div>
    </form>
@endsection
