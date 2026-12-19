<?php

namespace App\Models;

use App\Support\CustomerIdentity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'mobile',
        'name_key',
        'mobile_key',
        'location',
        'geo_division_id',
        'geo_district_id',
        'geo_upazila_id',
        'address',
        'latitude',
        'longitude',
        'opening_balance',
        'created_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer) {
            $customer->name_key = CustomerIdentity::nameKey($customer->name);
            $customer->mobile_key = CustomerIdentity::mobileKey($customer->mobile);
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function dues(): HasMany
    {
        return $this->hasMany(Due::class);
    }

    public function previousDues(): HasMany
    {
        return $this->hasMany(PreviousDue::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(GeoDivision::class, 'geo_division_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(GeoDistrict::class, 'geo_district_id');
    }

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(GeoUpazila::class, 'geo_upazila_id');
    }

    public function getEffectiveLatitudeAttribute(): ?float
    {
        if ($this->latitude !== null) {
            return $this->latitude;
        }

        $coordinate = $this->upazila?->latitude ?? $this->district?->latitude ?? $this->division?->latitude;

        return $coordinate !== null ? (float) $coordinate : null;
    }

    public function getEffectiveLongitudeAttribute(): ?float
    {
        if ($this->longitude !== null) {
            return $this->longitude;
        }

        $coordinate = $this->upazila?->longitude ?? $this->district?->longitude ?? $this->division?->longitude;

        return $coordinate !== null ? (float) $coordinate : null;
    }

    public function hasGeoCoverage(): bool
    {
        return $this->geo_division_id !== null || $this->geo_district_id !== null || $this->geo_upazila_id !== null;
    }

    public function locationLabel(): string
    {
        $parts = array_filter([
            $this->upazila?->name,
            $this->district?->name,
            $this->division?->name,
        ]);

        return $parts ? implode(', ', $parts) : ($this->location ?: '—');
    }

    public function getLastBillDateAttribute(): ?Carbon
    {
        $lastBill = $this->bills()->latest('created_at')->first();

        return $lastBill?->created_at ?? $this->created_at;
    }

    public function isInactive(): bool
    {
        return $this->last_bill_date
            && $this->last_bill_date->diffInDays(now()) > 30;
    }
}
