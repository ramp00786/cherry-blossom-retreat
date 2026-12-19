@if (session('status'))
  <div class="alert alert--info mb">@icon('info')<p>{{ session('status') }}</p></div>
@endif
@foreach (['login', 'codes'] as $k)
  @error($k)<div class="alert alert--danger mb" role="alert">@icon('alert')<p>{{ $message }}</p></div>@enderror
@endforeach
