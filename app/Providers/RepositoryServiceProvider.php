<?php

namespace App\Providers;

use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Repositories\Eloquent\EloquentCatalogRepository;
use App\Repositories\Eloquent\EloquentHotelRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogRepositoryInterface::class, EloquentCatalogRepository::class);
        $this->app->bind(HotelRepositoryInterface::class, EloquentHotelRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
