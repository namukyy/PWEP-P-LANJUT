<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Kost;
use App\Models\Kamar;
use App\Models\PengajuanMitra;
use App\Models\PesanNego;
use App\Models\KendalaPengguna;

class KosdedorSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kos Melati (Pemilik: Bu Sri)
        $kosMelati = Kost::create([
            'nama_kost' => 'Kos Melati',
            'tipe' => 'Putra',
            'alamat' => 'Jl. Trini Indah No. 14, RT 07 Trini, Sinduadi, Mlati, Sleman',
            'area' => 'RT 07 Trini, Sinduadi',
            'jarak_kampus' => 'Putra, 250 m dari Jl. Kaliurang (3 Menit ke UTY)',
            'harga_per_bulan' => 850000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => 'Bu Sri',
            'whatsapp_pemilik' => '6281234567801',
            'rating' => 4.6,
            'deskripsi' => 'Kost putra bersih dan nyaman di kawasan RT 07 Trini. Lingkungan tenang, aman, dan sudah terverifikasi pengurus warga. Akses jalan mudah dan dekat dengan warung makan serta kampus.',
            'fasilitas' => 'WiFi Cepat, Kasur Springbed, Lemari Pakaian, Dapur Bersama, Parkir Motor Luas, Akses 24 Jam',
            'icon_emoji' => '🏠',
            'bg_color' => '#ccfbf1',
        ]);

        // Kamar untuk Kos Melati
        Kamar::create(['kost_id' => $kosMelati->id, 'kode_kamar' => 'A1', 'harga' => 850000, 'status' => 'Penuh']);
        Kamar::create(['kost_id' => $kosMelati->id, 'kode_kamar' => 'A2', 'harga' => 850000, 'status' => 'Tersedia']);
        Kamar::create(['kost_id' => $kosMelati->id, 'kode_kamar' => 'B1', 'harga' => 950000, 'status' => 'Tersedia']);

        // Pesan Nego untuk Kos Melati
        PesanNego::create([
            'kost_id' => $kosMelati->id,
            'nama_pengirim' => 'Rizky (calon penghuni)',
            'whatsapp_pengirim' => '6285712345678',
            'kode_kamar' => 'B1',
            'pesan' => 'Kamar B1 bisa kurang dari Rp 950.000 kalau sewa 6 bulan?',
            'status' => 'Baru'
        ]);

        // 2. Kos Anggrek
        Kost::create([
            'nama_kost' => 'Kos Anggrek',
            'tipe' => 'Putri',
            'alamat' => 'Gang Utama No. 05, RT 07 Trini, Sinduadi, Mlati, Sleman',
            'area' => 'RT 07 Trini, Sinduadi',
            'jarak_kampus' => 'Putri, Gang utama RT 07 (Dekat Ringroad)',
            'harga_per_bulan' => 1100000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => 'Ibu Rahma',
            'whatsapp_pemilik' => '6281234567802',
            'rating' => 4.8,
            'deskripsi' => 'Kost putri eksklusif ber-AC di gang utama RT 07 Trini. Pagar tertutup aman, kamar mandi dalam dengan water heater, dan CCTV 24 jam.',
            'fasilitas' => 'AC, WiFi Cepat, Kamar Mandi Dalam, Kasur Springbed, Lemari, Parkir Motor, Dapur Bersama',
            'icon_emoji' => '🌷',
            'bg_color' => '#fef3c7',
        ]);

        // 3. Kos Dahlia
        Kost::create([
            'nama_kost' => 'Kos Dahlia',
            'tipe' => 'Putri',
            'alamat' => 'Sebelah Balai Warga RT 07 Trini, Mlati, Sleman',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Putri, Dekat balai warga (4 Menit ke UTY)',
            'harga_per_bulan' => 950000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => 'Ibu Hj. Maryati',
            'whatsapp_pemilik' => '6281234567803',
            'rating' => 4.7,
            'deskripsi' => 'Kost putri asri dan ramah, lokasi persis dekat Balai Warga RT 07 Trini. Sangat aman dan kondusif untuk mahasiswi yang butuh ketenangan belajar.',
            'fasilitas' => 'WiFi Cepat, Kamar Mandi Dalam, Kasur & Bantal, Lemari, Free Listrik & Air',
            'icon_emoji' => '🌸',
            'bg_color' => '#fce7f3',
        ]);

        // 4. Data Pengajuan Mitra Pemilik Kost (Untuk Admin Dashboard)
        PengajuanMitra::create([
            'nama_pemilik' => 'Pak Hadi',
            'nama_kost' => 'Kos Sakura',
            'alamat' => 'RT 07 Trini No. 22',
            'whatsapp' => '081298765432',
            'jumlah_kamar' => 8,
            'status' => 'Menunggu'
        ]);

        PengajuanMitra::create([
            'nama_pemilik' => 'Bu Lestari',
            'nama_kost' => 'Kos Teratai',
            'alamat' => 'RT 07 Trini No. 10',
            'whatsapp' => '081345678901',
            'jumlah_kamar' => 12,
            'status' => 'Menunggu'
        ]);

        // 5. Kendala dari Pengguna (Untuk Admin Dashboard)
        KendalaPengguna::create([
            'nama_pelapor' => 'Dina',
            'laporan' => 'Harga Kos Anggrek di web berbeda dengan di lokasi.',
            'status' => 'Baru'
        ]);
    }
}
