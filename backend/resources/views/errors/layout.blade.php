<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') · @yield('title') — Bardiya Samaj</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Plus+Jakarta+Sans:wght@700;800&family=Mukta:wght@400;600&display=swap">
    <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}">
</head>
<body>
<main class="auth">
    <div class="card">
        <div class="card-body" style="text-align:center">
            <div class="brand"><b>@yield('code')</b><span>@yield('title')</span></div>
            <p>@yield('message')</p>
            <div class="actions" style="justify-content:center">
                <a class="btn btn-primary" href="{{ url('/admin') }}">Go to the admin dashboard</a>
                <a class="btn btn-ghost" href="javascript:history.back()">Go back</a>
            </div>
        </div>
    </div>
</main>
</body>
</html>
