@php
  $details = $business->invoiceDetails($invoice->branch);
  $company = $invoice->issuerName($business);
  $density = count($statement->rows) > 12 ? 'dense' : 'compact';
  $combined = isset($ids);
  $scope = $combined ? __('messages.selected_invoices') : __($outstanding ? 'messages.outstanding_only' : 'messages.issued_invoices');
  $invoiceHeaderColor = optional($business)->invoice_header_color ?? $business->primary_color ?? '#85144b';
  $logoPath = $business?->invoiceLogoPath($invoice->branch);
  $logoUrl = $logoPath ? url($logoPath) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="UTF-8">
  <meta name="format-detection" content="telephone=no">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>{{ __('messages.statement') }} — {{ $customer }} — {{ now()->format('Y-m-d') }} — {{ $scope }}</title>
  @include('partials.favicon')
  <style>:root { --invoice-header: {{ $invoiceHeaderColor }}; }</style>
  <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
  @if($logoUrl)<link rel="preload" as="image" href="{{ $logoUrl }}">@endif
  <style>
    .print-toolbar { flex-wrap:wrap }
    .filters { display:flex; gap:1rem; flex-wrap:wrap }
    .filters a { color:#475569; padding:.4rem 0; text-decoration:none }
    .filters [aria-current="page"] { color:var(--invoice-header); border-bottom:2px solid; font-weight:600 }
    .review { width:min(94%, 768px); color:#475569; font-size:.85rem; margin:0 auto 1rem }
    .invoice-sheet .invoice-print-table { table-layout:fixed }
    .invoice-sheet .invoice-print-table :is(th,td) { text-align:end; overflow-wrap:anywhere }
    .invoice-sheet .invoice-print-table :first-child:is(th,td) { text-align:start; width:26% }
    .invoice-sheet .invoice-print-table small { display:block; color:#526078 }
    .invoice-sheet .invoice-print-to { overflow-wrap:anywhere }
    @media screen and (max-width:600px) {
      .invoice-sheet { padding:1rem .65rem }
      .invoice-sheet .invoice-print-table :is(td,th) { font-size:11px; white-space:normal }
      .invoice-sheet .invoice-print-table bdi span { display:block }
    }
  </style>
</head>
<body class="print-body">
  <div class="print-toolbar no-print">
    @if($combined)
    <form method="post" action="{{ route('invoices.select-statement') }}">
      @csrf
      <input type="hidden" name="recipient" value="{{ $customer }}">
      @foreach($ids as $id)
        <input type="hidden" name="ids[]" value="{{ $id }}">
      @endforeach
      <button class="btn-print" type="submit">{{ __('messages.edit_selection') }}</button>
    </form>
    @else
    <a class="back-link"  href="{{ route('invoices.show', $invoice) }}">{{ __('messages.back_to_invoice') }}</a>
    <div class="filters">
      @foreach([0 => 'issued_invoices', 1 => 'outstanding_only'] as $flag => $label)
        <a href="{{ route('invoices.statement', ['invoice' => $invoice, 'outstanding' => $flag]) }}" @if($outstanding === (bool) $flag) aria-current="page" @endif>{{ __('messages.'.$label) }}</a>
      @endforeach
    </div>
    @endif
    <div class="pdf-actions">
      <button type="button" class="btn-print" id="download-pdf" hidden
        data-error="{{ __('messages.pdf_error') }}" data-busy="{{ __('messages.pdf_busy') }}">{{ __('messages.download_pdf') }}</button>
      <button type="button" class="btn-print" id="btn-print">{{ __('messages.print') }}</button>
    </div>
  </div>
  <div role="alert" class="no-print" id="pdf-error" hidden></div>
  <p class="review no-print">{{ __($combined ? 'messages.review_selected' : 'messages.statement_review') }}</p>
  <div class="invoice-print invoice-sheet" data-statement data-density="{{ $density }}">
    <header class="invoice-print-header">
      <div class="invoice-print-brand">
        @if($logoUrl)
        <img src="{{ $logoUrl }}" alt="{{ $company }}" class="invoice-print-logo-img" width="180" height="48" fetchpriority="high">
        <p class="invoice-print-company-name">{{ $company }}</p>
        @else
        <span class="invoice-print-logo">{{ $company }}</span>
        @endif
        @if($details->tagline)
        <p class="invoice-print-tagline">{{ $details->tagline }}</p>
        @endif
      </div>
      <div class="invoice-print-doc">
        <h1 class="invoice-print-title">{{ __('messages.statement') }}</h1>
        <dl class="invoice-print-meta">
          <dt>{{ __('messages.date') }}</dt>
          <dd>{{ now()->format('Y-m-d') }}</dd>
        </dl>
      </div>
    </header>

    <div class="invoice-print-parties">
      <div class="invoice-print-from">
        <strong class="invoice-print-label">{{ __('messages.from') }}</strong>
        <p class="invoice-print-company">{{ $company }}</p>
        @if($details->address)<p>{{ $details->address }}</p>@endif
        @if($details->phone)<p>{{ $details->phone }}</p>@endif
        @if($details->email)<p>{{ $details->email }}</p>@endif
        @if($details->website)<p>{{ $details->website }}</p>@endif
        @if($details->tax_id)<p>{{ __('messages.tax_id') }}: {{ $details->tax_id }}</p>@endif
      </div>
      <div class="invoice-print-to">
        <strong class="invoice-print-label">{{ __($combined ? 'messages.recipient' : 'messages.customer') }}</strong>
        <p class="invoice-print-company"><bdi>{{ $customer }}</bdi></p>
        <p>{{ $scope }}</p>
        @if($staff)
          <p>{{ __('messages.statement_staff', ['name' => auth()->user()->username]) }}</p>
        @endif
        @if(empty($statement->rows))
          <p>{{ __('messages.statement_clear') }}</p>
        @endif
      </div>
    </div>
    @if(!empty($statement->rows))
    <table class="invoice-print-table">
      <thead><tr>
        <th>{{ __('messages.invoice') }}</th><th>{{ __('messages.total') }}</th>
        <th>{{ __('messages.paid') }}</th><th>{{ __('messages.total_due') }}</th>
      </tr></thead>
      <tbody>
        @foreach($statement->rows as $row)
        <tr>
          <td><bdi dir="ltr">{{ $row->number }}</bdi>
            @if($combined)
              <div dir="auto">{{ $row->customer }}</div>
            @endif
            <small dir="ltr">{{ $row->date->format('Y-m-d') }}</small></td>
          @foreach(['total', 'paid', 'due'] as $key)
          <td><bdi dir="ltr"><span>{{ $row->currency }}</span> {{ number_format($row->$key / 100, 2) }}</bdi></td>
          @endforeach
        </tr>
        @endforeach
      </tbody>
    </table>
    @endif
    <div class="invoice-print-totals-stamp-wrap">
      <div class="invoice-print-totals-block">
        <table class="invoice-print-totals">
          @foreach($statement->totals as $currency => $due)
          <tr class="grand-total-row">
            <td class="label">{{ __('messages.total_due') }}</td>
            <td class="num">{{ $currency }} {{ number_format($due / 100, 2) }}</td>
          </tr>
          @endforeach
        </table>
      </div>
    </div>
    <footer class="invoice-print-footer">
      <p class="thanks">{{ __('messages.thank_you') }}</p>
    </footer>
  </div>
  <script>document.getElementById('btn-print').addEventListener('click', () => window.print());</script>
  <script src="{{ asset('js/a4-pdf.js') }}?v=1"></script>
  <script src="{{ asset('js/invoice-pdf.js') }}?v={{ filemtime(public_path('js/invoice-pdf.js')) }}"></script>
</body>
</html>
