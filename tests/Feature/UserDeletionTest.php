<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalTransfer;
use App\Models\Tawi;
use App\Models\User;
use App\Notifications\KmtResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_level_user_can_delete_peer_and_preserve_transfers(): void
    {
        $diocese = Diocese::factory()->create();
        $j1 = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $j2 = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $tawi = Tawi::factory()->create(['jimbo_id' => $j1->id]);

        $peerActor = User::factory()->dioceseAdmin($diocese)->create();
        $target = User::factory()->dioceseAdmin($diocese)->create([
            'name' => 'Mtumiaji Wa Dayosisi',
            'email' => 'peer.diocese@kmt.test',
        ]);

        // Create a transfer requested by $target to verify nullOnDelete works
        $this->actingAs($target)->post(route('transfers.store'), [
            'type' => 'tawi',
            'unit_id' => $tawi->id,
            'target_id' => $j2->id,
            'reason' => 'Mabadiliko ya mpaka wa jimbo.',
        ])->assertRedirect();

        $transfer = OrganizationalTransfer::query()->firstOrFail();
        $this->assertSame($target->id, $transfer->requested_by);

        DB::table('sessions')->insert([
            'id' => 'sess-delete-test',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test',
            'last_activity' => time(),
        ]);
        DB::table('password_reset_tokens')->insert([
            'email' => $target->email,
            'token' => 'tok-delete-test',
            'created_at' => now(),
        ]);

        $this->actingAs($peerActor)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('value="DELETE"', false);

        $this->actingAs($peerActor)
            ->delete(route('users.destroy', $target))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'peer.diocese@kmt.test']);
        $this->assertNull($transfer->fresh()->requested_by);

        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deleted']);
    }

    public function test_baraza_kuu_can_delete_baraza_peer_but_cannot_delete_diocese_or_lower_user(): void
    {
        $baraza = User::factory()->nationalAdmin()->create();
        $barazaPeer = User::factory()->nationalAdmin()->create();

        $diocese = Diocese::factory()->create();
        $dioceseUser = User::factory()->dioceseAdmin($diocese)->create();
        $jimbo = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $jimboUser = User::factory()->jimboAdmin($jimbo)->create();

        // Baraza CANNOT delete diocese user or jimbo user
        $this->actingAs($baraza)->delete(route('users.destroy', $dioceseUser))->assertForbidden();
        $this->actingAs($baraza)->delete(route('users.destroy', $jimboUser))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $dioceseUser->id]);
        $this->assertDatabaseHas('users', ['id' => $jimboUser->id]);

        // Diocese admin CANNOT delete jimbo user either
        $this->actingAs($dioceseUser)->delete(route('users.destroy', $jimboUser))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $jimboUser->id]);

        // Baraza CAN delete a Baraza peer
        $this->actingAs($baraza)
            ->delete(route('users.destroy', $barazaPeer))
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $barazaPeer->id]);

        // SuperAdmin CANNOT delete own account or a diocese user (different level)
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin)->delete(route('users.destroy', $superAdmin))->assertForbidden();
        $this->actingAs($superAdmin)->delete(route('users.destroy', $dioceseUser))->assertForbidden();
    }

    public function test_higher_admin_can_deactivate_lower_user_with_recorded_reason_and_reactivate(): void
    {
        $baraza = User::factory()->nationalAdmin()->create();
        $diocese = Diocese::factory()->create();
        $dioceseUser = User::factory()->dioceseAdmin($diocese)->create([
            'is_active' => true,
        ]);

        // Reason is required when deactivating
        $this->actingAs($baraza)
            ->patch(route('users.status', $dioceseUser), ['deactivation_reason' => ''])
            ->assertSessionHasErrors('deactivation_reason');
        $this->assertTrue($dioceseUser->fresh()->is_active);

        // Deactivate with reason records reason, actor, timestamp, and audit log
        $this->actingAs($baraza)
            ->patch(route('users.status', $dioceseUser), [
                'deactivation_reason' => 'Amemaliza muda wake wa kuhudumu Dayosisi.',
            ])->assertRedirect();

        $fresh = $dioceseUser->fresh();
        $this->assertFalse($fresh->is_active);
        $this->assertSame('Amemaliza muda wake wa kuhudumu Dayosisi.', $fresh->deactivation_reason);
        $this->assertSame($baraza->id, $fresh->status_changed_by);
        $this->assertNotNull($fresh->status_changed_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deactivated',
            'auditable_id' => $dioceseUser->id,
        ]);

        // Reason shows on /users
        $this->actingAs($baraza)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Amemaliza muda wake wa kuhudumu Dayosisi.');

        // Reactivate clears reason
        $this->actingAs($baraza)
            ->patch(route('users.status', $dioceseUser))
            ->assertRedirect();

        $reactivated = $dioceseUser->fresh();
        $this->assertTrue($reactivated->is_active);
        $this->assertNull($reactivated->deactivation_reason);
    }

    public function test_admin_cannot_set_password_directly_on_edit_and_sends_reset_link_via_email(): void
    {
        Notification::fake();

        $baraza = User::factory()->nationalAdmin()->create();
        $diocese = Diocese::factory()->create();
        $target = User::factory()->dioceseAdmin($diocese)->create([
            'email' => 'askofu@kmt.or.tz',
            'password' => 'OriginalPass123',
        ]);

        // Trying to pass password to users.update leaves the password untouched
        $this->actingAs($baraza)->put(route('users.update', $target), [
            'name' => $target->name,
            'title' => 'Askofu',
            'email' => $target->email,
            'role' => UserRole::DioceseAdmin->value,
            'diocese_id' => $diocese->id,
            'is_active' => 1,
            'password' => 'HackPass999',
            'password_confirmation' => 'HackPass999',
        ])->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('OriginalPass123', $target->fresh()->password));
        $this->assertFalse(Hash::check('HackPass999', $target->fresh()->password));

        // Admin sends password reset link to target's email
        $this->actingAs($baraza)
            ->post(route('users.send-password-reset', $target))
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertSentTo($target, KmtResetPasswordNotification::class);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password_reset_sent',
            'auditable_id' => $target->id,
        ]);
    }
}
