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

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SIGNATURE_SECRET = 'sig-secret-test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.server_key' => 'SB-Mid-server-test',
            'midtrans.signature_secret_key' => self::SIGNATURE_SECRET,
            'midtrans.snap_base_url' => 'https://app.sandbox.midtrans.com',
            'midtrans.api_base_url' => 'https://api.sandbox.midtrans.com',
        ]);
    }

    /**
     * @return array{0: Booking, 1: Payment, 2: Kamar, 3: Kost}
     */
    private function buatBookingDenganPembayaran(string $bookingStatus = Booking::STATUS_PENDING_PAYMENT, string $paymentStatus = Payment::STATUS_PENDING, string $kamarStatus = Kamar::STATUS_DIPESAN): array
    {
        $pengguna = User::factory()->create();
        $pemilik = User::factory()->pemilik()->create();

        $kost = Kost::create([
            'user_id' => $pemilik->id,
            'nama_kost' => 'Kos Uji Webhook',
            'tipe' => 'Putra',
            'alamat' => 'RT 07 Trini',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Dekat UTY',
            'harga_per_bulan' => 850000,
            'status' => $kamarStatus === Kamar::STATUS_TERSEDIA ? 'Tersedia' : 'Penuh',
            'terverifikasi_rt' => true,
            'nama_pemilik' => $pemilik->name,
            'whatsapp_pemilik' => '628111111111',
            'rating' => 4.5,
        ]);

        $kamar = Kamar::create([
            'kost_id' => $kost->id,
            'kode_kamar' => 'A1',
            'harga' => 850000,
            'status' => $kamarStatus,
        ]);

        $booking = Booking::create([
            'kode_booking' => 'KD-20261217-0001',
            'user_id' => $pengguna->id,
            'kost_id' => $kost->id,
            'kamar_id' => $kamar->id,
            'nama_penyewa' => 'Rizky',
            'whatsapp' => '081234567890',
            'email' => 'rizky@example.test',
            'tanggal_masuk' => now()->addDay()->format('Y-m-d'),
            'durasi_bulan' => 1,
            'harga_sewa' => 850000,
            'nominal_dp' => 170000,
            'status' => $bookingStatus,
            'expires_at' => now()->addMinutes(30),
        ]);

        $payment = $booking->payments()->create([
            'provider' => 'midtrans',
            'order_id' => $booking->kode_booking.'-1',
            'amount' => 170000,
            'status' => $paymentStatus,
            'paid_at' => $paymentStatus === Payment::STATUS_PAID ? now()->subMinute() : null,
        ]);

        return [$booking, $payment, $kamar, $kost];
    }

    private function payload(Payment $payment, array $override = []): array
    {
        $data = array_merge([
            'transaction_time' => now()->format('Y-m-d H:i:s'),
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-123456',
            'status_message' => 'midtrans payment notification',
            'status_code' => '200',
            'payment_type' => 'qris',
            'order_id' => $payment->order_id,
            'merchant_id' => 'M282704384',
            'gross_amount' => number_format($payment->amount, 2, '.', ''),
            'fraud_status' => 'accept',
            'currency' => 'IDR',
        ], $override);

        if (!array_key_exists('signature_key', $override)) {
            $data['signature_key'] = hash(
                'sha512',
                $data['order_id'].$data['status_code'].$data['gross_amount'].self::SIGNATURE_SECRET
            );
        }

        return $data;
    }

    public function test_webhook_settlement_valid_membayar_dp_dan_menunggu_konfirmasi_pemilik(): void
    {
        [$booking, $payment, $kamar] = $this->buatBookingDenganPembayaran();

        $response = $this->postJson('/midtrans/webhook', $this->payload($payment));

        $response->assertOk()->assertJson(['status' => 'ok']);

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(Payment::STATUS_PAID, $payment->status);
        $this->assertSame('qris', $payment->method);
        $this->assertSame('trx-123456', $payment->transaction_id);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('settlement', data_get($payment->raw_payload, 'notification.transaction_status'));

        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status, 'Kamar tetap Dipesan sampai pemilik konfirmasi.');

        $this->assertDatabaseHas('payment_log', [
            'payment_id' => $payment->id,
            'event' => 'midtrans.notification',
            'signature_valid' => 1,
        ]);
    }

    public function test_capture_dengan_fraud_accept_juga_dianggap_paid(): void
    {
        [$booking, $payment] = $this->buatBookingDenganPembayaran();

        $this->postJson('/midtrans/webhook', $this->payload($payment, [
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
            'payment_type' => 'credit_card',
        ]))->assertOk();

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status);
    }

    public function test_capture_dengan_fraud_challenge_belum_paid(): void
    {
        [$booking, $payment] = $this->buatBookingDenganPembayaran();

        $this->postJson('/midtrans/webhook', $this->payload($payment, [
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
            'payment_type' => 'credit_card',
        ]))->assertOk();

        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->fresh()->status);
    }

    public function test_webhook_duplikat_idempotent_tidak_mengubah_paid_at_dan_tidak_menggandakan_data(): void
    {
        [$booking, $payment] = $this->buatBookingDenganPembayaran();

        $payload = $this->payload($payment);

        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        $paidAtPertama = $payment->fresh()->paid_at?->toDateTimeString();

        $this->travel(5)->minutes();

        $this->postJson('/midtrans/webhook', $payload)->assertOk();

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame($paidAtPertama, $payment->fresh()->paid_at?->toDateTimeString());
        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status);
        $this->assertSame(1, Payment::count());
        $this->assertSame(2, PaymentLog::where('event', 'midtrans.notification')->count());
    }

    public function test_webhook_dengan_signature_salah_ditolak_400_dan_dicatat(): void
    {
        [$booking, $payment, $kamar] = $this->buatBookingDenganPembayaran();

        $payload = $this->payload($payment, ['signature_key' => str_repeat('a', 128)]);

        $this->postJson('/midtrans/webhook', $payload)->assertStatus(400);

        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);

        $this->assertDatabaseHas('payment_log', [
            'payment_id' => $payment->id,
            'event' => 'midtrans.invalid_signature',
            'signature_valid' => 0,
        ]);
    }

    public function test_webhook_dengan_nominal_tidak_sesuai_ditolak_400(): void
    {
        [$booking, $payment] = $this->buatBookingDenganPembayaran();

        // Signature valid untuk nominal palsu 1000.00, tetapi nominal payment 170000.
        $payload = $this->payload($payment, ['gross_amount' => '1000.00']);

        $this->postJson('/midtrans/webhook', $payload)->assertStatus(400);

        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->fresh()->status);

        $this->assertDatabaseHas('payment_log', [
            'payment_id' => $payment->id,
            'event' => 'midtrans.amount_mismatch',
            'signature_valid' => 1,
        ]);
    }

    public function test_webhook_order_tidak_dikenal_ditolak_400_dan_dicatat_tanpa_payment(): void
    {
        $payload = [
            'order_id' => 'KD-TIDAK-ADA-1',
            'status_code' => '200',
            'gross_amount' => '170000.00',
            'transaction_status' => 'settlement',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SIGNATURE_SECRET
        );

        $this->postJson('/midtrans/webhook', $payload)->assertStatus(400);

        $this->assertDatabaseHas('payment_log', [
            'payment_id' => null,
            'event' => 'midtrans.unknown_order',
            'signature_valid' => 1,
        ]);
    }

    public function test_notifikasi_uji_dashboard_midtrans_dibalas_200_tanpa_mengubah_data(): void
    {
        $payload = [
            'order_id' => 'payment_notif_test_M282704384_uji-123',
            'status_code' => '200',
            'gross_amount' => '105000.00',
            'transaction_status' => 'settlement',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SIGNATURE_SECRET
        );

        $this->postJson('/midtrans/webhook', $payload)
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->assertSame(0, Payment::count());
        $this->assertSame(0, Booking::count());
        $this->assertDatabaseHas('payment_log', [
            'payment_id' => null,
            'event' => 'midtrans.test_notification',
            'signature_valid' => 1,
        ]);
    }

    public function test_notifikasi_uji_dengan_signature_salah_tetap_ditolak_400(): void
    {
        $payload = [
            'order_id' => 'payment_notif_test_M282704384_uji-456',
            'status_code' => '200',
            'gross_amount' => '105000.00',
            'transaction_status' => 'settlement',
            'signature_key' => str_repeat('a', 128),
        ];

        $this->postJson('/midtrans/webhook', $payload)->assertStatus(400);

        $this->assertDatabaseHas('payment_log', [
            'payment_id' => null,
            'event' => 'midtrans.unknown_order',
            'signature_valid' => 0,
        ]);
    }

    public function test_webhook_expire_mengembalikan_kamar_menjadi_tersedia(): void
    {
        [$booking, $payment, $kamar, $kost] = $this->buatBookingDenganPembayaran();

        $this->postJson('/midtrans/webhook', $this->payload($payment, [
            'transaction_status' => 'expire',
            'status_code' => '407',
            'transaction_id' => 'trx-expire',
        ]))->assertOk();

        $this->assertSame(Payment::STATUS_EXPIRED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame('Tersedia', $kost->fresh()->status);
    }

    public function test_webhook_cancel_atau_deny_membatalkan_booking_dan_melepas_kamar(): void
    {
        [$booking, $payment, $kamar] = $this->buatBookingDenganPembayaran();

        $this->postJson('/midtrans/webhook', $this->payload($payment, [
            'transaction_status' => 'cancel',
            'status_code' => '202',
        ]))->assertOk();

        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
    }

    public function test_notifikasi_lambat_tidak_menurunkan_status_paid(): void
    {
        [$booking, $payment, $kamar] = $this->buatBookingDenganPembayaran(
            Booking::STATUS_MENUNGGU_KONFIRMASI,
            Payment::STATUS_PAID,
            Kamar::STATUS_DIPESAN
        );

        $this->postJson('/midtrans/webhook', $this->payload($payment, [
            'transaction_status' => 'expire',
            'status_code' => '407',
        ]))->assertOk();

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_pembayaran_masuk_setelah_booking_expired_dicatat_untuk_refund_admin(): void
    {
        [$booking, $payment, $kamar] = $this->buatBookingDenganPembayaran(
            Booking::STATUS_EXPIRED,
            Payment::STATUS_EXPIRED,
            Kamar::STATUS_TERSEDIA
        );

        $this->postJson('/midtrans/webhook', $this->payload($payment))->assertOk();

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(Payment::STATUS_PAID, $payment->status);
        $this->assertSame(Booking::STATUS_EXPIRED, $booking->status);
        $this->assertSame('expired', data_get($payment->raw_payload, 'paid_after_booking_status'));
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
    }

    public function test_webhook_refund_mengembalikan_dana_dan_kamar(): void
    {
        [$booking, $payment, $kamar, $kost] = $this->buatBookingDenganPembayaran(
            Booking::STATUS_CONFIRMED,
            Payment::STATUS_PAID,
            Kamar::STATUS_PENUH
        );

        $this->postJson('/midtrans/webhook', $this->payload($payment, [
            'transaction_status' => 'refund',
            'status_code' => '200',
        ]))->assertOk();

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REFUNDED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame('Tersedia', $kost->fresh()->status);
    }

    public function test_notifikasi_paid_berulang_menyelaraskan_booking_yang_masih_pending_payment(): void
    {
        [$booking, $payment, $kamar] = $this->buatBookingDenganPembayaran(
            Booking::STATUS_PENDING_PAYMENT,
            Payment::STATUS_PAID,
            Kamar::STATUS_DIPESAN
        );
        $paidAtAwal = $payment->paid_at?->toDateTimeString();

        $this->travel(5)->minutes();

        $this->postJson('/midtrans/webhook', $this->payload($payment))
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame($paidAtAwal, $payment->fresh()->paid_at?->toDateTimeString());
        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_notifikasi_paid_tidak_mengubah_payment_yang_sudah_refunded(): void
    {
        [$booking, $payment] = $this->buatBookingDenganPembayaran(
            Booking::STATUS_REFUNDED,
            Payment::STATUS_REFUNDED,
            Kamar::STATUS_TERSEDIA
        );

        $this->postJson('/midtrans/webhook', $this->payload($payment))->assertOk();

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REFUNDED, $booking->fresh()->status);
    }

    public function test_webhook_refund_booking_ditolak_tidak_menimpa_kamar_yang_ditandai_penuh_manual(): void
    {
        [$booking, $payment, $kamar, $kost] = $this->buatBookingDenganPembayaran(
            Booking::STATUS_REJECTED,
            Payment::STATUS_PAID,
            Kamar::STATUS_PENUH
        );

        $this->postJson('/midtrans/webhook', $this->payload($payment, [
            'transaction_status' => 'refund',
            'status_code' => '200',
        ]))->assertOk();

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REFUNDED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_PENUH, $kamar->fresh()->status);
    }
}
