@extends('layouts.app')
@section('title','Login')
@section('isi')
<div class="content auth-page"><section class="panel auth-panel"><p class="auth-eyebrow">Selamat datang kembali</p><h1>Masuk ke akun</h1>
@if(session('ok'))<div class="notice success" role="status">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
<form method="post">@csrf
@include('auth.field',['n'=>'username','l'=>'Username','t'=>'text'])
@include('auth.field',['n'=>'password','l'=>'Password','t'=>'password'])
<button class="btn" type="submit">Masuk</button></form>
<p><a href="{{ route('password.forgot') }}">Lupa password?</a></p><p>Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p></section></div>
@endsection
