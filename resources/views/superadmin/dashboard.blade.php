@extends('layouts.app')
@section('title', 'Pengawasan')
@section('admin', '1')
@section('isi')
<h1>Dashboard Pengawasan</h1>
<x-alert />

<div class="cards" style="margin-bottom:24px">
  <x-stat-card title="Pengguna" :value="$counts['pengguna']" />
  <x-stat-card title="Peserta" :value="$counts['peserta']" />
  <x-stat-card title="Pendaftaran" :value="$counts['pendaftar']" />
</div>

<div class="panel" style="margin-bottom:24px">
  <h2>Permohonan reset password</h2>
  <p>{{ $counts['permohonan_reset'] }} permohonan menunggu pemeriksaan.</p>
  <a class="btn" href="{{ route('pengelola.password-resets') }}">Periksa permohonan</a>
</div>

<div class="detail-grid">
  <div class="panel">
    <h2>Pengaturan sistem</h2>
    <form
      method="post"
      action="{{ route('pengelola.settings') }}"
      class="form-grid"
      data-confirm="Simpan perubahan pengaturan sistem acara HIMASI-Cup?"
      data-confirm-title="Konfirmasi Pengaturan Sistem"
      data-confirm-label="Ya, Simpan"
    >
      @csrf
      <div class="field"><label>Tanggal acara</label><input type="date" name="event_date" value="{{ $settings['event_date'] }}"></div>
      <div class="field"><label>Batas pendaftaran</label><input type="date" name="deadline" value="{{ $settings['deadline'] }}"></div>
      <div class="field full">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px">
          <label style="margin:0">Kontak panitia (ringkasan)</label>
          <a href="{{ route('pengelola.kontak') }}" style="font-size:13px;font-weight:700;color:var(--brand)">Kelola tampilan Contact Person &amp; FAQ →</a>
        </div>
        <textarea name="contacts">{{ $settings['contacts'] }}</textarea>
      </div>
      <div class="field full"><label>Link grup WhatsApp</label><input type="url" name="whatsapp_group" value="{{ $settings['whatsapp_group'] }}" placeholder="https://chat.whatsapp.com/..."></div>
      <div class="field full"><button type="submit" class="btn">Simpan pengaturan</button></div>
    </form>
  </div>

  <div class="panel">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px">
      <h2 style="margin:0">Aktivitas terbaru</h2>
      <a class="btn-outline" style="min-height:36px;padding:6px 12px" href="{{ route('pengelola.logs') }}">Lihat semua log</a>
    </div>

    @forelse($logs as $log)
      <p style="margin:0 0 12px;padding-bottom:10px;border-bottom:1px solid var(--line)">
        <strong>{{ $log->action }}</strong>
        @if($log->description)<br><small style="color:var(--muted)">{{ $log->description }}</small>@endif
        <br><small style="color:var(--muted)">{{ $log->user?->name ?? 'Sistem' }} • {{ $log->created_at?->format('d/m/Y H:i') }}</small>
      </p>
    @empty
      <p>Belum ada aktivitas.</p>
    @endforelse
  </div>
</div>
@endsection
