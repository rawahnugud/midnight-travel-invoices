@extends('layout')
@section('title', __('messages.recycle_bin'))
@section('content')
@php $activePage = 'invoices'; $pageTitle = __('messages.recycle_bin'); @endphp
<div class="card">
  <div class="card-header">
    <h2>{{ __('messages.recycle_bin') }}</h2>
    <a href="{{ route('invoices.index') }}" class="btn btn-outline btn-sm">{{ __('messages.invoices') }}</a>
  </div>
  <div class="card-body">
    @if($invoices->count())
      <p>{{ __('messages.restore_hint') }}</p>
      <div class="table-responsive table-mobile-cards">
        <table class="table">
          <thead><tr>
            @foreach(['number', 'customer', 'removed_by', 'removed_at', 'actions'] as $label)
              <th>{{ __('messages.'.$label) }}</th>
            @endforeach
          </tr></thead>
          <tbody>
            @foreach($invoices as $row)
              <tr>
                <td data-label="{{ __('messages.number') }}"><a href="{{ route('invoices.show', $row->id) }}"><bdi>{{ $row->invoice_number }}</bdi></a></td>
                <td data-label="{{ __('messages.customer') }}">{{ $row->customer_name }}</td>
                <td data-label="{{ __('messages.removed_by') }}">{{ $row->username }}</td>
                <td data-label="{{ __('messages.removed_at') }}"><bdi>{{ $row->removed_at }} UTC</bdi></td>
                <td data-label="{{ __('messages.actions') }}">
                  <form method="post" action="{{ route('invoices.restore', $row->id) }}" data-confirm="{{ __('messages.restore_hint') }}">
                    @csrf
                    <button class="btn btn-outline btn-sm">{{ __('messages.restore_cancelled') }}</button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      {{ $invoices->links('pagination.default') }}
    @else
      <p class="empty-state">{{ __('messages.bin_empty') }}</p>
    @endif
  </div>
</div>
@endsection
