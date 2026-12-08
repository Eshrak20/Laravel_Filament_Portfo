<?php

namespace Tests\Feature;

use App\Filament\Resources\Blogs\Pages\CreateBlog;
use App\Filament\Resources\Blogs\Schemas\BlogForm;
use App\Models\Blog;
use App\Support\CloudinaryImages;
use Filament\Schemas\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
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

    private function assertBlogFolder(Schema $schema, string $directory): void
    {
        $this->assertSame($directory, $schema->getComponentByStatePath('featured_image')->getDirectory());

        foreach (['summary', 'summary_bng', 'content', 'content_bng'] as $field) {
            $this->assertSame($directory, $schema->getComponentByStatePath($field)->getFileAttachmentsDirectory());
        }
    }
}
