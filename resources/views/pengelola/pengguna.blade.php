@extends('layouts.app')
@section('title','Kelola Pengguna')
@section('admin','1')
@section('isi')
<h1>Kelola Pengguna</h1>
<x-alert />

<div class="panel" style="margin-bottom:18px">
  <h2>Tambah pengguna</h2>
  <form method="post" action="{{ route('pengelola.pengguna.store') }}" class="form-grid">
    @csrf
    <div class="field"><label>Nama</label><input name="name" value="{{ old('name') }}" required></div>
    <div class="field"><label>Instansi / Prodi</label><input name="institution" value="{{ old('institution') }}" placeholder="Opsional"></div>
    <div class="field"><label>Nomor WhatsApp</label><input name="phone" value="{{ old('phone') }}" placeholder="081234567890" required></div>
    <div class="field"><label>Username</label><input name="username" value="{{ old('username') }}" required></div>
    <div class="field"><label>Password</label><input type="password" name="password" placeholder="Min. 8 karakter huruf & angka" required></div>
    <div class="field">
      <label>Peran</label>
      <select name="role">
        <option value="peserta" @selected(old('role')==='peserta')>Peserta</option>
        <option value="admin" @selected(old('role')==='admin')>Admin</option>
        <option value="bendahara" @selected(old('role')==='bendahara')>Bendahara</option>
        <option value="ketua" @selected(old('role')==='ketua')>Ketua Pelaksana</option>
        <option value="super_admin" @selected(old('role')==='super_admin')>Super Admin</option>
      </select>
    </div>
    <div class="field full"><button type="submit" class="btn">Tambah pengguna</button></div>
  </form>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama &amp; Instansi</th>
          <th>Username &amp; WA</th>
          <th>Peran</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      @forelse($users as $user)
        <tr>
          <td>
            <strong>{{ $user->name }}</strong>
            @if($user->institution)<br><small style="color:var(--muted)">{{ $user->institution }}</small>@endif
          </td>
          <td>
            {{ $user->username }}<br>
            <small style="color:var(--muted)">{{ $user->phone }}</small>
          </td>
          <td>{{ str_replace('_', ' ', ucfirst($user->role)) }}</td>
          <td>
            <x-status-badge :status="$user->is_active ? 'aktif' : 'nonaktif'" />
          </td>
          <td>
            <details style="margin-bottom:8px">
              <summary class="btn-outline" style="min-height:36px;padding:6px 12px;cursor:pointer">Edit</summary>
              <form method="post" action="{{ route('pengelola.pengguna.update', $user) }}" class="form-grid" style="margin-top:10px;min-width:280px">
                @csrf @method('PUT')
                <div class="field"><label>Nama</label><input name="name" value="{{ $user->name }}" required></div>
                <div class="field"><label>Instansi</label><input name="institution" value="{{ $user->institution }}"></div>
                <div class="field"><label>No. WA</label><input name="phone" value="{{ $user->phone }}" required></div>
                <div class="field"><label>Username</label><input name="username" value="{{ $user->username }}" required></div>
                <div class="field">
                  <label>Peran</label>
                  <select name="role">
                    @foreach(['peserta'=>'Peserta','admin'=>'Admin','bendahara'=>'Bendahara','ketua'=>'Ketua Pelaksana','super_admin'=>'Super Admin'] as $val => $label)
                      <option value="{{ $val }}" @selected($user->role === $val)>{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="field"><label>Password baru</label><input type="password" name="password" placeholder="Kosongkan jika tetap"></div>
                <div class="field full"><button type="submit" class="btn">Simpan perubahan</button></div>
              </form>
            </details>

            @if($user->role !== 'super_admin' && $user->id !== auth()->id())
              <div style="display:flex;gap:6px;flex-wrap:wrap">
                <form method="post" action="{{ route('pengelola.pengguna.toggle', $user) }}">
                  @csrf
                  <button type="submit" class="btn-outline" style="min-height:36px;padding:6px 12px">
                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </form>
                @if(($user->registrations_count ?? 0) === 0)
                  <form method="post" action="{{ route('pengelola.pengguna.hapus', $user) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger confirm-delete" style="min-height:36px;padding:6px 12px">Hapus</button>
                  </form>
                @endif
              </div>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5">Belum ada pengguna.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  {{ $users->links() }}
</div>
@endsection
