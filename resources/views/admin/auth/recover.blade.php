@extends('admin.layouts.auth')
@section('title', 'Forgot password')
@section('content')
  <h1>Forgot password</h1>
  <p>Use one of the recovery codes you saved when you set your password. Each code works only once.</p>
  @include('admin.partials.flash')
  <form method="post" action="{{ route('admin.recover.submit') }}" class="js-secure-form" autocomplete="off" novalidate>
    @csrf
    <div class="field">
      <label class="label" for="username">Username</label>
      <input class="input" id="username" name="username" value="{{ old('username') }}" required maxlength="40" autocomplete="off" autocapitalize="off" spellcheck="false" autofocus />
    </div>
    <div class="field">
      <label class="label" for="code">Recovery code</label>
      <input class="input mono" id="code" name="code" required maxlength="20" placeholder="XXXX-XXXX-XXXX" autocomplete="off" autocapitalize="characters" spellcheck="false" />
    </div>
    @include('admin.partials.captcha')
    <button class="btn btn--primary btn--lg btn--block mt-3" type="submit">Continue</button>
  </form>
  <div class="alert alert--warn mt-3">@icon('info')<p>No codes left? Ask your website developer to reset the password on the server (see the User Guide, section “Lost password”).</p></div>
  <div class="auth__foot"><a href="{{ route('admin.login') }}">← Back to sign in</a></div>
@endsection
