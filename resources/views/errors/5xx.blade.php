@extends('errors.layout')

@section('code', (string) ($exception?->getStatusCode() ?? 500))
@section('title', 'Terjadi Gangguan')
@section('message', 'Server sedang mengalami gangguan. Tim kami sudah mencatatnya, silakan coba beberapa saat lagi.')
