@extends('layouts.admin')

@section('title', __('Bangladesh Customer Map'))
@section('header', __('Bangladesh Customer Map'))

@section('breadcrumb')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('crm.geo.overview') }}">{{ __('Customer Geo-Analytics') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Map') }}</li>
    </ol>
</nav>
@endsection

@section('content')
@include('crm.geo-analytics.partials.subnav')
@include('crm.geo-analytics.partials.filters')

<div class="row g-3">
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="mb-1 fw-bold"><i class="bi bi-map text-primary"></i> {{ __('Customer density map') }}</h6>
                    <div class="small text-muted">
                        <span><span class="badge bg-primary">&nbsp;</span> {{ __('Customer') }}</span>
                        <span class="ms-3"><span class="badge bg-danger">&nbsp;</span> {{ __('With Due') }}</span>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap align-items-center">
                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Map layer') }}">
                        <button type="button" class="btn btn-outline-primary active" data-map-level="division">{{ __('Division') }}</button>
                        <button type="button" class="btn btn-outline-primary" data-map-level="district">{{ __('District') }}</button>
                        <button type="button" class="btn btn-outline-primary" data-map-level="upazila">{{ __('Thana / Upazila') }}</button>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <label class="small text-muted mb-0" for="mapMetric">{{ __('Color by') }}</label>
                        <select id="mapMetric" class="form-select form-select-sm" style="width: auto;">
                            <option value="customers">{{ __('Customers') }}</option>
                            <option value="sales">{{ __('Sales') }}</option>
                            <option value="due">{{ __('Due') }}</option>
                        </select>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="toggleRangePanel" title="{{ __('Custom color ranges') }}">
                            <i class="bi bi-palette"></i> {{ __('Ranges') }}
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body p-2">
                <div id="rangePanel" class="border rounded bg-light-subtle p-3 mb-2 mx-2 mt-2 d-none">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div>
                            <div class="fw-semibold small">{{ __('Custom color ranges') }}</div>
                            <div class="text-muted small" id="rangePanelScope">{{ __('Applies to current level and metric') }}</div>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="resetRanges">{{ __('Reset') }}</button>
                            <button type="button" class="btn btn-sm btn-primary" id="saveRanges">{{ __('Save') }}</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th style="width: 90px;">{{ __('From') }}</th>
                                    <th style="width: 110px;">{{ __('To') }}</th>
                                    <th style="width: 110px;">{{ __('Color') }}</th>
                                    <th>{{ __('Preview') }}</th>
                                    <th style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody id="rangeRows"></tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="addRangeRow"><i class="bi bi-plus"></i> {{ __('Add range') }}</button>
                        <div class="text-muted small">{{ __('Example: 0-0, 1-100, 101-500, 501-1000, 1001+. Leave To empty for +.') }}</div>
                    </div>
                </div>
                <div class="d-flex justify-content-center">
                    <div class="w-100" style="max-width: 900px;">
                        <div id="mapNotice" class="alert alert-warning small d-none m-2">{{ __('Boundary data could not be loaded.') }}</div>
                        <div id="geoMap" style="width: 100%; aspect-ratio: 10 / 13; min-height: 78vh; border-radius: .375rem; background: #e9ecef;"></div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white small text-muted d-flex justify-content-between flex-wrap gap-2">
                <span>{{ format_number($mapped) }} / {{ format_number($total) }} {{ __('customers plotted. Areas without exact coordinates use their upazila, district or division centre.') }}</span>
                <span>{{ __('Boundary data: OCHA COD-AB') }}</span>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-2">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold" id="sidePanelTitle">{{ __('Division Volume') }}</h6>
                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Side panel mode') }}">
                        <button type="button" class="btn btn-outline-primary active" data-side-mode="areas">{{ __('Areas') }}</button>
                        <button type="button" class="btn btn-outline-primary" data-side-mode="customers">{{ __('Top Customers') }}</button>
                    </div>
                </div>
                <div class="small text-muted mt-1" id="sidePanelHint">{{ __('Click an area on map for details') }}</div>
            </div>
            <div id="sideAreasWrap">
                <div class="p-2 border-bottom bg-light-subtle">
                    <input type="search" id="areaListSearch" class="form-control form-control-sm" placeholder="{{ __('Search area...') }}">
                </div>
                <div class="list-group list-group-flush geo-side-list" id="divisionList">
                    @foreach (collect($divisionRows)->sortByDesc('customers') as $row)
                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small" data-area-search="{{ strtolower($row['name']) }}" data-geo-focus="{{ $row['latitude'] ?? '' }}" data-geo-lng="{{ $row['longitude'] ?? '' }}" data-geo-id="{{ $row['id'] }}" data-geo-level="division" data-geo-name="{{ $row['name'] }}">
                        <span>{{ $row['name'] }}</span>
                        <span class="badge bg-primary rounded-pill">{{ format_number($row['customers']) }}</span>
                    </button>
                    @endforeach
                </div>
                <div class="list-group list-group-flush geo-side-list d-none" id="districtList">
                    @foreach (collect($districtRows)->sortByDesc('customers') as $row)
                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small" data-area-search="{{ strtolower($row['name'].' '.($row['parent'] ?? '')) }}" data-geo-focus="{{ $row['latitude'] ?? '' }}" data-geo-lng="{{ $row['longitude'] ?? '' }}" data-geo-id="{{ $row['id'] }}" data-geo-level="district" data-geo-name="{{ $row['name'] }}">
                        <span>{{ $row['name'] }}@if($row['parent'])<br><small class="text-muted">{{ $row['parent'] }}</small>@endif</span>
                        <span class="badge bg-primary rounded-pill">{{ format_number($row['customers']) }}</span>
                    </button>
                    @endforeach
                </div>
                <div class="list-group list-group-flush geo-side-list d-none" id="upazilaList">
                    @foreach (collect($upazilaRows)->sortByDesc('customers') as $row)
                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small" data-area-search="{{ strtolower($row['name'].' '.($row['parent_district'] ?? '').' '.($row['parent'] ?? '')) }}" data-geo-focus="{{ $row['latitude'] ?? '' }}" data-geo-lng="{{ $row['longitude'] ?? '' }}" data-geo-id="{{ $row['id'] }}" data-geo-level="upazila" data-geo-name="{{ $row['name'] }}">
                        <span>{{ $row['name'] }}<br><small class="text-muted">{{ $row['parent_district'] }}{{ $row['parent'] ? ', '.$row['parent'] : '' }}</small></span>
                        <span class="badge bg-primary rounded-pill">{{ format_number($row['customers']) }}</span>
                    </button>
                    @endforeach
                </div>
            </div>
            <div id="sideCustomersWrap" class="d-none">
                <div class="p-2 border-bottom bg-light-subtle">
                    <div class="d-flex gap-1">
                        <select id="topCustomerMetric" class="form-select form-select-sm">
                            <option value="sales">{{ __('By Sales') }}</option>
                            <option value="due">{{ __('By Due') }}</option>
                        </select>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAreaFilter" title="{{ __('Clear area filter') }}">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </div>
                </div>
                <div class="list-group list-group-flush" id="topCustomersList"></div>
                <div class="p-2 border-top small text-muted" id="topCustomersFooter"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
    #geoMap { z-index: 0; min-height: 78vh; }
    @media (max-width: 767.98px) { #geoMap { min-height: 65vh; } }
    .leaflet-popup-content { font-size: 13px; }
    .geo-legend { background: rgba(255,255,255,.95); padding: 10px 12px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,.15); font-size: 12px; line-height: 20px; backdrop-filter: blur(4px); }
    .geo-legend i { width: 14px; height: 14px; float: left; margin-right: 8px; opacity: .9; border: 1px solid rgba(0,0,0,.08); border-radius: 3px; }
    .leaflet-interactive { transition: fill-opacity .15s ease, stroke-width .15s ease; }
    .geo-side-list { max-height: 72vh; overflow-y: auto; }
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var markers = @json($markers);
    var stats = {
        division: @json($divisionStats),
        district: @json($districtStats),
        upazila: @json($upazilaStats)
    };
    var boundaries = {
        division: @json(asset('geo/bangladesh-divisions.geojson').'?v='.filemtime(public_path('geo/bangladesh-divisions.geojson'))),
        district: @json(asset('geo/bangladesh-districts.geojson').'?v='.filemtime(public_path('geo/bangladesh-districts.geojson'))),
        upazila: @json(asset('geo/bangladesh-upazilas.geojson').'?v='.filemtime(public_path('geo/bangladesh-upazilas.geojson')))
    };
    var levelLabels = {
        division: '{{ __('Division') }}',
        district: '{{ __('District') }}',
        upazila: '{{ __('Thana / Upazila') }}'
    };
    var metricLabels = {
        customers: '{{ __('Customers') }}',
        sales: '{{ __('Sales') }}',
        due: '{{ __('Due') }}'
    };
    var locationUrl = '{{ route('crm.geo.locations') }}';
    var colors = ['#e9ecef', '#5e3c99', '#2c7fb8', '#7fcdbb', '#ffffbf', '#fc8d59', '#d7191c'];
    var scaleCache = {};
    var customRanges = {};
    var rangeStorageKey = 'geo-map-custom-ranges-v1';

    var bdBounds = L.latLngBounds([20.34, 88.01], [26.64, 92.67]);
    var map = L.map('geoMap', {
        maxBounds: bdBounds.pad(0.08),
        maxBoundsViscosity: 1.0,
        minZoom: 6,
        worldCopyJump: false
    }).setView([23.7, 90.4], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    map.createPane('maskPane');
    map.getPane('maskPane').style.zIndex = 350;
    map.getPane('maskPane').style.pointerEvents = 'none';

    var customerLayer = L.layerGroup().addTo(map);
    var areaLayers = {};
    var fitted = { division: false, district: false, upazila: false };
    var currentLevel = 'division';
    var currentMetric = 'customers';
    var sideMode = 'areas';
    var selectedArea = null;
    var bdMask = null;

    markers.forEach(function (m) {
        var marker = L.circleMarker([m.lat, m.lng], {
            radius: 6,
            color: '#fff',
            weight: 1.5,
            fillColor: m.due > 0 ? '#dc3545' : '#0d6efd',
            fillOpacity: .9
        });
        var area = [m.upazila, m.district, m.division].filter(Boolean).join(', ');
        marker.bindPopup(
            '<strong>' + m.name + '</strong><br>' +
            (m.mobile ? m.mobile + '<br>' : '') +
            '<span class="text-muted">' + area + '</span><br>' +
            '{{ __('Sales') }}: ' + fmt(m.sales) + ' &nbsp; {{ __('Due') }}: ' + fmt(m.due) + '<br>' +
            '<a href="' + m.url + '">{{ __('View customer') }}</a>'
        );
        marker.addTo(customerLayer);
    });

    L.control.layers(null, { '{{ __('Customers') }}': customerLayer }, { position: 'topright', collapsed: false }).addTo(map);

    if (markers.length) {
        map.fitBounds(L.latLngBounds(markers.map(function (m) { return [m.lat, m.lng]; })).pad(0.2));
    }

    function fmt(value) {
        return (Number(value) || 0).toLocaleString();
    }

    function rangeKey(level, metric) {
        return level + ':' + metric;
    }

    function loadCustomRanges() {
        try {
            customRanges = JSON.parse(localStorage.getItem(rangeStorageKey) || '{}') || {};
        } catch (e) {
            customRanges = {};
        }
    }

    function saveCustomRanges() {
        localStorage.setItem(rangeStorageKey, JSON.stringify(customRanges));
    }

    function getCustomRanges(level, metric) {
        return customRanges[rangeKey(level, metric)] || null;
    }

    function defaultRanges(level, metric) {
        var values = Object.keys(stats[level]).map(function (code) {
            return Number(stats[level][code][metric]) || 0;
        });
        var max = values.length ? Math.max.apply(null, values) : 0;
        if (metric === 'customers') {
            return [
                { min: 0, max: 0, color: '#e9ecef' },
                { min: 1, max: 10, color: '#5e3c99' },
                { min: 11, max: 50, color: '#2c7fb8' },
                { min: 51, max: 100, color: '#7fcdbb' },
                { min: 101, max: 500, color: '#fc8d59' },
                { min: 501, max: null, color: '#d7191c' }
            ];
        }
        var step = Math.max(1000, Math.ceil(max / 5 / 1000) * 1000);
        return [
            { min: 0, max: 0, color: '#e9ecef' },
            { min: 1, max: step, color: '#5e3c99' },
            { min: step + 1, max: step * 2, color: '#2c7fb8' },
            { min: step * 2 + 1, max: step * 3, color: '#7fcdbb' },
            { min: step * 3 + 1, max: step * 4, color: '#fc8d59' },
            { min: step * 4 + 1, max: null, color: '#d7191c' }
        ];
    }

    function activeRanges(level, metric) {
        return getCustomRanges(level, metric) || defaultRanges(level, metric);
    }

    function normalizeRanges(ranges) {
        return ranges.map(function (r) {
            var min = r.min === '' || r.min === null || typeof r.min === 'undefined' ? 0 : Number(r.min);
            var max = r.max === '' || r.max === null || typeof r.max === 'undefined' ? null : Number(r.max);
            if (isNaN(min)) min = 0;
            if (max !== null && isNaN(max)) max = null;
            return { min: min, max: max, color: r.color || '#cccccc' };
        }).filter(function (r) { return r.min >= 0; });
    }

    function rangeLabel(r) {
        if (r.max === null || r.max === '') return fmt(r.min) + '+';
        if (Number(r.min) === Number(r.max)) return fmt(r.min);
        return fmt(r.min) + ' – ' + fmt(r.max);
    }

    function renderRangeEditor() {
        var rows = activeRanges(currentLevel, currentMetric);
        var tbody = document.getElementById('rangeRows');
        tbody.innerHTML = rows.map(function (r, idx) {
            return '<tr data-range-row>' +
                '<td><input type="number" min="0" class="form-control form-control-sm range-min" value="' + r.min + '"></td>' +
                '<td><input type="number" min="0" class="form-control form-control-sm range-max" value="' + (r.max === null ? '' : r.max) + '" placeholder="+"></td>' +
                '<td><input type="color" class="form-control form-control-color form-control-sm range-color" value="' + (r.color || '#cccccc') + '"></td>' +
                '<td><span class="badge border" style="background:' + (r.color || '#cccccc') + ';color:#111;">' + rangeLabel(r) + '</span></td>' +
                '<td><button type="button" class="btn btn-sm btn-link text-danger p-0 range-remove" data-index="' + idx + '" title="{{ __('Remove') }}"><i class="bi bi-x-lg"></i></button></td>' +
            '</tr>';
        }).join('');
        document.getElementById('rangePanelScope').textContent = levelLabels[currentLevel] + ' · ' + metricLabels[currentMetric];
    }

    function readRangeEditor() {
        var rows = [];
        document.querySelectorAll('#rangeRows [data-range-row]').forEach(function (tr) {
            rows.push({
                min: tr.querySelector('.range-min').value,
                max: tr.querySelector('.range-max').value,
                color: tr.querySelector('.range-color').value
            });
        });
        return normalizeRanges(rows);
    }

    function scaleFor(level) {
        var key = rangeKey(level, currentMetric);
        if (scaleCache[key]) return scaleCache[key];

        var custom = getCustomRanges(level, currentMetric);
        if (custom && custom.length) {
            var normalized = normalizeRanges(custom);
            var resultCustom = { mode: 'custom', ranges: normalized, labels: normalized.map(rangeLabel), colors: normalized.map(function (r) { return r.color; }) };
            scaleCache[key] = resultCustom;
            return resultCustom;
        }

        var values = Object.keys(stats[level]).map(function (code) {
            return Number(stats[level][code][currentMetric]) || 0;
        }).filter(function (value) { return value > 0; }).sort(function (a, b) { return a - b; });
        var unique = values.filter(function (value, index) { return index === 0 || value !== values[index - 1]; });

        var result;
        if (!unique.length) {
            result = { mode: 'auto', breaks: [0, 0, 0, 0, 0], labels: [], colors: colors.slice(1) };
        } else if (unique.length <= 6) {
            var breaks = [];
            var labels = [];
            for (var i = 0; i < 5; i++) breaks.push(unique[Math.min(i, unique.length - 1)]);
            for (var j = 0; j < 6; j++) labels.push(j < unique.length ? fmt(unique[j]) : '');
            result = { mode: 'auto', breaks: breaks, labels: labels, colors: colors.slice(1) };
        } else {
            var quantileBreaks = [0.15, 0.3, 0.5, 0.7, 0.85].map(function (p) {
                return values[Math.min(values.length - 1, Math.floor((values.length - 1) * p))];
            });
            var strictBreaks = [];
            quantileBreaks.forEach(function (value, index) {
                strictBreaks.push(Math.max(value, index ? strictBreaks[index - 1] + 1 : 1));
            });
            var rangeLabelsArr = ['1 – ' + fmt(strictBreaks[0])];
            for (var k = 1; k < 5; k++) rangeLabelsArr.push((strictBreaks[k - 1] + 1) + ' – ' + fmt(strictBreaks[k]));
            rangeLabelsArr.push('> ' + fmt(strictBreaks[4]));
            result = { mode: 'auto', breaks: strictBreaks, labels: rangeLabelsArr, colors: colors.slice(1) };
        }

        scaleCache[key] = result;
        return result;
    }

    function colorFor(value, level) {
        var s = scaleFor(level);
        if (s.mode === 'custom') {
            var v = Number(value) || 0;
            for (var i = s.ranges.length - 1; i >= 0; i--) {
                var r = s.ranges[i];
                var minOk = v >= Number(r.min || 0);
                var maxOk = r.max === null || r.max === '' ? true : v <= Number(r.max);
                if (minOk && maxOk) return r.color || '#cccccc';
            }
            return (s.ranges[0] && s.ranges[0].color) || '#e9ecef';
        }
        if (!value) return colors[0];
        var b = s.breaks;
        if (value <= b[0]) return colors[1];
        if (value <= b[1]) return colors[2];
        if (value <= b[2]) return colors[3];
        if (value <= b[3]) return colors[4];
        if (value <= b[4]) return colors[5];
        return colors[6];
    }

    var borderStyles = {
        division: { color: '#ff4d6d', weight: 2.2, dashArray: null },
        district: { color: '#00b4d8', weight: 1.4, dashArray: '5 3' },
        upazila: { color: '#7b2cbf', weight: 1, dashArray: '3 4' }
    };

    function styleFor(level, feature) {
        var row = stats[level][feature.properties.code] || {};
        var value = Number(row[currentMetric]) || 0;
        var border = borderStyles[level];

        return {
            fillColor: colorFor(value, level),
            weight: border.weight,
            color: border.color,
            opacity: 0.95,
            dashArray: border.dashArray,
            fillOpacity: value ? 0.78 : 0.28
        };
    }

    function tooltipFor(level, feature) {
        var row = stats[level][feature.properties.code] || {};
        var name = row.name || feature.properties.name;
        var value = fmt(row[currentMetric]);

        return '<strong>' + name + '</strong><br>' +
            levelLabels[level] + '<br>' +
            metricLabels[currentMetric] + ': <strong>' + value + '</strong><br>' +
            '{{ __('Customers') }}: ' + fmt(row.customers) + ' &nbsp; {{ __('Sales') }}: ' + fmt(row.sales) + ' &nbsp; {{ __('Due') }}: ' + fmt(row.due);
    }

    function popupFor(level, feature) {
        var row = stats[level][feature.properties.code] || {};
        var name = row.name || feature.properties.name;
        var link = row.id ? locationUrl + '?' + level + '=' + row.id : locationUrl;

        return '<strong>' + name + '</strong><br>' +
            levelLabels[level] + '<br>' +
            '{{ __('Customers') }}: ' + fmt(row.customers) + '<br>' +
            '{{ __('Sales') }}: ' + fmt(row.sales) + '<br>' +
            '{{ __('Due') }}: ' + fmt(row.due) + '<br>' +
            '<a href="' + link + '">{{ __('View customers') }}</a>' +
            '<br><a href="#" data-show-top-customers="1" data-area-level="' + level + '" data-area-id="' + (row.id || '') + '" data-area-name="' + (name || '').replace(/"/g, '&quot;') + '">{{ __('Top customers here') }}</a>';
    }

    function ringToLatLngs(ring) {
        return ring.map(function (point) { return [point[1], point[0]]; });
    }

    function geojsonToRings(geojson) {
        var rings = [];
        (geojson.features || []).forEach(function (feature) {
            var geometry = feature.geometry || {};
            if (geometry.type === 'Polygon') {
                (geometry.coordinates || []).forEach(function (ring) { rings.push(ringToLatLngs(ring)); });
            } else if (geometry.type === 'MultiPolygon') {
                (geometry.coordinates || []).forEach(function (polygon) {
                    (polygon || []).forEach(function (ring) { rings.push(ringToLatLngs(ring)); });
                });
            }
        });
        return rings;
    }

    function applyBangladeshMask(geojson) {
        if (bdMask) return;
        var rings = geojsonToRings(geojson);
        if (!rings.length) return;
        var outer = [[-90, -180], [-90, 180], [90, 180], [90, -180]];
        bdMask = L.polygon([outer].concat(rings), {
            pane: 'maskPane',
            stroke: false,
            fillColor: '#eef2f7',
            fillOpacity: 1,
            interactive: false
        }).addTo(map);
    }

    function loadLayer(level) {
        if (areaLayers[level]) return Promise.resolve(areaLayers[level]);

        return fetch(boundaries[level])
            .then(function (response) {
                if (!response.ok) throw new Error('boundary load failed');
                return response.json();
            })
            .then(function (geojson) {
                if (level === 'division') {
                    applyBangladeshMask(geojson);
                }

                var layer = L.geoJSON(geojson, {
                    style: function (feature) { return styleFor(level, feature); },
                    onEachFeature: function (feature, polygon) {
                        polygon.bindTooltip(tooltipFor(level, feature), { sticky: true });
                        polygon.bindPopup(popupFor(level, feature));
                        polygon.on('mouseover', function () {
                            polygon.setStyle({ weight: Math.max(3, (borderStyles[level].weight || 1) + 1.5), fillOpacity: 0.9 });
                            if (!L.Browser.ie && !L.Browser.opera && !L.Browser.edge) polygon.bringToFront();
                        });
                        polygon.on('mouseout', function () {
                            layer.resetStyle(polygon);
                        });
                        polygon.on('click', function () {
                            var row = stats[level][feature.properties.code] || {};
                            var name = row.name || feature.properties.name;
                            setSelectedArea(level, row.id, name);
                            map.fitBounds(polygon.getBounds(), { padding: [30, 30], maxZoom: 10 });
                        });
                    }
                });
                layer.level = level;
                areaLayers[level] = layer;
                return layer;
            });
    }

    function refreshStyles() {
        Object.keys(areaLayers).forEach(function (level) {
            areaLayers[level].setStyle(function (feature) { return styleFor(level, feature); });
            areaLayers[level].eachLayer(function (polygon) {
                var feature = polygon.feature;
                polygon.setTooltipContent(tooltipFor(level, feature));
                polygon.setPopupContent(popupFor(level, feature));
            });
        });
        updateLegend();
    }

    function setSelectedArea(level, id, name) {
        selectedArea = (id ? { level: level, id: String(id), name: name || '' } : null);
        renderSidePanel();
        if (selectedArea && sideMode === 'customers') {
            // keep view; list already rendered
        }
    }

    function areaCustomers(level, id) {
        var key = level + '_id';
        return markers.filter(function (m) {
            return String(m[key] || '') === String(id);
        });
    }

    function renderTopCustomers() {
        var list = document.getElementById('topCustomersList');
        var footer = document.getElementById('topCustomersFooter');
        var metric = document.getElementById('topCustomerMetric').value;
        var source = markers.slice();
        var title = '{{ __('Top Customers') }}';

        if (selectedArea && selectedArea.id) {
            source = areaCustomers(selectedArea.level, selectedArea.id);
            title = '{{ __('Top customers') }} · ' + selectedArea.name;
        } else {
            title = '{{ __('Top customers') }} · ' + levelLabels[currentLevel];
        }

        source.sort(function (a, b) { return (Number(b[metric]) || 0) - (Number(a[metric]) || 0); });
        var top = source.slice(0, 10);

        if (!top.length) {
            list.innerHTML = '<div class="p-3 small text-muted">{{ __('No customers found for this selection.') }}</div>';
        } else {
            list.innerHTML = top.map(function (m, idx) {
                var area = [m.upazila, m.district, m.division].filter(Boolean).join(', ');
                var val = metric === 'due' ? fmt(m.due) : fmt(m.sales);
                var badgeClass = metric === 'due' ? 'bg-danger' : 'bg-success';
                return '<a class="list-group-item list-group-item-action small" href="' + m.url + '">' +
                    '<div class="d-flex justify-content-between align-items-start gap-2">' +
                        '<div><span class="text-muted me-1">' + (idx + 1) + '.</span><span class="fw-semibold">' + escapeHtml(m.name) + '</span>' +
                        (m.mobile ? '<div class="text-muted">' + escapeHtml(m.mobile) + '</div>' : '') +
                        '<div class="text-muted">' + escapeHtml(area) + '</div></div>' +
                        '<span class="badge ' + badgeClass + ' rounded-pill">' + val + '</span>' +
                    '</div></a>';
            }).join('');
        }
        footer.textContent = title + ' (' + top.length + '/' + source.length + ')';
        document.getElementById('sidePanelHint').textContent = selectedArea
            ? (levelLabels[selectedArea.level] + ': ' + selectedArea.name)
            : '{{ __('Showing current level. Click a map area to filter.') }}';
    }

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function activeAreaList() {
        return document.getElementById(currentLevel + 'List');
    }

    function filterAreaList() {
        var q = (document.getElementById('areaListSearch').value || '').toLowerCase().trim();
        var list = activeAreaList();
        if (!list) return;
        list.querySelectorAll('[data-area-search]').forEach(function (el) {
            var hay = (el.getAttribute('data-area-search') || '').toLowerCase();
            el.classList.toggle('d-none', q !== '' && hay.indexOf(q) === -1);
        });
    }

    function renderSidePanel() {
        var areasWrap = document.getElementById('sideAreasWrap');
        var custWrap = document.getElementById('sideCustomersWrap');
        var title = document.getElementById('sidePanelTitle');
        document.querySelectorAll('[data-side-mode]').forEach(function (b) {
            b.classList.toggle('active', b.dataset.sideMode === sideMode);
        });

        if (sideMode === 'customers') {
            areasWrap.classList.add('d-none');
            custWrap.classList.remove('d-none');
            title.textContent = '{{ __('Top Customers') }}';
            renderTopCustomers();
            return;
        }

        custWrap.classList.add('d-none');
        areasWrap.classList.remove('d-none');
        title.textContent = levelLabels[currentLevel] + ' {{ __('Volume') }}';
        document.getElementById('sidePanelHint').textContent = selectedArea
            ? (levelLabels[selectedArea.level] + ': ' + selectedArea.name)
            : '{{ __('Click an area on map for details') }}';

        document.getElementById('divisionList').classList.toggle('d-none', currentLevel !== 'division');
        document.getElementById('districtList').classList.toggle('d-none', currentLevel !== 'district');
        document.getElementById('upazilaList').classList.toggle('d-none', currentLevel !== 'upazila');
        filterAreaList();
    }

    function showLevel(level) {
        currentLevel = level;

        document.querySelectorAll('[data-map-level]').forEach(function (button) {
            button.classList.toggle('active', button.dataset.mapLevel === level);
        });

        if (selectedArea && selectedArea.level !== level) {
            selectedArea = null;
        }

        Object.keys(areaLayers).forEach(function (key) {
            if (key !== level && map.hasLayer(areaLayers[key])) map.removeLayer(areaLayers[key]);
        });

        renderSidePanel();
        if (!document.getElementById('rangePanel').classList.contains('d-none')) {
            renderRangeEditor();
        }

        loadLayer(level).then(function (layer) {
            if (!map.hasLayer(layer)) layer.addTo(map);
            if (!fitted[level]) {
                var bounds = layer.getBounds();
                map.setMaxBounds(bounds.pad(0.08));
                var minZoom = map.getBoundsZoom(bounds, false);
                map.setMinZoom(minZoom);
                map.fitBounds(bounds, { padding: [0, 0] });
                if (map.getZoom() < minZoom) map.setZoom(minZoom);
                fitted[level] = true;
            }
            updateLegend();
        }).catch(function (error) {
            console.error('Geo boundary load failed:', error);
            var notice = document.getElementById('mapNotice');
            notice.textContent = '{{ __('Boundary data could not be loaded.') }}' + (error && error.message ? ' ' + error.message : '');
            notice.classList.remove('d-none');
        });
    }

    function updateLegend() {
        var s = scaleFor(currentLevel);
        var html = '<div class="geo-legend"><strong>' + levelLabels[currentLevel] + ' · ' + metricLabels[currentMetric] + '</strong><br>';
        if (s.mode === 'custom') {
            s.ranges.forEach(function (r) {
                html += '<i style="background:' + r.color + '"></i> ' + rangeLabel(r) + '<br>';
            });
        } else {
            var labels = ['0'].concat(s.labels).filter(function (label) { return label !== ''; });
            labels.forEach(function (label, index) {
                html += '<i style="background:' + (colors[index] || '#ccc') + '"></i> ' + label + '<br>';
            });
        }
        html += '</div>';

        var existing = document.getElementById('geoLegend');
        if (existing) existing.remove();
        var control = L.control({ position: 'bottomright' });
        control.onAdd = function () {
            var div = L.DomUtil.create('div', 'leaflet-control');
            div.id = 'geoLegend';
            div.innerHTML = html;
            return div;
        };
        control.addTo(map);
    }

    document.querySelectorAll('[data-map-level]').forEach(function (button) {
        button.addEventListener('click', function () { showLevel(button.dataset.mapLevel); });
    });

    document.getElementById('mapMetric').addEventListener('change', function (event) {
        currentMetric = event.target.value;
        scaleCache = {};
        refreshStyles();
        if (!document.getElementById('rangePanel').classList.contains('d-none')) renderRangeEditor();
        if (sideMode === 'customers') renderTopCustomers();
    });

    document.querySelectorAll('[data-side-mode]').forEach(function (button) {
        button.addEventListener('click', function () {
            sideMode = button.dataset.sideMode;
            renderSidePanel();
        });
    });

    document.getElementById('topCustomerMetric').addEventListener('change', renderTopCustomers);
    document.getElementById('clearAreaFilter').addEventListener('click', function () {
        selectedArea = null;
        renderSidePanel();
    });

    document.querySelectorAll('[data-geo-focus]').forEach(function (button) {
        button.addEventListener('click', function () {
            var lat = parseFloat(button.dataset.geoFocus);
            var lng = parseFloat(button.dataset.geoLng);
            if (!isNaN(lat) && !isNaN(lng)) map.flyTo([lat, lng], 9, { duration: 1 });
            setSelectedArea(button.dataset.geoLevel, button.dataset.geoId, button.dataset.geoName);
        });
    });

    document.getElementById('areaListSearch').addEventListener('input', filterAreaList);

    map.on('popupopen', function (e) {
        var node = e.popup && e.popup.getElement ? e.popup.getElement() : null;
        if (!node) return;
        var link = node.querySelector('[data-show-top-customers]');
        if (!link) return;
        link.addEventListener('click', function (ev) {
            ev.preventDefault();
            sideMode = 'customers';
            setSelectedArea(link.dataset.areaLevel, link.dataset.areaId, link.dataset.areaName);
            map.closePopup();
        }, { once: true });
    });

    document.getElementById('toggleRangePanel').addEventListener('click', function () {
        var panel = document.getElementById('rangePanel');
        panel.classList.toggle('d-none');
        if (!panel.classList.contains('d-none')) renderRangeEditor();
    });
    document.getElementById('addRangeRow').addEventListener('click', function () {
        var tbody = document.getElementById('rangeRows');
        var tr = document.createElement('tr');
        tr.setAttribute('data-range-row', '');
        tr.innerHTML = '<td><input type="number" min="0" class="form-control form-control-sm range-min" value="0"></td>' +
            '<td><input type="number" min="0" class="form-control form-control-sm range-max" value="" placeholder="+"></td>' +
            '<td><input type="color" class="form-control form-control-color form-control-sm range-color" value="#999999"></td>' +
            '<td><span class="badge border text-dark">{{ __('New') }}</span></td>' +
            '<td><button type="button" class="btn btn-sm btn-link text-danger p-0 range-remove"><i class="bi bi-x-lg"></i></button></td>';
        tbody.appendChild(tr);
    });
    document.getElementById('rangeRows').addEventListener('click', function (e) {
        var btn = e.target.closest('.range-remove');
        if (!btn) return;
        var row = btn.closest('[data-range-row]');
        if (row) row.remove();
    });
    document.getElementById('saveRanges').addEventListener('click', function () {
        var ranges = readRangeEditor();
        if (!ranges.length) return;
        customRanges[rangeKey(currentLevel, currentMetric)] = ranges;
        saveCustomRanges();
        scaleCache = {};
        refreshStyles();
        renderRangeEditor();
    });
    document.getElementById('resetRanges').addEventListener('click', function () {
        delete customRanges[rangeKey(currentLevel, currentMetric)];
        saveCustomRanges();
        scaleCache = {};
        refreshStyles();
        renderRangeEditor();
    });

    loadCustomRanges();
    showLevel('division');
});
</script>
@endpush
