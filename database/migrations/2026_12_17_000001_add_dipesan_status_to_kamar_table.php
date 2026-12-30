<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah status `Dipesan` untuk kamar yang sedang dalam proses booking/pembayaran.
        Schema::table('kamar', function (Blueprint $table) {
            $table->enum('status', ['Tersedia', 'Dipesan', 'Penuh'])
                ->default('Tersedia')
                ->change();
        });
    }

    public function down(): void
    {
        // Kembalikan kamar berstatus Dipesan menjadi Tersedia sebelum enum dipersempit.
        DB::table('kamar')->where('status', 'Dipesan')->update(['status' => 'Tersedia']);

        Schema::table('kamar', function (Blueprint $table) {
            $table->enum('status', ['Tersedia', 'Penuh'])
                ->default('Tersedia')
                ->change();
        });
    }
};
