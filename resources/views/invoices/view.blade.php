@extends('layout')
@section('title', __('messages.invoice') . ' ' . $invoice->invoice_number)
@section('content')
@php
  $details = $business->invoiceDetails($invoice->branch);
  $activePage = 'invoices';
  $pageTitle = __('messages.invoice') . ' ' . $invoice->invoice_number;
  $canEdit = !$removed && $user && ($user->isAdmin() || ($user->isStaff() && $invoice->created_by === $user->id));
  $payments = $invoice->payments;
  $activePayments = $payments->whereNull('reversed_at');
  $latestActive = $invoice->latestActivePayment();
  $isAdmin = $user?->isAdmin();
  $outstanding = $invoice->outstandingAmount();
  $historicalPayment = $invoice->status === 'paid' && $activePayments->isEmpty();
  $recordable = $historicalPayment ? $invoice->total : $outstanding;
  $canRecord = $canEdit && ($invoice->status === 'pending' || $historicalPayment) && $recordable > 0;
  $companyName = $invoice->issuerName($business);
  $currencySym = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'SDG' => 'SDG'][$invoice->currency ?? 'USD'] ?? ($invoice->currency ?? 'USD') . ' ';
@endphp
<div class="card">
    <div class="card-header">
    <h2>{{ $invoice->invoice_number }}</h2>
    <p class="text-muted" style="margin:0.25rem 0 0 0; font-size:0.9rem;">{{ $companyName }}</p>
    <div class="header-actions">
      @if($isAdmin || ($user?->isStaff() && $invoice->created_by === $user->id))
      <a class="btn btn-outline btn-sm" href="{{ route('invoices.checks', ['invoice' => $invoice->id]) }}">{{ __('checks.title') }}</a>
      @endif
      @if(!$removed && in_array($invoice->status, ['pending', 'paid'], true))
      <a class="btn btn-outline btn-sm" href="{{ route('invoices.statement', $invoice) }}">{{ __('messages.statement') }}</a>
      @endif
      @if($removed)
      <a href="{{ route('invoices.bin') }}" class="btn btn-outline btn-sm">{{ __('messages.recycle_bin') }}</a>
      @else
      <a href="{{ route('invoices.print', $invoice) }}" class="btn btn-primary btn-sm">{{ __('messages.print_pdf') }}</a>
      @endif
      @if($canRecord)
      <a href="#record-payment" class="btn btn-outline btn-sm">{{ __($historicalPayment ? 'messages.confirm_existing_payment' : 'messages.record_payment') }}</a>
      @elseif($isAdmin && $latestActive && $invoice->status === 'paid')
      <a href="{{ route('invoices.show', ['invoice' => $invoice, 'correct' => 1]) }}#receipt-correction" class="btn btn-outline btn-sm">{{ __('messages.correct_receipt') }}</a>
      @endif
      @if($canEdit && $payments->isEmpty())
      <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-outline btn-sm">{{ __('messages.edit') }}</a>
      @endif
      @if(($canEdit && $payments->isEmpty()) || ($isAdmin && !$removed && $invoice->status === 'cancelled' && $activePayments->isEmpty()))
      <form action="{{ route('invoices.destroy', $invoice) }}" method="post" data-confirm="{{ __('messages.delete_invoice_confirm') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline btn-sm">{{ __('messages.delete') }}</button>
      </form>
      @elseif($isAdmin && $payments->isNotEmpty() && $activePayments->isEmpty() && in_array($invoice->status, ['pending', 'paid'], true))
      <form action="{{ route('invoices.cancel', $invoice) }}" method="post" data-confirm="{{ __('messages.cancel_reversed_invoice_confirm') }}">
        @csrf
        <button type="submit" class="btn btn-outline btn-sm">{{ __('messages.cancel_invoice') }}</button>
      </form>
      @endif
    </div>
  </div>
  <div class="card-body invoice-view">
    @if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif
    <div class="invoice-from-row" style="margin-bottom:1rem; padding-bottom:1rem; border-bottom:1px solid var(--border);">
      <strong style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.05em; color:var(--text-muted);">{{ __('messages.from') }}</strong>
      <p style="margin:0.25rem 0 0 0; font-weight:600;">{{ $companyName }}</p>
      @if($details->address)<p style="margin:0.15rem 0 0 0; font-size:0.9rem; color:var(--text-muted);">{{ $details->address }}</p>@endif
      @if($details->phone || $details->email)
      <p style="margin:0.15rem 0 0 0; font-size:0.9rem; color:var(--text-muted);">@if($details->phone){{ $details->phone }}@endif @if($details->phone && $details->email) · @endif @if($details->email){{ $details->email }}@endif</p>
      @endif
      @if($details->tax_id)<p>{{ __('messages.tax_id') }}: {{ $details->tax_id }}</p>@endif
    </div>
    <div class="invoice-meta-row">
      <div>
        <strong>{{ __('messages.customer') }}</strong>
        <p>{{ $invoice->customer_name }}</p>
        @if($invoice->customer_email)<p>{{ $invoice->customer_email }}</p>@endif
        @if($invoice->customer_phone)<p>{{ $invoice->customer_phone }}</p>@endif
        @if($invoice->customer_address)<p>{{ $invoice->customer_address }}</p>@endif
      </div>
      <div>
        <p><strong>{{ __('messages.date_label') }}</strong> {{ \Carbon\Carbon::parse($invoice->invoice_date)->format('Y-m-d') }}</p>
        <p><strong>{{ __('messages.payment_status') }}</strong> <span class="badge badge-{{ $invoice->status }}">{{ __('messages.'.$invoice->status) }}</span></p>
        <p><strong>{{ __('messages.created_by') }}</strong> {{ $invoice->creator?->username ?? '—' }}</p>
      </div>
    </div>
    <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>{{ __('messages.item') }}</th>
          <th class="num">{{ __('messages.qty') }}</th>
          <th class="num">{{ __('messages.unit_price') }}</th>
          <th class="num">{{ __('messages.amount') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($invoice->lineItems as $item)
        <tr>
          <td>{{ $item->item_name }}@if($item->description) — {{ $item->description }}@endif</td>
          <td class="num">{{ $item->quantity }}</td>
          <td class="num">{{ $currencySym }}{{ number_format($item->unit_price, 2) }}</td>
          <td class="num">{{ $currencySym }}{{ number_format($item->quantity * $item->unit_price, 2) }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
    </div>
    <div class="invoice-totals">
      <p>{{ __('messages.subtotal') }}: {{ $currencySym }}{{ number_format($invoice->subtotal, 2) }}</p>
      @if($invoice->tax_rate > 0)<p>{{ __('messages.tax') }} ({{ $invoice->tax_rate }}%): {{ $currencySym }}{{ number_format($invoice->tax_amount, 2) }}</p>@endif
      @if($invoice->discount_amount > 0)<p>{{ __('messages.discount') }}: −{{ $currencySym }}{{ number_format($invoice->discount_amount, 2) }}</p>@endif
      <p class="grand-total">{{ __('messages.total') }}: {{ $currencySym }}{{ number_format($invoice->total, 2) }}</p>
    </div>
    @if($invoice->notes)<p><strong>{{ __('messages.notes') }}:</strong> {{ $invoice->notes }}</p>@endif
    @if($invoice->terms)<p><strong>{{ __('messages.terms') }}:</strong> {{ $invoice->terms }}</p>@endif
  </div>
</div>
<section class="card" aria-labelledby="payment-heading">
  <div class="card-header section-banner">
    <h2 id="payment-heading">@include('partials.menu-icon', ['icon' => 'bank'])<span>{{ __('messages.payments') }}</span></h2>
    @unless($historicalPayment || $invoice->status === 'cancelled')
    <p>{{ __('messages.outstanding_balance') }} <strong><bdi>{{ $invoice->currency }} {{ number_format($outstanding, 2) }}</bdi></strong></p>
    @endunless
  </div>
  <div class="card-body">
    @if($payments->isNotEmpty())
    <div class="table-responsive">
      <table class="table">
        <thead><tr>
          <th>{{ __('messages.receipt_number') }}</th>
          <th>{{ __('messages.paid_on') }}</th>
          <th>{{ __('messages.payment_method') }}</th>
          <th>{{ __('messages.payment_reference') }}</th>
          <th class="num">{{ __('messages.amount_received') }}</th>
        </tr></thead>
        <tbody>
          @foreach($payments->sortByDesc('id') as $payment)
          <tr>
            <td data-label="{{ __('messages.receipt_number') }}"><a href="{{ route('invoices.payments.show', [$invoice, $payment]) }}" aria-label="{{ __('messages.print_receipt') }} {{ $payment->receiptNumber() }}"><bdi>{{ $payment->receiptNumber() }}</bdi></a>
              @if($payment->reversed_at)
              <span class="badge badge-cancelled">{{ __('messages.reversed') }}</span>
              @if($isAdmin)
              <details>
                <summary>{{ __('messages.reversal_details') }}</summary>
                <p>{{ $payment->reversedBy?->username }} · <bdi>{{ $payment->reversed_at->format('Y-m-d H:i') }}</bdi></p>
                <p>{{ $payment->reversal_reason }}</p>
              </details>
              @endif
              @endif
            </td>
            <td data-label="{{ __('messages.paid_on') }}"><bdi>{{ $payment->paid_on->format('Y-m-d') }}</bdi></td>
            <td data-label="{{ __('messages.payment_method') }}">{{ __('messages.payment_method_'.$payment->method) }}</td>
            <td data-label="{{ __('messages.payment_reference') }}"><bdi>{{ $payment->reference ?? '—' }}</bdi></td>
            <td class="num" data-label="{{ __('messages.amount_received') }}"><bdi>{{ $payment->currency }} {{ number_format($payment->amount, 2) }}</bdi></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @else
    <p class="text-muted">{{ __('messages.no_payments') }}</p>
    @endif
    @if($errors->any())
    <ul class="alert alert-error" role="alert">
      @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
    @endif
    @if($isAdmin && $latestActive)
    <details id="receipt-correction" @if(request()->boolean('correct') || $errors->has('reason') || $errors->has('prior_status')) open @endif>
      <summary><strong>{{ __('messages.correct_receipt') }}</strong></summary>
      <form method="post" action="{{ route('invoices.payments.reverse', [$invoice, $latestActive]) }}" data-confirm="{{ __('messages.reverse_receipt_confirm', ['number' => $latestActive->receiptNumber()]) }}">
        @csrf
        <p>{{ __('messages.receipt_to_reverse') }} <strong><bdi>{{ $latestActive->receiptNumber() }}</bdi></strong> · <bdi>{{ $latestActive->currency }} {{ number_format($latestActive->amount, 2) }}</bdi></p>
        <p>{{ __('messages.reverse_receipt_hint') }}</p>
        @if($activePayments->count() > 1)<p>{{ __('messages.reverse_earlier_receipt_hint') }}</p>@endif
        <div class="form-group">
          <label for="reversal-reason">{{ __('messages.reversal_reason') }}</label>
          <textarea id="reversal-reason" name="reason" rows="2" maxlength="500" required>{{ old('reason') }}</textarea>
        </div>
        @if($latestActive->requiresPriorStatus())
        <div class="form-group">
          <label for="prior-status">{{ __('messages.status_before_receipt') }}</label>
          <p id="prior-status-help">{{ __('messages.legacy_reversal_hint') }}</p>
          <select name="prior_status" id="prior-status" aria-describedby="prior-status-help" required>
            <option value="">{{ __('messages.choose_prior_status') }}</option>
            @foreach(['pending', 'paid'] as $status)
            <option value="{{ $status }}" @selected(old('prior_status') === $status)>{{ __('messages.'.$status) }}</option>
            @endforeach
          </select>
        </div>
        @endif
        <button class="btn btn-outline" type="submit">{{ __('messages.reverse_receipt') }}</button>
      </form>
    </details>
    @endif
    @if($canEdit && $invoice->status === 'draft')
    <p>{{ __('messages.payment_draft_hint') }}</p>
    @endif
    @if($canRecord)
    <form id="record-payment" method="post" action="{{ route('invoices.payments.store', $invoice) }}">
      @csrf
      <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
      @if($historicalPayment)<p>{{ __('messages.legacy_payment_notice') }}</p>@endif
      <h3>{{ __($historicalPayment ? 'messages.confirm_existing_payment' : 'messages.record_payment') }}</h3>
      <div class="form-row two-cols">
        <div class="form-group">
          <label for="payment-amount">{{ __('messages.amount_received') }} ({{ $invoice->currency }})</label>
          <input id="payment-amount" inputmode="decimal" name="amount" type="number" min="0.01" max="{{ $recordable }}" step="0.01" value="{{ old('amount', number_format($recordable, 2, '.', '')) }}" required @readonly($historicalPayment)>
        </div>
        <div class="form-group">
          <label for="paid-on">{{ __('messages.paid_on') }}</label>
          <input id="paid-on" name="paid_on" type="date" min="{{ $invoice->invoice_date->format('Y-m-d') }}" max="{{ now()->toDateString() }}" value="{{ old('paid_on', $historicalPayment ? '' : now()->toDateString()) }}" required>
        </div>
      </div>
      <div class="form-row two-cols">
        <div class="form-group">
          <label for="payment-method">{{ __('messages.payment_method') }}</label>
          <select id="payment-method" name="method" required>
            <option value=""></option>
            @foreach(\App\Models\Payment::METHODS as $method)
            <option value="{{ $method }}" @selected(old('method') === $method)>{{ __('messages.payment_method_'.$method) }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label for="payment-reference">{{ __('messages.optional_reference') }}</label>
          <input id="payment-reference" name="reference" value="{{ old('reference') }}">
        </div>
      </div>
      <button class="btn btn-primary" type="submit">{{ __($historicalPayment ? 'messages.confirm_existing_payment' : 'messages.record_payment') }}</button>
    </form>
    @endif
  </div>
</section>
@endsection
