@extends('layouts.app')
@section('title', 'Ringkasan Admin')
@section('admin', '1')
@section('isi')
<div class="admin-page-head">
  <div>
    <h1>Ringkasan Admin</h1>
    <p class="admin-page-sub">Pantau jumlah pendaftar, antrean verifikasi berkas KTM/karya, dan status seluruh cabang lomba.</p>
  </div>
  <div class="admin-page-actions">
    <a class="btn-outline" href="{{ route('pengelola.pendaftar', ['status' => 'menunggu']) }}">Periksa Berkas Menunggu</a>
    <a class="btn" href="{{ route('pengelola.lomba.create') }}">+ Tambah Lomba</a>
  </div>
</div>

<x-alert />

<div class="cards" style="margin-bottom:24px">
  <x-stat-card title="Total pendaftar" :value="$counts['pendaftar']" tone="brand" icon="users" hint="Seluruh pendaftaran masuk" />
  <x-stat-card title="Berkas menunggu" :value="$counts['menunggu']" tone="warning" icon="clock" hint="Perlu diperiksa panitia" />
  <x-stat-card title="Berkas terverifikasi" :value="$counts['terverifikasi']" tone="success" icon="check" hint="Berkas telah disetujui" />
</div>

<div class="panel">
  <div class="panel-head-row">
    <h2>Rekap per kategori</h2>
    <a class="btn-outline" style="min-height:36px;padding:6px 12px" href="{{ route('pengelola.lomba') }}">Kelola semua lomba</a>
  </div>
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Cabang Lomba</th>
        <th class="col-num">Pendaftar</th>
        <th class="col-status">Status</th>
        <th class="col-actions">Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($rekap as $item)
        <tr>
          <td><span class="cell-title">{{ $item->name }}</span></td>
          <td class="col-num"><strong>{{ $item->registrations_count }}</strong></td>
          <td class="col-status"><x-status-badge :status="$item->active ? 'aktif' : 'nonaktif'" /></td>
          <td class="col-actions">
            <div class="table-actions">
              <a class="btn-outline table-btn" href="{{ route('pengelola.pendaftar', ['lomba' => $item->id]) }}">
                Lihat pendaftar
              </a>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="table-empty">Belum ada kategori lomba.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>
</div>
@endsection
