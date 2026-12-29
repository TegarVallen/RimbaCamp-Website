<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Models\PesananItem;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Menghitung sisa stok per hari.
 *
 * Contoh: stok 5, pada 10 Januari ada pesanan 2 unit dan 1 unit, maka sisanya 2.
 * Untuk rentang tanggal, yang dipakai adalah hari dengan sisa paling sedikit.
 */
class KetersediaanService
{
    public const MAKS_HARI_SEWA = 30;

    /** Menolak rentang yang terlalu panjang sebelum dihitung hari demi hari. */
    public function pastikanRentangWajar(string $mulai, string $selesai): void
    {
        $detik = strtotime($selesai) - strtotime($mulai);

        if ($detik > self::MAKS_HARI_SEWA * 86400) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Lama sewa maksimal '.self::MAKS_HARI_SEWA.' hari.',
            ]);
        }
    }

    /**
     * @param  array<int, int>  $stok  [alat_id => stok]
     * @return array<int, array<string, int>>  [alat_id => ['2026-01-10' => 2, ...]]
     */
    public function sisaPerHari(array $stok, string $mulai, string $selesai): array
    {
        $hari = $this->daftarHari($mulai, $selesai);
        $sisa = [];

        foreach ($stok as $alatId => $jumlah) {
            $sisa[$alatId] = array_fill_keys($hari, (int) $jumlah);
        }

        $hariIni = today()->toDateString();

        $items = PesananItem::with('pesanan')
            ->whereIn('alat_id', array_keys($stok))
            ->whereHas('pesanan', fn ($query) => $query
                ->whereIn('status', Pesanan::STATUS_AKTIF)
                ->where('tanggal_mulai', '<=', $selesai))
            ->get();

        foreach ($items as $item) {
            $pesanan = $item->pesanan;
            $akhir = $pesanan->tanggal_selesai;

            // Alat yang terlambat kembali tetap dihitung terpakai sampai hari ini
            if ($pesanan->status === 'disewa' && $akhir < $hariIni) {
                $akhir = $hariIni;
            }

            foreach ($hari as $tanggal) {
                if ($tanggal >= $pesanan->tanggal_mulai && $tanggal <= $akhir) {
                    $sisa[$item->alat_id][$tanggal] = max(0, $sisa[$item->alat_id][$tanggal] - $item->jumlah);
                }
            }
        }

        return $sisa;
    }

    /** @return array<int, int> [alat_id => sisa paling sedikit selama rentang tanggal] */
    public function tersedia(array $stok, string $mulai, string $selesai): array
    {
        return array_map(
            fn (array $perHari) => min($perHari),
            $this->sisaPerHari($stok, $mulai, $selesai)
        );
    }

    /** @return array<int, string> */
    public function daftarHari(string $mulai, string $selesai): array
    {
        $hari = [];
        $tanggal = Carbon::parse($mulai);

        while ($tanggal->toDateString() <= $selesai) {
            $hari[] = $tanggal->toDateString();
            $tanggal = $tanggal->copy()->addDay();
        }

        return $hari;
    }

    /** Lama sewa dalam hari. Diambil dan dikembalikan di hari yang sama dihitung 1 hari. */
    public function lamaSewa(string $mulai, string $selesai): int
    {
        return max(1, count($this->daftarHari($mulai, $selesai)) - 1);
    }
}
