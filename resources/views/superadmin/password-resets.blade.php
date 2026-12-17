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
              onsubmit="return confirm('Pastikan identitas pemohon sudah diverifikasi. Setujui reset password selama 6 jam?')"
            >
              @csrf
              <button class="btn" type="submit">Setujui 6 jam</button>
            </form>
            <form
              method="post"
              action="{{ route('pengelola.password-resets.reject', $request) }}"
              style="display:inline-block"
              onsubmit="return confirm('Tolak permohonan reset password ini?')"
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
