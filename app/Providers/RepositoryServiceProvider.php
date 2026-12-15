<?php

namespace App\Providers;

use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Repositories\Contracts\HotelRoomRepositoryInterface;
use App\Repositories\Eloquent\EloquentCatalogRepository;
use App\Repositories\Eloquent\EloquentHotelRepository;
use App\Repositories\Eloquent\EloquentHotelRoomRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogRepositoryInterface::class, EloquentCatalogRepository::class);
        $this->app->bind(HotelRepositoryInterface::class, EloquentHotelRepository::class);
        $this->app->bind(HotelRoomRepositoryInterface::class, EloquentHotelRoomRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
