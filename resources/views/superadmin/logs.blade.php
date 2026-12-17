@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('admin', '1')
@section('isi')
<h1>Log Aktivitas Sistem</h1>
<x-alert />

<div class="panel">
  <form method="GET" action="{{ route('pengelola.logs') }}" class="filterbar">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari aksi, deskripsi, username, atau IP">
    <select name="user_id" aria-label="Filter pengguna">
      <option value="">Semua pengguna</option>
      @foreach($actors as $actor)
        <option value="{{ $actor->id }}" @selected((string) request('user_id') === (string) $actor->id)>
          {{ $actor->name }} ({{ $actor->username }})
        </option>
      @endforeach
    </select>
    <input type="date" name="from" value="{{ request('from') }}" aria-label="Tanggal mulai">
    <input type="date" name="to" value="{{ request('to') }}" aria-label="Tanggal selesai">
    <button type="submit" class="btn">Filter</button>
    @if(request()->hasAny(['q', 'user_id', 'from', 'to']))
      <a href="{{ route('pengelola.logs') }}" class="btn-outline">Reset</a>
    @endif
  </form>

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
              <small style="color:var(--muted)">{{ $log->user->username }} ({{ $log->user->role }})</small>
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
        <tr><td colspan="6">Belum ada catatan aktivitas yang sesuai.</td></tr>
      @endforelse
    </tbody>
  </x-table-wrapper>

  <div style="margin-top:14px">{{ $logs->links() }}</div>
</div>
@endsection
