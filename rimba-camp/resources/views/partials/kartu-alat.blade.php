{{-- Week 12: path dari database dibentuk menjadi URL gambar --}}
<li class="alat">
    <img src="{{ $item->image ? asset('storage/' . $item->image) : asset('img/alat-kosong.svg') }}" alt="{{ $item->nama }}" width="800" height="600" loading="lazy">
    <h3><a href="{{ url('/alat/' . $item->slug) }}">{{ $item->nama }}</a></h3>
    <p class="harga"><strong class="angka">Rp{{ number_format($item->harga_sewa, 0, ',', '.') }}</strong> per hari</p>
    <div data-jadwal="{{ $item->id }}"></div>
</li>
