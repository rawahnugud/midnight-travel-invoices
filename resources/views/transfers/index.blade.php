@extends('layout')
@section('title', __('letters.menu'))
@section('content')
@php $pageTitle = __('letters.menu'); @endphp
<style>
  .correspondence .letter-row { display:flex; align-items:center; gap:.65rem; flex-wrap:wrap }
  .correspondence details { padding:1rem 1.25rem; border-bottom:1px solid var(--border) }
  .correspondence summary { color:var(--mt-accent); font-weight:650; cursor:pointer }
  .correspondence details p { margin:.8rem 0; color:var(--text-muted); font-size:.9rem }
  .correspondence details form { padding-block:.55rem; border-top:1px solid var(--border) }
  .correspondence details label { flex:1 1 10rem; overflow-wrap:anywhere }
  .correspondence select,.correspondence input { width:auto; max-width:100%; min-width:0; padding:.6rem .8rem; border:1px solid var(--border); border-radius:8px; background:white; font:inherit }
  .correspondence .lookup { background:var(--mt-off-white); padding:1rem 1.25rem; border-block:1px solid var(--border) }
  .correspondence .lookup input { flex:1 1 18rem }
  .correspondence .info { flex:1 1 18rem; min-width:0 }
  .correspondence .letter-meta { flex-wrap:wrap }
  .correspondence .letter-entry { gap:1rem }
  .correspondence .letter-entry .header-actions { flex-wrap:wrap; gap:.45rem }
  .correspondence .tag { background:#f7eef3; color:var(--mt-accent); padding:.25rem .55rem; border-radius:6px; font-weight:600 }
  .correspondence .tag.general { background:#edf5f5; color:#236061 }
  .correspondence .list-title { padding:1rem 1.25rem 0; display:flex; gap:.6rem; align-items:center; font-weight:650 }
  .correspondence .list-title { flex-wrap:wrap; font-size:.92rem }
  .correspondence .list-title a { padding:.5rem .7rem; border-radius:.6rem; display:flex; align-items:center; gap:.5rem; color:var(--text-muted) }
  .correspondence .list-title a[aria-current] { background:#f7eef3; color:var(--mt-accent) }
  .correspondence .letter-entry form { margin:0 }
  .correspondence .empty-bin { margin-inline-start:auto }
  .correspondence .purge-box { max-width:min(26rem,90vw); padding:1.5rem; border:none; border-radius:14px; color:inherit }
  .correspondence .purge-box::backdrop { background:#1c102566 }
  .correspondence .purge-box p { margin:0 0 1.25rem; line-height:1.6 }
  .correspondence .purge-box .danger { background:#ad2339; color:white }
  .correspondence .trash { color:#ac243a; border-color:#edc8ce }
  .correspondence .list-title span { background:#f2f3f6; border-radius:20px; font-size:.85rem; padding:.2rem .6rem }
  @media(max-width:600px) {
    .correspondence details label { flex-basis:100% }
    .correspondence select { flex:1 }
    .correspondence .lookup input { flex-basis:100% }
    .correspondence .letter-entry .btn { flex:1 1 auto; font-size:.82rem }
  }
</style>
<div class="card correspondence">
  <div class="card-header section-banner">
    <h2>@include('partials.menu-icon', ['icon'=>'letters'])<span>{{ __('letters.menu') }}</span></h2>
    <a class="btn btn-outline btn-sm" href="{{ route('letters.signature') }}">{{ __('letters.signature') }}</a>
  </div>
  @if($actor->isAdmin())
    <details @if(session()->has('access_saved') || $errors->has('access')) open @endif>
      <summary>{{ __('letters.manage') }}</summary>
      <p>{{ __('letters.access_help') }}</p>
      @if(session()->has('access_saved'))
        <div role="status" class="alert alert-success">{{ __('letters.access_saved') }} <bdi>{{ session('access_saved') }}</bdi></div>
      @endif
      @forelse($staff as $member)
        <form class="letter-row" method="post" action="{{ route('letters.access',$member) }}">
          @csrf
          @method('PUT')
          <label for="access-{{ $member->id }}"><bdi>{{ $member->username }}</bdi>
            @if($member->allowsLetters() && !$member->letter_granted_by)
              <small>{{ __('letters.assign_signature') }}</small>
            @endif
          </label>
          <select name="access" id="access-{{ $member->id }}">
            @foreach(['off'=>'off','general'=>'allow_general','bank'=>'allow_bank','both'=>'both'] as $value=>$label)
              <option value="{{ $value }}" @selected($member->letter_access === $value)>{{ __('letters.'.$label) }}</option>
            @endforeach
          </select>
          <button class="btn btn-primary" type="submit">{{ __('letters.apply') }}</button>
        </form>
      @empty
        <p>{{ __('letters.nobody') }}</p>
      @endforelse
    </details>
  @endif
  @if($errors->any())<div role="alert" class="alert alert-error">{{ $errors->first() }}</div>@endif
  <div class="card-body">
    <div class="settings-options">
      @foreach(['create'=>['bank','bank_letter','bank'], 'general'=>['letters','general_letter','general']] as $path=>[$icon,$label,$type])
        @if($actor->allowsLetters($type))
          <a href="{{ route('letters.'.$path) }}">
            @include('partials.menu-icon', ['icon'=>$icon])
            <span><strong>{{ __('letters.'.$label) }}</strong><small>{{ __('letters.'.$label.'_help') }}</small></span>
            <span aria-hidden="true">›</span>
          </a>
        @endif
      @endforeach
    </div>
  </div>
  <form class="lookup letter-row" action="{{ route('letters.index') }}" method="get">
    @if($bin)<input type="hidden" name="bin" value="1">@endif
    <input name="q" type="search" dir="auto" maxlength="150" value="{{ $search }}" placeholder="{{ __('letters.find') }}" aria-label="{{ __('letters.find') }}">
    @if($actor->allowsLetters('general') && $actor->allowsLetters('bank'))
      <select name="kind" aria-label="{{ __('letters.all') }}">
        <option value="">{{ __('letters.all') }}</option>
        <option value="general" @selected($kind==='general')>{{ __('letters.general_letter') }}</option>
        <option value="bank" @selected($kind==='bank')>{{ __('letters.bank_letter') }}</option>
      </select>
    @endif
    <button type="submit" class="btn btn-primary">{{ __('letters.filter') }}</button>
    @if($search !== '' || request()->filled('kind'))<a href="{{ route('letters.index', $bin ? ['bin'=>1] : []) }}">{{ __('letters.clear') }}</a>@endif
  </form>
  @if(session('letter_notice'))
    <div class="alert alert-success" role="status">{{ session('letter_notice') }}</div>
  @endif
  <div class="list-title">
    <a href="{{ route('letters.index',request()->only('q','kind')) }}" @if(!$bin) aria-current="page" @endif>
      {{ __('letters.drafts') }} <span>{{ number_format($bin ? $otherCount : $letters->total()) }}</span>
    </a>
    <a href="{{ route('letters.index',['bin'=>1]+request()->only('q','kind')) }}" @if($bin) aria-current="page" @endif>
      {{ __('letters.bin') }} <span>{{ number_format($bin ? $letters->total() : $otherCount) }}</span>
    </a>
    @if($snapshot && $snapshot['count'] && $snapshot['count'] === $letters->total())
      <button type="button" class="btn btn-outline trash empty-bin" data-purge="{{ route('letters.emptyBin') }}"
        data-prompt="{{ __($actor->isAdmin() ? 'letters.empty_prompt' : 'letters.personal_empty',['count'=>$snapshot['count']]) }}"
        data-snapshot="{{ $snapshot['key'] }}">{{ __('letters.empty_bin') }}</button>
    @endif
  </div>
  <div class="card-body letter-list">
    @forelse($letters as $letter)
      @php $general = ($letter->details['type'] ?? 'bank') === 'general'; @endphp
      <div class="letter-entry">
        <div class="info">
          <strong><bdi>#{{ $letter->id }}</bdi> · <bdi>{{ $letter->details['recipient'] ?? $letter->details['bank'] ?? $letter->details['greeting'] ?? __('letters.new') }}</bdi></strong>
          @if($general)<div dir="auto">{{ $letter->details['subject'] ?? '' }}</div>@endif
          <div class="letter-meta">
            <span class="tag {{ $general ? 'general' : '' }}">{{ __($general ? 'letters.general_letter' : 'letters.bank_letter') }}</span>
            <bdi>{{ $letter->details['date'] }}</bdi>
            <span>{{ strtoupper($letter->details['language']) }}</span>
            @if(isset($authors[$letter->created_by]))<bdi>{{ $authors[$letter->created_by] }}</bdi>@endif
          </div>
          @if($bin)
            <div class="letter-meta">
              {{ __('letters.deleted_at') }} <bdi>{{ $letter->deleted_at->format('Y-m-d H:i') }}</bdi>
              @if(isset($authors[$letter->deleted_by])) · <bdi>{{ $authors[$letter->deleted_by] }}</bdi>@endif
            </div>
          @endif
        </div>
        <div class="header-actions">
          @if(!$bin)
          <a class="btn btn-outline" href="{{ route('letters.edit',$letter) }}">{{ __('letters.edit') }}</a>
          <a class="btn btn-outline" href="{{ route('letters.copy',$letter) }}">{{ __('letters.copy') }}</a>
          <a class="btn btn-primary" href="{{ route('letters.print',$letter) }}">{{ __('letters.open') }}</a>
          @endif
          <form method="post" action="{{ route($bin ? 'letters.restore' : 'letters.destroy', ['letter'=>$letter]+request()->only('q','kind','bin')) }}"
                @if(!$bin) data-prompt="{{ __('letters.delete_confirm',['id'=>$letter->id]) }}" onsubmit="return confirm(this.dataset.prompt)" @endif>
            @csrf
            @if(!$bin)
              @method('DELETE')
            @endif
            <input type="hidden" name="revision" value="{{ $letter->revision }}">
            <button type="submit" class="btn {{ $bin ? 'btn-primary' : 'btn-outline trash' }}">{{ __($bin ? 'letters.restore' : 'letters.delete') }}</button>
          </form>
          @if($bin)
            <button type="button" class="btn btn-outline trash"
              data-purge="{{ route('letters.purge',['letter'=>$letter]+request()->only('q','kind')) }}"
              data-revision="{{ $letter->revision }}" data-prompt="{{ __('letters.purge_prompt',['id'=>$letter->id]) }}">
              {{ __('letters.purge') }}
            </button>
          @endif
        </div>
      </div>
    @empty
      <p class="empty-state">{{ __($search !== '' || request()->filled('kind') ? 'letters.no_results' : ($bin ? 'letters.bin_empty' : 'letters.no_drafts')) }}</p>
    @endforelse
    {{ $letters->links('pagination.default') }}
  </div>
  @if($bin)
    <dialog class="purge-box" id="letter-purge" aria-labelledby="purge-message">
      <form method="post">
        @csrf
        @method('DELETE')
        <input type="hidden" name="revision">
        <input type="hidden" name="snapshot">
        <p id="purge-message"></p>
        <div class="letter-row">
          <button type="button" class="btn btn-outline" autofocus>{{ __('letters.purge_cancel') }}</button>
          <button type="submit" class="btn danger" name="confirm" value="yes">{{ __('letters.purge') }}</button>
        </div>
      </form>
    </dialog>
    <script>
      (() => {
        const dialog = document.getElementById('letter-purge');
        const form = dialog.querySelector('form');
        dialog.querySelector('button[type="button"]').onclick = () => dialog.close();
        document.querySelectorAll('.correspondence [data-purge]').forEach(button => {
          button.onclick = () => {
            form.action = button.dataset.purge;
            form.elements.revision.value = button.dataset.revision || '';
            form.elements.snapshot.value = button.dataset.snapshot || '';
            dialog.querySelector('p').textContent = button.dataset.prompt;
            dialog.showModal();
          };
        });
      })();
    </script>
  @endif
</div>
@endsection
