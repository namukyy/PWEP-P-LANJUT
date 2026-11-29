<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PengajuanMitra;

class MitraController extends Controller
{
    public function create()
    {
        return view('mitra.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pemilik' => 'required|string|max:100',
            'nama_kost' => 'required|string|max:100',
            'alamat' => 'required|string|max:255',
            'whatsapp' => 'required|string|max:30',
            'jumlah_kamar' => 'required|integer|min:1',
        ]);

        PengajuanMitra::create($validated);

        return redirect()->route('home')->with('success', 'Pengajuan Anda telah dikirim ke Admin RT 07 Trini. Kami akan memeriksa data dan menghubungi Anda via WhatsApp!');
    }
}
