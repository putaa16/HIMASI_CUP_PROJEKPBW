@extends('layouts.app')
@section('title', 'Pendaftar dan Berkas')
@section('admin', '1')
@section('isi')
<h1>Pendaftar dan Verifikasi</h1>
<x-alert />

<form class="filterbar" method="get">
  <input name="q" value="{{ request('q') }}" placeholder="Cari nama, tim, atau kode">
  <select name="lomba">
    <option value="">Semua lomba</option>
    @foreach($competitions as $item)
      <option value="{{ $item->id }}" @selected(request('lomba') == $item->id)>{{ $item->name }}</option>
    @endforeach
  </select>
  <select name="status">
    <option value="">Semua status berkas</option>
    @foreach(\App\Enums\FileVerificationStatus::cases() as $fileStatus)
      <option value="{{ $fileStatus->value }}" @selected(request('status') === $fileStatus->value)>{{ $fileStatus->label() }}</option>
    @endforeach
  </select>
  <button type="submit" class="btn">Filter</button>
</form>

<div class="panel">
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Kode &amp; Peserta</th>
        <th>Lomba &amp; Tim</th>
        <th>Anggota &amp; Berkas</th>
        <th>Status</th>
        <th>Aksi Verifikasi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($pendaftar as $reg)
        <tr>
          <td>
            <strong>{{ $reg->registration_code ?: '#'.$reg->id }}</strong><br>
            {{ $reg->user->name }}<br>
            <small style="color:var(--muted)">{{ $reg->user->phone }}</small>
          </td>
          <td>
            <strong>{{ $reg->competition->name }}</strong><br>
            <small style="color:var(--muted)">Tim: {{ $reg->team_name ?: 'Perseorangan' }}</small>
          </td>
          <td>
            <details>
              <summary style="cursor:pointer;font-weight:700;color:var(--signal)">
                Lihat berkas ({{ $reg->members->count() }} KTM{{ $reg->artwork_path ? ' + 1 Karya' : '' }})
              </summary>
              <ul style="margin:8px 0 0;padding-left:18px;font-size:14px">
                @foreach($reg->members as $member)
                  <li style="margin-bottom:4px">
                    {{ $member->name }} —
                    <a href="{{ route('peserta.berkas', ['registration' => $reg->id, 'type' => $member->id, 'preview' => 1]) }}" target="_blank" rel="noopener">Lihat</a> ·
                    <a href="{{ route('peserta.berkas', ['registration' => $reg->id, 'type' => $member->id]) }}">Unduh KTM</a>
                  </li>
                @endforeach
                @if($reg->artwork_path)
                  <li style="margin-top:6px">
                    <strong>Karya Desain</strong> —
                    <a href="{{ route('peserta.berkas', ['registration' => $reg->id, 'type' => 'artwork', 'preview' => 1]) }}" target="_blank" rel="noopener">Lihat</a> ·
                    <a href="{{ route('peserta.berkas', ['registration' => $reg->id, 'type' => 'artwork']) }}">Unduh Karya</a>
                  </li>
                @endif
              </ul>
            </details>
          </td>
          <td>
            <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-start">
              <x-status-badge :status="$reg->file_status" prefix="Berkas" />
              <x-status-badge :status="$reg->latestPaymentStatus()" prefix="Bayar" />
              @if($reg->verifier)
                <small style="color:var(--muted)">Oleh: {{ $reg->verifier->name }} ({{ $reg->verified_at?->format('d/m/Y H:i') }})</small>
              @endif
              @if($reg->note)
                <small style="color:var(--danger)">Catatan: {{ $reg->note }}</small>
              @endif
            </div>
          </td>
          <td>
            @if($reg->file_status === \App\Enums\FileVerificationStatus::Menunggu->value)
              <form
                method="post"
                action="{{ route('pengelola.verifikasi', $reg) }}"
                style="margin-bottom:8px"
                data-confirm="Setujui berkas pendaftaran {{ $reg->user->name }} ({{ $reg->competition->name }})?"
                data-confirm-title="Konfirmasi Persetujuan Berkas"
                data-confirm-label="Ya, Setujui"
              >
                @csrf
                <input type="hidden" name="file_status" value="disetujui">
                <button type="submit" class="btn" style="width:100%;min-height:38px">Setujui</button>
              </form>
              <form
                method="post"
                action="{{ route('pengelola.verifikasi', $reg) }}"
                data-confirm="Tolak berkas pendaftaran {{ $reg->user->name }}? Peserta akan diminta mengunggah ulang berkas sesuai catatan Anda."
                data-confirm-title="Konfirmasi Penolakan Berkas"
                data-confirm-label="Ya, Tolak"
                data-confirm-variant="danger"
              >
                @csrf
                <input type="hidden" name="file_status" value="ditolak">
                <input name="note" class="inline-reject-input" value="" data-required-msg="Alasan penolakan wajib diisi sebelum menolak berkas." placeholder="Alasan penolakan (wajib)" required>
                <button type="submit" class="btn-danger" style="width:100%;min-height:38px;margin-top:6px">Tolak</button>
              </form>
            @else
              <details class="verify-update-details">
                <summary class="btn-outline verify-update-btn">Update</summary>
                <div class="verify-update-body">
                  <form
                    method="post"
                    action="{{ route('pengelola.verifikasi', $reg) }}"
                    style="margin-bottom:8px"
                    data-confirm="Perbarui status berkas {{ $reg->user->name }} menjadi Disetujui?"
                    data-confirm-title="Konfirmasi Update Verifikasi"
                    data-confirm-label="Ya, Setujui"
                  >
                    @csrf
                    <input type="hidden" name="file_status" value="disetujui">
                    <button type="submit" class="btn" style="width:100%;min-height:38px">Setujui</button>
                  </form>
                  <form
                    method="post"
                    action="{{ route('pengelola.verifikasi', $reg) }}"
                    data-confirm="Perbarui status berkas {{ $reg->user->name }} menjadi Ditolak?"
                    data-confirm-title="Konfirmasi Update Verifikasi"
                    data-confirm-label="Ya, Tolak"
                    data-confirm-variant="danger"
                  >
                    @csrf
                    <input type="hidden" name="file_status" value="ditolak">
                    <input name="note" class="inline-reject-input" value="{{ $reg->isFileRejected() ? $reg->note : '' }}" data-required-msg="Alasan penolakan wajib diisi sebelum menolak berkas." placeholder="Alasan penolakan (wajib)" required>
                    <button type="submit" class="btn-danger" style="width:100%;min-height:38px;margin-top:6px">Tolak</button>
                  </form>
                </div>
              </details>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5">Tidak ada pendaftar yang cocok.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  {{ $pendaftar->links() }}
</div>
@endsection
