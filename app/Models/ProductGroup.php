<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductGroup extends Model
{
    public const TYPE_CATEGORY = 'category';

    public const TYPE_SUBCATEGORY = 'subcategory';

    protected $fillable = [
        'type',
        'key',
        'label',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function optionsFor(string $type): array
    {
        return static::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->orderBy('label')
            ->pluck('label', 'key')
            ->all();
    }
}