<!doctype html>
<html lang="{{ $data['language'] }}" dir="{{ $data['language']==='ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $general ? $data['subject'] : __('letters.subject').' - '.$data['bank'] }} - {{ $data['date'] }}</title>
  @include('partials.favicon')
  <style>
    * { box-sizing:border-box }
    body { background:#f4f5f7; color:#111; margin:0; font:12pt/1.35 "Times New Roman",serif }
    nav, article { max-width:210mm; margin:auto }
    nav { display:flex; gap:1rem; align-items:center; padding:1rem; font:1rem sans-serif }
    article { background:white; min-height:297mm; padding:35mm 17mm 25mm }
    .opening, h1 { text-align:center }
    .opening { margin:0 0 10mm }
    h1 { font-size:1em; margin:5mm 0 }
    p { margin:4mm 0 }
    table { border-collapse:collapse; width:100%; margin:10mm 0; table-layout:fixed }
    th, td { border:1px solid black; padding:2mm; text-align:start; overflow-wrap:anywhere }
    th:last-child { width:42% }
    tr, footer { break-inside:avoid }
    footer { margin-top:20mm }
    @page { size:A4; margin:35mm 17mm 25mm }
    @media print { body { background:white } nav { display:none } article { padding:0; min-height:0; max-width:none } thead { display:table-header-group } }
    @media screen and (max-width:650px) { article { padding:16px } }
    nav { flex-wrap:wrap; gap:8px; font:14px system-ui,sans-serif }
    nav a, nav button, nav select { padding:.65rem .8rem; font:inherit; border:1px solid #ddd; background:white; border-radius:8px; color:#611538; cursor:pointer }
    nav button:disabled { opacity:.55; cursor:wait }
    #download { background:var(--ink); color:white; font-weight:bold }
    #state { margin-inline-start:auto; font-size:13px; color:#485365 }
    #warning a { display:inline-block }
    #warning { width:100%; color:#912744 }
    #pages img { display:block; width:100%; height:auto }
    #pages > div { position:relative; width:100%; max-width:210mm; margin:0 auto 12px; box-shadow:0 4px 15px #2221 }
    @page bankSheet { size:A4; margin:0 }
    @media print {
      #pages > div { page:bankSheet; width:210mm; height:296.5mm; margin:0; box-shadow:none; break-after:page }
      #pages img { height:100% }
      #pages > div:last-child { break-after:auto }
    }
  </style>
</head>
<body style="--ink:{{ $business->primary_color ?: '#85144b' }}">
<nav id="tools"
     data-url="{{ route('letters.signature.apply',$letter) }}" data-token="{{ csrf_token() }}" data-revision="{{ $letter->revision }}"
     data-stamp="{{ $business->stamp_url }}" data-stamp-error="{{ __('letters.stamp_error') }}"
     data-apply-stamp="{{ __('letters.stamp') }}" data-remove-stamp="{{ __('letters.unstamp') }}"
     data-confirm="{{ $general ? __('letters.confirm_general', ['name'=>$data['signer'], 'recipient'=>$data['recipient']]) : __('letters.confirm_sign', ['name'=>$data['signer'], 'amount'=>\App\Support\TransferAmount::display($total)]) }}"
     data-add="{{ __('letters.sign') }}" data-remove="{{ __('letters.unsign') }}"
     data-signed="{{ __('letters.signed') }}" data-unsigned="{{ __('letters.unsigned') }}"
     data-error="{{ __('letters.failed') }}" data-conflict="{{ __('letters.changed') }}" data-missing="{{ __('letters.missing') }}"
     data-logo="{{ $business->logo_path ? url($business->logo_path) : '' }}" data-company="{{ $business->company_name }}"
     data-tagline="{{ $business->tagline }}" data-address="{{ $business->address }}"
     data-contact="{{ implode('   •   ', array_filter([$business->phone, $business->email, $business->website])) }}"
     data-date="{{ $data['date'] }}" data-busy="{{ __('letters.busy') }}"
     data-title="{{ $general ? $data['subject'] : __('letters.subject').' - '.$data['bank'] }}" >
  <a href="{{ route('letters.edit',$letter) }}">{{ __('letters.edit') }}</a>
  <select id="mode" aria-label="{{ __('letters.branded') }}" hidden>
    <option value="branded">{{ __('letters.branded') }}</option>
    <option value="paper">{{ __('letters.paper') }}</option>
  </select>
  <button type="button" id="sign" hidden>{{ __('letters.sign') }}</button>
  @if($business->stamp_url)
    <button type="button" id="stamp" hidden aria-pressed="false">{{ __('letters.stamp') }}</button>
  @else
    <a href="{{ route('settings.business.edit') }}">{{ __('letters.setup_stamp') }}</a>
  @endif
  <button type="button" id="download" hidden>{{ __('letters.pdf') }}</button>
  <button type="button" onclick="window.print()">{{ __('messages.print') }}</button>
  <span role="status" id="state">{{ __('letters.busy') }}</span>
  <div id="warning" role="alert" hidden><span></span> <a href="{{ route('letters.signature') }}">{{ __('letters.signature') }}</a></div>
</nav>
<div id="pages"></div>
<article>
  <p class="opening" lang="ar">بسم الله الرحمن الرحيم</p>
  <p><strong>{{ __('letters.date') }}:</strong> <bdi>{{ \Carbon\Carbon::parse($data['date'])->format('d/m/Y') }}</bdi></p>
  @if($general)
    @if(!empty($data['reference']))
      <p>{{ __('letters.reference') }} · <bdi>{{ $data['reference'] }}</bdi></p>
    @endif
    <p>{{ $data['recipient'] }}</p>
    <h1>{{ $data['subject'] }}</h1>
    @if(!empty($data['greeting']))
      <p>{{ $data['greeting'] }}</p>
    @endif
    <p class="letter-body" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $data['body'] }}</p>
  @else
  <p>{{ __('letters.to') }} {{ $data['bank'] }}</p>
  <h1>{{ $data['language']==='ar' ? 'الموضوع' : 'Subject' }}: {{ __('letters.subject') }}</h1>
  <p>{{ __('letters.greeting') }}</p>
  <p>{{ __('letters.debit') }} <strong><bdi>SDG {{ \App\Support\TransferAmount::display($total) }}</bdi></strong>
    ({{ \App\Support\TransferAmount::words($total, $data['language']) }})
    {{ __('letters.from') }} <strong>{{ $data['holder'] }}</strong>{{ $data['language'] === 'ar' ? '،' : ',' }} {{ __('letters.account_no') }}
    <strong><bdi>{{ $data['account'] }}</bdi></strong> {{ __('letters.credit') }}</p>
  <table>
    <thead><tr>@foreach(['name','account','amount','words'] as $field)<th>{{ __('letters.'.$field) }}</th>@endforeach</tr></thead>
    <tbody>@foreach($data['rows'] as $row)
    <tr><td>{{ $row['name'] }}</td><td><bdi>{{ $row['account'] }}</bdi></td>
      <td><bdi>{{ \App\Support\TransferAmount::display($row['minor']) }}</bdi></td><td>{{ \App\Support\TransferAmount::words($row['minor'], $data['language']) }}</td></tr>
    @endforeach</tbody>
  </table>
  @endif
  <footer><p>{{ $general ? ($data['closing'] ?? '') : __('letters.closing') }}</p><strong>{{ $data['signer'] }}</strong><br><span>{{ $data['role'] }}</span></footer>
</article>
<script src="{{ asset('js/a4-pdf.js') }}?v=3"></script>
<script src="{{ asset('js/bank-letter.js') }}?v=4"></script>
</body></html>
