@extends('layouts.app')
@section('title','Rekap Ketua Pelaksana')
@section('admin','1')
@section('isi')
<h1>Rekap Pelaksanaan</h1>
<div class="cards" style="margin-bottom:24px">
  <x-stat-card title="Total pendaftar" :value="$totalRegistrations" />
  <x-stat-card title="Kategori lomba" :value="$competitions->count()" />
  <x-stat-card title="Pemasukan lunas" :value="'Rp'.number_format($pemasukan,0,',','.')" />
</div>

<div class="panel">
  <h2>Peserta per kategori</h2>
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Cabang Lomba</th>
        <th>Total Pendaftar</th>
        <th>Terverifikasi</th>
        <th>Lunas</th>
        <th>Sisa Kuota</th>
      </tr>
    </thead>
    <tbody>
    @forelse($competitions as $item)
      @php
        $sisaKuota = $item->quota !== null
          ? max(0, (int) $item->quota - (int) ($item->active_slot_count ?? 0)) . ' / ' . $item->quota
          : 'Tanpa batas';
      @endphp
      <tr>
        <td><strong>{{ $item->name }}</strong></td>
        <td>{{ $item->registrations_count }}</td>
        <td>{{ $item->verified_count }}</td>
        <td>{{ $item->paid_count }}</td>
        <td>{{ $sisaKuota }}</td>
      </tr>
    @empty
      <tr><td colspan="5">Belum ada kategori lomba.</td></tr>
    @endforelse
    </tbody>
  </x-table-wrapper>
</div>

<div class="panel" style="margin-top:18px">
  <h2>Daftar peserta (Read-Only)</h2>
  <form method="GET" action="{{ route('dashboard.ketua') }}" class="filterbar">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama peserta, tim, atau kode">
    <select name="lomba" aria-label="Filter kategori lomba">
      <option value="">Semua kategori</option>
      @foreach($competitions as $comp)
        <option value="{{ $comp->id }}" @selected((string) request('lomba') === (string) $comp->id)>{{ $comp->name }}</option>
      @endforeach
    </select>
    <button type="submit" class="btn">Filter</button>
    @if(request()->filled('q') || request()->filled('lomba'))
      <a href="{{ route('dashboard.ketua') }}" class="btn-outline">Reset</a>
    @endif
  </form>

  <x-table-wrapper>
    <thead>
      <tr>
        <th>Kode &amp; Peserta</th>
        <th>Cabang Lomba</th>
        <th>Status Berkas</th>
        <th>Status Pembayaran</th>
      </tr>
    </thead>
    <tbody>
    @forelse($registrations as $reg)
      @php($payStatus = $reg->paidPayment?->status ?? $reg->payment?->status ?? 'menunggu')
      <tr>
        <td>
          <strong>{{ $reg->user->name }}</strong>
          @if($reg->registration_code)<br><small style="color:var(--muted)">{{ $reg->registration_code }}</small>@endif
          @if($reg->team_name)<br><small style="color:var(--muted)">Tim: {{ $reg->team_name }}</small>@endif
        </td>
        <td>{{ $reg->competition->name }}</td>
        <td><x-status-badge :status="$reg->file_status" /></td>
        <td><x-status-badge :status="$payStatus" /></td>
      </tr>
    @empty
      <tr><td colspan="4">Tidak ada peserta yang cocok.</td></tr>
    @endforelse
    </tbody>
  </x-table-wrapper>
  <div style="margin-top:14px">{{ $registrations->links() }}</div>
</div>
@endsection
