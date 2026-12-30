@extends('layouts.app')
@section('title', 'Tagihan')
@section('head')
  @if(! $registration->paidPayment && config('himasi.midtrans_client_key'))
    <script
      type="text/javascript"
      src="{{ config('himasi.midtrans_snap_js_url') }}"
      data-client-key="{{ config('himasi.midtrans_client_key') }}"
    ></script>
  @endif
@endsection
@section('isi')
@php
  $pay = $registration->activePayment();
  $status = $registration->latestPaymentStatus();
  $hasToken = filled($pay?->snap_token);
  $isFree = (int) $registration->competition->fee <= 0;
  $expiresFormatted = $pay?->expires_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i');
@endphp
<div
  class="content"
  @if(! $registration->paidPayment)
    data-payment-snap="1"
    data-status-url="{{ route('peserta.status', $registration) }}"
    data-pay-url="{{ route('peserta.bayar', $registration) }}"
    data-payment-status="{{ $status }}"
    data-has-token="{{ $hasToken ? '1' : '0' }}"
  @endif
>
  <div class="bill-topbar">
    <a class="btn-outline" href="{{ route('riwayat') }}">← Kembali ke Riwayat</a>
  </div>

  <div class="bill panel">
    <x-alert />
    <div id="snap-feedback" class="notice" role="status" aria-live="polite" style="display:none"></div>

    <div class="bill-head">
      <div>
        <p class="bill-eyebrow">Nomor tagihan</p>
        <strong id="order-id-label">{{ $pay->order_id ?? '-' }}</strong>
        @if($registration->registration_code)
          <small class="bill-reg-code">Kode pendaftaran: {{ $registration->registration_code }}</small>
        @endif
      </div>
      <x-status-badge :status="$status" />
    </div>

    <h1 class="bill-title">Ringkasan pendaftaran</h1>

    <div class="table-wrap bill-table-wrap">
      <table class="bill-summary-table">
        <tbody>
          <tr>
            <th>Lomba</th>
            <td><strong>{{ $registration->competition->name }}</strong></td>
          </tr>
          <tr>
            <th>Peserta / tim</th>
            <td>{{ $registration->team_name ?: $registration->members->pluck('name')->join(', ') }}</td>
          </tr>
          <tr>
            <th>Status berkas</th>
            <td>
              <x-status-badge :status="$registration->file_status" />
              @if($registration->isFileRejected() && $registration->note)
                <div class="error-text" style="margin-top:6px">Catatan panitia: {{ $registration->note }}</div>
              @endif
            </td>
          </tr>
          <tr>
            <th>Berkas terunggah</th>
            <td>
              <ul class="bill-file-list">
                @foreach($registration->members as $member)
                  <li class="bill-file-item">
                    <span>KTM — <strong>{{ $member->name }}</strong></span>
                    <span class="bill-file-actions">
                      <a class="bill-file-chip" href="{{ route('peserta.berkas', [$registration, $member->id]) }}?preview=1" target="_blank" rel="noopener">Lihat</a>
                    </span>
                  </li>
                @endforeach
                @if($registration->competition->needs_artwork && $registration->artwork_path)
                  <li class="bill-file-item">
                    <span><strong>Karya desain</strong></span>
                    <span class="bill-file-actions">
                      <a class="bill-file-chip" href="{{ route('peserta.berkas', [$registration, 'artwork']) }}?preview=1" target="_blank" rel="noopener">Lihat</a>
                    </span>
                  </li>
                @endif
              </ul>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    @if($registration->isFileRejected())
      <section id="unggah-ulang" class="reupload-box">
        <h2>Perbaikan &amp; Unggah Ulang Berkas</h2>
        @if($registration->note)
          <p style="margin:0 0 14px;color:var(--ink)"><strong>Alasan penolakan:</strong> {{ $registration->note }}</p>
        @endif
        <p style="margin:0 0 14px;color:var(--muted)">
          Unggah hanya berkas yang perlu diperbaiki (JPG, PNG, atau PDF). KTM maks. 2 MB{{ $registration->competition->needs_artwork ? ', karya desain maks. 10 MB' : '' }}.
        </p>

        <form
          method="post"
          action="{{ route('peserta.reupload', $registration) }}"
          enctype="multipart/form-data"
          class="form-grid"
          data-confirm="Pastikan berkas perbaikan yang dipilih sudah sesuai catatan panitia. Kirim ulang berkas sekarang?"
          data-confirm-title="Konfirmasi Unggah Ulang Berkas"
          data-confirm-label="Ya, Kirim Berkas"
        >
          @csrf
          @foreach($registration->members as $member)
            <div class="field full">
              <label for="ktm-{{ $member->id }}">
                KTM baru — {{ $member->name }} <small style="color:var(--muted);font-weight:400">(opsional jika tidak diganti, maks. 2 MB)</small>
              </label>
              <input id="ktm-{{ $member->id }}" type="file" name="ktm[{{ $member->id }}]" accept=".jpg,.jpeg,.png,.pdf" data-max-kb="2048" data-max-label="KTM">
              @error("ktm.{$member->id}")<p class="salah">{{ $message }}</p>@enderror
            </div>
          @endforeach

          @if($registration->competition->needs_artwork)
            <div class="field full">
              <label for="karya-reupload">
                Karya desain baru <small style="color:var(--muted);font-weight:400">(opsional jika tidak diganti, maks. 10 MB)</small>
              </label>
              <input id="karya-reupload" type="file" name="karya" accept=".jpg,.jpeg,.png,.pdf" data-max-kb="10240" data-max-label="karya desain">
              @error('karya')<p class="salah">{{ $message }}</p>@enderror
            </div>
          @endif

          <div class="field full">
            <button type="submit" class="btn">Kirim Ulang Berkas</button>
          </div>
        </form>
      </section>
    @endif

    <div class="bill-total">
      <div>
        <span>Total yang harus dibayar</span>
        @if(! $registration->paidPayment && $expiresFormatted)
          <small class="bill-expiry">Batas pembayaran: {{ $expiresFormatted }} WIB</small>
        @endif
      </div>
      <strong>{{ $isFree ? 'Gratis' : 'Rp'.number_format($registration->competition->fee, 0, ',', '.') }}</strong>
    </div>

    @if($registration->paidPayment)
      @if($registration->isFileApproved())
        <div class="notice success">
          <strong>Pembayaran lunas &amp; berkas terverifikasi.</strong> Selamat, pendaftaran Anda telah dinyatakan sah. Silakan bergabung ke grup WhatsApp resmi untuk mendapatkan informasi teknis dan jadwal lomba.
        </div>
        @if($waUrl = $registration->competition->whatsappGroupUrl())
          <a class="btn" style="width:100%" href="{{ $waUrl }}" target="_blank" rel="noopener">Bergabung ke Grup WhatsApp</a>
        @else
          <p class="bill-status-note">
            Tautan grup WhatsApp belum tersedia saat ini. Silakan pantau halaman ini secara berkala atau hubungi panitia melalui halaman Kontak.
          </p>
        @endif
      @elseif($registration->isFileRejected())
        <div class="notice error">
          <strong>Pembayaran telah lunas, namun berkas memerlukan perbaikan.</strong> Silakan unggah ulang berkas sesuai catatan panitia di atas agar pendaftaran Anda dapat diverifikasi.
        </div>
        <a class="btn-outline" style="width:100%" href="#unggah-ulang">Perbaiki &amp; Unggah Ulang Berkas</a>
        <p class="bill-status-note">
          Tautan grup WhatsApp akan otomatis terbuka setelah berkas perbaikan Anda disetujui oleh panitia.
        </p>
      @else
        <div class="notice success">
          <strong>Pembayaran telah lunas.</strong> Terima kasih, pembayaran Anda sudah kami terima. Saat ini berkas pendaftaran Anda sedang dalam tahap pemeriksaan oleh panitia.
        </div>
        <button class="bill-waiting-btn" type="button" disabled aria-disabled="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3 2"/>
          </svg>
          <span>Menunggu Verifikasi Admin</span>
        </button>
        <p class="bill-status-note">
          Tombol <strong>Bergabung ke Grup WhatsApp</strong> akan otomatis tersedia di sini setelah berkas pendaftaran Anda diverifikasi dan disetujui oleh panitia.
        </p>
      @endif
    @elseif(in_array($status, ['gagal', 'kedaluwarsa'], true))
      <div class="notice error">
        Pembayaran {{ $status === 'kedaluwarsa' ? 'telah kedaluwarsa' : 'gagal atau dibatalkan' }}.
        Klik <strong>Bayar Ulang</strong> untuk membuat tagihan baru.
      </div>
      <form id="pay-form" data-async="1" method="post" action="{{ route('peserta.bayar', $registration) }}">
        @csrf
        <button id="btn-pay" class="btn" type="submit" style="width:100%">Bayar Ulang</button>
      </form>
    @else
      <div class="bill-pay-actions">
        <form id="pay-form" data-async="1" method="post" action="{{ route('peserta.bayar', $registration) }}">
          @csrf
          <button id="btn-pay" class="btn" type="submit" style="width:100%">Bayar Sekarang</button>
        </form>

        <button id="btn-check-status" class="btn-outline" type="button" style="width:100%">Cek Status Pembayaran</button>
      </div>
      <p id="payment-status" class="bill-status-note" role="status" aria-live="polite">
        {{ $hasToken ? 'Menunggu pembayaran diselesaikan. Klik Cek Status Pembayaran setelah Anda melakukan transfer.' : 'Klik Bayar Sekarang untuk memilih metode pembayaran yang tersedia.' }}
      </p>
    @endif
  </div>
</div>

@if(! $registration->paidPayment)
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
