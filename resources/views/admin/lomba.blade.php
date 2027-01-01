@extends('layouts.app')
@section('title', 'Kelola Lomba')
@section('admin', '1')
@section('isi')
@php
  $view = $view ?? 'active';
  $activeCount = $activeCount ?? $lomba->total();
  $archivedCount = $archivedCount ?? 0;
  $gOpen = filled($globalSchedule['registration_open'] ?? null)
    ? \Illuminate\Support\Carbon::parse($globalSchedule['registration_open'])->format('d/m/Y')
    : null;
  $gDeadline = filled($globalSchedule['deadline'] ?? null)
    ? \Illuminate\Support\Carbon::parse($globalSchedule['deadline'])->format('d/m/Y')
    : null;
@endphp

<div class="admin-page-head">
  <div>
    <h1>Kelola Perlombaan</h1>
    <p class="admin-page-sub">Atur kategori lomba, biaya, kuota, dan tautan grup WhatsApp. Seluruh jadwal pendaftaran mengikuti periode global.</p>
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

@if($archivedCount > 0 || $view === 'archived')
  <div class="group-tabs" role="tablist" aria-label="Status daftar lomba">
    <a href="{{ route('pengelola.lomba') }}" class="group-tab {{ $view === 'active' ? 'active' : '' }}">
      Daftar Lomba
      <span class="group-badge">{{ $activeCount }}</span>
    </a>
    <a href="{{ route('pengelola.lomba', ['view' => 'archived']) }}" class="group-tab {{ $view === 'archived' ? 'active' : '' }}">
      Arsip 
      <span class="group-badge">{{ $archivedCount }}</span>
    </a>
  </div>
@endif

<div class="panel">
  @if($view === 'archived')
    <p class="field-hint" style="margin:0 0 14px">
      Lomba di bawah ini sudah tidak tampil di portal publik maupun daftar aktif, tetapi riwayat pendaftar dan laporan keuangan tetap tersimpan aman.
    </p>
  @endif

  <x-table-wrapper>
    <thead>
      <tr>
        <th>Cabang Lomba</th>
        <th class="col-num">Biaya &amp; Kuota</th>
        <th class="col-nowrap">Jadwal Pendaftaran</th>
        <th class="col-status">Status</th>
        <th class="col-actions">Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($lomba as $item)
        @php
          $regCount = (int) ($item->registrations_count ?? 0);
          $kuotaPenuh = $item->quota !== null && (int) ($item->occupied_quota_count ?? 0) >= (int) $item->quota;
        @endphp
        <tr class="{{ $kuotaPenuh ? 'competition-row--full' : '' }}">
          <td>
            <span class="cell-title">{{ $item->name }}</span>
            <span class="cell-sub">/{{ $item->slug }} • {{ $item->min_members }}–{{ $item->max_members }} orang{{ $item->needs_artwork ? ' • Wajib karya' : '' }}</span>
            @if($item->description)
              <span class="cell-sub">{{ \Illuminate\Support\Str::limit($item->description, 85) }}</span>
            @endif
            @if($item->whatsapp_group_link)
              <span class="cell-note is-success">Link grup WA khusus terpasang</span>
            @endif
          </td>

          <!-- REVISI SEPARATOR -->
          <td class="col-num">
            <span class="cell-title">{{ (int) $item->fee > 0 ? 'Rp'.number_format($item->fee, 0, ',', '.') : 'Gratis' }}</span>
            <span class="cell-sub">Terdaftar: {{ $regCount }}{{ $item->quota ? ' / '.$item->quota : ' (tanpa batas)' }}</span>
          </td> 
          <td class="col-nowrap">
            @if($gOpen && $gDeadline)
              <span class="cell-title table-num" style="font-size:13px">{{ $gOpen }} – {{ $gDeadline }}</span>
            @elseif($gOpen)
              <span class="cell-title table-num" style="font-size:13px">Mulai {{ $gOpen }}</span>
            @elseif($gDeadline)
              <span class="cell-title table-num" style="font-size:13px">s.d. {{ $gDeadline }}</span>
            @else
              <span class="cell-sub" style="margin-top:0">Belum diatur</span>
            @endif
            <span class="cell-sub">Periode global</span>
          </td>
          <td class="col-status">
            <div class="cell-badge-stack">
              @if($view === 'archived')
                <x-status-badge status="nonaktif" />
                @if($item->deleted_at)
                  <span class="cell-sub">Arsip {{ $item->deleted_at->format('d/m/Y') }}</span>
                @endif
              @else
                <x-status-badge :status="$item->active ? 'aktif' : 'nonaktif'" />
                @if($kuotaPenuh)
                  <span class="status status-kuota-penuh">Kuota terpenuhi</span>
                @endif
              @endif
            </div>
          </td>
          <td class="col-actions">
            <div class="table-actions">
              @if($view === 'archived')
                <form
                  method="post"
                  action="{{ route('pengelola.lomba.pulihkan', $item->id) }}"
                  data-confirm="Pulihkan cabang lomba {{ $item->name }} kembali ke daftar lomba (status Nonaktif)?"
                  data-confirm-title="Konfirmasi Pulihkan Lomba"
                  data-confirm-label="Ya, Pulihkan"
                >
                  @csrf
                  <button type="submit" class="btn-outline table-btn">Pulihkan</button>
                </form>
              @else
                <a href="{{ route('pengelola.lomba.edit', $item) }}" class="btn-outline table-btn">Edit</a>
                <form
                  method="post"
                  action="{{ route('pengelola.lomba.toggle', $item) }}"
                  data-confirm="{{ $item->active ? 'Nonaktifkan pendaftaran untuk lomba '.$item->name.'?' : 'Aktifkan kembali pendaftaran untuk lomba '.$item->name.'?' }}"
                  data-confirm-title="Konfirmasi Status Lomba"
                  data-confirm-label="{{ $item->active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                  data-confirm-variant="{{ $item->active ? 'danger' : 'primary' }}"
                >
                  @csrf
                  <button type="submit" class="btn-outline table-btn">{{ $item->active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
                <form
                  method="post"
                  action="{{ route('pengelola.lomba.hapus', $item) }}"
                  data-confirm="{{ $regCount > 0 ? 'Arsipkan cabang lomba '.$item->name.'? Karena sudah memiliki '.$regCount.' pendaftar, lomba akan dipindahkan ke Arsip agar riwayat peserta dan laporan keuangan tetap aman.' : 'Hapus permanen cabang lomba '.$item->name.'? Tindakan ini tidak dapat dibatalkan.' }}"
                  data-confirm-title="{{ $regCount > 0 ? 'Konfirmasi Arsipkan Lomba' : 'Konfirmasi Hapus Lomba' }}"
                  data-confirm-label="{{ $regCount > 0 ? 'Ya, Arsipkan' : 'Ya, Hapus Permanen' }}"
                  data-confirm-variant="{{ $regCount > 0 ? 'warning' : 'danger' }}"
                >
                  @csrf @method('DELETE')
                  @if($regCount > 0)
                    <button type="submit" class="btn-warning table-btn">Arsipkan</button>
                  @else
                    <button type="submit" class="btn-danger confirm-delete table-btn">Hapus</button>
                  @endif
                </form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" class="table-empty">
            @if($view === 'archived')
              Belum ada cabang lomba yang diarsipkan.
            @else
              Belum ada lomba. Klik <strong>Tambah Lomba</strong> untuk membuat cabang perlombaan baru.
            @endif
          </td>
        </tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  <div class="admin-pagination">{{ $lomba->links() }}</div>
</div>
@endsection
