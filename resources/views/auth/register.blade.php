@extends('layouts.app')
@section('title','Buat akun')
@section('isi')
<div class="content auth-page"><section class="panel auth-panel"><p class="auth-eyebrow">Bergabung ke kompetisi</p><h1>Buat akun peserta</h1>
<form method="post">@csrf
@include('auth.field',['n'=>'name','l'=>'Nama lengkap','t'=>'text'])
@include('auth.field',['n'=>'phone','l'=>'Nomor WhatsApp','t'=>'tel'])
@include('auth.field',['n'=>'username','l'=>'Username','t'=>'text'])
@include('auth.field',['n'=>'password','l'=>'Password','t'=>'password'])
@include('auth.field',['n'=>'password_confirmation','l'=>'Ulangi password','t'=>'password'])
<button class="btn" type="submit">Daftar</button></form>
<p>Sudah punya akun? <a href="{{ route('login') }}">Login</a></p></section></div>
@endsection
