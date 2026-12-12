@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu Banyak Permintaan')
@section('badge_class', 'badge-amber')
@section('message', 'Anda mengirim terlalu banyak permintaan dalam waktu singkat. Sistem membatasi akses sementara demi keamanan.')
@section('hint', 'Tunggu sekitar 1 menit lalu coba muat ulang halaman atau ulangi permintaan Anda.')
@section('show_reload', '1')
