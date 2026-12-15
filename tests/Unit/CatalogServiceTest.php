<?php

namespace Tests\Unit;

use App\Models\City;
use App\Models\RoomType;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Services\CatalogService;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use PHPUnit\Framework\TestCase;

class CatalogServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_get_all_catalogs_delegates_to_repository(): void
    {
        $cities = new Collection([new City(['name' => 'CARTAGENA'])]);
        $roomTypes = new Collection([new RoomType(['name' => 'ESTANDAR'])]);

        $repository = Mockery::mock(CatalogRepositoryInterface::class);
        $repository->shouldReceive('getCities')->once()->andReturn($cities);
        $repository->shouldReceive('getRoomTypesWithAccommodations')->once()->andReturn($roomTypes);

        $service = new CatalogService($repository);
        $result = $service->getAllCatalogs();

        $this->assertSame($cities, $result['cities']);
        $this->assertSame($roomTypes, $result['room_types']);
    }
}
