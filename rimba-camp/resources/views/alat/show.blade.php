@extends('layouts.app')

@section('judul', 'Sewa ' . $alat->nama)
@section('deskripsi', \Illuminate\Support\Str::limit($alat->deskripsi, 150))
@section('canonical', url('/alat/' . $alat->slug))
@section('gambar', $alat->image_url)

@push('kepala')
    {{-- Data terstruktur untuk mesin pencari, disusun di controller --}}
    <script type="application/ld+json">{!! $dataTerstruktur !!}</script>
@endpush

@section('isi')
    <div class="wadah">
        <article class="detail">
            <img src="{{ $alat->image_url }}" alt="{{ $alat->nama }}" width="800" height="600" fetchpriority="high">
            <div class="detail-info">
                <nav class="remah" aria-label="Lokasi halaman">
                    <a href="{{ url('/alat') }}">Katalog</a> / <a href="{{ url('/kategori/' . $alat->kategori->slug) }}">{{ $alat->kategori->nama }}</a>
                </nav>
                <h1>{{ $alat->nama }}</h1>
                <p class="harga"><strong class="angka">Rp{{ number_format($alat->harga_sewa, 0, ',', '.') }}</strong> per hari</p>

                <section class="kalender" id="kalender" aria-label="Kalender ketersediaan"
                    data-id="{{ $alat->id }}" data-slug="{{ $alat->slug }}" data-nama="{{ $alat->nama }}"
                    data-harga="{{ $alat->harga_sewa }}" data-stok="{{ $alat->stok }}" data-gambar="{{ $alat->image_url }}">
                    <p class="memuat">Memuat kalender.</p>
                </section>
            </div>
            <div class="uraian">
                <h2>Tentang alat ini</h2>
                <p style="margin-top:.6rem">{!! nl2br(e($alat->deskripsi)) !!}</p>
                <p style="margin-top:.8rem">Toko punya <strong>{{ $alat->stok }} unit</strong>. Terlambat mengembalikan dikenai denda sebesar harga sewa per hari.</p>
            </div>
        </article>

        @if ($serupa->count())
            <section class="bagian" aria-labelledby="judul-serupa">
                <div class="kepala-bagian"><h2 id="judul-serupa">Alat lain di {{ strtolower($alat->kategori->nama) }}</h2></div>
                <ul class="kisi-alat">
                    @foreach ($serupa as $item)
                        @include('partials.kartu-alat', ['item' => $item])
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection

@push('skrip')
    <script type="module" src="{{ asset('js/detail.js') }}"></script>
@endpush
