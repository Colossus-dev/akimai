<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        // Веб-панель Horizon использует веб-сессию, а наш вход — API-токены.
        // Поэтому панель открыта только в local; для прода — страница «Система» (админ).
        Horizon::auth(fn ($request) => $this->app->environment('local'));
    }

    protected function gate(): void
    {
        Gate::define('viewHorizon', fn ($user = null) => $this->app->environment('local'));
    }
}
