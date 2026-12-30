@extends('layouts.app')
@section('title', 'Kelola Pengguna')
@section('admin', '1')
@section('isi')
@php
  $reopenAdd = $errors->any() && old('_modal') === 'add';
  $reopenEdit = $errors->any() && old('_modal') === 'edit';
@endphp

<div class="admin-page-head">
  <div>
    <h1>Kelola Pengguna</h1>
    <p class="admin-page-sub">Kelola akun pengurus dan peserta, peran akses, serta status aktif akun.</p>
  </div>
  <button type="button" class="btn" data-open-modal="modal-add-user">
    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <line x1="12" y1="5" x2="12" y2="19"/>
      <line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
    <span>Tambah Pengguna</span>
  </button>
</div>

@if($errors->any() && ! $reopenAdd && ! $reopenEdit)
  <x-alert />
@endif

<div class="group-tabs" role="tablist" aria-label="Kelompok pengguna">
  <a href="{{ route('pengelola.pengguna', ['group' => 'all']) }}" class="group-tab {{ $group === 'all' ? 'active' : '' }}">
    Semua (Terpisah)
    <span class="group-badge">{{ $pengurusUsers->total() + $pesertaUsers->total() }}</span>
  </a>
  <a href="{{ route('pengelola.pengguna', ['group' => 'pengurus']) }}" class="group-tab {{ $group === 'pengurus' ? 'active' : '' }}">
    Pengurus
    <span class="group-badge">{{ $pengurusUsers->total() }}</span>
  </a>
  <a href="{{ route('pengelola.pengguna', ['group' => 'peserta']) }}" class="group-tab {{ $group === 'peserta' ? 'active' : '' }}">
    Peserta
    <span class="group-badge">{{ $pesertaUsers->total() }}</span>
  </a>
</div>

@if($group === 'all' || $group === 'pengurus')
  <div class="panel" style="margin-bottom:20px">
    <div class="panel-head-row">
      <h2>Daftar Pengurus</h2>
      <span class="group-pill">Admin, Bendahara, Ketua, Super Admin ({{ $pengurusUsers->total() }})</span>
    </div>
    @include('superadmin.partials._user-table', [
      'users' => $pengurusUsers,
      'roleOptions' => $roleOptions,
      'emptyText' => 'Belum ada akun pengurus.',
    ])
  </div>
@endif

@if($group === 'all' || $group === 'peserta')
  <div class="panel">
    <div class="panel-head-row">
      <h2>Daftar Peserta</h2>
      <span class="group-pill">Akun Peserta ({{ $pesertaUsers->total() }})</span>
    </div>
    @include('superadmin.partials._user-table', [
      'users' => $pesertaUsers,
      'roleOptions' => $roleOptions,
      'emptyText' => 'Belum ada akun peserta.',
    ])
  </div>
@endif

{{-- Modal Tambah Pengguna --}}
<div
  id="modal-add-user"
  class="app-modal-backdrop"
  role="dialog"
  aria-modal="true"
  aria-labelledby="modal-add-user-title"
  data-app-modal="1"
  @if($reopenAdd) data-auto-open="1" @endif
  hidden
>
  <div class="app-modal-dialog">
    <div class="app-modal-header">
      <div>
        <h2 id="modal-add-user-title">Tambah Pengguna Baru</h2>
        <p>Buat akun pengurus atau peserta baru dengan peran yang sesuai.</p>
      </div>
      <button type="button" class="app-modal-close" data-close-modal aria-label="Tutup modal">&times;</button>
    </div>

    <div class="app-modal-body">
      @if($reopenAdd)
        <x-alert />
      @endif

      <form method="post" action="{{ route('pengelola.pengguna.store') }}" class="form-grid" autocomplete="off" data-prevent-prefill="1">
        @csrf
        <input type="hidden" name="_modal" value="add">

        <div class="field">
          <label for="add-name">Nama</label>
          <input id="add-name" name="name" value="{{ $reopenAdd ? old('name') : '' }}" minlength="2" maxlength="100" autocomplete="off" placeholder="Nama lengkap pengguna" required>
        </div>
        <div class="field">
          <label for="add-phone">Nomor WhatsApp</label>
          <input
            id="add-phone"
            name="phone"
            type="tel"
            value="{{ $reopenAdd ? old('phone') : '' }}"
            autocomplete="tel"
            pattern="(\+?62|0)8[0-9\s\-]{7,14}"
            data-validity-msg="Masukkan nomor WhatsApp yang valid (contoh: 081234567890)."
            placeholder="Contoh: 081234567890"
            required
          >
        </div>
        <div class="field full">
          <label for="add-email">Email <small style="color:var(--muted);font-weight:500">(opsional)</small></label>
          <input
            id="add-email"
            name="email"
            type="email"
            value="{{ $reopenAdd ? old('email') : '' }}"
            maxlength="255"
            autocomplete="email"
            data-validity-msg="Masukkan alamat email dengan format yang valid."
            placeholder="nama@gmail.com"
          >
        </div>
        <div class="field">
          <label for="add-username">Username</label>
          <input
            id="add-username"
            name="username"
            value="{{ $reopenAdd ? old('username') : '' }}"
            autocomplete="off"
            minlength="4"
            maxlength="30"
            pattern="[A-Za-z0-9_]{4,30}"
            data-validity-msg="Username harus terdiri dari 4–30 karakter berupa huruf, angka, atau garis bawah (_)."
            data-had-old="{{ $reopenAdd && old('username') !== null ? '1' : '0' }}"
            placeholder="4–30 huruf, angka, atau garis bawah"
            required
          >
        </div>
        <div class="field">
          <label for="add-role">Peran</label>
          <select id="add-role" name="role">
            @foreach($roleOptions as $roleValue => $roleLabel)
              <option value="{{ $roleValue }}" @selected(($reopenAdd ? old('role') : 'peserta') === $roleValue)>{{ $roleLabel }}</option>
            @endforeach
          </select>
        </div>
        <div class="field full">
          <label for="add-password">Kata sandi</label>
          <div class="password-wrap">
            <input
              id="add-password"
              type="password"
              name="password"
              autocomplete="new-password"
              minlength="8"
              pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
              data-validity-msg="Kata sandi minimal 8 karakter dan wajib mengandung kombinasi huruf serta angka."
              placeholder="Minimal 8 karakter kombinasi huruf & angka"
              required
            >
            <button
              type="button"
              class="password-toggle"
              data-password-toggle="add-password"
              aria-label="Tampilkan kata sandi"
              aria-pressed="false"
            >
              <svg class="icon-eye-open" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              <svg class="icon-eye-off" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94"/>
                <path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c7 0 11 7 11 7a21.8 21.8 0 0 1-3.17 4.35"/>
                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                <line x1="1" y1="1" x2="23" y2="23"/>
              </svg>
            </button>
          </div>
          <x-password-strength target="add-password" />
        </div>

        <div class="field full app-modal-footer">
          <button type="button" class="btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn">Simpan Pengguna</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- Modal Edit Pengguna --}}
<div
  id="modal-edit-user"
  class="app-modal-backdrop"
  role="dialog"
  aria-modal="true"
  aria-labelledby="modal-edit-user-title"
  data-app-modal="1"
  @if($reopenEdit) data-auto-open="1" @endif
  hidden
>
  <div class="app-modal-dialog">
    <div class="app-modal-header">
      <div>
        <h2 id="modal-edit-user-title">Edit Data Pengguna</h2>
        <p id="modal-edit-user-sub">Perbarui informasi akun, peran, atau kata sandi pengguna.</p>
      </div>
      <button type="button" class="app-modal-close" data-close-modal aria-label="Tutup modal">&times;</button>
    </div>

    <div class="app-modal-body">
      @if($reopenEdit)
        <x-alert />
      @endif

      <form
        id="edit-user-form"
        method="post"
        action="{{ $reopenEdit ? old('_edit_action') : '' }}"
        class="form-grid"
        autocomplete="off"
        data-confirm="Simpan perubahan data pengguna ini?"
        data-confirm-title="Konfirmasi Edit Pengguna"
        data-confirm-label="Ya, Simpan"
      >
        @csrf
        @method('PUT')
        <input type="hidden" name="_modal" value="edit">
        <input type="hidden" id="edit-user-action-field" name="_edit_action" value="{{ $reopenEdit ? old('_edit_action') : '' }}">

        <div class="field">
          <label for="edit-user-name">Nama</label>
          <input id="edit-user-name" name="name" value="{{ $reopenEdit ? old('name') : '' }}" minlength="2" maxlength="100" required>
        </div>
        <div class="field">
          <label for="edit-user-phone">Nomor WhatsApp</label>
          <input
            id="edit-user-phone"
            name="phone"
            type="tel"
            value="{{ $reopenEdit ? old('phone') : '' }}"
            pattern="(\+?62|0)8[0-9\s\-]{7,14}"
            data-validity-msg="Masukkan nomor WhatsApp yang valid."
            autocomplete="tel"
            required
          >
        </div>
        <div class="field full">
          <label for="edit-user-email">Email <small style="color:var(--muted);font-weight:500">(opsional)</small></label>
          <input
            id="edit-user-email"
            name="email"
            type="email"
            value="{{ $reopenEdit ? old('email') : '' }}"
            maxlength="255"
            autocomplete="email"
            data-validity-msg="Masukkan alamat email dengan format yang valid."
            placeholder="nama@gmail.com"
          >
        </div>
        <div class="field">
          <label for="edit-user-username">Username</label>
          <input
            id="edit-user-username"
            name="username"
            value="{{ $reopenEdit ? old('username') : '' }}"
            minlength="4"
            maxlength="30"
            pattern="[A-Za-z0-9_]{4,30}"
            data-validity-msg="Username harus 4–30 huruf, angka, atau garis bawah (_)."
            autocomplete="off"
            required
          >
        </div>
        <div class="field">
          <label for="edit-user-role">Peran</label>
          <select id="edit-user-role" name="role">
            @foreach($roleOptions as $roleValue => $roleLabel)
              <option value="{{ $roleValue }}" @selected($reopenEdit && old('role') === $roleValue)>{{ $roleLabel }}</option>
            @endforeach
          </select>
        </div>
        <div class="field full">
          <label for="edit-user-password">Kata sandi baru</label>
          <div class="password-wrap">
            <input
              id="edit-user-password"
              type="password"
              name="password"
              autocomplete="new-password"
              minlength="8"
              pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
              data-validity-msg="Kata sandi minimal 8 karakter dan wajib mengandung kombinasi huruf serta angka."
              placeholder="Kosongkan jika tidak ingin mengubah kata sandi"
            >
            <button
              type="button"
              class="password-toggle"
              data-password-toggle="edit-user-password"
              aria-label="Tampilkan kata sandi"
              aria-pressed="false"
            >
              <svg class="icon-eye-open" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              <svg class="icon-eye-off" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94"/>
                <path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c7 0 11 7 11 7a21.8 21.8 0 0 1-3.17 4.35"/>
                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                <line x1="1" y1="1" x2="23" y2="23"/>
              </svg>
            </button>
          </div>
          <p class="field-hint">Isi hanya jika ingin mengganti kata sandi pengguna (minimal 8 karakter huruf &amp; angka).</p>
        </div>

        <div class="field full app-modal-footer">
          <button type="button" class="btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
