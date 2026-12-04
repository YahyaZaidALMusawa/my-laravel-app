<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $table = 'locations';
    protected $primaryKey = 'LocationID';

    protected $fillable = ['Code', 'Name', 'City', 'Country', 'LocationType'];
}
