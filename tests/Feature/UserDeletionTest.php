<?php

namespace Tests\Feature;

use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalTransfer;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_delete_user_account_including_user_with_transfers_and_sessions(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $diocese = Diocese::factory()->create();
        $j1 = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $j2 = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $tawi = Tawi::factory()->create(['jimbo_id' => $j1->id]);

        $target = User::factory()->dioceseAdmin($diocese)->create([
            'name' => 'Mtumiaji Wa Kufutwa',
            'email' => 'delete.me@kmt.test',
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

        $this->actingAs($superAdmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee(route('users.destroy', $target));

        $this->actingAs($superAdmin)
            ->get(route('users.edit', $target))
            ->assertOk()
            ->assertSee(route('users.destroy', $target));

        $this->actingAs($superAdmin)
            ->delete(route('users.destroy', $target))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'delete.me@kmt.test']);

        // Transfer history remains preserved with null requested_by
        $this->assertNull($transfer->fresh()->requested_by);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deleted',
        ]);
    }

    public function test_super_admin_cannot_delete_own_account(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->delete(route('users.destroy', $superAdmin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }

    public function test_only_super_admin_can_delete_users(): void
    {
        $diocese = Diocese::factory()->create();
        $jimbo = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $tawi = Tawi::factory()->create(['jimbo_id' => $jimbo->id]);

        $target = User::factory()->tawiAdmin($tawi)->create();

        $nationalAdmin = User::factory()->nationalAdmin()->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($diocese)->create();
        $jimboAdmin = User::factory()->jimboAdmin($jimbo)->create();
        $otherTawiAdmin = User::factory()->tawiAdmin($tawi)->create();

        // National admin sees users list, but never sees the delete route form
        $this->actingAs($nationalAdmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('value="DELETE"', false);

        foreach ([$nationalAdmin, $dioceseAdmin, $jimboAdmin, $otherTawiAdmin] as $actor) {
            $this->actingAs($actor)
                ->delete(route('users.destroy', $target))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }
}
