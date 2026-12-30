<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Kost;
use App\Models\PengajuanMitra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengajuan(): PengajuanMitra
    {
        return PengajuanMitra::create([
            'nama_pemilik' => 'Pak Baru',
            'nama_kost' => 'Kos Baru',
            'alamat' => 'RT 07 Trini No. 99',
            'whatsapp' => '081211112222',
            'email' => 'pemilikbaru@example.test',
            'tipe' => 'Putri',
            'harga_per_bulan' => 900000,
            'jumlah_kamar' => 4,
            'status' => 'Menunggu',
        ]);
    }

    public function test_approval_creates_kost_rooms_and_owner_account(): void
    {
        $admin = User::factory()->admin()->create();
        $pengajuan = $this->buatPengajuan();

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertRedirect();

        $this->assertDatabaseHas('kost', [
            'nama_kost' => 'Kos Baru',
            'tipe' => 'Putri',
            'harga_per_bulan' => 900000,
        ]);

        $this->assertDatabaseHas('user', [
            'email' => 'pemilikbaru@example.test',
            'role' => 'pemilik',
        ]);

        $kost = Kost::where('nama_kost', 'Kos Baru')->firstOrFail();

        $this->assertSame(4, Kamar::where('kost_id', $kost->id)->count());
        $this->assertSame('Disetujui', $pengajuan->fresh()->status);
        $this->assertNotNull($kost->user_id);
    }

    public function test_approving_twice_does_not_duplicate_data(): void
    {
        $admin = User::factory()->admin()->create();
        $pengajuan = $this->buatPengajuan();

        $this->actingAs($admin)->post('/admin/pengajuan/'.$pengajuan->id.'/setujui');
        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertSessionHas('error');

        $this->assertSame(1, Kost::where('nama_kost', 'Kos Baru')->count());
        $this->assertSame(1, User::where('email', 'pemilikbaru@example.test')->count());
    }

    public function test_guest_cannot_approve(): void
    {
        $pengajuan = $this->buatPengajuan();

        $this->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertRedirect(route('login'));

        $this->assertSame('Menunggu', $pengajuan->fresh()->status);
        $this->assertDatabaseMissing('kost', ['nama_kost' => 'Kos Baru']);
    }

    public function test_pengguna_cannot_approve(): void
    {
        $pengguna = User::factory()->create();
        $pengajuan = $this->buatPengajuan();

        $this->actingAs($pengguna)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertForbidden();

        $this->assertSame('Menunggu', $pengajuan->fresh()->status);
    }

    public function test_approval_rejects_email_that_belongs_to_non_owner(): void
    {
        $admin = User::factory()->admin()->create();
        $pengguna = User::factory()->create(['email' => 'bukanpemilik@example.test']);
        $pengajuan = $this->buatPengajuan();
        $pengajuan->update(['email' => $pengguna->email]);

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertSessionHas('error');

        $this->assertSame('pengguna', $pengguna->fresh()->role);
        $this->assertSame('Menunggu', $pengajuan->fresh()->status);
        $this->assertDatabaseMissing('kost', ['nama_kost' => 'Kos Baru']);
        $this->assertDatabaseMissing('user', ['email' => 'pemilikbaru@example.test']);
    }

    public function test_approval_does_not_change_existing_admin_role(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'adminlain@example.test']);
        $pengajuan = $this->buatPengajuan();
        $pengajuan->update(['email' => $admin->email]);

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertSessionHas('error');

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame('Menunggu', $pengajuan->fresh()->status);
    }

    public function test_approval_links_unowned_kost_and_adds_missing_rooms(): void
    {
        $admin = User::factory()->admin()->create();
        $kostLama = Kost::create([
            'user_id' => null,
            'nama_kost' => 'Kos Baru',
            'tipe' => 'Putra',
            'alamat' => 'Alamat lama',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Dekat UTY',
            'harga_per_bulan' => 700000,
            'status' => 'Penuh',
            'terverifikasi_rt' => false,
            'nama_pemilik' => 'Pemilik Lama',
            'whatsapp_pemilik' => '628000000000',
            'rating' => 4.0,
        ]);
        Kamar::create([
            'kost_id' => $kostLama->id,
            'kode_kamar' => 'A1',
            'harga' => 700000,
            'status' => 'Tersedia',
        ]);

        $pengajuan = $this->buatPengajuan();

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertRedirect();

        $owner = User::where('email', 'pemilikbaru@example.test')->firstOrFail();

        $this->assertSame(1, Kost::where('nama_kost', 'Kos Baru')->count());
        $this->assertSame($owner->id, $kostLama->fresh()->user_id);
        $this->assertSame('pemilik', $owner->role);
        $this->assertSame(4, Kamar::where('kost_id', $kostLama->id)->count());
        $this->assertSame('Disetujui', $pengajuan->fresh()->status);
    }

    public function test_approval_rejects_kost_already_owned_by_another_pemilik(): void
    {
        $admin = User::factory()->admin()->create();
        $pemilikLama = User::factory()->pemilik()->create();
        $kostLama = Kost::create([
            'user_id' => $pemilikLama->id,
            'nama_kost' => 'Kos Baru',
            'tipe' => 'Putra',
            'alamat' => 'Alamat lama',
            'area' => 'RT 07 Trini',
            'jarak_kampus' => 'Dekat UTY',
            'harga_per_bulan' => 700000,
            'status' => 'Tersedia',
            'terverifikasi_rt' => true,
            'nama_pemilik' => 'Pemilik Lama',
            'whatsapp_pemilik' => '628000000000',
            'rating' => 4.0,
        ]);
        $pengajuan = $this->buatPengajuan();

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertSessionHas('error');

        $this->assertSame($pemilikLama->id, $kostLama->fresh()->user_id);
        $this->assertSame('Menunggu', $pengajuan->fresh()->status);
        $this->assertDatabaseMissing('user', ['email' => 'pemilikbaru@example.test']);
    }

    public function test_admin_dashboard_requires_admin_login(): void
    {
        $this->buatPengajuan();

        // Tamu diarahkan ke halaman masuk, bukan melihat data pengajuan.
        $this->get('/admin')
            ->assertRedirect(route('login'));

        // Pengguna dan pemilik kost tidak boleh membuka dashboard admin.
        $pengguna = User::factory()->create();
        $this->actingAs($pengguna)->get('/admin')->assertForbidden();

        $pemilik = User::factory()->pemilik()->create();
        $this->actingAs($pemilik)->get('/admin')->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('pemilikbaru@example.test')
            ->assertDontSee('Mode pratinjau');
    }

    public function test_admin_menolak_pengajuan_dan_status_tidak_bisa_diproses_ulang(): void
    {
        $admin = User::factory()->admin()->create();
        $pengajuan = $this->buatPengajuan();

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/tolak')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Ditolak', $pengajuan->fresh()->status);

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/tolak')
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pengajuan->id.'/setujui')
            ->assertSessionHas('error');

        $this->assertSame('Ditolak', $pengajuan->fresh()->status);
        $this->assertDatabaseMissing('kost', ['nama_kost' => 'Kos Baru']);
    }

    public function test_pengajuan_kedua_dengan_nama_kost_sama_tidak_membuat_kost_ganda(): void
    {
        $admin = User::factory()->admin()->create();
        $pertama = $this->buatPengajuan();
        $kedua = $this->buatPengajuan();
        $kedua->update(['email' => 'pemilikkedua@example.test']);

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$pertama->id.'/setujui')
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post('/admin/pengajuan/'.$kedua->id.'/setujui')
            ->assertSessionHas('error');

        $this->assertSame(1, Kost::where('nama_kost', 'Kos Baru')->count());
        $this->assertSame('Menunggu', $kedua->fresh()->status);
        $this->assertDatabaseMissing('user', ['email' => 'pemilikkedua@example.test']);
    }
}
