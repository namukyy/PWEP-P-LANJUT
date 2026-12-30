<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Kost;
use App\Models\PesanNego;

class KostController extends Controller
{
    public function index(Request $request)
    {
        $query = Kost::query();

        if ($request->filled('tipe') && !in_array($request->tipe, ['Semua', 'Semua tipe'])) {
            $query->where('tipe', $request->tipe);
        }

        if ($request->filled('harga_max') && is_numeric($request->harga_max)) {
            $query->where('harga_per_bulan', '<=', (int)$request->harga_max);
        }

        if ($request->boolean('ac')) {
            $query->where(function ($q) {
                $q->where('fasilitas', 'LIKE', 'AC,%')
                  ->orWhere('fasilitas', 'LIKE', '%, AC%')
                  ->orWhere('fasilitas', '=', 'AC');
            });
        }

        if ($request->boolean('km_dalam')) {
            $query->where('fasilitas', 'LIKE', '%Kamar Mandi Dalam%');
        }

        if ($request->boolean('tersedia')) {
            $query->where('status', 'Tersedia');
        }

        if ($request->filled('q')) {
            $searchTerm = '%' . $request->q . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('nama_kost', 'LIKE', $searchTerm)
                  ->orWhere('alamat', 'LIKE', $searchTerm)
                  ->orWhere('jarak_kampus', 'LIKE', $searchTerm);
            });
        }

        $kosts = $query->orderBy('id', 'asc')->get();

        return view('kost.index', compact('kosts'));
    }

    public function show($id)
    {
        $kost = Kost::with('kamars')->findOrFail($id);

        // Rekomendasi hanya kost yang masih tersedia.
        $rekomendasi = Kost::where('id', '!=', $kost->id)
            ->where('status', 'Tersedia')
            ->orderByDesc('rating')
            ->limit(3)
            ->get();

        return view('kost.show', compact('kost', 'rekomendasi'));
    }

    public function kirimNego(Request $request, $id)
    {
        $kost = Kost::findOrFail($id);

        $validated = $request->validate([
            'nama_pengirim' => ['required', 'string', 'max:100'],
            'whatsapp_pengirim' => ['nullable', 'string', 'max:30'],
            'kode_kamar' => ['nullable', 'string', 'max:10', Rule::exists('kamar', 'kode_kamar')->where('kost_id', $kost->id)],
            'pesan' => ['required', 'string', 'max:500'],
        ], [
            'nama_pengirim.required' => 'Nama Anda wajib diisi.',
            'pesan.required' => 'Pesan nego wajib diisi.',
            'pesan.max' => 'Pesan maksimal 500 karakter.',
            'kode_kamar.exists' => 'Kamar yang dipilih tidak ada di kost ini.',
        ]);

        PesanNego::create([
            'kost_id' => $kost->id,
            'nama_pengirim' => $validated['nama_pengirim'],
            'whatsapp_pengirim' => $validated['whatsapp_pengirim'] ?? null,
            'kode_kamar' => ($validated['kode_kamar'] ?? null) ?: 'Umum',
            'pesan' => $validated['pesan'],
            'status' => 'Baru',
        ]);

        return redirect()->back()->with('success', 'Pesan nego berhasil dikirim langsung ke pemilik kost!');
    }
}
