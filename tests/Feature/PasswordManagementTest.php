<?php

namespace Tests\Feature;

use App\Models\Tawi;
use App\Models\User;
use App\Notifications\KmtResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_user_sets_password_after_signup_and_can_login_with_email_and_password(): void
    {
        config([
            'kmt.google.client_id' => 'test-client-id',
            'kmt.google.client_secret' => 'test-client-secret',
        ]);

        $tawi = Tawi::factory()->create();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-pw-1',
                'email' => 'neema@gmail.com',
                'email_verified' => true,
                'name' => 'Neema Paul',
            ], 200),
        ]);

        $this->get(route('auth.google.redirect'));
        $state = session('google_oauth_state');

        $this->get(route('auth.google.callback', ['code' => 'code-1', 'state' => $state]))
            ->assertRedirect(route('auth.google.complete'));

        $this->post(route('auth.google.complete.submit'), [
            'name' => 'Neema Paul',
            'role' => 'tawi_admin',
            'diocese_id' => $tawi->jimbo->diocese_id,
            'jimbo_id' => $tawi->jimbo_id,
            'tawi_id' => $tawi->id,
        ])->assertRedirect(route('password.setup'));

        $this->get(route('password.setup'))->assertOk();

        $this->post(route('password.setup.store'), [
            'password' => 'NeemaPass123',
            'password_confirmation' => 'NeemaPass123',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'neema@gmail.com')->firstOrFail();
        $this->assertTrue($user->has_custom_password);
        $this->assertTrue(Hash::check('NeemaPass123', $user->password));

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'neema@gmail.com',
            'password' => 'NeemaPass123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_existing_google_user_without_custom_password_is_sent_to_setup_page(): void
    {
        config([
            'kmt.google.client_id' => 'test-client-id',
            'kmt.google.client_secret' => 'test-client-secret',
        ]);

        $tawi = Tawi::factory()->create();
        $user = User::factory()->tawiAdmin($tawi)->create([
            'email' => 'skipper@gmail.com',
            'google_id' => 'google-sub-skip',
            'has_custom_password' => false,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-skip',
                'email' => 'skipper@gmail.com',
                'email_verified' => true,
                'name' => $user->name,
            ], 200),
        ]);

        $this->get(route('auth.google.redirect'));
        $state = session('google_oauth_state');

        $this->get(route('auth.google.callback', ['code' => 'code-skip', 'state' => $state]))
            ->assertRedirect(route('password.setup'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_logged_in_user_can_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->superAdmin()->create([
            'password' => 'OldPass123',
            'has_custom_password' => true,
        ]);

        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('current_password');

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'OldPass123',
                'password' => 'NewPass456',
                'password_confirmation' => 'NewPass456',
            ])->assertRedirect(route('password.edit'));

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('NewPass456', $fresh->password));
        $this->assertTrue($fresh->has_custom_password);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.password_changed',
            'user_id' => $user->id,
        ]);
    }

    public function test_logged_in_user_cannot_change_password_with_wrong_current_password(): void
    {
        $user = User::factory()->superAdmin()->create([
            'password' => 'OldPass123',
            'has_custom_password' => true,
        ]);

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'WrongPass999',
                'password' => 'NewPass456',
                'password_confirmation' => 'NewPass456',
            ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('OldPass123', $user->fresh()->password));
    }

    public function test_google_user_who_skipped_setup_can_set_password_on_change_page_without_current_password(): void
    {
        $tawi = Tawi::factory()->create();
        $user = User::factory()->tawiAdmin($tawi)->create([
            'has_custom_password' => false,
        ]);

        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertDontSee('name="current_password"', false);

        $this->actingAs($user)
            ->put(route('password.update'), [
                'password' => 'FirstCustom789',
                'password_confirmation' => 'FirstCustom789',
            ])->assertRedirect(route('password.edit'));

        $fresh = $user->fresh();
        $this->assertTrue($fresh->has_custom_password);
        $this->assertTrue(Hash::check('FirstCustom789', $fresh->password));
    }

    public function test_forgot_password_sends_reset_email_and_resets_password_successfully(): void
    {
        Notification::fake();

        $tawi = Tawi::factory()->create();
        $user = User::factory()->tawiAdmin($tawi)->create([
            'email' => 'pastor@kmt.or.tz',
            'password' => 'InitialPass1',
            'has_custom_password' => false,
        ]);

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), ['email' => 'pastor@kmt.or.tz'])
            ->assertSessionHas('success');

        $capturedToken = null;
        Notification::assertSentTo(
            $user,
            KmtResetPasswordNotification::class,
            function (KmtResetPasswordNotification $notification) use (&$capturedToken) {
                $capturedToken = $notification->token;

                return true;
            }
        );

        $this->assertNotNull($capturedToken);

        $this->get(route('password.reset', ['token' => $capturedToken, 'email' => 'pastor@kmt.or.tz']))
            ->assertOk();

        $this->post(route('password.reset.update'), [
            'token' => $capturedToken,
            'email' => 'pastor@kmt.or.tz',
            'password' => 'ResetPass2026',
            'password_confirmation' => 'ResetPass2026',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $fresh = $user->fresh();
        $this->assertTrue($fresh->has_custom_password);
        $this->assertTrue(Hash::check('ResetPass2026', $fresh->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.password_reset',
            'auditable_type' => $user->getMorphClass(),
            'auditable_id' => $user->id,
        ]);

        $this->post('/login', [
            'email' => 'pastor@kmt.or.tz',
            'password' => 'ResetPass2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_reset_token_is_rejected(): void
    {
        $user = User::factory()->superAdmin()->create([
            'email' => 'admin2@kmt.or.tz',
            'password' => 'Original123',
        ]);

        $this->post(route('password.reset.update'), [
            'token' => 'invalid-token-value',
            'email' => 'admin2@kmt.or.tz',
            'password' => 'ResetPass2026',
            'password_confirmation' => 'ResetPass2026',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Original123', $user->fresh()->password));
    }
}
