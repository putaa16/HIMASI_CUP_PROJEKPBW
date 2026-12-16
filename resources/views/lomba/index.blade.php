@extends('layouts.app')
@section('title','Perlombaan')
@section('kelas','lebar')
@section('isi')
<div class="content">
  <div class="page-head">
    <div>
      <p>Kategori kompetisi</p>
      <h1>Perlombaan</h1>
    </div>
  </div>
  @include('lomba.daftar-lomba')
</div>
@endsection