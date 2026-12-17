<x-table-wrapper>
  <thead>
    <tr>
      <th>Nama</th>
      <th>Username &amp; WA</th>
      <th>Peran</th>
      <th>Status</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    @forelse($users as $user)
      <tr>
        <td><strong>{{ $user->name }}</strong></td>
        <td>
          {{ $user->username }}<br>
          <small style="color:var(--muted)">{{ $user->phone }}</small>
        </td>
        <td>{{ $user->roleEnum()->label() }}</td>
        <td>
          <x-status-badge :status="$user->is_active ? 'aktif' : 'nonaktif'" />
        </td>
        <td>
          <div class="table-actions">
            <button
              type="button"
              class="btn-outline"
              style="min-height:36px;padding:6px 12px"
              data-open-edit-user="1"
              data-action="{{ route('pengelola.pengguna.update', $user) }}"
              data-name="{{ $user->name }}"
              data-phone="{{ $user->phone }}"
              data-username="{{ $user->username }}"
              data-role="{{ $user->role }}"
            >
              Edit
            </button>

            @if($user->role !== 'super_admin' && $user->id !== auth()->id())
              <form
                method="post"
                action="{{ route('pengelola.pengguna.toggle', $user) }}"
                data-confirm="{{ $user->is_active ? 'Nonaktifkan akun '.$user->username.'? Pengguna akan otomatis keluar dari sistem.' : 'Aktifkan kembali akun '.$user->username.'?' }}"
                data-confirm-title="Konfirmasi Status Akun"
                data-confirm-label="{{ $user->is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                data-confirm-variant="{{ $user->is_active ? 'danger' : 'primary' }}"
              >
                @csrf
                <button type="submit" class="btn-outline" style="min-height:36px;padding:6px 12px">
                  {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
              </form>
              @if(($user->registrations_count ?? 0) === 0)
                <form
                  method="post"
                  action="{{ route('pengelola.pengguna.hapus', $user) }}"
                  data-confirm="Hapus permanen pengguna {{ $user->name }} ({{ $user->username }})? Tindakan ini tidak dapat dibatalkan."
                  data-confirm-title="Konfirmasi Hapus Pengguna"
                  data-confirm-label="Ya, Hapus"
                  data-confirm-variant="danger"
                >
                  @csrf @method('DELETE')
                  <button type="submit" class="btn-danger confirm-delete" style="min-height:36px;padding:6px 12px">Hapus</button>
                </form>
              @endif
            @endif
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="5">{{ $emptyText ?? 'Belum ada pengguna.' }}</td></tr>
    @endforelse
  </tbody>
</x-table-wrapper>
<div style="margin-top:14px">{{ $users->links() }}</div>
