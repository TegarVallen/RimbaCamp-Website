<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;

class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $keyword  = trim((string) $request->query('q'));
        $category = (string) $request->query('kategori');
        $start    = (string) $request->query('tgl_mulai');
        $end      = (string) $request->query('tgl_selesai');
        $checkDates = $start !== '' && $end !== '' && $start <= $end;
        $error = $start !== '' && $end !== '' && $start > $end ? 'Tanggal selesai harus setelah tanggal mulai.' : '';

        $items = Equipment::query()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($keyword !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$keyword%")
                ->orWhere('description', 'like', "%$keyword%")))
            ->get();

        foreach ($items as $item) {
            $item->available = $checkDates ? $item->availableQty($start, $end) : $item->stock;
        }

        $categories = Equipment::distinct()->orderBy('category')->pluck('category');

        return view('katalog', compact('items', 'categories', 'keyword', 'category', 'start', 'end', 'checkDates', 'error'));
    }

    public function show(Request $request, Equipment $equipment)
    {
        return view('pesan', [
            'item'  => $equipment,
            'start' => $request->query('tgl_mulai', today()->toDateString()),
            'end'   => $request->query('tgl_selesai', today()->addDay()->toDateString()),
        ]);
    }
}
