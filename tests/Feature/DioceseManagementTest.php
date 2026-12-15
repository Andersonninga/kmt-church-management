<?php

namespace Tests\Feature;

use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DioceseManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Dayosisi ya Mara',
            'region' => 'Mara',
            'district' => 'Musoma',
            'registration_date' => '2026-01-10',
            'leader_name' => 'Askofu John Doe',
        ], $overrides);
    }

    public function test_national_admin_registers_diocese_with_generated_code_history_and_audit(): void
    {
        $admin = User::factory()->nationalAdmin()->create();

        $response = $this->actingAs($admin)->post(route('dioceses.store'), $this->payload());

        $diocese = Diocese::query()->firstOrFail();
        $response->assertRedirect(route('dioceses.show', $diocese));
        $this->assertSame('KMT-DAY-001', $diocese->code);
        $this->assertTrue($diocese->is_active);
        $this->assertSame($admin->id, $diocese->created_by);
        $this->assertDatabaseHas('organizational_history', [
            'historable_type' => 'diocese', 'historable_id' => $diocese->id, 'event' => 'registered', 'diocese_id' => $diocese->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'diocese.registered', 'user_id' => $admin->id]);
    }

    public function test_manual_code_is_accepted_and_normalised(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->post(route('dioceses.store'), $this->payload(['code' => 'kmt-dmr-01']))->assertRedirect();

        $this->assertDatabaseHas('dioceses', ['code' => 'KMT-DMR-01']);
    }

    public function test_duplicate_registration_code_is_rejected(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        Diocese::factory()->create(['code' => 'KMT-DAY-777']);

        $this->actingAs($admin)
            ->post(route('dioceses.store'), $this->payload(['code' => 'kmt-day-777']))
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Diocese::query()->count());
    }

    public function test_code_of_soft_deleted_diocese_can_never_be_reused(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        Diocese::factory()->create(['code' => 'OLD-001'])->delete();

        $this->actingAs($admin)
            ->post(route('dioceses.store'), $this->payload(['code' => 'OLD-001']))
            ->assertSessionHasErrors('code');
    }

    public function test_duplicate_diocese_name_is_rejected(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        Diocese::factory()->create(['name' => 'Dayosisi ya Mara']);

        $this->actingAs($admin)->post(route('dioceses.store'), $this->payload())->assertSessionHasErrors('name');
    }

    public function test_generated_code_skips_codes_already_assigned_manually(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        Diocese::factory()->create(['code' => 'KMT-DAY-001']);

        $this->actingAs($admin)->post(route('dioceses.store'), $this->payload())->assertRedirect();

        $this->assertDatabaseHas('dioceses', ['name' => 'Dayosisi ya Mara', 'code' => 'KMT-DAY-002']);
    }

    public function test_code_cannot_be_changed_on_update(): void
    {
        $diocese = Diocese::factory()->create(['code' => 'KMT-DAY-005']);
        $admin = User::factory()->dioceseAdmin($diocese)->create();

        $this->actingAs($admin)
            ->put(route('dioceses.update', $diocese), $this->payload(['code' => 'NEW-CODE']))
            ->assertSessionHasErrors('code');

        $this->assertSame('KMT-DAY-005', $diocese->fresh()->code);
    }

    public function test_update_is_recorded_with_old_and_new_values(): void
    {
        $diocese = Diocese::factory()->create(['name' => 'Dayosisi ya Zamani', 'region' => 'Mara', 'district' => 'Musoma', 'registration_date' => '2020-01-01']);
        $admin = User::factory()->dioceseAdmin($diocese)->create();

        $this->actingAs($admin)->put(route('dioceses.update', $diocese), $this->payload(['name' => 'Dayosisi Mpya', 'registration_date' => '2020-01-01']))
            ->assertRedirect(route('dioceses.show', $diocese));

        $entry = $diocese->historyEntries()->where('event', 'updated')->firstOrFail();
        $this->assertSame('Dayosisi ya Zamani', $entry->old_values['name']);
        $this->assertSame('Dayosisi Mpya', $entry->new_values['name']);
    }

    public function test_only_national_administrators_can_register_dioceses(): void
    {
        $diocese = Diocese::factory()->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($diocese)->create();

        $this->actingAs($dioceseAdmin)->get(route('dioceses.create'))->assertForbidden();
        $this->actingAs($dioceseAdmin)->post(route('dioceses.store'), $this->payload())->assertForbidden();
        // Diocese details are owned by the Diocese: Baraza Kuu can view but not edit
        $national = User::factory()->nationalAdmin()->create();
        $this->actingAs($national)->put(route('dioceses.update', $diocese), $this->payload())->assertForbidden();
        $this->actingAs($national)->get(route('dioceses.show', $diocese))->assertOk();
        $this->assertSame(1, Diocese::query()->count());
    }

    public function test_diocese_admin_can_only_view_own_diocese(): void
    {
        [$own, $other] = Diocese::factory()->count(2)->create();
        $admin = User::factory()->dioceseAdmin($own)->create();

        $this->actingAs($admin)->get(route('dioceses.show', $own))->assertOk();
        $this->actingAs($admin)->get(route('dioceses.show', $other))->assertForbidden();
    }

    public function test_cannot_deactivate_diocese_that_has_active_majimbo(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        $jimbo = Jimbo::factory()->create();

        $this->actingAs($admin)
            ->patch(route('dioceses.status', $jimbo->diocese_id), ['reason' => 'Kufunga dayosisi'])
            ->assertSessionHas('error');

        $this->assertTrue(Diocese::query()->find($jimbo->diocese_id)->is_active);
    }

    public function test_deactivation_requires_reason_and_is_logged(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        $diocese = Diocese::factory()->create();

        $this->actingAs($admin)->patch(route('dioceses.status', $diocese), [])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->patch(route('dioceses.status', $diocese), ['reason' => 'Imeunganishwa na nyingine'])->assertSessionHas('success');

        $this->assertFalse($diocese->fresh()->is_active);
        $this->assertDatabaseHas('organizational_history', ['historable_id' => $diocese->id, 'event' => 'deactivated']);
    }

    public function test_newly_registered_diocese_is_immediately_available_everywhere(): void
    {
        $admin = User::factory()->nationalAdmin()->create();
        $this->actingAs($admin)->post(route('dioceses.store'), $this->payload(['name' => 'Dayosisi Mpya Kabisa']));

        $this->actingAs($admin)->getJson(route('org.options.dioceses'))
            ->assertOk()->assertJsonFragment(['name' => 'Dayosisi Mpya Kabisa']);

        $this->actingAs($admin)->get(route('organization.dashboard'))
            ->assertOk()->assertSee('Dayosisi Mpya Kabisa');
    }

    public function test_registration_document_is_stored_privately_and_downloadable_only_in_scope(): void
    {
        Storage::fake('local');
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->post(route('dioceses.store'), $this->payload([
            'registration_document' => UploadedFile::fake()->create('cheti.pdf', 100, 'application/pdf'),
            'document_type' => 'registration_certificate',
        ]))->assertSessionHasNoErrors();

        $diocese = Diocese::query()->firstOrFail();
        $document = $diocese->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertDatabaseHas('organizational_history', ['historable_id' => $diocese->id, 'event' => 'document_uploaded']);

        $this->actingAs($admin)->get(route('documents.download', $document))->assertOk();

        $outsider = User::factory()->dioceseAdmin(Diocese::factory()->create())->create();
        $this->actingAs($outsider)->get(route('documents.download', $document))->assertForbidden();
    }
}
