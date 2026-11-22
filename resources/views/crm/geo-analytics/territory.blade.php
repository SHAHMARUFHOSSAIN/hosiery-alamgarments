@extends('layouts.admin')

@section('title', __('Sales Territory'))
@section('header', __('Sales Territory'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Sales Territory') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Customer Coverage by Sales Rep') }}</h6></div>
    <div class="card-body"><canvas id="territoryChart" height="180"></canvas></div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Territory Matrix') }}</h6></div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0 align-middle">
            <thead class="table-light">
                <tr><th rowspan="2" class="align-middle">{{ __('Sales Rep') }}</th>
                    <th colspan="{{ count($divisions) }}" class="text-center border-bottom">{{ __('Divisions') }}</th>
                    <th rowspan="2" class="text-end align-middle">{{ __('Total') }}</th></tr>
                <tr>@foreach ($divisions as $division)<th class="text-center small">{{ $division->name }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse ($matrix as $row)
                <tr>
                    <td class="fw-semibold">{{ $row['name'] }}</td>
                    @foreach ($divisions as $division)
                    @php $count = $row['values'][$division->id] ?? 0; @endphp
                    <td class="text-center {{ $count ? 'table-primary' : 'text-muted' }}">{{ $count ?: '—' }}</td>
                    @endforeach
                    <td class="text-end fw-bold">{{ format_number($row['total']) }}</td>
                </tr>
                @empty
                <tr><td colspan="{{ count($divisions) + 2 }}" class="text-center text-muted py-4">{{ __('No sales reps found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Sales Rep Performance') }}</h6></div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>{{ __('Sales Rep') }}</th><th class="text-end">{{ __('Customers') }}</th>
                <th class="text-end">{{ __('Geo Tagged') }}</th><th class="text-end">{{ __('Districts Covered') }}</th>
                <th class="text-end">{{ __('Sales') }}</th><th class="text-end">{{ __('Due') }}</th></tr></thead>
            <tbody>
                @forelse ($repRows as $row)
                <tr>
                    <td class="fw-semibold">{{ $row['name'] }}</td>
                    <td class="text-end">{{ format_number($row['total']) }}</td>
                    <td class="text-end">{{ format_number($row['tagged']) }}</td>
                    <td class="text-end">{{ format_number($row['districts']) }}</td>
                    <td class="text-end">{{ format_currency($row['sales']) }}</td>
                    <td class="text-end text-danger">{{ format_currency($row['due']) }}</td>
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
    var rows = @json($repRows);
    new Chart(document.getElementById('territoryChart'), {
        type: 'bar',
        data: {
            labels: rows.map(function (r) { return r.name; }),
            datasets: [
                { label: '{{ __('Geo Tagged') }}', data: rows.map(function (r) { return r.tagged; }), backgroundColor: '#0d6efd', borderRadius: 4 },
                { label: '{{ __('Untagged') }}', data: rows.map(function (r) { return r.total - r.tagged; }), backgroundColor: '#dee2e6', borderRadius: 4 }
            ]
        },
        options: { responsive: true, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
