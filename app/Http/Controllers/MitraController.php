<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kost;
use App\Models\PengajuanMitra;
use App\Models\User;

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
            'email' => 'required|email|max:255',
            'tipe' => 'required|in:Putra,Putri,Campur',
            'harga_per_bulan' => 'required|integer|min:100000',
            'jumlah_kamar' => 'required|integer|min:1|max:100',
        ], [
            'email.required' => 'Email wajib diisi agar akun pemilik bisa dibuat setelah disetujui.',
            'email.email' => 'Format email tidak valid.',
            'tipe.in' => 'Tipe kost harus Putra, Putri, atau Campur.',
            'harga_per_bulan.min' => 'Harga sewa minimal Rp 100.000.',
            'jumlah_kamar.max' => 'Jumlah kamar maksimal 100.',
        ]);

        // Email milik akun non-pemilik tidak boleh dipakai untuk pengajuan mitra,
        // agar admin tidak tanpa sengaja mengubah role akun yang sudah ada.
        $emailUser = User::where('email', $validated['email'])->first();

        if ($emailUser && $emailUser->role !== 'pemilik') {
            return back()
                ->withInput()
                ->withErrors([
                    'email' => 'Email ini sudah terdaftar sebagai '.$emailUser->role.'. Gunakan email lain untuk pengajuan pemilik kost.',
                ]);
        }

        // Nama kost yang sudah punya pemilik tidak boleh diajukan ulang.
        $namaKostDipakai = Kost::where('nama_kost', $validated['nama_kost'])
            ->whereNotNull('user_id')
            ->exists();

        if ($namaKostDipakai) {
            return back()
                ->withInput()
                ->withErrors([
                    'nama_kost' => 'Nama kost ini sudah terdaftar dan sudah memiliki pemilik. Gunakan nama lain.',
                ]);
        }

        // Hindari pengajuan ganda untuk kost yang sama.
        $sudahAda = PengajuanMitra::where('nama_kost', $validated['nama_kost'])
            ->where('nama_pemilik', $validated['nama_pemilik'])
            ->where('status', 'Menunggu')
            ->exists();

        if ($sudahAda) {
            return back()
                ->withInput()
                ->withErrors(['nama_kost' => 'Pengajuan untuk kost ini masih menunggu verifikasi admin.']);
        }

        PengajuanMitra::create($validated);

        return redirect()->route('home')->with('success', 'Pengajuan Anda telah dikirim ke Admin RT 07 Trini. Kami akan memeriksa data dan menghubungi Anda via WhatsApp!');
    }
}
