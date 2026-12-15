<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RoomType extends Model
{
    /** @var list<string> */
    protected $fillable = ['name'];

    /**
     * @return BelongsToMany<Accommodation, $this>
     */
    public function accommodations(): BelongsToMany
    {
        return $this->belongsToMany(
            Accommodation::class,
            'room_type_accommodations',
            'room_type_id',
            'accommodation_id'
        )->orderBy('accommodations.id');
    }
}
