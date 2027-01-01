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
        $this->getJson('/api/body-weights')->assertOk()->assertJsonPath('weights', []);

        $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => 28.4])->assertOk();
        $this->postJson('/api/body-weights', ['date' => '2027-01-03', 'weight' => 83])->assertOk();
        $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => 82.4])->assertOk();

        $this->getJson('/api/body-weights')->assertOk()->assertExactJson([
            'weights' => [['date' => '2027-01-03', 'weight' => 83], ['date' => '2027-01-10', 'weight' => 82.4]],
            'goal' => null,
            'goal_from' => null,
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
        $this->getJson('/api/body-weights')->assertJsonPath('weights', []);
    }

    public function test_weights_are_private_per_account(): void
    {
        $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => 82.4])->assertOk();

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/body-weights')->assertJsonPath('weights', []);
        $this->postJson('/api/body-weights', ['date' => '2027-01-10', 'weight' => 64])
            ->assertJsonPath('weights', [['date' => '2027-01-10', 'weight' => 64]]);

        $this->post('/logout');
        $this->getJson('/api/body-weights')->assertUnauthorized();
    }

    public function test_a_goal_remembers_the_weight_it_started_from(): void
    {
        $goal = fn ($kilos) => $this->postJson('/api/body-weights/goal', ['goal' => $kilos]);
        $weigh = fn ($date, $kilos) => $this->postJson('/api/body-weights', ['date' => $date, 'weight' => $kilos]);

        $goal(92)->assertOk()->assertJson(['goal' => 92, 'goal_from' => null]);
        $weigh('2027-01-03', 101.4)->assertJson(['goal' => 92, 'goal_from' => 101.4]);
        $weigh('2027-01-10', 91.5);
        $goal(92)->assertJson(['goal' => 92, 'goal_from' => 101.4]);
        $goal(95)->assertJson(['goal' => 95, 'goal_from' => 91.5]);
        $goal(null)->assertOk()->assertJson(['goal' => null, 'goal_from' => null])->assertJsonCount(2, 'weights');
    }

    public function test_a_goal_is_checked_and_private(): void
    {
        $this->postJson('/api/body-weights/goal', ['goal' => 92])->assertOk();
        foreach ([0, 9.2, 920, 'abc'] as $goal) {
            $this->postJson('/api/body-weights/goal', ['goal' => $goal])->assertJsonValidationErrors('goal');
        }
        $this->postJson('/api/body-weights/goal')->assertJsonValidationErrors('goal');
        $this->getJson('/api/body-weights')->assertJsonPath('goal', 92);

        $this->actingAs(User::factory()->create())->getJson('/api/body-weights')->assertJsonPath('goal', null);
    }
}
