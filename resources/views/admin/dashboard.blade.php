@extends('admin.layouts.app')
@section('title', 'Dashboard')
@section('content')
  @php
    $hour = (int) now()->format('G');
    $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
  @endphp
  <section class="hello">
    <span class="hello__petal" aria-hidden="true">🌸</span>
    <h1>{{ $greet }}, {{ $admin->name }}</h1>
    <p>Pick a section below to change its text, photos or buttons. When you press <strong>Save</strong>, the website updates at once.</p>
    <div class="row">
      <a class="btn btn--pink" href="{{ route('admin.sections.edit', 'hero') }}">@icon('pencil') Edit the Hero</a>
      <a class="btn" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">@icon('external') Open the website</a>
      <a class="btn" href="{{ route('admin.guide') }}">@icon('book') How it works</a>
    </div>
  </section>

  @if ($codesLeft < 3)
    <div class="alert alert--warn mt-2">@icon('alert')
      <p>You have <strong>{{ $codesLeft }}</strong> recovery code{{ $codesLeft === 1 ? '' : 's' }} left. These let you back in if you forget your password.
        <a href="{{ route('admin.account') }}">Make new codes</a>.</p>
    </div>
  @endif
  @if ($failedSince > 0)
    <div class="alert alert--danger mt-2">@icon('shield')
      <p><strong>{{ $failedSince }}</strong> failed sign-in attempt{{ $failedSince === 1 ? '' : 's' }} since your last visit.
        If this wasn't you, change your password. <a href="{{ route('admin.audit', ['module' => 'auth']) }}">See details</a>.</p>
    </div>
  @endif

  <div class="grid grid--4 mt-3">
    <div class="card stat"><span class="stat__icon">@icon('layout')</span><div><div class="stat__num">{{ $stats['sections'] }}</div><div class="stat__label">Sections{{ $stats['hidden'] ? ' · '.$stats['hidden'].' hidden' : '' }}</div></div></div>
    <a class="card stat" href="{{ route('admin.reviews') }}" data-plain><span class="stat__icon stat__icon--gold">@icon('chat')</span><div><div class="stat__num">{{ $stats['reviews'] }}</div><div class="stat__label">Reviews shown (of {{ $stats['reviewsTotal'] }})</div></div></a>
    <a class="card stat" href="{{ route('admin.media') }}" data-plain><span class="stat__icon stat__icon--blue">@icon('image')</span><div><div class="stat__num">{{ $stats['media'] }}</div><div class="stat__label">Photos in the library</div></div></a>
    <div class="card stat"><span class="stat__icon stat__icon--green">@icon('shield')</span><div><div class="stat__num">{{ $previousLogin ? $previousLogin->created_at->diffForHumans(null, true) : '—' }}</div><div class="stat__label">{{ $previousLogin ? 'Since your last sign-in' : 'First sign-in' }}</div></div></div>
  </div>

  <div class="grid dash-grid mt-3">
    <section>
      <h2 class="mb h-sub">Website sections <span class="faint small">— top to bottom, as on the page</span></h2>
      <div class="section-tiles">
        @foreach ($cards as $c)
          <a class="tile" href="{{ route('admin.sections.edit', $c['key']) }}">
            <span class="tile__icon">@icon($c['icon'])</span>
            <span class="grow">
              <span class="tile__title">{{ $c['title'] }} @if ($c['hidden'])<span class="badge badge--warn">Hidden</span>@endif</span>
              <span class="tile__text">{{ $c['description'] }}</span>
              <span class="tile__meta">{{ $c['updated'] ? 'Updated ' . \Illuminate\Support\Carbon::parse($c['updated'])->diffForHumans() : 'Not changed yet' }}</span>
            </span>
          </a>
        @endforeach
      </div>
    </section>
    <section class="card self-start">
      <div class="card__head"><h2>Recent changes</h2><a class="btn btn--sm btn--ghost" href="{{ route('admin.audit') }}">See all</a></div>
      @if ($activity->isEmpty())
        <div class="empty">@icon('history')<p>Nothing changed yet. Your edits will be listed here.</p></div>
      @else
        <ul class="feed">
          @foreach ($activity as $a)
            <li>
              <span class="feed__dot">@icon(['section' => 'pencil', 'media' => 'image', 'review' => 'chat', 'account' => 'user'][$a->module] ?? 'info')</span>
              <div class="grow small">
                <div><strong>{{ \App\Http\Controllers\Admin\AuditController::ACTIONS[$a->action] ?? $a->action }}</strong>
                  {{ $a->module === 'section' ? (config('cms.sections.' . $a->record_id . '.title') ?? $a->record_id) : $a->module }}</div>
                <div class="faint">{{ $a->created_at->diffForHumans() }} · {{ $a->username }}</div>
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>
@endsection
