@extends('layouts.admin')

@section('judul', 'Data Alat')

@section('konten')
    <header>
        <h1>Data alat</h1>
        <a class="tombol" href="{{ url('/admin/alat/create') }}">Tambah alat</a>
    </header>
    <div id="tabel-alat"><p class="memuat">Memuat data alat.</p></div>
@endsection

@push('skrip')
    <script type="module" src="{{ asset('js/admin-alat.js') }}"></script>
@endpush
