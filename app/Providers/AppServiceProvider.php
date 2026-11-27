<?php

namespace App\Providers;

use App\Models\User;
use App\Services\KeyStore;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(KeyStore::class);
    }

    public function boot(): void
    {
        // Role-based access: only the property manager role passes "admin".
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        Paginator::defaultView('components.pagination');
    }
}
