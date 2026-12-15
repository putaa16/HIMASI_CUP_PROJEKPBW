@extends('layouts.app')
@section('title','Pendaftar dan Berkas')
@section('admin','1')
@section('isi')
<h1>Pendaftar dan Verifikasi</h1>
<x-alert />

<form class="filterbar" method="get">
  <input name="q" value="{{ request('q') }}" placeholder="Cari nama, tim, atau kode">
  <select name="lomba">
    <option value="">Semua lomba</option>
    @foreach($competitions as $item)
      <option value="{{ $item->id }}" @selected(request('lomba')==$item->id)>{{ $item->name }}</option>
    @endforeach
  </select>
  <select name="status">
    <option value="">Semua status berkas</option>
    @foreach(['menunggu','disetujui','ditolak'] as $status)
      <option value="{{ $status }}" @selected(request('status')==$status)>{{ ucfirst($status) }}</option>
    @endforeach
  </select>
  <button type="submit" class="btn">Filter</button>
</form>

<div class="panel">
  <div class="table-wrap">
    <table>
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
              @php($payStatus = $reg->paidPayment?->status ?? $reg->payment?->status ?? 'menunggu')
              <x-status-badge :status="$payStatus" prefix="Bayar" />
              @if($reg->verifier)
                <small style="color:var(--muted)">Oleh: {{ $reg->verifier->name }} ({{ $reg->verified_at?->format('d/m/Y H:i') }})</small>
              @endif
              @if($reg->note)
                <small style="color:var(--danger)">Catatan: {{ $reg->note }}</small>
              @endif
            </div>
          </td>
          <td>
            <form method="post" action="{{ route('pengelola.verifikasi', $reg) }}" style="margin-bottom:8px">
              @csrf
              <input type="hidden" name="file_status" value="disetujui">
              <button type="submit" class="btn" style="width:100%;min-height:38px">Setujui</button>
            </form>
            <form method="post" action="{{ route('pengelola.verifikasi', $reg) }}">
              @csrf
              <input type="hidden" name="file_status" value="ditolak">
              <input name="note" value="{{ $reg->file_status === 'ditolak' ? $reg->note : '' }}" placeholder="Alasan penolakan (wajib)" required style="width:100%;min-height:38px;padding:6px 10px;border:1px solid var(--line);border-radius:3px;background:#0c1016;color:var(--ink)">
              <button type="submit" class="btn-danger" style="width:100%;min-height:38px;margin-top:6px">Tolak</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="5">Tidak ada pendaftar yang cocok.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  {{ $pendaftar->links() }}
</div>
@endsection
