@extends('layouts.admin')

@section('title', __('Customer Location List'))
@section('header', __('Customer Location List'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Locations') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">{{ __('Customers') }}</h6>
        <span class="badge bg-light text-dark">{{ format_number($total) }} {{ __('records') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('Customer') }}</th>
                    <th>{{ __('Mobile') }}</th>
                    <th>{{ __('Division') }}</th>
                    <th>{{ __('District') }}</th>
                    <th>{{ __('Upazila / Thana') }}</th>
                    <th>{{ __('Legacy Location') }}</th>
                    <th class="text-end">{{ __('Sales') }}</th>
                    <th class="text-end">{{ __('Due') }}</th>
                    <th>{{ __('Sales Rep') }}</th>
                    <th>{{ __('Quality') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                <tr>
                    <td><a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a></td>
                    <td class="small">{{ $customer->mobile ?? '—' }}</td>
                    <td class="small">{{ $customer->division?->name ?? '—' }}</td>
                    <td class="small">{{ $customer->district?->name ?? '—' }}</td>
                    <td class="small">{{ $customer->upazila?->name ?? '—' }}</td>
                    <td class="small text-muted">{{ $customer->location ?? '—' }}</td>
                    <td class="text-end">{{ format_currency($customer->total_sales) }}</td>
                    <td class="text-end text-danger">{{ format_currency($customer->total_due) }}</td>
                    <td class="small">{{ $customer->creator?->name ?? '—' }}</td>
                    <td>
                        @if ($customer->geo_division_id && $customer->geo_district_id && $customer->geo_upazila_id && $customer->latitude !== null && $customer->longitude !== null)
                        <span class="badge bg-success">{{ __('Complete') }}</span>
                        @elseif ($customer->geo_division_id)
                        <span class="badge bg-warning text-dark">{{ __('Partial') }}</span>
                        @else
                        <span class="badge bg-secondary">{{ __('Untagged') }}</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1" data-geo-fix="{{ $customer->id }}"
                                data-name="{{ e($customer->name) }}"
                                data-division="{{ $customer->geo_division_id }}"
                                data-district="{{ $customer->geo_district_id }}"
                                data-upazila="{{ $customer->geo_upazila_id }}"
                                data-lat="{{ $customer->latitude }}" data-lng="{{ $customer->longitude }}"
                                data-address="{{ e($customer->address) }}" title="{{ __('Edit location') }}">
                            <i class="bi bi-geo-alt"></i>
                        </button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="11" class="text-center text-muted py-4">{{ __('No customers found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">{{ $customers->links() }}</div>
</div>

@include('crm.geo-analytics.partials.quick-fix')
@endsection
