<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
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

    public function test_new_user_verifies_with_google_and_waits_for_admin_approval(): void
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

        // 3. Completing registration records a REQUEST — it does not sign anyone in.
        $this->post(route('auth.google.complete.submit'), [
            'name' => 'Grace Mollel',
            'phone' => '0712345678',
            'role' => 'tawi_admin',
            'diocese_id' => $tawi->jimbo->diocese_id,
            'jimbo_id' => $tawi->jimbo_id,
            'tawi_id' => $tawi->id,
        ])->assertRedirect(route('login'));

        $user = User::query()->where('email', 'grace@gmail.com')->firstOrFail();
        $this->assertSame(ApprovalStatus::Pending, $user->approval_status);
        $this->assertFalse($user->is_active);
        $this->assertFalse($user->canSignIn());
        $this->assertFalse($user->has_custom_password);
        $this->assertSame('google-sub-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(UserRole::TawiAdmin, $user->role);
        $this->assertSame($tawi->id, $user->tawi_id);
        $this->assertGuest();

        // 4. Signing in with Google again still gets refused while pending.
        $redirect = $this->get(route('auth.google.redirect'));
        $redirect->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth');
        $this->get(route('auth.google.callback', ['code' => 'auth-code-2', 'state' => session('google_oauth_state')]))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_approved_self_registration_can_then_sign_in_with_google(): void
    {
        $tawi = Tawi::factory()->create();

        $applicant = User::factory()->create([
            'email' => 'grace@gmail.com',
            'google_id' => 'google-sub-123',
            'role' => UserRole::TawiAdmin,
            'tawi_id' => $tawi->id,
            'is_active' => false,
            'has_custom_password' => false,
            'approval_status' => ApprovalStatus::Pending,
        ]);

        $approver = User::factory()->create([
            'role' => UserRole::SuperAdmin,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        $this->actingAs($approver)
            ->post(route('users.approve', $applicant))
            ->assertRedirect();

        $applicant->refresh();
        $this->assertSame(ApprovalStatus::Approved, $applicant->approval_status);
        $this->assertTrue($applicant->is_active);
        $this->assertTrue($applicant->canSignIn());
        $this->assertSame($approver->id, $applicant->approval_decided_by);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token'], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-123',
                'email' => 'grace@gmail.com',
                'email_verified' => true,
                'name' => 'Grace Mollel',
            ], 200),
        ]);

        auth()->logout();
        $this->get(route('auth.google.redirect'));
        $this->get(route('auth.google.callback', ['code' => 'code-3', 'state' => session('google_oauth_state')]))
            ->assertRedirect(route('password.setup'));
        $this->assertAuthenticatedAs($applicant);
    }

    public function test_rejected_applicant_is_told_and_stays_locked_out(): void
    {
        $tawi = Tawi::factory()->create();

        $applicant = User::factory()->create([
            'role' => UserRole::TawiAdmin,
            'tawi_id' => $tawi->id,
            'is_active' => false,
            'approval_status' => ApprovalStatus::Pending,
        ]);

        $approver = User::factory()->create([
            'role' => UserRole::SuperAdmin,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        $this->actingAs($approver)
            ->post(route('users.reject', $applicant), ['approval_note' => 'Wasiliana na Jimbo kwanza.'])
            ->assertRedirect();

        $applicant->refresh();
        $this->assertSame(ApprovalStatus::Rejected, $applicant->approval_status);
        $this->assertFalse($applicant->canSignIn());
        $this->assertSame('Wasiliana na Jimbo kwanza.', $applicant->approval_note);
    }

    public function test_pending_queue_shows_only_requests_the_admin_may_decide(): void
    {
        $mine = Tawi::factory()->create();
        $other = Tawi::factory()->create();

        $applicant = User::factory()->create([
            'name' => 'Neema Ombeni',
            'role' => UserRole::TawiAdmin,
            'tawi_id' => $mine->id,
            'is_active' => false,
            'approval_status' => ApprovalStatus::Pending,
        ]);

        $elsewhere = User::factory()->create([
            'name' => 'Mgeni Asiyehusika',
            'role' => UserRole::TawiAdmin,
            'tawi_id' => $other->id,
            'is_active' => false,
            'approval_status' => ApprovalStatus::Pending,
        ]);

        $jimboAdmin = User::factory()->create([
            'role' => UserRole::JimboAdmin,
            'jimbo_id' => $mine->jimbo_id,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        $this->actingAs($jimboAdmin)
            ->get(route('users.pending'))
            ->assertOk()
            ->assertSee('Neema Ombeni')
            ->assertDontSee('Mgeni Asiyehusika');
    }

    public function test_leader_of_the_same_unit_may_approve_a_newcomer(): void
    {
        $jimbo = Jimbo::factory()->create();

        $applicant = User::factory()->create([
            'role' => UserRole::JimboAdmin,
            'jimbo_id' => $jimbo->id,
            'is_active' => false,
            'approval_status' => ApprovalStatus::Pending,
        ]);

        // The Mchungaji Kiongozi already serving THIS Jimbo vouches for them,
        // even though they may not hand out the Jimbo role themselves.
        $peer = User::factory()->create([
            'role' => UserRole::JimboAdmin,
            'jimbo_id' => $jimbo->id,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        $this->assertFalse($peer->canManageUser($applicant));
        $this->assertTrue($peer->canApprove($applicant));

        $this->actingAs($peer)->post(route('users.approve', $applicant))->assertRedirect();
        $this->assertTrue($applicant->fresh()->canSignIn());
    }

    public function test_tawi_leader_may_approve_their_own_tawi_only(): void
    {
        $tawi = Tawi::factory()->create();

        $mine = User::factory()->create([
            'role' => UserRole::TawiAdmin,
            'tawi_id' => $tawi->id,
            'is_active' => false,
            'approval_status' => ApprovalStatus::Pending,
        ]);

        $leader = User::factory()->create([
            'role' => UserRole::TawiAdmin,
            'tawi_id' => $tawi->id,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        $this->actingAs($leader)->get(route('users.pending'))->assertOk();
        $this->actingAs($leader)->post(route('users.approve', $mine))->assertRedirect();
        $this->assertTrue($mine->fresh()->canSignIn());
    }

    public function test_askofu_approves_every_level_inside_their_dayosisi(): void
    {
        $diocese = Diocese::factory()->create();
        $jimbo = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $tawi = Tawi::factory()->create(['jimbo_id' => $jimbo->id]);

        $askofu = User::factory()->create([
            'role' => UserRole::DioceseAdmin,
            'diocese_id' => $diocese->id,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        $peerDiocese = User::factory()->create([
            'role' => UserRole::DioceseAdmin, 'diocese_id' => $diocese->id,
            'is_active' => false, 'approval_status' => ApprovalStatus::Pending,
        ]);
        $jimboApplicant = User::factory()->create([
            'role' => UserRole::JimboAdmin, 'jimbo_id' => $jimbo->id,
            'is_active' => false, 'approval_status' => ApprovalStatus::Pending,
        ]);
        $tawiApplicant = User::factory()->create([
            'role' => UserRole::TawiAdmin, 'tawi_id' => $tawi->id,
            'is_active' => false, 'approval_status' => ApprovalStatus::Pending,
        ]);

        foreach ([$peerDiocese, $jimboApplicant, $tawiApplicant] as $applicant) {
            $this->assertTrue($askofu->canApprove($applicant), 'Askofu should decide '.$applicant->role->value);
        }

        $this->assertSame(3, User::query()->approvableBy($askofu)->awaitingApproval()->count());
    }

    public function test_a_jimbo_leader_cannot_approve_a_dayosisi_account(): void
    {
        $diocese = Diocese::factory()->create();
        $jimbo = Jimbo::factory()->create(['diocese_id' => $diocese->id]);

        $applicant = User::factory()->create([
            'role' => UserRole::DioceseAdmin, 'diocese_id' => $diocese->id,
            'is_active' => false, 'approval_status' => ApprovalStatus::Pending,
        ]);

        $jimboLeader = User::factory()->create([
            'role' => UserRole::JimboAdmin, 'jimbo_id' => $jimbo->id,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        $this->assertFalse($jimboLeader->canApprove($applicant));
        $this->actingAs($jimboLeader)->post(route('users.approve', $applicant))->assertForbidden();
    }

    public function test_kmt_baraza_kuu_approves_every_level(): void
    {
        $tawi = Tawi::factory()->create();
        $national = User::factory()->create([
            'role' => UserRole::NationalAdmin,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        foreach ([UserRole::DioceseAdmin, UserRole::JimboAdmin, UserRole::TawiAdmin] as $role) {
            $applicant = User::factory()->create([
                'role' => $role,
                'diocese_id' => $role === UserRole::DioceseAdmin ? $tawi->jimbo->diocese_id : null,
                'jimbo_id' => $role === UserRole::JimboAdmin ? $tawi->jimbo_id : null,
                'tawi_id' => $role === UserRole::TawiAdmin ? $tawi->id : null,
                'is_active' => false,
                'approval_status' => ApprovalStatus::Pending,
            ]);

            $this->assertTrue($national->canApprove($applicant), $role->value);
        }
    }

    public function test_admin_outside_the_unit_cannot_approve(): void
    {
        $applicant = User::factory()->create([
            'role' => UserRole::TawiAdmin,
            'tawi_id' => Tawi::factory()->create()->id,
            'is_active' => false,
            'approval_status' => ApprovalStatus::Pending,
        ]);

        // A Tawi admin of an unrelated Tawi has no authority here.
        $outsider = User::factory()->create([
            'role' => UserRole::TawiAdmin,
            'tawi_id' => Tawi::factory()->create()->id,
            'approval_status' => ApprovalStatus::Approved,
        ]);

        $this->actingAs($outsider)
            ->post(route('users.approve', $applicant))
            ->assertForbidden();

        $this->assertSame(ApprovalStatus::Pending, $applicant->fresh()->approval_status);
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
