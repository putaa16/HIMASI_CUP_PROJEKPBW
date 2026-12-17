@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('admin', '1')
@section('isi')
<h1>Ringkasan Admin</h1>
<x-alert />

<div class="cards" style="margin-bottom:24px">
  <x-stat-card title="Total pendaftar" :value="$counts['pendaftar']" />
  <x-stat-card title="Berkas menunggu" :value="$counts['menunggu']" />
  <x-stat-card title="Berkas terverifikasi" :value="$counts['terverifikasi']" />
</div>

<div class="panel">
  <h2>Rekap per kategori</h2>
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Lomba</th>
        <th>Pendaftar</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse($rekap as $item)
        <tr>
          <td>{{ $item->name }}</td>
          <td>{{ $item->registrations_count }}</td>
          <td><x-status-badge :status="$item->active ? 'aktif' : 'nonaktif'" /></td>
        </tr>
      @empty
        <tr><td colspan="3">Belum ada kategori lomba.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>
</div>
@endsection
