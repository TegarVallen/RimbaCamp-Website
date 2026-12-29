<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Week 14: setiap halaman punya title, description, dan canonical sendiri --}}
    <title>@yield('judul') | Rimba Camp</title>
    <meta name="description" content="@yield('deskripsi', 'Sewa alat camping online di Rimba Camp.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta name="robots" content="@yield('robots', 'index, follow')">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Rimba Camp">
    <meta property="og:title" content="@yield('judul')">
    <meta property="og:description" content="@yield('deskripsi', 'Sewa alat camping online di Rimba Camp.')">
    <meta property="og:image" content="@yield('gambar', asset('img/rimba-camp.jpg'))">
    <meta property="og:url" content="@yield('canonical', url()->current())">

    {{-- Week 13: halaman di port 3000 memanggil API di port 8000 (lintas origin) --}}
    <meta name="api-url" content="{{ (int) request()->getPort() === config('rimba.frontend_port') ? config('rimba.api_url') : url('/api') }}">
    <meta name="situs-url" content="{{ url('/') }}">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/bitter.woff') }}" as="font" type="font/woff" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('kepala')
</head>
<body>
    <a class="lewati" href="#isi">Langsung ke isi halaman</a>

    <header class="kepala">
        <div class="wadah">
            <a class="merek" href="{{ url('/') }}">
                <img src="{{ asset('img/logo.svg') }}" alt="" width="37" height="37">
                Rimba Camp
            </a>
            <button class="tombol tombol-garis tombol-kecil buka-menu" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
            <nav class="menu" id="menu" aria-label="Menu utama">
                <a href="{{ url('/alat') }}" @if (request()->is('alat*', 'kategori*')) aria-current="page" @endif>Katalog alat</a>
                <a href="{{ url('/keranjang') }}" @if (request()->is('keranjang')) aria-current="page" @endif>Keranjang <span class="lencana" data-jumlah-keranjang hidden></span></a>
                <a href="{{ url('/masuk') }}" data-tamu>Masuk</a>
                <a class="tombol tombol-kecil" href="{{ url('/daftar') }}" data-tamu>Daftar</a>
                <a href="{{ url('/dasbor') }}" data-anggota hidden>Dasbor <span class="lencana" data-jumlah-pengingat hidden></span></a>
                <a href="{{ url('/admin') }}" data-admin hidden>Kelola toko</a>
                <button class="tombol tombol-garis tombol-kecil" type="button" data-keluar data-anggota hidden>Keluar</button>
            </nav>
        </div>
    </header>

    <main id="isi">
        @yield('isi')
    </main>

    <footer class="kaki">
        <div class="wadah">
            <div>
                <p><strong>Rimba Camp</strong></p>
                <p>{{ config('rimba.toko.alamat') }}</p>
                @if (config('rimba.toko.telepon'))
                    <p>{{ config('rimba.toko.telepon') }}</p>
                @endif
            </div>
            <nav aria-label="Menu kaki">
                <ul>
                    <li><a href="{{ url('/alat') }}">Katalog alat</a></li>
                    <li><a href="{{ url('/#cara-sewa') }}">Cara sewa</a></li>
                    <li><a href="{{ url('/#lokasi') }}">Lokasi toko</a></li>
                </ul>
            </nav>
        </div>
    </footer>

    <div class="kabar" id="kabar" role="status" aria-live="polite"></div>

    <script type="module" src="{{ asset('js/app.js') }}"></script>
    @stack('skrip')
</body>
</html>
