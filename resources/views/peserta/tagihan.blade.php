@extends('layouts.app')
@section('title','Tagihan')
@section('head')
  @if(!$registration->paidPayment && config('himasi.midtrans_client_key'))
    <script type="text/javascript"
      src="{{ config('himasi.midtrans_snap_js_url') }}"
      data-client-key="{{ config('himasi.midtrans_client_key') }}"></script>
  @endif
@endsection
@section('isi')
@php($pay = $registration->paidPayment ?: $registration->payment)
@php($status = $pay->status ?? 'menunggu')
<div class="content">
  <div class="bill panel">
    <x-alert />
    <div id="snap-feedback" class="notice" style="display:none"></div>

    <div class="bill-head">
      <div>
        <p style="margin:0;color:var(--muted)">Nomor tagihan</p>
        <strong id="order-id-label">{{ $pay->order_id ?? '-' }}</strong>
        @if($registration->registration_code)
          <br><small style="color:var(--muted)">Kode pendaftaran: {{ $registration->registration_code }}</small>
        @endif
      </div>
      <x-status-badge :status="$status" />
    </div>

    <h1 style="font:800 42px 'Barlow Condensed';margin:24px 0 8px">Ringkasan pendaftaran</h1>
    <table>
      <tbody>
        <tr><th>Lomba</th><td>{{ $registration->competition->name }}</td></tr>
        <tr><th>Peserta / tim</th><td>{{ $registration->team_name ?: $registration->members->pluck('name')->join(', ') }}</td></tr>
        <tr>
          <th>Status berkas</th>
          <td>
            <x-status-badge :status="$registration->file_status" />
            @if($registration->file_status === 'ditolak' && $registration->note)
              <div class="error-text" style="margin-top:6px">Catatan panitia: {{ $registration->note }}</div>
            @endif
          </td>
        </tr>
        <tr>
          <th>Berkas terunggah</th>
          <td>
            <ul style="margin:0;padding-left:18px">
              @foreach($registration->members as $member)
                <li>
                  {{ $member->name }} —
                  <a href="{{ route('peserta.berkas', [$registration, $member->id]) }}?preview=1" target="_blank" rel="noopener">Lihat KTM</a>
                  /
                  <a href="{{ route('peserta.berkas', [$registration, $member->id]) }}">Unduh</a>
                </li>
              @endforeach
              @if($registration->competition->needs_artwork && $registration->artwork_path)
                <li>
                  Karya desain —
                  <a href="{{ route('peserta.berkas', [$registration, 'artwork']) }}?preview=1" target="_blank" rel="noopener">Lihat karya</a>
                  /
                  <a href="{{ route('peserta.berkas', [$registration, 'artwork']) }}">Unduh</a>
                </li>
              @endif
            </ul>
          </td>
        </tr>
      </tbody>
    </table>

    @if($registration->file_status === 'ditolak')
      <section id="unggah-ulang" style="margin-top:22px;padding:18px;border:1px solid #753b3c;border-radius:var(--radius-md);background:#1b1215">
        <h2 style="margin:0 0 8px;font:700 26px 'Barlow Condensed',sans-serif;color:var(--danger)">Perbaikan &amp; Unggah Ulang Berkas</h2>
        @if($registration->note)
          <p style="margin:0 0 14px;color:var(--ink)"><strong>Alasan penolakan:</strong> {{ $registration->note }}</p>
        @endif
        <p style="margin:0 0 14px;color:var(--muted)">Unggah hanya berkas yang perlu diperbaiki (JPG, PNG, atau PDF). KTM maks. 2 MB{{ $registration->competition->needs_artwork ? ', karya desain maks. 10 MB' : '' }}.</p>
        <form method="post" action="{{ route('peserta.reupload', $registration) }}" enctype="multipart/form-data" class="form-grid">
          @csrf
          @foreach($registration->members as $member)
            <div class="field full">
              <label for="ktm-{{ $member->id }}">KTM baru — {{ $member->name }} <small style="color:var(--muted);font-weight:400">(opsional jika tidak diganti)</small></label>
              <input id="ktm-{{ $member->id }}" type="file" name="ktm[{{ $member->id }}]" accept=".jpg,.jpeg,.png,.pdf">
              @error("ktm.{$member->id}")<p class="error-text">{{ $message }}</p>@enderror
            </div>
          @endforeach
          @if($registration->competition->needs_artwork)
            <div class="field full">
              <label for="karya-reupload">Karya desain baru <small style="color:var(--muted);font-weight:400">(opsional jika tidak diganti)</small></label>
              <input id="karya-reupload" type="file" name="karya" accept=".jpg,.jpeg,.png,.pdf">
              @error('karya')<p class="error-text">{{ $message }}</p>@enderror
            </div>
          @endif
          <div class="field full">
            <button type="submit" class="btn">Kirim Ulang Berkas</button>
          </div>
        </form>
      </section>
    @endif

    <div class="bill-total">
      <span>Total yang harus dibayar</span>
      <strong>Rp{{ number_format($registration->competition->fee,0,',','.') }}</strong>
    </div>

    @if($registration->paidPayment)
      <div class="notice success"><strong>Pembayaran lunas.</strong> Pendaftaran Anda tercatat dan akan diverifikasi panitia.</div>
      @if($waUrl = $registration->competition->whatsappGroupUrl())
        <a class="btn" href="{{ $waUrl }}" target="_blank" rel="noopener">Bergabung ke Grup WhatsApp</a>
      @endif
    @elseif(in_array($status, ['gagal', 'kedaluwarsa'], true))
      <div class="notice error">
        Pembayaran {{ $status === 'kedaluwarsa' ? 'telah kedaluwarsa' : 'gagal atau dibatalkan' }}. Klik <strong>Bayar Ulang</strong> untuk membuat tagihan baru.
      </div>
      <form id="pay-form" data-async="1" method="post" action="{{ route('peserta.bayar',$registration) }}">
        @csrf
        <button id="btn-pay" class="btn" type="submit" style="width:100%">Bayar Ulang</button>
      </form>
    @else
      <div style="display:flex;flex-direction:column;gap:10px">
        <form id="pay-form" data-async="1" method="post" action="{{ route('peserta.bayar',$registration) }}">
          @csrf
          <button id="btn-pay" class="btn" type="submit" style="width:100%">Bayar Sekarang</button>
        </form>

        <button id="btn-check-status" class="btn-outline" type="button" style="width:100%">Cek Status Pembayaran</button>
      </div>
      <p id="payment-status" style="text-align:center;color:var(--muted);margin-top:12px">Menunggu konfirmasi pembayaran...</p>
    @endif
  </div>
</div>

@if(!$registration->paidPayment)
<div id="snap-modal" class="snap-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="snap-modal-title">
  <div class="snap-modal-dialog">
    <div class="snap-modal-header">
      <div>
        <strong id="snap-modal-title">Pembayaran HIMASI-Cup</strong>
        <small id="snap-modal-order">{{ $pay->order_id ?? '' }}</small>
      </div>
      <button id="snap-modal-close" class="snap-modal-close" type="button" aria-label="Tutup jendela pembayaran">&times;</button>
    </div>
    <div class="snap-modal-body">
      <div id="snap-container"></div>
    </div>
  </div>
</div>
@endif
@endsection
@section('scripts')
@if(!$registration->paidPayment)
<script>
(() => {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const feedback = document.getElementById('snap-feedback');
  const statusEl = document.getElementById('payment-status');
  const orderIdEl = document.getElementById('order-id-label');
  const payForm = document.getElementById('pay-form');
  const payBtn = document.getElementById('btn-pay');
  const checkBtn = document.getElementById('btn-check-status');
  const snapModal = document.getElementById('snap-modal');
  const snapModalOrder = document.getElementById('snap-modal-order');
  const snapModalClose = document.getElementById('snap-modal-close');
  const snapContainer = document.getElementById('snap-container');
  const statusUrl = '{{ route('peserta.status', $registration) }}';
  const payUrl = '{{ route('peserta.bayar', $registration) }}';

  let currentOrderId = orderIdEl?.textContent?.trim() || null;

  const showFeedback = (message, type = '') => {
    if (!feedback) return;
    feedback.textContent = message;
    feedback.className = 'notice' + (type ? ' ' + type : '');
    feedback.style.display = 'block';
  };

  let pollTimer = null;
  const startPolling = () => {
    if (pollTimer) return;
    pollTimer = setInterval(() => checkStatus(false), 4000);
  };

  const closeSnapModal = async (syncAfterClose = true) => {
    if (!snapModal || !snapModal.classList.contains('is-open')) return;
    snapModal.classList.remove('is-open');
    document.body.style.overflow = '';
    if (typeof window.snap?.hide === 'function') {
      try { window.snap.hide(); } catch (_) {}
    }
    if (snapContainer) snapContainer.replaceChildren();
    if (syncAfterClose) {
      await checkStatus(false, currentOrderId);
    }
  };

  const checkStatus = async (manual = false, preferredOrderId = null, extra = {}) => {
    if (manual && checkBtn) {
      checkBtn.disabled = true;
      checkBtn.textContent = 'Memeriksa...';
    }
    try {
      const params = new URLSearchParams();
      if (preferredOrderId) params.set('order_id', preferredOrderId);
      if (extra.transaction_id) params.set('transaction_id', extra.transaction_id);
      if (extra.payment_type) params.set('payment_type', extra.payment_type);
      const qs = params.toString();
      const url = qs ? `${statusUrl}?${qs}` : statusUrl;
      const res = await fetch(url, {
        cache: 'no-store',
        headers: { Accept: 'application/json' },
      });
      const data = await res.json();
      if (data.status && data.status !== 'menunggu') {
        location.reload();
        return data.status;
      }
      if (manual) {
        showFeedback(data.message || 'Status masih menunggu pembayaran.', '');
      }
      if (statusEl && data.message) {
        statusEl.textContent = data.message;
      }
      return data.status || 'menunggu';
    } catch (e) {
      if (manual) showFeedback('Gagal memeriksa status pembayaran. Coba lagi.', 'error');
      return 'menunggu';
    } finally {
      if (manual && checkBtn) {
        checkBtn.disabled = false;
        checkBtn.textContent = 'Cek Status Pembayaran';
      }
    }
  };

  const waitForConfirmation = async (preferredOrderId = null, extra = {}) => {
    await closeSnapModal(false);
    if (payBtn) payBtn.disabled = true;
    showFeedback('Pembayaran diterima! Menyinkronkan status dengan Midtrans...', 'success');
    for (let attempt = 0; attempt < 8; attempt++) {
      const st = await checkStatus(false, preferredOrderId, extra);
      if (st !== 'menunggu') return;
      await new Promise((r) => setTimeout(r, 1500));
    }
    location.reload();
  };

  const openSnapPopup = async (endpoint, triggerBtn, busyLabel, defaultLabel) => {
    if (triggerBtn) {
      triggerBtn.disabled = true;
      triggerBtn.textContent = busyLabel;
    }
    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify({}),
      });
      const data = await res.json();

      if (data.already_paid) {
        location.reload();
        return;
      }

      if (!res.ok) {
        showFeedback(data.message || 'Gagal menyiapkan pembayaran.', 'error');
        return;
      }

      if (data.order_id) {
        currentOrderId = data.order_id;
        if (orderIdEl) orderIdEl.textContent = data.order_id;
        if (snapModalOrder) snapModalOrder.textContent = data.order_id;
      }

      if (data.token && typeof window.snap !== 'undefined') {
        startPolling();

        const callbacks = {
          onSuccess: (result) => {
            waitForConfirmation(result?.order_id || data.order_id, {
              transaction_id: result?.transaction_id || '',
              payment_type: result?.payment_type || '',
            });
          },
          onPending: (result) => {
            showFeedback('Instruksi pembayaran dibuat. Selesaikan pembayaran lalu klik Cek Status Pembayaran.', '');
            checkStatus(false, result?.order_id || data.order_id, {
              transaction_id: result?.transaction_id || '',
              payment_type: result?.payment_type || '',
            });
          },
          onError: async () => {
            await closeSnapModal(false);
            showFeedback('Pembayaran gagal. Silakan klik Bayar Ulang untuk mencoba lagi.', 'error');
            checkStatus(false, data.order_id);
          },
          onClose: () => {
            closeSnapModal(true);
          },
        };

        if (typeof window.snap.embed === 'function' && snapModal && snapContainer) {
          snapContainer.replaceChildren();
          snapModal.classList.add('is-open');
          document.body.style.overflow = 'hidden';
          window.snap.embed(data.token, {
            embedId: 'snap-container',
            ...callbacks,
          });
        } else {
          window.snap.pay(data.token, callbacks);
        }
      } else if (data.redirect_url) {
        window.location.href = data.redirect_url;
      } else {
        showFeedback(data.message || 'Konfigurasi Midtrans belum lengkap.', 'error');
      }
    } catch (e) {
      showFeedback('Tidak dapat terhubung ke server pembayaran.', 'error');
    } finally {
      if (triggerBtn) {
        triggerBtn.disabled = false;
        triggerBtn.textContent = defaultLabel;
      }
    }
  };

  if (snapModalClose) {
    snapModalClose.addEventListener('click', () => closeSnapModal(true));
  }
  if (snapModal) {
    snapModal.addEventListener('click', (event) => {
      if (event.target === snapModal) closeSnapModal(true);
    });
  }
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeSnapModal(true);
  });

  if (payForm && typeof window.snap !== 'undefined') {
    const defaultPayText = payBtn ? payBtn.textContent : 'Bayar Sekarang';
    payForm.addEventListener('submit', (event) => {
      event.preventDefault();
      openSnapPopup(payUrl, payBtn, 'Membuka pembayaran...', defaultPayText);
    });
  }

  if (checkBtn) {
    checkBtn.addEventListener('click', () => checkStatus(true));
  }

  @if($status === 'menunggu')
  startPolling();
  @endif
})();
</script>
@endif
@endsection
