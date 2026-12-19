@extends('admin.layouts.auth')
@section('title', 'Choose a new password')
@section('content')
  <h1>New password</h1>
  <p>The recovery code was accepted. Choose a new password (this page expires in 10 minutes).</p>
  @include('admin.partials.flash')
  <form method="post" action="{{ route('admin.reset.submit') }}" class="js-secure-form" data-rsa="{{ $rsaKey }}" autocomplete="off" novalidate>
    @csrf
    @include('admin.partials.secret', ['name' => 'password', 'label' => 'New password', 'nonce' => $nonce, 'required' => true, 'strength' => true, 'min' => \App\Security\PasswordPolicy::MIN])
    @include('admin.partials.secret', ['name' => 'password_confirmation', 'label' => 'Type it again', 'nonce' => $nonce2, 'required' => true])
    <button class="btn btn--primary btn--lg btn--block mt-3" type="submit">Save new password</button>
  </form>
@endsection
