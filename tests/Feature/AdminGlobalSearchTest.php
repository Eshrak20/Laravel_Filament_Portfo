<?php

namespace Tests\Feature;

use App\Filament\GlobalSearch\ModuleGlobalSearchProvider;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Filament\Resources\GalleryVideos\GalleryVideoResource;
use App\Models\GalleryImage;
use App\Models\GalleryVideo;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Livewire\GlobalSearch;
use Filament\Panel;
use Livewire\Livewire;
use Tests\TestCase;

class AdminGlobalSearchTest extends TestCase
{
    public function test_search_finds_gallery_records_and_displays_their_modules(): void
    {
        (require database_path('migrations/2026_01_02_120943_create_gallery_images_table.php'))->up();
        (require database_path('migrations/2026_01_02_121002_create_gallery_videos_table.php'))->up();

        $image = GalleryImage::create(['title' => 'Test <photo>', 'image' => 'photo.jpg']);
        $video = GalleryVideo::create(['title' => 'Test video', 'video_id' => 'example']);

        $this->actingAs(new User(['is_active' => true, 'role' => 'admin']));
        Filament::setCurrentPanel(Panel::make()
            ->id('admin')
            ->globalSearch(ModuleGlobalSearchProvider::class)
            ->resources([GalleryImageResource::class, GalleryVideoResource::class]));

        Livewire::test(GlobalSearch::class)
            ->set('search', 'tes')
            ->assertSee('Test <photo>')
            ->assertSee('Test video')
            ->assertSeeHtml('class="admin-search-module">' . GalleryImageResource::getPluralModelLabel())
            ->assertSeeHtml('class="admin-search-module">' . GalleryVideoResource::getPluralModelLabel())
            ->assertSee(GalleryImageResource::getUrl('edit', ['record' => $image]))
            ->assertSee(GalleryVideoResource::getUrl('edit', ['record' => $video]));
    }

    public function test_admin_renders_search_in_the_topbar_and_the_mobile_drawer(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'is_active' => true, 'role' => 'admin']));

        $this->get('/admin')
            ->assertOk()
            ->assertSee('css/admin/global-search.css')
            ->assertSee('admin-mobile-search-trigger')
            ->assertSee('fi-topbar')
            ->assertSee('fi-global-search-field');
    }
}
