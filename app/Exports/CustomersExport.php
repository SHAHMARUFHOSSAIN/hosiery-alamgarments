<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CustomersExport implements FromQuery, WithHeadings, WithMapping, WithChunkReading
{
    public function __construct(protected Builder $query)
    {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function map($customer): array
    {
        $prevDue = $customer->previousDues->sortByDesc('id')->first();

        return [
            $customer->id,
            $customer->name,
            $customer->mobile ?? 'N/A',
            $customer->location ?? 'N/A',
            number_format((float) $customer->opening_balance, 2),
            $customer->creator?->name ?? 'N/A',
            $customer->created_at?->format('Y-m-d') ?? 'N/A',
            $prevDue ? number_format((float) $prevDue->original_amount, 2) : 'N/A',
            $prevDue ? number_format((float) $prevDue->total_paid, 2) : 'N/A',
            $prevDue ? number_format((float) $prevDue->remaining_amount, 2) : 'N/A',
            $prevDue ? ucfirst($prevDue->status) : 'N/A',
        ];
    }

    public function headings(): array
    {
        return [
            'ID', 'Name', 'Mobile', 'Location', 'Opening Balance',
            'Created By', 'Created Date',
            'Prev. Due Original', 'Prev. Due Paid', 'Prev. Due Remaining', 'Prev. Due Status',
        ];
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
