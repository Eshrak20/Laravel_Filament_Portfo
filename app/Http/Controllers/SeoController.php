<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\LearningEntry;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

class SeoController extends Controller
{
    public function manifest(): Response
    {
        $settings = Setting::query()->first();

        return response()->json([
            'name' => $settings?->site_name ?: config('app.name'),
            'short_name' => $settings?->site_name ?: config('app.name'),
            'description' => $settings?->site_tagline ?: $settings?->seo_description,
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#ff0000',
            'icons' => [
                ['src' => asset('images/logo-light.png'), 'sizes' => '670x372', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('images/logo-dark.png'), 'sizes' => '637x392', 'type' => 'image/png', 'purpose' => 'any'],
            ],
        ])->header('Cache-Control', 'public, max-age=3600');
    }

    public function sitemap(): Response
    {
        $urls = [
            URL::to('/'),
            URL::to('/api/about'),
            URL::to('/api/services'),
            URL::to('/api/projects'),
            URL::to('/api/blogs'),
            URL::to('/api/courses-and-certifications'),
        ];

        Blog::query()->where('status', 'published')->whereNotNull('published_at')->pluck('slug')
            ->each(fn (string $slug) => $urls[] = URL::to('/api/blogs/'.$slug));

        Project::query()->where('is_published', true)->pluck('slug')
            ->each(fn (string $slug) => $urls[] = URL::to('/api/get-project-by-id/'.$slug));

        LearningEntry::query()->pluck('slug')
            ->each(fn (string $slug) => $urls[] = URL::to('/api/courses-and-certifications/'.$slug));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.PHP_EOL;
        foreach (array_unique($urls) as $url) {
            $xml .= '  <url><loc>'.e($url).'</loc></url>'.PHP_EOL;
        }
        $xml .= '</urlset>'.PHP_EOL;

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function feed(): Response
    {
        $siteName = Setting::query()->value('site_name') ?: config('app.name');
        $items = Blog::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->latest('published_at')
            ->limit(20)
            ->get(['title', 'slug', 'summary', 'content', 'published_at']);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL;
        $xml .= '<rss version="2.0"><channel>';
        $xml .= '<title>'.e($siteName).'</title><link>'.e(URL::to('/')).'</link>';
        $xml .= '<description>'.e(Setting::query()->value('seo_description') ?: $siteName).'</description>';
        foreach ($items as $item) {
            $description = strip_tags((string) ($item->summary ?: $item->content));
            $xml .= '<item><title>'.e($item->title).'</title>';
            $xml .= '<link>'.e(URL::to('/api/blogs/'.$item->slug)).'</link>';
            $xml .= '<guid isPermaLink="true">'.e(URL::to('/api/blogs/'.$item->slug)).'</guid>';
            $xml .= '<description>'.e($description).'</description>';
            $xml .= '<pubDate>'.e($item->published_at->toRssString()).'</pubDate></item>';
        }
        $xml .= '</channel></rss>'.PHP_EOL;

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    public function serviceWorker(): Response
    {
        $script = <<<'JS'
const CACHE_NAME = 'portfolio-static-v1';
const APP_SHELL = ['/manifest.json', '/robots.txt', '/favicon.ico'];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)));
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET' || new URL(event.request.url).origin !== self.location.origin) return;
  event.respondWith(caches.match(event.request).then((cached) => cached || fetch(event.request)));
});
JS;

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
