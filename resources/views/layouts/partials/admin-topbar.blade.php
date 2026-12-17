<header class="topbar">
  <a class="brand" href="{{ route('home') }}">
    <span class="brandmark"><img src="{{ asset('images/logo-himasi.jpg') }}" alt="Logo HIMASI"></span>
    <span class="brand-text">
      <span class="brand-name">HIMASI-CUP <span class="brand-dot" aria-hidden="true"></span></span>
      <span class="brand-sub">Panel Pengelola</span>
    </span>
  </a>

  <div style="display:flex;align-items:center;gap:12px">
    <details class="mobile-admin-nav">
      <summary>Menu</summary>
      <div class="mobile-nav-menu">
        @include('layouts.partials.admin-nav-links', ['showLabels' => false])
        <a href="{{ route('password.change') }}">Ganti password</a>
        <a href="{{ route('home') }}">Lihat situs</a>
        <form method="post" action="{{ route('logout') }}">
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
        <form method="post" action="{{ route('logout') }}">
          @csrf
          <button type="submit">Keluar</button>
        </form>
      </div>
    </details>
  </div>
</header>
