@extends('errors.layout')

@section('code', '401')
@section('title', 'Perlu Masuk')
@section('message', \App\Support\PesanGalat::untuk($exception ?? null, 'Anda perlu masuk terlebih dahulu untuk membuka halaman ini.'))

@section('actions')
    <a href="{{ url('/') }}#masuk" class="btn btn-emas">Masuk</a>
    <a href="{{ url('/') }}" class="btn btn-garis">Beranda</a>
@endsection
