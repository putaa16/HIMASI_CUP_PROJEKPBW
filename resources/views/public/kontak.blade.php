@extends('layouts.app')
@section('title', 'Contact Person')
@section('isi')
@php
  $location = trim((string) ($contact['location'] ?? ''));
  $email = trim((string) ($contact['email'] ?? ''));
  $people = $contact['people'] ?? [];
  $faqs = $contact['faqs'] ?? [];
  $hasMainContent = $location !== '' || $email !== '' || ! empty($people);
@endphp

<div class="content">
  <div class="page-head">
    <div>
      <p>Bantuan panitia</p>
      <h1>Contact Person</h1>
    </div>
    <a class="btn-outline" href="{{ route('lomba.index') }}">Lihat perlombaan</a>
  </div>

  <div class="contact-layout">
    <section class="panel contact-main-panel">
      <div class="contact-panel-head">
        <h2>Hubungi Panitia Resmi</h2>
        @if(! empty($contact['intro']))
          <p>{{ $contact['intro'] }}</p>
        @endif
      </div>

      @if(! $hasMainContent)
        <div class="contact-empty">
          <p>Belum ada kontak yang dipublikasikan. Silakan tunggu pengumuman resmi dari panitia.</p>
        </div>
      @else
        @if($location !== '')
          <div class="contact-location-card">
            <span class="contact-icon is-brand" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                <circle cx="12" cy="10" r="3"/>
              </svg>
            </span>
            <div>
              <span class="contact-kicker">Sekretariat &amp; Lokasi</span>
              <strong>{{ $location }}</strong>
            </div>
          </div>
        @endif

        @if(! empty($people))
          <div class="contact-grid">
            @foreach($people as $person)
              <article class="contact-card">
                <div class="contact-card-top">
                  <span class="contact-avatar" aria-hidden="true">{{ strtoupper(substr($person['name'], 0, 1)) }}</span>
                  <div>
                    <span class="contact-kicker">{{ $person['role'] }}</span>
                    <h3>{{ $person['name'] }}</h3>
                    @if(! empty($person['phone']))
                      <p class="contact-phone">{{ $person['phone'] }}</p>
                    @endif
                  </div>
                </div>
                @if(! empty($person['wa_url']))
                  <a class="contact-wa-btn" href="{{ $person['wa_url'] }}" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    <span>Chat via WhatsApp</span>
                  </a>
                @endif
              </article>
            @endforeach
          </div>
        @endif

        @if($email !== '')
          <div class="contact-email-card">
            <div style="display:flex;align-items:center;gap:12px;min-width:0">
              <span class="contact-icon is-accent" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                  <polyline points="22,6 12,13 2,6"/>
                </svg>
              </span>
              <div style="min-width:0">
                <span class="contact-kicker">Email Resmi Panitia</span>
                <strong style="display:block;word-break:break-all">{{ $email }}</strong>
              </div>
            </div>
            <a class="btn-outline" style="min-height:38px;padding:7px 14px" href="mailto:{{ $email }}">Kirim Email</a>
          </div>
        @endif
      @endif
    </section>

    <aside class="contact-sidebar">
      @if(! empty($faqs))
        <div class="panel">
          <h2>Pertanyaan Umum (FAQ)</h2>
          <div class="faq-list">
            @foreach($faqs as $idx => $faq)
              <details class="faq-item" @if($idx === 0) open @endif>
                <summary>{{ $faq['question'] }}</summary>
                <p>{{ $faq['answer'] }}</p>
              </details>
            @endforeach
          </div>
        </div>
      @endif

      @if(! empty($contact['cta_title']) || ! empty($contact['cta_description']))
        <div class="panel contact-cta-card">
          @if(! empty($contact['cta_title']))
            <h3>{{ $contact['cta_title'] }}</h3>
          @endif
          @if(! empty($contact['cta_description']))
            <p>{{ $contact['cta_description'] }}</p>
          @endif
          <div class="contact-cta-actions">
            <a class="btn" href="{{ route('lomba.index') }}">Pilih Lomba</a>
            @auth
              <a class="btn-outline" href="{{ route(auth()->user()->dashboardRoute()) }}">
                {{ auth()->user()->hasRole('peserta') ? 'Riwayat Saya' : 'Dashboard' }}
              </a>
            @else
              <a class="btn-outline" href="{{ route('register') }}">Buat Akun</a>
            @endauth
          </div>
        </div>
      @endif
    </aside>
  </div>
</div>
@endsection
