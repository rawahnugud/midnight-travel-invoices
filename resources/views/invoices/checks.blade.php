@extends('layout')
@section('title', __('checks.title'))
@section('content')
@php
  $pageTitle = __('checks.title');
  $unseen = $filter === 'unseen';
  $columns = $unseen
    ? ['messages.invoice_number', 'messages.customer', 'checks.issued', 'messages.status']
    : ['messages.invoice_number', 'messages.customer', 'checks.time', 'checks.result', 'checks.kind'];
  if (!$unseen && $user->isAdmin()) {
      $columns[] = 'checks.client';
      $columns[] = 'checks.network';
  }
@endphp
<div class="card">
  <div class="card-header section-banner">
    <h2>@include('partials.menu-icon', ['icon' => 'checks'])<span>{{ __('checks.'.$filter) }} @if($id > 0) · {{ __('checks.link') }} {{ $id }} @endif</span> <span class="section-count">{{ number_format($rows->total()) }}</span></h2>
    <a class="btn btn-outline btn-sm" href="{{ route('invoices.checks') }}">{{ __('messages.clear_filters') }}</a>
  </div>
  <div class="card-body">
    <form action="{{ route('invoices.checks') }}" method="get" class="invoice-filters">
      @if($id > 0)
        <input type="hidden" name="invoice" value="{{ $id }}">
      @endif
      <div class="form-row two-cols" style="align-items:center">
        <div class="form-group">
          <label for="q">{{ __('checks.search') }}</label>
          <input id="q" name="q" type="search" maxlength="255" value="{{ $q }}">
        </div>
        <div class="form-group" style="flex:0 1 13rem">
          <label for="date">{{ __('checks.date') }}</label>
          <input id="date" name="date" type="date" value="{{ $date }}">
        </div>
        <button class="btn btn-primary" name="filter" value="{{ $filter }}">{{ __('messages.search') }}</button>
      </div>
      <div class="invoice-filter-row">
        @foreach($filters as $value)
          <button class="btn btn-sm btn-outline" name="filter" value="{{ $value }}" aria-pressed="{{ $filter === $value ? 'true' : 'false' }}">{{ __('checks.'.$value) }}</button>
        @endforeach
      </div>
    </form>
    <p class="scope-note">{{ __($unseen ? 'checks.scope' : 'checks.hint') }}</p>
    @if($rows->count())
      <div class="table-responsive table-mobile-cards">
        <table class="table">
          <thead><tr>
            @foreach($columns as $column)
              <th>{{ __($column) }}</th>
            @endforeach
          </tr></thead>
          <tbody>
            @foreach($rows as $row)
              <tr>
                <td data-label="{{ __($columns[0]) }}">
                  <a href="{{ route('invoices.checks', ['invoice' => $row->invoice_id]) }}"><bdi>{{ $row->invoice_number ?? __('checks.link').' '.$row->invoice_id }}</bdi></a>
                </td>
                <td data-label="{{ __($columns[1]) }}">
                  @if($row->invoice_number)
                    <a href="{{ route('invoices.show', $row->invoice_id) }}">{{ $row->customer_name }}</a>
                  @else
                    —
                  @endif
                </td>
                <td data-label="{{ __($columns[2]) }}"><bdi dir="ltr">{{ $unseen ? $row->invoice_date->format('Y-m-d') : \Illuminate\Support\Carbon::parse($row->checked_at, 'UTC')->timezone($zone)->format('Y-m-d H:i:s') }}</bdi></td>
                <td data-label="{{ __($columns[3]) }}">
                  <span class="badge badge-{{ $row->result === 'missing' ? 'cancelled' : $row->result }}">{{ __($row->result === 'missing' ? 'checks.missing' : 'messages.'.$row->result) }}</span>
                </td>
                @unless($unseen)
                  <td data-label="{{ __($columns[4]) }}">{{ __('checks.'.$row->kind) }}
                    @if($user->isAdmin()) <bdi>{{ $row->username }}</bdi> @endif
                  </td>
                  @if($user->isAdmin())
                  <td data-label="{{ __($columns[5]) }}"><bdi>{{ $row->client }} {{ $row->language }}</bdi></td>
                  <td data-label="{{ __($columns[6]) }}"><bdi dir="ltr">{{ $row->network ?? '—' }}</bdi></td>
                  @endif
                @endunless
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      {{ $rows->links('pagination.default') }}
    @else
      <p class="empty-state">{{ __('checks.none') }}</p>
    @endif
  </div>
</div>
@endsection
