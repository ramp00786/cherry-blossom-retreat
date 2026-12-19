@php
  $admin = auth('admin')->user();
  $sections = config('cms.sections');
  $groups = config('cms.groups');
  $content = \App\Cms\Content::all();
  $current = request()->route()?->parameter('section');
  $routeName = request()->route()?->getName();
  $initials = collect(explode(' ', $admin->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
  $boot = [
    'csrf' => csrf_token(),
    'lifetime' => (int) config('session.lifetime') * 60,
    'urls' => ['ping' => route('admin.ping'), 'login' => route('admin.login'), 'logout' => route('admin.logout')],
    'icons' => config('cms_icons.ui'),
    'toast' => session('toast'),
    'v' => max(array_map('filemtime', glob(public_path('admin/js/*.js')))),
  ];
@endphp
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow" />
  <title>@yield('title', 'Admin') · {{ $content['settings']['site_name'] ?? 'Admin' }}</title>
  <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml" />
  <script src="{{ asset('admin/js/theme-init.js') }}"></script>
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v=1" />
  <link rel="stylesheet" href="{{ asset('admin/css/admin.css') }}?v={{ filemtime(public_path('admin/css/admin.css')) }}" />
</head>
<body class="@yield('body_class')">
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Main menu">
    <a class="brand" href="{{ route('admin.dashboard') }}">
      <span class="brand__logo" aria-hidden="true">🌸</span>
      <span class="brand__name">Cherry Blossom<small>Admin panel</small></span>
    </a>

    <nav>
      <a class="nav-link {{ $routeName === 'admin.dashboard' ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">@icon('dashboard') Dashboard</a>

      @foreach ($groups as $gKey => $gTitle)
        <div class="nav-group">
          <div class="nav-group__title">{{ $gTitle }}</div>
          @foreach ($sections as $key => $def)
            @continue($def['group'] !== $gKey)
            @php $hidden = !empty($def['can_hide']) && (($content[$key]['_visible'] ?? true) === false); @endphp
            <a class="nav-link {{ $current === $key ? 'is-active' : '' }}" href="{{ route('admin.sections.edit', $key) }}">
              @icon($def['icon']) {{ $def['title'] }}
              @if ($hidden)<span class="nav-link__dot" title="Hidden on the website">Hidden</span>@endif
            </a>
          @endforeach
        </div>
      @endforeach

      <div class="nav-group">
        <div class="nav-group__title">Content</div>
        <a class="nav-link {{ $routeName === 'admin.reviews' ? 'is-active' : '' }}" href="{{ route('admin.reviews') }}">@icon('chat') Guest Reviews</a>
        <a class="nav-link {{ $routeName === 'admin.media' ? 'is-active' : '' }}" href="{{ route('admin.media') }}">@icon('image') Media Library</a>
      </div>
      <div class="nav-group">
        <div class="nav-group__title">System</div>
        <a class="nav-link {{ $routeName === 'admin.audit' ? 'is-active' : '' }}" href="{{ route('admin.audit') }}">@icon('list') Activity Log</a>
        <a class="nav-link {{ in_array($routeName, ['admin.account', 'admin.password', 'admin.codes']) ? 'is-active' : '' }}" href="{{ route('admin.account') }}">@icon('shield') Account &amp; Security</a>
        <a class="nav-link {{ $routeName === 'admin.guide' ? 'is-active' : '' }}" href="{{ route('admin.guide') }}">@icon('book') User Guide</a>
      </div>
    </nav>

    <div class="sidebar__foot">
      <div class="sidebar__card">
        Changes go live as soon as you press <strong>Save</strong>. Every save is kept in <strong>History</strong>, so you can always go back.
      </div>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn burger" id="burger" type="button" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">@icon('menu')</button>
      <div class="topbar__title">@hasSection('crumb')<span class="topbar__crumb">@yield('crumb') / </span>@endif @yield('title')</div>
      <div class="topbar__spacer"></div>
      <span class="session-pill" id="sessionPill" title="You are signed out automatically after a few minutes without activity">@icon('clock') <span>Session</span> <b id="sessionLeft">--:--</b></span>
      <button class="icon-btn" id="themeToggle" type="button" aria-label="Switch light / dark mode" title="Light / dark mode">@icon('moon')</button>
      <a class="btn btn--sm" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">@icon('external') <span class="nowrap">View website</span></a>
      <div class="user-menu">
        <button class="user-btn" id="userBtn" type="button" aria-haspopup="true" aria-expanded="false">
          <span class="avatar">{{ $initials ?: 'A' }}</span><span class="user-btn__name small">{{ $admin->name }}</span>@icon('down')
        </button>
        <div class="menu" id="userMenu" hidden>
          <div class="menu__who"><strong>{{ $admin->name }}</strong>Signed in as {{ $admin->username }}</div>
          <a href="{{ route('admin.account') }}">@icon('shield') Account &amp; Security</a>
          <a href="{{ route('admin.password') }}">@icon('key') Change password</a>
          <a href="{{ route('admin.guide') }}">@icon('help') User Guide</a>
          <hr />
          <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">@icon('logout') Sign out</button></form>
        </div>
      </div>
    </header>

    <main class="content @yield('content_class')" id="content">
      @yield('content')
    </main>
  </div>
</div>

<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
<script type="application/json" id="boot">{!! json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@stack('data')
<script type="module" src="{{ asset('admin/js/app.js') }}?v={{ filemtime(public_path('admin/js/app.js')) }}"></script>
</body>
</html>
