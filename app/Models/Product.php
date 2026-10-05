<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'sub_category',
        'name',
        'size',
        'rate',
        'unit',
        'is_active',
        'created_by',
    ];

    /**
     * @var array<string, array<string, string>>
     */
    protected static array $groupCache = [];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public static function categories(): array
    {
        return static::groupOptions(ProductGroup::TYPE_CATEGORY, 'product.categories');
    }

    public static function categoryLabel(?string $category): ?string
    {
        return $category === null || $category === '' ? null : (static::categories()[$category] ?? $category);
    }

    public static function subCategories(): array
    {
        return static::groupOptions(ProductGroup::TYPE_SUBCATEGORY, 'product.subcategories');
    }

    public static function subCategoryLabel(?string $subCategory): ?string
    {
        return $subCategory === null || $subCategory === '' ? null : (static::subCategories()[$subCategory] ?? $subCategory);
    }

    /**
     * Categories and sub categories are stored in the database so two people
     * adding one at the same time cannot overwrite each other. The config file
     * stays as a fallback for installs that have not migrated yet.
     *
     * The result is memoised because the labels are read once per bill line.
     */
    protected static function groupOptions(string $type, string $configKey): array
    {
        if (array_key_exists($type, static::$groupCache)) {
            return static::$groupCache[$type];
        }

        $options = [];

        try {
            $options = ProductGroup::optionsFor($type);
        } catch (\Throwable $e) {
            // Table missing (fresh checkout) or no database reachable.
            report($e);
        }

        return static::$groupCache[$type] = $options !== [] ? $options : (array) config($configKey, []);
    }

    /**
     * Drop the memoised labels after a category or sub category is written.
     */
    public static function flushGroupCache(): void
    {
        static::$groupCache = [];
    }

    public static function sizeOptions(): array
    {
        return config('product.sizes', []);
    }

    public static function sizeOptionsFor($products = null): array
    {
        if ($products instanceof \Illuminate\Contracts\Pagination\Paginator) {
            $products = $products->getCollection();
        }

        $sizes = collect($products ?? [])->pluck('size')->filter(function ($size) {
            return is_scalar($size) && trim((string) $size) !== '';
        })->map(function ($size) {
            return trim((string) $size);
        });

        return $sizes->merge(static::sizeOptions())->unique()->values()->all();
    }

    public function categoryName(): ?string
    {
        return static::categoryLabel($this->category);
    }

    public function subCategoryName(): ?string
    {
        return static::subCategoryLabel($this->sub_category);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
