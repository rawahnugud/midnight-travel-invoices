@extends('layout')
@section('title', __('letters.signature'))
@section('content')
<section class="card" style="max-width:52rem;margin-inline:auto">
  <div class="card-header section-banner">
    <h2>{{ __('letters.signature') }}</h2>
    <a class="btn btn-outline btn-sm" href="{{ route('letters.index') }}">{{ __('letters.back') }}</a>
  </div>
  <div class="card-body">
    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    <p>{{ __('letters.signature_help') }}</p>
    @if($user->isAdmin())<p>{{ __('letters.admin_marks') }}</p>@endif
    @foreach(['signature','stamp'] as $kind)
      <section style="border-top:1px solid var(--border);padding-top:1rem;margin-top:1rem">
        <h3>{{ __('letters.my_'.$kind) }}</h3>
        <p>{{ __($saved[$kind] ? 'letters.personal_mark' : 'letters.default_mark') }}</p>
        <form method="post" action="{{ route('letters.signature.update') }}" enctype="multipart/form-data">
          @csrf
          <input type="hidden" name="kind" value="{{ $kind }}">
          <div class="form-group">
            <label for="{{ $kind }}">{{ __('letters.upload') }}</label>
            <input type="file" name="{{ $kind }}" id="{{ $kind }}" required accept="image/png,image/jpeg,image/webp">
            @error($kind)<p role="alert">{{ $message }}</p>@enderror
            <img hidden alt="{{ __('letters.my_'.$kind) }}" style="max-width:100%;max-height:100px;background:white">
          </div>
          <button class="btn btn-primary">{{ __('letters.save_'.$kind) }}</button>
        </form>
        @if($saved[$kind])
          <form style="margin-top:1rem" method="post" action="{{ route('letters.signature.remove') }}" onsubmit="return confirm(this.dataset.prompt)" data-prompt="{{ __('letters.remove_prompt') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="kind" value="{{ $kind }}">
            <button class="btn btn-outline">{{ __('letters.remove_'.$kind) }}</button>
          </form>
        @endif
      </section>
    @endforeach
  </div>
</section>
<script>
document.querySelectorAll('#signature, #stamp').forEach(input => {
  input.onchange = () => {
    const image = input.parentElement.querySelector('img');
    if (image.src) URL.revokeObjectURL(image.src);
    image.hidden = !input.files.length;
    if (!image.hidden) image.src = URL.createObjectURL(input.files[0]);
  };
});
</script>
@endsection
