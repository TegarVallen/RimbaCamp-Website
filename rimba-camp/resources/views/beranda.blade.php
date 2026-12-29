@extends('layouts.app')

@section('judul', 'Sewa Alat Camping Online')
@section('deskripsi', 'Cek ketersediaan, harga, dan pesan tenda, sleeping bag, carrier, serta alat masak camping secara online di Rimba Camp.')
@section('canonical', url('/'))

@push('kepala')
    {{-- Data terstruktur untuk mesin pencari, disusun di controller --}}
    <script type="application/ld+json">{!! $dataTerstruktur !!}</script>
@endpush

@section('isi')
    <section class="hero" aria-labelledby="judul-hero">
        <div class="wadah">
            <h1 id="judul-hero">Cek alat yang kosong di tanggal kamu berangkat</h1>
            <p>Tenda, sleeping bag, sampai kompor. Sisa unit tiap hari terlihat sebelum kamu memesan.</p>
            <form class="cari-tanggal" action="{{ url('/alat') }}" method="get" data-form-tanggal>
                <div class="isian">
                    <label for="mulai">Ambil</label>
                    <input type="date" id="mulai" name="mulai" required>
                </div>
                <div class="isian">
                    <label for="selesai">Kembali</label>
                    <input type="date" id="selesai" name="selesai" required>
                </div>
                <button class="tombol tombol-utama" type="submit">Lihat alat</button>
            </form>
        </div>
    </section>

    <section class="wadah bagian" aria-labelledby="judul-kategori">
        <div class="kepala-bagian"><h2 id="judul-kategori">Cari menurut kebutuhan</h2></div>
        <ul class="daftar-kategori">
            @foreach ($kategori as $item)
                <li>
                    <a href="{{ url('/kategori/' . $item->slug) }}">
                        <h3>{{ $item->nama }}</h3>
                        <p class="redup">{{ $item->deskripsi }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="wadah bagian" aria-labelledby="judul-pilihan">
        <div class="kepala-bagian">
            <h2 id="judul-pilihan">Jadwal alat 14 hari ke depan</h2>
            <a href="{{ url('/alat') }}">Buka semua alat</a>
        </div>
        <ul class="kisi-alat">
            @foreach ($alat as $item)
                @include('partials.kartu-alat', ['item' => $item])
            @endforeach
        </ul>
    </section>

    <section class="wadah bagian" id="cara-sewa" aria-labelledby="judul-cara">
        <div class="kepala-bagian"><h2 id="judul-cara">Cara sewa</h2></div>
        <ol class="langkah">
            <li><h3>Pilih tanggal dan alat</h3><p>Kalender di setiap alat menunjukkan sisa unit per hari.</p></li>
            <li><h3>Isi pemesanan</h3><p>Ambil sendiri di toko, atau minta diantar ke titik lokasimu.</p></li>
            <li><h3>Unggah identitas dan bukti bayar</h3><p>Foto langsung dari kamera atau pilih file dari perangkat.</p></li>
            <li><h3>Ambil dan kembalikan</h3><p>Pengingat muncul sehari sebelum dan pada hari ambil serta kembali.</p></li>
        </ol>
    </section>

    <section class="lokasi bagian" id="lokasi" aria-labelledby="judul-lokasi">
        <div class="wadah">
            <div>
                <h2 id="judul-lokasi">Lokasi toko</h2>
                <p style="margin:.7rem 0">{{ config('rimba.toko.alamat') }}</p>
                <p>Pengantaran sampai {{ config('rimba.radius_antar_km') }} km dari toko, Rp{{ number_format(config('rimba.ongkir_per_km'), 0, ',', '.') }} per km.</p>
                <p id="jarak-toko" style="margin:1rem 0" aria-live="polite"></p>
                <div class="aksi">
                    <button class="tombol" type="button" id="cek-jarak"
                        data-lat="{{ config('rimba.toko.latitude') }}" data-lng="{{ config('rimba.toko.longitude') }}" data-radius="{{ config('rimba.radius_antar_km') }}">Hitung jarak dari lokasiku</button>
                    <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ config('rimba.toko.latitude') }},{{ config('rimba.toko.longitude') }}" target="_blank" rel="noopener">Buka rute di Google Maps</a>
                </div>
            </div>
            <iframe class="peta" title="Peta lokasi toko Rimba Camp" loading="lazy"
                src="https://www.openstreetmap.org/export/embed.html?bbox={{ config('rimba.toko.longitude') - 0.012 }},{{ config('rimba.toko.latitude') - 0.008 }},{{ config('rimba.toko.longitude') + 0.012 }},{{ config('rimba.toko.latitude') + 0.008 }}&amp;layer=mapnik&amp;marker={{ config('rimba.toko.latitude') }},{{ config('rimba.toko.longitude') }}"></iframe>
        </div>
    </section>
@endsection

@push('skrip')
    <script type="module" src="{{ asset('js/beranda.js') }}"></script>
@endpush
