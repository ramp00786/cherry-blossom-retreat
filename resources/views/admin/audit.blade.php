@extends('admin.layouts.app')
@section('title', 'Activity Log')
@section('content')
  <div class="page-head"><div><h1>Activity Log</h1><p>Every sign-in and every change is recorded here. Entries can't be edited or deleted, by anyone.</p></div></div>
  <form class="toolbar" method="get" action="{{ route('admin.audit') }}">
    <div class="search">@icon('search')<input class="input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Username, item or IP" maxlength="40" /></div>
    <select class="select select--auto" name="module">
      <option value="">Everything</option>
      @foreach (['auth' => 'Sign-ins', 'section' => 'Section edits', 'media' => 'Photos', 'review' => 'Reviews', 'account' => 'Account'] as $k => $v)
        <option value="{{ $k }}" @selected(($filters['module'] ?? '') === $k)>{{ $v }}</option>
      @endforeach
    </select>
    <select class="select select--auto" name="status">
      <option value="">Any result</option>
      <option value="success" @selected(($filters['status'] ?? '') === 'success')>Succeeded</option>
      <option value="failed" @selected(($filters['status'] ?? '') === 'failed')>Failed</option>
    </select>
    <input class="input select--auto" type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="From date" />
    <input class="input select--auto" type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="To date" />
    <button class="btn" type="submit">@icon('filter') Filter</button>
    @if (array_filter($filters))<a class="btn btn--ghost" href="{{ route('admin.audit') }}">Clear</a>@endif
  </form>
  <div class="card">
    <div class="table-wrap"><table class="table">
      <thead><tr><th>When</th><th>What</th><th>Item</th><th>By</th><th>IP address</th><th></th></tr></thead>
      <tbody>
        @forelse ($logs as $l)
          <tr class="clickable" data-log="{{ route('admin.audit.show', $l) }}" tabindex="0">
            <td class="nowrap">{{ $l->created_at->format('d M Y, h:i A') }}</td>
            <td><span class="badge {{ $l->status === 'success' ? '' : 'badge--danger' }}">{{ $actions[$l->action] ?? $l->action }}</span></td>
            <td>{{ $l->module === 'section' ? (config('cms.sections.' . $l->record_id . '.title') ?? $l->record_id) : ucfirst($l->module) }}</td>
            <td>{{ $l->username ?? '—' }}</td>
            <td class="mono">{{ $l->ip }}</td>
            <td>@icon('chevron')</td>
          </tr>
        @empty
          <tr><td colspan="6"><div class="empty">@icon('list')<p>Nothing matches these filters.</p></div></td></tr>
        @endforelse
      </tbody>
    </table></div>
    @if ($logs->hasPages())
      <div class="pager">
        <span class="small faint">{{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }}</span>
        <div class="pager__links">
          @if ($logs->onFirstPage())<span class="btn btn--sm" aria-disabled="true">← Newer</span>@else<a class="btn btn--sm" href="{{ $logs->previousPageUrl() }}">← Newer</a>@endif
          @if ($logs->hasMorePages())<a class="btn btn--sm" href="{{ $logs->nextPageUrl() }}">Older →</a>@else<span class="btn btn--sm" aria-disabled="true">Older →</span>@endif
        </div>
      </div>
    @endif
  </div>
@endsection
