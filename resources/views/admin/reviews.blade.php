@extends('admin.layouts.app')
@section('title', 'Guest Reviews')
@section('content')
  <div class="page-head">
    <div><h1>Guest Reviews</h1><p>These scroll on the website's review wall. Add only real reviews copied from Google, MakeMyTrip or Agoda. Drag <span class="nowrap">⠿</span> to change the order.</p></div>
    <button class="btn btn--primary" type="button" id="addReview">@icon('plus') Add review</button>
  </div>
  <div class="toolbar">
    <div class="search">@icon('search')<input class="input" type="search" id="rvSearch" placeholder="Search name or text" maxlength="60" /></div>
    <select class="select select--auto" id="rvSource"><option value="">All sites</option>
      @foreach ($payload['sources'] as $k => $s)<option value="{{ $k }}">{{ $s['label'] }}</option>@endforeach
    </select>
    <span class="faint small" id="rvCount"></span>
  </div>
  <div class="rv-list" id="rvList"></div>
@endsection
@push('data')
<script type="application/json" id="page-data">{!! json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
