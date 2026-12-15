@extends('layout')
@section('title', __('messages.edit_invoice_title'))
@section('content')
@php
  $activePage = 'invoices';
  $pageTitle = __('messages.edit_invoice_title');
  $inv = $invoice;
  $items = collect($inv->items ?? $inv->lineItems);
  if ($items->isEmpty()) { $items = collect([(object)['item_name' => '', 'description' => '', 'quantity' => 1, 'unit_price' => null]]); }
  if (is_array(old('items'))) {
    $items = collect(old('items'))->filter(fn ($item) => is_array($item))->values()->map(fn ($item) => (object) $item);
  }
  if (count($items) === 0) { $items = [(object) []]; }
@endphp
@include('invoices.editor', ['editing' => true])
@endsection
