<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Los bindings de interfaces -> implementaciones Eloquent se registran aquí (SOLID - DIP).
    }

    public function boot(): void
    {
        //
    }
}
