<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingFlowTest extends TestCase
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
            'booking.dp_percent' => 20,
            'booking.payment_expiry_minutes' => 30,
        ]);

        Http::preventStrayRequests();
    }

    private function buatKost(array $override = []): Kost
    {
        $pemilik = User::factory()->pemilik()->create();

        return Kost::create(array_merge([
            'user_id' => $pemilik->id,
            'nama_kost' => 'Kos Uji Booking',
            'tipe' => 'Putra',
            'alamat' => 'RT 07 Trini No. 1',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Dekat UTY',
            'harga_per_bulan' => 850000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => $pemilik->name,
            'whatsapp_pemilik' => '628111111111',
            'rating' => 4.5,
        ], $override));
    }

    private function buatKamar(Kost $kost, string $status = 'Tersedia', int $harga = 850000): Kamar
    {
        return Kamar::create([
            'kost_id' => $kost->id,
            'kode_kamar' => 'A1',
            'harga' => $harga,
            'status' => $status,
        ]);
    }

    private function dataBooking(Kamar $kamar, array $override = []): array
    {
        return array_merge([
            'kamar_id' => $kamar->id,
            'nama_penyewa' => 'Rizky Calon Penghuni',
            'whatsapp' => '081234567890',
            'email' => 'rizky@example.test',
            'tanggal_masuk' => now()->addDay()->format('Y-m-d'),
            'durasi_bulan' => 2,
            'catatan' => 'Minta kamar dekat jendela',
        ], $override);
    }

    private function fakeSnapSukses(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123',
            ], 201),
        ]);
    }

    public function test_pengguna_membuat_booking_mengunci_kamar_dan_mendapat_token_snap(): void
    {
        $this->fakeSnapSukses();

        $pengguna = User::factory()->create();
        $kost = $this->buatKost();
        $kamar = $this->buatKamar($kost);

        $response = $this->actingAs($pengguna)->post('/booking', $this->dataBooking($kamar, [
            // Nominal dari klien harus diabaikan; server yang menghitung.
            'nominal_dp' => 1,
            'harga_sewa' => 1,
        ]));

        $booking = Booking::firstOrFail();

        $response->assertRedirect(route('booking.show', $booking));

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->status);
        $this->assertSame(2, $booking->durasi_bulan);
        $this->assertSame(1700000, $booking->harga_sewa);
        $this->assertSame(340000, $booking->nominal_dp);
        $this->assertStringStartsWith('KD-'.now()->format('Ymd').'-', $booking->kode_booking);
        $this->assertNotNull($booking->expires_at);
        $this->assertTrue($booking->expires_at->isFuture());

        $payment = $booking->payments()->firstOrFail();

        $this->assertSame('midtrans', $payment->provider);
        $this->assertSame($booking->kode_booking.'-1', $payment->order_id);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame(340000, $payment->amount);
        $this->assertSame('snap-token-123', data_get($payment->raw_payload, 'snap.token'));

        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);

        Http::assertSent(function ($request) use ($booking, $payment) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:'))
                && $request['transaction_details']['order_id'] === $payment->order_id
                && (int) $request['transaction_details']['gross_amount'] === 340000
                && (int) $request['expiry']['duration'] === 30
                && $request['customer_details']['email'] === 'rizky@example.test';
        });
    }

    public function test_tidak_bisa_booking_kamar_yang_sudah_dipesan_atau_penuh(): void
    {
        $this->fakeSnapSukses();

        $pengguna = User::factory()->create();
        $kost = $this->buatKost();
        $kamar = $this->buatKamar($kost, Kamar::STATUS_DIPESAN);

        $this->actingAs($pengguna)
            ->from('/kost/'.$kost->id)
            ->post('/booking', $this->dataBooking($kamar))
            ->assertRedirect('/kost/'.$kost->id)
            ->assertSessionHas('error');

        $this->assertSame(0, Booking::count());
        $this->assertSame(Kamar::STATUS_DIPESAN, $kamar->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_validasi_form_booking_menolak_data_kosong(): void
    {
        $pengguna = User::factory()->create();
        $kost = $this->buatKost();
        $kamar = $this->buatKamar($kost);

        $this->actingAs($pengguna)
            ->from('/booking/kamar/'.$kamar->id)
            ->post('/booking', [])
            ->assertSessionHasErrors([
                'kamar_id', 'nama_penyewa', 'whatsapp', 'email', 'tanggal_masuk', 'durasi_bulan',
            ]);

        $this->assertSame(0, Booking::count());
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
    }

    public function test_tanggal_masuk_tidak_boleh_masa_lalu_dan_durasi_dibatasi(): void
    {
        $pengguna = User::factory()->create();
        $kost = $this->buatKost();
        $kamar = $this->buatKamar($kost);

        $this->actingAs($pengguna)
            ->post('/booking', $this->dataBooking($kamar, [
                'tanggal_masuk' => now()->subDay()->format('Y-m-d'),
                'durasi_bulan' => 99,
            ]))
            ->assertSessionHasErrors(['tanggal_masuk', 'durasi_bulan']);

        $this->assertSame(0, Booking::count());
    }

    public function test_guest_diarahkan_ke_login_dan_pemilik_tidak_boleh_booking(): void
    {
        $kost = $this->buatKost();
        $kamar = $this->buatKamar($kost);

        $this->get('/booking/kamar/'.$kamar->id)->assertRedirect(route('login'));

        $pemilik = User::factory()->pemilik()->create();
        $this->actingAs($pemilik)->get('/booking/kamar/'.$kamar->id)->assertForbidden();

        $this->actingAs($pemilik)->post('/booking', $this->dataBooking($kamar))->assertForbidden();
        $this->assertSame(0, Booking::count());
    }

    public function test_halaman_form_dan_status_booking_dapat_dibuka(): void
    {
        $this->fakeSnapSukses();

        $pengguna = User::factory()->create();
        $kost = $this->buatKost();
        $kamar = $this->buatKamar($kost, Kamar::STATUS_TERSEDIA);

        $this->actingAs($pengguna)
            ->get('/kost/'.$kost->id)
            ->assertOk()
            ->assertSee('Booking')
            ->assertSee('Daftar Kamar');

        $this->actingAs($pengguna)
            ->get('/booking/kamar/'.$kamar->id)
            ->assertOk()
            ->assertSee('Form Booking Kamar')
            ->assertSee('Lanjut Bayar DP');

        $this->actingAs($pengguna)->post('/booking', $this->dataBooking($kamar));
        $booking = Booking::firstOrFail();

        $this->actingAs($pengguna)
            ->get('/booking/'.$booking->id)
            ->assertOk()
            ->assertSee($booking->kode_booking)
            ->assertSee('Bayar DP Sekarang')
            ->assertSee('snap-token-123')
            ->assertSee('data-client-key', false);

        $this->actingAs($pengguna)
            ->get('/booking')
            ->assertOk()
            ->assertSee($booking->kode_booking)
            ->assertSee('Menunggu pembayaran DP');

        $penggunaLain = User::factory()->create();
        $this->actingAs($penggunaLain)->get('/booking/'.$booking->id)->assertForbidden();
    }

    public function test_guest_melihat_link_masuk_untuk_booking_di_halaman_kost(): void
    {
        $kost = $this->buatKost();
        $this->buatKamar($kost);

        $this->get('/kost/'.$kost->id)
            ->assertOk()
            ->assertSee('Masuk untuk booking');
    }

    public function test_gagal_minta_token_snap_membatalkan_booking_dan_melepas_kamar(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'error_messages' => ['Server key tidak valid'],
            ], 401),
        ]);

        $pengguna = User::factory()->create();
        $kost = $this->buatKost();
        $kamar = $this->buatKamar($kost);

        $this->actingAs($pengguna)
            ->post('/booking', $this->dataBooking($kamar))
            ->assertRedirect(route('kost.show', $kost->id))
            ->assertSessionHas('error');

        $booking = Booking::firstOrFail();
        $payment = $booking->payments()->firstOrFail();

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->status);
        $this->assertSame(Payment::STATUS_FAILED, $payment->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame('Tersedia', $kost->fresh()->status);
    }

    public function test_command_expire_menandai_booking_kedaluwarsa_dan_melepas_kamar(): void
    {
        $pengguna = User::factory()->create();
        $kost = $this->buatKost(['status' => 'Penuh']);
        $kamar = $this->buatKamar($kost, Kamar::STATUS_DIPESAN);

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
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'expires_at' => now()->subMinute(),
        ]);

        $payment = $booking->payments()->create([
            'provider' => 'midtrans',
            'order_id' => $booking->kode_booking.'-1',
            'amount' => 170000,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->artisan('bookings:expire')
            ->expectsOutput('1 booking kedaluwarsa diproses.')
            ->assertSuccessful();

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
        $this->assertSame(Payment::STATUS_EXPIRED, $payment->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame('Tersedia', $kost->fresh()->status);
    }

    public function test_halaman_status_booking_meng_expire_booking_yang_lewat_waktu(): void
    {
        $pengguna = User::factory()->create();
        $kost = $this->buatKost(['status' => 'Penuh']);
        $kamar = $this->buatKamar($kost, Kamar::STATUS_DIPESAN);

        $booking = Booking::create([
            'kode_booking' => 'KD-20261217-0002',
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
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'expires_at' => now()->subMinute(),
        ]);

        $booking->payments()->create([
            'provider' => 'midtrans',
            'order_id' => $booking->kode_booking.'-1',
            'amount' => 170000,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($pengguna)
            ->get('/booking/'.$booking->id)
            ->assertOk()
            ->assertSee('Kedaluwarsa');

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
    }

    public function test_halaman_kost_menampilkan_badge_dipesan(): void
    {
        $kost = $this->buatKost();
        $this->buatKamar($kost, Kamar::STATUS_DIPESAN);

        $this->get('/kost/'.$kost->id)
            ->assertOk()
            ->assertSee('Dipesan')
            ->assertSee('badge-dipesan', false);
    }

    public function test_koneksi_midtrans_timeout_membatalkan_booking_dan_melepas_kamar(): void
    {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out');
        });

        $pengguna = User::factory()->create();
        $kost = $this->buatKost();
        $kamar = $this->buatKamar($kost);

        $this->actingAs($pengguna)
            ->post('/booking', $this->dataBooking($kamar))
            ->assertRedirect(route('kost.show', $kost->id))
            ->assertSessionHas('error');

        $booking = Booking::firstOrFail();
        $payment = $booking->payments()->firstOrFail();

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->status);
        $this->assertSame(Payment::STATUS_FAILED, $payment->status);
        $this->assertSame(Kamar::STATUS_TERSEDIA, $kamar->fresh()->status);
        $this->assertSame('Tersedia', $kost->fresh()->status);
    }

    public function test_halaman_status_booking_meminta_ulang_token_snap_jika_belum_tersimpan(): void
    {
        $this->fakeSnapSukses();

        $pengguna = User::factory()->create();
        $kost = $this->buatKost(['status' => 'Penuh']);
        $kamar = $this->buatKamar($kost, Kamar::STATUS_DIPESAN);

        $booking = Booking::create([
            'kode_booking' => 'KD-20261217-0003',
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
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'expires_at' => now()->addMinutes(30),
        ]);

        $payment = $booking->payments()->create([
            'provider' => 'midtrans',
            'order_id' => $booking->kode_booking.'-1',
            'amount' => 170000,
            'status' => Payment::STATUS_PENDING,
            'raw_payload' => null,
        ]);

        $this->actingAs($pengguna)
            ->get('/booking/'.$booking->id)
            ->assertOk()
            ->assertSee('Bayar DP Sekarang')
            ->assertSee('snap-token-123');

        $this->assertSame('snap-token-123', data_get($payment->fresh()->raw_payload, 'snap.token'));
    }
}
