<?php

namespace Tests\Feature;

use App\Models\ChurchService;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Member;
use App\Models\OrganizationalDepartment;
use App\Models\OrganizationalRegistrationDocument;
use App\Models\Tawi;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_form_filters_departments_by_unit_and_rejects_mismatched_department(): void
    {
        [$d1, $d2] = Diocese::factory()->count(2)->create();
        $j1 = Jimbo::factory()->create(['diocese_id' => $d1->id]);

        $dioceseUser = User::factory()->dioceseAdmin($d1)->create();

        $ownDept = OrganizationalDepartment::create([
            'level' => 'diocese',
            'departmentable_type' => 'diocese',
            'departmentable_id' => $d1->id,
            'name' => 'Idara ya Uinjilisti Dayosisi',
            'is_active' => true,
        ]);
        $otherDioceseDept = OrganizationalDepartment::create([
            'level' => 'diocese',
            'departmentable_type' => 'diocese',
            'departmentable_id' => $d2->id,
            'name' => 'Idara ya Dayosisi Nyingine',
            'is_active' => true,
        ]);
        $jimboDept = OrganizationalDepartment::create([
            'level' => 'jimbo',
            'departmentable_type' => 'jimbo',
            'departmentable_id' => $j1->id,
            'name' => 'Idara ya Vijana Jimbo',
            'is_active' => true,
        ]);

        $this->actingAs($dioceseUser)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertSee('Idara ya Uinjilisti Dayosisi')
            ->assertDontSee('Idara ya Dayosisi Nyingine')
            ->assertDontSee('Idara ya Vijana Jimbo');

        // Cannot attach a Jimbo department to a Diocese project
        $this->actingAs($dioceseUser)->post(route('projects.store'), [
            'level' => 'diocese',
            'department_id' => $jimboDept->id,
            'name' => 'Mradi Haramu',
            'status' => 'active',
        ])->assertSessionHasErrors('department_id');

        // Attaching own Diocese department succeeds
        $this->actingAs($dioceseUser)->post(route('projects.store'), [
            'level' => 'diocese',
            'department_id' => $ownDept->id,
            'name' => 'Mradi Halali wa Dayosisi',
            'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('organizational_projects', [
            'name' => 'Mradi Halali wa Dayosisi',
            'department_id' => $ownDept->id,
        ]);
    }

    public function test_document_can_be_viewed_inline_in_scope_and_blocked_out_of_scope(): void
    {
        Storage::fake(DocumentService::DISK);

        $d1 = Diocese::factory()->create();
        $d2 = Diocese::factory()->create();
        $national = User::factory()->nationalAdmin()->create();
        $user1 = User::factory()->dioceseAdmin($d1)->create();
        $user2 = User::factory()->dioceseAdmin($d2)->create();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('cheti.png', $pngBytes);

        $this->actingAs($national)->post(route('documents.store', ['diocese', $d1->id]), [
            'document_type' => 'registration_certificate',
            'title' => 'Cheti cha Dayosisi',
            'document' => $file,
        ])->assertRedirect();

        $doc = OrganizationalRegistrationDocument::query()->firstOrFail();

        $this->actingAs($user1)
            ->get(route('dioceses.show', $d1))
            ->assertOk()
            ->assertSee('Cheti cha Dayosisi')
            ->assertSee('👁️ Angalia');

        $response = $this->actingAs($user1)->get(route('documents.view', $doc));
        $response->assertOk();
        $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));

        $this->actingAs($user2)->get(route('documents.view', $doc))->assertForbidden();
    }

    public function test_member_registration_generates_diocese_jimbo_card_number_and_saves_extended_profile(): void
    {
        $diocese = Diocese::factory()->create(['code' => 'KMT-DAY-001', 'name' => 'Dayosisi ya Kaskazini Arusha']);
        $jimbo = Jimbo::factory()->create(['diocese_id' => $diocese->id, 'code' => 'KMT-JMB-0001', 'name' => 'Jimbo la Arusha']);
        $tawi = Tawi::factory()->create(['jimbo_id' => $jimbo->id, 'name' => 'Tawi la Sekei']);
        $admin = User::factory()->tawiAdmin($tawi)->create();

        $this->actingAs($admin)->post(route('members.store'), [
            'tawi_id' => $tawi->id,
            'first_name' => 'Daniel',
            'last_name' => 'Mushi',
            'gender' => 'male',
            'phone' => '0712000111',
            'membership_origin' => 'other',
            'membership_origin_other' => 'Amehamia kikazi kutoka Musoma',
            'skills' => 'Mhandisi wa Ujenzi',
            'employment_status' => 'employed',
        ])->assertRedirect();

        $first = Member::query()->where('first_name', 'Daniel')->firstOrFail();
        $this->assertSame('D01-J01-0001', $first->membership_number);
        $this->assertSame('other', $first->membership_origin);
        $this->assertSame('Amehamia kikazi kutoka Musoma', $first->membership_origin_other);
        $this->assertSame('Mhandisi wa Ujenzi', $first->skills);
        $this->assertSame('employed', $first->employment_status);

        // Second member in same Diocese/Jimbo increments to D01-J01-0002
        $this->actingAs($admin)->post(route('members.store'), [
            'tawi_id' => $tawi->id,
            'first_name' => 'Esther',
            'last_name' => 'Nnko',
            'gender' => 'female',
            'membership_origin' => 'baptized',
            'skills' => 'Mhasibu',
            'employment_status' => 'self_employed',
        ])->assertRedirect();

        $second = Member::query()->where('first_name', 'Esther')->firstOrFail();
        $this->assertSame('D01-J01-0002', $second->membership_number);

        $this->actingAs($admin)
            ->get(route('members.index'))
            ->assertOk()
            ->assertSee('D01-J01-0001')
            ->assertSee('D01-J01-0002')
            ->assertSee('Mhandisi wa Ujenzi')
            ->assertSee('Ameajiriwa');
    }

    public function test_church_service_records_people_synced_to_members_and_enforces_photo_limits(): void
    {
        Storage::fake(DocumentService::DISK);

        $diocese = Diocese::factory()->create(['code' => 'KMT-DAY-001']);
        $jimbo = Jimbo::factory()->create(['diocese_id' => $diocese->id, 'code' => 'KMT-JMB-0001']);
        $tawi = Tawi::factory()->create(['jimbo_id' => $jimbo->id]);
        $admin = User::factory()->tawiAdmin($tawi)->create();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        // 1. Reject photo > 300KB
        $oversized = UploadedFile::fake()->createWithContent('big.png', $pngBytes.str_repeat("\0", 320 * 1024));
        $this->actingAs($admin)->post(route('services.store'), [
            'level' => 'tawi',
            'tawi_id' => $tawi->id,
            'service_date' => '2026-12-13',
            'service_name' => 'Ibada ya Jumapili',
            'photos' => [$oversized],
        ])->assertSessionHasErrors('photos.0');

        // 2. Reject more than 3 photos
        $p1 = UploadedFile::fake()->createWithContent('p1.png', $pngBytes);
        $p2 = UploadedFile::fake()->createWithContent('p2.png', $pngBytes);
        $p3 = UploadedFile::fake()->createWithContent('p3.png', $pngBytes);
        $p4 = UploadedFile::fake()->createWithContent('p4.png', $pngBytes);
        $this->actingAs($admin)->post(route('services.store'), [
            'level' => 'tawi',
            'tawi_id' => $tawi->id,
            'service_date' => '2026-12-13',
            'service_name' => 'Ibada ya Jumapili',
            'photos' => [$p1, $p2, $p3, $p4],
        ])->assertSessionHasErrors('photos');

        // 3. Reject non-image file
        $pdf = UploadedFile::fake()->createWithContent('doc.pdf', "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n");
        $this->actingAs($admin)->post(route('services.store'), [
            'level' => 'tawi',
            'tawi_id' => $tawi->id,
            'service_date' => '2026-12-13',
            'service_name' => 'Ibada ya Jumapili',
            'photos' => [$pdf],
        ])->assertSessionHasErrors('photos.0');

        // 4. Valid service with visitor + baptized + welcomed + 2 small photos with captions
        $photoA = UploadedFile::fake()->createWithContent('batizo.png', $pngBytes);
        $photoB = UploadedFile::fake()->createWithContent('kwaya.png', $pngBytes);

        $this->actingAs($admin)->post(route('services.store'), [
            'level' => 'tawi',
            'tawi_id' => $tawi->id,
            'service_date' => '2026-12-13',
            'service_name' => 'Ibada ya Jumapili',
            'attendance_adults' => 80,
            'attendance_children' => 20,
            'offerings' => [
                ['offering_type' => 'Sadaka ya Kawaida', 'amount' => 100000, 'notes' => ''],
            ],
            'people' => [
                ['category' => 'visitor', 'first_name' => 'Amani', 'last_name' => 'Lema', 'gender' => 'male', 'phone' => '0711111111', 'origin' => 'KMT Dodoma'],
                ['category' => 'baptized', 'first_name' => 'Rehema', 'last_name' => 'Juma', 'gender' => 'female', 'phone' => '0722222222', 'origin' => 'Darasa la Ubatizo'],
                ['category' => 'welcomed', 'first_name' => 'Musa', 'last_name' => 'Kileo', 'gender' => 'male', 'phone' => '0733333333', 'origin' => 'Kanisa la Moravian'],
            ],
            'photos' => [$photoA, $photoB],
            'photo_captions' => ['Ubatizo wa washirika wapya', 'Kwaya ya Vijana ikihudumu'],
        ])->assertRedirect();

        $service = ChurchService::query()->firstOrFail();
        $this->assertCount(3, $service->people);
        $this->assertCount(2, $service->photos);

        // Synced automatically to Members table with D01-J01-0001..0003
        $this->assertDatabaseHas('members', ['first_name' => 'Amani', 'last_name' => 'Lema', 'membership_number' => 'D01-J01-0001', 'membership_origin' => 'visitor']);
        $this->assertDatabaseHas('members', ['first_name' => 'Rehema', 'last_name' => 'Juma', 'membership_number' => 'D01-J01-0002', 'membership_origin' => 'baptized']);
        $this->assertDatabaseHas('members', ['first_name' => 'Musa', 'last_name' => 'Kileo', 'membership_number' => 'D01-J01-0003', 'membership_origin' => 'welcomed_other_church']);

        // Show page renders people, captions, and inline photo preview route works
        $firstPhoto = $service->photos->first();
        $this->actingAs($admin)
            ->get(route('services.show', $service))
            ->assertOk()
            ->assertSee('Amani Lema')
            ->assertSee('Rehema Juma')
            ->assertSee('Musa Kileo')
            ->assertSee('Ubatizo wa washirika wapya')
            ->assertSee(route('services.photos.view', [$service, $firstPhoto]));

        $photoRes = $this->actingAs($admin)->get(route('services.photos.view', [$service, $firstPhoto]));
        $photoRes->assertOk();
        $this->assertStringStartsWith('inline', (string) $photoRes->headers->get('Content-Disposition'));
    }

    public function test_login_and_password_pages_include_show_password_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('togglePasswordVisibility', false);

        $user = User::factory()->superAdmin()->create(['has_custom_password' => true]);
        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('togglePasswordVisibility', false);
    }
}
