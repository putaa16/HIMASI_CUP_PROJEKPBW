@extends('layouts.app')
@section('title', 'Permohonan Reset Password')
@section('admin', '1')
@section('isi')
<div class="admin-page-head">
  <div>
    <h1>Permohonan reset password</h1>
    <p class="admin-page-sub">Tinjau permohonan pemulihan akun manual yang diajukan peserta tanpa jalur OTP WhatsApp.</p>
  </div>
  <div class="admin-page-actions">
    <a class="btn-outline" href="{{ route('dashboard.superadmin') }}">← Kembali ke Pengawasan</a>
  </div>
</div>

<x-alert />

<div class="notice" style="margin-bottom:20px">
  Verifikasi pemohon melalui jalur resmi sebelum menyetujui. Persetujuan berlaku <strong>6 jam</strong> dan hanya dapat digunakan dari browser yang mengajukan permohonan.
</div>

<div class="panel">
  <x-table-wrapper>
    <thead>
      <tr>
        <th class="col-nowrap">Username</th>
        <th>Nama Akun</th>
        <th class="col-nowrap">Waktu Permintaan</th>
        <th class="col-actions">Tindakan</th>
      </tr>
    </thead>
    <tbody>
      @forelse($requests as $request)
        <tr>
          <td class="col-nowrap"><span class="cell-title cell-mono">{{ $request->user->username }}</span></td>
          <td><span class="cell-title">{{ $request->user->name }}</span></td>
          <td class="col-nowrap cell-mono" style="color:var(--muted)">{{ $request->created_at->format('d/m/Y H:i') }}</td>
          <td class="col-actions">
            <div class="table-actions">
              <form
                method="post"
                action="{{ route('pengelola.password-resets.approve', $request) }}"
                data-confirm="Pastikan identitas pemohon ({{ $request->user->username }}) sudah diverifikasi. Setujui reset kata sandi selama 6 jam?"
                data-confirm-title="Konfirmasi Persetujuan Reset"
                data-confirm-label="Ya, Setujui 6 Jam"
              >
                @csrf
                <button class="btn table-btn" type="submit">Setujui 6 jam</button>
              </form>
              <form
                method="post"
                action="{{ route('pengelola.password-resets.reject', $request) }}"
                data-confirm="Tolak permohonan reset kata sandi untuk {{ $request->user->username }}?"
                data-confirm-title="Konfirmasi Penolakan Reset"
                data-confirm-label="Ya, Tolak"
                data-confirm-variant="danger"
              >
                @csrf
                <button class="btn-danger table-btn" type="submit">Tolak</button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="table-empty">Tidak ada permohonan yang menunggu.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  <div class="admin-pagination">{{ $requests->links() }}</div>
</div>
@endsection
