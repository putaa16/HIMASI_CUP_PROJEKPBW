@php($user = auth()->user())
@php($showLabels = $showLabels ?? false)

@if($user->hasRole('admin', 'super_admin'))
  @if($showLabels)
    <div class="side-nav-label">Operasional</div>
  @endif
  <a class="{{ request()->routeIs('dashboard.admin') ? 'active' : '' }}" href="{{ route('dashboard.admin') }}">Ringkasan</a>
  <a class="{{ request()->routeIs('pengelola.lomba*') ? 'active' : '' }}" href="{{ route('pengelola.lomba') }}">Kelola lomba</a>
  <a class="{{ request()->routeIs('pengelola.pendaftar*') ? 'active' : '' }}" href="{{ route('pengelola.pendaftar') }}">Pendaftar &amp; berkas</a>
@endif

@if($showLabels && $user->hasRole('bendahara', 'ketua', 'super_admin'))
  <div class="side-nav-label">Keuangan &amp; Rekap</div>
@endif

@if($user->hasRole('bendahara', 'super_admin'))
  <a class="{{ request()->routeIs('dashboard.bendahara*') ? 'active' : '' }}" href="{{ route('dashboard.bendahara') }}">Pembayaran</a>
@endif

@if($user->hasRole('ketua', 'super_admin'))
  <a class="{{ request()->routeIs('dashboard.ketua') ? 'active' : '' }}" href="{{ route('dashboard.ketua') }}">Rekap ketua</a>
@endif

@if($user->hasRole('super_admin'))
  @if($showLabels)
    <div class="side-nav-label">Pengawasan</div>
  @endif
  <a class="{{ request()->routeIs('dashboard.superadmin') ? 'active' : '' }}" href="{{ route('dashboard.superadmin') }}">Pengawasan</a>
  <a class="{{ request()->routeIs('pengelola.kontak*') ? 'active' : '' }}" href="{{ route('pengelola.kontak') }}">Kelola Pengaturan</a>
  <a class="{{ request()->routeIs('pengelola.password-resets*') ? 'active' : '' }}" href="{{ route('pengelola.password-resets') }}">Permohonan reset password</a>
  <a class="{{ request()->routeIs('pengelola.pengguna*') ? 'active' : '' }}" href="{{ route('pengelola.pengguna') }}">Pengguna</a>
  <a class="{{ request()->routeIs('pengelola.logs') ? 'active' : '' }}" href="{{ route('pengelola.logs') }}">Log aktivitas</a>
@endif
