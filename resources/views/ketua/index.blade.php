@extends('layouts.app')
@section('title', 'Rekap Ketua Pelaksana')
@section('admin', '1')
@section('isi')
@php
  $exportParams = request()->only(['q', 'lomba', 'sah', 'berkas', 'bayar']);
  $onlyQualified = request()->boolean('sah');
  $hasAnyFilter = request()->filled('q') || request()->filled('lomba') || $onlyQualified || request()->filled('berkas') || request()->filled('bayar');
  $totalVerified = (int) ($summary['total_verified'] ?? $competitions->sum('verified_count'));
  $totalPaid = (int) ($summary['total_paid'] ?? $competitions->sum('paid_count'));
  $totalQualified = (int) ($summary['total_qualified'] ?? 0);
  $tabBaseParams = request()->only(['q', 'lomba']);
@endphp

<div class="admin-page-head">
  <div>
    <h1>Rekap Pelaksanaan</h1>
    <p class="admin-page-sub">Ringkasan pendaftar, verifikasi berkas, status pembayaran, dan sisa kuota seluruh cabang lomba.</p>
  </div>
  <div class="admin-page-actions">
    <a
      class="btn"
      href="{{ route('dashboard.ketua.export', array_merge($exportParams, ['format' => 'pdf'])) }}"
      data-sync-export="1"
      data-export-base="{{ route('dashboard.ketua.export') }}"
      data-export-format="pdf"
      target="_blank"
      rel="noopener"
    >
      Laporan PDF / Cetak
    </a>
  </div>
</div>

<div class="cards cards-4" style="margin-bottom:24px">
  <x-stat-card title="Total pendaftar" :value="$totalRegistrations" tone="brand" icon="users" :hint="$competitions->count().' kategori lomba'" />
  <x-stat-card title="Berkas terverifikasi" :value="$totalVerified" tone="success" icon="check" hint="Lolos pemeriksaan berkas" />
  <x-stat-card title="Pembayaran lunas" :value="$totalPaid" tone="success" icon="trophy" hint="Peserta terkonfirmasi" />
  <x-stat-card title="Pemasukan lunas" :value="'Rp'.number_format($pemasukan, 0, ',', '.')" tone="brand" icon="wallet" hint="Total dana terkumpul" />
</div>

<div class="panel">
  <div class="panel-head-row">
    <h2>Peserta per kategori</h2>
    <span class="group-pill">{{ $competitions->count() }} kategori lomba</span>
  </div>
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Cabang Lomba</th>
        <th class="col-num">Total Pendaftar</th>
        <th class="col-num">Terverifikasi</th>
        <th class="col-num">Lunas</th>
        <th style="width:190px">Sisa Kuota</th>
      </tr>
    </thead>
    <tbody>
      @forelse($competitions as $item)
        @php
          $usedSlot = (int) ($item->active_slot_count ?? 0);
          $hasQuota = $item->quota !== null && (int) $item->quota > 0;
          $sisaKuota = $hasQuota
            ? max(0, (int) $item->quota - $usedSlot).' / '.$item->quota
            : 'Tanpa batas';
          $fillPercent = $hasQuota ? min(100, (int) round(($usedSlot / (int) $item->quota) * 100)) : 0;
          $barClass = $fillPercent >= 100 ? 'is-full' : ($fillPercent >= 75 ? 'is-high' : '');
        @endphp
        <tr>
          <td><span class="cell-title">{{ $item->name }}</span></td>
          <td class="col-num">{{ $item->registrations_count }}</td>
          <td class="col-num">{{ $item->verified_count }}</td>
          <td class="col-num"><strong>{{ $item->paid_count }}</strong></td>
          <td>
            <div class="quota-cell">
              <span class="table-num" style="font-size:13px;font-weight:700">{{ $sisaKuota }}</span>
              @if($hasQuota)
                <div class="quota-bar" aria-hidden="true">
                  <div class="quota-bar-fill {{ $barClass }}" style="width: {{ $fillPercent }}%"></div>
                </div>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="5" class="table-empty">Belum ada kategori lomba.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>
</div>

<div id="daftar-peserta" class="panel table-anchor" style="margin-top:20px" data-async-table="1" data-export-keys="q,lomba,sah,berkas,bayar">
  <div class="panel-head-row">
    <h2>Daftar peserta (Read-Only)</h2>
    <span class="group-pill">{{ $registrations->total() }} data{{ $onlyQualified ? ' (Peserta Sah)' : '' }}</span>
  </div>

  <div class="group-tabs" role="tablist" aria-label="Filter cepat kelayakan peserta" style="margin-bottom:14px">
    <a href="{{ route('dashboard.ketua', $tabBaseParams) }}#daftar-peserta" class="group-tab {{ ! $onlyQualified ? 'active' : '' }}">
      Semua Pendaftar
      <span class="group-badge">{{ $totalRegistrations }}</span>
    </a>
    <a href="{{ route('dashboard.ketua', array_merge($tabBaseParams, ['sah' => 1])) }}#daftar-peserta" class="group-tab {{ $onlyQualified ? 'active' : '' }}">
      Peserta Sah (Terverifikasi &amp; Lunas)
      <span class="group-badge">{{ $totalQualified }}</span>
    </a>
  </div>

  <form method="GET" action="{{ route('dashboard.ketua') }}#daftar-peserta" class="filterbar" data-async="1">
    @if($onlyQualified)
      <input type="hidden" name="sah" value="1">
    @endif
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama peserta, tim, atau kode">
    <select name="lomba" aria-label="Filter kategori lomba">
      <option value="">Semua kategori</option>
      @foreach($competitions as $comp)
        @if((string) request('lomba') === (string) $comp->id)
          <option value="{{ $comp->id }}" selected>{{ $comp->name }}</option>
        @else
          <option value="{{ $comp->id }}">{{ $comp->name }}</option>
        @endif
      @endforeach
    </select>
    @if(! $onlyQualified)
      <select name="berkas" aria-label="Filter status berkas">
        <option value="">Semua status berkas</option>
        @foreach(\App\Enums\FileVerificationStatus::cases() as $fileStatus)
          @if(request('berkas') === $fileStatus->value)
            <option value="{{ $fileStatus->value }}" selected>Berkas: {{ $fileStatus->label() }}</option>
          @else
            <option value="{{ $fileStatus->value }}">Berkas: {{ $fileStatus->label() }}</option>
          @endif
        @endforeach
      </select>
      <select name="bayar" aria-label="Filter status pembayaran">
        <option value="">Semua status bayar</option>
        @foreach(\App\Enums\PaymentStatus::cases() as $payStatus)
          @if(request('bayar') === $payStatus->value)
            <option value="{{ $payStatus->value }}" selected>Bayar: {{ $payStatus->label() }}</option>
          @else
            <option value="{{ $payStatus->value }}">Bayar: {{ $payStatus->label() }}</option>
          @endif
        @endforeach
      </select>
    @endif
    <button type="submit" class="btn">Filter</button>
    @if($hasAnyFilter)
      <a href="{{ route('dashboard.ketua') }}#daftar-peserta" class="btn-outline">Reset</a>
    @endif
  </form>

  <x-table-wrapper>
    <thead>
      <tr>
        <th>Kode &amp; Peserta</th>
        <th>Cabang Lomba</th>
        <th class="col-status">Status Berkas</th>
        <th class="col-status">Status Pembayaran</th>
      </tr>
    </thead>
    <tbody>
      @forelse($registrations as $reg)
        <tr>
          <td>
            <span class="cell-title">{{ $reg->user->name }}</span>
            @if($reg->registration_code)
              <span class="cell-sub cell-mono">{{ $reg->registration_code }}</span>
            @endif
            @if($reg->team_name)
              <span class="cell-sub">Tim: {{ $reg->team_name }}</span>
            @endif
          </td>
          <td><span class="cell-title" style="font-weight:600">{{ $reg->competition->name }}</span></td>
          <td class="col-status"><x-status-badge :status="$reg->file_status" /></td>
          <td class="col-status"><x-status-badge :status="$reg->latestPaymentStatus()" /></td>
        </tr>
      @empty
        <tr><td colspan="4" class="table-empty">Tidak ada peserta yang cocok.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  <div class="admin-pagination">{{ $registrations->links() }}</div>
</div>
@endsection
