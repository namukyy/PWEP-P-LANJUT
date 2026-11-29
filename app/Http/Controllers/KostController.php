<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kost;
use App\Models\PesanNego;

class KostController extends Controller
{
    public function index(Request $request)
    {
        $query = Kost::query();

        if ($request->filled('tipe') && $request->tipe !== 'Semua tipe') {
            $query->where('tipe', $request->tipe);
        }

        if ($request->filled('harga_max') && is_numeric($request->harga_max)) {
            $query->where('harga_per_bulan', '<=', (int)$request->harga_max);
        }

        if ($request->filled('q')) {
            $searchTerm = '%' . $request->q . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('nama_kost', 'LIKE', $searchTerm)
                  ->orWhere('alamat', 'LIKE', $searchTerm)
                  ->orWhere('jarak_kampus', 'LIKE', $searchTerm);
            });
        }

        $kosts = $query->orderBy('status', 'desc')->orderBy('id', 'asc')->get();

        return view('kost.index', compact('kosts'));
    }

    public function show($id)
    {
        $kost = Kost::with('kamars')->findOrFail($id);
        $rekomendasi = Kost::where('id', '!=', $id)->limit(3)->get();

        return view('kost.show', compact('kost', 'rekomendasi'));
    }

    public function kirimNego(Request $request, $id)
    {
        $request->validate([
            'nama_pengirim' => 'required|string|max:100',
            'pesan' => 'required|string|max:500',
        ]);

        $kost = Kost::findOrFail($id);

        PesanNego::create([
            'kost_id' => $kost->id,
            'nama_pengirim' => $request->nama_pengirim,
            'whatsapp_pengirim' => $request->whatsapp_pengirim ?? null,
            'kode_kamar' => $request->kode_kamar ?? 'Umum',
            'pesan' => $request->pesan,
            'status' => 'Baru',
        ]);

        return redirect()->back()->with('success', 'Pesan nego berhasil dikirim langsung ke pemilik kost!');
    }
}
