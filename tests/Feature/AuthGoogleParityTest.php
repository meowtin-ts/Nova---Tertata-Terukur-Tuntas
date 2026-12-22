<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Login web dan API memakai service yang sama. Registrasi publik dan Google
 * OAuth sudah dihapus karena Nova hanya untuk anggota internal.
 */
class AuthGoogleParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_and_web_login_still_use_the_same_service(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'staff',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'Login@Example.TEST',
            'password' => 'rahasia123',
        ])->assertStatus(200)->assertJsonPath('status', true);

        $this->post('/login', [
            'email' => 'LOGIN@example.test',
            'password' => 'rahasia123',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_google_oauth_and_public_registration_routes_are_removed(): void
    {
        $this->get('/auth/google')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
        $this->postJson('/api/v1/auth/google', ['access_token' => 'tok'])->assertNotFound();

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('auth.google', false)
            ->assertDontSee('Masuk dengan Google')
            ->assertDontSee('route(\'register\')', false);

        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Bukan Anggota',
            'email' => 'bukan.anggota@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ])->assertNotFound();

        $this->postJson('/api/v1/register', [
            'name' => 'API Bukan Anggota',
            'email' => 'api.bukan@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'bukan.anggota@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'api.bukan@example.test']);
    }
}
