<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EducationItemController;
use App\Http\Controllers\GalleryImageController;
use App\Http\Controllers\GalleryVideoController;
use App\Http\Controllers\HomeSectionController;
use App\Http\Controllers\LearningEntryController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SocialLinkController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TechnologyCategoryController;
use App\Http\Controllers\TechnologyController;
use App\Http\Controllers\TestimonialController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Home API

Route::get('/home-section', [HomeSectionController::class, 'index']);
Route::get('/about', [AboutController::class, 'index']);
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);

Route::get('/blogs', [BlogController::class, 'index']);
Route::get('/blogs/{slug}', [BlogController::class, 'show']);

Route::get('/settings', [SettingsController::class, 'index']);
Route::get('/social-links', [SocialLinkController::class, 'index']);

Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/get-project-by-id/{slug}', [ProjectController::class, 'getProjectById']);
Route::get('/courses-and-certifications', [LearningEntryController::class, 'index']);
Route::get('/courses-and-certifications/{slug}', [LearningEntryController::class, 'show']);
Route::post('/contact', [ContactController::class, 'create']);
Route::get('/staffs', [StaffController::class, 'index']);
Route::get('/gallery-images', [GalleryImageController::class, 'index']);
Route::get('/gallery-videos', [GalleryVideoController::class, 'index']);
Route::get('/testimonials', [TestimonialController::class, 'index']);
Route::post('/testimonials', [TestimonialController::class, 'store'])->middleware('throttle:5,1');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/education-items', [EducationItemController::class, 'index']);
Route::get('/technologies', [TechnologyController::class, 'index']);

Route::middleware('auth:sanctum')->prefix('admin')->group(function (): void {
    Route::apiResource('education-items', EducationItemController::class);
    Route::apiResource('technology-categories', TechnologyCategoryController::class);
    Route::apiResource('technologies', TechnologyController::class);
});

Route::controller(\App\Http\Controllers\VisitorChatController::class)->prefix('chat')->group(function () {
    Route::post('/conversations','send')->middleware('throttle:10,1,chat-start');
    Route::post('/conversations/{id}/messages','send')->whereUuid('id')->middleware('throttle:20,1,chat-send');
    Route::get('/conversations/{id}/messages','poll')->whereUuid('id')->middleware('throttle:120,1,chat-read');
    Route::post('/telegram','webhook');
});
