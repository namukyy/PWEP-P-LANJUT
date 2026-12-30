<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemilikTest extends TestCase
{
    use RefreshDatabase;

    private function buatKostUntuk(User $pemilik): Kost
    {
        return Kost::create([
            'user_id' => $pemilik->id,
            'nama_kost' => 'Kos Milik '.$pemilik->name,
            'tipe' => 'Putra',
            'alamat' => 'RT 07 Trini',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Dekat UTY',
            'harga_per_bulan' => 800000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => $pemilik->name,
            'whatsapp_pemilik' => '628111111111',
            'rating' => 4.5,
        ]);
    }

    public function test_pemilik_can_toggle_own_room(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kost = $this->buatKostUntuk($pemilik);
        $kamar = Kamar::create([
            'kost_id' => $kost->id,
            'kode_kamar' => 'A1',
            'harga' => 800000,
            'status' => 'Tersedia',
        ]);

        $this->actingAs($pemilik)
            ->post('/pemilik/kamar/'.$kamar->id.'/toggle')
            ->assertRedirect();

        $this->assertSame('Penuh', $kamar->fresh()->status);
        $this->assertSame('Penuh', $kost->fresh()->status);

        // Kamar Penuh tanpa booking aktif tetap bisa dikembalikan manual.
        $this->actingAs($pemilik)
            ->post('/pemilik/kamar/'.$kamar->id.'/toggle')
            ->assertRedirect();

        $this->assertSame('Tersedia', $kamar->fresh()->status);
        $this->assertSame('Tersedia', $kost->fresh()->status);
    }

    public function test_pemilik_tidak_bisa_toggle_kamar_penuh_yang_masih_dipakai_booking_confirmed(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kost = $this->buatKostUntuk($pemilik);
        $kamar = Kamar::create([
            'kost_id' => $kost->id,
            'kode_kamar' => 'E1',
            'harga' => 800000,
            'status' => Kamar::STATUS_PENUH,
        ]);
        $pengguna = User::factory()->create();

        Booking::create([
            'kode_booking' => 'KD-20261219-0001',
            'user_id' => $pengguna->id,
            'kost_id' => $kost->id,
            'kamar_id' => $kamar->id,
            'nama_penyewa' => 'Penyewa',
            'whatsapp' => '081234567890',
            'email' => 'penyewa@example.test',
            'tanggal_masuk' => now()->addDay()->format('Y-m-d'),
            'durasi_bulan' => 1,
            'harga_sewa' => 800000,
            'nominal_dp' => 160000,
            'status' => Booking::STATUS_CONFIRMED,
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->actingAs($pemilik)
            ->post('/pemilik/kamar/'.$kamar->id.'/toggle')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Kamar::STATUS_PENUH, $kamar->fresh()->status);
    }

    public function test_pemilik_cannot_toggle_other_owners_room(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $pemilikLain = User::factory()->pemilik()->create();
        $kost = $this->buatKostUntuk($pemilikLain);
        $kamar = Kamar::create([
            'kost_id' => $kost->id,
            'kode_kamar' => 'B1',
            'harga' => 800000,
            'status' => 'Tersedia',
        ]);

        $this->actingAs($pemilik)
            ->post('/pemilik/kamar/'.$kamar->id.'/toggle')
            ->assertForbidden();

        $this->assertSame('Tersedia', $kamar->fresh()->status);
    }

    public function test_pemilik_can_add_room_and_duplicate_code_is_rejected(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kost = $this->buatKostUntuk($pemilik);

        $this->actingAs($pemilik)->post('/pemilik/kamar/tambah', [
            'kost_id' => $kost->id,
            'kode_kamar' => 'C1',
            'harga' => 850000,
        ])->assertRedirect();

        $this->assertDatabaseHas('kamar', [
            'kost_id' => $kost->id,
            'kode_kamar' => 'C1',
        ]);

        $this->actingAs($pemilik)->post('/pemilik/kamar/tambah', [
            'kost_id' => $kost->id,
            'kode_kamar' => 'C1',
            'harga' => 850000,
        ])->assertSessionHasErrors('kode_kamar');

        $this->assertSame(1, Kamar::where('kost_id', $kost->id)->where('kode_kamar', 'C1')->count());
    }

    public function test_dashboard_pemilik_hanya_untuk_pemilik_yang_sudah_masuk(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kost = $this->buatKostUntuk($pemilik);

        // Tamu diarahkan ke halaman masuk dan tidak melihat data booking/pemilik.
        $this->get('/pemilik')->assertRedirect(route('login'));

        $pengguna = User::factory()->create();
        $this->actingAs($pengguna)->get('/pemilik')->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/pemilik')->assertForbidden();

        $this->actingAs($pemilik)
            ->get('/pemilik')
            ->assertOk()
            ->assertSee($kost->nama_kost)
            ->assertDontSee('Mode pratinjau');
    }

    public function test_guest_cannot_manage_rooms(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kost = $this->buatKostUntuk($pemilik);
        $kamar = Kamar::create([
            'kost_id' => $kost->id,
            'kode_kamar' => 'D1',
            'harga' => 800000,
            'status' => 'Tersedia',
        ]);

        $this->post('/pemilik/kamar/'.$kamar->id.'/toggle')->assertRedirect(route('login'));
        $this->post('/pemilik/kamar/tambah', [
            'kost_id' => $kost->id,
            'kode_kamar' => 'D2',
            'harga' => 800000,
        ])->assertRedirect(route('login'));

        $this->assertSame('Tersedia', $kamar->fresh()->status);
    }
}
