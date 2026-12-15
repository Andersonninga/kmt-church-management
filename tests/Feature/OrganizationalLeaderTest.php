<?php

namespace Tests\Feature;

use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalLeader;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationalLeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_national_admin_can_add_view_and_manage_kmt_baraza_kuu_leaders(): void
    {
        $admin = User::factory()->nationalAdmin()->create();

        $response = $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'national',
            'full_name' => 'Askofu Mkuu J. Mwita',
            'title' => 'Askofu Mkuu wa KMT',
            'department' => 'Baraza Kuu',
            'gender' => 'male',
            'phone' => '+255712000111',
            'email' => 'askofumkuu@kmt.or.tz',
            'term_start' => '2025-01-01',
            'notes' => 'Kiongozi Mkuu wa Kanisa la Mennonite Tanzania.',
            'is_active' => '1',
        ]);

        $leader = OrganizationalLeader::query()->firstOrFail();
        $response->assertRedirect(route('leaders.show', $leader));
        $this->assertSame('national', $leader->level);
        $this->assertNull($leader->leaderable_id);
        $this->assertTrue($leader->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leader.created', 'user_id' => $admin->id]);

        // Visible on index, show, and national dashboard
        $this->actingAs($admin)->get(route('leaders.index', ['level' => 'national']))
            ->assertOk()->assertSee('Askofu Mkuu J. Mwita')->assertSee('Askofu Mkuu wa KMT');
        $this->actingAs($admin)->get(route('leaders.show', $leader))
            ->assertOk()->assertSee('Baraza Kuu')->assertSee('Kiongozi Mkuu wa Kanisa la Mennonite Tanzania.');
        $this->actingAs($admin)->get(route('organization.dashboard'))
            ->assertOk()->assertSee('Askofu Mkuu J. Mwita');

        // Edit & status toggle
        $this->actingAs($admin)->put(route('leaders.update', $leader), [
            'level' => 'national',
            'full_name' => 'Askofu Mkuu J. Mwita',
            'title' => 'Mwenyekiti wa Baraza Kuu',
            'is_active' => '1',
        ])->assertRedirect(route('leaders.show', $leader));
        $this->assertSame('Mwenyekiti wa Baraza Kuu', $leader->fresh()->title);

        $this->actingAs($admin)->patch(route('leaders.status', $leader))->assertRedirect();
        $this->assertFalse($leader->fresh()->is_active);
    }

    public function test_diocese_admin_manages_own_diocese_and_jimbo_leaders_only(): void
    {
        $own = Diocese::factory()->create();
        $other = Diocese::factory()->create();
        $ownJimbo = Jimbo::factory()->for($own)->create();
        $otherJimbo = Jimbo::factory()->for($other)->create();
        $admin = User::factory()->dioceseAdmin($own)->create();

        // Allowed: own Diocese leader
        $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'diocese',
            'diocese_id' => $own->id,
            'full_name' => 'Katibu wa Dayosisi',
            'title' => 'Katibu Mkuu wa Dayosisi',
            'is_active' => '1',
        ])->assertRedirect();

        // Not allowed any more: Jimbo leader (owned and managed by the Jimbo itself)
        $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'jimbo',
            'jimbo_id' => $ownJimbo->id,
            'full_name' => 'Mchungaji Kiongozi wa Jimbo',
            'title' => 'Mchungaji Kiongozi',
            'is_active' => '1',
        ])->assertSessionHasErrors('level');

        // Forbidden: KMT Baraza Kuu, other Diocese, other Jimbo
        $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'national',
            'full_name' => 'X',
            'title' => 'Y',
        ])->assertSessionHasErrors('level');

        $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'diocese',
            'diocese_id' => $other->id,
            'full_name' => 'X',
            'title' => 'Y',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'jimbo',
            'jimbo_id' => $otherJimbo->id,
            'full_name' => 'X',
            'title' => 'Y',
        ])->assertSessionHasErrors('level');

        $this->assertSame(1, OrganizationalLeader::query()->count());

        // Appears on Diocese show page; Jimbo page is viewable (read-only)
        $this->actingAs($admin)->get(route('dioceses.show', $own))->assertOk()->assertSee('Katibu wa Dayosisi');
        $this->actingAs($admin)->get(route('majimbo.show', $ownJimbo))->assertOk();
    }

    public function test_jimbo_admin_manages_own_jimbo_leaders_only(): void
    {
        $own = Jimbo::factory()->create();
        $other = Jimbo::factory()->create();
        $admin = User::factory()->jimboAdmin($own)->create();

        $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'jimbo',
            'jimbo_id' => $own->id,
            'full_name' => 'Mweka Hazina wa Jimbo',
            'title' => 'Mweka Hazina',
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'jimbo',
            'jimbo_id' => $other->id,
            'full_name' => 'X',
            'title' => 'Y',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('leaders.store'), [
            'level' => 'diocese',
            'diocese_id' => $own->diocese_id,
            'full_name' => 'X',
            'title' => 'Y',
        ])->assertSessionHasErrors('level');

        $leader = OrganizationalLeader::query()->sole();
        $this->actingAs($admin)->delete(route('leaders.destroy', $leader))->assertRedirect(route('majimbo.show', $own));
        $this->assertSoftDeleted('organizational_leaders', ['id' => $leader->id]);
    }
}
