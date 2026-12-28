<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class OrderController extends Controller
{
    public function store(Request $request, Equipment $equipment)
    {
        $data = $request->validate([
            'nama'        => 'required|string|max:100',
            'telp'        => ['required', 'regex:/^[0-9]{9,15}$/'],
            'jumlah'      => 'required|integer|min:1',
            'tgl_mulai'   => 'required|date_format:Y-m-d|after_or_equal:today',
            'tgl_selesai' => 'required|date_format:Y-m-d|after_or_equal:tgl_mulai',
        ]);

        $available = $equipment->availableQty($data['tgl_mulai'], $data['tgl_selesai']);
        if ($data['jumlah'] > $available) {
            return back()->withInput()->withErrors(['jumlah' => "Stok tidak cukup. Tersedia hanya $available unit."]);
        }

        $days = (int) Carbon::parse($data['tgl_mulai'])->diffInDays(Carbon::parse($data['tgl_selesai'])) + 1;

        Order::create([
            'equipment_id'  => $equipment->id,
            'customer_name' => $data['nama'],
            'phone'         => $data['telp'],
            'qty'           => $data['jumlah'],
            'start_date'    => $data['tgl_mulai'],
            'end_date'      => $data['tgl_selesai'],
            'total'         => $equipment->price_per_day * $data['jumlah'] * $days,
        ]);

        return redirect()->route('order.history', ['telp' => $data['telp']])
            ->with('sukses', 'Pesanan berhasil dikirim! Menunggu persetujuan admin.');
    }

    public function history(Request $request)
    {
        $phone = trim((string) $request->query('telp'));
        $list = $phone !== '' ? Order::with('equipment')->where('phone', $phone)->latest('id')->get() : collect();

        return view('riwayat', compact('phone', 'list'));
    }
}
