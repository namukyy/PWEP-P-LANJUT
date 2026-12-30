<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_booking_payment_dan_log_dapat_dipakai_dengan_relasi_singular(): void
    {
        $user = User::factory()->create();

        $kost = Kost::create([
            'user_id' => $user->id,
            'nama_kost' => 'Kos Uji Booking',
            'tipe' => 'Putra',
            'alamat' => 'RT 07 Trini',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Dekat UTY',
            'harga_per_bulan' => 850000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => $user->name,
            'whatsapp_pemilik' => '628111111111',
            'rating' => 4.5,
        ]);

        $kamar = Kamar::create([
            'kost_id' => $kost->id,
            'kode_kamar' => 'A1',
            'harga' => 850000,
            'status' => Kamar::STATUS_DIPESAN,
        ]);

        $booking = Booking::create([
            'kode_booking' => 'KD-20261217-0001',
            'user_id' => $user->id,
            'kost_id' => $kost->id,
            'kamar_id' => $kamar->id,
            'nama_penyewa' => 'Rizky',
            'whatsapp' => '081234567890',
            'email' => 'rizky@example.test',
            'tanggal_masuk' => '2027-01-05',
            'durasi_bulan' => 3,
            'harga_sewa' => 2550000,
            'nominal_dp' => 510000,
            'expires_at' => now()->addMinutes(30),
            'catatan' => 'Minta kamar dekat jendela',
        ]);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'order_id' => 'KD-20261217-0001-1',
            'amount' => 510000,
            'raw_payload' => ['transaction_status' => 'settlement'],
        ]);

        $log = PaymentLog::create([
            'payment_id' => $payment->id,
            'event' => 'midtrans.notification',
            'signature_valid' => true,
            'payload' => '{"transaction_status":"settlement"}',
        ]);

        // Log untuk webhook yang order_id-nya tidak dikenal tetap boleh tanpa payment.
        PaymentLog::create([
            'payment_id' => null,
            'event' => 'midtrans.unknown_order',
            'signature_valid' => false,
            'payload' => '{}',
        ]);

        $this->assertSame('booking', $booking->getTable());
        $this->assertSame('payment', $payment->getTable());
        $this->assertSame('payment_log', $log->getTable());

        $this->assertDatabaseHas('booking', [
            'kode_booking' => 'KD-20261217-0001',
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'nominal_dp' => 510000,
        ]);

        $this->assertDatabaseHas('payment', [
            'order_id' => 'KD-20261217-0001-1',
            'status' => Payment::STATUS_PENDING,
            'amount' => 510000,
        ]);

        $this->assertDatabaseHas('payment_log', [
            'payment_id' => $payment->id,
            'event' => 'midtrans.notification',
            'signature_valid' => 1,
        ]);

        $this->assertDatabaseHas('payment_log', [
            'payment_id' => null,
            'event' => 'midtrans.unknown_order',
        ]);

        $this->assertTrue($booking->user->is($user));
        $this->assertTrue($booking->kost->is($kost));
        $this->assertTrue($booking->kamar->is($kamar));
        $this->assertSame(Kamar::STATUS_DIPESAN, $booking->kamar->status);
        $this->assertCount(1, $booking->payments);
        $this->assertCount(1, $payment->logs);
        $this->assertTrue($log->payment->is($payment));
        $this->assertSame('settlement', $payment->fresh()->raw_payload['transaction_status']);
        $this->assertTrue($log->signature_valid);
        $this->assertNotNull($log->created_at);
    }
}
