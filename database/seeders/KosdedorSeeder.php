<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Kost;
use App\Models\Kamar;
use App\Models\PengajuanMitra;
use App\Models\PesanNego;
use App\Models\KendalaPengguna;
use App\Models\User;

class KosdedorSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder ini aman dijalankan berulang kali (idempoten): data dicari
        // berdasarkan kunci unik dulu sebelum dibuat.
        $pemilik = User::where('email', 'pemilik@kosdedor.test')->first();

        $kosts = [
            [
                'nama_kost' => 'Kos Melati',
                'user_id' => $pemilik?->id,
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
                'bg_color' => '#EDE0D4',
            ],
            [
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
                'bg_color' => '#FDECC8',
            ],
            [
                'nama_kost' => 'Kos Kenanga',
                'tipe' => 'Campur',
                'alamat' => 'Ujung Gang RT 07 Trini, Sinduadi, Mlati, Sleman',
                'area' => 'RT 07 Trini, Sinduadi',
                'jarak_kampus' => 'Campur, Ujung gang RT 07',
                'harga_per_bulan' => 700000,
                'status' => 'Penuh',
                'terverifikasi_rt' => true,
                'nama_pemilik' => 'Pak Joko',
                'whatsapp_pemilik' => '6281234567804',
                'rating' => 4.5,
                'deskripsi' => 'Kost campur tenang di ujung gang RT 07 Trini. Lingkungan aman dengan aturan tamu jelas.',
                'fasilitas' => 'WiFi Cepat, Kasur, Lemari, Parkir Motor, Dapur Bersama',
                'icon_emoji' => '🌿',
                'bg_color' => '#E2ECD5',
            ],
            [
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
                'bg_color' => '#F9DFDF',
            ],
            [
                'nama_kost' => 'Kos Cempaka',
                'tipe' => 'Putra',
                'alamat' => 'Belakang Masjid RT 07 Trini, Sinduadi, Mlati, Sleman',
                'area' => 'RT 07 Trini',
                'jarak_kampus' => 'Putra, Belakang masjid',
                'harga_per_bulan' => 600000,
                'status' => 'Tersedia',
                'terverifikasi_rt' => true,
                'nama_pemilik' => 'Pak Slamet',
                'whatsapp_pemilik' => '6281234567805',
                'rating' => 4.4,
                'deskripsi' => 'Kost putra ekonomis dan bersih di belakang masjid RT 07 Trini. Dekat warung makan dan laundry.',
                'fasilitas' => 'WiFi, Kasur, Lemari, Parkir Motor, Free Listrik & Air',
                'icon_emoji' => '🛏️',
                'bg_color' => '#E6E2DC',
            ],
            [
                'nama_kost' => 'Kos Flamboyan',
                'tipe' => 'Campur',
                'alamat' => 'Jl. Utama Trini No. 18, RT 07 Trini, Sinduadi, Sleman',
                'area' => 'RT 07 Trini, Sinduadi',
                'jarak_kampus' => 'Campur, Jl. utama Trini',
                'harga_per_bulan' => 1250000,
                'status' => 'Penuh',
                'terverifikasi_rt' => true,
                'nama_pemilik' => 'Bu Ratna',
                'whatsapp_pemilik' => '6281234567806',
                'rating' => 4.9,
                'deskripsi' => 'Kost campur modern ber-AC di jalan utama Trini dengan kamar mandi dalam dan akses gerbang 24 jam.',
                'fasilitas' => 'AC, WiFi Cepat, Kamar Mandi Dalam, Kasur Springbed, Lemari, Parkir Luas',
                'icon_emoji' => '🏡',
                'bg_color' => '#FCE4CE',
            ],
        ];

        foreach ($kosts as $data) {
            $kost = Kost::firstOrCreate(['nama_kost' => $data['nama_kost']], $data);

            // Lengkapi tautan pemilik untuk data lama yang belum punya user_id.
            if ($kost->nama_kost === 'Kos Melati' && !$kost->user_id && $pemilik) {
                $kost->user_id = $pemilik->id;
                $kost->save();
            }
        }

        // Kamar untuk Kos Melati
        $kosMelati = Kost::where('nama_kost', 'Kos Melati')->first();

        if ($kosMelati) {
            $kamars = [
                ['kode_kamar' => 'A1', 'harga' => 850000, 'status' => 'Penuh'],
                ['kode_kamar' => 'A2', 'harga' => 850000, 'status' => 'Tersedia'],
                ['kode_kamar' => 'B1', 'harga' => 950000, 'status' => 'Tersedia'],
            ];

            foreach ($kamars as $kamar) {
                Kamar::firstOrCreate(
                    ['kost_id' => $kosMelati->id, 'kode_kamar' => $kamar['kode_kamar']],
                    $kamar
                );
            }

            PesanNego::firstOrCreate(
                [
                    'kost_id' => $kosMelati->id,
                    'nama_pengirim' => 'Rizky (calon penghuni)',
                    'pesan' => 'Kamar B1 bisa kurang dari Rp 950.000 kalau sewa 6 bulan?',
                ],
                [
                    'whatsapp_pengirim' => '6285712345678',
                    'kode_kamar' => 'B1',
                    'status' => 'Baru',
                ]
            );
        }

        // Data pengajuan mitra untuk dashboard admin
        PengajuanMitra::firstOrCreate(
            ['nama_kost' => 'Kos Sakura', 'nama_pemilik' => 'Pak Hadi'],
            [
                'alamat' => 'RT 07 Trini No. 22',
                'whatsapp' => '081298765432',
                'email' => 'hadi@kosdedor.test',
                'tipe' => 'Putra',
                'harga_per_bulan' => 750000,
                'jumlah_kamar' => 8,
                'status' => 'Menunggu',
            ]
        );

        PengajuanMitra::firstOrCreate(
            ['nama_kost' => 'Kos Teratai', 'nama_pemilik' => 'Bu Lestari'],
            [
                'alamat' => 'RT 07 Trini No. 10',
                'whatsapp' => '081345678901',
                'email' => 'lestari@kosdedor.test',
                'tipe' => 'Putri',
                'harga_per_bulan' => 900000,
                'jumlah_kamar' => 12,
                'status' => 'Menunggu',
            ]
        );

        // Kendala dari pengguna untuk dashboard admin
        KendalaPengguna::firstOrCreate(
            ['laporan' => 'Harga Kos Anggrek di web berbeda dengan di lokasi.'],
            ['nama_pelapor' => 'Dina', 'status' => 'Baru']
        );
    }
}
