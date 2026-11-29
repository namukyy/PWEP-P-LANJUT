<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kost;
use App\Models\Kamar;
use App\Models\PesanNego;

class PemilikController extends Controller
{
    public function index()
    {
        // Set context sebagai Pemilik Kost (Bu Sri - Kos Melati)
        session(['active_role' => 'pemilik']);

        $kost = Kost::where('nama_kost', 'Kos Melati')->first() ?? Kost::first();
        $kamars = $kost ? $kost->kamars : collect();
        $pesanNegos = $kost ? $kost->pesanNegos()->latest()->get() : collect();

        $totalKamar = 12; // Sesuai prototype Figma KEL-5
        $kamarKosong = $kamars->where('status', 'Tersedia')->count();
        $pesanBaru = $pesanNegos->where('status', 'Baru')->count();
        $rating = $kost ? $kost->rating : 4.6;

        return view('pemilik.dashboard', compact('kost', 'kamars', 'pesanNegos', 'totalKamar', 'kamarKosong', 'pesanBaru', 'rating'));
    }

    public function toggleKamarStatus($id)
    {
        $kamar = Kamar::findOrFail($id);
        $kamar->status = ($kamar->status === 'Tersedia') ? 'Penuh' : 'Tersedia';
        $kamar->save();

        return redirect()->back()->with('success', "Status kamar {$kamar->kode_kamar} berhasil diperbarui menjadi {$kamar->status}!");
    }

    public function tambahKamar(Request $request)
    {
        $request->validate([
            'kost_id' => 'required|exists:kosts,id',
            'kode_kamar' => 'required|string|max:10',
            'harga' => 'required|integer|min:100000',
        ]);

        Kamar::create([
            'kost_id' => $request->kost_id,
            'kode_kamar' => $request->kode_kamar,
            'harga' => $request->harga,
            'status' => 'Tersedia',
        ]);

        return redirect()->back()->with('success', "Kamar baru {$request->kode_kamar} berhasil ditambahkan!");
    }
}
