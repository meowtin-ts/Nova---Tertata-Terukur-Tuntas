<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfilePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_detail_redirects_to_readonly_profile_page(): void
    {
        $admin = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($admin)
            ->get(route('user-management.show', $staff->id))
            ->assertRedirect(route('profile.show', $staff->id));

        $res = $this->actingAs($admin)->get(route('profile.show', $staff->id));
        $res->assertStatus(200);
        $res->assertSee('Kembali ke User Management');
        $res->assertSee($staff->name);
        $res->assertDontSee('kt_modal_show_user');
        $res->assertDontSee('profile-logout-form');
    }

    public function test_sidebar_keeps_user_management_active_on_another_users_profile(): void
    {
        $admin = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create(['role' => 'staff']);

        $html = $this->actingAs($admin)->get(route('profile.show', $staff->id))->getContent();

        // Viewing someone else's profile belongs to User Management, not the
        // personal "Pengaturan & Profil" entry.
        $this->assertMatchesRegularExpression(
            '#href="' . preg_quote(route('user-management'), '#') . '"\s+class="nova-nav-link is-active"#',
            $html
        );
        $this->assertMatchesRegularExpression(
            '#href="' . preg_quote(route('profile.index'), '#') . '"\s+class="nova-nav-link\s*"#',
            $html
        );

        // Exactly one active nav entry, and only that one carries aria-current.
        $this->assertSame(1, preg_match_all('/class="nova-nav-link[^"]*\bis-active\b/', $html));
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));

        // The shell <main> is replaced on every Turbo visit (the sidebar is
        // permanent), so it must carry the same server-decided active URL for
        // the client-side sync to keep User Management highlighted.
        $this->assertMatchesRegularExpression(
            '#<main[^>]*data-nova-active-url="' . preg_quote(route('user-management'), '#') . '"#',
            $html
        );
    }

    public function test_sidebar_marks_profile_menu_active_on_own_profile(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $html = $this->actingAs($staff)->get(route('profile.index'))->getContent();
        $this->assertMatchesRegularExpression(
            '#href="' . preg_quote(route('profile.index'), '#') . '"\s+class="nova-nav-link is-active"#',
            $html
        );

        // Same when the profile is opened with an explicit own id.
        $own = $this->actingAs($staff)->get(route('profile.show', $staff->id))->getContent();
        $this->assertMatchesRegularExpression(
            '#href="' . preg_quote(route('profile.index'), '#') . '"\s+class="nova-nav-link is-active"#',
            $own
        );
    }
    public function test_staff_cannot_view_others_profile_but_can_view_own(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->get(route('profile.show', $manager->id))->assertStatus(403);
        $this->actingAs($staff)->get(route('profile.show', $staff->id))->assertStatus(200);
        $this->actingAs($staff)->get(route('profile.index'))->assertStatus(200);
    }
}
