@extends('layout')
@section('title', __('letters.signature'))
@section('content')
@php $activePage = 'settings'; $pageTitle = __('letters.signature'); @endphp
<section class="card" style="max-width:48rem;margin-inline:auto">
  <div class="card-header section-banner">
    <h2>{{ $pageTitle }}</h2>
    <a class="btn btn-outline btn-sm" href="{{ route('letters.index') }}">{{ __('letters.menu') }}</a>
  </div>
  <div class="card-body">
    @if(session('success'))
      <p role="status">{{ session('success') }}</p>
    @endif
    <p>{{ __('letters.signature_help') }}</p>
    <p><strong>{{ __($saved ? 'letters.on_file' : 'letters.empty') }}</strong></p>
    <form method="post" action="{{ route('letters.signature.update') }}" enctype="multipart/form-data">
      @csrf
      <div class="form-group">
        <label for="signature">{{ __('letters.upload') }}</label>
        <input type="file" name="signature" id="signature" required accept="image/png,image/jpeg,image/webp">
        @error('signature')<p role="alert">{{ $message }}</p>@enderror
        <img id="sample" hidden alt="{{ __('letters.signature') }}" style="max-width:100%;max-height:100px;background:white">
      </div>
      <button class="btn btn-primary">{{ __('letters.save_signature') }}</button>
    </form>
    @if($saved)
      <form style="margin-top:1rem" method="post" action="{{ route('letters.signature.remove') }}" onsubmit="return confirm(this.dataset.prompt)" data-prompt="{{ __('letters.remove_prompt') }}">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline">{{ __('letters.remove_signature') }}</button>
      </form>
    @endif
  </div>
</section>
<script>
document.getElementById('signature').onchange = function () {
  const image = document.getElementById('sample');
  if (image.src) URL.revokeObjectURL(image.src);
  image.hidden = !this.files.length;
  if (!image.hidden) image.src = URL.createObjectURL(this.files[0]);
};
</script>
@endsection
