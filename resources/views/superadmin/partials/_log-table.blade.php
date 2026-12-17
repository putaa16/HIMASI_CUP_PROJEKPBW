<x-table-wrapper>
  <thead>
    <tr>
      <th>Waktu</th>
      <th>Pengguna</th>
      <th>Aksi</th>
      <th>Subjek</th>
      <th>Deskripsi</th>
      <th>IP Address</th>
    </tr>
  </thead>
  <tbody>
    @forelse($logs as $log)
      <tr>
        <td style="white-space:nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
        <td>
          @if($log->user)
            <strong>{{ $log->user->name }}</strong><br>
            <small style="color:var(--muted)">{{ $log->user->username }} ({{ $log->user->roleEnum()->label() }})</small>
          @else
            <span style="color:var(--muted)">Sistem / Tamu</span>
          @endif
        </td>
        <td><strong>{{ $log->action }}</strong></td>
        <td><small style="color:var(--muted)">{{ $log->subjectLabel() }}</small></td>
        <td>{{ $log->description ?: '-' }}</td>
        <td><small style="color:var(--muted)">{{ $log->ip_address ?: '-' }}</small></td>
      </tr>
    @empty
      <tr><td colspan="6">{{ $emptyText ?? 'Belum ada catatan aktivitas yang sesuai.' }}</td></tr>
    @endforelse
  </tbody>
</x-table-wrapper>
<div style="margin-top:14px">{{ $logs->links() }}</div>
