<header class="topbar">
  <div class="topbar-left">
    <button
      id="sidebar-toggle-btn"
      type="button"
      class="sidebar-toggle-btn"
      data-sidebar-toggle="1"
      aria-controls="admin-sidebar"
      aria-expanded="true"
      title="Sembunyikan / tampilkan menu sidebar"
    >
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="3" y="3" width="18" height="18" rx="2"/>
        <line x1="9" y1="3" x2="9" y2="21"/>
      </svg>
      <span class="sidebar-toggle-label">Sembunyikan menu</span>
    </button>

    <a class="brand" href="{{ route('home') }}">
      <span class="brandmark"><img src="{{ asset('images/logo-himasi.jpg') }}" alt="Logo HIMASI"></span>
      <span class="brand-text">
        <span class="brand-name">HIMASI-CUP <span class="brand-dot" aria-hidden="true"></span></span>
        <span class="brand-sub">Panel Pengelola</span>
      </span>
    </a>
  </div>

  <div style="display:flex;align-items:center;gap:12px">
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
        <span class="profile-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
        <span>{{ auth()->user()->name }}</span>
        <span aria-hidden="true" style="font-size:11px;opacity:.7">▾</span>
      </summary>
      <div class="profile-menu">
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
