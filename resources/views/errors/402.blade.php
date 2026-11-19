@extends('errors.layout')

@section('code', '402')
@section('title', 'Langganan Diperlukan')
@section('message', \App\Support\PesanGalat::untuk($exception ?? null, 'Fitur ini memerlukan langganan aktif. Perpanjang langganan tim Anda untuk melanjutkan.'))
