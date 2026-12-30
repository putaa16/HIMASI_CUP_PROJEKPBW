@extends('layouts.app')
@section('title', 'Monitoring Keuangan')
@section('admin', '1')
@section('isi')
@php
  $exportParams = request()->only(['q', 'lomba', 'status']);
@endphp

<div class="admin-page-head">
  <div>
    <h1>Monitoring Keuangan</h1>
    <p class="admin-page-sub">Rekap pemasukan perlombaan, pantauan status pembayaran Midtrans, dan ekspor laporan keuangan.</p>
  </div>
  <div class="admin-page-actions">
    <a
      class="btn-outline"
      href="{{ route('dashboard.bendahara.export', array_merge($exportParams, ['format' => 'csv'])) }}"
      data-sync-export="1"
      data-export-base="{{ route('dashboard.bendahara.export') }}"
      data-export-format="csv"
    >Ekspor CSV</a>
    <a
      class="btn"
      href="{{ route('dashboard.bendahara.export', array_merge($exportParams, ['format' => 'xls'])) }}"
      data-sync-export="1"
      data-export-base="{{ route('dashboard.bendahara.export') }}"
      data-export-format="xls"
    >Ekspor Excel (.xls)</a>
  </div>
</div>

<x-alert />

<div class="cards cards-auto" style="margin-bottom:24px">
  <x-stat-card title="Total pemasukan (Lunas)" :value="'Rp'.number_format($counts['pemasukan'], 0, ',', '.')" tone="brand" icon="wallet" hint="Akumulasi transaksi lunas" />
  <x-stat-card title="Transaksi Lunas" :value="$counts['lunas']" tone="success" icon="check" hint="Sudah terkonfirmasi" />
  <x-stat-card title="Menunggu Bayar" :value="$counts['menunggu']" tone="warning" icon="clock" hint="Belum diselesaikan" />
  <x-stat-card title="Gagal" :value="$counts['gagal']" tone="danger" icon="alert" hint="Dibatalkan / ditolak" />
  <x-stat-card title="Kedaluwarsa" :value="$counts['kedaluwarsa']" tone="danger" icon="clock" hint="Melewati batas 24 jam" />
</div>

<div class="panel" style="margin-bottom:20px">
  <div class="panel-head-row">
    <h2>Rekap Pemasukan per Cabang Lomba</h2>
    <span class="group-pill">{{ $rekapLomba->count() }} cabang</span>
  </div>
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Cabang Lomba</th>
        <th class="col-num">Lunas</th>
        <th class="col-num">Menunggu</th>
        <th class="col-num">Gagal</th>
        <th class="col-num">Kedaluwarsa</th>
        <th class="col-num">Total Pemasukan</th>
      </tr>
    </thead>
    <tbody>
      @forelse($rekapLomba as $row)
        <tr>
          <td><span class="cell-title">{{ $row->name }}</span></td>
          <td class="col-num">{{ $row->lunas_count }}</td>
          <td class="col-num">{{ $row->menunggu_count }}</td>
          <td class="col-num">{{ $row->gagal_count }}</td>
          <td class="col-num">{{ $row->kedaluwarsa_count }}</td>
          <td class="col-num"><strong>Rp{{ number_format($row->total_pemasukan, 0, ',', '.') }}</strong></td>
        </tr>
      @empty
        <tr><td colspan="6" class="table-empty">Belum ada cabang lomba.</td></tr>
      @endforelse
    </tbody>
    @if($rekapLomba->isNotEmpty())
      <tfoot>
        <tr>
          <th>Total Keseluruhan</th>
          <th class="col-num">{{ $rekapLomba->sum('lunas_count') }}</th>
          <th class="col-num">{{ $rekapLomba->sum('menunggu_count') }}</th>
          <th class="col-num">{{ $rekapLomba->sum('gagal_count') }}</th>
          <th class="col-num">{{ $rekapLomba->sum('kedaluwarsa_count') }}</th>
          <th class="col-num">Rp{{ number_format($rekapLomba->sum('total_pemasukan'), 0, ',', '.') }}</th>
        </tr>
      </tfoot>
    @endif
  </x-table-wrapper>
</div>

<div id="daftar-transaksi" class="panel table-anchor" data-async-table="1" data-export-keys="q,lomba,status">
  <div class="panel-head-row">
    <h2>Daftar Transaksi Pembayaran</h2>
    @if($filteredSummary['has_filter'])
      <span class="group-pill">{{ $filteredSummary['count'] }} transaksi terfilter</span>
    @endif
  </div>

  <form method="GET" action="{{ route('dashboard.bendahara') }}#daftar-transaksi" class="filterbar" data-async="1">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama peserta, tim, order ID, atau kode">
    <select name="lomba" aria-label="Filter cabang lomba">
      <option value="">Semua cabang lomba</option>
      @foreach($competitions as $comp)
        <option value="{{ $comp->id }}" @selected((string) request('lomba') === (string) $comp->id)>{{ $comp->name }}</option>
      @endforeach
    </select>
    <select name="status" aria-label="Filter status pembayaran">
      <option value="">Semua status</option>
      @foreach(\App\Enums\PaymentStatus::cases() as $payStatus)
        <option value="{{ $payStatus->value }}" @selected(request('status') === $payStatus->value)>{{ $payStatus->label() }}</option>
      @endforeach
    </select>
    <button type="submit" class="btn">Filter</button>
    @if($filteredSummary['has_filter'])
      <a href="{{ route('dashboard.bendahara') }}#daftar-transaksi" class="btn-outline">Reset</a>
    @endif
  </form>

  @if($filteredSummary['has_filter'])
    <p style="margin:0 0 12px;color:var(--muted);font-size:13.5px">
      Menampilkan <strong>{{ $filteredSummary['count'] }}</strong> transaksi sesuai filter
      (pemasukan lunas terfilter: <strong>Rp{{ number_format($filteredSummary['lunas_total'], 0, ',', '.') }}</strong>).
    </p>
  @endif

  <x-table-wrapper>
    <thead>
      <tr>
        <th class="col-nowrap">Order ID &amp; Kode</th>
        <th>Peserta / Tim</th>
        <th>Cabang Lomba</th>
        <th class="col-num">Nominal</th>
        <th class="col-nowrap">Metode &amp; Tanggal</th>
        <th class="col-status">Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse($payments as $pay)
        <tr>
          <td class="col-nowrap">
            <span class="cell-title cell-mono">{{ $pay->order_id }}</span>
            @if($pay->registration?->registration_code)
              <span class="cell-sub cell-mono">{{ $pay->registration->registration_code }}</span>
            @endif
          </td>
          <td>
            <span class="cell-title">{{ $pay->registration?->user?->name ?? '-' }}</span>
            @if($pay->registration?->team_name)
              <span class="cell-sub">Tim: {{ $pay->registration->team_name }}</span>
            @endif
          </td>
          <td>{{ $pay->registration?->competition?->name ?? '-' }}</td>
          <td class="col-num"><strong>Rp{{ number_format($pay->amount, 0, ',', '.') }}</strong></td>
          <td class="col-nowrap">
            <span class="cell-title" style="font-size:13px">{{ $pay->payment_type ? strtoupper(str_replace('_', ' ', $pay->payment_type)) : '-' }}</span>
            <span class="cell-sub table-num">{{ $pay->created_at->format('d/m/Y H:i') }}</span>
          </td>
          <td class="col-status"><x-status-badge :status="$pay->status" /></td>
        </tr>
      @empty
        <tr><td colspan="6" class="table-empty">Tidak ada transaksi pembayaran yang cocok.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  <div class="admin-pagination">{{ $payments->links() }}</div>
</div>
@endsection
