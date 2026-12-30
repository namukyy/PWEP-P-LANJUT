<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Semua nama tabel ditulis tunggal (tidak memakai pluralisasi bawaan Laravel).
        Schema::create('booking', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 30)->unique();
            $table->foreignId('user_id')->constrained('user')->restrictOnDelete();
            $table->foreignId('kost_id')->constrained('kost')->restrictOnDelete();
            $table->foreignId('kamar_id')->constrained('kamar')->restrictOnDelete();
            $table->string('nama_penyewa', 100);
            $table->string('whatsapp', 30);
            $table->string('email', 255);
            $table->date('tanggal_masuk');
            $table->unsignedInteger('durasi_bulan');
            $table->unsignedInteger('harga_sewa');
            $table->unsignedInteger('nominal_dp');
            // pending_payment, menunggu_konfirmasi, confirmed, completed,
            // expired, cancelled, rejected, refunded.
            $table->string('status', 30)->default('pending_payment')->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('payment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('booking')->cascadeOnDelete();
            $table->string('provider', 30)->default('midtrans');
            $table->string('order_id', 64)->unique();
            $table->string('transaction_id', 100)->nullable()->index();
            $table->string('method', 50)->nullable();
            $table->unsignedInteger('amount');
            // pending, paid, failed, expired, refunded.
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained('payment')->nullOnDelete();
            $table->string('event', 100);
            $table->boolean('signature_valid')->default(false);
            $table->longText('payload')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_log');
        Schema::dropIfExists('payment');
        Schema::dropIfExists('booking');
    }
};
