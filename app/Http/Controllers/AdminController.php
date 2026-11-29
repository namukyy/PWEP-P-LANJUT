<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kost;
use App\Models\PengajuanMitra;
use App\Models\KendalaPengguna;

class AdminController extends Controller
{
    public function index()
    {
        // Set context sebagai Admin (Dashboard Admin)
        session(['active_role' => 'admin']);

        $kostTerdaftar = Kost::count();
        $pengajuan = PengajuanMitra::latest()->get();
        $menungguVerifikasi = $pengajuan->where('status', 'Menunggu')->count();
        $totalPengguna = 48; // Sesuai prototype Figma KEL-5
        $kendala = KendalaPengguna::latest()->get();
        $kendalaMasuk = $kendala->where('status', 'Baru')->count();

        return view('admin.dashboard', compact(
            'kostTerdaftar', 'menungguVerifikasi', 'totalPengguna', 'kendalaMasuk',
            'pengajuan', 'kendala'
        ));
    }

    public function setujuiPengajuan($id)
    {
        $item = PengajuanMitra::findOrFail($id);
        $item->status = 'Disetujui';
        $item->save();

        // Otomatis daftarkan ke tabel Kosts
        Kost::create([
            'nama_kost' => $item->nama_kost,
            'tipe' => 'Putra',
            'alamat' => $item->alamat . ', RT 07 Trini, Sinduadi, Sleman',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Dekat Kampus UTY / Balai Warga',
            'harga_per_bulan' => 750000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => $item->nama_pemilik,
            'whatsapp_pemilik' => $item->whatsapp,
            'rating' => 4.5,
            'deskripsi' => "Kost baru milik {$item->nama_pemilik} telah disetujui pengurus RT 07 Trini.",
            'fasilitas' => 'WiFi, Listrik, Kasur, Lemari, Parkir Motor',
            'icon_emoji' => '🏡',
            'bg_color' => '#e0f2fe',
        ]);

        return redirect()->back()->with('success', "Pengajuan dari {$item->nama_pemilik} ({$item->nama_kost}) berhasil disetujui dan ditambahkan ke daftar kost!");
    }

    public function tolakPengajuan($id)
    {
        $item = PengajuanMitra::findOrFail($id);
        $item->status = 'Ditolak';
        $item->save();

        return redirect()->back()->with('success', "Pengajuan {$item->nama_kost} telah ditolak.");
    }
}
