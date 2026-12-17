@extends('layouts.app')
@section('title', 'Perlombaan')
@section('isi')
<div class="content">
  <div class="page-head">
    <div>
      <p>Kategori kompetisi</p>
      <h1>Perlombaan</h1>
    </div>
  </div>

  @include('public.lomba._list')
</div>
@endsection
