@extends('layouts.app')
@section('title', 'Formulir '.$lomba->name)
@section('isi')
<div class="content">
  <div class="page-head">
    <div>
      <p>Formulir pendaftaran</p>
      <h1>Daftar {{ $lomba->name }}</h1>
    </div>
  </div>

  <div class="detail-grid">
    <section class="panel">
      @if($errors->any())
        <div class="notice error" role="alert">
          {{ $errors->first('umum') ?: 'Periksa kolom di bawah. Berkas perlu dipilih ulang.' }}
        </div>
      @endif

      <form
        method="post"
        enctype="multipart/form-data"
        data-confirm="Pastikan seluruh data peserta dan berkas yang dipilih sudah benar. Kirim pendaftaran lomba sekarang?"
        data-confirm-title="Konfirmasi Pendaftaran Lomba"
        data-confirm-label="Ya, Kirim Pendaftaran"
      >
        @csrf
        <div class="form-grid">
          @if($lomba->max_members > 1)
            <div class="field full">
              <label for="team">Nama tim</label>
              <input id="team" name="team_name" value="{{ old('team_name') }}" required>
              @error('team_name')<p class="salah">{{ $message }}</p>@enderror
            </div>
          @endif

          @for($i = 0; $i < $lomba->max_members; $i++)
            <div class="field">
              <label for="n{{ $i }}">Nama peserta {{ $i + 1 }}{{ $i >= $lomba->min_members ? ' (opsional)' : '' }}</label>
              <input id="n{{ $i }}" name="nama[{{ $i }}]" value="{{ old('nama.'.$i) }}" @required($i < $lomba->min_members)>
              @error('nama.'.$i)<p class="salah">{{ $message }}</p>@enderror
            </div>
            <div class="field">
              <label for="k{{ $i }}">KTM peserta {{ $i + 1 }}</label>
              <input id="k{{ $i }}" type="file" name="ktm[{{ $i }}]" accept=".jpg,.jpeg,.png,.pdf" @required($i < $lomba->min_members)>
              @error('ktm.'.$i)<p class="salah">{{ $message }}</p>@enderror
            </div>
          @endfor

          @if($lomba->needs_artwork)
            <div class="field full">
              <label for="karya">Unggah karya (maksimal 10 MB)</label>
              <input id="karya" type="file" name="karya" accept=".jpg,.jpeg,.png,.pdf" required>
              @error('karya')<p class="salah">{{ $message }}</p>@enderror
            </div>
          @endif
        </div>

        <button type="submit" class="btn" style="margin-top:22px;width:100%">Kirim Pendaftaran</button>
      </form>
    </section>

    <aside class="panel summary-card">
      <h2>Ringkasan</h2>
      <p style="margin:0;color:var(--muted);font-weight:600">{{ $lomba->name }}</p>
      <strong class="price-display">Rp{{ number_format($lomba->fee, 0, ',', '.') }}</strong>
      <p style="color:var(--muted);font-size:14px;margin-bottom:18px">Tagihan dibuat setelah formulir dikirim. Tagihan berlaku 24 jam.</p>
      <a class="btn-outline" style="width:100%" href="{{ route('lomba.show', $lomba) }}">Kembali</a>
    </aside>
  </div>
</div>
@endsection
