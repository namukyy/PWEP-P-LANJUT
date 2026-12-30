<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama tabel aplikasi versi lama (masih mengikuti pluralisasi bawaan
     * Eloquent) beserta nama tunggal penggantinya.
     *
     * @var array<string, string>
     */
    private array $renames = [
        'kosts' => 'kost',
        'kamars' => 'kamar',
        'pengajuan_mitras' => 'pengajuan_mitra',
        'pesan_negos' => 'pesan_nego',
        'kendala_penggunas' => 'kendala_pengguna',
        'users' => 'user',
    ];

    public function up(): void
    {
        // Tabel legacy `kost` dari file SQL survei lama bentrok dengan nama
        // tabel aplikasi `kost` yang baru, jadi pindahkan dulu ke `legacy_kost`.
        if (Schema::hasTable('kost') && Schema::hasTable('kosts') && !Schema::hasTable('legacy_kost')) {
            Schema::rename('kost', 'legacy_kost');
        }

        foreach ($this->renames as $lama => $baru) {
            if (Schema::hasTable($lama) && !Schema::hasTable($baru)) {
                Schema::rename($lama, $baru);
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->renames, true) as $lama => $baru) {
            if (Schema::hasTable($baru) && !Schema::hasTable($lama)) {
                Schema::rename($baru, $lama);
            }
        }

        // Kembalikan tabel legacy ke nama aslinya setelah `kost` aplikasi
        // dipindah kembali menjadi `kosts`.
        if (Schema::hasTable('legacy_kost') && !Schema::hasTable('kost')) {
            Schema::rename('legacy_kost', 'kost');
        }
    }
};
