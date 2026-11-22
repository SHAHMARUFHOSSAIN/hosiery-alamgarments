@extends('layouts.admin')

@section('title', __('Division Analysis'))
@section('header', __('Division Analysis'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Divisions') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Customer Distribution by Division') }}</h6></div>
    <div class="card-body"><canvas id="areaChart" height="180"></canvas></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">{{ __('All Divisions') }}</h6>
        <span class="badge bg-light text-dark">{{ format_number($total) }} {{ __('customers in scope') }}</span>
    </div>
    @include('crm.geo-analytics.partials.area-table', ['rows' => $rows, 'level' => 'division'])
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var rows = @json($rows);
    new Chart(document.getElementById('areaChart'), {
        type: 'bar',
        data: {
            labels: rows.map(function (r) { return r.name; }),
            datasets: [
                { label: '{{ __('Customers') }}', data: rows.map(function (r) { return r.customers; }), backgroundColor: '#4361ee', borderRadius: 4 },
                { label: '{{ __('With Coordinates') }}', data: rows.map(function (r) { return r.with_coords; }), backgroundColor: '#20c997', borderRadius: 4 }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
