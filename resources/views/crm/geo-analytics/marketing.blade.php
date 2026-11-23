@extends('layouts.admin')

@section('title', __('Marketing Analysis'))
@section('header', __('Marketing Analysis'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Marketing') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="row g-3 mb-4">
    @foreach ([
        ['untagged', __('Untagged'), 'secondary', 'bi-geo-alt'],
        ['new', __('New'), 'success', 'bi-person-plus'],
        ['repeat', __('Repeat'), 'info', 'bi-arrow-repeat'],
        ['at_risk', __('At Risk'), 'warning', 'bi-exclamation-triangle'],
        ['high_value', __('High Value'), 'primary', 'bi-star'],
    ] as [$key, $label, $color, $icon])
    @php
        $segmentUrl = route('crm.geo.locations', array_merge(request()->except(['page', 'quality']), ['quality' => $key]));
    @endphp
    <div class="col-6 col-lg-3 col-xl-2">
        <a href="{{ $segmentUrl }}" class="text-decoration-none text-reset d-block h-100">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <p class="text-muted small mb-1"><i class="bi {{ $icon }}"></i> {{ $label }}</p>
                <h3 class="fw-bold mb-0">{{ format_number($segments[$key] ?? 0) }}</h3>
                <small class="text-muted">{{ $total ? format_number(($segments[$key] ?? 0) / $total * 100, 1) : 0 }}% {{ __('of customers') }}</small>
            </div></div>
        </a>
    </div>
    @endforeach
    <div class="col-6 col-lg-3 col-xl-2">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <p class="text-muted small mb-1">{{ __('High Value Threshold') }}</p>
            <h4 class="fw-bold mb-0">{{ format_currency($minValue) }}</h4>
            <div class="mt-2"><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#thresholdBox">{{ __('Change') }}</button></div>
            <div class="collapse mt-2" id="thresholdBox">
                <form method="GET" class="d-flex gap-1"><input type="number" name="min_value" value="{{ $minValue }}" class="form-control form-control-sm">
                    <button class="btn btn-sm btn-primary">{{ __('Set') }}</button></form>
            </div>
        </div></div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Customer Segments by Division') }}</h6></div>
    <div class="card-body"><canvas id="segmentChart" height="180"></canvas></div>
</div>

<div class="row g-3">
    @foreach ([
        ['high_value_due', __('High Value with Due'), 'bi-cash-coin'],
        ['at_risk', __('At Risk — Top Spenders'), 'bi-hourglass-split'],
        ['new', __('Recently Added'), 'bi-person-plus'],
    ] as [$key, $title, $icon])
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi {{ $icon }}"></i> {{ $title }}</h6></div>
            <div class="list-group list-group-flush">
                @forelse ($campaigns[$key] as $customer)
                <a href="{{ route('customers.show', $customer) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small">
                    <span><strong>{{ $customer->name }}</strong><br><span class="text-muted">{{ $customer->locationLabel() }}</span></span>
                    <span class="text-end">{{ format_currency($key === 'high_value_due' ? $customer->total_due : $customer->total_sales) }}</span>
                </a>
                @empty
                <div class="list-group-item text-muted small py-4 text-center">{{ __('No customers') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var rows = @json($divisionRows);
    new Chart(document.getElementById('segmentChart'), {
        type: 'bar',
        data: {
            labels: rows.map(function (r) { return r.name; }),
            datasets: [
                { label: '{{ __('New') }}', data: rows.map(function (r) { return r.new; }), backgroundColor: '#198754' },
                { label: '{{ __('Repeat') }}', data: rows.map(function (r) { return r.repeat; }), backgroundColor: '#0dcaf0' },
                { label: '{{ __('At Risk') }}', data: rows.map(function (r) { return r.at_risk; }), backgroundColor: '#ffc107' },
                { label: '{{ __('Untagged') }}', data: rows.map(function (r) { return r.untagged; }), backgroundColor: '#adb5bd' }
            ]
        },
        options: { responsive: true, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
