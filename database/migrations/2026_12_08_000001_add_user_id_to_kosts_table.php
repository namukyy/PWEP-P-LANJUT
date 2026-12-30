<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('kost', 'user_id')) {
            Schema::table('kost', function (Blueprint $table) {
                // Pemilik kost yang berhak mengelola data ini (nullable agar data
                // lama yang belum punya akun tetap valid).
                $table->unsignedBigInteger('user_id')->nullable()->index();
            });
        }

        // Hubungkan kost demo "Kos Melati" ke akun pemilik yang sudah di-seed.
        $pemilikId = DB::table('user')->where('email', 'pemilik@kosdedor.test')->value('id');

        if ($pemilikId) {
            DB::table('kost')
                ->where('nama_kost', 'Kos Melati')
                ->whereNull('user_id')
                ->update(['user_id' => $pemilikId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('kost', 'user_id')) {
            Schema::table('kost', function (Blueprint $table) {
                $table->dropColumn('user_id');
            });
        }
    }
};
