<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\PreviousDue;
use App\Support\CustomerIdentity;
use Illuminate\Support\Facades\DB;

class CustomerMergeService
{
    public function mergeAllDuplicates(?int $ownerId = null): array
    {
        $groups = Customer::query()
            ->selectRaw('created_by, name_key, mobile_key, COUNT(*) as customers_count')
            ->when($ownerId, fn ($q) => $q->where('created_by', $ownerId))
            ->whereNotNull('name_key')
            ->where('name_key', '!=', '')
            ->whereNotNull('mobile_key')
            ->where('mobile_key', '!=', '')
            ->groupBy('created_by', 'name_key', 'mobile_key')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $mergedGroups = 0;
        $mergedCustomers = 0;

        foreach ($groups as $group) {
            $customers = Customer::query()
                ->withCount(['bills', 'dues', 'previousDues'])
                ->where('created_by', $group->created_by)
                ->where('name_key', $group->name_key)
                ->where('mobile_key', $group->mobile_key)
                ->orderBy('id')
                ->get();

            if ($customers->count() < 2) {
                continue;
            }

            $canonical = $customers->sort(function (Customer $a, Customer $b) {
                $compare = $this->dataScore($b) <=> $this->dataScore($a);

                return $compare !== 0 ? $compare : $a->id <=> $b->id;
            })->first();

            foreach ($customers as $duplicate) {
                if ($duplicate->id === $canonical->id) {
                    continue;
                }
                $this->mergeInto($canonical->id, $duplicate->id);
                $mergedCustomers++;
            }
            $mergedGroups++;
        }

        return [
            'groups' => $mergedGroups,
            'merged' => $mergedCustomers,
            'deleted' => $mergedCustomers,
        ];
    }

    public function findDuplicateFor(string $name, ?string $mobile, ?int $ignoreId = null, ?int $ownerId = null): ?Customer
    {
        $nameKey = CustomerIdentity::nameKey($name);
        $mobileKey = CustomerIdentity::mobileKey($mobile);

        if ($nameKey === '' || $mobileKey === '') {
            return null;
        }

        return Customer::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->when($ownerId, fn ($q) => $q->where('created_by', $ownerId))
            ->where('name_key', $nameKey)
            ->where('mobile_key', $mobileKey)
            ->orderBy('id')
            ->first();
    }

    public function mergeInto(int $canonicalId, int $duplicateId): Customer
    {
        if ($canonicalId === $duplicateId) {
            return Customer::findOrFail($canonicalId);
        }

        return DB::transaction(function () use ($canonicalId, $duplicateId) {
            $canonical = Customer::query()->lockForUpdate()->findOrFail($canonicalId);
            $duplicate = Customer::query()->lockForUpdate()->findOrFail($duplicateId);

            if ($this->dataScore($duplicate) > $this->dataScore($canonical)) {
                [$canonical, $duplicate] = [$duplicate, $canonical];
            }

            $duplicate->bills()->update(['customer_id' => $canonical->id]);
            $duplicate->dues()->update(['customer_id' => $canonical->id]);
            $duplicate->previousDues()->update(['customer_id' => $canonical->id]);

            $updates = [];
            foreach (['mobile', 'location', 'geo_division_id', 'geo_district_id', 'geo_upazila_id', 'address', 'latitude', 'longitude'] as $field) {
                if (($canonical->{$field} === null || $canonical->{$field} === '') && ($duplicate->{$field} !== null && $duplicate->{$field} !== '')) {
                    $updates[$field] = $duplicate->{$field};
                }
            }

            $canonicalBalance = round((float) $canonical->opening_balance, 2);
            $duplicateBalance = round((float) $duplicate->opening_balance, 2);
            if ($duplicateBalance > 0) {
                $updates['opening_balance'] = $canonicalBalance + $duplicateBalance;
            }

            if (!$canonical->is_active && $duplicate->is_active) {
                $updates['is_active'] = true;
            }

            if (!empty($updates)) {
                $canonical->fill($updates);
                $canonical->save();
            }

            $duplicate->delete();
            $canonical = $canonical->fresh();
            $this->consolidateOpeningBalancePreviousDue($canonical);

            return $canonical;
        });
    }

    public function consolidateOpeningBalancePreviousDue(Customer $customer): void
    {
        $auto = PreviousDue::query()
            ->where('customer_id', $customer->id)
            ->where('notes', 'Auto-created from opening balance')
            ->orderBy('id')
            ->get();

        $opening = round((float) $customer->opening_balance, 2);

        if ($opening > 0) {
            $keep = $auto->first();
            if ($keep) {
                $keep->update([
                    'status' => 'pending',
                    'amount' => $opening,
                    'original_amount' => $opening,
                ]);
                PreviousDue::where('customer_id', $customer->id)
                    ->where('notes', 'Auto-created from opening balance')
                    ->where('id', '!=', $keep->id)
                    ->delete();
            } else {
                PreviousDue::create([
                    'customer_id' => $customer->id,
                    'amount' => $opening,
                    'original_amount' => $opening,
                    'status' => 'pending',
                    'notes' => 'Auto-created from opening balance',
                    'created_by' => $customer->created_by,
                ]);
            }
        } else {
            PreviousDue::where('customer_id', $customer->id)
                ->where('notes', 'Auto-created from opening balance')
                ->where('status', 'pending')
                ->update(['status' => 'paid', 'amount' => 0]);
        }
    }

    public function normalizeName(string $name): string
    {
        return CustomerIdentity::nameKey($name);
    }

    public function normalizeMobile(?string $mobile): string
    {
        return CustomerIdentity::mobileKey($mobile);
    }

    private function dataScore(Customer $customer): int
    {
        return ($customer->bills_count ?? $customer->bills()->count()) * 200
            + ($customer->dues_count ?? $customer->dues()->count()) * 100
            + ($customer->previous_dues_count ?? $customer->previousDues()->count()) * 150
            + ((float) $customer->opening_balance > 0 ? 300 : 0)
            + ($customer->location ? 3 : 0)
            + ($customer->address ? 3 : 0)
            + ($customer->geo_upazila_id || $customer->geo_district_id || $customer->geo_division_id ? 3 : 0)
            + ($customer->is_active ? 1 : 0);
    }
}
