@extends('admin.layouts.app')
@section('title', 'Change password')
@section('crumb', 'Account')
@section('content')
  <div class="page-head"><div><h1>Change password</h1>
    <p>@if ($admin->must_change_password)<strong>Please choose your own password before you continue.</strong> The temporary password stops working after this.@else Choose a strong password you don't use anywhere else.@endif</p></div></div>
  <div class="grid grid--2">
    <div class="card"><div class="card__body">
      <form method="post" action="{{ route('admin.password.update') }}" class="js-secure-form" data-rsa="{{ $rsaKey }}" autocomplete="off" novalidate>
        @csrf
        @include('admin.partials.secret', ['name' => 'current_password', 'label' => $admin->must_change_password ? 'Temporary password' : 'Current password', 'nonce' => $nonce, 'required' => true])
        @include('admin.partials.secret', ['name' => 'password', 'label' => 'New password', 'nonce' => $nonce2, 'required' => true, 'strength' => true, 'min' => $min])
        @include('admin.partials.secret', ['name' => 'password_confirmation', 'label' => 'Type the new password again', 'nonce' => $nonce3, 'required' => true])
        <div class="row mt-3">
          <button class="btn btn--primary" type="submit">@icon('key') Save new password</button>
          @unless ($admin->must_change_password)<a class="btn btn--ghost" href="{{ route('admin.account') }}">Cancel</a>@endunless
        </div>
      </form>
    </div></div>
    <div class="card"><div class="card__body prose small">
      <h3 class="mt-0">Tips for a good password</h3>
      <ul>
        <li>Use a short sentence you can remember, like <code>Mango-Rain@Sunset_42</code> (but not this one).</li>
        <li>Don't use your name, the username, or words like cherry, blossom, Kollam, Kerala or homestay.</li>
        <li>You can't reuse any of your last 5 passwords.</li>
        <li>After 5 wrong tries, sign-in is locked for 15 minutes.</li>
      </ul>
      <p>After saving, other devices where you were signed in are signed out.</p>
    </div></div>
  </div>
@endsection
