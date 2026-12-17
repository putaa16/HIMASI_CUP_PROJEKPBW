@extends('layouts.app')
@section('title', 'Dashboard Bendahara')
@section('admin', '1')
@section('isi')
<h1>Monitoring Keuangan</h1>

<div class="cards cards-auto" style="margin-bottom:24px">
  <x-stat-card title="Total pemasukan (Lunas)" :value="'Rp'.number_format($counts['pemasukan'], 0, ',', '.')" />
  <x-stat-card title="Transaksi Lunas" :value="$counts['lunas']" />
  <x-stat-card title="Menunggu Bayar" :value="$counts['menunggu']" />
  <x-stat-card title="Gagal" :value="$counts['gagal']" />
  <x-stat-card title="Kedaluwarsa" :value="$counts['kedaluwarsa']" />
</div>

<div class="panel" style="margin-bottom:20px">
  <h2>Rekap Pemasukan per Cabang Lomba</h2>
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Cabang Lomba</th>
        <th>Lunas</th>
        <th>Menunggu</th>
        <th>Gagal</th>
        <th>Kedaluwarsa</th>
        <th>Total Pemasukan</th>
      </tr>
    </thead>
    <tbody>
      @forelse($rekapLomba as $row)
        <tr>
          <td><strong>{{ $row->name }}</strong></td>
          <td>{{ $row->lunas_count }}</td>
          <td>{{ $row->menunggu_count }}</td>
          <td>{{ $row->gagal_count }}</td>
          <td>{{ $row->kedaluwarsa_count }}</td>
          <td><strong>Rp{{ number_format($row->total_pemasukan, 0, ',', '.') }}</strong></td>
        </tr>
      @empty
        <tr><td colspan="6">Belum ada cabang lomba.</td></tr>
      @endforelse
    </tbody>
    @if($rekapLomba->isNotEmpty())
      <tfoot>
        <tr>
          <th>Total Keseluruhan</th>
          <th>{{ $rekapLomba->sum('lunas_count') }}</th>
          <th>{{ $rekapLomba->sum('menunggu_count') }}</th>
          <th>{{ $rekapLomba->sum('gagal_count') }}</th>
          <th>{{ $rekapLomba->sum('kedaluwarsa_count') }}</th>
          <th>Rp{{ number_format($rekapLomba->sum('total_pemasukan'), 0, ',', '.') }}</th>
        </tr>
      </tfoot>
    @endif
  </x-table-wrapper>
</div>

<div class="panel">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px">
    <h2 style="margin:0">Daftar Transaksi Pembayaran</h2>
    @php($exportParams = request()->only(['q', 'lomba', 'status']))
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn-outline" href="{{ route('dashboard.bendahara.export', array_merge($exportParams, ['format' => 'xls'])) }}">Ekspor Excel (.xls)</a>
      <a class="btn-outline" href="{{ route('dashboard.bendahara.export', array_merge($exportParams, ['format' => 'csv'])) }}">Ekspor CSV</a>
    </div>
  </div>

  <form method="GET" action="{{ route('dashboard.bendahara') }}" class="filterbar">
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
      <a href="{{ route('dashboard.bendahara') }}" class="btn-outline">Reset</a>
    @endif
  </form>

  @if($filteredSummary['has_filter'])
    <p style="margin:0 0 12px;color:var(--muted)">
      Menampilkan <strong>{{ $filteredSummary['count'] }}</strong> transaksi sesuai filter
      (pemasukan lunas terfilter: <strong>Rp{{ number_format($filteredSummary['lunas_total'], 0, ',', '.') }}</strong>).
    </p>
  @endif

  <x-table-wrapper>
    <thead>
      <tr>
        <th>Order ID &amp; Kode</th>
        <th>Peserta / Tim</th>
        <th>Cabang Lomba</th>
        <th>Nominal</th>
        <th>Metode &amp; Tanggal</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse($payments as $pay)
        <tr>
          <td>
            <strong>{{ $pay->order_id }}</strong>
            @if($pay->registration?->registration_code)
              <br><small style="color:var(--muted)">{{ $pay->registration->registration_code }}</small>
            @endif
          </td>
          <td>
            {{ $pay->registration?->user?->name ?? '-' }}
            @if($pay->registration?->team_name)
              <br><small style="color:var(--muted)">Tim: {{ $pay->registration->team_name }}</small>
            @endif
          </td>
          <td>{{ $pay->registration?->competition?->name ?? '-' }}</td>
          <td>Rp{{ number_format($pay->amount, 0, ',', '.') }}</td>
          <td>
            {{ $pay->payment_type ? strtoupper(str_replace('_', ' ', $pay->payment_type)) : '-' }}
            <br><small style="color:var(--muted)">{{ $pay->created_at->format('d/m/Y H:i') }}</small>
          </td>
          <td><x-status-badge :status="$pay->status" /></td>
        </tr>
      @empty
        <tr><td colspan="6">Tidak ada transaksi pembayaran yang cocok.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  <div style="margin-top:14px">{{ $payments->links() }}</div>
</div>
@endsection
