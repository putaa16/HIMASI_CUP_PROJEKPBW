<div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true">
  @if(session('ok'))
    <div class="toast toast-success" role="status" data-toast="1" data-duration="3000">
      <div class="toast-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
      </div>
      <div class="toast-body">
        <strong class="toast-title">Berhasil</strong>
        <p class="toast-message">{{ session('ok') }}</p>
      </div>
      <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">&times;</button>
      <span class="toast-progress" aria-hidden="true"></span>
    </div>
  @endif

  @if(session('error'))
    <div class="toast toast-error" role="alert" data-toast="1" data-duration="3000">
      <div class="toast-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"/>
          <line x1="12" y1="8" x2="12" y2="12"/>
          <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
      </div>
      <div class="toast-body">
        <strong class="toast-title">Perhatian</strong>
        <p class="toast-message">{{ session('error') }}</p>
      </div>
      <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">&times;</button>
      <span class="toast-progress" aria-hidden="true"></span>
    </div>
  @endif
</div>
