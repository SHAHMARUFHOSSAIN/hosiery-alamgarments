@extends('layouts.admin')

@section('title', __('Product Returns'))

@section('header', __('Product Management'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Returns') }}</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="mb-0">{{ __('Product Returns') }}</h2>
        <div class="btn-group btn-group-sm mt-2" role="group" aria-label="Product navigation">
            <a href="{{ route('products.catalog') }}" class="btn btn-outline-primary">
                <i class="bi bi-list-ul"></i> {{ __('Product List') }}
            </a>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-graph-up"></i> {{ __('Sales Reports') }}
            </a>
            <a href="{{ route('products.returns') }}" class="btn btn-outline-danger active">
                <i class="bi bi-arrow-counterclockwise"></i> {{ __('Returns') }}
            </a>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-1">{{ __('Period') }}</label>
                <select name="period" class="form-select form-select-sm">
                    @foreach(['all' => __('All Time'), 'today' => __('Today'), 'week' => __('This Week'), 'month' => __('This Month'), 'year' => __('This Year')] as $key => $label)
                    <option value="{{ $key }}" {{ $period === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> {{ __('Filter') }}</button>
                <a href="{{ route('products.returns') }}" class="btn btn-sm btn-outline-secondary">{{ __('Clear') }}</a>
            </div>
        </form>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small">{{ __('Total Returned Value') }}</div>
                    <div class="fs-4 fw-bold text-danger">{{ format_currency($totalAmount) }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small">{{ __('Bills With Returns') }}</div>
                    <div class="fs-4 fw-bold">{{ $totalBills }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small">{{ __('Average Per Return') }}</div>
                    <div class="fs-4 fw-bold">{{ format_currency($totalBills > 0 ? $totalAmount / $totalBills : 0) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="bi bi-bar-chart-line"></i> {{ __('Returns by Month') }}</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Month') }}</th>
                            <th class="text-end">{{ __('Bills') }}</th>
                            <th class="text-end">{{ __('Return Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($byMonth as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['label'] }}</td>
                            <td class="text-end">{{ $row['bill_count'] }}</td>
                            <td class="text-end fw-semibold text-danger">{{ format_currency($row['total_amount']) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-3">{{ __('No returns recorded yet') }}</td></tr>
                        @endforelse
                    </tbody>
                    @if($byMonth->isNotEmpty())
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="2" class="text-end">{{ __('Total') }}:</td>
                            <td class="text-end text-danger">{{ format_currency($byMonth->sum('total_amount')) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="bi bi-person-lines-fill"></i> {{ __('Top Customers by Return Value') }}</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 8%;">#</th>
                            <th>{{ __('Customer') }}</th>
                            <th class="text-end">{{ __('Bills') }}</th>
                            <th class="text-end">{{ __('Return Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($byCustomer as $index => $row)
                        <tr>
                            <td class="fw-bold">{{ $index + 1 }}</td>
                            <td class="fw-semibold">
                                @if($row->customer_id)
                                <a href="{{ route('customers.show', $row->customer_id) }}">{{ $row->customer_name ?? __('N/A') }}</a>
                                @else
                                {{ __('N/A') }}
                                @endif
                            </td>
                            <td class="text-end">{{ $row->bill_count }}</td>
                            <td class="text-end fw-semibold text-danger">{{ format_currency($row->total_amount) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center py-3">{{ __('No returns recorded yet') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="bi bi-receipt"></i> {{ __('Return Details') }}</h5>
        <small class="text-muted d-block mt-1">{{ $details->count() === $totalBills ? __('All :count bills with returns.', ['count' => $details->count()]) : __('Showing :count of :total bills with returns.', ['count' => $details->count(), 'total' => $totalBills]) }}</small>
    </div>
    @php
        // Clicking the active column flips the direction; a new column starts ascending.
        $sortLink = function ($column) use ($sort, $direction, $period) {
            $next = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';

            return route('products.returns', array_filter([
                'period' => $period,
                'sort' => $column,
                'direction' => $next,
            ]));
        };
        $sortIcon = function ($column) use ($sort, $direction) {
            if ($sort !== $column) {
                return '<i class="bi bi-arrow-down-up opacity-25"></i>';
            }

            return $direction === 'asc'
                ? '<i class="bi bi-sort-up"></i>'
                : '<i class="bi bi-sort-down"></i>';
        };
    @endphp
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>
                        <a href="{{ $sortLink('bill_no') }}" class="text-decoration-none text-dark">
                            {{ __('Bill No:') }} {!! $sortIcon('bill_no') !!}
                        </a>
                    </th>
                    <th>
                        <a href="{{ $sortLink('report_date') }}" class="text-decoration-none text-dark">
                            {{ __('Date:') }} {!! $sortIcon('report_date') !!}
                        </a>
                    </th>
                    <th>
                        <a href="{{ $sortLink('customer_name') }}" class="text-decoration-none text-dark">
                            {{ __('Customer:') }} {!! $sortIcon('customer_name') !!}
                        </a>
                    </th>
                    <th>{{ __('Note') }}</th>
                    <th class="text-end">
                        <a href="{{ $sortLink('bill_amount') }}" class="text-decoration-none text-dark">
                            {{ __('Bill Amount') }} {!! $sortIcon('bill_amount') !!}
                        </a>
                    </th>
                    <th class="text-end">
                        <a href="{{ $sortLink('amount') }}" class="text-decoration-none text-dark">
                            {{ __('Return Amount') }} {!! $sortIcon('amount') !!}
                        </a>
                    </th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($details as $row)
                <tr>
                    <td class="fw-semibold">{{ $row->bill_no }}</td>
                    <td>{{ $row->report_date ? \Illuminate\Support\Carbon::parse($row->report_date)->format('M d, Y') : '—' }}</td>
                    <td>
                        @if($row->customer_id)
                        <a href="{{ route('customers.show', $row->customer_id) }}">{{ $row->customer_name ?? __('N/A') }}</a>
                        @else
                        {{ __('N/A') }}
                        @endif
                    </td>
                    <td>{{ $row->note ?? '—' }}</td>
                    <td class="text-end">{{ format_currency($row->bill_amount) }}</td>
                    <td class="text-end fw-semibold text-danger">{{ format_currency($row->amount) }}</td>
                    <td>
                        <a href="{{ route('bills.show', $row->bill_id) }}" class="btn btn-sm btn-outline-primary py-0 px-2">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-3">{{ __('No returns recorded yet') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection