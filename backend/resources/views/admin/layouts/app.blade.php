@php
    $me = auth()->user();
    $unread = $me->can('messages.manage') ? \App\Models\ContactMessage::whereNull('read_at')->count() : 0;
    $pending = $me->can('members.manage') ? \App\Models\Member::where('is_verified', false)->count() : 0;
    $content = fn ($slug) => ['route' => route('admin.resource.index', $slug), 'active' => request()->route('resource') === $slug];
    $nav = [
        '' => [
            ['label' => 'Dashboard', 'can' => 'admin.access', 'route' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
        ],
        'Website content' => [
            ['label' => 'Media library', 'can' => 'media.manage', 'route' => route('admin.media.index'), 'active' => request()->routeIs('admin.media.*')],
            ['label' => 'Home slider', 'can' => 'content.manage'] + $content('hero-slides'),
            ['label' => 'Events', 'can' => 'events.manage'] + $content('events'),
            ['label' => 'Photo gallery', 'can' => 'events.manage'] + $content('gallery'),
            ['label' => 'Member directory', 'can' => 'members.manage', 'count' => $pending] + $content('members'),
            ['label' => 'Businesses', 'can' => 'businesses.manage'] + $content('businesses'),
            ['label' => 'Committee', 'can' => 'content.manage'] + $content('committee'),
            ['label' => 'Announcements', 'can' => 'content.manage'] + $content('announcements'),
            ['label' => 'News', 'can' => 'content.manage'] + $content('news'),
            ['label' => 'Areas', 'can' => 'content.manage'] + $content('areas'),
            ['label' => 'Pages', 'can' => 'pages.manage'] + $content('pages'),
        ],
        'Inbox' => [
            ['label' => 'Contact messages', 'can' => 'messages.manage', 'route' => route('admin.messages.index'), 'active' => request()->routeIs('admin.messages.*'), 'count' => $unread],
        ],
        'Administration' => [
            ['label' => 'Users', 'can' => 'users.view', 'route' => route('admin.users.index'), 'active' => request()->routeIs('admin.users.*')],
            ['label' => 'Roles & permissions', 'can' => 'roles.manage', 'route' => route('admin.roles.index'), 'active' => request()->routeIs('admin.roles.*')],
            ['label' => 'Settings', 'can' => 'settings.manage', 'route' => route('admin.settings.edit'), 'active' => request()->routeIs('admin.settings.*')],
            ['label' => 'Activity log', 'can' => 'logs.view', 'route' => route('admin.logs.index'), 'active' => request()->routeIs('admin.logs.*')],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') — Admin · Bardiya Samaj</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Mukta:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v={{ filemtime(public_path('admin-assets/admin.css')) }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
        <a class="brand" href="{{ route('admin.dashboard') }}"><b>Bardiya Samaj</b><span>ADMIN PANEL</span></a>
        <nav class="nav">
            @foreach ($nav as $group => $items)
                @php $items = array_filter($items, fn ($i) => $me->can($i['can'])); @endphp
                @if ($items)
                    @if ($group)<div class="nav-group">{{ $group }}</div>@endif
                    @foreach ($items as $item)
                        <a href="{{ $item['route'] }}" @class(['active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                            <span>{{ $item['label'] }}</span>
                            @if (! empty($item['count']))<span class="count" title="Needs attention">{{ $item['count'] }}</span>@endif
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-outline btn-sm menu-btn" type="button" aria-controls="sidebar" aria-expanded="false">Menu</button>
            <a class="site-link" href="{{ config('app.frontend_url') }}" target="_blank" rel="noopener">View website ↗</a>
            <div class="who">
                <div>
                    <strong>{{ $me->name }}</strong>
                    <small>{{ $me->role?->name }}</small>
                </div>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.account.edit') }}">My account</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn btn-outline btn-sm" type="submit">Sign out</button>
                </form>
            </div>
        </header>

        <main class="content" id="main">
            @include('admin.partials.flash')
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('admin-assets/admin.js') }}?v={{ filemtime(public_path('admin-assets/admin.js')) }}"></script>
</body>
</html>
