<aside class="sidebar" id="sidebar" role="navigation">
  <div class="sidebar-brand">
    @if(optional($business)->logo_url)
    <img src="{{ $business->logo_url }}" alt="{{ optional($business)->company_name }}" class="sidebar-logo-img" style="max-height:40px; max-width:120px; object-fit:contain;" loading="lazy">
    @else
    <span class="sidebar-logo">MT</span>
    @endif
    <div>
      <span class="sidebar-title">{{ optional($business)->company_name ?? __('messages.app_name') }}</span>
      <span class="sidebar-subtitle">{{ __('messages.invoice_system') }}</span>
    </div>
  </div>
  <nav class="sidebar-nav">
    <a href="{{ route('dashboard') }}" class="sidebar-link {{ ($activePage ?? '') === 'dashboard' ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'dashboard'])<span>{{ __('messages.nav_dashboard') }}</span></a>
    <a href="{{ route('invoices.index') }}" class="sidebar-link {{ ($activePage ?? '') === 'invoices' ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'invoices'])<span>{{ __('messages.nav_invoices') }}</span></a>
    @if($user?->isAdmin() || $user?->isStaff())
    <a href="{{ route('invoices.checks') }}" class="sidebar-link {{ request()->routeIs('invoices.checks') ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'checks'])<span>{{ __('checks.title') }}</span></a>
    @endif
    @if($user?->isAdmin())
    <a href="{{ route('letters.index') }}" class="sidebar-link {{ request()->routeIs('letters.*') ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'bank'])<span>{{ __('letters.menu') }}</span></a>
    <a href="{{ route('reports.team') }}" class="sidebar-link {{ request()->routeIs('reports.team') ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'reports'])<span>{{ __('reports.title') }}</span></a>
    <a href="{{ route('users.index') }}" class="sidebar-link {{ ($activePage ?? '') === 'users' ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'users'])<span>{{ __('messages.nav_users') }}</span></a>
    <a href="{{ route('settings') }}" class="sidebar-link {{ ($activePage ?? '') === 'settings' ? 'active' : '' }}">@include('partials.menu-icon', ['icon' => 'settings'])<span>{{ __('messages.nav_settings') }}</span></a>
    @endif
  </nav>
  <div class="sidebar-footer">
    <span class="sidebar-user">{{ $user?->username ?? '' }} <small>({{ $user?->role ? __("messages.{$user->role}") : '' }})</small></span>
    <form action="{{ route('logout') }}" method="post" style="display:inline;">
      @csrf
      <button type="submit" class="btn btn-text">{{ __('messages.logout') }}</button>
    </form>
  </div>
</aside>
