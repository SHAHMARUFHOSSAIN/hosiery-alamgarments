<?php

namespace App\Http\Controllers\Crm;

use App\Exports\GeoAnalyticsExport;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\GeoDistrict;
use App\Models\GeoDivision;
use App\Models\GeoUpazila;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerGeoAnalyticsController extends Controller
{
    private const QUALITY_FILTERS = [
        'tagged', 'untagged', 'coords', 'no-coords', 'legacy', 'complete',
    ];

    private const EXPORT_TYPES = [
        'customers', 'divisions', 'districts', 'upazilas', 'quality', 'territory',
    ];

    public function overview(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)->get();
        $total = $customers->count();
        $tagged = $customers->filter(fn (Customer $customer) => $customer->geo_division_id !== null)->count();
        $withCoords = $customers->filter(fn (Customer $customer) => $customer->effective_latitude !== null)->count();

        $divisionRows = $this->areaRows($customers, GeoDivision::orderBy('name')->get(), 'division', $total);
        $districtRows = $this->areaRows($customers, GeoDistrict::with('division')->orderBy('name')->get(), 'district', $total);
        $topDistricts = collect($districtRows)->sortByDesc('customers')->take(10)->values()->all();

        $monthly = collect();
        for ($month = 5; $month >= 0; $month--) {
            $date = now()->startOfMonth()->subMonths($month);
            $monthly->push([
                'label' => $date->format('M Y'),
                'customers' => $customers->filter(
                    fn (Customer $customer) => $customer->created_at && $customer->created_at->between($date, $date->copy()->endOfMonth())
                )->count(),
            ]);
        }

        $recent = $customers->sortByDesc('created_at')->take(8)->values();

        return view('crm.geo-analytics.overview', array_merge($this->sharedData($request), [
            'total' => $total,
            'tagged' => $tagged,
            'withCoords' => $withCoords,
            'divisionCoverage' => $customers->pluck('geo_division_id')->filter()->unique()->count(),
            'districtCoverage' => $customers->pluck('geo_district_id')->filter()->unique()->count(),
            'upazilaCoverage' => $customers->pluck('geo_upazila_id')->filter()->unique()->count(),
            'divisionRows' => $divisionRows,
            'topDistricts' => $topDistricts,
            'monthly' => $monthly->all(),
            'recent' => $recent,
            'totalSales' => $customers->sum('total_sales'),
            'totalDue' => $customers->sum('total_due'),
        ]));
    }

    public function map(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)->get();
        $total = $customers->count();

        $markers = $customers->map(function (Customer $customer) {
            $lat = $customer->latitude !== null ? (float) $customer->latitude : null;
            $lng = $customer->longitude !== null ? (float) $customer->longitude : null;
            $precise = $lat !== null && $lng !== null;
            $withinBangladesh = $lat !== null && $lng !== null
                && $lat >= 20.34 && $lat <= 26.64
                && $lng >= 88.01 && $lng <= 92.67;

            if (! $withinBangladesh) {
                $lat = $customer->upazila?->latitude ?? $customer->district?->latitude ?? $customer->division?->latitude;
                $lng = $customer->upazila?->longitude ?? $customer->district?->longitude ?? $customer->division?->longitude;
                $lat = $lat !== null ? (float) $lat : null;
                $lng = $lng !== null ? (float) $lng : null;
                $precise = false;
                $withinBangladesh = $lat !== null && $lng !== null
                    && $lat >= 20.34 && $lat <= 26.64
                    && $lng >= 88.01 && $lng <= 92.67;
            }

            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'mobile' => $customer->mobile,
                'division_id' => $customer->geo_division_id,
                'district_id' => $customer->geo_district_id,
                'upazila_id' => $customer->geo_upazila_id,
                'division' => $customer->division?->name,
                'district' => $customer->district?->name,
                'upazila' => $customer->upazila?->name,
                'sales' => (float) ($customer->total_sales ?? 0),
                'due' => (float) ($customer->total_due ?? 0),
                'lat' => $withinBangladesh ? $lat : null,
                'lng' => $withinBangladesh ? $lng : null,
                'precise' => $precise,
                'url' => route('customers.show', $customer),
            ];
        })->filter(fn (array $marker) => $marker['lat'] !== null && $marker['lng'] !== null)->values()->all();

        $divisionRows = $this->areaRows($customers, GeoDivision::orderBy('name')->get(), 'division', $total);
        $districtRows = $this->areaRows($customers, GeoDistrict::with('division')->orderBy('name')->get(), 'district', $total);
        $upazilaRows = $this->areaRows($customers, GeoUpazila::with('district.division')->orderBy('name')->get(), 'upazila', $total);

        return view('crm.geo-analytics.map', array_merge($this->sharedData($request), [
            'markers' => $markers,
            'divisionRows' => $divisionRows,
            'districtRows' => $districtRows,
            'upazilaRows' => $upazilaRows,
            'divisionStats' => collect($divisionRows)->keyBy('code')->all(),
            'districtStats' => collect($districtRows)->keyBy('code')->all(),
            'upazilaStats' => collect($upazilaRows)->keyBy('code')->all(),
            'total' => $total,
            'mapped' => count($markers),
        ]));
    }

    public function divisions(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)->get();
        $total = $customers->count();
        $rows = $this->areaRows($customers, GeoDivision::with('districts')->orderBy('name')->get(), 'division', $total);

        return view('crm.geo-analytics.divisions', array_merge($this->sharedData($request), [
            'rows' => $rows,
            'total' => $total,
        ]));
    }

    public function districts(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)->get();
        $total = $customers->count();
        $models = GeoDistrict::with(['division', 'upazilas'])
            ->when($request->filled('division'), fn ($query) => $query->where('geo_division_id', $request->integer('division')))
            ->orderBy('name')
            ->get();
        $rows = $this->areaRows($customers, $models, 'district', $total);

        return view('crm.geo-analytics.districts', array_merge($this->sharedData($request), [
            'rows' => $rows,
            'total' => $total,
        ]));
    }

    public function upazilas(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)->get();
        $total = $customers->count();
        $models = GeoUpazila::with(['district.division'])
            ->when($request->filled('district'), fn ($query) => $query->where('geo_district_id', $request->integer('district')))
            ->when($request->filled('division') && ! $request->filled('district'), function ($query) use ($request) {
                $query->whereHas('district', fn ($q) => $q->where('geo_division_id', $request->integer('division')));
            })
            ->orderBy('name')
            ->get();
        $rows = $this->areaRows($customers, $models, 'upazila', $total);

        return view('crm.geo-analytics.upazilas', array_merge($this->sharedData($request), [
            'rows' => $rows,
            'total' => $total,
        ]));
    }

    public function locations(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)
            ->orderBy('customers.id', 'desc')
            ->paginate(30)
            ->withQueryString();

        return view('crm.geo-analytics.locations', array_merge($this->sharedData($request), [
            'customers' => $customers,
            'total' => $customers->total(),
        ]));
    }

    public function marketOpportunity(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)->get();
        $total = $customers->count();
        $byUpazila = $this->aggregate($customers, 'upazila');
        $byDistrict = $this->aggregate($customers, 'district');

        $allUpazilas = GeoUpazila::with('district.division')->get();
        $whiteSpaces = $allUpazilas->filter(fn (GeoUpazila $upazila) => empty($byUpazila[$upazila->id]['customers']))
            ->map(function (GeoUpazila $upazila) use ($byDistrict) {
                $districtCustomers = $byDistrict[$upazila->geo_district_id]['customers'] ?? 0;

                return [
                    'id' => $upazila->id,
                    'name' => $upazila->name,
                    'name_bn' => $upazila->name_bn,
                    'district' => $upazila->district?->name,
                    'division' => $upazila->district?->division?->name,
                    'district_customers' => $districtCustomers,
                    'score' => $districtCustomers,
                    'priority' => $districtCustomers >= 20 ? 'high' : ($districtCustomers >= 8 ? 'medium' : 'low'),
                ];
            })
            ->sortByDesc('score')
            ->take(25)
            ->values()
            ->all();

        $allDistricts = GeoDistrict::with('division')->get();
        $divisionAverages = [];
        foreach ($allDistricts as $district) {
            $divisionAverages[$district->geo_division_id][] = $byDistrict[$district->id]['customers'] ?? 0;
        }
        $divisionAverages = array_map(fn (array $values) => array_sum($values) / max(count($values), 1), $divisionAverages);

        $underPenetrated = $allDistricts->filter(function (GeoDistrict $district) use ($byDistrict, $divisionAverages) {
            $count = $byDistrict[$district->id]['customers'] ?? 0;

            return $count > 0 && $count < ($divisionAverages[$district->geo_division_id] ?? 0);
        })->map(function (GeoDistrict $district) use ($byDistrict, $divisionAverages) {
            $count = $byDistrict[$district->id]['customers'] ?? 0;
            $average = $divisionAverages[$district->geo_division_id] ?? 0;

            return [
                'id' => $district->id,
                'name' => $district->name,
                'division' => $district->division?->name,
                'customers' => $count,
                'average' => round($average, 1),
                'gap' => round(max($average - $count, 0), 1),
            ];
        })->sortByDesc('gap')->take(15)->values()->all();

        $coverageRows = GeoDivision::with('upazilas.district')->get()->map(function (GeoDivision $division) use ($byUpazila) {
            $totalUpazilas = $division->upazilas->count();
            $covered = $division->upazilas->filter(fn (GeoUpazila $upazila) => ! empty($byUpazila[$upazila->id]['customers']))->count();

            return [
                'name' => $division->name,
                'covered' => $covered,
                'total' => $totalUpazilas,
                'percent' => $totalUpazilas ? round($covered / $totalUpazilas * 100, 1) : 0,
            ];
        })->sortByDesc('percent')->values()->all();

        return view('crm.geo-analytics.market-opportunity', array_merge($this->sharedData($request), [
            'whiteSpaces' => $whiteSpaces,
            'underPenetrated' => $underPenetrated,
            'coverageRows' => $coverageRows,
            'total' => $total,
            'coveredUpazilas' => collect($coverageRows)->sum('covered'),
            'totalUpazilas' => $allUpazilas->count(),
        ]));
    }

    public function territory(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)->get();
        $divisions = GeoDivision::orderBy('name')->get();
        $reps = User::orderBy('name')->get(['id', 'name']);

        $matrix = [];
        $repRows = [];
        foreach ($reps as $rep) {
            $own = $customers->filter(fn (Customer $customer) => $customer->created_by === $rep->id);
            $row = ['id' => $rep->id, 'name' => $rep->name, 'values' => [], 'total' => $own->count()];
            foreach ($divisions as $division) {
                $count = $own->filter(fn (Customer $customer) => $customer->geo_division_id === $division->id)->count();
                $row['values'][$division->id] = $count;
            }
            $row['tagged'] = $own->filter(fn (Customer $customer) => $customer->geo_division_id !== null)->count();
            $row['districts'] = $own->pluck('geo_district_id')->filter()->unique()->count();
            $row['sales'] = (float) $own->sum('total_sales');
            $row['due'] = (float) $own->sum('total_due');
            $matrix[] = $row;
            $repRows[] = $row;
        }

        usort($repRows, fn (array $a, array $b) => $b['total'] <=> $a['total']);

        return view('crm.geo-analytics.territory', array_merge($this->sharedData($request), [
            'divisions' => $divisions,
            'matrix' => $matrix,
            'repRows' => $repRows,
            'total' => $customers->count(),
        ]));
    }

    public function marketing(Request $request): View
    {
        $minValue = max(0, (float) $request->input('min_value', 50000));
        $from = $request->filled('date_from') ? $request->date('date_from')?->toDateString() : null;
        $to = $request->filled('date_to') ? $request->date('date_to')?->toDateString() : null;
        $customers = $this->enrichedCustomers($request)->get();
        $total = $customers->count();
        $divisionRows = $this->areaRows($customers, GeoDivision::orderBy('name')->get(), 'division', $total, $minValue, $from, $to);

        $segments = [
            'untagged' => $customers->filter(fn (Customer $customer) => $customer->geo_division_id === null),
            'new' => $customers->filter(fn (Customer $customer) => $this->lifecycle($customer, $from, $to) === 'new'),
            'repeat' => $customers->filter(fn (Customer $customer) => $this->lifecycle($customer, $from, $to) === 'repeat'),
            'at_risk' => $customers->filter(fn (Customer $customer) => $this->lifecycle($customer, $from, $to) === 'at_risk'),
            'high_value' => $customers->filter(fn (Customer $customer) => (float) ($customer->total_sales ?? 0) >= $minValue),
        ];

        $campaigns = [
            'high_value_due' => $customers->filter(fn (Customer $customer) => (float) ($customer->total_sales ?? 0) >= $minValue && (float) ($customer->total_due ?? 0) > 0)->sortByDesc('total_due')->take(10)->values()->all(),
            'at_risk' => $segments['at_risk']->sortByDesc('total_sales')->take(10)->values()->all(),
            'new' => $segments['new']->sortByDesc('created_at')->take(10)->values()->all(),
        ];

        return view('crm.geo-analytics.marketing', array_merge($this->sharedData($request), [
            'segments' => collect($segments)->map(fn ($items) => $items->count())->all(),
            'campaigns' => $campaigns,
            'divisionRows' => $divisionRows,
            'minValue' => $minValue,
            'total' => $total,
        ]));
    }

    public function dataQuality(Request $request): View
    {
        $customers = $this->enrichedCustomers($request)->get();
        $total = $customers->count();
        $issues = $this->qualityIssues($customers);

        $metrics = [
            'division' => $customers->filter(fn (Customer $customer) => $customer->geo_division_id !== null)->count(),
            'district' => $customers->filter(fn (Customer $customer) => $customer->geo_district_id !== null)->count(),
            'upazila' => $customers->filter(fn (Customer $customer) => $customer->geo_upazila_id !== null)->count(),
            'coords' => $customers->filter(fn (Customer $customer) => $customer->latitude !== null && $customer->longitude !== null)->count(),
            'address' => $customers->filter(fn (Customer $customer) => filled($customer->address))->count(),
            'legacy' => $customers->filter(fn (Customer $customer) => filled($customer->location))->count(),
            'complete' => $customers->filter(function (Customer $customer) {
                return $customer->geo_division_id && $customer->geo_district_id && $customer->geo_upazila_id
                    && $customer->latitude !== null && $customer->longitude !== null;
            })->count(),
        ];

        return view('crm.geo-analytics.data-quality', array_merge($this->sharedData($request), [
            'metrics' => $metrics,
            'issues' => $issues->take(50)->values()->all(),
            'issueCount' => $issues->count(),
            'total' => $total,
        ]));
    }

    public function updateLocation(Request $request, Customer $customer): JsonResponse
    {
        $validated = $request->validate([
            'geo_division_id' => 'nullable|exists:geo_divisions,id',
            'geo_district_id' => 'nullable|exists:geo_districts,id',
            'geo_upazila_id' => 'nullable|exists:geo_upazilas,id',
            'latitude' => 'nullable|numeric|between:20,27',
            'longitude' => 'nullable|numeric|between:88,93',
            'address' => 'nullable|string|max:255',
        ]);

        $upazila = ! empty($validated['geo_upazila_id']) ? GeoUpazila::with('district.division')->find($validated['geo_upazila_id']) : null;
        $district = $upazila ? $upazila->district : (! empty($validated['geo_district_id']) ? GeoDistrict::with('division')->find($validated['geo_district_id']) : null);

        if ($upazila) {
            $validated['geo_district_id'] = $upazila->geo_district_id;
        }
        if ($district) {
            $validated['geo_division_id'] = $district->geo_division_id;
        }

        $customer->fill($validated);
        $customer->setRelation('upazila', $upazila);
        $customer->setRelation('district', $district);
        $customer->setRelation('division', $district?->division);

        $label = $customer->locationLabel();
        $customer->location = $label === '—' ? $customer->location : $label;
        $customer->save();
        $customer->load(['division', 'district', 'upazila']);

        return response()->json([
            'message' => __('Location updated successfully'),
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'location' => $customer->locationLabel(),
            ],
        ]);
    }

    public function reports(Request $request): View
    {
        return view('crm.geo-analytics.reports', $this->sharedData($request));
    }

    public function export(Request $request): BinaryFileResponse
    {
        $type = $request->validate([
            'type' => 'required|in:'.implode(',', self::EXPORT_TYPES),
        ])['type'];

        [$headings, $rows] = match ($type) {
            'customers' => $this->customersDataset($request),
            'divisions' => $this->exportAreas($request, 'division'),
            'districts' => $this->exportAreas($request, 'district'),
            'upazilas' => $this->exportAreas($request, 'upazila'),
            'quality' => $this->qualityDataset($request),
            'territory' => $this->territoryDataset($request),
        };

        return Excel::download(
            new GeoAnalyticsExport($rows, $headings),
            "geo-{$type}-".date('Ymd').'.xlsx'
        );
    }

    public function districtOptions(Request $request, GeoDivision $division): JsonResponse
    {
        return response()->json(
            $division->districts()->orderBy('name')->get(['id', 'name', 'name_bn'])
        );
    }

    public function upazilaOptions(Request $request, GeoDistrict $district): JsonResponse
    {
        return response()->json(
            $district->upazilas()->orderBy('name')->get(['id', 'name', 'name_bn'])
        );
    }

    private function sharedData(Request $request): array
    {
        $divisions = GeoDivision::orderBy('name')->get(['id', 'name', 'name_bn']);
        $districts = GeoDistrict::when($request->filled('division'), fn ($query) => $query->where('geo_division_id', $request->integer('division')))
            ->orderBy('name')->get(['id', 'geo_division_id', 'name', 'name_bn']);
        $upazilas = GeoUpazila::when($request->filled('district'), fn ($query) => $query->where('geo_district_id', $request->integer('district')))
            ->orderBy('name')->get(['id', 'geo_district_id', 'name', 'name_bn']);
        $users = Auth::user()->isAdmin()
            ? User::where('role', 'user')->orderBy('name')->get(['id', 'name'])
            : collect();

        return compact('divisions', 'districts', 'upazilas', 'users');
    }

    private function customers(Request $request)
    {
        $query = Customer::query()->with(['division', 'district', 'upazila', 'creator']);

        if (! Auth::user()->isAdmin()) {
            $query->where('created_by', Auth::id());
        } elseif ($request->filled('user_id')) {
            $query->where('created_by', $request->integer('user_id'));
        }

        $geoFilters = [
            'division' => 'geo_division_id',
            'district' => 'geo_district_id',
            'upazila' => 'geo_upazila_id',
        ];
        foreach ($geoFilters as $param => $column) {
            if ($request->filled($param)) {
                $query->where($column, $request->integer($param));
            }
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $quality = $request->string('quality')->toString();
        $minValue = max(0, (float) $request->input('min_value', 50000));
        if ($quality !== '' && in_array($quality, array_merge(self::QUALITY_FILTERS, ['new', 'repeat', 'at_risk', 'high_value']), true)) {
            $this->applyQualityFilter($query, $quality, $request, $minValue);
        }

        return $query;
    }

    private function applyQualityFilter($query, string $quality, Request $request, float $minValue): void
    {
        $from = $request->filled('date_from') ? $request->date('date_from')?->toDateString() : null;
        $to = $request->filled('date_to') ? $request->date('date_to')?->toDateString() : null;
        $hasDateFilter = $from || $to;

        $billDateSql = function ($billQuery) use ($from, $to) {
            if ($from) {
                $billQuery->whereDate('report_date', '>=', $from);
            }
            if ($to) {
                $billQuery->whereDate('report_date', '<=', $to);
            }
        };

        switch ($quality) {
            case 'tagged':
                $query->whereNotNull('geo_division_id');
                break;
            case 'untagged':
                $query->whereNull('geo_division_id')->whereNull('geo_district_id')->whereNull('geo_upazila_id');
                break;
            case 'coords':
                $query->whereNotNull('latitude')->whereNotNull('longitude');
                break;
            case 'no-coords':
                $query->where(function ($q) {
                    $q->whereNull('latitude')->orWhereNull('longitude');
                });
                break;
            case 'legacy':
                $query->whereNotNull('location')->where('location', '!=', '')->whereNull('geo_division_id');
                break;
            case 'complete':
                $query->whereNotNull('geo_division_id')->whereNotNull('geo_district_id')
                    ->whereNotNull('geo_upazila_id')->whereNotNull('latitude')->whereNotNull('longitude');
                break;
            case 'high_value':
                $query->whereHas('bills', $billDateSql, '>=', 1)
                    ->withSum(['bills as _segment_sales' => $billDateSql], 'bill_amount')
                    ->having('_segment_sales', '>=', $minValue);
                break;
            case 'repeat':
                if ($hasDateFilter) {
                    $query->whereHas('bills', $billDateSql, '>', 1);
                } else {
                    $query->whereHas('bills', fn ($q) => $q->where('created_at', '>=', now()->subDays(60)), '>=', 1)
                        ->whereHas('bills', $billDateSql, '>', 1);
                }
                break;
            case 'new':
                if ($hasDateFilter) {
                    $query->whereHas('bills', $billDateSql, '=', 1);
                } else {
                    $query->whereHas('bills', fn ($q) => $q->where('created_at', '>=', now()->subDays(60)), '>=', 1)
                        ->whereHas('bills', $billDateSql, '<=', 1);
                }
                break;
            case 'at_risk':
                if ($hasDateFilter) {
                    $query->whereDoesntHave('bills', $billDateSql);
                } else {
                    $query->whereDoesntHave('bills', fn ($q) => $q->where('created_at', '>=', now()->subDays(60)));
                }
                break;
        }
    }

    private function enrichedCustomers(Request $request)
    {
        $from = $request->filled('date_from') ? $request->date('date_from')?->toDateString() : null;
        $to = $request->filled('date_to') ? $request->date('date_to')?->toDateString() : null;

        return $this->customers($request)
            ->withCount(['bills' => fn ($q) => $this->billDates($q, $from, $to)])
            ->withSum(['bills as total_sales' => fn ($q) => $this->billDates($q, $from, $to)], 'bill_amount')
            ->withSum(['dues as total_due' => fn ($q) => $q->where('status', 'pending')], 'amount')
            ->withMax(['bills as geo_last_bill' => fn ($q) => $this->billDates($q, $from, $to)], 'report_date');
    }

    private function billDates($query, ?string $from, ?string $to)
    {
        if ($from) {
            $query->whereDate('report_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('report_date', '<=', $to);
        }

        return $query;
    }

    private function emptyStats(): array
    {
        return [
            'customers' => 0, 'sales' => 0, 'due' => 0, 'with_coords' => 0,
            'untagged' => 0, 'new' => 0, 'repeat' => 0, 'at_risk' => 0, 'high_value' => 0,
        ];
    }

    private function aggregate($customers, string $relation, float $minValue = 50000, ?string $from = null, ?string $to = null): array
    {
        $stats = [];
        foreach ($customers as $customer) {
            $model = $customer->{$relation};
            $key = $model?->id ?? 0;
            if (! isset($stats[$key])) {
                $stats[$key] = $this->emptyStats();
            }

            $stats[$key]['customers']++;
            $stats[$key]['sales'] += (float) ($customer->total_sales ?? 0);
            $stats[$key]['due'] += (float) ($customer->total_due ?? 0);
            if ($customer->effective_latitude !== null) {
                $stats[$key]['with_coords']++;
            }
            if ((float) ($customer->total_sales ?? 0) >= $minValue) {
                $stats[$key]['high_value']++;
            }

            $lifecycle = $customer->geo_division_id === null ? 'untagged' : $this->lifecycle($customer, $from, $to);
            $stats[$key][$lifecycle]++;
        }

        return $stats;
    }

    private function lifecycle(Customer $customer, ?string $from = null, ?string $to = null): string
    {
        if ($from || $to) {
            $count = (int) ($customer->bills_count ?? 0);
            if ($count > 1) {
                return 'repeat';
            }
            if ($count === 1) {
                return 'new';
            }

            return 'at_risk';
        }

        $last = $customer->geo_last_bill ? Carbon::parse($customer->geo_last_bill) : null;
        if (! $last || $last->diffInDays(now()) > 60) {
            return 'at_risk';
        }

        return (int) ($customer->bills_count ?? 0) > 1 ? 'repeat' : 'new';
    }

    private function areaRows($customers, $models, string $relation, int $total, float $minValue = 50000, ?string $from = null, ?string $to = null): array
    {
        $stats = $this->aggregate($customers, $relation, $minValue, $from, $to);

        return $models->map(function ($model) use ($stats, $total, $relation) {
            $row = $this->emptyStats();
            $row['id'] = $model->id;
            $row['code'] = $model->code;
            $row['name'] = $model->name;
            $row['name_bn'] = $model->name_bn;
            $row['latitude'] = $model->latitude;
            $row['longitude'] = $model->longitude;
            $row['share'] = $total ? round(($stats[$model->id]['customers'] ?? 0) / $total * 100, 1) : 0;
            $row['parent'] = match ($relation) {
                'district' => $model->division?->name,
                'upazila' => $model->district?->division?->name,
                default => null,
            };
            $row['parent_district'] = $relation === 'upazila' ? $model->district?->name : null;
            $row['children'] = match ($relation) {
                'division' => $model->districts->count() ?? 0,
                'district' => $model->upazilas->count() ?? 0,
                default => 0,
            };

            return array_merge($row, $stats[$model->id] ?? []);
        })->values()->all();
    }

    private function qualityIssues($customers)
    {
        return $customers->filter(function (Customer $customer) {
            return $this->issueList($customer) !== [];
        })->map(function (Customer $customer) {
            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'mobile' => $customer->mobile,
                'legacy_location' => $customer->location,
                'division' => $customer->division?->name,
                'district' => $customer->district?->name,
                'upazila' => $customer->upazila?->name,
                'division_id' => $customer->geo_division_id,
                'district_id' => $customer->geo_district_id,
                'upazila_id' => $customer->geo_upazila_id,
                'address' => $customer->address,
                'latitude' => $customer->latitude,
                'longitude' => $customer->longitude,
                'issues' => $this->issueList($customer),
            ];
        });
    }

    private function issueList(Customer $customer): array
    {
        $issues = [];
        if (! $customer->geo_division_id && ! $customer->geo_district_id && ! $customer->geo_upazila_id) {
            $issues[] = __('No geo location');
        }
        if (filled($customer->location) && ! $customer->geo_division_id) {
            $issues[] = __('Legacy text only');
        }
        if ($customer->latitude === null || $customer->longitude === null) {
            $issues[] = __('Missing coordinates');
        }
        if ($customer->district && $customer->geo_division_id && $customer->district->geo_division_id !== $customer->geo_division_id) {
            $issues[] = __('District / division mismatch');
        }
        if ($customer->upazila && $customer->geo_district_id && $customer->upazila->geo_district_id !== $customer->geo_district_id) {
            $issues[] = __('Upazila / district mismatch');
        }
        if (($customer->latitude !== null) xor ($customer->longitude !== null)) {
            $issues[] = __('Partial coordinates');
        }

        return $issues;
    }

    private function customersDataset(Request $request): array
    {
        $customers = $this->enrichedCustomers($request)->orderBy('customers.id', 'desc')->get();

        $rows = $customers->map(fn (Customer $customer) => [
            $customer->id,
            $customer->name,
            $customer->mobile ?? '',
            $customer->division?->name ?? '',
            $customer->district?->name ?? '',
            $customer->upazila?->name ?? '',
            $customer->location ?? '',
            $customer->address ?? '',
            $customer->latitude ?? '',
            $customer->longitude ?? '',
            number_format((float) ($customer->total_sales ?? 0), 2, '.', ''),
            number_format((float) ($customer->total_due ?? 0), 2, '.', ''),
            $customer->creator?->name ?? '',
            $customer->created_at?->format('Y-m-d') ?? '',
        ])->all();

        return [
            ['ID', 'Name', 'Mobile', 'Division', 'District', 'Upazila', 'Legacy Location', 'Address', 'Latitude', 'Longitude', 'Total Sales', 'Total Due', 'Created By', 'Created At'],
            $rows,
        ];
    }

    private function exportAreas(Request $request, string $relation): array
    {
        $customers = $this->enrichedCustomers($request)->get();
        $models = match ($relation) {
            'division' => GeoDivision::orderBy('name')->get(),
            'district' => GeoDistrict::with('division')->orderBy('name')->get(),
            default => GeoUpazila::with('district.division')->orderBy('name')->get(),
        };
        $rows = $this->areaRows($customers, $models, $relation, $customers->count());

        return [
            ['ID', 'Name', 'Bengali Name', 'Division', 'District', 'Customers', 'Share %', 'Total Sales', 'Total Due', 'With Coordinates', 'Latitude', 'Longitude'],
            array_map(fn (array $row) => [
                $row['id'], $row['name'], $row['name_bn'], $row['parent'] ?? '', $row['parent_district'] ?? '',
                $row['customers'], $row['share'], number_format($row['sales'], 2, '.', ''),
                number_format($row['due'], 2, '.', ''), $row['with_coords'], $row['latitude'] ?? '', $row['longitude'] ?? '',
            ], $rows),
        ];
    }

    private function qualityDataset(Request $request): array
    {
        $rows = $this->qualityIssues($this->enrichedCustomers($request)->get())
            ->map(fn (array $issue) => [
                $issue['id'], $issue['name'], $issue['mobile'] ?? '', $issue['legacy_location'] ?? '',
                $issue['division'] ?? '', $issue['district'] ?? '', $issue['upazila'] ?? '', implode('; ', $issue['issues']),
            ])->all();

        return [
            ['ID', 'Name', 'Mobile', 'Legacy Location', 'Division', 'District', 'Upazila', 'Issues'],
            $rows,
        ];
    }

    private function territoryDataset(Request $request): array
    {
        $customers = $this->enrichedCustomers($request)->get();
        $rows = User::orderBy('name')->get()->map(function (User $rep) use ($customers) {
            $own = $customers->filter(fn (Customer $customer) => $customer->created_by === $rep->id);

            return [
                $rep->id, $rep->name, $own->count(),
                $own->filter(fn (Customer $customer) => $customer->geo_division_id !== null)->count(),
                $own->pluck('geo_district_id')->filter()->unique()->count(),
                number_format((float) $own->sum('total_sales'), 2, '.', ''),
                number_format((float) $own->sum('total_due'), 2, '.', ''),
            ];
        })->all();

        return [
            ['User ID', 'Sales Rep', 'Customers', 'Geo Tagged', 'Districts Covered', 'Total Sales', 'Total Due'],
            $rows,
        ];
    }
}
