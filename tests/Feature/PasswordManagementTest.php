<?php

namespace Tests\Feature;

use App\Models\Tawi;
use App\Models\User;
use App\Notifications\KmtResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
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
        ])->assertRedirect(route('login'));

        // An administrator has to clear the request before the account works.
        $applicant = User::query()->where('email', 'neema@gmail.com')->firstOrFail();
        $approver = User::factory()->create([
            'role' => \App\Enums\UserRole::SuperAdmin,
            'approval_status' => \App\Enums\ApprovalStatus::Approved,
        ]);
        $this->actingAs($approver)->post(route('users.approve', $applicant))->assertRedirect();
        auth()->logout();

        // Now the Google sign-in goes through and lands on password setup.
        $this->get(route('auth.google.redirect'));
        $this->get(route('auth.google.callback', ['code' => 'code-2', 'state' => session('google_oauth_state')]))
            ->assertRedirect(route('password.setup'));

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

    public function test_brevo_https_transport_sends_password_reset_email_over_https(): void
    {
        config([
            'mail.default' => 'brevo',
            'mail.mailers.brevo.key' => 'xkeysib-test-key',
            'mail.from.address' => 'andersonninga43@gmail.com',
            'mail.from.name' => 'KMT',
        ]);

        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<msg-1>'], 201),
        ]);

        $tawi = Tawi::factory()->create();
        $user = User::factory()->tawiAdmin($tawi)->create([
            'name' => 'Baraka John',
            'email' => 'baraka@kmt.or.tz',
        ]);

        $this->post(route('password.email'), ['email' => 'baraka@kmt.or.tz'])
            ->assertSessionHas('success');

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-test-key')
                && ($data['sender']['email'] ?? null) === 'andersonninga43@gmail.com'
                && ($data['to'][0]['email'] ?? null) === 'baraka@kmt.or.tz'
                && str_contains((string) ($data['htmlContent'] ?? ''), '/reset-password/');
        });
    }

    public function test_resend_https_transport_sends_password_reset_email_over_https(): void
    {
        config([
            'mail.default' => 'resend',
            'mail.mailers.resend.key' => 're_test_key',
            'mail.from.address' => 'noreply@kmt.or.tz',
            'mail.from.name' => 'KMT',
        ]);

        Http::fake([
            'https://api.resend.com/emails' => Http::response(['id' => 're_123'], 200),
        ]);

        $tawi = Tawi::factory()->create();
        User::factory()->tawiAdmin($tawi)->create([
            'name' => 'Sarah Paul',
            'email' => 'sarah@kmt.or.tz',
        ]);

        $this->post(route('password.email'), ['email' => 'sarah@kmt.or.tz'])
            ->assertSessionHas('success');

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://api.resend.com/emails'
                && $request->hasHeader('Authorization', 'Bearer re_test_key')
                && ($data['to'] ?? null) === ['sarah@kmt.or.tz']
                && str_contains((string) ($data['html'] ?? ''), '/reset-password/');
        });
    }

    public function test_smtp_connection_failure_returns_clear_railway_port_block_hint(): void
    {
        Password::shouldReceive('sendResetLink')
            ->once()
            ->andThrow(new \RuntimeException('Connection could not be established with host "smtp.gmail.com:587": Connection timed out'));

        $response = $this->post(route('password.email'), ['email' => 'andersonninga43@gmail.com']);

        $response->assertSessionHas('error');
        $error = (string) session('error');
        $this->assertStringContainsString('Railway', $error);
        $this->assertStringContainsString('Brevo', $error);
    }
}
