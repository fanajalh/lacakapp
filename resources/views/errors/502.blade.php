@extends('errors.layout')

@section('code', '502')
@section('title', 'Bad Gateway')
@section('badge_class', 'badge-rose')
@section('message', 'Server menerima respons yang tidak valid dari layanan upstream (gateway) saat meneruskan permintaan Anda.')
@section('hint', 'Gangguan ini biasanya bersifat sementara. Silakan tunggu beberapa detik lalu muat ulang halaman.')
@section('show_reload', '1')
