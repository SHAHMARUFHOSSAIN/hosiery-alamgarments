<div class="table-responsive">
    <table class="table table-hover table-sm mb-0 align-middle">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>{{ __('Area') }}</th>
                @if ($level !== 'division')<th>{{ __('Parent') }}</th>@endif
                @if ($level === 'division')<th class="text-end">{{ __('Districts') }}</th>@endif
                @if ($level === 'district')<th class="text-end">{{ __('Upazilas') }}</th>@endif
                <th class="text-end">{{ __('Customers') }}</th>
                <th class="text-end">{{ __('Share') }}</th>
                <th class="text-end">{{ __('Sales') }}</th>
                <th class="text-end">{{ __('Due') }}</th>
                <th class="text-end">{{ __('Mapped') }}</th>
                <th class="text-end">{{ __('New') }}</th>
                <th class="text-end">{{ __('Repeat') }}</th>
                <th class="text-end">{{ __('At Risk') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
            <tr>
                <td class="text-muted">{{ $index + 1 }}</td>
                <td class="fw-semibold">
                    {{ $row['name'] }}
                    @if (app()->getLocale() === 'bn')<div class="small fw-normal text-muted">{{ $row['name_bn'] }}</div>@endif
                </td>
                @if ($level !== 'division')
                <td class="small text-muted">
                    {{ $level === 'upazila' ? ($row['parent_district'] ?? '—') : ($row['parent'] ?? '—') }}
                    @if ($level === 'upazila')<div>{{ $row['parent'] }}</div>@endif
                </td>
                @endif
                @if ($level === 'division')<td class="text-end">{{ format_number($row['children']) }}</td>@endif
                @if ($level === 'district')<td class="text-end">{{ format_number($row['children']) }}</td>@endif
                <td class="text-end fw-bold">{{ format_number($row['customers']) }}</td>
                <td class="text-end">{{ format_number($row['share'], 1) }}%</td>
                <td class="text-end">{{ format_currency($row['sales']) }}</td>
                <td class="text-end text-danger">{{ format_currency($row['due']) }}</td>
                <td class="text-end">{{ format_number($row['with_coords']) }}</td>
                <td class="text-end text-success">{{ format_number($row['new']) }}</td>
                <td class="text-end text-info">{{ format_number($row['repeat']) }}</td>
                <td class="text-end text-warning">{{ format_number($row['at_risk']) }}</td>
                <td class="text-end">
                    <a href="{{ route('crm.geo.locations', [$level => $row['id']]) }}" class="btn btn-sm btn-outline-primary py-0 px-1" title="{{ __('View customers') }}"><i class="bi bi-arrow-right"></i></a>
                </td>
            </tr>
            @empty
            <tr><td colspan="14" class="text-center text-muted py-4">{{ __('No data') }}</td></tr>
            @endforelse
        </tbody>
        @if ($rows)
        <tfoot class="table-light fw-bold">
            <tr>
                <td colspan="{{ $level === 'district' ? 4 : 3 }}">{{ __('Total') }}</td>
                <td class="text-end">{{ format_number(array_sum(array_column($rows, 'customers'))) }}</td>
                <td></td>
                <td class="text-end">{{ format_currency(array_sum(array_column($rows, 'sales'))) }}</td>
                <td class="text-end">{{ format_currency(array_sum(array_column($rows, 'due'))) }}</td>
                <td class="text-end">{{ format_number(array_sum(array_column($rows, 'with_coords'))) }}</td>
                <td class="text-end">{{ format_number(array_sum(array_column($rows, 'new'))) }}</td>
                <td class="text-end">{{ format_number(array_sum(array_column($rows, 'repeat'))) }}</td>
                <td class="text-end">{{ format_number(array_sum(array_column($rows, 'at_risk'))) }}</td>
                <td></td>
            </tr>
        </tfoot>
        @endif
    </table>
</div>
