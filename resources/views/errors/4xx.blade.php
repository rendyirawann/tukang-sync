@extends('errors.layout')

@section('code', (string) ($exception?->getStatusCode() ?? 400))
@section('title', 'Permintaan Tidak Dapat Diproses')
@section('message', \App\Support\PesanGalat::untuk($exception ?? null, 'Permintaan Anda tidak dapat diproses. Periksa kembali alamat atau isian, lalu coba lagi.'))
