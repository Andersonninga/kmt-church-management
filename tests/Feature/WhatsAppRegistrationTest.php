<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Tawi;
use App\Models\User;
use App\Models\WhatsappOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_self_register_receive_meta_whatsapp_otp_verify_and_login_to_own_unit(): void
    {
        config([
            'kmt.whatsapp.token' => 'test-meta-token',
            'kmt.whatsapp.phone_number_id' => '1234567890',
            'kmt.whatsapp.api_version' => 'v21.0',
        ]);

        $sentBody = null;
        Http::fake([
            'https://graph.facebook.com/*' => function ($request) use (&$sentBody) {
                $sentBody = $request->data();

                return Http::response(['messages' => [['id' => 'wamid.test']]], 200);
            },
        ]);

        $tawi = Tawi::factory()->create(['name' => 'Tawi la Arusha']);

        // 1. Register on /register
        $this->post(route('register'), [
            'name' => 'Grace Mollel',
            'email' => 'grace@kmt.test',
            'phone' => '0712345678',
            'role' => 'tawi_admin',
            'diocese_id' => $tawi->jimbo->diocese_id,
            'jimbo_id' => $tawi->jimbo_id,
            'tawi_id' => $tawi->id,
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertRedirect(route('verify.whatsapp.show'));

        // User exists but is INACTIVE until WhatsApp OTP is verified
        $user = User::query()->where('email', 'grace@kmt.test')->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertSame('255712345678', $user->phone);
        $this->assertSame(UserRole::TawiAdmin, $user->role);
        $this->assertSame($tawi->id, $user->tawi_id);

        // Meta WhatsApp Cloud API was called with normalized phone and 6-digit OTP
        $this->assertNotNull($sentBody);
        $this->assertSame('whatsapp', $sentBody['messaging_product']);
        $this->assertSame('255712345678', $sentBody['to']);
        $this->assertMatchesRegularExpression('/\b(\d{6})\b/', $sentBody['text']['body']);
        preg_match('/\b(\d{6})\b/', $sentBody['text']['body'], $m);
        $code = $m[1];

        // Wrong code fails
        $this->post(route('verify.whatsapp.submit'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->is_active);

        // Correct code activates user, logs in, and redirects to their Tawi dashboard
        $this->post(route('verify.whatsapp.submit'), ['code' => $code])
            ->assertRedirect(route('dashboard'));

        $this->assertTrue($user->fresh()->is_active);
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertRedirect(route('tawis.show', $tawi));
        $this->assertNotNull(WhatsappOtp::query()->first()->verified_at);
    }

    public function test_public_cannot_self_register_as_super_or_national_admin(): void
    {
        $this->post(route('register'), [
            'name' => 'Hacker',
            'email' => 'hacker@kmt.test',
            'phone' => '0712345678',
            'role' => 'super_admin',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'hacker@kmt.test']);
    }
}
