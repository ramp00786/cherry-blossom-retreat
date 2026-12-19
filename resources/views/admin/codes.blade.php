@extends('admin.layouts.app')
@section('title', 'Recovery codes')
@section('crumb', 'Account')
@section('content')
  <div class="page-head"><div><h1>Your recovery codes</h1>
    <p>If you ever forget your password, one of these codes lets you set a new one. <strong>This is the only time they are shown.</strong></p></div></div>
  <div class="card mw-640"><div class="card__body">
    <div class="alert alert--warn mb">@icon('alert')<p>Save them now: download the file, print it, or write the codes on paper and keep it somewhere safe. Each code works once.</p></div>
    <div class="codes" id="codes">
      @foreach ($codes as $code)<div class="code-chip">{{ $code }}</div>@endforeach
    </div>
    <div class="row mt-3">
      <button class="btn" type="button" data-copy-codes>@icon('copy') Copy</button>
      <button class="btn" type="button" data-download-codes data-user="{{ $admin->username }}">@icon('download') Download .txt</button>
      <button class="btn" type="button" data-print>@icon('download') Print</button>
    </div>
    <label class="check mt-3"><input type="checkbox" id="savedCheck" /> I have saved these codes somewhere safe</label>
    <div class="mt-2"><a class="btn btn--primary is-disabled-link" id="codesDone" href="{{ route('admin.dashboard') }}" aria-disabled="true">Continue to dashboard</a></div>
  </div></div>
@endsection
