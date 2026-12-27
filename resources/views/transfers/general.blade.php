@extends('layout')
@section('title', __('letters.general_letter'))
@section('content')
@php
  $pageTitle = __('letters.menu');
  $locale = old('language', $data['language'] ?? app()->getLocale());
  $initial = $defaults[$locale] ?? $defaults['en'];
@endphp
<style>
  #general-letter { max-width:64rem; margin-inline:auto }
  #general-letter .fields { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit,minmax(min(100%,15rem),1fr)); margin-bottom:1rem }
  #general-letter .form-group { margin-bottom:0; min-width:0 }
  #general-letter textarea { line-height:1.75; resize:vertical; min-height:15rem; padding:1rem; font:inherit; line-height:1.75 }
  #general-letter .full { grid-column:1/-1 }
</style>
<div class="card" id="general-letter">
  <div class="card-header section-banner">
    <h2>@include('partials.menu-icon', ['icon'=>'letters']) {{ __('letters.general_letter') }} {{ $letter->exists ? '#'.$letter->id : '' }}</h2>
    <a class="btn btn-outline btn-sm" href="{{ route('letters.index') }}">{{ __('letters.menu') }}</a>
  </div>
  <form class="card-body" action="{{ $letter->exists ? route('letters.update',$letter) : route('letters.store') }}" method="post">
    @csrf
    <input type="hidden" name="type" value="general">
    @if($letter->exists)
      @method('PUT')
      <input type="hidden" name="revision" value="{{ old('revision',$letter->revision) }}">
    @endif
    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<div role="alert">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
    <div class="fields">
      <div class="form-group">
        <label for="letter-language">{{ __('letters.language') }}</label>
        <select id="letter-language" name="language">
          @foreach(['en'=>'English','ar'=>'العربية'] as $code=>$label)
            <option value="{{ $code }}" @selected($locale === $code)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group"><label for="letter-date">{{ __('letters.date') }}</label>
        <input id="letter-date" type="date" name="date" required value="{{ old('date',$data['date']) }}">
      </div>
      <div class="form-group"><label for="reference">{{ __('letters.reference') }}</label>
        <input id="reference" name="reference" dir="auto" maxlength="80" value="{{ old('reference',$data['reference'] ?? '') }}">
      </div>
    </div>
    <div class="fields">
      @foreach(['recipient'=>'recipient','subject'=>'letter_subject','greeting'=>'salutation'] as $field=>$label)
        <div class="form-group {{ $field==='greeting' ? 'full' : '' }}">
          <label for="{{ $field }}">{{ __('letters.'.$label) }}</label>
          <input id="{{ $field }}" name="{{ $field }}" maxlength="200" dir="auto" value="{{ old($field,$data[$field] ?? '') }}">
        </div>
      @endforeach
      <div class="form-group full">
        <label for="letter-body">{{ __('letters.body') }}</label>
        <textarea name="body" id="letter-body" maxlength="12000" rows="10" dir="{{ $locale==='ar' ? 'rtl' : 'ltr' }}">{{ old('body',$data['body'] ?? '') }}</textarea>
      </div>
    </div>
    <div class="fields">
      @foreach(['closing'=>'ending','signer'=>'signer','role'=>'role'] as $field=>$label)
        <div class="form-group"><label for="{{ $field }}">{{ __('letters.'.$label) }}</label>
          <input id="{{ $field }}" name="{{ $field }}" dir="auto" maxlength="{{ ['closing'=>180,'signer'=>160,'role'=>120][$field] }}"
            value="{{ old($field,array_key_exists($field,$data) ? $data[$field] : $initial[$field]) }}">
        </div>
      @endforeach
    </div>
    <div class="form-actions">
      @if($letter->exists)<a class="btn btn-outline" href="{{ route('letters.copy',$letter) }}">{{ __('letters.copy') }}</a>@endif
      <button name="action" value="save" class="btn btn-outline">{{ __('letters.save') }}</button>
      <button name="action" value="print" class="btn btn-primary">{{ __('letters.preview') }}</button>
    </div>
  </form>
</div>
<script>
(() => {
  const defaults = {{ Illuminate\Support\Js::from($defaults) }};
  const language = document.getElementById('letter-language');
  let previous = language.value;
  language.onchange = () => {
    for (const key of ['closing','signer','role']) {
      const input = document.getElementById(key);
      if (input.value === defaults[previous][key]) input.value = defaults[language.value][key];
    }
    document.getElementById('letter-body').dir = language.value === 'ar' ? 'rtl' : 'ltr';
    previous = language.value;
  };
})();
</script>
@endsection
