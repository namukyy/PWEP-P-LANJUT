<?php

namespace Database\Seeders;

use App\Models\Kamar;
use App\Models\Kost;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ImportKostTriniRealSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('legacy_kost')) {
            $this->command?->warn('Tabel legacy `legacy_kost` tidak ditemukan. Import kost_trini_real.sql terlebih dahulu.');
            return;
        }

        $this->command?->info('Mengimpor data real dari tabel legacy `legacy_kost`...');

        // Akun admin dan pengguna untuk pengujian lokal.
        User::firstOrCreate(
            ['email' => 'admin@kosdedor.test'],
            [
                'name' => 'Administrator Kost Trini',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'pengguna@kosdedor.test'],
            [
                'name' => 'Pengguna Kosdedor',
                'password' => Hash::make('password123'),
                'role' => 'pengguna',
            ]
        );

        $legacyKosts = DB::table('legacy_kost')->orderBy('id')->get();
        $ownerCounter = 1;
        $owners = [];

        $icons = ['🏡', '🏠', '🌿', '🌸', '🛏️'];
        $colors = ['#EDE0D4', '#FDECC8', '#E2ECD5', '#F9DFDF', '#E6E2DC'];

        foreach ($legacyKosts as $index => $row) {
            $ownerKey = $row->whatsapp_pemilik ?: Str::slug($row->nama_pemilik);

            if (!isset($owners[$ownerKey])) {
                $owner = User::firstOrCreate(
                    ['email' => 'pemilik'.$ownerCounter.'@kosdedor.test'],
                    [
                        'name' => $row->nama_pemilik,
                        'password' => Hash::make('password123'),
                        'role' => 'pemilik',
                    ]
                );

                $owners[$ownerKey] = $owner;
                $ownerCounter++;
            }

            $owner = $owners[$ownerKey];

            $fasilitas = DB::table('kost_fasilitas as kf')
                ->join('fasilitas as f', 'f.id', '=', 'kf.fasilitas_id')
                ->where('kf.kost_id', $row->id)
                ->orderBy('f.id')
                ->pluck('f.nama_fasilitas')
                ->implode(', ');

            $kost = Kost::updateOrCreate(
                ['nama_kost' => $row->nama_kost],
                [
                    'user_id' => $owner->id,
                    'tipe' => $row->tipe,
                    'alamat' => Str::limit($row->alamat, 255, ''),
                    'area' => $row->area,
                    'jarak_kampus' => $row->jarak_kampus,
                    'harga_per_bulan' => $row->harga_per_bulan,
                    'status' => ((int) $row->sisa_kamar > 0) ? 'Tersedia' : 'Penuh',
                    'terverifikasi_rt' => true,
                    'nama_pemilik' => $row->nama_pemilik,
                    'whatsapp_pemilik' => $row->whatsapp_pemilik,
                    'rating' => $row->rating,
                    'deskripsi' => $row->deskripsi,
                    'fasilitas' => $fasilitas,
                    'foto_utama' => $row->foto_utama,
                    'icon_emoji' => $icons[$index] ?? '🏡',
                    'bg_color' => $colors[$index] ?? '#e0f2fe',
                ]
            );

            $total = max(1, (int) $row->total_kamar);
            $available = max(0, min($total, (int) $row->sisa_kamar));
            $kodeKamar = [];

            for ($i = 1; $i <= $total; $i++) {
                $kode = 'A'.$i;
                $kodeKamar[] = $kode;

                Kamar::updateOrCreate(
                    [
                        'kost_id' => $kost->id,
                        'kode_kamar' => $kode,
                    ],
                    [
                        'harga' => $row->harga_per_bulan,
                        'status' => ($i <= $available) ? 'Tersedia' : 'Penuh',
                    ]
                );
            }

            // Hapus kamar lama yang tidak ada lagi di data real (jika seeder dijalankan ulang).
            Kamar::where('kost_id', $kost->id)
                ->whereNotIn('kode_kamar', $kodeKamar)
                ->delete();

            $kost->syncStatusFromKamars();
        }

        $this->command?->info('Selesai: '.$legacyKosts->count().' kost real berhasil diimpor ke tabel Laravel `kost`.');
    }
}
