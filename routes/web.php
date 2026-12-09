<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SeoController;

//Route::get('/', function () {
//    return view('welcome');
//});

Route::get('/', function () {
    return redirect('/admin/login');
});
use Illuminate\Support\Facades\Storage;

Route::get('/staff-image/{filename}', function ($filename) {
    $path = storage_path('app/staff/' . $filename);

    if (!file_exists($path)) {
        abort(404);
    }

    return response()->file($path);
});

Route::get('/manifest.json', [SeoController::class, 'manifest'])->name('seo.manifest');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/feed.xml', [SeoController::class, 'feed'])->name('seo.feed');
Route::get('/rss.xml', [SeoController::class, 'feed']);
Route::get('/serviceworker.js', [SeoController::class, 'serviceWorker'])->name('seo.serviceworker');
