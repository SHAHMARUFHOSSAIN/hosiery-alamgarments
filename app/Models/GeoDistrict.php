<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeoDistrict extends Model
{
    use HasFactory;

    protected $fillable = [
        'geo_division_id',
        'code',
        'name',
        'name_bn',
        'latitude',
        'longitude',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(GeoDivision::class, 'geo_division_id');
    }

    public function upazilas(): HasMany
    {
        return $this->hasMany(GeoUpazila::class, 'geo_district_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'geo_district_id');
    }
}
