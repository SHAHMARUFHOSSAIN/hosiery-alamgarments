@extends('layouts.admin')

@section('title', __('Thana / Upazila Analysis'))
@section('header', __('Thana / Upazila Analysis'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Upazilas') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Top Upazilas by Customers') }}</h6></div>
    <div class="card-body"><canvas id="areaChart" height="180"></canvas></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">{{ __('All Upazilas / Thanas') }}</h6>
        <span class="badge bg-light text-dark">{{ count($rows) }} {{ __('upazilas') }}</span>
    </div>
    @include('crm.geo-analytics.partials.area-table', ['rows' => $rows, 'level' => 'upazila'])
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var rows = @json($rows).slice().sort(function (a, b) { return b.customers - a.customers; }).slice(0, 15);
    new Chart(document.getElementById('areaChart'), {
        type: 'bar',
        data: {
            labels: rows.map(function (r) { return r.name + ' (' + (r.parent_district || '') + ')'; }),
            datasets: [{ label: '{{ __('Customers') }}', data: rows.map(function (r) { return r.customers; }), backgroundColor: '#6f42c1', borderRadius: 4 }]
        },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
