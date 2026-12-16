<div class="competition-list">
  @forelse($lomba as $item)
  <article class="competition-row">
    <div class="competition-icon">{{ strtoupper(substr($item->name,0,2)) }}</div>
    <div>
      <h2>{{ $item->name }}</h2>
      <p>{{ $item->min_members == $item->max_members ? $item->min_members.' peserta' : $item->min_members.'-'.$item->max_members.' peserta' }} • {{ $item->needs_artwork ? 'Unggah karya' : ($item->max_members == 1 ? 'Pendaftaran individu' : 'Pendaftaran tim') }}@if($item->registration_start || $item->registration_end) • Jadwal: {{ $item->registration_start?->format('d/m/Y') ?? 'Dibuka' }}–{{ $item->registration_end?->format('d/m/Y') ?? 'Selesai' }}@endif</p>
      @if($item->description)
      <p style="margin-top:4px">{{ \Illuminate\Support\Str::limit($item->description, 120) }}</p>
      @endif
    </div>
    <div class="fee"><span>{{ $item->max_members == 1 ? 'Biaya / peserta' : 'Biaya / tim' }}</span><strong>Rp{{ number_format($item->fee,0,',','.') }}</strong></div>
    <a class="btn" href="{{ route('lomba.show',$item) }}">Lihat kategori</a>
  </article>
  @empty
  <div class="panel">
    <h2>Belum ada lomba</h2>
    <p>Panitia belum membuka kategori lomba.</p>
  </div>
  @endforelse
</div>