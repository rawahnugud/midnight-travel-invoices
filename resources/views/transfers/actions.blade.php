<div class="letter-controls {{ $top ? 'letter-controls-top' : 'form-actions' }}">
  @if(!$top && $letter->exists)
    <a class="btn btn-outline" href="{{ route('letters.copy', $letter) }}">{{ __('letters.copy') }}</a>
  @endif
  <button type="submit" name="action" value="save" class="btn btn-outline">{{ __('letters.save') }}</button>
  <button type="submit" name="action" value="print" class="btn btn-primary">{{ __('letters.preview') }}</button>
</div>
