<x-table-wrapper>
  <thead>
    <tr>
      <th class="col-nowrap">Waktu</th>
      <th>Pengguna</th>
      <th>Aksi</th>
      <th class="col-nowrap">Subjek</th>
      <th>Deskripsi</th>
      <th class="col-num">IP Address</th>
    </tr>
  </thead>
  <tbody>
    @forelse($logs as $log)
      <tr>
        <td class="col-nowrap cell-mono" style="color:var(--ink-secondary)">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
        <td>
          @if($log->user)
            <span class="cell-title">{{ $log->user->name }}</span>
            <span class="cell-sub">{{ $log->user->username }} • {{ $log->user->roleEnum()->label() }}</span>
          @else
            <span class="cell-sub" style="margin-top:0">Sistem / Tamu</span>
          @endif
        </td>
        <td><span class="cell-title" style="font-size:13.5px">{{ $log->action }}</span></td>
        <td class="col-nowrap"><span class="cell-sub" style="margin-top:0">{{ $log->subjectLabel() }}</span></td>
        <td style="max-width:340px">{{ $log->description ?: '-' }}</td>
        <td class="col-num cell-mono" style="color:var(--muted)">{{ $log->ip_address ?: '-' }}</td>
      </tr>
    @empty
      <tr><td colspan="6" class="table-empty">{{ $emptyText ?? 'Belum ada catatan aktivitas yang sesuai.' }}</td></tr>
    @endforelse
  </tbody>
</x-table-wrapper>
<div class="admin-pagination">{{ $logs->links() }}</div>
