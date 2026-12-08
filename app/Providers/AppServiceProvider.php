<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\CloudinaryImageObserver;
use App\Observers\UserObserver;
use App\Support\CloudinaryImageReferences;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::observe(UserObserver::class);

        foreach (CloudinaryImageReferences::models() as $model) {
            $model::observe(CloudinaryImageObserver::class);
        }
    }
}
