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
@php($pay = $registration->activePayment())
@php($status = $registration->latestPaymentStatus())
<div
  class="content"
  @if(! $registration->paidPayment)
    data-payment-snap="1"
    data-status-url="{{ route('peserta.status', $registration) }}"
    data-pay-url="{{ route('peserta.bayar', $registration) }}"
    data-payment-status="{{ $status }}"
  @endif
>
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

    <h1 class="bill-title">Ringkasan pendaftaran</h1>
    <table>
      <tbody>
        <tr><th>Lomba</th><td>{{ $registration->competition->name }}</td></tr>
        <tr><th>Peserta / tim</th><td>{{ $registration->team_name ?: $registration->members->pluck('name')->join(', ') }}</td></tr>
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
                KTM baru — {{ $member->name }} <small style="color:var(--muted);font-weight:400">(opsional jika tidak diganti)</small>
              </label>
              <input id="ktm-{{ $member->id }}" type="file" name="ktm[{{ $member->id }}]" accept=".jpg,.jpeg,.png,.pdf">
              @error("ktm.{$member->id}")<p class="error-text">{{ $message }}</p>@enderror
            </div>
          @endforeach

          @if($registration->competition->needs_artwork)
            <div class="field full">
              <label for="karya-reupload">
                Karya desain baru <small style="color:var(--muted);font-weight:400">(opsional jika tidak diganti)</small>
              </label>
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
      <strong>Rp{{ number_format($registration->competition->fee, 0, ',', '.') }}</strong>
    </div>

    @if($registration->paidPayment)
      <div class="notice success">
        <strong>Pembayaran lunas.</strong> Pendaftaran Anda tercatat dan akan diverifikasi panitia.
      </div>
      @if($waUrl = $registration->competition->whatsappGroupUrl())
        <a class="btn" href="{{ $waUrl }}" target="_blank" rel="noopener">Bergabung ke Grup WhatsApp</a>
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
      <div style="display:flex;flex-direction:column;gap:10px">
        <form id="pay-form" data-async="1" method="post" action="{{ route('peserta.bayar', $registration) }}">
          @csrf
          <button id="btn-pay" class="btn" type="submit" style="width:100%">Bayar Sekarang</button>
        </form>

        <button id="btn-check-status" class="btn-outline" type="button" style="width:100%">Cek Status Pembayaran</button>
      </div>
      <p id="payment-status" style="text-align:center;color:var(--muted);margin-top:12px">Menunggu konfirmasi pembayaran...</p>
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
