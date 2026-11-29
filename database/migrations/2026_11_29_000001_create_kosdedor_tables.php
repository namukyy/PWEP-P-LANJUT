<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kosts', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kost');
            $table->enum('tipe', ['Putra', 'Putri', 'Campur'])->default('Putra');
            $table->string('alamat');
            $table->string('area')->default('RT 07 Trini, Sinduadi, Mlati');
            $table->string('jarak_kampus')->default('250 m dari Jl. Kaliurang / Dekat UTY');
            $table->integer('harga_per_bulan');
            $table->enum('status', ['Tersedia', 'Penuh'])->default('Tersedia');
            $table->boolean('terverifikasi_rt')->default(true);
            $table->string('nama_pemilik');
            $table->string('whatsapp_pemilik');
            $table->decimal('rating', 2, 1)->default(4.6);
            $table->text('deskripsi')->nullable();
            $table->text('fasilitas')->nullable();
            $table->string('foto_utama')->nullable();
            $table->string('icon_emoji')->default('🏠');
            $table->string('bg_color')->default('#ccfbf1');
            $table->timestamps();
        });

        Schema::create('kamars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained('kosts')->onDelete('cascade');
            $table->string('kode_kamar');
            $table->integer('harga');
            $table->enum('status', ['Tersedia', 'Penuh'])->default('Tersedia');
            $table->timestamps();
        });

        Schema::create('pengajuan_mitras', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pemilik');
            $table->string('nama_kost');
            $table->string('alamat');
            $table->string('whatsapp');
            $table->integer('jumlah_kamar');
            $table->enum('status', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
            $table->timestamps();
        });

        Schema::create('pesan_negos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->nullable()->constrained('kosts')->onDelete('set null');
            $table->string('nama_pengirim');
            $table->string('whatsapp_pengirim')->nullable();
            $table->string('kode_kamar')->nullable();
            $table->text('pesan');
            $table->enum('status', ['Baru', 'Dibalas'])->default('Baru');
            $table->timestamps();
        });

        Schema::create('kendala_penggunas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelapor');
            $table->text('laporan');
            $table->enum('status', ['Baru', 'Selesai'])->default('Baru');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kendala_penggunas');
        Schema::dropIfExists('pesan_negos');
        Schema::dropIfExists('pengajuan_mitras');
        Schema::dropIfExists('kamars');
        Schema::dropIfExists('kosts');
    }
};
