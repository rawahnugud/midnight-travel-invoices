@php
  $paths = [
    'dashboard' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    'invoices' => 'M5 3h14v18l-3-2-4 2-4-2-3 2zM9 8h6M9 12h6M9 16h3',
    'plane' => 'M21 16v-2l-8-5V4a1.5 1.5 0 0 0-3 0v5l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z',
    'checks' => 'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0zM16 16l6 6M6.5 10l2.5 2.5 4.5-5',
    'letters' => 'M3 5h18v14H3zM3 6l9 7 9-7',
    'bank' => 'M2 9l10-6 10 6H2zM5 12v6m5-6v6m4-6v6m5-6v6M2 21h20',
    'reports' => 'M3 3v18h18M8 16v-5m5 5V5m5 11V9',
    'users' => 'M14 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM3 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1M17 4a4 4 0 0 1 0 8m2 3q3 1 3 5',
    'settings' => 'M3 6h4m4 0h10M3 12h10m4 0h4M3 18h4m4 0h10M7 6a2 2 0 1 0 4 0 2 2 0 1 0-4 0M13 12a2 2 0 1 0 4 0 2 2 0 1 0-4 0M7 18a2 2 0 1 0 4 0 2 2 0 1 0-4 0',
    'business' => 'M4 21V3h11v18M15 9h5v12M2 21h20M8 7h3M8 11h3M8 21v-6h3v6',
    'design' => 'M12 3a9 9 0 1 0 0 18c5 0-1-7 4-7h2c6 0 4-11-6-11zM7 11h.4M10 7h.4M15 8h.4',
  ];
@endphp
<svg class="menu-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
  <path d="{{ $paths[$icon] }}"/>
</svg>
