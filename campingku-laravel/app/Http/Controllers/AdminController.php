<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function loginForm()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        // Akun demo, sama seperti Week 7
        if ($request->input('user') === 'admin' && $request->input('pass') === 'admin123') {
            $request->session()->regenerate();
            $request->session()->put('admin', true);

            return redirect()->route('admin.dashboard');
        }

        return back()->withErrors(['user' => 'Username atau password salah.']);
    }

    public function dashboard()
    {
        $today = today()->toDateString();

        return view('admin.dashboard', [
            'orders'  => Order::with('equipment')->latest('id')->get(),
            'items'   => Equipment::all(),
            'today'   => $today,
            'revenue' => Order::whereIn('status', ['Disetujui', 'Selesai'])->sum('total'),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate(['status' => 'required|in:' . implode(',', Order::STATUSES)]);
        $order->update($data);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('admin');

        return redirect()->route('admin.login');
    }
}
