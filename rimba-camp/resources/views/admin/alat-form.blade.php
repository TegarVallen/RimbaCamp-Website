@extends('layouts.admin')

@section('judul', $alat ? 'Ubah Alat' : 'Tambah Alat')

@section('konten')
    <header><h1>{{ $alat ? 'Ubah ' . $alat->nama : 'Tambah alat' }}</h1></header>

    {{-- Dikirim dengan FormData (multipart/form-data) ke POST /api/alat atau PUT /api/alat/{id} --}}
    <form class="form" id="form-alat" enctype="multipart/form-data" data-id="{{ $alat?->id }}" novalidate style="max-width:42rem">
        <div class="pesan pesan-salah" data-galat hidden></div>
        <div class="isian">
            <label for="nama">Nama alat</label>
            <input type="text" id="nama" name="nama" value="{{ $alat?->nama }}" maxlength="100" required>
        </div>
        <div class="isian">
            <label for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id" required>
                <option value="">Pilih kategori</option>
                @foreach ($kategori as $item)
                    <option value="{{ $item->id }}" @if ($alat && $alat->kategori_id === $item->id) selected @endif>{{ $item->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="dua">
            <div class="isian">
                <label for="harga_sewa">Harga sewa per hari (Rp)</label>
                <input type="number" id="harga_sewa" name="harga_sewa" value="{{ $alat?->harga_sewa }}" min="1000" step="500" required>
            </div>
            <div class="isian">
                <label for="stok">Stok (unit)</label>
                <input type="number" id="stok" name="stok" value="{{ $alat?->stok }}" min="0" required>
            </div>
        </div>
        <div class="isian">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" maxlength="2000" required>{{ $alat?->deskripsi }}</textarea>
        </div>
        <div class="isian">
            <span class="label">Gambar</span>
            <div class="taruh-file" id="taruh-file">
                <label for="image"><strong>Pilih gambar</strong> atau seret ke sini</label>
                <input type="file" id="image" name="image" accept="image/*">
                <span class="redup">Maksimal 2 MB. Gambar besar dikecilkan otomatis.</span>
                <button class="tombol tombol-garis" type="button" id="buka-kamera">Foto dengan kamera</button>
                <div id="pratinjau">
                    @if ($alat)
                        <img class="pratinjau" src="{{ $alat->image_url }}" alt="Gambar {{ $alat->nama }} saat ini">
                    @endif
                </div>
            </div>
        </div>
        <div class="aksi">
            <button class="tombol" type="submit">{{ $alat ? 'Simpan perubahan' : 'Tambah alat' }}</button>
            <a href="{{ url('/admin/alat') }}">Batal</a>
        </div>
    </form>
@endsection

@push('skrip')
    <script type="module" src="{{ asset('js/admin-alat.js') }}"></script>
@endpush
