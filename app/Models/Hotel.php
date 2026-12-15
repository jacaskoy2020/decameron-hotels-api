<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hotel extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'address',
        'city_id',
        'nit',
        'max_rooms',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'city_id' => 'integer',
            'max_rooms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * @return HasMany<HotelRoom, $this>
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(HotelRoom::class);
    }
}
