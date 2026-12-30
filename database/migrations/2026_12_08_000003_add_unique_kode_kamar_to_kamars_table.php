<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu kost tidak boleh punya dua kamar dengan kode yang sama.
        Schema::table('kamar', function (Blueprint $table) {
            $table->unique(['kost_id', 'kode_kamar']);
        });
    }

    public function down(): void
    {
        Schema::table('kamar', function (Blueprint $table) {
            $table->dropUnique(['kost_id', 'kode_kamar']);
        });
    }
};
