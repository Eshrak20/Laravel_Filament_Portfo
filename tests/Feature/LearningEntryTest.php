<?php

namespace Tests\Feature;

use App\Filament\Resources\CoursesAndCertifications\Pages\CreateLearningEntry;
use App\Filament\Resources\CoursesAndCertifications\Pages\EditLearningEntry;
use App\Models\LearningEntry;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class LearningEntryTest extends TestCase
{
    public function test_filament_accepts_name_only_and_exposes_optional_media_through_the_api(): void
    {
        (require database_path('migrations/2026_12_08_000000_create_learning_entries_table.php'))->up();

        (require database_path('migrations/2026_12_08_000001_make_learning_entry_media_optional.php'))->up();

        (require database_path('migrations/2025_12_19_151440_create_projects_table.php'))->up();
        (require database_path('migrations/2026_12_08_000003_add_image_folder_keys_to_projects_and_learning_entries.php'))->up();

        config([
            'cloudinary.cloud_name' => 'test-account',
            'cloudinary.api_key' => 'test-key',
            'cloudinary.api_secret' => 'test-secret',
        ]);

        $image = 'https://res.cloudinary.com/test-account/image/upload/v1/learning/images/course.png';
        Http::preventStrayRequests();
        Http::fake(['https://api.cloudinary.com/*/image/upload' => Http::response(['secure_url' => $image])]);

        $this->actingAs(new User(['is_active' => true, 'role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateLearningEntry::class)
            ->call('create')
            ->assertHasFormErrors(['title' => 'required']);

        Livewire::test(CreateLearningEntry::class)
            ->fillForm(['title' => 'Invalid video', 'video_url' => '<iframe src="javascript:alert(1)"></iframe>'])
            ->call('create')
            ->assertHasFormErrors(['video_url']);

        Livewire::test(CreateLearningEntry::class)
            ->fillForm(['title' => 'Intro', 'type' => null, 'sort_order' => null])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->getJson('/api/courses-and-certifications/intro')
            ->assertOk()
            ->assertJsonPath('data.type', 'course')
            ->assertJsonPath('data.sort_order', 1)
            ->assertJsonPath('data.image', null)
            ->assertJsonPath('data.video_url', null);

        Livewire::test(CreateLearningEntry::class)
            ->fillForm([
                'title' => 'Laravel',
                'type' => 'course',
                'video_url' => '<iframe src="https://example.com/lesson" allowfullscreen></iframe>',
            ])
            ->set('data.image', [UploadedFile::fake()->image('course.png')])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $entry = LearningEntry::where('slug', 'laravel')->firstOrFail();

        Livewire::test(EditLearningEntry::class, ['record' => $entry->getKey()])
            ->fillForm(['provider' => 'Example Academy'])
            ->call('save')
            ->assertHasNoFormErrors();

        Http::assertSentCount(1);

        $this->getJson('/api/courses-and-certifications?type=course')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.image', $image);
        $this->getJson('/api/courses-and-certifications?type=certification')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
        $this->getJson('/api/courses-and-certifications/laravel')
            ->assertOk()
            ->assertJsonPath('data.video_url', 'https://example.com/lesson')
            ->assertJsonPath('data.provider', 'Example Academy');
        $this->getJson('/api/courses-and-certifications/missing')->assertNotFound();
    }
}
