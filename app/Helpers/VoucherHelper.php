<?php

namespace App\Helpers;

use App\Models\MainBalance;
use App\Models\Setting;
use Illuminate\Database\UniqueConstraintViolationException;

class VoucherHelper
{
    public static function createMainBalance(array $attributes, int $maxAttempts = 5): MainBalance
    {
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $attributes['voucher_no'] = static::generateVoucherNo();

            try {
                return MainBalance::create($attributes);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Failed to generate a unique voucher number.');
    }

    public static function generateVoucherNo(): string
    {
        $prefix = Setting::get('voucher_prefix', 'V');
        $year = now()->format('Y');
        $month = now()->format('m');

        $last = MainBalance::where('voucher_no', 'like', "{$prefix}-{$year}{$month}-%")
            ->orderByRaw('LENGTH(voucher_no) DESC, voucher_no DESC')
            ->value('voucher_no');

        if ($last) {
            $parts = explode('-', $last);
            $seq = (int) end($parts) + 1;
        } else {
            $seq = 1;
        }

        $candidate = sprintf('%s-%s%s-%04d', $prefix, $year, $month, $seq);
        while (MainBalance::where('voucher_no', $candidate)->exists()) {
            $seq++;
            $candidate = sprintf('%s-%s%s-%04d', $prefix, $year, $month, $seq);
        }

        return $candidate;
    }
}
