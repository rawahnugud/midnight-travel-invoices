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
    .return-links { justify-content:space-between; padding-bottom:0 }
    .return-links a { background:none; border:none; padding:0; text-decoration:none; font-weight:600; color:var(--ink) }
    #download { background:var(--ink); color:white; font-weight:bold }
    #state { margin-inline-start:auto; font-size:13px; color:#485365 }
    #warning a { display:inline-block }
    #warning { width:100%; color:#912744 }
    #documents { max-width:210mm; margin:0 auto 14px; padding:14px 16px; min-width:0; border:1px solid #e2dce0; border-radius:10px; background:white; font:14px/1.5 system-ui,sans-serif }
    #documents button { background:white; color:var(--ink); font:inherit; font-weight:600; padding:7px 12px; border:1px solid #dfd4db; border-radius:7px; cursor:pointer }
    #documents button:disabled { opacity:.4; cursor:default }
    #documents small { color:#526071; display:block; margin-top:6px }
    #documents output { color:var(--ink); font-weight:600; margin-inline-start:10px }
    #documents ol { margin:0; padding-inline-start:22px }
    #documents li { border-top:1px solid #eee; margin-top:10px; padding-top:10px }
    #documents li div { display:flex; gap:6px; align-items:center; flex-wrap:wrap }
    #documents bdi { flex:1 1 150px; overflow-wrap:anywhere }
    #file-error { color:#942034 }
    .sheets img { display:block; width:100%; height:auto }
    .sheets > div { position:relative; width:100%; max-width:210mm; margin:0 auto 12px; box-shadow:0 4px 15px #2221 }
    @page bankSheet { size:A4; margin:0 }
    @media print {
      #documents { display:none }
      #attachments:not(:empty) { break-before:page }
      .sheets > div { page:bankSheet; width:210mm; height:296.5mm; margin:0; box-shadow:none; break-after:page }
      .sheets img { height:100% }
      .sheets > div:last-child { break-after:auto }
    }
  </style>
</head>
<body style="--ink:{{ $business->primary_color ?: '#85144b' }}">
<nav class="return-links">
  <a href="{{ route('letters.index') }}"><span aria-hidden="true">{{ $data['language'] === 'ar' ? '→' : '←' }}</span> {{ __('letters.back') }}</a>
  <a href="{{ route('dashboard') }}">{{ __('messages.nav_dashboard') }}</a>
</nav>
<nav id="tools"
     data-url="{{ route('letters.signature.apply',$letter) }}" data-token="{{ csrf_token() }}" data-revision="{{ $letter->revision }}"
     data-stamp="{{ $personalStamp ?? $business->stamp_url }}" data-stamp-error="{{ __('letters.stamp_error') }}"
     data-apply-stamp="{{ __('letters.stamp') }}" data-remove-stamp="{{ __('letters.unstamp') }}"
     data-confirm="{{ $general ? (empty($data['recipient']) ? __('letters.confirm_open', ['name'=>$data['signer'], 'subject'=>$data['subject']]) : __('letters.confirm_general', ['name'=>$data['signer'], 'recipient'=>$data['recipient']])) : __('letters.confirm_sign', ['name'=>$data['signer'], 'amount'=>\App\Support\TransferAmount::display($total)]) }}"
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
  @if($personalStamp || $business->stamp_url)
    <button type="button" id="stamp" hidden aria-pressed="false">{{ __('letters.stamp') }}</button>
  @else
    <a href="{{ route('letters.signature') }}">{{ __('letters.setup_stamp') }}</a>
  @endif
  <button type="button" id="download" hidden>{{ __('letters.pdf') }}</button>
  <button type="button" onclick="window.print()">{{ __('messages.print') }}</button>
  <span role="status" id="state">{{ __('letters.busy') }}</span>
  <div id="warning" role="alert" hidden><span></span> <a href="{{ route('letters.signature') }}">{{ __('letters.signature') }}</a></div>
</nav>
<fieldset id="documents" hidden
  data-up="{{ __('letters.up') }}" data-down="{{ __('letters.down') }}" data-remove="{{ __('letters.remove_file') }}"
  data-pages="{{ __('letters.attach_pages') }}" data-busy="{{ __('letters.preparing') }}" data-combined="{{ __('letters.combined') }}"
  data-reader="{{ asset('js/ticket-reader-v1/pdf.js') }}">
  <button type="button" id="add-files">＋ {{ __('letters.attach') }}</button>
  <input type="file" id="files" multiple accept=".pdf,.jpg,.jpeg,.png,.webp" hidden>
  <output id="file-count"></output>
  <small>{{ __('letters.attach_limits') }}</small>
  <small>{{ __('letters.attach_help') }}</small>
  <div id="file-error" role="alert" hidden>{{ __('letters.attach_error') }}</div>
  <ol></ol>
</fieldset>
<div id="pages" class="sheets"></div>
<div id="attachments" class="sheets"></div>
<article>
  <p class="opening" lang="ar">بسم الله الرحمن الرحيم</p>
  <p><strong>{{ __('letters.date') }}:</strong> <bdi>{{ \Carbon\Carbon::parse($data['date'])->format('d/m/Y') }}</bdi></p>
  @if($general)
    @if(!empty($data['reference']))
      <p>{{ __('letters.reference') }} · <bdi>{{ $data['reference'] }}</bdi></p>
    @endif
    @if(!empty($data['recipient']))
      <p>{{ $data['recipient'] }}</p>
    @endif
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
<script src="{{ asset('js/a4-pdf.js') }}?v=5"></script>
<script src="{{ asset('js/bank-letter.js') }}?v=8"></script>
</body></html>
