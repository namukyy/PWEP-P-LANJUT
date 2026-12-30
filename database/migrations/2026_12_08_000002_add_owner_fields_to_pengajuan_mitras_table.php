<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_mitra', function (Blueprint $table) {
            if (!Schema::hasColumn('pengajuan_mitra', 'email')) {
                $table->string('email')->nullable()->after('whatsapp');
            }

            if (!Schema::hasColumn('pengajuan_mitra', 'tipe')) {
                $table->string('tipe', 10)->default('Putra')->after('nama_kost');
            }

            if (!Schema::hasColumn('pengajuan_mitra', 'harga_per_bulan')) {
                $table->integer('harga_per_bulan')->default(750000)->after('tipe');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_mitra', function (Blueprint $table) {
            $table->dropColumn(['email', 'tipe', 'harga_per_bulan']);
        });
    }
};
