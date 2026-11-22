@php
    $geoNav = [
        ['crm.geo.overview', __('Overview'), 'bi-speedometer2'],
        ['crm.geo.map', __('Bangladesh Map'), 'bi-map'],
        ['crm.geo.divisions', __('Divisions'), 'bi-grid-1x2'],
        ['crm.geo.districts', __('Districts'), 'bi-geo-alt'],
        ['crm.geo.upazilas', __('Upazilas'), 'bi-pin-map'],
        ['crm.geo.locations', __('Customer Locations'), 'bi-list-ul'],
        ['crm.geo.opportunity', __('Market Opportunity'), 'bi-graph-up-arrow'],
        ['crm.geo.territory', __('Sales Territory'), 'bi-diagram-3'],
        ['crm.geo.marketing', __('Marketing Analysis'), 'bi-megaphone'],
        ['crm.geo.quality', __('Data Quality'), 'bi-shield-check'],
        ['crm.geo.reports', __('Reports & Export'), 'bi-file-earmark-arrow-down'],
    ];
@endphp
<ul class="nav nav-pills flex-nowrap overflow-auto gap-1 pb-2 mb-3 border-bottom">
    @foreach ($geoNav as [$route, $label, $icon])
    <li class="nav-item">
        <a href="{{ route($route) }}" class="nav-link text-nowrap small px-2 py-1 {{ request()->routeIs($route) ? 'active' : '' }}">
            <i class="bi {{ $icon }}"></i> {{ $label }}
        </a>
    </li>
    @endforeach
</ul>
