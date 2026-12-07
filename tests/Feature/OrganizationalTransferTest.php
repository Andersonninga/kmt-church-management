<?php

namespace Tests\Feature;

use App\Enums\TransferStatus;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalHistory;
use App\Models\OrganizationalTransfer;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationalTransferTest extends TestCase
{
    use RefreshDatabase;

    private Diocese $d1;
    private Diocese $d2;
    private Jimbo $j1;
    private Jimbo $j1b;
    private Jimbo $j2;
    private Tawi $tawi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->d1 = Diocese::factory()->create();
        $this->d2 = Diocese::factory()->create();
        $this->j1 = Jimbo::factory()->create(['diocese_id' => $this->d1->id]);
        $this->j1b = Jimbo::factory()->create(['diocese_id' => $this->d1->id]);
        $this->j2 = Jimbo::factory()->create(['diocese_id' => $this->d2->id]);
        $this->tawi = Tawi::factory()->create(['jimbo_id' => $this->j1->id]);
    }

    private function requestTawiTransfer(User $user, Jimbo $target)
    {
        return $this->actingAs($user)->post(route('transfers.store'), [
            'type' => 'tawi',
            'unit_id' => $this->tawi->id,
            'target_id' => $target->id,
            'reason' => 'Mabadiliko ya mipaka ya kiutawala ya kanisa.',
        ]);
    }

    public function test_request_does_not_change_structure_until_approved(): void
    {
        $jimboAdmin = User::factory()->jimboAdmin($this->j1)->create();

        $this->requestTawiTransfer($jimboAdmin, $this->j2)->assertRedirect();

        $transfer = OrganizationalTransfer::query()->firstOrFail();
        $this->assertSame(TransferStatus::Pending, $transfer->status);
        $this->assertSame($this->j1->id, $transfer->from_jimbo_id);
        $this->assertSame($this->j2->id, $transfer->to_jimbo_id);
        $this->assertSame($this->d1->id, $transfer->from_diocese_id);
        $this->assertSame($this->d2->id, $transfer->to_diocese_id);
        $this->assertSame($this->j1->id, $this->tawi->fresh()->jimbo_id);
    }

    public function test_cross_diocese_tawi_transfer_requires_national_approval_and_preserves_history(): void
    {
        $jimboAdmin = User::factory()->jimboAdmin($this->j1)->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($this->d1)->create();
        $national = User::factory()->nationalAdmin()->create();

        $this->requestTawiTransfer($jimboAdmin, $this->j2);
        $transfer = OrganizationalTransfer::query()->firstOrFail();

        $this->actingAs($dioceseAdmin)->post(route('transfers.approve', $transfer))->assertForbidden();
        $this->actingAs($national)->post(route('transfers.approve', $transfer), ['review_notes' => 'Imekubaliwa'])->assertRedirect();

        $transfer->refresh();
        $this->assertSame(TransferStatus::Approved, $transfer->status);
        $this->assertSame($national->id, $transfer->reviewed_by);
        $this->assertNotNull($transfer->transferred_at);
        $this->assertSame($this->j2->id, $this->tawi->fresh()->jimbo_id);

        // Old parent keeps a record of the move; new parent receives one too.
        $this->assertDatabaseHas('organizational_history', [
            'historable_type' => 'tawi', 'historable_id' => $this->tawi->id, 'event' => 'transferred_out',
            'jimbo_id' => $this->j1->id, 'diocese_id' => $this->d1->id, 'transfer_id' => $transfer->id,
        ]);
        $this->assertDatabaseHas('organizational_history', [
            'historable_type' => 'tawi', 'historable_id' => $this->tawi->id, 'event' => 'transferred_in',
            'jimbo_id' => $this->j2->id, 'diocese_id' => $this->d2->id, 'transfer_id' => $transfer->id,
        ]);
        // Registration-era history entries are untouched.
        $this->assertSame(0, OrganizationalHistory::query()->where('event', 'transferred_out')->where('jimbo_id', $this->j2->id)->count());
    }

    public function test_intra_diocese_tawi_transfer_can_be_approved_by_diocese_admin(): void
    {
        $jimboAdmin = User::factory()->jimboAdmin($this->j1)->create();
        $dioceseAdmin = User::factory()->dioceseAdmin($this->d1)->create();

        $this->requestTawiTransfer($jimboAdmin, $this->j1b);
        $transfer = OrganizationalTransfer::query()->firstOrFail();

        $this->actingAs($dioceseAdmin)->post(route('transfers.approve', $transfer))->assertRedirect();
        $this->assertSame($this->j1b->id, $this->tawi->fresh()->jimbo_id);
    }

    public function test_requester_cannot_approve_own_request(): void
    {
        $national = User::factory()->nationalAdmin()->create();
        $otherNational = User::factory()->nationalAdmin()->create();

        $this->requestTawiTransfer($national, $this->j2);
        $transfer = OrganizationalTransfer::query()->firstOrFail();

        $this->actingAs($national)->post(route('transfers.approve', $transfer))->assertForbidden();
        $this->actingAs($otherNational)->post(route('transfers.approve', $transfer))->assertRedirect();
        $this->assertSame($this->j2->id, $this->tawi->fresh()->jimbo_id);
    }

    public function test_only_one_pending_transfer_per_unit(): void
    {
        $jimboAdmin = User::factory()->jimboAdmin($this->j1)->create();

        $this->requestTawiTransfer($jimboAdmin, $this->j2);
        $this->requestTawiTransfer($jimboAdmin, $this->j1b)->assertSessionHas('error');

        $this->assertSame(1, OrganizationalTransfer::query()->count());
    }

    public function test_users_outside_scope_cannot_request_transfer(): void
    {
        $outsider = User::factory()->jimboAdmin($this->j2)->create();
        $tawiAdmin = User::factory()->tawiAdmin($this->tawi)->create();

        $this->requestTawiTransfer($outsider, $this->j2)->assertForbidden();
        $this->requestTawiTransfer($tawiAdmin, $this->j2)->assertForbidden();
        $this->assertSame(0, OrganizationalTransfer::query()->count());
    }

    public function test_rejected_transfer_leaves_structure_unchanged(): void
    {
        $jimboAdmin = User::factory()->jimboAdmin($this->j1)->create();
        $national = User::factory()->nationalAdmin()->create();

        $this->requestTawiTransfer($jimboAdmin, $this->j2);
        $transfer = OrganizationalTransfer::query()->firstOrFail();

        $this->actingAs($national)->post(route('transfers.reject', $transfer), ['review_notes' => 'Haijakidhi vigezo'])->assertRedirect();

        $this->assertSame(TransferStatus::Rejected, $transfer->fresh()->status);
        $this->assertSame($this->j1->id, $this->tawi->fresh()->jimbo_id);
        $this->actingAs($national)->post(route('transfers.approve', $transfer))->assertForbidden();
    }

    public function test_jimbo_transfer_moves_its_matawi_and_records_history_on_each(): void
    {
        $requester = User::factory()->dioceseAdmin($this->d1)->create();
        $national = User::factory()->nationalAdmin()->create();

        $this->actingAs($requester)->post(route('transfers.store'), [
            'type' => 'jimbo',
            'unit_id' => $this->j1->id,
            'target_id' => $this->d2->id,
            'reason' => 'Jimbo limekuwa karibu zaidi na Dayosisi nyingine.',
        ])->assertRedirect();

        $transfer = OrganizationalTransfer::query()->firstOrFail();
        // Diocese administrators cannot approve Jimbo transfers.
        $this->actingAs(User::factory()->dioceseAdmin($this->d2)->create())
            ->post(route('transfers.approve', $transfer))->assertForbidden();

        $this->actingAs($national)->post(route('transfers.approve', $transfer))->assertRedirect();

        $this->assertSame($this->d2->id, $this->j1->fresh()->diocese_id);
        $this->assertSame($this->d2->id, $this->tawi->fresh()->lineage()['diocese_id']);
        $this->assertDatabaseHas('organizational_history', [
            'historable_type' => 'tawi', 'historable_id' => $this->tawi->id, 'event' => 'parent_transferred', 'transfer_id' => $transfer->id,
        ]);
        // The old Diocese administrator no longer covers the moved Jimbo.
        $this->actingAs($requester)->get(route('majimbo.show', $this->j1))->assertForbidden();
    }
}
