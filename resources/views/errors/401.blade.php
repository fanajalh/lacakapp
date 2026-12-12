@extends('errors.layout')

@section('code', '401')
@section('title', 'Autentikasi Diperlukan')
@section('badge_class', 'badge-amber')
@section('message', 'Anda perlu masuk terlebih dahulu menggunakan akun yang terdaftar untuk mengakses halaman ini.')
@section('hint', 'Pastikan Anda telah login menggunakan Email atau NISN yang terverifikasi.')
@section('extra_actions')
    <a href="/login" class="btn btn-secondary">Masuk ke Akun</a>
@endsection
