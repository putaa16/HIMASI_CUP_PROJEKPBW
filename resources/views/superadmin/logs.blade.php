@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('admin', '1')
@section('isi')
<h1>Log Aktivitas Sistem</h1>
<x-alert />

<div class="panel" style="margin-bottom:20px">
  <form method="GET" action="{{ route('pengelola.logs') }}" class="filterbar" style="margin-bottom:0">
    @if($group !== 'all')
      <input type="hidden" name="group" value="{{ $group }}">
    @endif
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari aksi, deskripsi, username, atau IP">
    <select name="user_id" aria-label="Filter pengguna">
      <option value="">Semua pengguna</option>
      <optgroup label="Pengurus">
        @foreach($pengurusActors as $actor)
          <option value="{{ $actor->id }}" @selected((string) request('user_id') === (string) $actor->id)>
            {{ $actor->name }} ({{ $actor->username }})
          </option>
        @endforeach
      </optgroup>
      <optgroup label="Peserta">
        @foreach($pesertaActors as $actor)
          <option value="{{ $actor->id }}" @selected((string) request('user_id') === (string) $actor->id)>
            {{ $actor->name }} ({{ $actor->username }})
          </option>
        @endforeach
      </optgroup>
    </select>
    <input type="date" name="from" value="{{ request('from') }}" aria-label="Tanggal mulai">
    <input type="date" name="to" value="{{ request('to') }}" aria-label="Tanggal selesai">
    <button type="submit" class="btn">Filter</button>
    @if(request()->hasAny(['q', 'user_id', 'from', 'to']))
      <a href="{{ route('pengelola.logs', $group !== 'all' ? ['group' => $group] : []) }}" class="btn-outline">Reset</a>
    @endif
  </form>
</div>

@php($baseFilterParams = request()->only(['q', 'user_id', 'from', 'to']))
<div class="group-tabs" role="tablist" aria-label="Kelompok log aktivitas">
  <a href="{{ route('pengelola.logs', array_merge($baseFilterParams, ['group' => 'all'])) }}" class="group-tab {{ $group === 'all' ? 'active' : '' }}">
    Semua (Terpisah)
    <span class="group-badge">{{ $pengurusLogs->total() + $pesertaLogs->total() }}</span>
  </a>
  <a href="{{ route('pengelola.logs', array_merge($baseFilterParams, ['group' => 'pengurus'])) }}" class="group-tab {{ $group === 'pengurus' ? 'active' : '' }}">
    Log Pengurus
    <span class="group-badge">{{ $pengurusLogs->total() }}</span>
  </a>
  <a href="{{ route('pengelola.logs', array_merge($baseFilterParams, ['group' => 'peserta'])) }}" class="group-tab {{ $group === 'peserta' ? 'active' : '' }}">
    Log Peserta
    <span class="group-badge">{{ $pesertaLogs->total() }}</span>
  </a>
</div>

@if($group === 'all' || $group === 'pengurus')
  <div class="panel" style="margin-bottom:20px">
    <div class="panel-head-row">
      <h2>Log Aktivitas Pengurus</h2>
      <span class="group-pill">Admin, Bendahara, Ketua, Super Admin ({{ $pengurusLogs->total() }})</span>
    </div>
    @include('superadmin.partials._log-table', [
      'logs' => $pengurusLogs,
      'emptyText' => 'Belum ada catatan aktivitas pengurus yang sesuai.',
    ])
  </div>
@endif

@if($group === 'all' || $group === 'peserta')
  <div class="panel">
    <div class="panel-head-row">
      <h2>Log Aktivitas Peserta</h2>
      <span class="group-pill">Aktivitas Akun Peserta ({{ $pesertaLogs->total() }})</span>
    </div>
    @include('superadmin.partials._log-table', [
      'logs' => $pesertaLogs,
      'emptyText' => 'Belum ada catatan aktivitas peserta yang sesuai.',
    ])
  </div>
@endif
@endsection
