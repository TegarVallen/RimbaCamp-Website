<?php

namespace App\Http\Controllers;

use App\Models\Alat;
use App\Models\Kategori;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Halaman beranda serta file SEO (Week 14). */
class HalamanController extends Controller
{
    public function beranda(): View
    {
        return view('beranda', [
            'alat' => Alat::with('kategori')->orderBy('id')->limit(8)->get(),
            'kategori' => Kategori::withCount('alat')->orderBy('id')->get(),
            'dataTerstruktur' => $this->dataTerstruktur([
                '@type' => 'Store',
                'name' => 'Rimba Camp',
                'url' => url('/'),
                'image' => asset('img/rimba-camp.jpg'),
                'address' => config('rimba.toko.alamat'),
                'geo' => [
                    '@type' => 'GeoCoordinates',
                    'latitude' => config('rimba.toko.latitude'),
                    'longitude' => config('rimba.toko.longitude'),
                ],
            ]),
        ]);
    }

    public function sitemap(): Response
    {
        return response()
            ->view('seo.sitemap', [
                'alat' => Alat::orderBy('id')->get(),
                'kategori' => Kategori::orderBy('id')->get(),
            ])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $isi = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /dasbor',
            'Disallow: /keranjang',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ]);

        return response($isi)->header('Content-Type', 'text/plain');
    }
}
