<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeoUpazila extends Model
{
    use HasFactory;

    protected $fillable = [
        'geo_district_id',
        'code',
        'name',
        'name_bn',
        'latitude',
        'longitude',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(GeoDistrict::class, 'geo_district_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'geo_upazila_id');
    }
}
