<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\GeoDivision;
use App\Models\User;
use Database\Seeders\GeoLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerGeoAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GeoLocationSeeder::class);
    }

    public function test_all_geo_analytics_pages_render(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $division = GeoDivision::first();
        $district = $division->districts()->first();
        $upazila = $district->upazilas()->first();

        Customer::create([
            'name' => 'Map Customer',
            'mobile' => '01700000000',
            'location' => 'Test Area',
            'geo_division_id' => $division->id,
            'geo_district_id' => $district->id,
            'geo_upazila_id' => $upazila->id,
            'latitude' => $upazila->latitude,
            'longitude' => $upazila->longitude,
            'created_by' => $admin->id,
        ]);

        $routes = [
            'crm.geo.overview', 'crm.geo.map', 'crm.geo.divisions', 'crm.geo.districts',
            'crm.geo.upazilas', 'crm.geo.locations', 'crm.geo.opportunity',
            'crm.geo.territory', 'crm.geo.marketing', 'crm.geo.quality', 'crm.geo.reports',
        ];

        foreach ($routes as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }

        $this->actingAs($admin)->get(route('crm.geo.overview'))
            ->assertSee('geo-analytics.css')
            ->assertSee('geo-analytics-page');

        $this->assertDatabaseCount('geo_divisions', 8);
        $this->assertDatabaseCount('geo_districts', 64);
        $this->assertDatabaseCount('geo_upazilas', 495);
    }

    public function test_map_uses_real_customer_data_for_choropleth(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $division = GeoDivision::first();
        $district = $division->districts()->first();
        $upazila = $district->upazilas()->first();

        Customer::create([
            'name' => 'Choropleth Customer',
            'geo_division_id' => $division->id,
            'geo_district_id' => $district->id,
            'geo_upazila_id' => $upazila->id,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->get(route('crm.geo.map'))
            ->assertOk()
            ->assertSee('bangladesh-divisions.geojson')
            ->assertSee('bangladesh-districts.geojson')
            ->assertSee('bangladesh-upazilas.geojson')
            ->assertSee('Color by')
            ->assertViewHas('divisionStats')
            ->assertViewHas('districtStats')
            ->assertViewHas('upazilaStats');

        foreach (['divisions', 'districts', 'upazilas'] as $level) {
            $path = public_path("geo/bangladesh-{$level}.geojson");
            $this->assertFileExists($path);

            $geojson = json_decode(file_get_contents($path), true);
            $this->assertSame('FeatureCollection', $geojson['type']);

            foreach ($geojson['features'] as $feature) {
                $rings = $feature['geometry']['type'] === 'Polygon'
                    ? $feature['geometry']['coordinates']
                    : array_merge(...$feature['geometry']['coordinates']);

                $this->assertGreaterThanOrEqual(4, count($rings[0]));
                $this->assertIsNumeric($rings[0][0][0]);
            }
        }

        $response = $this->actingAs($user)->get(route('crm.geo.map'));
        $divisionStats = $response->viewData('divisionStats');
        $districtStats = $response->viewData('districtStats');
        $upazilaStats = $response->viewData('upazilaStats');

        $this->assertSame(1, $divisionStats[$division->code]['customers']);
        $this->assertSame(1, $districtStats[$district->code]['customers']);
        $this->assertSame(1, $upazilaStats[$upazila->code]['customers']);
    }

    public function test_customer_forms_include_geo_fields(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $customer = Customer::create([
            'name' => 'Form Customer',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->get(route('customers.create'))
            ->assertOk()->assertSee('geo_division_id')->assertSee('geo_upazila_id');

        $this->actingAs($user)->get(route('customers.edit', $customer))
            ->assertOk()->assertSee('geo_division_id');
    }

    public function test_location_quick_fix_updates_customer(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $division = GeoDivision::first();
        $district = $division->districts()->first();
        $upazila = $district->upazilas()->first();

        $customer = Customer::create([
            'name' => 'Legacy Customer',
            'location' => 'Somewhere',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->patch(route('crm.geo.customers.location', $customer), [
            'geo_upazila_id' => $upazila->id,
        ])->assertOk()->assertJsonPath('customer.name', 'Legacy Customer');

        $customer->refresh();
        $this->assertSame($district->id, $customer->geo_district_id);
        $this->assertSame($division->id, $customer->geo_division_id);
    }

    public function test_geo_export_downloads_workbook(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        foreach (['customers', 'divisions', 'districts', 'upazilas', 'quality', 'territory'] as $type) {
            $this->actingAs($user)->get(route('crm.geo.export', ['type' => $type]))->assertOk();
        }
    }
}
