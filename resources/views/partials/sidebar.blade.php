<aside class="sidebar" id="sidebar" role="navigation">
  <a class="sidebar-brand" href="{{ route('dashboard') }}" aria-label="{{ __('messages.nav_dashboard') }}">
    @if(optional($business)->logo_url)
    <img src="{{ $business->logo_url }}" alt="" class="sidebar-logo-img">
    @else
    <span class="sidebar-logo">MT</span>
    @endif
    <div>
      <span class="sidebar-title" dir="auto">{{ optional($business)->company_name ?? __('messages.app_name') }}</span>
      <span class="sidebar-subtitle">{{ __('messages.invoice_system') }}</span>
    </div>
  </a>
  <nav class="sidebar-nav">
    <a href="{{ route('dashboard') }}" class="sidebar-link {{ ($activePage ?? '') === 'dashboard' ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'dashboard'])<span>{{ __('messages.nav_dashboard') }}</span></a>
    <a href="{{ route('invoices.index') }}" class="sidebar-link {{ ($activePage ?? '') === 'invoices' ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'invoices'])<span>{{ __('messages.nav_invoices') }}</span></a>
    @if($user?->isAdmin() || $user?->isStaff())
    <a href="{{ route('itineraries.index') }}" class="sidebar-link {{ request()->routeIs('itineraries.*') ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'plane'])<span>{{ app()->getLocale() === 'ar' ? 'برامج السفر' : 'Itineraries' }}</span></a>
    <a href="{{ route('departures.index') }}" class="sidebar-link {{ request()->routeIs('departures.*') ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'reports'])<span>{{ app()->getLocale() === 'ar' ? 'المغادرات' : 'Departures' }}</span></a>
    <a href="{{ route('invoices.checks') }}" class="sidebar-link {{ request()->routeIs('invoices.checks') ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'checks'])<span>{{ __('checks.title') }}</span></a>
    @endif
    @if($user?->allowsLetters())
    <a href="{{ route('letters.index') }}" class="sidebar-link {{ request()->routeIs('letters.*') ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'letters'])<span>{{ __('letters.menu') }}</span></a>
    @endif
    @if($user?->isAdmin())
    <a href="{{ route('reports.team') }}" class="sidebar-link {{ request()->routeIs('reports.team') ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'reports'])<span>{{ __('reports.title') }}</span></a>
    <a href="{{ route('users.index') }}" class="sidebar-link {{ ($activePage ?? '') === 'users' ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'users'])<span>{{ __('messages.nav_users') }}</span></a>
    <a href="{{ route('settings') }}" class="sidebar-link {{ ($activePage ?? '') === 'settings' ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'settings'])<span>{{ __('messages.nav_settings') }}</span></a>
    @endif
  </nav>
  @if($user)
  @php
    $parts = preg_split('/[\s._-]+/u', trim($user->username), -1, PREG_SPLIT_NO_EMPTY);
    $initials = count($parts) > 1
      ? mb_substr($parts[0], 0, 1).mb_substr(end($parts), 0, 1)
      : mb_substr($parts[0] ?? $user->username, 0, 2);
  @endphp
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <span class="sidebar-avatar" aria-hidden="true" dir="auto">{{ mb_strtoupper($initials) }}</span>
      <div class="sidebar-identity">
        <bdi title="{{ $user->username }}">{{ $user->username }}</bdi>
        <span class="sidebar-role">{{ $user->isAdmin() ? __('messages.administrator') : __("messages.{$user->role}") }}</span>
      </div>
    </div>
    <form action="{{ route('logout') }}" method="post">
      @csrf
      <button type="submit" class="btn sidebar-logout">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5M10 12h11m-5-5 5 5-5 5"/>
        </svg>
        {{ __('messages.logout') }}
      </button>
    </form>
  </div>
  @endif
</aside>
