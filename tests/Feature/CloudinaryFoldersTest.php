<?php

namespace Tests\Feature;

use App\Filament\Resources\Blogs\Pages\CreateBlog;
use App\Filament\Resources\Blogs\Schemas\BlogForm;
use App\Filament\Resources\CoursesAndCertifications\LearningEntryResource;
use App\Filament\Resources\CoursesAndCertifications\Pages\CreateLearningEntry;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Schemas\ProjectForm;
use App\Models\Blog;
use App\Models\LearningEntry;
use App\Models\Project;
use App\Support\CloudinaryImages;
use Filament\Schemas\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Mockery;
use Tests\TestCase;

class CloudinaryFoldersTest extends TestCase
{
    public function test_blog_images_share_a_folder_before_and_after_creation(): void
    {
        $page = new CreateBlog;
        $page->imageFolderKey = '01k5gqj4yjgkk5vg7fb8fpytnh';
        $schema = BlogForm::configure(Schema::make($page)->model(Blog::class));

        $directory = 'blogs/' . $page->imageFolderKey;

        $this->assertBlogFolder($schema, $directory);

        DatabaseSchema::create('blogs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sort_order');
            $table->timestamps();
        });

        (require database_path('migrations/2026_12_08_000002_add_image_folder_key_to_blogs_table.php'))->up();

        $blog = Blog::create(['image_folder_key' => $page->imageFolderKey])->refresh();
        $this->assertBlogFolder($schema->model($blog), $directory);

        $legacyBlog = Blog::create();
        $this->assertBlogFolder($schema->model($legacyBlog), 'blogs/blog-' . $legacyBlog->id);
    }

    public function test_project_uploads_use_media_subfolders_for_each_project(): void
    {
        $page = new CreateProject;
        $page->imageFolderKey = '01k5gqj4yjgkk5vg7fb8fpytnh';
        $schema = ProjectForm::configure(Schema::make($page)->model(Project::class));
        $directory = 'projects/project-' . $page->imageFolderKey;

        $this->assertProjectFolders($schema, $directory);

        $project = new Project(['image_folder_key' => $page->imageFolderKey]);
        $this->assertProjectFolders($schema->model($project), $directory);

        $legacyProject = (new Project)->newFromBuilder(['id' => 12]);
        $this->assertProjectFolders($schema->model($legacyProject), 'projects/project-12');
    }

    public function test_certificate_image_and_editor_uploads_share_an_entry_folder(): void
    {
        $page = new CreateLearningEntry;
        $page->imageFolderKey = '01k5gqj4yjgkk5vg7fb8fpytnh';
        $schema = LearningEntryResource::form(Schema::make($page)->model(LearningEntry::class));
        $directory = 'courses-and-certifications/entry-' . $page->imageFolderKey;

        $this->assertLearningEntryFolders($schema, $directory);

        $entry = new LearningEntry(['type' => 'certification', 'image_folder_key' => $page->imageFolderKey]);
        $this->assertLearningEntryFolders($schema->model($entry), $directory);

        $legacyEntry = (new LearningEntry)->newFromBuilder(['id' => 12, 'type' => 'certification']);
        $this->assertLearningEntryFolders($schema->model($legacyEntry), 'courses-and-certifications/entry-12');
    }

    public function test_dynamic_upload_sets_media_library_folder_and_retains_the_public_id(): void
    {
        config([
            'cloudinary.cloud_name' => 'test-account',
            'cloudinary.api_key' => 'test-key',
            'cloudinary.api_secret' => 'test-secret',
            'cloudinary.folder_mode' => 'dynamic',
        ]);

        $publicId = 'blogs/blog-1/featured';
        $url = "https://res.cloudinary.com/test-account/image/upload/v1/{$publicId}.jpg";

        Http::preventStrayRequests();
        Http::fake(['https://api.cloudinary.com/*/image/upload' => Http::response(['secure_url' => $url])]);

        $cloudinary = app(CloudinaryImages::class);
        $stream = fopen('php://temp', 'r+');

        try {
            $this->assertSame($publicId, $cloudinary->publicId($cloudinary->upload($stream, 'featured.jpg', $publicId)));
            Http::assertSent(function (Request $request) use ($publicId): bool {
                $parameters = array_column($request->data(), 'contents', 'name');

                return $parameters['asset_folder'] === 'blogs/blog-1'
                    && $parameters['public_id'] === $publicId;
            });
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public function test_blog_upload_uses_the_unsaved_title_and_site_name_in_its_public_id(): void
    {
        DatabaseSchema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name');
        });
        DB::table('settings')->insert(['site_name' => 'Tashrif Eshrak']);

        config([
            'cloudinary.cloud_name' => 'test-account',
            'cloudinary.api_key' => 'test-key',
            'cloudinary.api_secret' => 'test-secret',
            'cloudinary.folder_mode' => 'dynamic',
        ]);

        Http::preventStrayRequests();
        Http::fake(['https://api.cloudinary.com/*/image/upload' => function (Request $request) {
            $parameters = array_column($request->data(), 'contents', 'name');

            return Http::response([
                'secure_url' => "https://res.cloudinary.com/test-account/image/upload/v1/{$parameters['public_id']}.jpg",
            ]);
        }]);

        $file = Mockery::mock(TemporaryUploadedFile::class);
        $file->shouldReceive('readStream')->once()->andReturn(fopen('php://temp', 'r+'));
        $file->shouldReceive('getClientOriginalName')->andReturn('IMG_1234.jpg');
        $file->shouldReceive('getFilename')->once()->andReturn('unique-upload');
        $file->shouldReceive('delete')->once();

        $page = new CreateBlog;
        $page->imageFolderKey = '01k5gqj4yjgkk5vg7fb8fpytnh';
        $page->data = ['title' => 'MySQL Setup on Windows', 'featured_image' => [$file]];
        $schema = BlogForm::configure(Schema::make($page)->model(Blog::class)->statePath('data'));
        $schema->getComponentByStatePath('featured_image')->saveUploadedFiles();

        $url = array_values($page->data['featured_image'])[0];
        $publicId = app(CloudinaryImages::class)->publicId($url);
        $this->assertStringContainsString('/image/upload/f_auto,q_auto/v1/', $url);
        $this->assertMatchesRegularExpression(
            '~^blogs/' . $page->imageFolderKey . '/tashrif-eshrak-mysql-setup-on-windows-featured-image-[a-f0-9]{20}$~',
            $publicId,
        );
    }

    private function assertProjectFolders(Schema $schema, string $directory): void
    {
        foreach (['banner' => 'banner', 'thumbnail' => 'thumbnail', 'gallery_images' => 'gallery'] as $field => $folder) {
            $this->assertSame("$directory/$folder", $schema->getComponentByStatePath($field)->getDirectory());
        }

        $this->assertSame("$directory/description", $schema->getComponentByStatePath('description')->getFileAttachmentsDirectory());
    }

    private function assertLearningEntryFolders(Schema $schema, string $directory): void
    {
        $this->assertSame("$directory/image", $schema->getComponentByStatePath('image')->getDirectory());

        foreach (['short_description', 'description'] as $field) {
            $this->assertSame("$directory/description", $schema->getComponentByStatePath($field)->getFileAttachmentsDirectory());
        }
    }

    private function assertBlogFolder(Schema $schema, string $directory): void
    {
        $this->assertSame($directory, $schema->getComponentByStatePath('featured_image')->getDirectory());

        foreach (['summary', 'summary_bng', 'content', 'content_bng'] as $field) {
            $this->assertSame($directory, $schema->getComponentByStatePath($field)->getFileAttachmentsDirectory());
        }
    }
}
