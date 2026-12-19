@extends('admin.layouts.app')
@section('title', $def['title'])
@section('crumb', 'Sections')
@section('content_class', 'content--wide')
@section('content')
  <div class="page-head">
    <div>
      <h1>{{ $def['title'] }}</h1>
      <p>{{ $def['description'] }}</p>
      <p class="small faint mt-1" id="lastSaved">
        @if ($updated) Last saved {{ $updated->format('d M Y, h:i A') }}@if ($editor) by {{ $editor }}@endif @else Showing the original website content. @endif
      </p>
    </div>
    <div class="row">
      <button class="btn" type="button" id="historyBtn">@icon('history') History</button>
      <div class="seg" role="group" aria-label="Preview">
        <button type="button" class="is-on" data-preview-toggle="on">@icon('eye') Preview</button>
        <button type="button" data-preview-toggle="off">@icon('eyeoff') Hide</button>
      </div>
    </div>
  </div>

  <div class="editor" id="editor">
    <form class="editor__form" id="sectionForm" novalidate autocomplete="off">
      <div id="formRoot"><div class="card card__body"><div class="skeleton sk-42"></div><div class="skeleton sk-42 mt-2"></div><div class="skeleton sk-120 mt-2"></div></div></div>
    </form>
    <aside class="editor__preview" aria-label="Live preview">
      <div class="card preview">
        <div class="preview__bar">
          <div class="seg" role="group" aria-label="Device">
            <button type="button" class="is-on" data-device="desktop" title="Computer">@icon('desktop')</button>
            <button type="button" data-device="mobile" title="Phone">@icon('mobile')</button>
          </div>
          <div class="preview__url">@icon('shield') <span>{{ parse_url(config('app.url'), PHP_URL_HOST) }}/#{{ $def['anchor'] }}</span></div>
          <button class="icon-btn icon-btn--sm" type="button" id="previewReload" title="Reload preview" aria-label="Reload preview">@icon('refresh')</button>
        </div>
        <div class="preview__stage" id="previewStage">
          <div class="preview__loading" id="previewLoading"><span class="spinner"></span></div>
          <iframe class="preview__frame" id="previewFrame" title="Website preview" loading="lazy" sandbox="allow-scripts allow-same-origin"></iframe>
        </div>
      </div>
      <p class="small faint mt-1">The preview shows the <strong>saved</strong> website. It refreshes after every save.</p>
    </aside>
  </div>

  <div class="savebar" id="savebar" role="region" aria-label="Unsaved changes">
    <div class="savebar__msg"><span class="savebar__pulse"></span> You have unsaved changes <small>— they are not on the website yet</small></div>
    <button class="btn btn--ghost" type="button" id="discardBtn">Discard</button>
    <button class="btn btn--pink" type="button" id="saveBtn">@icon('save') Save <span class="kbd">Ctrl S</span></button>
  </div>
@endsection
@push('data')
<script type="application/json" id="page-data">{!! json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
