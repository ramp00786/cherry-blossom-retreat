@extends('admin.layouts.app')
@section('title', 'Account & Security')
@section('content')
  <div class="page-head"><div><h1>Account &amp; Security</h1><p>Your name, password and recovery codes.</p></div></div>
  <div class="grid grid--2">
    <section class="card">
      <div class="card__head"><h2>Profile</h2></div>
      <form class="card__body" method="post" action="{{ route('admin.account.profile') }}" novalidate>
        @csrf
        <div class="field {{ $errors->has('name') ? 'is-invalid' : '' }}">
          <label class="label" for="name">Your name <span class="label__opt">shown in the activity log</span></label>
          <input class="input" id="name" name="name" value="{{ old('name', $admin->name) }}" maxlength="60" required />
          @error('name')<div class="error-text">@icon('alert') {{ $message }}</div>@enderror
        </div>
        <div class="field"><span class="label">Username</span><div class="mono">{{ $admin->username }}</div><div class="help">The username can't be changed here.</div></div>
        <button class="btn btn--primary mt-2" type="submit">@icon('save') Save name</button>
      </form>
    </section>

    <section class="card">
      <div class="card__head"><h2>Password</h2></div>
      <div class="card__body">
        <p class="muted">Last changed: <strong>{{ $admin->password_changed_at?->format('d M Y') ?? 'never' }}</strong></p>
        <a class="btn" href="{{ route('admin.password') }}">@icon('key') Change password</a>
      </div>
      <div class="card__head"><h2>Recovery codes</h2>
        <span class="badge {{ $codesLeft >= 3 ? 'badge--ok' : 'badge--warn' }}">{{ $codesLeft }} of 8 left</span></div>
      <form class="card__body js-secure-form" method="post" action="{{ route('admin.account.codes') }}" data-rsa="{{ $rsaKey }}" autocomplete="off" novalidate>
        @csrf
        <p class="muted small">Making new codes cancels all the old ones. Type your password to confirm.</p>
        @error('codes')<div class="alert alert--danger mb">@icon('alert')<p>{{ $message }}</p></div>@enderror
        @include('admin.partials.secret', ['name' => 'current_password', 'label' => 'Your password', 'nonce' => $nonce, 'required' => true])
        <button class="btn mt-2" type="submit">@icon('refresh') Make new codes</button>
      </form>
    </section>
  </div>

  <section class="card mt-3">
    <div class="card__head"><h2>Recent sign-ins</h2><a class="btn btn--sm btn--ghost" href="{{ route('admin.audit', ['module' => 'auth']) }}">Full log</a></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>When</th><th>What</th><th>IP address</th><th>Browser</th></tr></thead>
      <tbody>
        @forelse ($recentLogins as $l)
          <tr>
            <td class="nowrap">{{ $l->created_at->format('d M Y, h:i A') }}</td>
            <td><span class="badge {{ $l->status === 'success' ? 'badge--ok' : 'badge--danger' }}">{{ \App\Http\Controllers\Admin\AuditController::ACTIONS[$l->action] ?? $l->action }}</span></td>
            <td class="mono">{{ $l->ip }}</td>
            <td class="small muted">{{ \Illuminate\Support\Str::limit($l->user_agent, 70) }}</td>
          </tr>
        @empty
          <tr><td colspan="4" class="empty">No sign-ins yet.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </section>
@endsection
