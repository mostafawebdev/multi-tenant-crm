<?php

namespace App\Providers;

use App\Support\TenantContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One context per request: the middleware fills it, models and
        // validation rules read it, and they all have to agree.
        $this->app->singleton(TenantContext::class);
    }

    public function boot(): void
    {
        //
    }
}
