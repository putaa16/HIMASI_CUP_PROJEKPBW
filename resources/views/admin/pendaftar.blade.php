@extends('layouts.app')
@section('title', 'Pendaftar dan Berkas')
@section('admin', '1')
@section('isi')
<div class="admin-page-head">
  <div>
    <h1>Pendaftar dan Verifikasi</h1>
    <p class="admin-page-sub">Periksa berkas KTM serta karya peserta, lalu setujui atau tolak dengan catatan perbaikan.</p>
  </div>
  <div class="admin-page-actions">
    <a class="btn-outline" href="{{ route('dashboard.admin') }}">Ringkasan</a>
    <a class="btn-outline" href="{{ route('pengelola.lomba') }}">Kelola Lomba</a>
  </div>
</div>

<x-alert />

<div class="panel admin-filter-panel">
  <form class="filterbar" method="get" action="{{ route('pengelola.pendaftar') }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama, tim, atau kode">
    <select name="lomba" aria-label="Filter cabang lomba">
      <option value="">Semua lomba</option>
      @foreach($competitions as $item)
        <option value="{{ $item->id }}" @selected(request('lomba') == $item->id)>{{ $item->name }}</option>
      @endforeach
    </select>
    <select name="status" aria-label="Filter status berkas">
      <option value="">Semua status berkas</option>
      @foreach(\App\Enums\FileVerificationStatus::cases() as $fileStatus)
        <option value="{{ $fileStatus->value }}" @selected(request('status') === $fileStatus->value)>{{ $fileStatus->label() }}</option>
      @endforeach
    </select>
    <button type="submit" class="btn">Filter</button>
    @if(request()->filled('q') || request()->filled('lomba') || request()->filled('status'))
      <a href="{{ route('pengelola.pendaftar') }}" class="btn-outline">Reset</a>
    @endif
  </form>
</div>

<div class="panel">
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Kode &amp; Peserta</th>
        <th>Lomba &amp; Tim</th>
        <th>Anggota &amp; Berkas</th>
        <th>Status</th>
        <th class="pendaftar-verify-col">Aksi Verifikasi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($pendaftar as $reg)
        @php
          $fileItems = [];
          foreach ($reg->members as $member) {
              $fileItems[] = [
                  'label' => $member->name,
                  'is_artwork' => false,
                  'cta' => 'Lihat KTM',
                  'url' => route('peserta.berkas', ['registration' => $reg->id, 'type' => $member->id, 'preview' => 1]),
              ];
          }
          if ($reg->artwork_path) {
              $fileItems[] = [
                  'label' => 'Karya Desain',
                  'is_artwork' => true,
                  'cta' => 'Lihat Karya',
                  'url' => route('peserta.berkas', ['registration' => $reg->id, 'type' => 'artwork', 'preview' => 1]),
              ];
          }
          $visibleFiles = count($fileItems) > 2 ? array_slice($fileItems, 0, 1) : $fileItems;
          $hiddenFiles = count($fileItems) > 2 ? array_slice($fileItems, 1) : [];
        @endphp
        <tr>
          <td class="col-top">
            <span class="cell-title">{{ $reg->user->name }}</span>
            <span class="cell-sub cell-mono">{{ $reg->registration_code ?: '#'.$reg->id }}</span>
            <span class="cell-sub table-num">{{ $reg->user->phone }}</span>
          </td>
          <td class="col-top">
            <span class="cell-title">{{ $reg->competition->name }}</span>
            <span class="cell-sub">{{ $reg->team_name ? 'Tim: '.$reg->team_name : 'Perseorangan' }}</span>
          </td>
          <td class="col-top">
            <div class="pendaftar-files-wrap">
              <ul class="pendaftar-files-list">
                @foreach($visibleFiles as $file)
                  <li class="pendaftar-file-row">
                    <span class="pendaftar-file-name" title="{{ $file['label'] }}">
                      @if($file['is_artwork'])<strong>{{ $file['label'] }}</strong>@else{{ $file['label'] }}@endif
                    </span>
                    <a class="pendaftar-file-chip" href="{{ $file['url'] }}" target="_blank" rel="noopener">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                        <circle cx="12" cy="12" r="3"/>
                      </svg>
                      <span>{{ $file['cta'] }}</span>
                    </a>
                  </li>
                @endforeach
              </ul>

              @if(count($hiddenFiles) > 0)
                <details class="pendaftar-files-more">
                  <summary class="pendaftar-files-more-btn">
                    <span class="more-label-closed">+{{ count($hiddenFiles) }} berkas lainnya (Lihat semua)</span>
                    <span class="more-label-open">Sembunyikan {{ count($hiddenFiles) }} berkas</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <polyline points="6 9 12 15 18 9"/>
                    </svg>
                  </summary>
                  <ul class="pendaftar-files-list pendaftar-files-extra">
                    @foreach($hiddenFiles as $file)
                      <li class="pendaftar-file-row">
                        <span class="pendaftar-file-name" title="{{ $file['label'] }}">
                          @if($file['is_artwork'])<strong>{{ $file['label'] }}</strong>@else{{ $file['label'] }}@endif
                        </span>
                        <a class="pendaftar-file-chip" href="{{ $file['url'] }}" target="_blank" rel="noopener">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                            <circle cx="12" cy="12" r="3"/>
                          </svg>
                          <span>{{ $file['cta'] }}</span>
                        </a>
                      </li>
                    @endforeach
                  </ul>
                </details>
              @endif
            </div>
          </td>
          <td class="col-top">
            <div class="cell-badge-stack">
              <x-status-badge :status="$reg->file_status" prefix="Berkas" />
              <x-status-badge :status="$reg->latestPaymentStatus()" prefix="Bayar" />
              @if($reg->verifier)
                <span class="cell-note">Oleh: {{ $reg->verifier->name }} ({{ $reg->verified_at?->format('d/m/Y H:i') }})</span>
              @endif
              @if($reg->note)
                <span class="cell-note is-danger">Catatan: {{ $reg->note }}</span>
              @endif
            </div>
          </td>
          <td class="col-top pendaftar-verify-col">
            @if($reg->file_status === \App\Enums\FileVerificationStatus::Menunggu->value)
              <form
                method="post"
                action="{{ route('pengelola.verifikasi', $reg) }}"
                style="margin-bottom:8px"
                data-confirm="Setujui berkas pendaftaran {{ $reg->user->name }} ({{ $reg->competition->name }})?"
                data-confirm-title="Konfirmasi Persetujuan Berkas"
                data-confirm-label="Ya, Setujui"
              >
                @csrf
                <input type="hidden" name="file_status" value="disetujui">
                <button type="submit" class="btn table-btn" style="width:100%">Setujui</button>
              </form>
              <form
                method="post"
                action="{{ route('pengelola.verifikasi', $reg) }}"
                data-confirm="Tolak berkas pendaftaran {{ $reg->user->name }}? Peserta akan diminta mengunggah ulang berkas sesuai catatan Anda."
                data-confirm-title="Konfirmasi Penolakan Berkas"
                data-confirm-label="Ya, Tolak"
                data-confirm-variant="danger"
              >
                @csrf
                <input type="hidden" name="file_status" value="ditolak">
                <input
                  name="note"
                  class="inline-reject-input"
                  value=""
                  maxlength="500"
                  pattern=".*\S.*"
                  data-required-msg="Alasan penolakan wajib diisi sebelum menolak berkas."
                  data-validity-msg="Alasan penolakan tidak boleh hanya berisi spasi."
                  placeholder="Alasan penolakan (wajib)"
                  required
                >
                <button type="submit" class="btn-danger table-btn" style="width:100%;margin-top:6px">Tolak</button>
              </form>
            @else
              <details class="verify-update-details">
                <summary class="btn-outline verify-update-btn">Update</summary>
                <div class="verify-update-body">
                  <form
                    method="post"
                    action="{{ route('pengelola.verifikasi', $reg) }}"
                    style="margin-bottom:8px"
                    data-confirm="Perbarui status berkas {{ $reg->user->name }} menjadi Disetujui?"
                    data-confirm-title="Konfirmasi Update Verifikasi"
                    data-confirm-label="Ya, Setujui"
                  >
                    @csrf
                    <input type="hidden" name="file_status" value="disetujui">
                    <button type="submit" class="btn table-btn" style="width:100%">Setujui</button>
                  </form>
                  <form
                    method="post"
                    action="{{ route('pengelola.verifikasi', $reg) }}"
                    data-confirm="Perbarui status berkas {{ $reg->user->name }} menjadi Ditolak?"
                    data-confirm-title="Konfirmasi Update Verifikasi"
                    data-confirm-label="Ya, Tolak"
                    data-confirm-variant="danger"
                  >
                    @csrf
                    <input type="hidden" name="file_status" value="ditolak">
                    <input
                      name="note"
                      class="inline-reject-input"
                      value="{{ $reg->isFileRejected() ? $reg->note : '' }}"
                      maxlength="500"
                      pattern=".*\S.*"
                      data-required-msg="Alasan penolakan wajib diisi sebelum menolak berkas."
                      data-validity-msg="Alasan penolakan tidak boleh hanya berisi spasi."
                      placeholder="Alasan penolakan (wajib)"
                      required
                    >
                    <button type="submit" class="btn-danger table-btn" style="width:100%;margin-top:6px">Tolak</button>
                  </form>
                </div>
              </details>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5" class="table-empty">Tidak ada pendaftar yang cocok.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  <div class="admin-pagination">{{ $pendaftar->links() }}</div>
</div>
@endsection
