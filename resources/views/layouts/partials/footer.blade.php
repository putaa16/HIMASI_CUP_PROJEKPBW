<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-grid">
      <div class="footer-identity">
        <a class="footer-brand" href="{{ route('home') }}">
          <span class="footer-logo">
            <img
              src="{{ asset('images/logo-himasi.jpg') }}"
              alt="Logo HIMASI"
              width="44"
              height="44"
              loading="lazy"
            >
          </span>
          <span class="footer-brand-text">
            <span class="footer-brand-title">
              HIMASI - CUP
            </span>
            <span class="footer-brand-sub">Official Competition Portal</span>
          </span>
        </a>

        <p class="footer-desc">
          Portal resmi pendaftaran perlombaan, verifikasi berkas peserta, dan informasi kegiatan tahunan HIMASI - Cup.
        </p>

        <div class="footer-institution">
          <span class="footer-institution-label">Diselenggarakan oleh</span>
          <strong class="footer-institution-org">Himpunan Mahasiswa Sistem Informasi</strong>
          <span class="footer-institution-faculty">Fakultas Ilmu Komputer, Universitas Subang</span>
        </div>
      </div>

      <nav class="footer-col footer-nav" aria-label="Tautan portal">
        <h2 class="footer-heading">Navigasi</h2>
        <ul class="footer-links">
          <li>
            <a class="{{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}">Home</a>
          </li>
          <li>
            <a class="{{ request()->routeIs('lomba.*') ? 'is-active' : '' }}" href="{{ route('lomba.index') }}">Perlombaan</a>
          </li>
          <li>
            <a class="{{ request()->routeIs('kontak') ? 'is-active' : '' }}" href="{{ route('kontak') }}">Contact Person</a>
          </li>
          @auth
            @php($footerUser = auth()->user())
            <li>
              <a href="{{ route($footerUser->dashboardRoute()) }}">
                {{ $footerUser->hasRole('peserta') ? 'Riwayat pendaftaran' : 'Dashboard' }}
              </a>
            </li>
          @else
            <li>
              <a class="{{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}">Login</a>
            </li>
            <li>
              <a class="{{ request()->routeIs('register') ? 'is-active' : '' }}" href="{{ route('register') }}">Buat akun</a>
            </li>
          @endauth
        </ul>
      </nav>

      <div class="footer-col footer-org">
        <h2 class="footer-heading">Penyelenggara</h2>
        <ul class="footer-org-list" role="list">
          <li>
            <span class="footer-org-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
              </svg>
            </span>
            <span>Himpunan Mahasiswa Sistem Informasi (HIMASI)</span>
          </li>
          <li>
            <span class="footer-org-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                <path d="m9 12 2 2 4-4"/>
              </svg>
            </span>
            <span>Pendaftaran &amp; Pembayaran Daring Resmi</span>
          </li>
        </ul>

        <a class="footer-cta" href="{{ route('kontak') }}">
          <span>Hubungi Panitia</span>
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 12h14"/>
            <path d="m12 5 7 7-7 7"/>
          </svg>
        </a>
      </div>
    </div>

    <div class="footer-bottom">
      <p class="footer-copy">
        &copy; {{ date('Y') }} HIMASI-Cup 
      </p>
    </div>
  </div>
</footer>
