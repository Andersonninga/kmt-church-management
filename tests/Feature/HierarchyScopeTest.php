<?php

namespace Tests\Feature;

use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Member;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HierarchyScopeTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kitengo Kipya',
            'region' => 'Mara',
            'district' => 'Tarime',
            'registration_date' => '2026-02-01',
        ], $overrides);
    }

    public function test_diocese_admin_registers_jimbo_only_in_own_diocese(): void
    {
        [$own, $other] = Diocese::factory()->count(2)->create();
        $admin = User::factory()->dioceseAdmin($own)->create();

        $this->actingAs($admin)->post(route('dioceses.majimbo.store', $own), $this->payload(['name' => 'Jimbo la Tarime']))
            ->assertRedirect();
        $jimbo = Jimbo::query()->where('name', 'Jimbo la Tarime')->firstOrFail();
        $this->assertSame($own->id, $jimbo->diocese_id);
        $this->assertStringStartsWith('KMT-JMB-', $jimbo->code);

        $this->actingAs($admin)->post(route('dioceses.majimbo.store', $other), $this->payload(['name' => 'Jimbo Haramu']))
            ->assertForbidden();
        $this->assertDatabaseMissing('majimbo', ['name' => 'Jimbo Haramu']);
    }

    public function test_jimbo_admin_registers_tawi_only_in_own_jimbo(): void
    {
        [$own, $other] = Jimbo::factory()->count(2)->create();
        $admin = User::factory()->jimboAdmin($own)->create();

        $this->actingAs($admin)->post(route('majimbo.tawis.store', $own), $this->payload(['name' => 'Tawi la Nyamongo']))
            ->assertRedirect();
        $tawi = Tawi::query()->where('name', 'Tawi la Nyamongo')->firstOrFail();
        $this->assertSame($own->id, $tawi->jimbo_id);
        $this->assertStringStartsWith('KMT-TAW-', $tawi->code);
        // History lineage records Diocese AND Jimbo at the time of registration.
        $this->assertDatabaseHas('organizational_history', [
            'historable_type' => 'tawi', 'historable_id' => $tawi->id, 'event' => 'registered',
            'jimbo_id' => $own->id, 'diocese_id' => $own->diocese_id,
        ]);

        $this->actingAs($admin)->post(route('majimbo.tawis.store', $other), $this->payload(['name' => 'Tawi Haramu']))
            ->assertForbidden();
    }

    public function test_diocese_admin_can_register_tawi_in_any_jimbo_of_their_diocese(): void
    {
        $jimbo = Jimbo::factory()->create();
        $admin = User::factory()->dioceseAdmin($jimbo->diocese)->create();

        $this->actingAs($admin)->post(route('majimbo.tawis.store', $jimbo), $this->payload())->assertRedirect();
        $this->assertSame(1, $jimbo->tawis()->count());
    }

    public function test_units_cannot_be_registered_under_inactive_parents(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        $inactiveDiocese = Diocese::factory()->inactive()->create();
        $inactiveJimbo = Jimbo::factory()->inactive()->create();

        $this->actingAs($admin)->post(route('dioceses.majimbo.store', $inactiveDiocese), $this->payload())->assertForbidden();
        $this->actingAs($admin)->post(route('majimbo.tawis.store', $inactiveJimbo), $this->payload())->assertForbidden();
        $this->assertSame(0, Tawi::query()->count());
    }

    public function test_jimbo_name_must_be_unique_within_its_diocese_only(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        $existing = Jimbo::factory()->create(['name' => 'Jimbo la Kati']);
        $otherDiocese = Diocese::factory()->create();

        $this->actingAs($admin)->post(route('dioceses.majimbo.store', $existing->diocese_id), $this->payload(['name' => 'Jimbo la Kati']))
            ->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('dioceses.majimbo.store', $otherDiocese), $this->payload(['name' => 'Jimbo la Kati']))
            ->assertRedirect();
    }

    public function test_tawi_admin_manages_own_tawi_information_only(): void
    {
        [$own, $other] = Tawi::factory()->count(2)->create();
        $admin = User::factory()->tawiAdmin($own)->create();

        $this->actingAs($admin)->get(route('tawis.show', $own))->assertOk();
        $this->actingAs($admin)->put(route('tawis.update', $own), $this->payload(['name' => 'Jina Jipya la Tawi']))
            ->assertRedirect(route('tawis.show', $own));
        $this->assertSame('Jina Jipya la Tawi', $own->fresh()->name);

        // Cannot change status, registration number, or touch another Tawi.
        $this->actingAs($admin)->patch(route('tawis.status', $own), ['reason' => 'Jaribio'])->assertForbidden();
        $this->actingAs($admin)->put(route('tawis.update', $own), $this->payload(['code' => 'HACK-1']))->assertSessionHasErrors('code');
        $this->actingAs($admin)->get(route('tawis.show', $other))->assertForbidden();
        $this->actingAs($admin)->put(route('tawis.update', $other), $this->payload())->assertForbidden();
    }

    public function test_jimbo_parent_cannot_be_changed_through_update(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        $jimbo = Jimbo::factory()->create();
        $otherDiocese = Diocese::factory()->create();

        $this->actingAs($admin)->put(route('majimbo.update', $jimbo), $this->payload(['diocese_id' => $otherDiocese->id]));

        $this->assertNotSame($otherDiocese->id, $jimbo->fresh()->diocese_id);
    }

    public function test_hierarchy_options_are_scoped_to_the_user(): void
    {
        $diocese = Diocese::factory()->create();
        [$j1, $j2] = Jimbo::factory()->count(2)->create(['diocese_id' => $diocese->id]);
        Jimbo::factory()->inactive()->create(['diocese_id' => $diocese->id]);
        $jimboAdmin = User::factory()->jimboAdmin($j1)->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($diocese)->create();

        $this->actingAs($jimboAdmin)->getJson(route('org.options.majimbo', $diocese))
            ->assertOk()->assertJsonCount(1)->assertJsonFragment(['id' => $j1->id]);

        // Diocese admin sees both ACTIVE majimbo, not the inactive one.
        $this->actingAs($dioceseAdmin)->getJson(route('org.options.majimbo', $diocese))
            ->assertOk()->assertJsonCount(2);
    }

    public function test_member_cannot_be_registered_outside_users_scope(): void
    {
        [$own, $other] = Tawi::factory()->count(2)->create();
        $admin = User::factory()->tawiAdmin($own)->create();
        $member = ['first_name' => 'Asha', 'last_name' => 'Juma', 'gender' => 'female'];

        $this->actingAs($admin)->post(route('members.store'), $member + ['tawi_id' => $other->id])->assertSessionHasErrors('tawi_id');
        $this->actingAs($admin)->post(route('members.store'), $member + ['tawi_id' => $own->id])->assertRedirect();

        $this->assertSame(1, Member::query()->count());
        $this->assertSame($own->id, Member::query()->first()->tawi_id);
    }

    public function test_user_assignment_is_limited_to_the_managers_scope(): void
    {
        [$own, $other] = Diocese::factory()->count(2)->create();
        $ownJimbo = Jimbo::factory()->create(['diocese_id' => $own->id]);
        $otherJimbo = Jimbo::factory()->create(['diocese_id' => $other->id]);
        $manager = User::factory()->dioceseAdmin($own)->create();
        $base = ['name' => 'Msimamizi Mpya', 'password' => 'Password123', 'password_confirmation' => 'Password123', 'is_active' => 1];

        $this->actingAs($manager)->post(route('users.store'), $base + ['email' => 'a@kmt.test', 'role' => 'jimbo_admin', 'jimbo_id' => $otherJimbo->id])
            ->assertSessionHasErrors('org_unit');
        $this->actingAs($manager)->post(route('users.store'), $base + ['email' => 'b@kmt.test', 'role' => 'national_admin'])
            ->assertSessionHasErrors('role');
        $this->actingAs($manager)->post(route('users.store'), $base + ['email' => 'c@kmt.test', 'role' => 'jimbo_admin', 'jimbo_id' => $ownJimbo->id])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['email' => 'c@kmt.test', 'role' => 'jimbo_admin', 'jimbo_id' => $ownJimbo->id, 'diocese_id' => null]);
        $this->assertDatabaseMissing('users', ['email' => 'a@kmt.test']);
    }
}
