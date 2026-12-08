<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectPublicationTest extends TestCase
{
    public function test_existing_projects_stay_public_and_new_projects_are_drafts_until_published(): void
    {
        (require database_path('migrations/2026_01_22_155649_update_projects_table_for_software_projects.php'))->up();
        (require database_path('migrations/2026_10_02_034106_add_sort_order_and_is_featured_to_projects_table.php'))->up();

        $attributes = [
            'project_name' => 'Portfolio',
            'slug' => 'portfolio',
            'project_type' => 'web',
            'project_category' => 'fullstack',
        ];

        DB::table('projects')->insert($attributes);
        (require database_path('migrations/2026_12_08_000000_add_is_published_to_projects_table.php'))->up();

        $draft = Project::create(['slug' => 'new-portfolio', 'is_featured' => true] + $attributes);
        $this->assertFalse($draft->refresh()->is_published);

        $this->getJson('/api/projects?status=ongoing&is_published=0')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'portfolio');
        $this->getJson('/api/get-project-by-id/portfolio')->assertOk();
        $this->getJson('/api/get-project-by-id/new-portfolio')->assertNotFound();

        $draft->update(['is_published' => true]);

        $this->getJson('/api/projects')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/get-project-by-id/new-portfolio')->assertOk();

        $draft->update(['is_published' => false]);

        $this->getJson('/api/projects')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/get-project-by-id/new-portfolio')->assertNotFound();
    }
}
