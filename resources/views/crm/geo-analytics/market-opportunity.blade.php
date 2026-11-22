@extends('layouts.admin')

@section('title', __('Market Opportunity'))
@section('header', __('Market Opportunity'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Market Opportunity') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
        <p class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Upazila Coverage') }}</p>
        <h3 class="fw-bold mb-0">{{ format_number($coveredUpazilas) }} / {{ format_number($totalUpazilas) }}</h3>
        <div class="progress mt-2" style="height:6px;"><div class="progress-bar bg-success" style="width: {{ $totalUpazilas ? $coveredUpazilas / $totalUpazilas * 100 : 0 }}%"></div></div>
    </div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
        <p class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Untapped Areas') }}</p>
        <h3 class="fw-bold mb-0">{{ format_number($totalUpazilas - $coveredUpazilas) }}</h3>
        <small class="text-muted">{{ __('Upazilas with no customer yet') }}</small>
    </div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
        <p class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Customers in Scope') }}</p>
        <h3 class="fw-bold mb-0">{{ format_number($total) }}</h3>
        <small class="text-muted">{{ __('Used as demand proxy for scoring') }}</small>
    </div></div></div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Coverage Gap by Division') }}</h6></div>
    <div class="card-body"><canvas id="coverageChart" height="170"></canvas></div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">{{ __('Top Untapped Upazilas') }}</h6>
        <small class="text-muted">{{ __('Ranked by demand in parent district') }}</small>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>#</th><th>{{ __('Upazila / Thana') }}</th><th>{{ __('District') }}</th><th>{{ __('Division') }}</th>
                <th class="text-end">{{ __('District Customers') }}</th><th>{{ __('Priority') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($whiteSpaces as $index => $area)
                <tr>
                    <td class="text-muted">{{ $index + 1 }}</td>
                    <td class="fw-semibold">{{ $area['name'] }} @if (app()->getLocale() === 'bn')<div class="small text-muted">{{ $area['name_bn'] }}</div>@endif</td>
                    <td>{{ $area['district'] }}</td><td class="small text-muted">{{ $area['division'] }}</td>
                    <td class="text-end">{{ format_number($area['score']) }}</td>
                    <td><span class="badge bg-{{ $area['priority'] === 'high' ? 'danger' : ($area['priority'] === 'medium' ? 'warning text-dark' : 'secondary') }}">{{ __(ucfirst($area['priority'])) }}</span></td>
                    <td><a href="{{ route('crm.geo.locations', ['upazila' => $area['id']]) }}" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-arrow-right"></i></a></td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No untapped areas found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Under-Penetrated Districts') }}</h6></div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>{{ __('District') }}</th><th>{{ __('Division') }}</th><th class="text-end">{{ __('Customers') }}</th>
                <th class="text-end">{{ __('Division Average') }}</th><th class="text-end">{{ __('Gap') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($underPenetrated as $area)
                <tr>
                    <td class="fw-semibold">{{ $area['name'] }}</td><td class="small text-muted">{{ $area['division'] }}</td>
                    <td class="text-end">{{ format_number($area['customers']) }}</td><td class="text-end">{{ format_number($area['average'], 1) }}</td>
                    <td class="text-end text-danger fw-bold">{{ format_number($area['gap'], 1) }}</td>
                    <td><a href="{{ route('crm.geo.locations', ['district' => $area['id']]) }}" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-arrow-right"></i></a></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var rows = @json($coverageRows);
    new Chart(document.getElementById('coverageChart'), {
        type: 'bar',
        data: {
            labels: rows.map(function (r) { return r.name; }),
            datasets: [{ label: '{{ __('Coverage %') }}', data: rows.map(function (r) { return r.percent; }), backgroundColor: '#20c997', borderRadius: 4 }]
        },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, max: 100 } } }
    });
});
</script>
@endpush
