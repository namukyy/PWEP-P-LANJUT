<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\PesanNego;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KostTest extends TestCase
{
    use RefreshDatabase;

    private function buatKost(array $override = []): Kost
    {
        return Kost::create(array_merge([
            'nama_kost' => 'Kos Uji',
            'tipe' => 'Putra',
            'alamat' => 'RT 07 Trini No. 1',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Dekat UTY',
            'harga_per_bulan' => 700000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => 'Pak Uji',
            'whatsapp_pemilik' => '6281234567890',
            'rating' => 4.5,
            'fasilitas' => 'WiFi, Kasur',
        ], $override));
    }

    public function test_index_and_detail_pages_render(): void
    {
        $kost = $this->buatKost();

        $this->get('/kost')->assertOk()->assertSee('Kos Uji');
        $this->get('/kost/'.$kost->id)->assertOk()->assertSee('Kos Uji');
        $this->get('/kost?ac=1&tersedia=1&q=Uji')->assertOk();
    }

    public function test_nego_message_is_saved(): void
    {
        $kost = $this->buatKost();

        $this->post('/kost/'.$kost->id.'/nego', [
            'nama_pengirim' => 'Calon Penghuni',
            'whatsapp_pengirim' => '081200000000',
            'pesan' => 'Bisa nego harganya?',
        ])->assertRedirect();

        $this->assertDatabaseHas('pesan_nego', [
            'kost_id' => $kost->id,
            'nama_pengirim' => 'Calon Penghuni',
            'kode_kamar' => 'Umum',
            'status' => 'Baru',
        ]);
    }

    public function test_nego_requires_name_and_message(): void
    {
        $kost = $this->buatKost();

        $this->from('/kost/'.$kost->id)
            ->post('/kost/'.$kost->id.'/nego', [])
            ->assertSessionHasErrors(['nama_pengirim', 'pesan']);

        $this->assertSame(0, PesanNego::count());
    }

    public function test_unknown_kost_returns_not_found(): void
    {
        $this->get('/kost/9999')->assertNotFound();
    }
}
