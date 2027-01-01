<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BodyWeightsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-10');
        $this->actingAs(User::factory()->create());
    }

    public function test_weights_are_listed_by_date_and_the_last_one_of_a_day_counts(): void
    {
        $this->getJson('/api/body-weights')->assertOk()->assertExactJson([]);

        $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => 28.4])->assertOk();
        $this->postJson('/api/body-weights', ['date' => '2027-01-03', 'weight' => 83])->assertOk();
        $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => 82.4])->assertOk();

        $this->getJson('/api/body-weights')->assertOk()->assertExactJson([
            ['date' => '2027-01-03', 'weight' => 83],
            ['date' => '2027-01-10', 'weight' => 82.4],
        ]);
    }

    public function test_impossible_weights_and_dates_are_refused(): void
    {
        foreach ([null, 'abc', 8.24, 824] as $weight) {
            $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => $weight])->assertJsonValidationErrors('weight');
        }
        foreach ([null, '10-01-2027', '2027-01-12'] as $date) {
            $this->postJson('/api/body-weights', ['date' => $date, 'weight' => 82])->assertJsonValidationErrors('date');
        }
        $this->getJson('/api/body-weights')->assertExactJson([]);
    }

    public function test_weights_are_private_per_account(): void
    {
        $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => 82.4])->assertOk();

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/body-weights')->assertExactJson([]);
        $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => 64])
            ->assertExactJson([['date' => '2027-01-10', 'weight' => 64]]);

        $this->post('/logout');
        $this->getJson('/api/body-weights')->assertUnauthorized();
    }
}
