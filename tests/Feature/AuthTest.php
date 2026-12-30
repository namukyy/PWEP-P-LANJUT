<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('Kost di RT 07');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Masuk');
    }

    public function test_pemilik_can_login_and_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->pemilik()->create(['password' => 'password123']);

        $this->post('/masuk', [
            'email' => $user->email,
            'password' => 'password123',
            'role' => 'pemilik',
        ])->assertRedirect(route('pemilik.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_wrong_role(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->from('/masuk')->post('/masuk', [
            'email' => $user->email,
            'password' => 'password123',
            'role' => 'admin',
        ])->assertRedirect('/masuk')
            ->assertSessionHasErrors('role');

        $this->assertGuest();
    }

    public function test_login_rejects_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->from('/masuk')->post('/masuk', [
            'email' => $user->email,
            'password' => 'salah-sekali',
            'role' => 'pengguna',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_only_works_via_post(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/keluar')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->get('/keluar')->assertStatus(405);
    }
}
