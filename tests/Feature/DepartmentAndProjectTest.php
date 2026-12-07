<?php

namespace Tests\Feature;

use App\Models\Diocese;
use App\Models\FinancialTransaction;
use App\Models\Jimbo;
use App\Models\Member;
use App\Models\OrganizationalDepartment;
use App\Models\OrganizationalProject;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentAndProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_jimbo_without_matawi_can_register_members_finances_departments_and_projects(): void
    {
        $jimbo = Jimbo::factory()->create(['name' => 'Jimbo Bila Matawi']);
        $admin = User::factory()->jimboAdmin($jimbo)->create();

        // 0 Matawi
        $this->assertSame(0, $jimbo->tawis()->count());

        // 1. Register member directly under Jimbo (tawi_id empty)
        $this->actingAs($admin)->post(route('members.store'), [
            'jimbo_id' => $jimbo->id,
            'first_name' => 'Neema',
            'last_name' => 'John',
            'gender' => 'female',
        ])->assertRedirect();
        $member = Member::query()->sole();
        $this->assertNull($member->tawi_id);
        $this->assertSame($jimbo->id, $member->jimbo_id);

        // 2. Record finance directly under Jimbo (tawi_id empty)
        $this->actingAs($admin)->post(route('finance.store'), [
            'jimbo_id' => $jimbo->id,
            'type' => 'income',
            'category' => 'Sadaka',
            'amount' => 150000,
            'transaction_date' => '2026-12-01',
        ])->assertRedirect();
        $tx = FinancialTransaction::query()->sole();
        $this->assertNull($tx->tawi_id);
        $this->assertSame($jimbo->id, $tx->jimbo_id);

        // 3. Jimbo dashboard displays everything cleanly
        $this->actingAs($admin)->get(route('majimbo.show', $jimbo))
            ->assertOk()
            ->assertSee('Neema John')
            ->assertSee('150,000.00');
    }

    public function test_each_sector_can_register_departments_within_its_scope(): void
    {
        $diocese = Diocese::factory()->create();
        $jimbo = Jimbo::factory()->for($diocese)->create();
        $national = User::factory()->nationalAdmin()->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($diocese)->create();
        $jimboAdmin = User::factory()->jimboAdmin($jimbo)->create();

        $this->actingAs($national)->post(route('departments.store'), [
            'level' => 'national',
            'name' => 'Idara ya Vijana Taifa',
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($dioceseAdmin)->post(route('departments.store'), [
            'level' => 'diocese',
            'diocese_id' => $diocese->id,
            'name' => 'Idara ya Kina Mama Dayosisi',
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($jimboAdmin)->post(route('departments.store'), [
            'level' => 'jimbo',
            'jimbo_id' => $jimbo->id,
            'name' => 'Idara ya Kwaya Jimbo',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame(3, OrganizationalDepartment::query()->count());
        $this->actingAs($dioceseAdmin)->get(route('dioceses.show', $diocese))->assertOk()->assertSee('Idara ya Kina Mama Dayosisi');
        $this->actingAs($jimboAdmin)->get(route('majimbo.show', $jimbo))->assertOk()->assertSee('Idara ya Kwaya Jimbo');

        // Add, toggle, and remove a leader inside a department
        $dept = OrganizationalDepartment::query()->where('name', 'Idara ya Kwaya Jimbo')->firstOrFail();
        $this->actingAs($jimboAdmin)->post(route('departments.leaders.store', $dept), [
            'full_name' => 'Mwalimu Paulo',
            'title' => 'Mwenyekiti wa Kwaya',
            'phone' => '0712345678',
        ])->assertRedirect();

        $this->actingAs($jimboAdmin)->get(route('departments.show', $dept))
            ->assertOk()->assertSee('Mwalimu Paulo')->assertSee('Mwenyekiti wa Kwaya');

        $deptLeader = $dept->leaders()->firstOrFail();
        $this->actingAs($jimboAdmin)->patch(route('departments.leaders.status', [$dept, $deptLeader]))->assertRedirect();
        $this->assertFalse($deptLeader->fresh()->is_active);

        $this->actingAs($jimboAdmin)->delete(route('departments.leaders.destroy', [$dept, $deptLeader]))->assertRedirect();
        $this->assertSame(0, $dept->leaders()->count());
    }

    public function test_sectors_manage_own_projects_and_baraza_views_all_read_only(): void
    {
        $diocese = Diocese::factory()->create(['name' => 'Dayosisi ya Mara']);
        $jimbo = Jimbo::factory()->for($diocese)->create(['name' => 'Jimbo la Tarime']);
        $tawi = Tawi::factory()->for($jimbo)->create(['name' => 'Tawi la Nyamongo']);

        $national = User::factory()->nationalAdmin()->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($diocese)->create();
        $jimboAdmin = User::factory()->jimboAdmin($jimbo)->create();

        // Diocese registers its own project + activity + revenue
        $this->actingAs($dioceseAdmin)->post(route('projects.store'), [
            'level' => 'diocese',
            'name' => 'Shamba la Dayosisi',
            'category' => 'Kilimo na Mifugo',
            'status' => 'active',
            'budget' => 5000000,
        ])->assertRedirect();
        $dProject = OrganizationalProject::query()->where('name', 'Shamba la Dayosisi')->firstOrFail();

        $this->actingAs($dioceseAdmin)->post(route('projects.activities.store', $dProject), [
            'title' => 'Kulima ekari 10',
            'activity_date' => '2026-12-01',
            'status' => 'completed',
        ])->assertRedirect();

        $this->actingAs($dioceseAdmin)->post(route('projects.revenues.store', $dProject), [
            'source' => 'Mauzo ya mahindi',
            'amount' => 1250000,
            'received_date' => '2026-12-02',
        ])->assertRedirect();

        // Jimbo registers its own project
        $this->actingAs($jimboAdmin)->post(route('projects.store'), [
            'level' => 'jimbo',
            'name' => 'Duka la Vitabu Jimbo',
            'status' => 'active',
        ])->assertRedirect();
        $jProject = OrganizationalProject::query()->where('name', 'Duka la Vitabu Jimbo')->firstOrFail();

        // KMT Baraza Kuu CAN VIEW ALL projects, their activities, and their income
        $this->actingAs($national)->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Shamba la Dayosisi')
            ->assertSee('Duka la Vitabu Jimbo')
            ->assertSee('1,250,000.00');

        $this->actingAs($national)->get(route('projects.show', $dProject))
            ->assertOk()
            ->assertSee('Kulima ekari 10')
            ->assertSee('Mauzo ya mahindi')
            ->assertSee('1,250,000.00')
            ->assertSee('Kusoma tu');

        // KMT Baraza Kuu CANNOT edit, delete, or add activities/revenue to Diocese or Jimbo projects
        $this->actingAs($national)->get(route('projects.edit', $dProject))->assertForbidden();
        $this->actingAs($national)->put(route('projects.update', $dProject), [
            'level' => 'national',
            'name' => 'Hacked',
            'status' => 'active',
        ])->assertForbidden();
        $this->actingAs($national)->delete(route('projects.destroy', $dProject))->assertForbidden();
        $this->actingAs($national)->post(route('projects.activities.store', $dProject), [
            'title' => 'Haramu',
            'activity_date' => '2026-12-03',
            'status' => 'completed',
        ])->assertForbidden();
        $this->actingAs($national)->post(route('projects.revenues.store', $dProject), [
            'source' => 'Haramu',
            'amount' => 100,
            'received_date' => '2026-12-03',
        ])->assertForbidden();
        $this->actingAs($national)->get(route('projects.edit', $jProject))->assertForbidden();
    }
}
