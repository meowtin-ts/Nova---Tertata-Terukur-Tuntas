<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

/**
 * Google OAuth harus menghasilkan data user yang sama lewat web maupun API,
 * karena keduanya kini memakai AuthService.
 */
class AuthGoogleParityTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogleUser(string $id = 'g-uid-1', string $email = 'oauth@example.test', string $name = 'OAuth User'): SocialiteUser
    {
        return (new SocialiteUser)->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'nickname' => 'oauth',
        ]);
    }

    public function test_web_callback_creates_user_with_pic_user_google_id_and_verified_email(): void
    {
        $socialiteUser = $this->fakeGoogleUser();

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($socialiteUser);

        $this->get(route('auth.google.callback'))->assertRedirect('/');

        $user = User::where('email', 'oauth@example.test')->firstOrFail();
        $this->assertSame('staff', $user->role);
        $this->assertSame('g-uid-1', $user->google_id);
        $this->assertSame('OAUTHU', $user->pic_user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_api_google_token_creates_same_fields_as_web(): void
    {
        $socialiteUser = $this->fakeGoogleUser('g-uid-api', 'api.oauth@example.test', 'Api User');

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('userFromToken')->andReturn($socialiteUser);

        $response = $this->postJson('/api/v1/auth/google', ['access_token' => 'fake-token']);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user' => ['id', 'name', 'email', 'role']]]);

        $user = User::where('email', 'api.oauth@example.test')->firstOrFail();
        $this->assertSame('staff', $user->role);
        $this->assertSame('g-uid-api', $user->google_id);
        $this->assertSame('APIUSE', $user->pic_user);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_web_and_api_produce_identical_user_records(): void
    {
        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($this->fakeGoogleUser('g-web', 'web@example.test', 'Sama Saja'));
        Socialite::shouldReceive('userFromToken')->andReturn($this->fakeGoogleUser('g-api', 'web@example.test', 'Sama Saja'));

        $this->get(route('auth.google.callback'))->assertRedirect('/');
        $this->postJson('/api/v1/auth/google', ['access_token' => 'tok'])->assertStatus(200);

        // Email sama -> harus satu user saja, bukan dua.
        $this->assertSame(1, User::where('email', 'web@example.test')->count());

        $webUser = User::where('email', 'web@example.test')->firstOrFail();
        $this->assertSame('SAMASA', $webUser->pic_user);
        // Email sudah match user web, jadi google_id tidak ditimpa.
        $this->assertSame('g-web', $webUser->google_id);
    }

    public function test_returning_google_user_is_not_duplicated(): void
    {
        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($this->fakeGoogleUser('g-uid-1', 'oauth@example.test'));

        $this->get(route('auth.google.callback'))->assertRedirect('/');
        $this->get(route('auth.google.callback'))->assertRedirect('/');

        $this->assertSame(1, User::where('email', 'oauth@example.test')->count());
    }

    public function test_google_user_without_email_is_rejected(): void
    {
        $socialiteUser = $this->fakeGoogleUser('g-uid-2', '', 'Tanpa Email');

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('userFromToken')->andReturn($socialiteUser);

        $this->postJson('/api/v1/auth/google', ['access_token' => 'tok'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        $this->assertSame(0, User::count());
    }

    public function test_web_google_failure_still_redirects_with_error(): void
    {
        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andThrow(new \Exception('oauth boom'));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_api_login_and_web_login_still_use_the_same_service(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.test',
            'password' => \Illuminate\Support\Facades\Hash::make('rahasia123'),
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

    public function test_register_still_works_for_web_and_api(): void
    {
        $this->post('/register', [
            'name' => 'Web User',
            'email' => 'webuser@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ])->assertRedirect(route('login'));

        $this->postJson('/api/v1/register', [
            'name' => 'Api User',
            'email' => 'apiuser@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ])->assertStatus(201)->assertJsonPath('status', true);

        $this->assertDatabaseHas('users', ['email' => 'webuser@example.test', 'role' => 'staff']);
        $this->assertDatabaseHas('users', ['email' => 'apiuser@example.test', 'role' => 'staff']);
    }

    public function test_resolve_google_user_generates_pic_user_when_name_is_empty(): void
    {
        $socialiteUser = (new SocialiteUser)->map([
            'id' => 'g-uid-3',
            'name' => '',
            'email' => 'noname@example.test',
            'nickname' => '',
        ]);

        $user = app(AuthService::class)->loginWithGoogleUser($socialiteUser);

        $this->assertNotNull($user);
        // Tanpa nama, nama diambil dari bagian lokal email (perilaku web yang lama).
        $this->assertSame('noname', $user->name);
        $this->assertSame('NONAME', $user->pic_user);
    }
}
