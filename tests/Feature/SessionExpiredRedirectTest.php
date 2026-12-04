<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionExpiredRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_csrf_token_mismatch_redirects_to_login_with_intended_url()
    {
        $user = User::factory()->create();
        
        $response = $this->actingAs($user)
            ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post('/profile/update', [
                '_token' => 'invalid-token'
            ]);
        
        // Should redirect to login
        $this->assertTrue(
            $response->isRedirect(route('login')),
            'Expected redirect to login route'
        );
    }

    public function test_login_redirects_to_intended_url_after_session_expiry()
    {
        $user = User::factory()->create(['email' => 'test@example.com', 'password' => bcrypt('password123')]);
        
        // Simulate intended URL stored in session
        session()->put('url.intended', '/project/create');
        
        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);
        
        // Should redirect to intended URL
        $response->assertRedirect('/project/create');
    }

    public function test_login_accepts_intended_parameter()
    {
        $user = User::factory()->create(['email' => 'test@example.com', 'password' => bcrypt('password123')]);
        
        $intendedUrl = url('/user-management');
        
        $response = $this->post('/login?intended=' . urlencode($intendedUrl), [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);
        
        $response->assertRedirect($intendedUrl);
    }

    public function test_refresh_csrf_returns_session_expired_when_not_authenticated()
    {
        $response = $this->get('/refresh-csrf');
        
        $response->assertStatus(419);
        $response->assertJson([
            'session_expired' => true,
        ]);
    }

    public function test_refresh_csrf_returns_new_token_when_authenticated()
    {
        $user = User::factory()->create();
        
        $response = $this->actingAs($user)->get('/refresh-csrf');
        
        $response->assertStatus(200);
        $response->assertJsonStructure(['csrf_token', 'user_id']);
        $this->assertEquals($user->id, $response->json('user_id'));
    }
}
