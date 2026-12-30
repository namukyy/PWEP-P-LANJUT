<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_query_is_whitelisted(): void
    {
        $this->get('/?as=hacker')->assertOk();

        $this->assertSame('tamu', session('active_role', 'tamu'));

        $this->get('/?as=admin')->assertOk();
        $this->assertSame('admin', session('active_role'));
    }

    public function test_role_switch_to_dashboard_requires_login(): void
    {
        $this->get('/role/admin')->assertRedirect(route('login'));
        $this->get('/role/pemilik')->assertRedirect(route('login'));
    }

    public function test_unknown_role_returns_not_found(): void
    {
        $this->get('/role/unknown')->assertNotFound();
    }

    public function test_user_can_submit_kendala(): void
    {
        $this->post('/kendala', [
            'nama_pelapor' => 'Dina',
            'laporan' => 'Harga di web berbeda dengan lokasi.',
        ])->assertRedirect();

        $this->assertDatabaseHas('kendala_pengguna', [
            'nama_pelapor' => 'Dina',
            'status' => 'Baru',
        ]);
    }

    public function test_kendala_requires_fields(): void
    {
        $this->from('/')->post('/kendala', [])->assertSessionHasErrors(['nama_pelapor', 'laporan']);
    }
}
