@php
  $user = auth()->user();
  $showLabels = $showLabels ?? false;
  $navPendingVerifications = (int) ($navPendingVerifications ?? 0);
  $navPendingResets = (int) ($navPendingResets ?? 0);
@endphp

@if($user->hasRole('admin', 'super_admin'))
  @if($showLabels)
    <div class="side-nav-label">Operasional</div>
  @endif
  <a class="{{ request()->routeIs('dashboard.admin') ? 'active' : '' }}" href="{{ route('dashboard.admin') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <rect x="3" y="3" width="7" height="9" rx="1"/>
      <rect x="14" y="3" width="7" height="5" rx="1"/>
      <rect x="14" y="12" width="7" height="9" rx="1"/>
      <rect x="3" y="16" width="7" height="5" rx="1"/>
    </svg>
    <span class="side-nav-text">Ringkasan</span>
  </a>
  <a class="{{ request()->routeIs('pengelola.lomba*') ? 'active' : '' }}" href="{{ route('pengelola.lomba') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/>
      <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/>
      <path d="M4 22h16"/>
      <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/>
      <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/>
      <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>
    </svg>
    <span class="side-nav-text">Kelola lomba</span>
  </a>
  <a class="{{ request()->routeIs('pengelola.pendaftar*') ? 'active' : '' }}" href="{{ route('pengelola.pendaftar') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M9 11l3 3L22 4"/>
      <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
    </svg>
    <span class="side-nav-text">Pendaftar &amp; berkas</span>
    @if($navPendingVerifications > 0)
      <span class="side-nav-badge" title="{{ $navPendingVerifications }} berkas menunggu verifikasi">{{ $navPendingVerifications }}</span>
    @endif
  </a>
@endif

@if($showLabels && $user->hasRole('bendahara', 'ketua', 'super_admin'))
  <div class="side-nav-label">Keuangan &amp; Rekap</div>
@endif

@if($user->hasRole('bendahara', 'super_admin'))
  <a class="{{ request()->routeIs('dashboard.bendahara*') ? 'active' : '' }}" href="{{ route('dashboard.bendahara') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <rect x="2" y="5" width="20" height="14" rx="2"/>
      <line x1="2" y1="10" x2="22" y2="10"/>
    </svg>
    <span class="side-nav-text">Pembayaran</span>
  </a>
@endif

@if($user->hasRole('ketua', 'super_admin'))
  <a class="{{ request()->routeIs('dashboard.ketua*') ? 'active' : '' }}" href="{{ route('dashboard.ketua') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <line x1="18" y1="20" x2="18" y2="10"/>
      <line x1="12" y1="20" x2="12" y2="4"/>
      <line x1="6" y1="20" x2="6" y2="14"/>
    </svg>
    <span class="side-nav-text">Rekap ketua</span>
  </a>
@endif

@if($user->hasRole('super_admin'))
  @if($showLabels)
    <div class="side-nav-label">Pengawasan</div>
  @endif
  <a class="{{ request()->routeIs('dashboard.superadmin') ? 'active' : '' }}" href="{{ route('dashboard.superadmin') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
    </svg>
    <span class="side-nav-text">Pengawasan</span>
  </a>
  <a class="{{ request()->routeIs('pengelola.kontak*') ? 'active' : '' }}" href="{{ route('pengelola.kontak') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="3"/>
      <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
    </svg>
    <span class="side-nav-text">Kelola Pengaturan</span>
  </a>
  <a class="{{ request()->routeIs('pengelola.password-resets*') ? 'active' : '' }}" href="{{ route('pengelola.password-resets') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
      <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
    </svg>
    <span class="side-nav-text">Permohonan reset password</span>
    @if($navPendingResets > 0)
      <span class="side-nav-badge is-alert" title="{{ $navPendingResets }} permohonan menunggu">{{ $navPendingResets }}</span>
    @endif
  </a>
  <a class="{{ request()->routeIs('pengelola.pengguna*') ? 'active' : '' }}" href="{{ route('pengelola.pengguna') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
      <circle cx="9" cy="7" r="4"/>
      <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
      <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
    </svg>
    <span class="side-nav-text">Pengguna</span>
  </a>
  <a class="{{ request()->routeIs('pengelola.logs') ? 'active' : '' }}" href="{{ route('pengelola.logs') }}">
    <svg class="side-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
      <polyline points="14 2 14 8 20 8"/>
      <line x1="16" y1="13" x2="8" y2="13"/>
      <line x1="16" y1="17" x2="8" y2="17"/>
    </svg>
    <span class="side-nav-text">Log aktivitas</span>
  </a>
@endif
