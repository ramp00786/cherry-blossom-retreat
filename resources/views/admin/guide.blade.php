@extends('admin.layouts.app')
@section('title', 'User Guide')
@section('content')
  <div class="guide">
    <nav class="guide__toc card card__body" aria-label="Guide contents">
      @foreach ($toc as $t)<a href="#{{ $t['id'] }}">{{ $t['title'] }}</a>@endforeach
    </nav>
    <article class="card card__body prose" id="guideBody">{!! $html !!}</article>
  </div>
@endsection
