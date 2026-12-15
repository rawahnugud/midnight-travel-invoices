@extends('layout')
@section('title', __('messages.dashboard'))
@section('content')
@php
  $activePage = 'dashboard';
  $pageTitle = __('messages.dashboard');
  $statuses = ['pending', 'paid', 'draft', 'cancelled'];
@endphp
<div class="dash-overview">
  <a class="dash-count" href="{{ route('invoices.index', ['filter' => 'all']) }}">
    <svg viewBox="0 0 160 130" fill="none" aria-hidden="true">
      <g stroke="currentColor" opacity=".25">
        <circle cx="109" cy="99" r="75"/>
        <ellipse cx="109" cy="99" rx="38" ry="75"/>
        <path d="M34 99h150M44 62q65 18 130 0M109 24v150"/>
      </g>
      <path d="M6 116Q30 52 99 29" stroke="currentColor" stroke-dasharray="4 5" stroke-width="1.7"/>
      <path fill="currentColor" d="M104 27l10-3-13-12 5-2 19 9 12-4q10-2 5 4l-14 7-9 20-5 1 4-18-12 3-6 8-3 1 2-11-8-7 4-1z"/>
    </svg>
    <span>{{ __('messages.total_invoices') }}</span>
    <strong>{{ number_format($stats['total_invoices']) }}</strong>
    <span>{{ __('messages.all_invoices') }} <span aria-hidden="true">›</span></span>
  </a>
  <section class="dash-breakdown">
    <h2>{{ __('messages.payment_status') }}</h2>
    <div class="dash-bar" aria-hidden="true">
      @foreach($statuses as $status)
        <span class="dash-{{ $status }}" style="flex: {{ (int) $stats['counts']->get($status, 0) }}"></span>
      @endforeach
    </div>
    <div class="dash-statuses">
      @foreach($statuses as $status)
        <a class="dash-{{ $status }}" href="{{ route('invoices.index', ['filter' => $status]) }}">
          <span>{{ __('messages.'.$status) }}</span>
          <strong>{{ number_format($stats['counts']->get($status, 0)) }}</strong>
        </a>
      @endforeach
    </div>
  </section>
  <section class="dash-paid-totals">
    <h2>{{ __('messages.paid_revenue') }}</h2>
    @forelse($stats['revenue'] as $currency => $amount)
      <div role="group" aria-label="{{ $currency }} {{ number_format($amount, 2) }}"><bdi>{{ $currency }}</bdi> <strong dir="ltr">{{ number_format($amount, 2) }}</strong></div>
    @empty
      <div>—</div>
    @endforelse
  </section>
</div>
<div class="card dash-recent">
  <div class="card-header">
    <h2>{{ __('messages.recent_invoices') }}</h2>
    @unless($user->isViewer())
    <a href="{{ route('invoices.create') }}" class="btn btn-primary btn-sm"><span aria-hidden="true">＋</span> {{ __('messages.new_invoice') }}</a>
    @endunless
  </div>
  <div class="card-body">
    @if($recentInvoices->count())
    <div class="table-responsive table-mobile-cards">
    <table class="table">
      <thead>
        <tr>
          <th>{{ __('messages.number') }}</th>
          <th>{{ __('messages.customer') }}</th>
          <th>{{ __('messages.date') }}</th>
          <th>{{ __('messages.status') }}</th>
          <th class="num">{{ __('messages.total') }}</th>
          <th class="num">{{ __('messages.actions') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($recentInvoices as $inv)
        <tr>
          <td data-label="{{ __('messages.number') }}"><a class="invoice-number-link" href="{{ route('invoices.show', $inv) }}">{{ $inv->invoice_number }}</a></td>
          <td data-label="{{ __('messages.customer') }}"><bdi>{{ $inv->customer_name }}</bdi></td>
          <td data-label="{{ __('messages.date') }}">{{ \Carbon\Carbon::parse($inv->invoice_date)->format('Y-m-d') }}</td>
          <td data-label="{{ __('messages.status') }}"><span class="badge badge-{{ $inv->status }}">{{ __('messages.'.$inv->status) }}</span></td>
          <td class="num" data-label="{{ __('messages.total') }}"><bdi>{{ $inv->currency }} {{ number_format($inv->total, 2) }}</bdi></td>
          <td class="num" data-label=""><a href="{{ route('invoices.print', $inv) }}" target="_blank" rel="noopener" class="btn btn-text btn-sm">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M6 8V3h12v5M6 17H3V8h18v9h-3M6 14h12v7H6zM16 11h2"/></svg>
            {{ __('messages.print') }}</a></td>
        </tr>
        @endforeach
      </tbody>
    </table>
    </div>
    @else
    <p class="empty-state">{{ __('messages.no_invoices_yet') }} @unless($user->isViewer()) <a href="{{ route('invoices.create') }}">{{ __('messages.create_first_invoice') }}</a>. @endunless</p>
    @endif
  </div>
</div>
@endsection
