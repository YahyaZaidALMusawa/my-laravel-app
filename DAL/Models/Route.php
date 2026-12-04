<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Route extends Model
{
    protected $table = 'routes';
    protected $primaryKey = 'RouteID';

    protected $fillable = [
        'OriginLocationID', 'DestLocationID', 'TransportMode', 'DistanceKm', 'IsInternational',
    ];

    protected $casts = [
        'IsInternational' => 'boolean',
    ];

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'OriginLocationID', 'LocationID');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'DestLocationID', 'LocationID');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(RouteStop::class, 'RouteID', 'RouteID')->orderBy('StopOrder');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(ScheduledTrip::class, 'RouteID', 'RouteID');
    }
}
