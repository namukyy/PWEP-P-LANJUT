<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.server_key' => 'SB-Mid-server-test',
            'midtrans.client_key' => 'SB-Mid-client-test',
            'midtrans.signature_secret_key' => 'sig-secret-test',
            'midtrans.snap_base_url' => 'https://app.sandbox.midtrans.com',
            'midtrans.api_base_url' => 'https://api.sandbox.midtrans.com',
        ]);

        Http::preventStrayRequests();
    }

    /**
     * @return array{0: User, 1: Kost, 2: Kamar, 3: Booking, 4: Payment}
     */
    private function buatBooking(
        string $bookingStatus = Booking::STATUS_MENUNGGU_KONFIRMASI,
        string $paymentStatus = Payment::STATUS_PAID,
        string $kamarStatus = Kamar::STATUS_DIPESAN,
        ?User $pemilik = null
    ): array {
        $pemilik ??= User::factory()->pemilik()->create();
        $pengguna = User::factory()->create();

        $kost = Kost::create([
            'user_id' => $pemilik->id,
            'nama_kost' => 'Kos Milik '.$pemilik->name,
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
            'transaction_id' => 'trx-123',
            'method' => 'qris',
            'amount' => 170000,
            'status' => $paymentStatus,
            'paid_at' => $paymentStatus === Payment::STATUS_PAID ? now()->subMinute() : null,
            'raw_payload' => ['notification' => ['transaction_status' => 'settlement']],
        ]);

        return [$pemilik, $kost, $kamar, $booking, $payment];
    }

    /**
     * Booking tambahan pada kamar yang sama untuk menguji guard booking aktif.
     */
    private function buatBookingTambahan(Kost $kost, Kamar $kamar, string $status = Booking::STATUS_PENDING_PAYMENT): Booking
    {
        $pengguna = User::factory()->create();

        $booking = Booking::create([
            'kode_booking' => 'KD-20261218-0002',
            'user_id' => $pengguna->id,
            'kost_id' => $kost->id,
            'kamar_id' => $kamar->id,
            'nama_penyewa' => 'Penyewa Lain',
            'whatsapp' => '081298765432',
            'email' => 'lain@example.test',
            'tanggal_masuk' => now()->addDay()->format('Y-m-d'),
            'durasi_bulan' => 1,
            'harga_sewa' => 850000,
            'nominal_dp' => 170000,
            'status' => $status,
            'expires_at' => now()->addMinutes(30),
        ]);

        $booking->payments()->create([
            'provider' => 'midtrans',
            'order_id' => $booking->kode_booking.'-1',
            'amount' => 170000,
            'status' => Payment::STATUS_PENDING,
        ]);

        return $booking;
    }

    public function test_pemilik_mengonfirmasi_booking_kamar_menjadi_penuh(): void
    {
        [$pemilik, $kost, $kamar, $booking] = $this->buatBooking();

        $this->actingAs($pemilik)
            ->get('/pemilik')
            ->assertOk()
            ->assertSee($booking->kode_booking)
            ->assertSee('Konfirmasi')
            ->assertSee('Menunggu konfirmasi');

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/konfirmasi')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_PENUH, $kamar->fresh()->status);
        $this->assertSame('Penuh', $kost->fresh()->status);
    }

    public function test_pemilik_menyelesaikan_sewa_booking_confirmed_dan_kamar_kembali_tersedia(): void
    {
        [$pemilik, $kost, $kamar, $booking] = $this->buatBooking(
            Booking::STATUS_CONFIRMED,
            Payment::STATUS_PAID,
            Kamar::STATUS_PENUH
        );

        $this->actingAs($pemilik)
            ->get('/pemilik')
            ->assertOk()
            ->assertSee('Selesaikan sewa');

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/selesai')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame('Tersedia', $kost->fresh()->status);
    }

    public function test_hanya_booking_confirmed_yang_bisa_ditandai_selesai(): void
    {
        [$pemilik, , $kamar, $booking] = $this->buatBooking();

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/selesai')
            ->assertSessionHas('error');

        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_pemilik_menolak_booking_kamar_kembali_tersedia_dan_payment_tetap_paid(): void
    {
        [$pemilik, $kost, $kamar, $booking, $payment] = $this->buatBooking();

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/tolak')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_REJECTED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame('Tersedia', $kost->fresh()->status);
        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
    }

    public function test_pemilik_tidak_bisa_memproses_booking_kost_orang_lain(): void
    {
        [$pemilikLain, , $kamar, $booking] = $this->buatBooking();
        $pemilik = User::factory()->pemilik()->create();

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/konfirmasi')
            ->assertForbidden();

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/tolak')
            ->assertForbidden();

        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_pemilik_tidak_bisa_konfirmasi_booking_yang_belum_dibayar(): void
    {
        [$pemilik, , $kamar, $booking] = $this->buatBooking(
            Booking::STATUS_PENDING_PAYMENT,
            Payment::STATUS_PENDING,
            Kamar::STATUS_DIPESAN
        );

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/konfirmasi')
            ->assertSessionHas('error');

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_guest_tidak_bisa_mengonfirmasi_atau_menolak_booking(): void
    {
        [, , , $booking] = $this->buatBooking();

        $this->post('/pemilik/booking/'.$booking->id.'/konfirmasi')->assertRedirect(route('login'));
        $this->post('/pemilik/booking/'.$booking->id.'/tolak')->assertRedirect(route('login'));

        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status);
    }

    public function test_pemilik_tidak_bisa_toggle_manual_kamar_yang_sedang_dipesan(): void
    {
        [$pemilik, , $kamar] = $this->buatBooking();

        $this->actingAs($pemilik)
            ->post('/pemilik/kamar/'.$kamar->id.'/toggle')
            ->assertSessionHas('error');

        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_admin_memproses_refund_booking_yang_ditolak(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/refund' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, refund request is approved',
                'transaction_status' => 'refund',
                'refund_amount' => '170000.00',
                'refund_key' => 'REFUND-KD-20261217-0001-1',
            ], 200),
        ]);

        [, $kost, $kamar, $booking, $payment] = $this->buatBooking(
            Booking::STATUS_REJECTED,
            Payment::STATUS_PAID,
            Kamar::STATUS_TERSEDIA
        );
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee($payment->order_id)
            ->assertSee('Proses Refund');

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertRedirect()
            ->assertSessionHas('success');

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->status);
        $this->assertSame(Booking::STATUS_REFUNDED, $booking->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame('refund', data_get($payment->raw_payload, 'refund_response.transaction_status'));

        $this->assertDatabaseHas('payment_log', [
            'payment_id' => $payment->id,
            'event' => 'refund.processed',
        ]);

        Http::assertSent(function ($request) use ($payment) {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$payment->order_id.'/refund'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:'))
                && $request['refund_key'] === 'REFUND-'.$payment->order_id
                && (int) $request['amount'] === 170000;
        });
    }

    public function test_admin_refund_kedua_kali_ditolak_tanpa_memanggil_midtrans_lagi(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/refund' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, refund request is approved',
                'transaction_status' => 'refund',
                'refund_amount' => '170000.00',
            ], 200),
        ]);

        [, , $kamar, $booking, $payment] = $this->buatBooking(
            Booking::STATUS_REJECTED,
            Payment::STATUS_PAID,
            Kamar::STATUS_TERSEDIA
        );
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REFUNDED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame(1, PaymentLog::where('event', 'refund.processed')->count());
        Http::assertSentCount(1);
    }

    public function test_admin_refund_ditolak_midtrans_tidak_merubah_status(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/refund' => Http::response([
                'status_code' => '412',
                'status_message' => 'Refund tidak diizinkan untuk metode pembayaran ini',
            ], 412),
        ]);

        [, , $kamar, $booking, $payment] = $this->buatBooking(
            Booking::STATUS_REJECTED,
            Payment::STATUS_PAID,
            Kamar::STATUS_TERSEDIA
        );
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REJECTED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame(0, PaymentLog::where('event', 'refund.processed')->count());
    }

    public function test_refund_hanya_untuk_booking_ditolak_dan_hanya_admin(): void
    {
        [, , , $booking, $payment] = $this->buatBooking(
            Booking::STATUS_MENUNGGU_KONFIRMASI,
            Payment::STATUS_PAID,
            Kamar::STATUS_DIPESAN
        );
        $admin = User::factory()->admin()->create();
        $pengguna = User::factory()->create();

        $this->actingAs($pengguna)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertForbidden();

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertSessionHas('error');

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_admin_memproses_refund_pembayaran_yang_masuk_setelah_booking_expired(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/refund' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, refund request is approved',
                'transaction_status' => 'refund',
                'refund_amount' => '170000.00',
            ], 200),
        ]);

        [, , $kamar, $booking, $payment] = $this->buatBooking(
            Booking::STATUS_EXPIRED,
            Payment::STATUS_PAID,
            Kamar::STATUS_TERSEDIA
        );
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Proses Refund');

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REFUNDED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);

        Http::assertSent(function ($request) use ($payment) {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$payment->order_id.'/refund'
                && str_contains((string) $request['reason'], 'kedaluwarsa');
        });
    }

    public function test_guest_tidak_bisa_mengakses_refund(): void
    {
        [, , , , $payment] = $this->buatBooking(
            Booking::STATUS_REJECTED,
            Payment::STATUS_PAID,
            Kamar::STATUS_TERSEDIA
        );

        $this->post('/admin/payment/'.$payment->id.'/refund')->assertRedirect(route('login'));
        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
    }

    public function test_pemilik_menolak_booking_tidak_melepas_kamar_jika_ada_booking_aktif_lain(): void
    {
        [$pemilik, $kost, $kamar, $booking] = $this->buatBooking();
        $this->buatBookingTambahan($kost, $kamar, Booking::STATUS_PENDING_PAYMENT);

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/tolak')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_REJECTED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_menyelesaikan_sewa_tidak_melepas_kamar_jika_ada_booking_aktif_lain(): void
    {
        [$pemilik, $kost, $kamar, $booking] = $this->buatBooking(
            Booking::STATUS_CONFIRMED,
            Payment::STATUS_PAID,
            Kamar::STATUS_PENUH
        );
        $this->buatBookingTambahan($kost, $kamar, Booking::STATUS_MENUNGGU_KONFIRMASI);

        $this->actingAs($pemilik)
            ->post('/pemilik/booking/'.$booking->id.'/selesai')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_PENUH, $kamar->fresh()->status);
    }

    public function test_expire_tidak_melepas_kamar_jika_ada_booking_aktif_lain(): void
    {
        [, $kost, $kamar, $booking] = $this->buatBooking(
            Booking::STATUS_PENDING_PAYMENT,
            Payment::STATUS_PENDING,
            Kamar::STATUS_DIPESAN
        );
        $booking->update(['expires_at' => now()->subMinute()]);
        $this->buatBookingTambahan($kost, $kamar, Booking::STATUS_MENUNGGU_KONFIRMASI);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_refund_admin_tidak_melepas_kamar_jika_ada_booking_aktif_lain(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/refund' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, refund request is approved',
                'transaction_status' => 'refund',
                'refund_amount' => '170000.00',
            ], 200),
        ]);

        [, $kost, $kamar, $booking, $payment] = $this->buatBooking(
            Booking::STATUS_REJECTED,
            Payment::STATUS_PAID,
            Kamar::STATUS_DIPESAN
        );
        $this->buatBookingTambahan($kost, $kamar, Booking::STATUS_PENDING_PAYMENT);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REFUNDED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
    }

    public function test_refund_admin_tidak_menimpa_kamar_yang_ditandai_penuh_manual_oleh_pemilik(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/refund' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, refund request is approved',
                'transaction_status' => 'refund',
                'refund_amount' => '170000.00',
            ], 200),
        ]);

        [, , $kamar, $booking, $payment] = $this->buatBooking(
            Booking::STATUS_REJECTED,
            Payment::STATUS_PAID,
            Kamar::STATUS_PENUH
        );
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REFUNDED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_PENUH, $kamar->fresh()->status, 'Status kamar yang ditandai manual tidak boleh ikut diubah oleh proses refund.');
    }

    public function test_refund_admin_koneksi_midtrans_gagal_menampilkan_error_tanpa_mengubah_status(): void
    {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out');
        });

        [, , $kamar, $booking, $payment] = $this->buatBooking(
            Booking::STATUS_REJECTED,
            Payment::STATUS_PAID,
            Kamar::STATUS_TERSEDIA
        );
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/payment/'.$payment->id.'/refund')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_REJECTED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame(0, PaymentLog::where('event', 'refund.processed')->count());
    }
}
