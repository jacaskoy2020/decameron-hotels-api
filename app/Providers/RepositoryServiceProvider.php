<?php

namespace App\Providers;

use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Eloquent\EloquentCatalogRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogRepositoryInterface::class, EloquentCatalogRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
