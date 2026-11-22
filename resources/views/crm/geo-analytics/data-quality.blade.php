@extends('layouts.admin')

@section('title', __('Location Data Quality'))
@section('header', __('Location Data Quality'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Data Quality') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="row g-3 mb-4">
    @foreach ([
        ['division', __('Has Division'), 'primary'],
        ['district', __('Has District'), 'info'],
        ['upazila', __('Has Upazila'), 'success'],
        ['coords', __('Has Coordinates'), 'warning'],
        ['address', __('Has Address'), 'secondary'],
        ['complete', __('Fully Complete'), 'dark'],
    ] as [$key, $label, $color])
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <p class="text-muted small mb-1">{{ $label }}</p>
            <h4 class="fw-bold mb-0">{{ format_number($metrics[$key]) }}</h4>
            <div class="progress mt-2" style="height:5px;">
                <div class="progress-bar bg-{{ $color }}" style="width: {{ $total ? $metrics[$key] / $total * 100 : 0 }}%"></div>
            </div>
            <small class="text-muted">{{ $total ? format_number($metrics[$key] / $total * 100, 1) : 0 }}%</small>
        </div></div>
    </div>
    @endforeach
</div>

<div class="alert alert-info d-flex justify-content-between align-items-center">
    <span><i class="bi bi-info-circle"></i> {{ format_number($issueCount) }} {{ __('customers have one or more location data issues.') }}</span>
    <a href="{{ route('crm.geo.export', ['type' => 'quality']) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i> {{ __('Export Issues') }}</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Customers With Issues') }}</h6></div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light">
                <tr><th>{{ __('Customer') }}</th><th>{{ __('Legacy Location') }}</th><th>{{ __('Division') }}</th>
                    <th>{{ __('District') }}</th><th>{{ __('Upazila') }}</th><th>{{ __('Issues') }}</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($issues as $issue)
                <tr>
                    <td class="fw-semibold">{{ $issue['name'] }}<div class="small text-muted">{{ $issue['mobile'] ?? '' }}</div></td>
                    <td class="small text-muted">{{ $issue['legacy_location'] ?? '—' }}</td>
                    <td class="small">{{ $issue['division'] ?? '—' }}</td>
                    <td class="small">{{ $issue['district'] ?? '—' }}</td>
                    <td class="small">{{ $issue['upazila'] ?? '—' }}</td>
                    <td>@foreach ($issue['issues'] as $problem)<span class="badge bg-warning text-dark me-1">{{ $problem }}</span>@endforeach</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1" data-geo-fix="{{ $issue['id'] }}"
                                data-name="{{ e($issue['name']) }}"
                                data-division="{{ $issue['division_id'] }}" data-district="{{ $issue['district_id'] }}"
                                data-upazila="{{ $issue['upazila_id'] }}" data-lat="{{ $issue['latitude'] }}"
                                data-lng="{{ $issue['longitude'] }}" data-address="{{ e($issue['address']) }}">
                            <i class="bi bi-tools"></i>
                        </button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No issues found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('crm.geo-analytics.partials.quick-fix')
@endsection
