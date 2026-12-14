<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalLeader;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitIsolationAndLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_units_with_login_accounts_allows_immediate_login_to_own_dashboard(): void
    {
        $national = User::factory()->nationalAdmin()->create();

        // 1. Register Diocese with login account
        $this->actingAs($national)->post(route('dioceses.store'), [
            'name' => 'Dayosisi ya Kaskazini',
            'region' => 'Arusha',
            'district' => 'Arusha',
            'registration_date' => '2026-01-01',
            'admin_name' => 'Admin Dayosisi',
            'admin_title' => 'Katibu wa Dayosisi',
            'admin_email' => 'dayosisi@kmt.test',
            'admin_password' => 'Secret123',
            'admin_password_confirmation' => 'Secret123',
        ])->assertRedirect();

        $diocese = Diocese::query()->where('name', 'Dayosisi ya Kaskazini')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'email' => 'dayosisi@kmt.test',
            'title' => 'Katibu wa Dayosisi',
            'role' => UserRole::DioceseAdmin->value,
            'diocese_id' => $diocese->id,
        ]);

        // National admin can also create another KMT Baraza Kuu user with a title via Users management
        $this->actingAs($national)->post(route('users.store'), [
            'name' => 'Mhasibu Mkuu',
            'title' => 'Mhasibu wa Baraza Kuu',
            'email' => 'mhasibu.baraza@kmt.test',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'role' => UserRole::NationalAdmin->value,
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'mhasibu.baraza@kmt.test',
            'title' => 'Mhasibu wa Baraza Kuu',
            'role' => UserRole::NationalAdmin->value,
            'diocese_id' => null,
            'jimbo_id' => null,
            'tawi_id' => null,
        ]);

        // 2. Register Jimbo with login account
        $this->actingAs($national)->post(route('dioceses.majimbo.store', $diocese), [
            'name' => 'Jimbo la Meru',
            'region' => 'Arusha',
            'district' => 'Meru',
            'registration_date' => '2026-01-02',
            'admin_name' => 'Admin Jimbo',
            'admin_email' => 'jimbo@kmt.test',
            'admin_password' => 'Secret123',
            'admin_password_confirmation' => 'Secret123',
        ])->assertRedirect();

        $jimbo = Jimbo::query()->where('name', 'Jimbo la Meru')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'email' => 'jimbo@kmt.test',
            'role' => UserRole::JimboAdmin->value,
            'jimbo_id' => $jimbo->id,
        ]);

        // 3. Register Tawi with login account
        $this->actingAs($national)->post(route('majimbo.tawis.store', $jimbo), [
            'name' => 'Tawi la Usa River',
            'region' => 'Arusha',
            'district' => 'Meru',
            'registration_date' => '2026-01-03',
            'admin_name' => 'Admin Tawi',
            'admin_email' => 'tawi@kmt.test',
            'admin_password' => 'Secret123',
            'admin_password_confirmation' => 'Secret123',
        ])->assertRedirect();

        $tawi = Tawi::query()->where('name', 'Tawi la Usa River')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'email' => 'tawi@kmt.test',
            'role' => UserRole::TawiAdmin->value,
            'tawi_id' => $tawi->id,
        ]);

        // Each account logs in and lands on its own unit dashboard via /
        $this->post('/logout');
        $this->post('/login', ['email' => 'dayosisi@kmt.test', 'password' => 'Secret123'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('dioceses.show', $diocese));

        $this->post('/logout');
        $this->post('/login', ['email' => 'jimbo@kmt.test', 'password' => 'Secret123'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('majimbo.show', $jimbo));

        $this->post('/logout');
        $this->post('/login', ['email' => 'tawi@kmt.test', 'password' => 'Secret123'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('tawis.show', $tawi));
    }

    public function test_each_unit_sees_only_its_own_data_while_kmt_baraza_sees_everything(): void
    {
        $d1 = Diocese::factory()->create(['name' => 'Dayosisi A']);
        $d2 = Diocese::factory()->create(['name' => 'Dayosisi B']);
        $j1 = Jimbo::factory()->for($d1)->create(['name' => 'Jimbo A1']);
        $j2 = Jimbo::factory()->for($d2)->create(['name' => 'Jimbo B1']);
        $t1 = Tawi::factory()->for($j1)->create(['name' => 'Tawi A1']);
        $t2 = Tawi::factory()->for($j2)->create(['name' => 'Tawi B1']);

        $natLeader = OrganizationalLeader::create([
            'level' => 'national', 'full_name' => 'Kiongozi wa Taifa', 'title' => 'Askofu Mkuu', 'is_active' => true,
        ]);
        $d1Leader = OrganizationalLeader::create([
            'level' => 'diocese', 'leaderable_type' => 'diocese', 'leaderable_id' => $d1->id,
            'full_name' => 'Kiongozi Dayosisi A', 'title' => 'Askofu', 'is_active' => true,
        ]);
        $j1Leader = OrganizationalLeader::create([
            'level' => 'jimbo', 'leaderable_type' => 'jimbo', 'leaderable_id' => $j1->id,
            'full_name' => 'Kiongozi Jimbo A1', 'title' => 'Mchungaji Kiongozi', 'is_active' => true,
        ]);
        $t1Leader = OrganizationalLeader::create([
            'level' => 'tawi', 'leaderable_type' => 'tawi', 'leaderable_id' => $t1->id,
            'full_name' => 'Kiongozi Tawi A1', 'title' => 'Mchungaji', 'is_active' => true,
        ]);

        $national = User::factory()->nationalAdmin()->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($d1)->create();
        $jimboAdmin = User::factory()->jimboAdmin($j1)->create();
        $tawiAdmin = User::factory()->tawiAdmin($t1)->create();

        // KMT Baraza Kuu sees EVERYTHING
        $this->actingAs($national)->get(route('organization.dashboard'))
            ->assertOk()->assertSee('Dayosisi A')->assertSee('Dayosisi B')
            ->assertSee('Jimbo A1')->assertSee('Jimbo B1')
            ->assertSee('Tawi A1')->assertSee('Tawi B1')
            ->assertSee('Kiongozi wa Taifa');
        $this->actingAs($national)->get(route('leaders.index'))
            ->assertOk()->assertSee('Kiongozi wa Taifa')->assertSee('Kiongozi Dayosisi A')
            ->assertSee('Kiongozi Jimbo A1')->assertSee('Kiongozi Tawi A1');

        // Diocese A admin sees ONLY Diocese A, Jimbo A1, Tawi A1 (not B, not National leaders)
        $this->actingAs($dioceseAdmin)->get(route('dioceses.show', $d1))->assertOk()->assertSee('Jimbo A1')->assertSee('Tawi A1');
        $this->actingAs($dioceseAdmin)->get(route('dioceses.show', $d2))->assertForbidden();
        $this->actingAs($dioceseAdmin)->get(route('leaders.index'))
            ->assertOk()->assertSee('Kiongozi Dayosisi A')->assertSee('Kiongozi Jimbo A1')->assertSee('Kiongozi Tawi A1')
            ->assertDontSee('Kiongozi wa Taifa');
        $this->actingAs($dioceseAdmin)->get(route('leaders.show', $natLeader))->assertForbidden();

        // Jimbo A1 admin sees ONLY Jimbo A1 and Tawi A1
        $this->actingAs($jimboAdmin)->get(route('majimbo.show', $j1))->assertOk()->assertSee('Tawi A1');
        $this->actingAs($jimboAdmin)->get(route('majimbo.show', $j2))->assertForbidden();
        $this->actingAs($jimboAdmin)->get(route('dioceses.show', $d1))->assertForbidden();
        $this->actingAs($jimboAdmin)->get(route('leaders.index'))
            ->assertOk()->assertSee('Kiongozi Jimbo A1')->assertSee('Kiongozi Tawi A1')
            ->assertDontSee('Kiongozi Dayosisi A')->assertDontSee('Kiongozi wa Taifa');
        $this->actingAs($jimboAdmin)->get(route('leaders.show', $d1Leader))->assertForbidden();

        // Tawi A1 admin sees ONLY Tawi A1
        $this->actingAs($tawiAdmin)->get(route('tawis.show', $t1))->assertOk();
        $this->actingAs($tawiAdmin)->get(route('tawis.show', $t2))->assertForbidden();
        $this->actingAs($tawiAdmin)->get(route('majimbo.show', $j1))->assertForbidden();
        $this->actingAs($tawiAdmin)->get(route('dioceses.show', $d1))->assertForbidden();
        $this->actingAs($tawiAdmin)->get(route('leaders.index'))
            ->assertOk()->assertSee('Kiongozi Tawi A1')
            ->assertDontSee('Kiongozi Jimbo A1')->assertDontSee('Kiongozi Dayosisi A')->assertDontSee('Kiongozi wa Taifa');
        $this->actingAs($tawiAdmin)->get(route('leaders.show', $j1Leader))->assertForbidden();
        $this->actingAs($tawiAdmin)->get(route('leaders.show', $t1Leader))->assertOk();
    }
}
