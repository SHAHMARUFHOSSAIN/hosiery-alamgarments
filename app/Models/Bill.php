<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bill extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_no',
        'customer_id',
        'shop_name',
        'bill_man',
        'bill_amount',
        'discount',
        'report_date',
        'edited_at',
        'edited_by',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'bill_amount' => 'decimal:2',
            'discount' => 'decimal:2',
            'report_date' => 'date',
            'edited_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function billProducts(): HasMany
    {
        return $this->hasMany(BillProduct::class);
    }

    /**
     * A customer hands back goods and the value comes off this bill, so the
     * bill carries at most one return entry.
     */
    public function billReturn(): HasOne
    {
        return $this->hasOne(BillReturn::class);
    }

    /**
     * Item total minus the return, which is what the bill amount must equal.
     */
    public function netProductAmount(): float
    {
        $itemsTotal = $this->billProducts->sum(fn (BillProduct $line) => (float) $line->price);

        return round($itemsTotal - (float) ($this->billReturn->amount ?? 0), 2);
    }

    /**
     * Saved item lines rolled up by category and sub category, with the sizes
     * inside each group, for a single at-a-glance view of what is on the bill.
     *
     * @return array<int, array{category: string, sub_category: string, quantity: float, amount: float, sizes: array<int, array{size: string, quantity: float, amount: float}>}>
     */
    public function productBreakdown(): array
    {
        $groups = [];

        foreach ($this->billProducts as $line) {
            $category = $line->categoryName() ?? __('Uncategorized');
            $subCategory = $line->subCategoryName();
            $size = $line->size_name ?: __('Unspecified');
            $key = $category . '|' . ($subCategory ?? '');

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'category' => $category,
                    'sub_category' => $subCategory,
                    'quantity' => 0.0,
                    'amount' => 0.0,
                    'sizes' => [],
                ];
            }

            if (!isset($groups[$key]['sizes'][$size])) {
                $groups[$key]['sizes'][$size] = ['size' => $size, 'quantity' => 0.0, 'amount' => 0.0];
            }

            $quantity = (float) $line->quantity;
            $amount = (float) $line->price;

            $groups[$key]['quantity'] += $quantity;
            $groups[$key]['amount'] += $amount;
            $groups[$key]['sizes'][$size]['quantity'] += $quantity;
            $groups[$key]['sizes'][$size]['amount'] += $amount;
        }

        foreach ($groups as $key => $group) {
            $groups[$key]['amount'] = round($group['amount'], 2);
            foreach ($group['sizes'] as $sizeKey => $size) {
                $groups[$key]['sizes'][$sizeKey]['amount'] = round($size['amount'], 2);
            }
            $groups[$key]['sizes'] = array_values($groups[$key]['sizes']);
        }

        return array_values($groups);
    }

    public function checkPayment()
    {
        return $this->hasOne(Payment::class)->where('payment_type', 'check');
    }

    public function dues(): HasMany
    {
        return $this->hasMany(Due::class);
    }

    public function getShopLabelAttribute(): string
    {
        $location = trim((string) ($this->customer?->location ?? ''));
        if ($location !== '') {
            return $location;
        }

        return trim((string) ($this->shop_name ?? '')) !== '' ? $this->shop_name : 'N/A';
    }

    public function isEditable(): bool
    {
        return true;
    }

    public function isDeletable(): bool
    {
        return true;
    }
}