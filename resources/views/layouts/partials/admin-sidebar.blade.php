@php
  $sidebarUser = auth()->user();
  $sidebarRoleLabel = \App\Enums\UserRole::tryFrom((string) $sidebarUser?->role)?->label() ?? 'Pengelola';
@endphp
<aside id="admin-sidebar" class="sidebar" aria-label="Menu samping pengelola">
  <div class="sidebar-role-card">
    <span class="sidebar-role-dot" aria-hidden="true"></span>
    <div class="sidebar-role-meta">
      <small>Peran Aktif</small>
      <strong>{{ $sidebarRoleLabel }}</strong>
    </div>
  </div>

  <nav class="side-nav" aria-label="Navigasi Pengelola">
    @include('layouts.partials.admin-nav-links', ['showLabels' => true])
  </nav>

  <div class="sidebar-footer">
    <a href="{{ route('home') }}" target="_blank" rel="noopener">
      <svg class="side-nav-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
        <polyline points="15 3 21 3 21 9"/>
        <line x1="10" y1="14" x2="21" y2="3"/>
      </svg>
      <span>Portal Publik</span>
    </a>
    <a href="{{ route('password.change') }}">
      <svg class="side-nav-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="7.5" cy="15.5" r="5.5"/>
        <path d="m21 2-9.6 9.6"/>
        <path d="m15.5 7.5 3 3L22 7l-3-3"/>
      </svg>
      <span>Ganti Password</span>
    </a>
  </div>
</aside>
