<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_switch_language_between_swahili_and_english(): void
    {
        $admin = User::factory()->nationalAdmin()->create();

        // Default Swahili
        $this->actingAs($admin)->get(route('organization.dashboard'))
            ->assertOk()->assertSee('Dashibodi ya Usimamizi wa Muundo wa Taifa');

        // Switch to English
        $this->actingAs($admin)->get(route('locale.switch', 'en'))
            ->assertRedirect();

        $this->actingAs($admin)->get(route('organization.dashboard'))
            ->assertOk()->assertSee('National Organizational Management Dashboard');

        // Switch back to Swahili
        $this->actingAs($admin)->get(route('locale.switch', 'sw'))
            ->assertRedirect();

        $this->actingAs($admin)->get(route('organization.dashboard'))
            ->assertOk()->assertSee('Dashibodi ya Usimamizi wa Muundo wa Taifa');
    }
}
