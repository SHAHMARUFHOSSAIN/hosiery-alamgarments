@extends('layouts.admin')

@section('title', __('Reports & Export'))
@section('header', __('Reports & Export'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Reports & Export') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

@php $query = request()->getQueryString() ? '?' . request()->getQueryString() : ''; @endphp

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">{{ __('Export Datasets') }}</h6>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> {{ __('Print') }}</button>
    </div>
    <div class="card-body">
        <p class="small text-muted">{{ __('Exports use the active filters above and download as an Excel workbook.') }}</p>
        <div class="row g-3">
            @foreach ([
                ['customers', __('Customer Location Export'), __('All customers with division, district, upazila, coordinates, sales and dues.'), 'bi-people'],
                ['divisions', __('Division Summary'), __('Customer count, share, sales, dues and mapping status per division.'), 'bi-grid-1x2'],
                ['districts', __('District Summary'), __('District-level performance and coverage.'), 'bi-geo-alt'],
                ['upazilas', __('Upazila Summary'), __('Thana / upazila-level performance and coverage.'), 'bi-pin-map'],
                ['quality', __('Data Quality Issues'), __('Customers with missing or inconsistent location information.'), 'bi-shield-exclamation'],
                ['territory', __('Sales Territory Summary'), __('Customer coverage and performance by sales rep.'), 'bi-diagram-3'],
            ] as [$type, $title, $description, $icon])
            <div class="col-md-6 col-xl-4">
                <div class="border rounded p-3 h-100">
                    <h6 class="fw-bold mb-1"><i class="bi {{ $icon }} text-primary"></i> {{ $title }}</h6>
                    <p class="small text-muted mb-3">{{ $description }}</p>
                    <a href="{{ route('crm.geo.export', ['type' => $type]) }}{{ $query }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-file-earmark-excel"></i> {{ __('Download Excel') }}
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Report Guide') }}</h6></div>
    <div class="card-body">
        <div class="row g-3 small">
            <div class="col-md-4"><h6 class="fw-bold">{{ __('Overview Dashboard') }}</h6>
                <p class="text-muted">{{ __('High-level coverage, customer distribution and recent activity.') }}</p></div>
            <div class="col-md-4"><h6 class="fw-bold">{{ __('Bangladesh Map') }}</h6>
                <p class="text-muted">{{ __('Interactive marker map with division volume circles and customer popups.') }}</p></div>
            <div class="col-md-4"><h6 class="fw-bold">{{ __('Area Analysis') }}</h6>
                <p class="text-muted">{{ __('Division, district and upazila breakdowns with sales, dues and segments.') }}</p></div>
            <div class="col-md-4"><h6 class="fw-bold">{{ __('Market Opportunity') }}</h6>
                <p class="text-muted">{{ __('Untapped upazilas and under-penetrated districts ranked by demand proxy.') }}</p></div>
            <div class="col-md-4"><h6 class="fw-bold">{{ __('Marketing Analysis') }}</h6>
                <p class="text-muted">{{ __('Lifecycle segments and campaign-ready customer lists by geography.') }}</p></div>
            <div class="col-md-4"><h6 class="fw-bold">{{ __('Location Data Quality') }}</h6>
                <p class="text-muted">{{ __('Completeness metrics and one-click fixes for customer location records.') }}</p></div>
        </div>
    </div>
</div>
@endsection
