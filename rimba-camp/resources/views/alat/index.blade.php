@extends('layouts.app')

@section('judul', $kategoriAktif ? 'Sewa ' . $kategoriAktif->nama . ' Camping' : 'Katalog Sewa Alat Camping')
@section('deskripsi', $kategoriAktif ? $kategoriAktif->deskripsi . ' Cek harga dan ketersediaan di Rimba Camp.' : 'Daftar alat camping yang bisa disewa di Rimba Camp lengkap dengan harga per hari dan sisa unit di setiap tanggal.')
@section('canonical', $kategoriAktif ? url('/kategori/' . $kategoriAktif->slug) : url('/alat'))

@section('isi')
    <header class="judul-halaman">
        <div class="wadah">
            <h1>{{ $kategoriAktif ? $kategoriAktif->nama : 'Katalog alat camping' }}</h1>
            <p>{{ $kategoriAktif ? $kategoriAktif->deskripsi : 'Isi tanggal berangkat untuk melihat alat yang masih kosong.' }}</p>

            <form class="saring" id="saring" role="search" data-form-tanggal data-kategori="{{ $kategoriAktif?->slug }}">
                <div class="isian">
                    <label for="q">Cari alat</label>
                    <input type="search" id="q" name="q" placeholder="Contoh: tenda" maxlength="100">
                </div>
                <div class="isian">
                    <label for="mulai">Ambil</label>
                    <input type="date" id="mulai" name="mulai">
                </div>
                <div class="isian">
                    <label for="selesai">Kembali</label>
                    <input type="date" id="selesai" name="selesai">
                </div>
                <div class="isian">
                    <label for="urut">Urutkan</label>
                    <select id="urut" name="urut">
                        <option value="nama">Nama A sampai Z</option>
                        <option value="termurah">Harga termurah</option>
                        <option value="termahal">Harga termahal</option>
                    </select>
                </div>
                <div class="penuh">
                    <label><input type="checkbox" name="tersedia" value="1"> Hanya yang tersedia</label>
                    <span id="hasil-saring" aria-live="polite" class="redup"></span>
                </div>
            </form>
        </div>
    </header>

    <div class="wadah">
        <nav class="kategori-tab" aria-label="Kategori alat">
            <a href="{{ url('/alat') }}" @if (! $kategoriAktif) aria-current="page" @endif>Semua</a>
            @foreach ($kategori as $item)
                <a href="{{ url('/kategori/' . $item->slug) }}" @if ($kategoriAktif && $kategoriAktif->id === $item->id) aria-current="page" @endif>{{ $item->nama }}</a>
            @endforeach
        </nav>

        <h2 class="hanya-baca">Daftar alat</h2>
        {{-- Daftar awal berasal dari Eloquent agar terbaca mesin pencari, lalu diperbarui lewat GET /api/katalog --}}
        <ul class="kisi-alat" id="daftar-alat">
            @forelse ($alat as $item)
                @include('partials.kartu-alat', ['item' => $item])
            @empty
                <li class="kosong">Belum ada alat di kategori ini.</li>
            @endforelse
        </ul>
    </div>
@endsection

@push('skrip')
    <script type="module" src="{{ asset('js/katalog.js') }}"></script>
@endpush
