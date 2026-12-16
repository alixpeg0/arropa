<?php

namespace Tests\Feature;

use App\Models\CampaignCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripExamplesTest extends TestCase
{
    use RefreshDatabase;

    public function test_samples_are_separate_from_real_campaigns_and_filterable(): void
    {
        $this->withoutVite();
        $this->seed();
        $this->get('/')->assertOk()
            ->assertViewHas('page', function ($page) {
                $p = $page['props'];
                $this->assertCount(3, $p['trips']);
                $this->assertCount(0, $p['campaigns']);
                $this->assertEquals(0, $p['stats']['collected']);
                $this->assertEquals(0, $p['stats']['contributions']);
                foreach ($p['trips'] as $t) {
                    $this->assertEquals($t['collected'], array_sum(array_column($t['contributions'], 'amount')));
                }
                return true;
            });
        $this->get('/campanas?q=graduacion')->assertOk()
            ->assertViewHas('page', fn ($page) => array_column($page['props']['trips'], 'slug') === ['oaxaca']);
        $health = CampaignCategory::where('name', 'Salud')->firstOrFail();
        $this->get('/campanas?category='.$health->id)->assertOk()
            ->assertViewHas('page', fn ($page) => $page['props']['trips'] === []);
        $this->assertDatabaseCount('campaign_contributions', 0);
    }
}