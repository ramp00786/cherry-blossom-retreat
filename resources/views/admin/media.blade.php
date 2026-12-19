@extends('admin.layouts.app')
@section('title', 'Media Library')
@section('content')
  <div class="page-head">
    <div><h1>Media Library</h1><p>All website photos. Upload new ones here or straight from any photo field. A photo that is in use can't be deleted until you replace it.</p></div>
  </div>
  <label class="dropzone" id="dropzone" for="fileInput">
    @icon('upload')
    <strong>Drop photos here or click to choose</strong>
    <span class="small">JPG, PNG or WebP · up to {{ round($payload['maxKb'] / 1024) }} MB each · big photos are resized automatically</span>
    <input type="file" id="fileInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple class="sr-only" />
  </label>
  <div id="uploads" class="stack-sm mt-2"></div>
  <div class="toolbar mt-3">
    <div class="search">@icon('search')<input class="input" type="search" id="mediaSearch" placeholder="Search by name or description" maxlength="60" /></div>
    <select class="select select--auto" id="mediaFilter">
      <option value="">All photos</option><option value="used">In use</option><option value="unused">Not used</option>
    </select>
    <span class="faint small" id="mediaCount"></span>
  </div>
  <div class="media-grid" id="mediaGrid"></div>
@endsection
@push('data')
<script type="application/json" id="page-data">{!! json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush
