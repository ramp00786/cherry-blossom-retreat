<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow" />
  <title>@yield('title') · Admin</title>
  <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml" />
  <script src="{{ asset('admin/js/theme-init.js') }}"></script>
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v=1" />
  <link rel="stylesheet" href="{{ asset('admin/css/admin.css') }}?v={{ filemtime(public_path('admin/css/admin.css')) }}" />
</head>
<body>
<div class="auth">
  <div class="auth__art" aria-hidden="true">
    <h2>Welcome back to<br/><em>Cherry Blossom</em> Retreat</h2>
    <p>Update rooms, photos, reviews and contact details. Everything you save appears on the website straight away.</p>
  </div>
  <div class="auth__panel">
    <div class="auth__card">
      <div class="brand">
        <span class="brand__logo" aria-hidden="true">🌸</span>
        <span class="brand__name">Cherry Blossom<small>Admin panel</small></span>
      </div>
      @yield('content')
      <p class="auth__secure">@icon('shield') Your password is encrypted before it leaves this device.</p>
    </div>
  </div>
</div>
<script type="module" src="{{ asset('admin/js/auth.js') }}?v={{ filemtime(public_path('admin/js/auth.js')) }}"></script>
</body>
</html>
