@extends('layouts.app')
@php
  $isEdit = $lomba !== null;
  $initialFeeRaw = old('fee', $lomba?->fee);
  $initialFeeDigits = preg_replace('/\D+/', '', (string) ($initialFeeRaw ?? ''));
  $feeType = old('fee_type');
  if (! in_array($feeType, ['gratis', 'berbayar'], true)) {
    $feeType = ($isEdit && (int) ($lomba->fee ?? 0) === 0) ? 'gratis' : 'berbayar';
  }
  $initialPaidDisplay = ($feeType === 'berbayar' && $initialFeeDigits !== '' && (int) $initialFeeDigits > 0)
    ? $initialFeeDigits
    : '';
  $globalOpenLabel = filled($globalSchedule['registration_open'] ?? null)
    ? \Illuminate\Support\Carbon::parse($globalSchedule['registration_open'])->format('d/m/Y')
    : 'Langsung dibuka';
  $globalDeadlineLabel = filled($globalSchedule['deadline'] ?? null)
    ? \Illuminate\Support\Carbon::parse($globalSchedule['deadline'])->format('d/m/Y')
    : 'Belum diatur';
  $globalEventLabel = filled($globalSchedule['event_date'] ?? null)
    ? \Illuminate\Support\Carbon::parse($globalSchedule['event_date'])->format('d/m/Y')
    : 'Belum diatur';
@endphp
@section('title', $isEdit ? 'Edit Lomba — '.$lomba->name : 'Tambah Lomba')
@section('admin', '1')
@section('isi')
<div class="admin-page-head">
  <div>
    <h1>{{ $isEdit ? 'Edit Cabang Lomba' : 'Tambah Cabang Lomba' }}</h1>
    <p class="admin-page-sub">
      {{ $isEdit ? 'Perbarui detail, kuota, biaya, atau ketentuan cabang '.$lomba->name.'. Jadwal pendaftaran otomatis mengikuti periode global.' : 'Lengkapi informasi cabang perlombaan baru. Jadwal pendaftaran otomatis mengikuti periode global yang diatur Super Admin.' }}
    </p>
  </div>
  <a href="{{ route('pengelola.lomba') }}" class="btn-outline">← Kembali ke Daftar Lomba</a>
</div>

<x-alert />

<div class="panel">
  <form
    method="post"
    action="{{ $isEdit ? route('pengelola.lomba.update', $lomba) : route('pengelola.lomba.store') }}"
    class="form-grid"
    @if($isEdit)
      data-confirm="Simpan perubahan data cabang lomba {{ $lomba->name }}?"
      data-confirm-title="Konfirmasi Simpan Perubahan"
      data-confirm-label="Ya, Simpan"
    @endif
  >
    @csrf
    @if($isEdit)
      @method('PUT')
    @endif

    <div class="field">
      <label for="lomba-name">Nama Cabang Lomba</label>
      <input id="lomba-name" name="name" value="{{ old('name', $lomba?->name) }}" maxlength="100" placeholder="Contoh: UI/UX Design" required>
      @error('name')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="lomba-slug">Slug URL</label>
      <input
        id="lomba-slug"
        name="slug"
        value="{{ old('slug', $lomba?->slug) }}"
        pattern="[a-z0-9-]+"
        maxlength="100"
        data-validity-msg="Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-)."
        placeholder="contoh-lomba"
        required
      >
      <p class="field-hint">Hanya huruf kecil, angka, dan tanda hubung (-). Digunakan pada alamat `/lomba/slug`.</p>
      @error('slug')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label>Jenis Biaya Pendaftaran</label>
      <div class="fee-mode-toggle" role="radiogroup" aria-label="Jenis biaya pendaftaran">
        <label class="fee-mode-option {{ $feeType === 'berbayar' ? 'is-active' : '' }}">
          <input type="radio" name="fee_type" value="berbayar" @checked($feeType === 'berbayar')>
          <span>Berbayar</span>
        </label>
        <label class="fee-mode-option {{ $feeType === 'gratis' ? 'is-active' : '' }}">
          <input type="radio" name="fee_type" value="gratis" @checked($feeType === 'gratis')>
          <span>Gratis (Rp0)</span>
        </label>
      </div>
      <p class="field-hint">Pilih <strong>Gratis</strong> jika bebas biaya, atau <strong>Berbayar</strong> untuk mengisi nominal.</p>
      @error('fee_type')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="lomba-fee">Nominal Biaya Pendaftaran (Rp)</label>
      <div id="lomba-fee-paid-wrap" @if($feeType === 'gratis') hidden @endif>
        <input
          id="lomba-fee"
          type="text"
          inputmode="numeric"
          value="{{ $initialPaidDisplay }}"
          placeholder="Contoh: 25.000"
          aria-describedby="lomba-fee-hint"
          data-required-msg="Nominal biaya pendaftaran wajib diisi untuk lomba berbayar."
          @if($feeType === 'gratis') disabled @else required @endif
        >
        <p id="lomba-fee-hint" class="field-hint">Wajib diisi minimal Rp1. Pemisah ribuan ditambahkan otomatis.</p>
      </div>
      <div id="lomba-fee-free-box" class="fee-free-box" @if($feeType !== 'gratis') hidden @endif>
        <strong>Rp0 - Gratis</strong>
        <span>Peserta langsung tercatat lunas tanpa proses pembayaran.</span>
      </div>
      <input id="lomba-fee-value" type="hidden" name="fee" value="{{ $feeType === 'gratis' ? 0 : $initialPaidDisplay }}">
      @error('fee')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="lomba-min">Minimum Peserta per Pendaftaran</label>
      <input id="lomba-min" type="number" name="min_members" value="{{ old('min_members', $lomba?->min_members ?? 1) }}" min="1" max="12" required>
      @error('min_members')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="lomba-max">Maksimum Peserta per Pendaftaran</label>
      <input id="lomba-max" type="number" name="max_members" value="{{ old('max_members', $lomba?->max_members ?? 1) }}" min="1" max="12" required>
      @error('max_members')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field full">
      <label for="lomba-quota">Kuota Maksimal (kosongkan jika tanpa batas)</label>
      <input id="lomba-quota" type="number" name="quota" value="{{ old('quota', $lomba?->quota) }}" min="1" placeholder="Tanpa batas">
      @error('quota')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field full">
      <label>Jadwal Pendaftaran (Mengikuti Periode Global)</label>
      <div class="otp-box" style="margin:0">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
          <div style="font-size:13.5px;line-height:1.6;color:var(--ink)">
            <strong>Buka:</strong> {{ $globalOpenLabel }}
            &nbsp;•&nbsp;
            <strong>Batas Pendaftaran:</strong> {{ $globalDeadlineLabel }}
            &nbsp;•&nbsp;
            <strong>Tanggal Acara:</strong> {{ $globalEventLabel }}
          </div>
          @if(auth()->user()?->hasRole('super_admin'))
            <a href="{{ route('pengelola.kontak') }}" style="font-size:13px;font-weight:700;color:var(--brand);white-space:nowrap">Ubah di Kelola Pengaturan →</a>
          @endif
        </div>
        <p class="field-hint" style="margin:6px 0 0">
          Jadwal seluruh cabang lomba dikelola terpusat oleh Super Admin agar tetap seragam dengan periode acara global.
        </p>
      </div>
    </div>

    <div class="field full">
      <label for="lomba-wa">Tautan Grup WhatsApp (khusus peserta lunas)</label>
      <input
        id="lomba-wa"
        type="url"
        name="whatsapp_group_link"
        value="{{ old('whatsapp_group_link', $lomba?->whatsapp_group_link) }}"
        placeholder="https://chat.whatsapp.com/... (kosongkan untuk memakai link global)"
      >
      @error('whatsapp_group_link')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field full">
      <label for="lomba-desc">Deskripsi Singkat</label>
      <textarea id="lomba-desc" name="description" rows="3" placeholder="Gambaran umum cabang lomba untuk halaman publik">{{ old('description', $lomba?->description) }}</textarea>
      @error('description')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field full">
      <label for="lomba-rules">Ketentuan &amp; Aturan Lomba</label>
      <textarea id="lomba-rules" name="rules" rows="6" placeholder="Daftar persyaratan, mekanisme, dan peraturan cabang lomba">{{ old('rules', $lomba?->rules) }}</textarea>
      @error('rules')<p class="salah">{{ $message }}</p>@enderror
    </div>

    <div class="field full">
      <label style="display:inline-flex;align-items:center;cursor:pointer">
        <input type="checkbox" name="needs_artwork" value="1" @checked(old('needs_artwork', $lomba?->needs_artwork ?? false))>
        <span>Membutuhkan unggah karya desain saat mendaftar</span>
      </label>
    </div>

    <div class="field full">
      <label style="display:inline-flex;align-items:center;cursor:pointer">
        <input type="checkbox" name="active" value="1" @checked(old('active', $lomba?->active ?? true))>
        <span>Aktifkan pendaftaran cabang lomba ini</span>
      </label>
    </div>

    <div class="field full form-footer-actions">
      <a href="{{ route('pengelola.lomba') }}" class="btn-outline">Batal</a>
      <button type="submit" class="btn">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Lomba Baru' }}</button>
    </div>
  </form>
</div>
@endsection
@section('scripts')
<script>
  (() => {
    const feeInput = document.getElementById('lomba-fee');
    const feeValue = document.getElementById('lomba-fee-value');
    const paidWrap = document.getElementById('lomba-fee-paid-wrap');
    const freeBox = document.getElementById('lomba-fee-free-box');
    const modeRadios = Array.from(document.querySelectorAll('input[name="fee_type"]'));

    if (!feeInput || !feeValue || modeRadios.length === 0) {
      return;
    }

    let lastPaidDigits = feeInput.value.replace(/\D/g, '');
    if (Number(lastPaidDigits) <= 0) {
      lastPaidDigits = '';
    }

    const currentMode = () => modeRadios.find((radio) => radio.checked)?.value || 'berbayar';

    const validatePaidFee = (digits) => {
      if (currentMode() !== 'berbayar') {
        feeInput.setCustomValidity('');
        return;
      }

      if (digits === '') {
        feeInput.setCustomValidity('Nominal biaya pendaftaran wajib diisi untuk lomba berbayar.');
      } else if (Number(digits) < 1) {
        feeInput.setCustomValidity('Nominal biaya pendaftaran untuk lomba berbayar minimal Rp1.');
      } else {
        feeInput.setCustomValidity('');
      }
    };

    const formatFee = () => {
      const cursor = feeInput.selectionStart ?? feeInput.value.length;
      const digitsBeforeCursor = feeInput.value.slice(0, cursor).replace(/\D/g, '').length;
      const rawDigits = feeInput.value.replace(/\D/g, '');
      const normalizedDigits = rawDigits.replace(/^0+(?=\d)/, '');
      const formatted = normalizedDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

      feeInput.value = formatted;

      if (currentMode() === 'berbayar') {
        feeValue.value = normalizedDigits;
        if (Number(normalizedDigits) > 0) {
          lastPaidDigits = normalizedDigits;
        }
      }

      validatePaidFee(normalizedDigits);

      if (document.activeElement === feeInput) {
        let position = 0;
        let digitCount = 0;
        while (position < formatted.length && digitCount < digitsBeforeCursor) {
          if (/\d/.test(formatted[position])) {
            digitCount++;
          }
          position++;
        }
        feeInput.setSelectionRange(position, position);
      }
    };

    const syncFeeMode = () => {
      const isFree = currentMode() === 'gratis';

      modeRadios.forEach((radio) => {
        radio.closest('.fee-mode-option')?.classList.toggle('is-active', radio.checked);
      });

      if (isFree) {
        const currentDigits = feeInput.value.replace(/\D/g, '');
        if (Number(currentDigits) > 0) {
          lastPaidDigits = currentDigits;
        }

        if (paidWrap) paidWrap.hidden = true;
        if (freeBox) freeBox.hidden = false;
        feeInput.disabled = true;
        feeInput.required = false;
        feeInput.setCustomValidity('');
        feeValue.value = '0';
      } else {
        if (paidWrap) paidWrap.hidden = false;
        if (freeBox) freeBox.hidden = true;
        feeInput.disabled = false;
        feeInput.required = true;
        if (feeInput.value.replace(/\D/g, '') === '' || Number(feeInput.value.replace(/\D/g, '')) <= 0) {
          feeInput.value = lastPaidDigits;
        }
        formatFee();
      }
    };

    feeInput.addEventListener('input', formatFee);
    modeRadios.forEach((radio) => radio.addEventListener('change', syncFeeMode));

    syncFeeMode();
  })();
</script>
@endsection
