@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Gangguan pada Server')
@section('badge_class', 'badge-rose')
@section('message', 'Maaf, server mengalami kendala internal saat memproses permintaan Anda. Tim kami telah mencatat gangguan ini.')
@section('hint', 'Coba muat ulang halaman beberapa saat lagi. Jika masalah terus terjadi, hubungi pengelola sistem Lacak.app.')
@section('show_reload', '1')
