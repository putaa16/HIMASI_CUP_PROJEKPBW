<div class="competition-list">
  @forelse($lomba as $item)
    @php
      $kuotaPenuh = $item->quota !== null && (int) ($item->occupied_quota_count ?? 0) >= (int) $item->quota;
    @endphp
    <article class="competition-row{{ $kuotaPenuh ? ' competition-row--full' : '' }}">
      <div class="competition-icon">{{ strtoupper(substr($item->name, 0, 2)) }}</div>
      <div>
        <h2>{{ $item->name }}</h2>
        <div class="competition-meta">
          @if($kuotaPenuh)
            <span class="status status-kuota-penuh">Kuota terpenuhi</span>
          @endif
          <span class="meta-chip">
            {{ $item->min_members == $item->max_members ? $item->min_members.' peserta' : $item->min_members.'-'.$item->max_members.' peserta' }}
          </span>
          <span class="meta-chip">
            {{ $item->needs_artwork ? 'Unggah karya' : ($item->max_members == 1 ? 'Pendaftaran individu' : 'Pendaftaran tim') }}
          </span>
          @if($item->registration_start || $item->registration_end)
            <span class="meta-chip">
              Jadwal: {{ $item->registration_start?->format('d/m/Y') ?? 'Dibuka' }}–{{ $item->registration_end?->format('d/m/Y') ?? 'Selesai' }}
            </span>
          @endif
        </div>
        @if($item->description)
          <p>{{ \Illuminate\Support\Str::limit($item->description, 120) }}</p>
        @endif
      </div>
      <div class="fee">
        <span>{{ $item->max_members == 1 ? 'Biaya / peserta' : 'Biaya / tim' }}</span>
        <strong>Rp{{ number_format($item->fee, 0, ',', '.') }}</strong>
      </div>
      <a class="btn" href="{{ route('lomba.show', $item) }}">Lihat kategori</a>
    </article>
  @empty
    <div class="panel">
      <h2>Belum ada lomba</h2>
      <p>Panitia belum membuka kategori lomba.</p>
    </div>
  @endforelse
</div>
