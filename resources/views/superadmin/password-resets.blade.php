@extends('layouts.app')
@section('title', 'Permohonan reset password')
@section('admin', '1')
@section('isi')
<h1>Permohonan reset password</h1>
<x-alert />

<div class="panel" style="margin-bottom:20px">
  <p>Verifikasi pemohon melalui jalur resmi sebelum menyetujui. Persetujuan berlaku 6 jam dan hanya dapat digunakan dari browser yang mengajukan permohonan.</p>
</div>

<div class="panel">
  <x-table-wrapper>
    <thead>
      <tr>
        <th>Username</th>
        <th>Nama akun</th>
        <th>Diminta</th>
        <th>Tindakan</th>
      </tr>
    </thead>
    <tbody>
      @forelse($requests as $request)
        <tr>
          <td>{{ $request->user->username }}</td>
          <td>{{ $request->user->name }}</td>
          <td>{{ $request->created_at->format('d/m/Y H:i') }}</td>
          <td>
            <form
              method="post"
              action="{{ route('pengelola.password-resets.approve', $request) }}"
              style="display:inline-block"
              data-confirm="Pastikan identitas pemohon ({{ $request->user->username }}) sudah diverifikasi. Setujui reset kata sandi selama 6 jam?"
              data-confirm-title="Konfirmasi Persetujuan Reset"
              data-confirm-label="Ya, Setujui 6 Jam"
            >
              @csrf
              <button class="btn" type="submit">Setujui 6 jam</button>
            </form>
            <form
              method="post"
              action="{{ route('pengelola.password-resets.reject', $request) }}"
              style="display:inline-block"
              data-confirm="Tolak permohonan reset kata sandi untuk {{ $request->user->username }}?"
              data-confirm-title="Konfirmasi Penolakan Reset"
              data-confirm-label="Ya, Tolak"
              data-confirm-variant="danger"
            >
              @csrf
              <button class="btn-danger" type="submit">Tolak</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="4">Tidak ada permohonan yang menunggu.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  {{ $requests->links() }}
</div>
@endsection
