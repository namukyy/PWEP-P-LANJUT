<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kost;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // Support switcher peran dari Figma prototype bar
        if ($request->has('as')) {
            session(['active_role' => $request->query('as')]);
        }

        $activeRole = session('active_role', 'tamu');

        // Query kost yang masih kosong
        $query = Kost::where('status', 'Tersedia');

        if ($request->filled('tipe') && $request->tipe !== 'Semua tipe') {
            $query->where('tipe', $request->tipe);
        }

        if ($request->filled('harga_max') && is_numeric($request->harga_max)) {
            $query->where('harga_per_bulan', '<=', (int)$request->harga_max);
        }

        $kosts = $query->orderBy('id', 'asc')->get();

        return view('home', compact('kosts', 'activeRole'));
    }

    public function setRole(Request $request, $role)
    {
        if (in_array($role, ['tamu', 'pengguna', 'pemilik', 'admin'])) {
            session(['active_role' => $role]);
        }

        if ($role === 'pemilik') {
            return redirect()->route('pemilik.dashboard');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('home');
    }
}
