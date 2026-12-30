<x-table-wrapper>
  <thead>
    <tr>
      <th>Nama</th>
      <th>Email</th>
      <th>Username &amp; WA</th>
      <th class="col-nowrap">Peran</th>
      <th class="col-status">Status</th>
      <th class="col-actions">Aksi</th>
    </tr>
  </thead>
  <tbody>
    @forelse($users as $user)
      <tr>
        <td><span class="cell-title">{{ $user->name }}</span></td>
        <td>
          @if($user->email)
            <span class="cell-sub" style="margin-top:0;color:var(--ink-secondary)">{{ $user->email }}</span>
          @else
            <span class="cell-sub" style="margin-top:0">-</span>
          @endif
        </td>
        <td>
          <span class="cell-title cell-mono" style="font-size:13px">{{ $user->username }}</span>
          <span class="cell-sub table-num">{{ $user->phone }}</span>
        </td>
        <td class="col-nowrap">
          <span class="role-pill-inline">{{ $user->roleEnum()->label() }}</span>
        </td>
        <td class="col-status">
          <x-status-badge :status="$user->is_active ? 'aktif' : 'nonaktif'" />
        </td>
        <td class="col-actions">
          <div class="table-actions">
            <button
              type="button"
              class="btn-outline table-btn"
              data-open-edit-user="1"
              data-action="{{ route('pengelola.pengguna.update', $user) }}"
              data-name="{{ $user->name }}"
              data-email="{{ $user->email ?? '' }}"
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
                <button type="submit" class="btn-outline table-btn">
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
                  <button type="submit" class="btn-danger confirm-delete table-btn">Hapus</button>
                </form>
              @endif
            @endif
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="table-empty">{{ $emptyText ?? 'Belum ada pengguna.' }}</td></tr>
    @endforelse
  </tbody>
</x-table-wrapper>
<div class="admin-pagination">{{ $users->links() }}</div>
