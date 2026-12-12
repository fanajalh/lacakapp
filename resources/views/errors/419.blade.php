@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Halaman Kedaluwarsa')
@section('badge_class', 'badge-amber')
@section('message', 'Formulir atau sesi Anda telah kedaluwarsa karena terlalu lama tidak aktif atau token keamanan (CSRF) sudah tidak berlaku.')
@section('hint', 'Muat ulang halaman lalu kirim ulang formulir Anda untuk melanjutkan.')
@section('show_reload', '1')
