@extends('layout')
@section('title', __('messages.new_invoice_title'))
@section('content')
@php
  $activePage = 'invoices';
  $pageTitle = __('messages.new_invoice_title');
  $defaultCurrency = optional($business)->default_currency ?? 'USD';
  $inv = $invoice ?? (object)['invoice_number' => '', 'invoice_date' => now()->format('Y-m-d'), 'currency' => $defaultCurrency, 'tax_rate' => 0, 'discount_amount' => 0, 'customer_name' => '', 'customer_email' => '', 'customer_phone' => '', 'customer_address' => '', 'notes' => '', 'terms' => ''];
  $items = isset($invoice->items) ? $invoice->items : [(object)['item_name' => '', 'description' => '', 'quantity' => 1, 'unit_price' => null]];
  if (is_array(old('items'))) {
    $items = collect(old('items'))->filter(fn ($item) => is_array($item))->values()->map(fn ($item) => (object) $item);
  }
  if (count($items) === 0) { $items = [(object) []]; }
@endphp
@if(isset($tripReference))
  <p class="alert" role="status"><bdi>PNR {{ $tripReference }}</bdi> · {{ __('messages.trip_invoice_hint') }}</p>
@endif
@include('invoices.editor', ['editing' => false])
@endsection
