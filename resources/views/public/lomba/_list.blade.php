<div class="competition-list">
  @forelse($lomba as $item)
    @php
      $kuotaPenuh = $item->quota !== null && (int) ($item->occupied_quota_count ?? 0) >= (int) $item->quota;
      $isFree = (int) $item->fee <= 0;
      $registeredId = ($registeredMap ?? [])[$item->id] ?? null;
    @endphp
    <article class="competition-row{{ $kuotaPenuh && ! $registeredId ? ' competition-row--full' : '' }}">
      <div class="competition-icon">{{ strtoupper(substr($item->name, 0, 2)) }}</div>
      <div>
        <h2>{{ $item->name }}</h2>
        <div class="competition-meta">
          @if($registeredId)
            <span class="status status-disetujui">Sudah terdaftar</span>
          @elseif($kuotaPenuh)
            <span class="status status-kuota-penuh">Kuota terpenuhi</span>
          @endif
          <span class="meta-chip">
            {{ $item->min_members == $item->max_members ? $item->min_members.' Peserta ' : $item->min_members.'–'.$item->max_members.' Peserta ' }}
          </span>
          <span class="meta-chip">
            {{ $item->max_members == 1 ? 'Pendaftaran Individu' : 'Pendaftaran Tim' }}
          </span>
          @if($item->needs_artwork)
            <span class="meta-chip">Wajib Unggah Karya</span>
          @endif
        </div>
        @if($item->description)
          <p>{{ \Illuminate\Support\Str::limit($item->description, 120) }}</p>
        @endif
      </div>
      <div class="fee">
        <span>{{ $item->max_members == 1 ? 'Biaya / Peserta' : 'Biaya / Tim' }}</span>
        <strong>{{ $isFree ? 'Gratis' : 'Rp'.number_format($item->fee, 0, ',', '.') }}</strong>
      </div>
      <a class="btn" href="{{ route('lomba.show', $item) }}">Lihat Kategori</a>
    </article>
  @empty
    <div class="panel">
      <h2>Belum ada lomba</h2>
      <p>Panitia belum membuka kategori lomba.</p>
    </div>
  @endforelse
</div>
