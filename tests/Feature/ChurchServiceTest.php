<?php

namespace Tests\Feature;

use App\Models\ChurchService;
use App\Models\Jimbo;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChurchServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_tawi_admin_records_ibada_with_multiple_offerings_attendance_and_announcements(): void
    {
        $tawi = Tawi::factory()->create(['name' => 'Tawi la Mwenge']);
        $otherTawi = Tawi::factory()->create();
        $admin = User::factory()->tawiAdmin($tawi)->create();

        $response = $this->actingAs($admin)->post(route('services.store'), [
            'level' => 'tawi',
            'tawi_id' => $tawi->id,
            'service_date' => '2026-12-06',
            'service_name' => 'Ibada ya Jumapili',
            'preacher' => 'Mch. E. Mushi',
            'first_reading' => 'Mwanzo 12:1-9',
            'second_reading' => 'Warumi 8:28-39',
            'sermon' => 'Yohana 3:16 — Upendo wa Mungu',
            'attendance_adults' => 135,
            'attendance_children' => 25,
            'announcements' => "1. Mkutano wa vijana Alhamisi.\n2. Maombi ya asubuhi.",
            'offerings' => [
                ['offering_type' => 'Sadaka ya Kawaida', 'amount' => 250000, 'notes' => ''],
                ['offering_type' => 'Zaka', 'amount' => 450000, 'notes' => ''],
                ['offering_type' => 'Sadaka ya Ujenzi', 'amount' => 120000, 'notes' => 'Ujenzi wa ukumbi'],
            ],
        ]);

        $service = ChurchService::query()->firstOrFail();
        $response->assertRedirect(route('services.show', $service));
        $this->assertSame(135, $service->attendance_adults);
        $this->assertSame(25, $service->attendance_children);
        $this->assertSame(160, $service->attendance_total);
        $this->assertSame(3, $service->offerings()->count());
        $this->assertEquals(820000.0, (float) $service->offerings()->sum('amount'));

        $this->actingAs($admin)->get(route('services.show', $service))
            ->assertOk()
            ->assertSee('Ibada ya Jumapili')
            ->assertSee('Mwanzo 12:1-9')
            ->assertSee('Warumi 8:28-39')
            ->assertSee('Yohana 3:16 — Upendo wa Mungu')
            ->assertSee('Sadaka ya Kawaida')
            ->assertSee('Sadaka ya Ujenzi')
            ->assertSee('820,000.00')
            ->assertSee('Mkutano wa vijana Alhamisi.');

        $this->actingAs($admin)->get(route('tawis.show', $tawi))->assertOk()->assertSee('Ibada ya Jumapili');

        // Cannot record or view another Tawi's service
        $this->actingAs($admin)->post(route('services.store'), [
            'level' => 'tawi',
            'tawi_id' => $otherTawi->id,
            'service_date' => '2026-12-06',
            'service_name' => 'Ibada Haramu',
        ])->assertForbidden();
    }

    public function test_jimbo_admin_records_jimbo_ibada_and_views_tawi_ibada(): void
    {
        $jimbo = Jimbo::factory()->create(['name' => 'Jimbo la Tarime']);
        $tawi = Tawi::factory()->for($jimbo)->create();
        $jimboAdmin = User::factory()->jimboAdmin($jimbo)->create();

        $this->actingAs($jimboAdmin)->post(route('services.store'), [
            'level' => 'jimbo',
            'jimbo_id' => $jimbo->id,
            'service_date' => '2026-12-05',
            'service_name' => 'Ibada ya Katikati ya Wiki',
            'scripture_reading' => 'Zaburi 23:1-6',
            'sermon' => 'Bwana ni Mchungaji Wangu',
            'attendance_adults' => 200,
            'attendance_children' => 120,
            'announcements' => 'Semina ya viongozi wiki ijayo.',
            'offerings' => [
                ['offering_type' => 'Sadaka ya Kawaida', 'amount' => 500000],
                ['offering_type' => 'Shukrani', 'amount' => 300000],
            ],
        ])->assertRedirect();

        $service = ChurchService::query()->firstOrFail();
        $this->assertSame(320, $service->attendance_total);
        $this->actingAs($jimboAdmin)->get(route('services.show', $service))
            ->assertOk()->assertSee('Somo la Biblia')->assertSee('Zaburi 23:1-6')->assertDontSee('Somo la Kwanza');
        $this->actingAs($jimboAdmin)->get(route('majimbo.show', $jimbo))->assertOk()->assertSee('Ibada ya Katikati ya Wiki');

        // Edit service and update offerings
        $this->actingAs($jimboAdmin)->put(route('services.update', $service), [
            'level' => 'jimbo',
            'jimbo_id' => $jimbo->id,
            'service_date' => '2026-12-05',
            'service_name' => 'Ibada ya Muungano wa Jimbo',
            'attendance_total' => 350,
            'announcements' => 'Semina imesogezwa mbele.',
            'offerings' => [
                ['offering_type' => 'Sadaka ya Kawaida', 'amount' => 600000],
            ],
        ])->assertRedirect(route('services.show', $service));

        $this->assertSame(350, $service->fresh()->attendance_total);
        $this->assertSame(1, $service->offerings()->count());
        $this->assertEquals(600000.0, (float) $service->offerings()->sum('amount'));
    }
}
