<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Laporan Pelaksanaan HIMASI-Cup | Ketua Pelaksana</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --ink: #0f172a;
      --muted: #475569;
      --line: #cbd5e1;
      --brand: #1e3a8a;
      --accent: #dc2626;
      --soft: #f8fafc;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      padding: 24px;
      background: #e2e8f0;
      color: var(--ink);
      font: 400 13px/1.5 'Plus Jakarta Sans', system-ui, sans-serif;
    }

    .toolbar {
      max-width: 920px;
      margin: 0 auto 16px;
      padding: 12px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      background: #ffffff;
      border: 1px solid var(--line);
      border-radius: 10px;
    }

    .toolbar-actions {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .btn, .btn-outline {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 8px 14px;
      border-radius: 8px;
      font: 700 13px/1 'Plus Jakarta Sans', sans-serif;
      text-decoration: none;
      cursor: pointer;
    }

    .btn {
      border: 1px solid var(--brand);
      background: var(--brand);
      color: #ffffff;
    }

    .btn-outline {
      border: 1px solid var(--line);
      background: #ffffff;
      color: var(--ink);
    }

    .sheet {
      max-width: 920px;
      margin: 0 auto;
      padding: 36px 40px;
      background: #ffffff;
      border-radius: 10px;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
    }

    .letterhead {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding-bottom: 16px;
      margin-bottom: 20px;
      border-bottom: 3px solid var(--brand);
    }

    .brand-left {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .brand-left img {
      width: 54px;
      height: 54px;
      object-fit: contain;
      border-radius: 8px;
      border: 1px solid var(--line);
    }

    .letterhead h1 {
      margin: 0;
      font: 800 20px/1.2 'Plus Jakarta Sans', sans-serif;
      color: var(--brand);
    }

    .letterhead p {
      margin: 3px 0 0;
      color: var(--muted);
      font-size: 12.5px;
    }

    .meta-right {
      text-align: right;
      font-size: 12px;
      color: var(--muted);
      line-height: 1.55;
    }

    .filter-banner {
      margin-bottom: 18px;
      padding: 8px 12px;
      background: #eff6ff;
      border: 1px solid #bfdbfe;
      border-radius: 6px;
      font-size: 12px;
      color: #1e40af;
    }

    .summary-grid {
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 10px;
      margin-bottom: 24px;
    }

    .summary-box {
      padding: 10px 12px;
      border: 1px solid var(--line);
      border-radius: 8px;
      background: var(--soft);
    }

    .summary-box span {
      display: block;
      font-size: 11px;
      font-weight: 700;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .summary-box strong {
      display: block;
      margin-top: 4px;
      font-size: 17px;
      font-weight: 800;
      color: var(--ink);
    }

    h2 {
      margin: 22px 0 10px;
      font: 800 15px/1.3 'Plus Jakarta Sans', sans-serif;
      color: var(--brand);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 18px;
      font-size: 12px;
    }

    th, td {
      padding: 7px 9px;
      border: 1px solid var(--line);
      text-align: left;
      vertical-align: top;
    }

    th {
      background: #f1f5f9;
      font-weight: 700;
      color: var(--ink);
    }

    tfoot th {
      background: #e2e8f0;
    }

    .num {
      text-align: right;
      font-family: 'JetBrains Mono', monospace;
    }

    .mono {
      font-family: 'JetBrains Mono', monospace;
      font-size: 11px;
    }

    .badge {
      display: inline-block;
      padding: 2px 7px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      background: #f1f5f9;
      color: #334155;
    }

    .badge.ok {
      background: #dcfce7;
      color: #166534;
    }

    .badge.warn {
      background: #fef3c7;
      color: #92400e;
    }

    .badge.err {
      background: #fee2e2;
      color: #991b1b;
    }

    .sign-block {
      margin-top: 34px;
      display: flex;
      justify-content: flex-end;
    }

    .sign-box {
      width: 240px;
      text-align: center;
      font-size: 12.5px;
    }

    .sign-space {
      height: 64px;
    }

    .sign-name {
      font-weight: 800;
      border-top: 1px solid var(--ink);
      padding-top: 6px;
    }

    @page {
      size: A4 portrait;
      margin: 14mm;
    }

    @media print {
      body {
        padding: 0;
        background: #ffffff;
      }

      .toolbar {
        display: none !important;
      }

      .sheet {
        max-width: none;
        padding: 0;
        border-radius: 0;
        box-shadow: none;
      }

      tr {
        break-inside: avoid;
      }
    }

    @media (max-width: 720px) {
      .summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .letterhead {
        flex-direction: column;
        align-items: flex-start;
      }

      .meta-right {
        text-align: left;
      }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <span style="font-weight:700;color:var(--muted)">Pratinjau Laporan PDF — Ketua Pelaksana</span>
    <div class="toolbar-actions">
      <a class="btn-outline" href="{{ route('dashboard.ketua', $exportParams) }}">← Kembali</a>
      <a class="btn-outline" href="{{ route('dashboard.ketua.export', array_merge($exportParams, ['format' => 'xls'])) }}">Unduh Excel (.xls)</a>
      <button type="button" class="btn" id="btn-print-pdf">Cetak / Simpan PDF</button>
    </div>
  </div>

  <main class="sheet">
    <header class="letterhead">
      <div class="brand-left">
        <img src="{{ asset('images/logo-himasi.jpg') }}" alt="Logo HIMASI">
        <div>
          <h1>Laporan Pelaksanaan HIMASI-Cup</h1>
          <p>Himpunan Mahasiswa Sistem Informasi — Rekapitulasi Pendaftaran &amp; Kuota</p>
        </div>
      </div>
      <div class="meta-right">
        <div><strong>Dicetak:</strong> {{ $printedAt->format('d/m/Y H:i') }} WIB</div>
        <div><strong>Oleh:</strong> {{ $printedBy }}</div>
        @if(! empty($schedule['event_date']))
          <div><strong>Tanggal Acara:</strong> {{ \Illuminate\Support\Carbon::parse($schedule['event_date'])->format('d/m/Y') }}</div>
        @endif
      </div>
    </header>

    @if($filterLabel)
      <div class="filter-banner">
        <strong>Filter aktif pada daftar peserta:</strong> {{ $filterLabel }}
      </div>
    @endif

    <section class="summary-grid" aria-label="Ringkasan pelaksanaan">
      <div class="summary-box">
        <span>Total Pendaftar</span>
        <strong>{{ $summary['total_registrations'] }}</strong>
      </div>
      <div class="summary-box">
        <span>Cabang Lomba</span>
        <strong>{{ $summary['total_competitions'] }}</strong>
      </div>
      <div class="summary-box">
        <span>Terverifikasi</span>
        <strong>{{ $summary['total_verified'] }}</strong>
      </div>
      <div class="summary-box">
        <span>Lunas</span>
        <strong>{{ $summary['total_paid'] }}</strong>
      </div>
      <div class="summary-box">
        <span>Pemasukan Lunas</span>
        <strong>Rp{{ number_format($summary['pemasukan'], 0, ',', '.') }}</strong>
      </div>
    </section>

    <h2>1. Rekap Peserta &amp; Kuota per Cabang Lomba</h2>
    <table>
      <thead>
        <tr>
          <th style="width:36px">No</th>
          <th>Cabang Lomba</th>
          <th class="num">Total Pendaftar</th>
          <th class="num">Terverifikasi</th>
          <th class="num">Lunas</th>
          <th class="num">Sisa Kuota</th>
        </tr>
      </thead>
      <tbody>
        @forelse($competitions as $index => $item)
          @php
            $sisaKuota = $item->quota !== null
              ? max(0, (int) $item->quota - (int) ($item->active_slot_count ?? 0)).' / '.$item->quota
              : 'Tanpa batas';
          @endphp
          <tr>
            <td class="num">{{ $index + 1 }}</td>
            <td><strong>{{ $item->name }}</strong></td>
            <td class="num">{{ $item->registrations_count }}</td>
            <td class="num">{{ $item->verified_count }}</td>
            <td class="num">{{ $item->paid_count }}</td>
            <td class="num">{{ $sisaKuota }}</td>
          </tr>
        @empty
          <tr><td colspan="6">Belum ada cabang lomba.</td></tr>
        @endforelse
      </tbody>
      @if($competitions->isNotEmpty())
        <tfoot>
          <tr>
            <th colspan="2">Total Keseluruhan</th>
            <th class="num">{{ $competitions->sum('registrations_count') }}</th>
            <th class="num">{{ $summary['total_verified'] }}</th>
            <th class="num">{{ $summary['total_paid'] }}</th>
            <th class="num">-</th>
          </tr>
        </tfoot>
      @endif
    </table>

    <h2>2. Daftar Peserta Terdaftar ({{ $registrations->count() }} data)</h2>
    <table>
      <thead>
        <tr>
          <th style="width:34px">No</th>
          <th>Kode &amp; Peserta</th>
          <th>Cabang Lomba</th>
          <th>Anggota Tim</th>
          <th>Berkas</th>
          <th>Pembayaran</th>
          <th>Tanggal</th>
        </tr>
      </thead>
      <tbody>
        @forelse($registrations as $index => $reg)
          @php
            $payStatus = $reg->latestPaymentStatus();
            $fileClass = match ($reg->file_status) {
                'disetujui' => 'ok',
                'ditolak' => 'err',
                default => 'warn',
            };
            $payClass = match ($payStatus) {
                'lunas' => 'ok',
                'gagal', 'kedaluwarsa' => 'err',
                default => 'warn',
            };
            $memberNames = $reg->members->pluck('name')->filter()->implode(', ');
          @endphp
          <tr>
            <td class="num">{{ $index + 1 }}</td>
            <td>
              <strong>{{ $reg->user?->name ?? '-' }}</strong>
              @if($reg->registration_code)
                <br><span class="mono">{{ $reg->registration_code }}</span>
              @endif
              @if($reg->team_name)
                <br><span style="color:var(--muted)">Tim: {{ $reg->team_name }}</span>
              @endif
            </td>
            <td>{{ $reg->competition?->name ?? '-' }}</td>
            <td>{{ $memberNames !== '' ? $memberNames : '-' }}</td>
            <td><span class="badge {{ $fileClass }}">{{ ucfirst((string) $reg->file_status) }}</span></td>
            <td><span class="badge {{ $payClass }}">{{ ucfirst((string) $payStatus) }}</span></td>
            <td class="mono">{{ $reg->created_at?->timezone('Asia/Jakarta')->format('d/m/Y') ?? '-' }}</td>
          </tr>
        @empty
          <tr><td colspan="7">Tidak ada peserta yang sesuai dengan filter.</td></tr>
        @endforelse
      </tbody>
    </table>

    <div class="sign-block">
      <div class="sign-box">
        <div>Mengetahui,</div>
        <div>Ketua Pelaksana HIMASI-Cup</div>
        <div class="sign-space"></div>
        <div class="sign-name">{{ $printedBy }}</div>
      </div>
    </div>
  </main>

  <script>
    document.getElementById('btn-print-pdf')?.addEventListener('click', () => window.print());
  </script>
</body>
</html>
