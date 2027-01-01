@extends('layouts.app')
@section('title', 'Kelola Pengaturan')
@section('admin', '1')
@section('isi')
@php
  $peopleRows = old('people', $contact['people']);
  $faqRows = old('faqs', $contact['faqs']);
@endphp

<div class="admin-page-head">
  <div>
    <h1>Kelola Pengaturan</h1>
    <p class="admin-page-sub">Kelola seluruh pengaturan sistem acara (jadwal, batas pendaftaran, grup WhatsApp) sekaligus tampilan halaman Contact Person &amp; FAQ dalam satu tempat.</p>
  </div>
  <a href="{{ route('kontak') }}" target="_blank" rel="noopener" class="btn-outline">Lihat Halaman Publik ↗</a>
</div>

<x-alert />

<form
  method="post"
  action="{{ route('pengelola.kontak.update') }}"
  data-confirm="Simpan seluruh perubahan pengaturan acara dan tampilan halaman Contact Person & FAQ?"
  data-confirm-title="Konfirmasi Simpan Pengaturan"
  data-confirm-label="Ya, Simpan Semua"
>
  @csrf
  @method('PUT')

  {{-- 1. Pengaturan Acara & Grup WhatsApp Global --}}
  <div class="panel" style="margin-bottom:20px">
    <h2>Jadwal Acara &amp; Grup WhatsApp Global</h2>
    <p class="field-hint" style="margin:0 0 14px">Periode pendaftaran di bawah ini otomatis berlaku untuk seluruh cabang perlombaan.</p>
    <div class="form-grid">
      <div class="field">
        <label for="setting-reg-open">Tanggal Buka Pendaftaran (Opsional)</label>
        <input id="setting-reg-open" type="date" name="registration_open" value="{{ old('registration_open', $settings['registration_open'] ?? '') }}">
        @if(filled($settings['registration_open'] ?? null))
          <p class="field-hint">Tersimpan: <strong>{{ \Illuminate\Support\Carbon::parse($settings['registration_open'])->format('d/m/Y') }}</strong></p>
        @else
          <p class="field-hint">Kosongkan jika pendaftaran langsung dibuka hingga batas pendaftaran.</p>
        @endif
        @error('registration_open')<p class="salah">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label for="setting-deadline">Batas Pendaftaran</label>
        <input id="setting-deadline" type="date" name="deadline" value="{{ old('deadline', $settings['deadline'] ?? '') }}">
        @if(filled($settings['deadline'] ?? null))
          <p class="field-hint">Tersimpan: <strong>{{ \Illuminate\Support\Carbon::parse($settings['deadline'])->format('d/m/Y') }}</strong></p>
        @endif
        @error('deadline')<p class="salah">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label for="setting-event-date">Tanggal Acara</label>
        <input id="setting-event-date" type="date" name="event_date" value="{{ old('event_date', $settings['event_date'] ?? '') }}">
        @if(filled($settings['event_date'] ?? null))
          <p class="field-hint">Tersimpan: <strong>{{ \Illuminate\Support\Carbon::parse($settings['event_date'])->format('d/m/Y') }}</strong></p>
        @endif
        @error('event_date')<p class="salah">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label for="setting-wa-group">Link Grup WhatsApp Global (Opsional)</label>
        <input
          id="setting-wa-group"
          type="url"
          name="whatsapp_group"
          value="{{ old('whatsapp_group', $settings['whatsapp_group'] ?? '') }}"
          maxlength="255"
          placeholder="https://chat.whatsapp.com/..."
        >
        <p class="field-hint">Dipakai otomatis jika cabang lomba tidak mengisi tautan grup khusus.</p>
        @error('whatsapp_group')<p class="salah">{{ $message }}</p>@enderror
      </div>
    </div>
  </div>

  {{-- 2. Informasi Umum, Sekretariat, & Email --}}
  <div class="panel" style="margin-bottom:20px">
    <h2>Informasi Umum &amp; Sekretariat</h2>
    <div class="form-grid">
      <div class="field full">
        <label for="contact-intro">Teks Pengantar</label>
        <textarea id="contact-intro" name="intro" rows="2" maxlength="400" placeholder="Kalimat pengantar di bawah judul Hubungi Panitia Resmi">{{ old('intro', $contact['intro']) }}</textarea>
        @error('intro')<p class="salah">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label for="contact-location">Sekretariat &amp; Lokasi</label>
        <input id="contact-location" name="location" value="{{ old('location', $contact['location']) }}" maxlength="255" placeholder="Contoh: Sekretariat HIMASI CUP — Kampus Gedung B Lt. 2">
        @error('location')<p class="salah">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label for="contact-email">Email Resmi Panitia</label>
        <input id="contact-email" type="email" name="email" value="{{ old('email', $contact['email']) }}" maxlength="150" placeholder="Contoh: himasicup@himasi.ac.id">
        @error('email')<p class="salah">{{ $message }}</p>@enderror
      </div>
    </div>
  </div>

  {{-- 3. Daftar Narahubung Panitia (Dinamis) --}}
  <div
    class="panel"
    style="margin-bottom:20px"
    data-repeater="people"
    data-repeater-label="Narahubung"
    data-max-items="20"
    data-next-index="{{ count($peopleRows) }}"
  >
    <div class="panel-head-row">
      <div>
        <h2>Daftar Narahubung Panitia</h2>
        <p class="field-hint" style="margin-top:2px">Setiap narahubung otomatis menampilkan kartu kontak dan tombol Chat via WhatsApp di halaman publik (maks. 20 narahubung).</p>
      </div>
      <button type="button" class="btn-outline" style="min-height:38px;padding:7px 14px" data-repeater-add>
        + Tambah Narahubung
      </button>
    </div>

    <div class="repeater-list" data-repeater-list>
      @foreach($peopleRows as $idx => $person)
        <div class="repeater-item" data-repeater-item>
          <div class="repeater-item-grid">
            <div class="field">
              <label>Divisi / Bidang</label>
              <input
                name="people[{{ $idx }}][role]"
                value="{{ $person['role'] ?? '' }}"
                minlength="2"
                maxlength="100"
                pattern=".*\S.*"
                data-required-msg="Divisi / bidang narahubung wajib diisi."
                data-validity-msg="Divisi / bidang minimal 2 karakter dan tidak boleh hanya spasi."
                placeholder="Contoh: Humas & Informasi Umum"
                required
              >
              @error("people.{$idx}.role")<p class="salah">{{ $message }}</p>@enderror
            </div>
            <div class="field">
              <label>Nama Narahubung</label>
              <input
                name="people[{{ $idx }}][name]"
                value="{{ $person['name'] ?? '' }}"
                minlength="2"
                maxlength="100"
                pattern=".*\S.*"
                data-required-msg="Nama narahubung wajib diisi."
                data-validity-msg="Nama narahubung minimal 2 karakter dan tidak boleh hanya spasi."
                placeholder="Contoh: Raka Pratama"
                data-repeater-title
                required
              >
              @error("people.{$idx}.name")<p class="salah">{{ $message }}</p>@enderror
            </div>
            <div class="field">
              <label>Nomor WhatsApp</label>
              <input
                name="people[{{ $idx }}][phone]"
                type="tel"
                value="{{ $person['phone'] ?? '' }}"
                maxlength="30"
                pattern="(\+?62|0)8[0-9\s\-]{7,15}"
                data-required-msg="Nomor WhatsApp narahubung wajib diisi."
                data-validity-msg="Masukkan nomor WhatsApp yang valid (contoh: 0812-9000-1001)."
                placeholder="Contoh: 0812-9000-1001"
                required
              >
              @error("people.{$idx}.phone")<p class="salah">{{ $message }}</p>@enderror
            </div>
          </div>
          <button type="button" class="btn-danger repeater-remove" data-repeater-remove aria-label="Hapus narahubung">Hapus</button>
        </div>
      @endforeach
    </div>

    <template data-repeater-template>
      <div class="repeater-item" data-repeater-item>
        <div class="repeater-item-grid">
          <div class="field">
            <label>Divisi / Bidang</label>
            <input
              name="people[__INDEX__][role]"
              minlength="2"
              maxlength="100"
              pattern=".*\S.*"
              data-required-msg="Divisi / bidang narahubung wajib diisi."
              data-validity-msg="Divisi / bidang minimal 2 karakter dan tidak boleh hanya spasi."
              placeholder="Contoh: Humas & Informasi Umum"
              required
            >
          </div>
          <div class="field">
            <label>Nama Narahubung</label>
            <input
              name="people[__INDEX__][name]"
              minlength="2"
              maxlength="100"
              pattern=".*\S.*"
              data-required-msg="Nama narahubung wajib diisi."
              data-validity-msg="Nama narahubung minimal 2 karakter dan tidak boleh hanya spasi."
              placeholder="Contoh: Raka Pratama"
              data-repeater-title
              required
            >
          </div>
          <div class="field">
            <label>Nomor WhatsApp</label>
            <input
              name="people[__INDEX__][phone]"
              type="tel"
              maxlength="30"
              pattern="(\+?62|0)8[0-9\s\-]{7,15}"
              data-required-msg="Nomor WhatsApp narahubung wajib diisi."
              data-validity-msg="Masukkan nomor WhatsApp yang valid (contoh: 0812-9000-1001)."
              placeholder="Contoh: 0812-9000-1001"
              required
            >
          </div>
        </div>
        <button type="button" class="btn-danger repeater-remove" data-repeater-remove aria-label="Hapus narahubung">Hapus</button>
      </div>
    </template>
  </div>

  {{-- 4. Daftar Pertanyaan Umum / FAQ (Dinamis) --}}
  <div
    class="panel"
    style="margin-bottom:20px"
    data-repeater="faqs"
    data-repeater-label="FAQ"
    data-max-items="20"
    data-next-index="{{ count($faqRows) }}"
  >
    <div class="panel-head-row">
      <div>
        <h2>Pertanyaan Umum (FAQ)</h2>
        <p class="field-hint" style="margin-top:2px">Ditampilkan sebagai daftar pertanyaan yang dapat dibuka-tutup di sisi kanan halaman Contact Person (maks. 20 FAQ).</p>
      </div>
      <button type="button" class="btn-outline" style="min-height:38px;padding:7px 14px" data-repeater-add>
        + Tambah FAQ
      </button>
    </div>

    <div class="repeater-list" data-repeater-list>
      @foreach($faqRows as $idx => $faq)
        <div class="repeater-item is-faq" data-repeater-item>
          <div class="repeater-faq-fields">
            <div class="field">
              <label>Pertanyaan</label>
              <input
                name="faqs[{{ $idx }}][question]"
                value="{{ $faq['question'] ?? '' }}"
                minlength="5"
                maxlength="200"
                pattern=".*\S.*"
                data-required-msg="Pertanyaan FAQ wajib diisi."
                data-validity-msg="Pertanyaan FAQ minimal 5 karakter dan tidak boleh hanya spasi."
                placeholder="Contoh: Bagaimana alur pendaftaran lomba?"
                data-repeater-title
                required
              >
              @error("faqs.{$idx}.question")<p class="salah">{{ $message }}</p>@enderror
            </div>
            <div class="field">
              <label>Jawaban</label>
              <textarea
                name="faqs[{{ $idx }}][answer]"
                rows="2"
                minlength="5"
                maxlength="1000"
                data-required-msg="Jawaban FAQ wajib diisi."
                data-validity-msg="Jawaban FAQ minimal 5 karakter."
                placeholder="Tulis jawaban yang singkat dan jelas"
                required
              >{{ $faq['answer'] ?? '' }}</textarea>
              @error("faqs.{$idx}.answer")<p class="salah">{{ $message }}</p>@enderror
            </div>
          </div>
          <button type="button" class="btn-danger repeater-remove" data-repeater-remove aria-label="Hapus FAQ">Hapus</button>
        </div>
      @endforeach
    </div>

    <template data-repeater-template>
      <div class="repeater-item is-faq" data-repeater-item>
        <div class="repeater-faq-fields">
          <div class="field">
            <label>Pertanyaan</label>
            <input
              name="faqs[__INDEX__][question]"
              minlength="5"
              maxlength="200"
              pattern=".*\S.*"
              data-required-msg="Pertanyaan FAQ wajib diisi."
              data-validity-msg="Pertanyaan FAQ minimal 5 karakter dan tidak boleh hanya spasi."
              placeholder="Contoh: Bagaimana alur pendaftaran lomba?"
              data-repeater-title
              required
            >
          </div>
          <div class="field">
            <label>Jawaban</label>
            <textarea
              name="faqs[__INDEX__][answer]"
              rows="2"
              minlength="5"
              maxlength="1000"
              data-required-msg="Jawaban FAQ wajib diisi."
              data-validity-msg="Jawaban FAQ minimal 5 karakter."
              placeholder="Tulis jawaban yang singkat dan jelas"
              required
            ></textarea>
          </div>
        </div>
        <button type="button" class="btn-danger repeater-remove" data-repeater-remove aria-label="Hapus FAQ">Hapus</button>
      </div>
    </template>
  </div>

  {{-- 4. Kartu Ajakan (CTA) --}}
  <div class="panel" style="margin-bottom:20px">
    <h2>Kartu Ajakan (CTA)</h2>
    <div class="form-grid">
      <div class="field">
        <label for="contact-cta-title">Judul Kartu Ajakan</label>
        <input id="contact-cta-title" name="cta_title" value="{{ old('cta_title', $contact['cta_title']) }}" maxlength="120" placeholder="Contoh: Siap mendaftar lomba?">
      </div>
      <div class="field">
        <label for="contact-cta-desc">Deskripsi Kartu Ajakan</label>
        <input id="contact-cta-desc" name="cta_description" value="{{ old('cta_description', $contact['cta_description']) }}" maxlength="300" placeholder="Contoh: Jelajahi kategori perlombaan yang tersedia...">
      </div>
    </div>
  </div>

  <div class="form-footer-actions" style="border-top:0;padding-top:0">
    <a href="{{ route('dashboard.superadmin') }}" class="btn-outline">Kembali ke Pengawasan</a>
    <button type="submit" class="btn">Simpan Semua Pengaturan</button>
  </div>
</form>
@endsection
