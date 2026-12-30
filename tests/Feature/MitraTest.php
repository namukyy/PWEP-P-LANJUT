<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\PengajuanMitra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'nama_pemilik' => 'Pak Baru',
            'nama_kost' => 'Kos Baru',
            'alamat' => 'RT 07 Trini No. 99',
            'whatsapp' => '081211112222',
            'email' => 'pemilikbaru@example.test',
            'tipe' => 'Putri',
            'harga_per_bulan' => 900000,
            'jumlah_kamar' => 4,
        ], $override);
    }

    private function buatKostMilik(User $pemilik, string $namaKost): Kost
    {
        return Kost::create([
            'user_id' => $pemilik->id,
            'nama_kost' => $namaKost,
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

    public function test_mitra_application_is_stored(): void
    {
        $this->post('/jadi-mitra', $this->payload())->assertRedirect(route('home'));

        $this->assertDatabaseHas('pengajuan_mitra', [
            'nama_kost' => 'Kos Baru',
            'status' => 'Menunggu',
        ]);
    }

    public function test_mitra_cannot_use_email_owned_by_non_pemilik(): void
    {
        $user = User::factory()->create(['email' => 'pengguna@example.test']);

        $this->from('/jadi-mitra')
            ->post('/jadi-mitra', $this->payload(['email' => $user->email]))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, PengajuanMitra::count());
    }

    public function test_mitra_cannot_use_existing_owned_kost_name(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $this->buatKostMilik($pemilik, 'Kos Baru');

        $this->from('/jadi-mitra')
            ->post('/jadi-mitra', $this->payload())
            ->assertSessionHasErrors('nama_kost');

        $this->assertSame(0, PengajuanMitra::count());
    }
}
