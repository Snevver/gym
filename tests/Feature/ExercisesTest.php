<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\GymLog;
use App\Models\TrainingScheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExercisesTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Exercise $squat;

    protected TrainingScheme $legs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->squat = Exercise::create(['user_id' => $this->user->id, 'name' => 'Squat', 'current_weight' => 100]);
        $this->legs = TrainingScheme::create(['user_id' => $this->user->id, 'name' => 'Legs']);
        $this->legs->exercises()->attach($this->squat, ['order' => 0]);
        $this->actingAs($this->user);
    }

    public function test_the_page_loads_only_when_logged_in(): void
    {
        $this->get('/exercises')->assertOk()->assertSee('data-page="GymLog"', false);
        $this->get('/exercises/1')->assertOk();
        $this->post('/logout');
        $this->get('/exercises')->assertRedirect('/inchecken');
    }

    public function test_renaming_keeps_the_weight_and_the_training_day(): void
    {
        $this->postJson("/api/exercises/{$this->squat->id}", ['name' => 'Hack squat'])->assertOk();

        $exercise = $this->legs->exercises()->sole();
        $this->assertSame($this->squat->id, $exercise->id);
        $this->assertSame('Hack squat', $exercise->name);
        $this->assertSame('100.00', $exercise->current_weight);
    }

    public function test_a_duplicate_name_is_refused_per_user(): void
    {
        $this->postJson('/api/exercises', ['name' => 'Squat'])->assertJsonValidationErrors('name');

        $other = $this->postJson('/api/exercises', ['name' => 'Leg press'])->assertCreated()->json('id');
        $this->postJson("/api/exercises/{$other}", ['name' => 'Squat'])->assertJsonValidationErrors('name');
        $this->postJson("/api/exercises/{$other}", ['name' => 'Leg press', 'current_weight' => 80])->assertOk();

        $this->actingAs(User::factory()->create())->postJson('/api/exercises', ['name' => 'Squat'])->assertCreated();
    }

    public function test_deleting_keeps_the_training_day_and_the_logged_days(): void
    {
        GymLog::create(['user_id' => $this->user->id, 'date' => '2026-12-28']);
        $press = Exercise::create(['user_id' => $this->user->id, 'name' => 'Leg press', 'current_weight' => 200]);
        $this->legs->exercises()->attach($press, ['order' => 1]);

        $this->deleteJson("/api/exercises/{$this->squat->id}")->assertOk();

        $this->assertSame(['Leg press'], $this->legs->exercises()->pluck('name')->all());
        $this->assertSame(1, GymLog::count());
    }

    public function test_someone_elses_exercise_cannot_be_changed_or_deleted(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson("/api/exercises/{$this->squat->id}", ['name' => 'Mine'])->assertForbidden();
        $this->deleteJson("/api/exercises/{$this->squat->id}")->assertForbidden();
        $this->assertSame('Squat', $this->squat->fresh()->name);
    }

    public function test_every_weight_change_is_saved_and_shown_per_month(): void
    {
        $this->travelTo('2027-01-10');
        $id = $this->postJson('/api/exercises', ['name' => 'Dumbbell press', 'current_weight' => 20, 'per_hand' => true])
            ->assertCreated()->assertJsonPath('per_hand', true)->json('id');
        $this->postJson("/api/exercises/{$id}/weight", ['current_weight' => 60])->assertOk();
        $this->postJson("/api/exercises/{$id}/weight", ['current_weight' => 22.5])->assertOk();
        $this->travelTo('2027-01-31');
        $this->postJson("/api/exercises/{$id}", ['current_weight' => 25])->assertOk();
        $this->travelTo('2027-03-31');
        $this->postJson("/api/exercises/{$id}/weight", ['current_weight' => 27.5])->assertOk();
        $this->postJson("/api/exercises/{$id}", ['name' => 'DB press'])->assertOk();

        $this->assertSame(['2027-01-10', '2027-01-31', '2027-03-31'], Exercise::find($id)->weights()->orderBy('date')->pluck('date')->all());
        $this->getJson("/api/exercises/{$id}")->assertOk()->assertJson([
            'name' => 'DB press',
            'current_weight' => '27.50',
            'per_hand' => true,
            'months' => [
                ['month' => '2027-01', 'weight' => 25],
                ['month' => '2027-02', 'weight' => 25],
                ['month' => '2027-03', 'weight' => 27.5],
            ],
        ])->assertJsonCount(3, 'months');
    }

    public function test_an_exercise_without_a_weight_has_no_graph_yet(): void
    {
        $id = $this->postJson('/api/exercises', ['name' => 'Dip'])->assertCreated()->assertJsonPath('per_hand', false)->json('id');

        $this->getJson("/api/exercises/{$id}")->assertOk()->assertJsonPath('months', []);
    }

    public function test_someone_elses_graph_is_private(): void
    {
        $this->actingAs(User::factory()->create())->getJson("/api/exercises/{$this->squat->id}")->assertForbidden();
    }

    public function test_the_migration_keeps_existing_weights_as_the_starting_point(): void
    {
        $migration = require database_path('migrations/2026_12_31_000000_create_exercise_weights_table.php');
        $migration->down();
        DB::table('exercises')->where('id', $this->squat->id)->update(['updated_at' => '2026-11-05 18:00:00']);
        DB::table('exercises')->insert(['user_id' => $this->user->id, 'name' => 'Dip', 'current_weight' => 0]);
        $migration->up();

        $row = DB::table('exercise_weights')->sole();
        $this->assertSame([$this->squat->id, '2026-11-05', 100.0], [$row->exercise_id, $row->date, (float) $row->weight]);
        $this->assertSame('100.00', $this->squat->fresh()->current_weight);
        $this->assertFalse($this->squat->fresh()->per_hand);
    }
}
