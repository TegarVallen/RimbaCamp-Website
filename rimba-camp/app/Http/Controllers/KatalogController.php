<?php

namespace App\Http\Controllers;

use App\Models\Alat;
use App\Services\KetersediaanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Data katalog yang boleh dibaca tanpa login: pencarian, filter, dan ketersediaan. */
class KatalogController extends Controller
{
    private const HARI_JADWAL = 14;

    public function __construct(private KetersediaanService $ketersediaan)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => 'nullable|string|max:100',
            'kategori' => 'nullable|string|max:80',
            'harga_max' => 'nullable|integer|min:0',
            'mulai' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'selesai' => 'nullable|date_format:Y-m-d|after_or_equal:mulai',
            'tersedia' => 'nullable|in:1',
            'urut' => 'nullable|in:nama,termurah,termahal',
        ]);

        $mulai = $filter['mulai'] ?? today()->toDateString();
        $selesai = $filter['selesai'] ?? $mulai;
        $this->ketersediaan->pastikanRentangWajar($mulai, $selesai);

        $query = Alat::with('kategori');

        if (! empty($filter['q'])) {
            $kata = '%'.$filter['q'].'%';
            $query->where(fn ($q) => $q->where('nama', 'like', $kata)->orWhere('deskripsi', 'like', $kata));
        }

        if (! empty($filter['kategori'])) {
            $query->whereHas('kategori', fn ($q) => $q->where('slug', $filter['kategori']));
        }

        if (! empty($filter['harga_max'])) {
            $query->where('harga_sewa', '<=', $filter['harga_max']);
        }

        match ($filter['urut'] ?? 'nama') {
            'termurah' => $query->orderBy('harga_sewa'),
            'termahal' => $query->orderBy('harga_sewa', 'desc'),
            default => $query->orderBy('nama'),
        };

        $alat = $query->get();
        $stok = $alat->pluck('stok', 'id')->all();

        $akhirJadwal = Carbon::parse($mulai)->addDays(self::HARI_JADWAL - 1)->toDateString();
        $tersedia = $this->ketersediaan->tersedia($stok, $mulai, $selesai);
        $jadwal = $this->ketersediaan->sisaPerHari($stok, $mulai, $akhirJadwal);

        $hasil = [];

        foreach ($alat as $item) {
            if (! empty($filter['tersedia']) && $tersedia[$item->id] < 1) {
                continue;
            }

            $hasil[] = [
                ...$item->toArray(),
                'tersedia' => $tersedia[$item->id],
                'jadwal' => $jadwal[$item->id],
            ];
        }

        return response()->json([
            'data' => $hasil,
            'periode' => [
                'mulai' => $mulai,
                'selesai' => $selesai,
                'lama' => $this->ketersediaan->lamaSewa($mulai, $selesai),
            ],
        ]);
    }

    /** Sisa stok satu alat untuk satu bulan: /api/katalog/{slug}/ketersediaan?bulan=2026-01 */
    public function ketersediaan(Request $request, string $slug): JsonResponse
    {
        $data = $request->validate(['bulan' => 'required|date_format:Y-m']);
        $alat = Alat::where('slug', $slug)->firstOrFail();

        $awal = Carbon::parse($data['bulan'].'-01');
        $sisa = $this->ketersediaan->sisaPerHari(
            [$alat->id => $alat->stok],
            $awal->toDateString(),
            $awal->copy()->endOfMonth()->toDateString()
        );

        return response()->json([
            'data' => [
                'alat_id' => $alat->id,
                'stok' => $alat->stok,
                'hari' => $sisa[$alat->id],
            ],
        ]);
    }
}
