<header class="topbar">
  <a class="brand" href="{{ route('home') }}">
    <span class="brandmark"><img src="{{ asset('images/logo-himasi.jpg') }}" alt="Logo HIMASI"></span>
    <span class="brand-text">
      <span class="brand-name">HIMASI - CUP <span class="brand-dot" aria-hidden="true"></span></span>
      <span class="brand-sub">Himpunan Mahasiswa Sistem Informasi</span>
    </span>
  </a>

  <nav class="navlinks">
    <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
    <a class="{{ request()->routeIs('lomba.*') ? 'active' : '' }}" href="{{ route('lomba.index') }}">Perlombaan</a>
    <a class="{{ request()->routeIs('kontak') ? 'active' : '' }}" href="{{ route('kontak') }}">Contact Person</a>

    @auth
      @php($user = auth()->user())
      @php($dashboardLabel = $user->hasRole('peserta') ? 'Riwayat pendaftaran' : 'Dashboard')
      <details class="profile">
        <summary>
          <span class="profile-avatar" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
          <span>{{ $user->name }}</span>
          <span aria-hidden="true" style="font-size:11px;opacity:.7">▾</span>
        </summary>
        <div class="profile-menu">
          <a href="{{ route($user->dashboardRoute()) }}">{{ $dashboardLabel }}</a>
          <a href="{{ route('password.change') }}">Ganti password</a>
          <form
            method="post"
            action="{{ route('logout') }}"
            data-confirm="Apakah Anda yakin ingin keluar dari akun HIMASI-Cup?"
            data-confirm-title="Konfirmasi Keluar"
            data-confirm-label="Ya, Keluar"
            data-confirm-variant="danger"
          >
            @csrf
            <button type="submit">Logout</button>
          </form>
        </div>
      </details>
    @else
      <a class="btn" href="{{ route('login') }}">Login</a>
    @endauth

    <details class="mobile-nav">
      <summary>Menu</summary>
      <div class="mobile-nav-menu">
        <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
        <a class="{{ request()->routeIs('lomba.*') ? 'active' : '' }}" href="{{ route('lomba.index') }}">Perlombaan</a>
        <a class="{{ request()->routeIs('kontak') ? 'active' : '' }}" href="{{ route('kontak') }}">Contact Person</a>
        @auth
          <a href="{{ route($user->dashboardRoute()) }}">{{ $dashboardLabel }}</a>
          <a href="{{ route('password.change') }}">Ganti password</a>
          <form
            method="post"
            action="{{ route('logout') }}"
            data-confirm="Apakah Anda yakin ingin keluar dari akun HIMASI-Cup?"
            data-confirm-title="Konfirmasi Keluar"
            data-confirm-label="Ya, Keluar"
            data-confirm-variant="danger"
          >
            @csrf
            <button type="submit">Logout</button>
          </form>
        @else
          <a href="{{ route('login') }}">Login</a>
          <a href="{{ route('register') }}">Buat akun</a>
        @endauth
      </div>
    </details>
  </nav>
</header>
