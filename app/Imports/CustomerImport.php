<?php

namespace App\Imports;

use App\Models\Customer;
use App\Services\CustomerMergeService;

class CustomerImport
{
    public function headings(): array
    {
        return ['name', 'mobile', 'location'];
    }

    public function expectedHeadings(): array
    {
        return ['Name', 'Mobile', 'Location'];
    }

    public function validateRow(array $row, int $rowIndex): array
    {
        $errors = [];

        if (empty($row['name'])) {
            $errors[] = 'Name is required';
        }

        if (empty($row['mobile'])) {
            $errors[] = 'Mobile is required';
        }

        return $errors;
    }

    public function upsert(array $row, int $userId): array
    {
        $merger = app(CustomerMergeService::class);
        $existing = $merger->findDuplicateFor($row['name'], $row['mobile'] ?? null, null, $userId);
        $location = trim((string) ($row['location'] ?? ''));

        if ($existing) {
            $existing->update([
                'name' => $row['name'],
                'location' => $location !== '' ? $location : $existing->location,
            ]);
            return ['action' => 'updated', 'id' => $existing->id];
        }

        $customer = Customer::create([
            'name' => $row['name'],
            'mobile' => $row['mobile'],
            'location' => $location !== '' ? $location : null,
            'created_by' => $userId,
        ]);

        return ['action' => 'inserted', 'id' => $customer->id];
    }
}
