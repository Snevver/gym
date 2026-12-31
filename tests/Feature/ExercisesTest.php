<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\GymLog;
use App\Models\TrainingScheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
