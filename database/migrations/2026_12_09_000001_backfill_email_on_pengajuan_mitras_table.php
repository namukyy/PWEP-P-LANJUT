<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lengkapi email pengajuan demo yang dibuat sebelum kolom email ditambahkan.
     * Tanpa backfill, approval pengajuan lama tidak bisa membuat akun pemilik.
     */
    public function up(): void
    {
        if (!Schema::hasTable('pengajuan_mitra') || !Schema::hasColumn('pengajuan_mitra', 'email')) {
            return;
        }

        $backfill = [
            'Kos Sakura' => 'hadi@kosdedor.test',
            'Kos Teratai' => 'lestari@kosdedor.test',
        ];

        foreach ($backfill as $namaKost => $email) {
            DB::table('pengajuan_mitra')
                ->where('nama_kost', $namaKost)
                ->where(function ($query) {
                    $query->whereNull('email')->orWhere('email', '');
                })
                ->update(['email' => $email]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('pengajuan_mitra') || !Schema::hasColumn('pengajuan_mitra', 'email')) {
            return;
        }

        // Hanya kosongkan email yang memang diisi oleh migrasi ini.
        DB::table('pengajuan_mitra')
            ->where('nama_kost', 'Kos Sakura')
            ->where('email', 'hadi@kosdedor.test')
            ->update(['email' => null]);

        DB::table('pengajuan_mitra')
            ->where('nama_kost', 'Kos Teratai')
            ->where('email', 'lestari@kosdedor.test')
            ->update(['email' => null]);
    }
};
