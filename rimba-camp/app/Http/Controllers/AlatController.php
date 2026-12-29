<?php

namespace App\Http\Controllers;

use App\Models\Alat;
use App\Models\Kategori;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * CRUD alat (padanan ProgramController pada materi).
 *
 * index()   READ       GET    /alat            -> halaman katalog (Blade)
 *                      GET    /api/alat        -> JSON, wajib token
 * show()    READ       GET    /alat/{slug}     -> halaman detail (Blade)
 *                      GET    /api/alat/{id}   -> JSON, wajib token
 * create()  FORM       GET    /admin/alat/create
 * store()   CREATE     POST   /api/alat
 * edit()    FORM EDIT  GET    /admin/alat/{id}/edit
 * update()  UPDATE     PUT    /api/alat/{id}
 * destroy() DELETE     DELETE /api/alat/{id}
 */
class AlatController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $alat = Alat::with('kategori')->orderBy('nama')->get();

        if ($request->is('api/*')) {
            return response()->json(['data' => $alat]);
        }

        return view('alat.index', [
            'alat' => $alat,
            'kategori' => Kategori::orderBy('nama')->get(),
            'kategoriAktif' => null,
        ]);
    }

    /** Halaman katalog untuk satu kategori: /kategori/tenda */
    public function kategori(string $slug): View
    {
        $aktif = Kategori::where('slug', $slug)->firstOrFail();

        return view('alat.index', [
            'alat' => Alat::with('kategori')->where('kategori_id', $aktif->id)->orderBy('nama')->get(),
            'kategori' => Kategori::orderBy('nama')->get(),
            'kategoriAktif' => $aktif,
        ]);
    }

    public function show(Request $request, string $id): View|JsonResponse
    {
        if ($request->is('api/*')) {
            return response()->json(['data' => Alat::with('kategori')->findOrFail($id)]);
        }

        // Pada halaman web, alamatnya memakai slug agar mudah dibaca (Week 14)
        $alat = Alat::with('kategori')->where('slug', $id)->firstOrFail();

        return view('alat.show', [
            'alat' => $alat,
            'serupa' => Alat::with('kategori')
                ->where('kategori_id', $alat->kategori_id)
                ->where('id', '!=', $alat->id)
                ->orderBy('nama')
                ->limit(3)
                ->get(),
            'dataTerstruktur' => $this->dataTerstruktur([
                '@type' => 'Product',
                'name' => $alat->nama,
                'description' => $alat->deskripsi,
                'image' => $alat->image_url,
                'category' => $alat->kategori->nama,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => $alat->harga_sewa,
                    'priceCurrency' => 'IDR',
                    'url' => url('/alat/'.$alat->slug),
                    'businessFunction' => 'http://purl.org/goodrelations/v1#LeaseOut',
                ],
            ]),
        ]);
    }

    public function create(): View
    {
        return view('admin.alat-form', [
            'alat' => null,
            'kategori' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->aturan(),
            'image' => 'required|image|max:2048',
        ]);

        // File disimpan ke storage/app/public/alat, yang masuk database hanya path-nya
        $data['image'] = $request->file('image')->store('alat', 'public');
        $data['slug'] = Alat::buatSlug($data['nama']);

        $alat = Alat::create($data);

        return response()->json([
            'message' => 'Alat berhasil ditambahkan.',
            'data' => $alat->load('kategori'),
        ], 201);
    }

    public function edit(string $id): View
    {
        return view('admin.alat-form', [
            'alat' => Alat::findOrFail($id),
            'kategori' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $alat = Alat::findOrFail($id);

        $data = $request->validate([
            ...$this->aturan(),
            'image' => 'nullable|image|max:2048', // kosong berarti gambar lama dipakai
        ]);

        unset($data['image']);
        $gambarLama = null;

        if ($request->hasFile('image')) {
            $gambarLama = $alat->image;
            $data['image'] = $request->file('image')->store('alat', 'public');
        }

        // Slug tidak ikut diubah supaya tautan yang sudah tersebar tetap berfungsi
        $alat->update($data);

        if ($gambarLama) {
            Storage::disk('public')->delete($gambarLama);
        }

        return response()->json([
            'message' => 'Alat berhasil diperbarui.',
            'data' => $alat->load('kategori'),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $alat = Alat::findOrFail($id);

        $masihDipesan = $alat->items()
            ->whereHas('pesanan', fn ($query) => $query->whereIn('status', Pesanan::STATUS_AKTIF))
            ->exists();

        if ($masihDipesan) {
            return response()->json([
                'message' => 'Alat ini masih ada di pesanan yang berjalan. Selesaikan atau batalkan pesanannya dulu.',
            ], 409);
        }

        $gambar = $alat->image;
        $alat->delete();

        if ($gambar) {
            Storage::disk('public')->delete($gambar);
        }

        return response()->json(['message' => 'Alat berhasil dihapus.']);
    }

    /** Aturan yang sama untuk tambah dan ubah. */
    private function aturan(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'deskripsi' => 'required|string|max:2000',
            'kategori_id' => 'required|integer|exists:kategori,id',
            'harga_sewa' => 'required|integer|min:1000|max:10000000',
            'stok' => 'required|integer|min:0|max:1000',
        ];
    }
}
