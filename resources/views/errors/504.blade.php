@extends('errors.layout')

@section('code', '504')
@section('title', 'Gateway Timeout')
@section('badge_class', 'badge-rose')
@section('message', 'Server tidak menerima respons tepat waktu dari layanan upstream sehingga koneksi terputus.')
@section('hint', 'Periksa koneksi internet Anda atau coba muat ulang halaman beberapa saat lagi.')
@section('show_reload', '1')
