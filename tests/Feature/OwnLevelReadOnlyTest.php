<?php

namespace Tests\Feature;

use App\Models\ChurchService;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalDepartment;
use App\Models\OrganizationalLeader;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Each level may only change its OWN records. Higher levels can view
 * lower-level details but cannot edit or delete them.
 */
class OwnLevelReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_higher_levels_view_but_cannot_edit_or_delete_lower_level_records(): void
    {
        $diocese = Diocese::factory()->create();
        $jimbo = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $tawi = Tawi::factory()->create(['jimbo_id' => $jimbo->id]);

        $national = User::factory()->nationalAdmin()->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($diocese)->create();
        $jimboAdmin = User::factory()->jimboAdmin($jimbo)->create();
        $tawiAdmin = User::factory()->tawiAdmin($tawi)->create();

        // Tawi records its own leader, department and service
        $this->actingAs($tawiAdmin)->post(route('leaders.store'), [
            'level' => 'tawi', 'tawi_id' => $tawi->id, 'full_name' => 'Mchungaji Yohana', 'title' => 'Mchungaji',
        ])->assertRedirect();
        $this->actingAs($tawiAdmin)->post(route('departments.store'), [
            'level' => 'tawi', 'tawi_id' => $tawi->id, 'name' => 'Idara ya Vijana Tawi', 'is_active' => '1',
        ])->assertRedirect();
        $this->actingAs($tawiAdmin)->post(route('services.store'), [
            'level' => 'tawi', 'tawi_id' => $tawi->id, 'service_date' => '2026-12-13', 'service_name' => 'Ibada ya Jumapili',
        ])->assertRedirect();

        $leader = OrganizationalLeader::query()->sole();
        $dept = OrganizationalDepartment::query()->sole();
        $service = ChurchService::query()->sole();

        foreach ([$national, $dioceseAdmin, $jimboAdmin] as $higher) {
            // Can VIEW
            $this->actingAs($higher)->get(route('tawis.show', $tawi))->assertOk()->assertSee('Mchungaji Yohana');
            $this->actingAs($higher)->get(route('leaders.show', $leader))->assertOk();
            $this->actingAs($higher)->get(route('departments.show', $dept))->assertOk();
            $this->actingAs($higher)->get(route('services.show', $service))->assertOk();

            // Cannot EDIT or DELETE
            $this->actingAs($higher)->get(route('tawis.edit', $tawi))->assertForbidden();
            $this->actingAs($higher)->get(route('leaders.edit', $leader))->assertForbidden();
            $this->actingAs($higher)->delete(route('leaders.destroy', $leader))->assertForbidden();
            $this->actingAs($higher)->get(route('departments.edit', $dept))->assertForbidden();
            $this->actingAs($higher)->delete(route('departments.destroy', $dept))->assertForbidden();
            $this->actingAs($higher)->get(route('services.edit', $service))->assertForbidden();
            $this->actingAs($higher)->delete(route('services.destroy', $service))->assertForbidden();
        }

        $this->assertDatabaseHas('organizational_leaders', ['id' => $leader->id]);
        $this->assertDatabaseHas('organizational_departments', ['id' => $dept->id]);
        $this->assertNotNull($service->fresh());

        // Owner can still edit
        $this->actingAs($tawiAdmin)->get(route('leaders.edit', $leader))->assertOk();
        $this->actingAs($tawiAdmin)->get(route('services.edit', $service))->assertOk();
        $this->actingAs($tawiAdmin)->get(route('tawis.edit', $tawi))->assertOk();
    }

    public function test_higher_levels_cannot_create_records_for_lower_units(): void
    {
        $diocese = Diocese::factory()->create();
        $jimbo = Jimbo::factory()->create(['diocese_id' => $diocese->id]);
        $tawi = Tawi::factory()->create(['jimbo_id' => $jimbo->id]);

        $dioceseAdmin = User::factory()->dioceseAdmin($diocese)->create();
        $jimboAdmin = User::factory()->jimboAdmin($jimbo)->create();

        // Jimbo cannot register a member/transaction/service for one of its Matawi
        $this->actingAs($jimboAdmin)->post(route('members.store'), [
            'tawi_id' => $tawi->id, 'first_name' => 'Asha', 'last_name' => 'Juma', 'gender' => 'female',
        ])->assertSessionHasErrors('tawi_id');
        $this->actingAs($jimboAdmin)->post(route('finance.store'), [
            'tawi_id' => $tawi->id, 'type' => 'income', 'category' => 'Sadaka', 'amount' => 1000, 'transaction_date' => '2026-12-01',
        ])->assertSessionHasErrors('tawi_id');
        $this->actingAs($jimboAdmin)->post(route('services.store'), [
            'level' => 'tawi', 'tawi_id' => $tawi->id, 'service_date' => '2026-12-13', 'service_name' => 'Ibada ya Jumapili',
        ])->assertSessionHasErrors('level');

        // Diocese cannot register leaders/departments for a Jimbo, nor record members at all
        $this->actingAs($dioceseAdmin)->post(route('leaders.store'), [
            'level' => 'jimbo', 'jimbo_id' => $jimbo->id, 'full_name' => 'X', 'title' => 'Y',
        ])->assertSessionHasErrors('level');
        $this->actingAs($dioceseAdmin)->get(route('members.create'))->assertForbidden();

        // Diocese details are editable only by the Diocese itself, not by Baraza Kuu
        $national = User::factory()->nationalAdmin()->create();
        $this->actingAs($national)->get(route('dioceses.edit', $diocese))->assertForbidden();
        $this->actingAs($dioceseAdmin)->get(route('dioceses.edit', $diocese))->assertOk();
    }
}
