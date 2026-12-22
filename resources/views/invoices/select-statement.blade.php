@extends('layout')
@section('title', __('messages.combined_statement'))
@section('content')
@php
  $activePage = 'invoices';
  $pageTitle = __('messages.combined_statement');
  $checked = array_fill_keys(array_filter((array) old('ids', $selected), 'is_numeric'), true);
  $office = old('recipient', $recipient);
@endphp
<style>
  .office-fields, .office-tools { display:flex; flex-wrap:wrap; align-items:center; gap:.8rem }
  .office-fields label { flex:1 1 16rem; min-width:0 }
  .office-fields input { margin-top:.35rem; width:100%; box-sizing:border-box }
  .office-tools { padding:1rem 0 }
  .office-tools strong { margin-inline-end:auto }
  #office-form input[type=checkbox] { width:1.1rem; height:1.1rem; flex:none; margin:0; vertical-align:middle }
  .office-list { max-height:52vh; overflow:auto; border:1px solid #e3e7ec; border-radius:.6rem }
  .office-row { display:grid; grid-template-columns:auto 10rem 1fr 8rem 6rem; align-items:center; gap:.7rem; padding:.8rem; border-bottom:1px solid #edf0f4; cursor:pointer; overflow-wrap:anywhere }
  .office-row[hidden] { display:none }
  .office-row:has(:checked) { background:#f9f1f5 }
  .office-row:has(:disabled) { opacity:.55; cursor:default }
  .office-row small { display:block; color:#566477 }
  @media(max-width:800px) {
    .office-row { grid-template-columns:auto 1fr auto }
    .office-row .office-name { grid-column:2 / -1; grid-row:2 }
    .office-row .office-date { grid-column:2 / -1; grid-row:3 }
  }
</style>
<section class="card">
  <div class="card-header section-banner">
    <h2>{{ $pageTitle }}</h2>
    <a class="btn btn-outline btn-sm" href="{{ route('invoices.index') }}">{{ __('messages.invoices') }}</a>
  </div>
  <form id="office-form" class="card-body" action="{{ route('invoices.preview-statement') }}" method="post">
    @csrf
    @if($errors->any())
      <p role="alert" class="alert alert-error">{{ $errors->first() }}</p>
    @endif
    <div class="office-fields">
      <label>{{ __('messages.recipient') }}
        <input name="recipient" dir="auto" maxlength="120" required pattern=".*\S.*" value="{{ is_string($office) ? $office : '' }}">
      </label>
      <label>{{ __('messages.statement_search') }}
        <input type="search" id="office-search" dir="auto" autocomplete="off">
      </label>
    </div>
    <p class="text-muted">{{ __('messages.select_help') }} {{ __('messages.branch_hint') }}</p>
    <div class="office-tools">
      <strong aria-live="polite">{{ __('messages.selected_invoices') }} (<span id="office-count">0</span>)</strong>
      <label><input type="checkbox" id="office-only"> {{ __('messages.show_selected') }}</label>
      <button type="button" class="btn btn-outline btn-sm" id="office-clear">{{ __('messages.clear_selection') }}</button>
      <button type="submit" class="btn btn-primary" id="office-preview" disabled>{{ __('messages.preview_statement') }}</button>
    </div>
    <div class="office-list">
      @foreach($invoices as $inv)
      <label class="office-row">
        <input type="checkbox" name="ids[]" value="{{ $inv->id }}" data-branch="{{ $inv->branch ?? 'default' }}" @checked(isset($checked[$inv->id]))>
        <strong><bdi>{{ $inv->invoice_number }}</bdi></strong>
        <span class="office-name"><bdi>{{ $inv->customer_name }}</bdi><small>{{ $inv->issuerName($business) }}</small></span>
        <small class="office-date"><bdi>{{ $inv->invoice_date->format('Y-m-d') }} · {{ $inv->currency }}</bdi></small>
        <span class="badge badge-{{ $inv->status }}">{{ __('messages.'.$inv->status) }}</span>
      </label>
      @endforeach
      <p id="office-empty" class="empty-state" hidden>{{ __('messages.statement_no_matches') }}</p>
    </div>
  </form>
</section>
<script>
(() => {
  const form = document.getElementById('office-form');
  const search = document.getElementById('office-search');
  const only = document.getElementById('office-only');
  const clear = document.getElementById('office-clear');
  const entries = Array.from(form.querySelectorAll('.office-row'), row => ({
    row, box: row.querySelector('input'), text: row.textContent.toLowerCase()
  }));
  function refresh() {
    const selected = entries.filter(entry => entry.box.checked);
    const branch = selected[0]?.box.dataset.branch;
    const query = search.value.trim().toLowerCase();
    let visible = 0;
    for (const {row, box, text} of entries) {
      box.disabled = !box.checked && (selected.length >= 200 || (!!branch && box.dataset.branch !== branch));
      row.hidden = only.checked ? !box.checked : !text.includes(query);
      if (!row.hidden) visible++;
    }
    document.getElementById('office-empty').hidden = visible > 0;
    document.getElementById('office-count').textContent = selected.length;
    document.getElementById('office-preview').disabled = !selected.length || selected.length > 200;
    clear.disabled = !selected.length;
  }
  clear.onclick = () => {
    entries.forEach(({box}) => { box.checked = false; });
    only.checked = false;
    refresh();
  };
  search.onkeydown = e => { if (e.key === 'Enter') e.preventDefault(); };
  search.oninput = () => { only.checked = false; refresh(); };
  form.addEventListener('change', refresh);
  window.addEventListener('pageshow', refresh);
  refresh();
})();
</script>
@endsection
