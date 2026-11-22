<?php

namespace Database\Seeders;

use App\Models\GeoDistrict;
use App\Models\GeoDivision;
use App\Models\GeoUpazila;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class GeoLocationSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/geo');

        $divisions = $this->read("{$path}/all-division.json");
        $districts = $this->read("{$path}/all-district.json");
        $upazilas = $this->read("{$path}/all-upazila.json");

        $divisionMap = [];
        foreach ($divisions as $item) {
            $division = GeoDivision::updateOrCreate(
                ['code' => $item['id']],
                [
                    'name' => $item['name']['en'],
                    'name_bn' => $item['name']['local'],
                    'latitude' => $this->coordinate($item, 'lat'),
                    'longitude' => $this->coordinate($item, 'lon'),
                ]
            );
            $divisionMap[$item['id']] = $division->id;
        }

        $districtMap = [];
        foreach ($districts as $item) {
            $district = GeoDistrict::updateOrCreate(
                ['code' => $item['id']],
                [
                    'geo_division_id' => $divisionMap[$item['parent']['id']] ?? null,
                    'name' => $item['name']['en'],
                    'name_bn' => $item['name']['local'],
                    'latitude' => $this->coordinate($item, 'lat'),
                    'longitude' => $this->coordinate($item, 'lon'),
                ]
            );
            $districtMap[$item['id']] = $district->id;
        }

        foreach ($upazilas as $item) {
            GeoUpazila::updateOrCreate(
                ['code' => $item['id']],
                [
                    'geo_district_id' => $districtMap[$item['parent']['id']] ?? null,
                    'name' => $item['name']['en'],
                    'name_bn' => $item['name']['local'],
                    'latitude' => $this->coordinate($item, 'lat'),
                    'longitude' => $this->coordinate($item, 'lon'),
                ]
            );
        }

        $this->command?->info(sprintf(
            'Geo data seeded: %d divisions, %d districts, %d upazilas.',
            count($divisionMap),
            count($districtMap),
            count($upazilas)
        ));
    }

    private function read(string $file): array
    {
        return json_decode(File::get($file), true) ?: [];
    }

    private function coordinate(array $item, string $key): ?float
    {
        $value = $item['geo'][$key] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }
}
