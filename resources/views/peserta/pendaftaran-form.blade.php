@extends('layouts.app')
@section('title', 'Formulir '.$lomba->name)
@section('isi')
@php
  $isTeam = $lomba->max_members > 1;
  $isFree = (int) $lomba->fee <= 0;
  $memberRange = $lomba->min_members == $lomba->max_members
    ? $lomba->min_members.' orang'
    : $lomba->min_members.'–'.$lomba->max_members.' orang';
@endphp
<div class="content">
  <div class="page-head">
    <div>
      <p>Formulir pendaftaran</p>
      <h1>Daftar {{ $lomba->name }}</h1>
    </div>
    <a class="btn-outline" href="{{ route('lomba.show', $lomba) }}">← Kembali ke Detail</a>
  </div>

  <div class="detail-grid">
    <section class="panel">
      @if($errors->any())
        <div class="notice error" role="alert">
          {{ $errors->first('umum') ?: 'Periksa kembali kolom yang ditandai merah. Berkas perlu dipilih ulang.' }}
        </div>
      @endif

      <form
        method="post"
        enctype="multipart/form-data"
        class="reg-form-stack"
        data-confirm="Pastikan seluruh data peserta dan berkas yang dipilih sudah benar. Kirim pendaftaran lomba sekarang?"
        data-confirm-title="Konfirmasi Pendaftaran Lomba"
        data-confirm-label="Ya, Kirim Pendaftaran"
      >
        @csrf

        @if($isTeam)
          <div class="reg-section-block">
            <div class="reg-section-head">
              <h2>Identitas Tim</h2>
              <span class="reg-pill is-required">Wajib</span>
            </div>
            <div class="field">
              <label for="team">Nama tim</label>
              <input
                id="team"
                name="team_name"
                value="{{ old('team_name') }}"
                maxlength="60"
                placeholder="Masukkan nama tim Anda"
                data-required-msg="Masukkan nama tim Anda."
                required
              >
              @error('team_name')<p class="salah">{{ $message }}</p>@enderror
            </div>
          </div>
        @endif

        <div class="reg-section-block">
          <div class="reg-section-head">
            <h2>Data &amp; Berkas Peserta</h2>
            <span class="field-hint" style="margin:0">Format KTM: JPG, PNG, atau PDF (maks. 2 MB)</span>
          </div>

          <div class="member-card-list">
            @for($i = 0; $i < $lomba->max_members; $i++)
              @php
                $isRequiredMember = $i < $lomba->min_members;
              @endphp
              <div class="member-card">
                <div class="member-card-head">
                  <strong>Peserta {{ $i + 1 }}</strong>
                  <span class="reg-pill {{ $isRequiredMember ? 'is-required' : '' }}">
                    {{ $isRequiredMember ? 'Wajib' : 'Opsional' }}
                  </span>
                </div>
                <div class="form-grid">
                  <div class="field">
                    <label for="n{{ $i }}">Nama lengkap</label>
                    <input
                      id="n{{ $i }}"
                      name="nama[{{ $i }}]"
                      value="{{ old('nama.'.$i) }}"
                      maxlength="100"
                      placeholder="Nama lengkap sesuai KTM"
                      data-required-msg="Masukkan nama lengkap peserta {{ $i + 1 }}."
                      @required($isRequiredMember)
                    >
                    @error('nama.'.$i)<p class="salah">{{ $message }}</p>@enderror
                  </div>
                  <div class="field">
                    <label for="k{{ $i }}">Berkas KTM (maks. 2 MB)</label>
                    <input
                      id="k{{ $i }}"
                      type="file"
                      name="ktm[{{ $i }}]"
                      accept=".jpg,.jpeg,.png,.pdf"
                      data-max-kb="2048"
                      data-max-label="KTM"
                      data-required-msg="Pilih berkas KTM peserta {{ $i + 1 }} (JPG, PNG, atau PDF)."
                      @required($isRequiredMember)
                    >
                    @error('ktm.'.$i)<p class="salah">{{ $message }}</p>@enderror
                  </div>
                </div>
              </div>
            @endfor
          </div>
        </div>

        @if($lomba->needs_artwork)
          <div class="reg-section-block">
            <div class="reg-section-head">
              <h2>Unggah Karya Desain</h2>
              <span class="reg-pill is-required">Wajib</span>
            </div>
            <div class="member-card">
              <div class="field">
                <label for="karya">Berkas karya desain (maks. 10 MB)</label>
                <input
                  id="karya"
                  type="file"
                  name="karya"
                  accept=".jpg,.jpeg,.png,.pdf"
                  data-max-kb="10240"
                  data-max-label="karya desain"
                  data-required-msg="Pilih berkas karya desain (JPG, PNG, atau PDF)."
                  required
                >
                <p class="field-hint">Format yang diterima: JPG, PNG, atau PDF dengan ukuran maksimal 10 MB.</p>
                @error('karya')<p class="salah">{{ $message }}</p>@enderror
              </div>
            </div>
          </div>
        @endif

        <div class="form-footer-actions" style="margin-top:4px">
          <a class="btn-outline" href="{{ route('lomba.show', $lomba) }}">Batal</a>
          <button type="submit" class="btn">Kirim Pendaftaran</button>
        </div>
      </form>
    </section>

    <aside class="panel summary-card">
      <p class="summary-eyebrow">Ringkasan pendaftaran</p>
      <p class="summary-comp-name">{{ $lomba->name }}</p>
      <strong class="price-display">{{ $isFree ? 'Gratis' : 'Rp'.number_format($lomba->fee, 0, ',', '.') }}</strong>
      <p class="summary-sub">{{ $isFree ? 'Pendaftaran langsung berstatus lunas' : 'Tagihan dibuat otomatis setelah dikirim' }}</p>

      <div class="info-list">
        <div class="info-list-row">
          <span>Jumlah peserta</span>
          <strong>{{ $memberRange }}</strong>
        </div>
        <div class="info-list-row">
          <span>Batas pembayaran</span>
          <strong>{{ $isFree ? 'Tidak perlu bayar' : '24 jam' }}</strong>
        </div>
        <div class="info-list-row">
          <span>Berkas wajib</span>
          <strong>{{ $lomba->needs_artwork ? 'KTM & Karya' : 'KTM Peserta' }}</strong>
        </div>
      </div>

      <p class="field-hint" style="margin:0 0 16px">
        Pastikan nama peserta sesuai dengan Kartu Tanda Mahasiswa (KTM) yang diunggah agar verifikasi panitia berjalan lancar.
      </p>

      <a class="btn-outline" style="width:100%" href="{{ route('lomba.show', $lomba) }}">Lihat Detail Lomba</a>
    </aside>
  </div>
</div>
@endsection
