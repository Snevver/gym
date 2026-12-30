<?php

namespace Tests\Feature;

use App\Mail\InviteMail;
use App\Mail\PasswordResetMail;
use App\Models\Exercise;
use App\Models\GymLog;
use App\Models\TrainingScheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccountsTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.admin.email' => 'owner@example.com']);
        // Like the live account: made before invites existed, so never verified.
        $this->owner = User::factory()->unverified()->create(['email' => 'owner@example.com']);
    }

    /** Invites someone as the owner, logs out and returns the token from the mail. */
    protected function invite(string $email): string
    {
        Mail::fake();
        $this->actingAs($this->owner)->postJson('/api/invites', ['email' => $email])->assertOk();
        $this->post('/logout');

        $url = Mail::sent(InviteMail::class, fn ($mail) => $mail->hasTo(strtolower($email)))->sole()->url;
        $this->get($url)->assertOk()->assertSee('data-page="ResetPassword"', false);

        return basename(parse_url($url, PHP_URL_PATH));
    }

    protected function choosePassword(string $email, string $token, string $password = 'new-password')
    {
        return $this->postJson('/inchecken/reset-password', [
            'email' => $email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password,
        ]);
    }

    public function test_existing_owner_logs_in_with_the_same_password_and_keeps_all_data(): void
    {
        $exercise = Exercise::create(['user_id' => $this->owner->id, 'name' => 'Squat', 'current_weight' => 100]);
        $scheme = TrainingScheme::create(['user_id' => $this->owner->id, 'name' => 'Legs']);
        $scheme->exercises()->attach($exercise, ['order' => 0]);
        GymLog::create(['user_id' => $this->owner->id, 'date' => '2026-12-28']);
        $tables = ['exercises', 'training_schemes', 'exercise_training_scheme', 'gym_logs'];
        $before = array_map(fn ($table) => DB::table($table)->get()->toJson(), $tables);

        $this->choosePassword('friend@example.com', $this->invite('friend@example.com'))->assertOk();
        $this->getJson('/api/training-schemes')->assertOk()->assertExactJson([]);
        $this->post('/logout');

        $this->postJson('/login', ['email' => 'owner@example.com', 'password' => 'password'])->assertOk();
        $this->assertAuthenticatedAs($this->owner);
        $this->getJson('/api/training-schemes')->assertJsonPath('0.name', 'Legs')->assertJsonPath('0.exercises.0.name', 'Squat');
        $this->getJson('/api/gym-logs?year=2026&month=12')->assertExactJson(['2026-12-28']);
        $this->assertSame($before, array_map(fn ($table) => DB::table($table)->get()->toJson(), $tables));
    }

    public function test_owner_moves_to_a_new_admin_email_with_the_same_password_and_data(): void
    {
        GymLog::create(['user_id' => $this->owner->id, 'date' => '2026-12-28']);
        $password = $this->owner->password;
        config(['services.admin.email' => 'New@example.com']);

        $this->postJson('/login', ['email' => 'other@example.com', 'password' => 'password'])->assertUnprocessable();
        $this->assertSame('owner@example.com', $this->owner->fresh()->email);

        $this->postJson('/login', ['email' => 'new@example.com', 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/login', ['email' => 'new@example.com', 'password' => 'password'])->assertOk();

        $this->assertAuthenticatedAs($this->owner);
        $this->assertSame([1, 'new@example.com', $password], [User::count(), $this->owner->fresh()->email, $this->owner->fresh()->password]);
        $this->getJson('/api/gym-logs?year=2026&month=12')->assertExactJson(['2026-12-28']);
        $this->get('/account')->assertSee('canInvite&quot;:true', false);
    }

    public function test_a_new_admin_email_can_ask_for_a_reset_link(): void
    {
        Mail::fake();
        config(['services.admin.email' => 'new@example.com']);

        $this->postJson('/inchecken/reset-password/request', ['email' => 'new@example.com'])->assertOk();

        Mail::assertSent(PasswordResetMail::class, fn ($mail) => $mail->hasTo('new@example.com'));
        $this->assertSame('new@example.com', $this->owner->fresh()->email);
    }

    public function test_a_new_admin_email_never_takes_over_when_there_are_several_accounts(): void
    {
        User::factory()->create(['email' => 'friend@example.com']);
        config(['services.admin.email' => 'new@example.com']);

        $this->postJson('/login', ['email' => 'new@example.com', 'password' => 'password'])->assertUnprocessable();
        $this->assertSame(['friend@example.com', 'owner@example.com'], User::orderBy('email')->pluck('email')->all());
    }

    public function test_invited_person_chooses_a_password_once_and_can_log_in(): void
    {
        $token = $this->invite('Friend@Example.com');
        $friend = User::where('email', 'friend@example.com')->sole();

        $this->choosePassword('friend@example.com', $token)->assertOk()->assertJson(['redirect' => '/']);
        $this->assertAuthenticatedAs($friend);
        $this->post('/logout');

        $this->choosePassword('friend@example.com', $token, 'another-password')->assertUnprocessable();
        $this->postJson('/login', ['email' => 'friend@example.com', 'password' => 'another-password'])->assertUnprocessable();
        $this->postJson('/login', ['email' => 'friend@example.com', 'password' => 'new-password'])->assertOk();
    }

    public function test_invite_link_works_for_a_week_and_a_reset_link_for_an_hour(): void
    {
        $token = $this->invite('friend@example.com');
        $this->travel(6)->days();
        $this->choosePassword('friend@example.com', $token)->assertOk();
        $this->post('/logout');

        $late = $this->invite('late@example.com');
        $this->travel(8)->days();
        $this->choosePassword('late@example.com', $late)->assertUnprocessable();

        foreach (['friend@example.com', 'owner@example.com'] as $email) {
            Mail::fake();
            $this->postJson('/inchecken/reset-password/request', ['email' => $email])->assertOk();
            $url = Mail::sent(PasswordResetMail::class)->sole()->url;
            $this->travel(61)->minutes();
            $this->choosePassword($email, basename(parse_url($url, PHP_URL_PATH)))->assertUnprocessable();
        }
    }

    public function test_a_link_only_works_for_its_own_account(): void
    {
        $token = $this->invite('friend@example.com');

        $this->choosePassword('owner@example.com', $token)->assertUnprocessable();
        $this->postJson('/login', ['email' => 'owner@example.com', 'password' => 'password'])->assertOk();
    }

    public function test_inviting_again_replaces_the_link_but_never_touches_an_active_account(): void
    {
        $old = $this->invite('friend@example.com');
        $new = $this->invite('friend@example.com');
        $this->assertSame(2, User::count());
        $this->choosePassword('friend@example.com', $old)->assertUnprocessable();
        $this->choosePassword('friend@example.com', $new)->assertOk();

        Mail::fake();
        foreach (['friend@example.com', 'owner@example.com', 'not-an-address'] as $email) {
            $this->actingAs($this->owner)->postJson('/api/invites', ['email' => $email])->assertUnprocessable();
        }
        Mail::assertNothingSent();
    }

    public function test_only_the_owner_can_invite(): void
    {
        Mail::fake();
        $this->postJson('/api/invites', ['email' => 'x@example.com'])->assertUnauthorized();
        $this->actingAs($this->owner)->get('/account')->assertSee('canInvite&quot;:true', false);

        $this->actingAs(User::factory()->create())->postJson('/api/invites', ['email' => 'x@example.com'])->assertForbidden();
        $this->get('/account')->assertSee('canInvite&quot;:false', false);
        Mail::assertNothingSent();
    }

    public function test_no_account_is_left_behind_when_the_mail_fails(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        $this->actingAs($this->owner)->postJson('/api/invites', ['email' => 'friend@example.com'])->assertServerError();
        $this->assertSame(1, User::count());
    }

    public function test_reset_request_does_not_reveal_whether_an_account_exists(): void
    {
        Mail::fake();
        $known = $this->postJson('/inchecken/reset-password/request', ['email' => 'owner@example.com'])->assertOk();
        $unknown = $this->postJson('/inchecken/reset-password/request', ['email' => 'nobody@example.com'])->assertOk();

        $this->assertSame($known->getContent(), $unknown->getContent());
        Mail::assertSentCount(1);
        $this->assertSame(1, User::count());
    }

    public function test_accounts_cannot_see_or_change_each_others_data(): void
    {
        $exercise = Exercise::create(['user_id' => $this->owner->id, 'name' => 'Squat', 'current_weight' => 100]);
        $scheme = TrainingScheme::create(['user_id' => $this->owner->id, 'name' => 'Legs']);
        $scheme->exercises()->attach($exercise, ['order' => 0]);
        GymLog::create(['user_id' => $this->owner->id, 'date' => '2026-12-28']);

        $friend = User::factory()->create();
        $own = TrainingScheme::create(['user_id' => $friend->id, 'name' => 'Push']);
        $this->actingAs($friend);

        $this->getJson('/api/exercises')->assertExactJson([]);
        $this->getJson('/api/gym-logs?year=2026&month=12')->assertExactJson([]);
        $this->getJson('/api/gym-logs/stats')->assertJson(['total_workouts' => 0]);
        $this->getJson('/api/training-schemes')->assertJsonCount(1);

        $this->postJson("/api/exercises/{$exercise->id}", ['name' => 'x'])->assertForbidden();
        $this->postJson("/api/exercises/{$exercise->id}/weight", ['current_weight' => 1])->assertForbidden();
        $this->deleteJson("/api/exercises/{$exercise->id}")->assertForbidden();
        $this->postJson("/api/training-schemes/{$scheme->id}", ['name' => 'x'])->assertForbidden();
        $this->deleteJson("/api/training-schemes/{$scheme->id}")->assertForbidden();
        $this->deleteJson("/api/training-schemes/{$scheme->id}/exercises/{$exercise->id}")->assertForbidden();
        $this->postJson("/api/training-schemes/{$own->id}/exercises", ['exercise_id' => $exercise->id])->assertForbidden();
        $this->postJson('/api/training-schemes/reorder', ['ordered_ids' => [$own->id, $scheme->id]])->assertOk();
        $this->assertSame(0, (int) DB::table('training_schemes')->where('id', $scheme->id)->value('order'));

        // Same day and same exercise name are fine in two accounts.
        $this->postJson('/api/gym-logs/toggle', ['date' => '2026-12-28'])->assertJson(['status' => 'added']);
        $this->postJson('/api/exercises', ['name' => 'Squat'])->assertSuccessful();
        $this->assertSame('100.00', $exercise->fresh()->current_weight);
        $this->assertSame(1, GymLog::forUser($this->owner->id)->count());
    }

    public function test_opening_the_login_page_does_not_use_up_login_attempts(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->get('/inchecken')->assertOk();
        }
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['email' => 'owner@example.com', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/login', ['email' => 'owner@example.com', 'password' => 'password'])->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->postJson('/login', ['email' => 'owner@example.com', 'password' => 'password'])->assertOk();
    }
}
