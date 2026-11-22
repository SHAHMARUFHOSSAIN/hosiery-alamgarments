<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class GeoAnalyticsExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        private readonly array $rows,
        private readonly array $headings,
        private readonly string $title = 'Geo Analytics'
    ) {}

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }
}
