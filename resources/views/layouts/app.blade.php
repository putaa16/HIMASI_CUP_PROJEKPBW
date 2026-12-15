<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#2b56b5">
  <title>@yield('title','HIMASI-Cup') | HIMASI-Cup</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  @yield('head')
</head>
<body>
  @hasSection('admin')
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
          @if(in_array(auth()->user()->role,['admin','super_admin']))
            <a class="{{ request()->routeIs('dashboard.admin') ? 'active' : '' }}" href="{{ route('dashboard.admin') }}">Ringkasan</a>
            <a class="{{ request()->routeIs('pengelola.lomba*') ? 'active' : '' }}" href="{{ route('pengelola.lomba') }}">Kelola lomba</a>
            <a class="{{ request()->routeIs('pengelola.pendaftar*') ? 'active' : '' }}" href="{{ route('pengelola.pendaftar') }}">Pendaftar &amp; berkas</a>
          @endif
          @if(in_array(auth()->user()->role,['bendahara','super_admin']))
            <a class="{{ request()->routeIs('dashboard.bendahara*') ? 'active' : '' }}" href="{{ route('dashboard.bendahara') }}">Pembayaran</a>
          @endif
          @if(in_array(auth()->user()->role,['ketua','super_admin']))
            <a class="{{ request()->routeIs('dashboard.ketua') ? 'active' : '' }}" href="{{ route('dashboard.ketua') }}">Rekap ketua</a>
          @endif
          @if(auth()->user()->role==='super_admin')
            <a class="{{ request()->routeIs('dashboard.superadmin') ? 'active' : '' }}" href="{{ route('dashboard.superadmin') }}">Pengawasan</a>
            <a class="{{ request()->routeIs('pengelola.password-resets*') ? 'active' : '' }}" href="{{ route('pengelola.password-resets') }}">Permohonan reset password</a>
            <a class="{{ request()->routeIs('pengelola.pengguna*') ? 'active' : '' }}" href="{{ route('pengelola.pengguna') }}">Pengguna</a>
            <a class="{{ request()->routeIs('pengelola.logs') ? 'active' : '' }}" href="{{ route('pengelola.logs') }}">Log aktivitas</a>
          @endif
          <a href="{{ route('password.change') }}">Ganti password</a>
          <a href="{{ route('home') }}">Lihat situs</a>
          <form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>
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
          <form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>
        </div>
      </details>
    </div>
  </header>
  <div class="admin-layout">
    <aside class="sidebar">
      <nav class="side-nav" aria-label="Navigasi Pengelola">
        @if(in_array(auth()->user()->role,['admin','super_admin']))
          <div class="side-nav-label">Operasional</div>
          <a class="{{ request()->routeIs('dashboard.admin') ? 'active' : '' }}" href="{{ route('dashboard.admin') }}">Ringkasan</a>
          <a class="{{ request()->routeIs('pengelola.lomba*') ? 'active' : '' }}" href="{{ route('pengelola.lomba') }}">Kelola lomba</a>
          <a class="{{ request()->routeIs('pengelola.pendaftar*') ? 'active' : '' }}" href="{{ route('pengelola.pendaftar') }}">Pendaftar &amp; berkas</a>
        @endif
        @if(in_array(auth()->user()->role,['bendahara','ketua','super_admin']))
          <div class="side-nav-label">Keuangan &amp; Rekap</div>
        @endif
        @if(in_array(auth()->user()->role,['bendahara','super_admin']))
          <a class="{{ request()->routeIs('dashboard.bendahara*') ? 'active' : '' }}" href="{{ route('dashboard.bendahara') }}">Pembayaran</a>
        @endif
        @if(in_array(auth()->user()->role,['ketua','super_admin']))
          <a class="{{ request()->routeIs('dashboard.ketua') ? 'active' : '' }}" href="{{ route('dashboard.ketua') }}">Rekap ketua</a>
        @endif
        @if(auth()->user()->role==='super_admin')
          <div class="side-nav-label">Pengawasan</div>
          <a class="{{ request()->routeIs('dashboard.superadmin') ? 'active' : '' }}" href="{{ route('dashboard.superadmin') }}">Pengawasan</a>
          <a class="{{ request()->routeIs('pengelola.password-resets*') ? 'active' : '' }}" href="{{ route('pengelola.password-resets') }}">Permohonan reset password</a>
          <a class="{{ request()->routeIs('pengelola.pengguna*') ? 'active' : '' }}" href="{{ route('pengelola.pengguna') }}">Pengguna</a>
          <a class="{{ request()->routeIs('pengelola.logs') ? 'active' : '' }}" href="{{ route('pengelola.logs') }}">Log aktivitas</a>
        @endif
      </nav>
    </aside>
    <main class="admin-main">@yield('isi')</main>
  </div>
  @else
  <header class="topbar">
    <a class="brand" href="{{ route('home') }}">
      <span class="brandmark"><img src="{{ asset('images/logo-himasi.jpg') }}" alt="Logo HIMASI"></span>
      <span class="brand-text">
        <span class="brand-name">HIMASI-CUP <span class="brand-dot" aria-hidden="true"></span></span>
        <span class="brand-sub">Himpunan Mahasiswa Sistem Informasi</span>
      </span>
    </a>
    <nav class="navlinks">
      <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
      <a class="{{ request()->routeIs('lomba.*') ? 'active' : '' }}" href="{{ route('lomba.index') }}">Perlombaan</a>
      <a class="{{ request()->routeIs('kontak') ? 'active' : '' }}" href="{{ route('kontak') }}">Contact Person</a>
      @auth
        <details class="profile">
          <summary>
            <span class="profile-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <span>{{ auth()->user()->name }}</span>
            <span aria-hidden="true" style="font-size:11px;opacity:.7">▾</span>
          </summary>
          <div class="profile-menu">
            @if(auth()->user()->role==='peserta')<a href="{{ route('riwayat') }}">Riwayat pendaftaran</a>
            @elseif(auth()->user()->role==='admin')<a href="{{ route('dashboard.admin') }}">Dashboard</a>
            @elseif(auth()->user()->role==='bendahara')<a href="{{ route('dashboard.bendahara') }}">Dashboard</a>
            @elseif(auth()->user()->role==='ketua')<a href="{{ route('dashboard.ketua') }}">Dashboard</a>
            @else<a href="{{ route('dashboard.superadmin') }}">Dashboard</a>@endif
            <a href="{{ route('password.change') }}">Ganti password</a>
            <form method="post" action="{{ route('logout') }}" onsubmit="return confirm('Keluar dari akun?')">@csrf<button>Logout</button></form>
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
            @if(auth()->user()->role==='peserta')<a href="{{ route('riwayat') }}">Riwayat pendaftaran</a>
            @elseif(auth()->user()->role==='admin')<a href="{{ route('dashboard.admin') }}">Dashboard</a>
            @elseif(auth()->user()->role==='bendahara')<a href="{{ route('dashboard.bendahara') }}">Dashboard</a>
            @elseif(auth()->user()->role==='ketua')<a href="{{ route('dashboard.ketua') }}">Dashboard</a>
            @else<a href="{{ route('dashboard.superadmin') }}">Dashboard</a>@endif
            <a href="{{ route('password.change') }}">Ganti password</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button>Logout</button></form>
          @else
            <a href="{{ route('login') }}">Login</a>
            <a href="{{ route('register') }}">Buat akun</a>
          @endauth
        </div>
      </details>
    </nav>
  </header>
  <main class="shell">@yield('isi')</main>
  <footer>
    <div class="footer-inner">
      <div class="footer-brand">
        <img src="{{ asset('images/logo-himasi.jpg') }}" alt="Logo HIMASI">
        <div>
          <strong>HIMASI-CUP</strong>
          <div class="footer-meta">Himpunan Mahasiswa Sistem Informasi</div>
        </div>
      </div>
      <span class="footer-meta">Ajang kompetisi resmi HIMASI • {{ date('Y') }}</span>
    </div>
  </footer>
  @endif
  @yield('scripts')
</body>
</html>
