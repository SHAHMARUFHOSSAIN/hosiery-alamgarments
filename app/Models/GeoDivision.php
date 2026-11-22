<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class GeoDivision extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'name_bn',
        'latitude',
        'longitude',
    ];

    public function districts(): HasMany
    {
        return $this->hasMany(GeoDistrict::class, 'geo_division_id');
    }

    public function upazilas(): HasManyThrough
    {
        return $this->hasManyThrough(GeoUpazila::class, GeoDistrict::class, 'geo_division_id', 'geo_district_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'geo_division_id');
    }
}
