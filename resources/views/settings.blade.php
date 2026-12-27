@extends('layout')
@section('title', __('messages.settings'))
@section('content')
@php $activePage = 'settings'; $pageTitle = __('messages.settings'); @endphp
<div class="card">
  <div class="card-header section-banner">
    <h2>@include('partials.menu-icon', ['icon' => 'settings'])<span>{{ __('messages.settings') }}</span></h2>
  </div>
  <div class="card-body">
    <div class="settings-options">
      @foreach(['business' => ['business_data_logo', 'business_data_desc'], 'design' => ['design_branding', 'design_branding_desc']] as $key => [$label, $description])
        <a href="{{ route('settings.'.$key.'.edit') }}">
          @include('partials.menu-icon', ['icon' => $key])
          <span><strong>{{ __('messages.'.$label) }}</strong><small>{{ \Illuminate\Support\Str::after(__('messages.'.$description), '— ') }}</small></span>
          <span aria-hidden="true">›</span>
        </a>
      @endforeach
      <a href="{{ route('letters.signature') }}">
        @include('partials.menu-icon', ['icon' => 'bank'])
        <span><strong>{{ __('letters.signature') }}</strong><small>{{ __('letters.signature_desc') }}</small></span>
        <span aria-hidden="true">›</span>
      </a>
    </div>
  </div>
</div>
@endsection
