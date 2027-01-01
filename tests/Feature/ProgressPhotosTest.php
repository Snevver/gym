<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProgressPhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2027-02-10');
        $this->actingAs(User::factory()->create());
    }

    private function upload(string $date, ?UploadedFile $photo = null): TestResponse
    {
        return $this->postJson('/api/progress-photos', [
            'date' => $date,
            'photo' => $photo ?? UploadedFile::fake()->image('photo.jpg', 30, 40),
        ]);
    }

    public function test_photos_are_listed_by_month_and_a_new_one_replaces_that_month(): void
    {
        $this->getJson('/api/progress-photos')->assertOk()->assertExactJson([]);

        $first = $this->upload('2027-02-01')->assertOk()->json('0.id');
        $this->upload('2027-01-05')->assertOk();
        $photos = $this->upload('2027-02-10')->assertOk()->json();

        $this->assertSame(['2027-01-05', '2027-02-10'], array_column($photos, 'date'));
        $this->assertNotContains($first, array_column($photos, 'id'));
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_the_owner_can_see_and_delete_a_photo(): void
    {
        $id = $this->upload('2027-02-10')->json('0.id');

        $response = $this->get("/api/progress-photos/$id")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->deleteJson("/api/progress-photos/$id")->assertOk()->assertExactJson([]);
        $this->getJson("/api/progress-photos/$id")->assertNotFound();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_photos_are_private_per_account(): void
    {
        $id = $this->upload('2027-02-10')->json('0.id');

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/progress-photos')->assertExactJson([]);
        $this->getJson("/api/progress-photos/$id")->assertNotFound();
        $this->deleteJson("/api/progress-photos/$id")->assertNotFound();
        $this->upload('2027-02-10')->assertOk()->assertJsonCount(1);
        $this->assertCount(2, Storage::disk('local')->allFiles());

        $this->post('/logout');
        $this->getJson("/api/progress-photos/$id")->assertUnauthorized();
        $this->get("/api/progress-photos/$id")->assertRedirect('/inchecken');
        $this->upload('2027-02-10')->assertUnauthorized();
    }

    public function test_other_files_and_dates_are_refused(): void
    {
        $this->upload('2027-02-10', UploadedFile::fake()->create('photo.jpg', 10, 'text/html'))->assertJsonValidationErrors('photo');
        $this->upload('2027-02-10', UploadedFile::fake()->image('photo.png'))->assertJsonValidationErrors('photo');
        $this->upload('2027-02-10', UploadedFile::fake()->image('photo.jpg')->size(3000))->assertJsonValidationErrors('photo');
        $this->upload('2027-02-12')->assertJsonValidationErrors('date');
        $this->upload('10-02-2027')->assertJsonValidationErrors('date');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
