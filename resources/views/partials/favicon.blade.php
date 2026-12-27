@if($iconUrl = ($business->browser_icon_url ?? null))
  <link rel="icon" href="{{ $iconUrl }}">
@endif
  <link rel="apple-touch-icon" href="{{ asset('images/app-icon.png') }}">
