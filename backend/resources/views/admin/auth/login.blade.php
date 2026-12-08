<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in — Admin · Bardiya Samaj</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Mukta:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v={{ filemtime(public_path('admin-assets/admin.css')) }}">
</head>
<body>
<main class="auth">
    <div class="card">
        <div class="card-body">
            <div class="brand"><b>Bardiya Samaj</b><span>ADMIN PANEL</span></div>
            <p class="muted" style="text-align:center">Sign in with your admin account.</p>

            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @error('login')
                <div class="alert alert-error" role="alert">{{ $message }}</div>
            @enderror

            <form method="POST" action="{{ route('admin.login.attempt') }}" novalidate>
                @csrf
                <div class="field">
                    <label for="login">Email or mobile number</label>
                    <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username" @class(['is-invalid' => $errors->has('login')])>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" @class(['is-invalid' => $errors->has('password')])>
                    @error('password')<span class="error">{{ $message }}</span>@enderror
                </div>
                <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in on this device</label>
                <button class="btn btn-primary" type="submit">Sign in</button>
            </form>
        </div>
    </div>
</main>
</body>
</html>
