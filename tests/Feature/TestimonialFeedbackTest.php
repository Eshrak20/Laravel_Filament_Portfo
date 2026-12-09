<?php

namespace Tests\Feature;

use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Schemas\TestimonialForm;
use App\Models\Testimonial;
use Filament\Schemas\Schema;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TestimonialFeedbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            '2026_01_02_123152_create_testimonials_table.php',
            '2026_01_29_144344_add_company_fields_to_testimonials_table.php',
            '2026_01_29_145105_add_company_image_to_testimonials_table.php',
            '2026_12_07_000000_add_customer_feedback_to_testimonials_table.php',
            '2026_12_08_000004_add_image_folder_key_to_testimonials_table.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }

        config([
            'cloudinary.folder_mode' => 'dynamic',
            'cloudinary.cloud_name' => 'test-account',
            'cloudinary.api_key' => 'test-key',
            'cloudinary.api_secret' => 'test-secret',
        ]);

        Http::preventStrayRequests();
    }

    public function test_customer_uploads_six_photos_and_feedback_stays_pending_until_published(): void
    {
        $images = array_map(fn (int $index) => UploadedFile::fake()->image("photo-{$index}.png"), range(1, 6));
        Http::fake(['https://api.cloudinary.com/*/image/upload' => function (Request $request) {
            $parameters = array_column($request->data(), 'contents', 'name');

            return Http::response([
                'secure_url' => "https://res.cloudinary.com/test-account/image/upload/v1/{$parameters['public_id']}.png",
            ]);
        }]);

        $response = $this->post('/api/testimonials', [
            'name' => 'Customer',
            'star' => 4,
            'description' => 'Great work.',
            'images' => $images,
            'is_published' => true,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('data.status', 'pending');
        Http::assertSentCount(6);
        $this->getJson('/api/testimonials')->assertOk()->assertJsonCount(0, 'data');

        $testimonial = Testimonial::findOrFail($response->json('data.id'));
        $this->assertCount(6, $testimonial->images);
        $directory = $testimonial->imageDirectory() . '/review-images';
        $this->assertNotNull($testimonial->image_folder_key);
        foreach (Http::recorded() as [$request]) {
            $parameters = array_column($request->data(), 'contents', 'name');
            $this->assertSame($directory, $parameters['asset_folder']);
            $this->assertStringStartsWith($directory . '/', $parameters['public_id']);
        }
        $testimonial->update(['is_published' => true]);

        $this->getJson('/api/testimonials')->assertOk()
            ->assertJsonPath('data.0.star', 4)
            ->assertJsonPath('data.0.images.0', $testimonial->images[0]);
    }

    public function test_filament_uses_profile_company_and_review_subfolders(): void
    {
        $page = new CreateTestimonial;
        $page->imageFolderKey = '01k5gqj4yjgkk5vg7fb8fpytnh';
        $schema = TestimonialForm::configure(Schema::make($page)->model(Testimonial::class));

        $newDirectory = 'testimonials/testimonial-' . $page->imageFolderKey;
        $saved = Testimonial::create(['name' => 'New', 'star' => 5, 'image_folder_key' => $page->imageFolderKey]);
        $legacy = Testimonial::create(['name' => 'Existing', 'star' => 5]);

        foreach (['image' => 'profile', 'company_image' => 'company', 'images' => 'review-images'] as $field => $folder) {
            $schema->model(Testimonial::class);
            $component = $schema->getComponentByStatePath($field);
            $this->assertSame("$newDirectory/$folder", $component->getDirectory());

            $schema->model($saved);
            $this->assertSame("$newDirectory/$folder", $component->getDirectory());

            $schema->model($legacy);
            $this->assertSame("testimonials/testimonial-{$legacy->id}/$folder", $component->getDirectory());
        }
    }

    public function test_submission_rejects_invalid_ratings_file_types_and_more_than_six_photos(): void
    {
        $this->post('/api/testimonials', [
            'name' => 'Customer',
            'star' => 6,
            'description' => 'Feedback',
            'images' => array_map(fn () => UploadedFile::fake()->create('notes.txt'), range(1, 7)),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors([
            'star', 'images', 'images.0',
        ]);

        $this->assertDatabaseCount('testimonials', 0);
        Http::assertNothingSent();
    }

    public function test_a_failed_upload_does_not_save_partial_feedback(): void
    {
        $uploads = 0;
        Http::fake(function (Request $request) use (&$uploads) {
            if (str_ends_with($request->url(), '/image/destroy')) {
                return Http::response(['result' => 'ok']);
            }

            return ++$uploads === 1
                ? Http::response(['secure_url' => 'https://res.cloudinary.com/test-account/image/upload/v1/first.png'])
                : Http::response([], 503);
        });

        $this->post('/api/testimonials', [
            'name' => 'Customer',
            'star' => 3,
            'description' => 'Feedback',
            'images' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.png')],
        ], ['Accept' => 'application/json'])->assertServerError();

        $this->assertDatabaseCount('testimonials', 0);
        Http::assertSentCount(4);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/image/destroy'));
    }

    public function test_listing_sorts_and_filters_only_published_testimonials(): void
    {
        $oldest = Testimonial::create(['name' => 'First', 'star' => 4]);
        $highest = Testimonial::create(['name' => 'Second', 'star' => 5]);
        $newest = Testimonial::create(['name' => 'Third', 'star' => 1]);
        Testimonial::create(['name' => 'Pending', 'star' => 5, 'is_published' => false]);

        foreach ([
            'newest' => $newest->id,
            'oldest' => $oldest->id,
            'highest_rated' => $highest->id,
            'lowest_rated' => $newest->id,
        ] as $sort => $firstId) {
            $this->getJson("/api/testimonials?sort={$sort}")->assertOk()
                ->assertJsonCount(3, 'data')->assertJsonPath('data.0.id', $firstId);
        }

        $this->getJson('/api/testimonials?star=5&per_page=1')->assertOk()
            ->assertJsonPath('data.0.id', $highest->id)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/testimonials?sort=unknown')->assertUnprocessable();
    }

    public function test_feedback_photos_are_cleaned_up_when_removed_or_the_testimonial_is_deleted(): void
    {
        Http::fake([
            'https://api.cloudinary.com/*/image/destroy' => Http::response(['result' => 'ok']),
            'https://api.cloudinary.com/*/folders/*' => Http::response(),
        ]);
        $testimonial = Testimonial::create(['name' => 'Customer']);
        $folder = $testimonial->imageDirectory();
        $base = "https://res.cloudinary.com/test-account/image/upload/v1/{$folder}/review-images/";

        $testimonial->update(['images' => [$base . 'first.png', $base . 'second.png']]);
        $testimonial->update(['images' => [$base . 'second.png']]);

        Http::assertSentCount(1);

        $connection = $testimonial->getConnection();
        $connection->beginTransaction();
        $testimonial->delete();

        Http::assertSentCount(1);

        $connection->commit();

        Http::assertSentCount(3);
        [$removed, $deleted, $folderDeletion] = Http::recorded()->map(fn (array $pair) => $pair[0]);

        $this->assertSame($folder . '/review-images/first', $removed['public_id']);
        $this->assertSame($folder . '/review-images/second', $deleted['public_id']);
        $this->assertSame('DELETE', $folderDeletion->method());
        $this->assertSame("https://api.cloudinary.com/v1_1/test-account/folders/{$folder}", $folderDeletion->url());
    }
}
