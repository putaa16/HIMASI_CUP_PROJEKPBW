@extends('layouts.app')
@section('title','Kelola Lomba')
@section('admin','1')
@section('isi')
<h1>Kelola Perlombaan</h1>
<x-alert />

<div class="panel" style="margin-bottom:18px">
  <h2>Tambah lomba</h2>
  <form method="post" action="{{ route('pengelola.lomba.store') }}" class="form-grid">
    @csrf
    <div class="field"><label>Nama</label><input name="name" value="{{ old('name') }}" required></div>
    <div class="field"><label>Slug</label><input name="slug" value="{{ old('slug') }}" placeholder="contoh-lomba" required></div>
    <div class="field"><label>Biaya (Rp)</label><input type="number" name="fee" value="{{ old('fee', 0) }}" min="0" required></div>
    <div class="field"><label>Kuota (kosongkan jika tanpa batas)</label><input type="number" name="quota" value="{{ old('quota') }}" min="1"></div>
    <div class="field"><label>Minimum peserta</label><input type="number" name="min_members" value="{{ old('min_members', 1) }}" min="1" max="12" required></div>
    <div class="field"><label>Maksimum peserta</label><input type="number" name="max_members" value="{{ old('max_members', 1) }}" min="1" max="12" required></div>
    <div class="field"><label>Tanggal buka pendaftaran</label><input type="date" name="registration_start" value="{{ old('registration_start') }}"></div>
    <div class="field"><label>Tanggal tutup pendaftaran</label><input type="date" name="registration_end" value="{{ old('registration_end') }}"></div>
    <div class="field full"><label>Tautan Grup WhatsApp (khusus peserta lunas)</label><input type="url" name="whatsapp_group_link" value="{{ old('whatsapp_group_link') }}" placeholder="https://chat.whatsapp.com/... (kosongkan untuk memakai link global)"></div>
    <div class="field full"><label>Deskripsi singkat</label><textarea name="description" placeholder="Gambaran umum cabang lomba untuk halaman publik">{{ old('description') }}</textarea></div>
    <div class="field full"><label>Ketentuan &amp; aturan</label><textarea name="rules" placeholder="Daftar persyaratan dan peraturan lomba">{{ old('rules') }}</textarea></div>
    <div class="field full"><label><input type="checkbox" name="needs_artwork" value="1" @checked(old('needs_artwork'))> Membutuhkan unggah karya desain</label></div>
    <div class="field full"><label><input type="checkbox" name="active" value="1" @checked(old('active', true))> Aktifkan pendaftaran</label></div>
    <div class="field full"><button type="submit" class="btn">Simpan lomba</button></div>
  </form>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Cabang Lomba</th>
          <th>Biaya &amp; Kuota</th>
          <th>Jadwal Pendaftaran</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      @forelse($lomba as $item)
        <tr>
          <td>
            <strong>{{ $item->name }}</strong>
            <br><small style="color:var(--muted)">/{{ $item->slug }} • {{ $item->min_members }}–{{ $item->max_members }} orang{{ $item->needs_artwork ? ' • Wajib karya' : '' }}</small>
            @if($item->description)
              <br><small style="color:var(--muted)">{{ \Illuminate\Support\Str::limit($item->description, 90) }}</small>
            @endif
            @if($item->whatsapp_group_link)
              <br><small style="color:var(--success)">Link grup WA khusus terpasang</small>
            @endif
          </td>
          <td>
            <strong>Rp{{ number_format($item->fee,0,',','.') }}</strong>
            <br><small style="color:var(--muted)">Terdaftar: {{ $item->registrations_count ?? 0 }}{{ $item->quota ? ' / '.$item->quota : ' (tanpa batas)' }}</small>
          </td>
          <td>
            @if($item->registration_start || $item->registration_end)
              <small>
                {{ $item->registration_start ? $item->registration_start->format('d/m/Y') : 'Sekarang' }}
                –
                {{ $item->registration_end ? $item->registration_end->format('d/m/Y') : 'Mengikuti global' }}
              </small>
            @else
              <small style="color:var(--muted)">Mengikuti jadwal global</small>
            @endif
          </td>
          <td>
            <x-status-badge :status="$item->active ? 'aktif' : 'nonaktif'" />
          </td>
          <td>
            <details style="margin-bottom:8px">
              <summary class="btn-outline" style="min-height:36px;padding:6px 12px;cursor:pointer">Edit</summary>
              <form method="post" action="{{ route('pengelola.lomba.update', $item) }}" class="form-grid" style="margin-top:10px;min-width:300px">
                @csrf @method('PUT')
                <div class="field"><label>Nama</label><input name="name" value="{{ $item->name }}" required></div>
                <div class="field"><label>Slug</label><input name="slug" value="{{ $item->slug }}" required></div>
                <div class="field"><label>Biaya (Rp)</label><input type="number" name="fee" value="{{ $item->fee }}" min="0" required></div>
                <div class="field"><label>Kuota</label><input type="number" name="quota" value="{{ $item->quota }}" min="1"></div>
                <div class="field"><label>Min. peserta</label><input type="number" name="min_members" value="{{ $item->min_members }}" min="1" max="12" required></div>
                <div class="field"><label>Maks. peserta</label><input type="number" name="max_members" value="{{ $item->max_members }}" min="1" max="12" required></div>
                <div class="field"><label>Buka pendaftaran</label><input type="date" name="registration_start" value="{{ $item->registration_start?->format('Y-m-d') }}"></div>
                <div class="field"><label>Tutup pendaftaran</label><input type="date" name="registration_end" value="{{ $item->registration_end?->format('Y-m-d') }}"></div>
                <div class="field full"><label>Tautan Grup WhatsApp</label><input type="url" name="whatsapp_group_link" value="{{ $item->whatsapp_group_link }}" placeholder="https://chat.whatsapp.com/..."></div>
                <div class="field full"><label>Deskripsi</label><textarea name="description">{{ $item->description }}</textarea></div>
                <div class="field full"><label>Ketentuan</label><textarea name="rules">{{ $item->rules }}</textarea></div>
                <div class="field full"><label><input type="checkbox" name="needs_artwork" value="1" @checked($item->needs_artwork)> Membutuhkan karya desain</label></div>
                <div class="field full"><label><input type="checkbox" name="active" value="1" @checked($item->active)> Aktifkan pendaftaran</label></div>
                <div class="field full"><button type="submit" class="btn">Simpan perubahan</button></div>
              </form>
            </details>

            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <form method="post" action="{{ route('pengelola.lomba.toggle', $item) }}">
                @csrf
                <button type="submit" class="btn-outline" style="min-height:36px;padding:6px 12px">{{ $item->active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
              </form>
              @if(($item->registrations_count ?? 0) === 0)
                <form method="post" action="{{ route('pengelola.lomba.hapus', $item) }}" onsubmit="return confirm('Hapus lomba ini?')">
                  @csrf @method('DELETE')
                  <button type="submit" class="btn-danger confirm-delete" style="min-height:36px;padding:6px 12px">Hapus</button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="5">Belum ada lomba.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div style="margin-top:14px">{{ $lomba->links() }}</div>
</div>
@endsection
