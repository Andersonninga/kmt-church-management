<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'kmt.google.client_id' => 'test-google-client-id',
            'kmt.google.client_secret' => 'test-google-client-secret',
        ]);
    }

    public function test_new_user_verifies_with_google_picks_unit_and_logs_in(): void
    {
        $tawi = Tawi::factory()->create(['name' => 'Tawi la Arusha']);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token'], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-123',
                'email' => 'grace@gmail.com',
                'email_verified' => true,
                'name' => 'Grace Mollel',
            ], 200),
        ]);

        // 1. Redirect to Google sets state
        $redirect = $this->get(route('auth.google.redirect'));
        $redirect->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth');
        $state = session('google_oauth_state');

        // 2. Callback redirects new user to unit selection
        $this->get(route('auth.google.callback', ['code' => 'auth-code-1', 'state' => $state]))
            ->assertRedirect(route('auth.google.complete'));

        // 3. Complete registration with Tawi -> redirects to first-time password setup
        $this->post(route('auth.google.complete.submit'), [
            'name' => 'Grace Mollel',
            'phone' => '0712345678',
            'role' => 'tawi_admin',
            'diocese_id' => $tawi->jimbo->diocese_id,
            'jimbo_id' => $tawi->jimbo_id,
            'tawi_id' => $tawi->id,
        ])->assertRedirect(route('password.setup'));

        $user = User::query()->where('email', 'grace@gmail.com')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->has_custom_password);
        $this->assertSame('google-sub-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(UserRole::TawiAdmin, $user->role);
        $this->assertSame($tawi->id, $user->tawi_id);
        $this->assertAuthenticatedAs($user);

        // 4. Set custom password -> redirects to dashboard (Tawi dashboard)
        $this->post(route('password.setup.store'), [
            'password' => 'GraceKmt2026',
            'password_confirmation' => 'GraceKmt2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertTrue($user->fresh()->has_custom_password);
        $this->get(route('dashboard'))->assertRedirect(route('tawis.show', $tawi));
    }

    public function test_existing_user_logs_in_directly_via_google(): void
    {
        $tawi = Tawi::factory()->create();
        $user = User::factory()->tawiAdmin($tawi)->create(['email' => 'existing@gmail.com']);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-999',
                'email' => 'existing@gmail.com',
                'email_verified' => true,
                'name' => $user->name,
            ], 200),
        ]);

        $this->get(route('auth.google.redirect'));
        $state = session('google_oauth_state');

        $this->get(route('auth.google.callback', ['code' => 'code-2', 'state' => $state]))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-sub-999', $user->fresh()->google_id);
    }

    public function test_google_registration_cannot_assign_national_or_super_admin(): void
    {
        $this->withSession([
            'google_pending_registration' => [
                'google_id' => 'sub-1',
                'email' => 'x@gmail.com',
                'name' => 'Hacker',
            ],
        ])->post(route('auth.google.complete.submit'), [
            'name' => 'Hacker',
            'role' => 'super_admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'x@gmail.com']);
    }
}
