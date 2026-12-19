@extends('admin.layouts.auth')
@section('title', 'Sign in')
@section('content')
  <h1>Sign in</h1>
  <p>Enter your username, password and the security code.</p>
  @include('admin.partials.flash')
  <form method="post" action="{{ route('admin.login.submit') }}" class="js-secure-form" data-rsa="{{ $rsaKey }}" autocomplete="off" novalidate>
    @csrf
    <div class="field">
      <label class="label" for="username">Username</label>
      <input class="input" id="username" name="username" value="{{ old('username') }}" required maxlength="40" autocomplete="off" autocapitalize="off" spellcheck="false" autofocus />
    </div>
    @include('admin.partials.secret', ['name' => 'password', 'label' => 'Password', 'nonce' => $nonce, 'required' => true])
    @include('admin.partials.captcha')
    <button class="btn btn--primary btn--lg btn--block mt-3" type="submit">Sign in</button>
  </form>
  <div class="auth__foot">
    <a href="{{ route('admin.recover') }}">Forgot your password?</a>
    <a href="{{ route('home') }}">← Back to website</a>
  </div>
@endsection
