@extends('layouts.app')
@section('title', 'Kelola Lomba')
@section('admin', '1')
@section('isi')
<div class="admin-page-head">
  <div>
    <h1>Kelola Perlombaan</h1>
    <p class="admin-page-sub">Atur kategori lomba, biaya, kuota, jadwal pendaftaran, dan tautan grup WhatsApp.</p>
  </div>
  <a href="{{ route('pengelola.lomba.create') }}" class="btn">
    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <line x1="12" y1="5" x2="12" y2="19"/>
      <line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
    <span>Tambah Lomba</span>
  </a>
</div>

<x-alert />

<div class="panel">
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Cabang Lomba</th>
        <th>Biaya &amp; Kuota</th>
        <th>Jadwal Pendaftaran</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($lomba as $item)
        @php($kuotaPenuh = $item->quota !== null && $item->occupied_quota_count >= $item->quota)
        <tr class="{{ $kuotaPenuh ? 'competition-row--full' : '' }}">
          <td>
            <strong>{{ $item->name }}</strong>
            <br><small style="color:var(--muted)">/{{ $item->slug }} • {{ $item->min_members }}–{{ $item->max_members }} orang{{ $item->needs_artwork ? ' • Wajib karya' : '' }}</small>
            @if($item->description)
              <br><small style="color:var(--muted)">{{ \Illuminate\Support\Str::limit($item->description, 90) }}</small>
            @endif
            @if($item->whatsapp_group_link)
              <br><small style="color:var(--success)">Link grup WA khusus terpasang</small>
            @endif
          </td>
          <td>
            <strong>Rp{{ number_format($item->fee, 0, ',', '.') }}</strong>
            <br><small style="color:var(--muted)">Terdaftar: {{ $item->registrations_count ?? 0 }}{{ $item->quota ? ' / '.$item->quota : ' (tanpa batas)' }}</small>
          </td>
          <td>
            @if($item->registration_start || $item->registration_end)
              <small>
                {{ $item->registration_start ? $item->registration_start->format('d/m/Y') : 'Sekarang' }}
                –
                {{ $item->registration_end ? $item->registration_end->format('d/m/Y') : 'Mengikuti global' }}
              </small>
            @else
              <small style="color:var(--muted)">Mengikuti jadwal global</small>
            @endif
          </td>
          <td>
            <x-status-badge :status="$item->active ? 'aktif' : 'nonaktif'" />
            @if($kuotaPenuh)
              <br><span class="status status-kuota-penuh">Kuota terpenuhi</span>
            @endif
          </td>
          <td>
            <div class="table-actions">
              <a href="{{ route('pengelola.lomba.edit', $item) }}" class="btn-outline" style="min-height:36px;padding:6px 12px">Edit</a>
              <form
                method="post"
                action="{{ route('pengelola.lomba.toggle', $item) }}"
                data-confirm="{{ $item->active ? 'Nonaktifkan pendaftaran untuk lomba '.$item->name.'?' : 'Aktifkan kembali pendaftaran untuk lomba '.$item->name.'?' }}"
                data-confirm-title="Konfirmasi Status Lomba"
                data-confirm-label="{{ $item->active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                data-confirm-variant="{{ $item->active ? 'danger' : 'primary' }}"
              >
                @csrf
                <button type="submit" class="btn-outline" style="min-height:36px;padding:6px 12px">{{ $item->active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
              </form>
              @if(($item->registrations_count ?? 0) === 0)
                <form
                  method="post"
                  action="{{ route('pengelola.lomba.hapus', $item) }}"
                  data-confirm="Hapus permanen cabang lomba {{ $item->name }}? Tindakan ini tidak dapat dibatalkan."
                  data-confirm-title="Konfirmasi Hapus Lomba"
                  data-confirm-label="Ya, Hapus"
                  data-confirm-variant="danger"
                >
                  @csrf @method('DELETE')
                  <button type="submit" class="btn-danger confirm-delete" style="min-height:36px;padding:6px 12px">Hapus</button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="5">Belum ada lomba. Klik <strong>Tambah Lomba</strong> untuk membuat cabang perlombaan baru.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  <div style="margin-top:14px">{{ $lomba->links() }}</div>
</div>
@endsection
