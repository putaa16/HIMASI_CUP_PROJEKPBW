@php
  $authUser = auth()->user();
  $roleEnum = \App\Enums\UserRole::tryFrom((string) $authUser?->role);
  $roleLabel = $roleEnum?->label() ?? 'Pengelola';
@endphp
<header class="topbar topbar-admin">
  <div class="topbar-left">
    <button
      id="sidebar-toggle-btn"
      type="button"
      class="sidebar-toggle-btn"
      data-sidebar-toggle="1"
      aria-controls="admin-sidebar"
      aria-expanded="true"
      aria-label="Sembunyikan menu"
      title="Sembunyikan / tampilkan menu sidebar"
    >
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="3" y="3" width="18" height="18" rx="2"/>
        <line x1="9" y1="3" x2="9" y2="21"/>
      </svg>
      <span class="sidebar-toggle-label">Menu</span>
    </button>

    <a class="brand" href="{{ route($authUser->dashboardRoute()) }}">
      <span class="brandmark"><img src="{{ asset('images/logo-himasi.jpg') }}" alt="Logo HIMASI"></span>
      <span class="brand-text">
        <span class="brand-name">HIMASI-CUP <span class="brand-dot" aria-hidden="true"></span></span>
        <span class="brand-sub">Panel Pengelola</span>
      </span>
    </a>

    <span class="topbar-divider" aria-hidden="true"></span>
    <span class="topbar-page-crumb">@yield('title', 'Dashboard')</span>
  </div>

  <div class="topbar-right">
    <span class="role-chip role-chip--{{ $authUser->role }}">{{ $roleLabel }}</span>

    <details class="mobile-admin-nav">
      <summary>Menu</summary>
      <div class="mobile-nav-menu">
        @include('layouts.partials.admin-nav-links', ['showLabels' => false])
        <a href="{{ route('password.change') }}">Ganti password</a>
        <a href="{{ route('home') }}">Lihat situs</a>
        <form
          method="post"
          action="{{ route('logout') }}"
          data-confirm="Apakah Anda yakin ingin keluar dari panel pengelola?"
          data-confirm-title="Konfirmasi Keluar"
          data-confirm-label="Ya, Keluar"
          data-confirm-variant="danger"
        >
          @csrf
          <button type="submit">Keluar</button>
        </form>
      </div>
    </details>

    <details class="profile">
      <summary>
        <span class="profile-avatar" aria-hidden="true">{{ strtoupper(substr($authUser->name, 0, 1)) }}</span>
        <span class="profile-name">{{ $authUser->name }}</span>
        <span aria-hidden="true" style="font-size:11px;opacity:.7">▾</span>
      </summary>
      <div class="profile-menu">
        <div class="profile-menu-head">
          <strong>{{ $authUser->name }}</strong>
          <small>{{ '@'.$authUser->username }}</small>
        </div>
        <a href="{{ route('password.change') }}">Ganti password</a>
        <a href="{{ route('home') }}">Lihat situs</a>
        <form
          method="post"
          action="{{ route('logout') }}"
          data-confirm="Apakah Anda yakin ingin keluar dari panel pengelola?"
          data-confirm-title="Konfirmasi Keluar"
          data-confirm-label="Ya, Keluar"
          data-confirm-variant="danger"
        >
          @csrf
          <button type="submit">Keluar</button>
        </form>
      </div>
    </details>
  </div>
</header>
