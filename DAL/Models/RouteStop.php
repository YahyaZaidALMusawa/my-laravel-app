<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteStop extends Model
{
    protected $table = 'route_stops';
    protected $primaryKey = 'StopID';

    protected $fillable = ['RouteID', 'LocationID', 'StopOrder', 'OffsetMins', 'StopType'];

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'RouteID', 'RouteID');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'LocationID', 'LocationID');
    }
}
