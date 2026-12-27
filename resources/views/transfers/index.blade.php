@extends('layout')
@section('title', __('letters.menu'))
@section('content')
@php $pageTitle = __('letters.menu'); @endphp
<div class="card">
  <div class="card-header section-banner">
    <h2>@include('partials.menu-icon', ['icon' => 'letters'])<span>{{ __('letters.menu') }}</span> <span class="section-count">{{ number_format($letters->total()) }}</span></h2>
    <a class="btn btn-outline btn-sm" href="{{ route('letters.signature') }}">{{ __('letters.signature') }}</a>
  </div>
  <div class="card-body">
    <div class="settings-options">
      @foreach(['create' => ['bank','bank_letter'], 'general' => ['letters','general_letter']] as $path => [$icon,$label])
      <a href="{{ route('letters.'.$path) }}">
        @include('partials.menu-icon', ['icon' => $icon])
        <span><strong>{{ __('letters.'.$label) }}</strong><small>{{ __('letters.'.$label.'_help') }}</small></span>
        <span aria-hidden="true">›</span>
      </a>
      @endforeach
    </div>
  </div>
  <div class="card-body letter-list">
    @forelse($letters as $letter)
      <div class="letter-entry">
        <div><strong>#{{ $letter->id }} · {{ $letter->details['recipient'] ?? $letter->details['bank'] ?? __('letters.new') }}</strong>
          @if(($letter->details['type'] ?? 'bank') === 'general')
            <div dir="auto" style="overflow-wrap:anywhere">{{ $letter->details['subject'] ?? '' }}</div>
          @endif
          <div class="letter-meta"><span>{{ __(($letter->details['type'] ?? 'bank') === 'general' ? 'letters.general_letter' : 'letters.bank_letter') }}</span> <bdi>{{ $letter->details['date'] }}</bdi> <span class="badge badge-draft">{{ strtoupper($letter->details['language']) }}</span></div>
        </div>
        <div class="header-actions">
          <a class="btn btn-outline" href="{{ route('letters.edit', $letter) }}">{{ __('letters.edit') }}</a>
          <a class="btn btn-outline" href="{{ route('letters.copy', $letter) }}">{{ __('letters.copy') }}</a>
          <a class="btn btn-outline" href="{{ route('letters.print', $letter) }}">{{ __('messages.print') }}</a>
        </div>
      </div>
    @empty
      <p class="empty-state">{{ __('letters.no_drafts') }}</p>
    @endforelse
    {{ $letters->links('pagination.default') }}
  </div>
</div>
@endsection
