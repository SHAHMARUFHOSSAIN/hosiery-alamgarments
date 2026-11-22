@extends('layouts.admin')

@section('title', __('Customer Geo-Analytics'))
@section('header', __('Customer Geo-Analytics'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('CRM') }}</li>
        <li class="breadcrumb-item active">{{ __('Overview') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <p class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Total Customers') }}</p>
            <h3 class="fw-bold mb-0">{{ format_number($total) }}</h3>
            <small class="text-muted">{{ __('In selected scope') }}</small>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <p class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Geo Tagged') }}</p>
            <h3 class="fw-bold mb-0">{{ format_number($tagged) }}</h3>
            <div class="progress mt-2" style="height:6px;">
                <div class="progress-bar bg-primary" style="width: {{ $total ? $tagged / $total * 100 : 0 }}%"></div>
            </div>
            <small class="text-muted">{{ $total ? format_number($tagged / $total * 100, 1) : 0 }}% {{ __('coverage') }}</small>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <p class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Map Ready') }}</p>
            <h3 class="fw-bold mb-0">{{ format_number($withCoords) }}</h3>
            <small class="text-muted">{{ __('Customers with coordinates') }}</small>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <p class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Areas Covered') }}</p>
            <h4 class="fw-bold mb-1">{{ $divisionCoverage }} / {{ $districtCoverage }} / {{ $upazilaCoverage }}</h4>
            <small class="text-muted">{{ __('Division / District / Upazila') }}</small>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Customers by Division') }}</h6></div>
            <div class="card-body"><canvas id="divisionChart" height="260"></canvas></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('New Customers Trend') }}</h6></div>
            <div class="card-body"><canvas id="monthlyChart" height="260"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between">
                <h6 class="mb-0 fw-bold">{{ __('Top Districts') }}</h6>
                <a href="{{ route('crm.geo.districts') }}" class="small">{{ __('View all') }}</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>{{ __('District') }}</th><th>{{ __('Division') }}</th><th class="text-end">{{ __('Customers') }}</th><th class="text-end">{{ __('Sales') }}</th></tr></thead>
                    <tbody>
                        @forelse ($topDistricts as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td class="text-muted">{{ $row['parent'] }}</td>
                            <td class="text-end">{{ format_number($row['customers']) }}</td>
                            <td class="text-end">{{ format_currency($row['sales']) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">{{ __('No data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between">
                <h6 class="mb-0 fw-bold">{{ __('Recently Added') }}</h6>
                <a href="{{ route('crm.geo.locations') }}" class="small">{{ __('View all') }}</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>{{ __('Customer') }}</th><th>{{ __('Area') }}</th><th class="text-end">{{ __('Sales') }}</th></tr></thead>
                    <tbody>
                        @forelse ($recent as $customer)
                        <tr>
                            <td><a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a></td>
                            <td class="small text-muted">{{ $customer->locationLabel() }}</td>
                            <td class="text-end">{{ format_currency($customer->total_sales) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">{{ __('No data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var divisionData = @json($divisionRows);
    var monthlyData = @json($monthly);
    new Chart(document.getElementById('divisionChart'), {
        type: 'bar',
        data: {
            labels: divisionData.map(function (r) { return r.name; }),
            datasets: [{ label: '{{ __('Customers') }}', data: divisionData.map(function (r) { return r.customers; }), backgroundColor: '#4361ee', borderRadius: 4 }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: monthlyData.map(function (r) { return r.label; }),
            datasets: [{ label: '{{ __('New Customers') }}', data: monthlyData.map(function (r) { return r.customers; }), borderColor: '#198754', backgroundColor: 'rgba(25,135,84,.12)', fill: true, tension: .35 }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
