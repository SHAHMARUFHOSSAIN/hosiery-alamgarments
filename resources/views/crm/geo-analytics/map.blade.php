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
                    </div>
                </div>
            </div>
            <div class="card-body p-2 d-flex justify-content-center">
                <div class="w-100" style="max-width: 900px;">
                    <div id="mapNotice" class="alert alert-warning small d-none m-2">{{ __('Boundary data could not be loaded.') }}</div>
                    <div id="geoMap" style="width: 100%; aspect-ratio: 10 / 13; min-height: 78vh; border-radius: .375rem; background: #e9ecef;"></div>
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
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Division Volume') }}</h6></div>
            <div class="list-group list-group-flush" id="divisionList">
                @foreach ($divisionRows as $row)
                <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small" data-geo-focus="{{ $row['latitude'] ?? '' }}" data-geo-lng="{{ $row['longitude'] ?? '' }}" data-geo-name="{{ $row['name'] }}">
                    <span>{{ $row['name'] }}</span>
                    <span class="badge bg-primary rounded-pill">{{ format_number($row['customers']) }}</span>
                </button>
                @endforeach
            </div>
        </div>
        <div class="card border-0 shadow-sm d-none" id="districtCard">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Top Districts') }}</h6></div>
            <div class="list-group list-group-flush" id="districtList">
                @foreach (collect($districtRows)->sortByDesc('customers')->take(10) as $row)
                <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small" data-geo-focus="{{ $row['latitude'] ?? '' }}" data-geo-lng="{{ $row['longitude'] ?? '' }}" data-geo-name="{{ $row['name'] }}">
                    <span>{{ $row['name'] }}</span>
                    <span class="badge bg-primary rounded-pill">{{ format_number($row['customers']) }}</span>
                </button>
                @endforeach
            </div>
        </div>
        <div class="card border-0 shadow-sm d-none" id="upazilaCard">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold">{{ __('Top Upazilas') }}</h6></div>
            <div class="list-group list-group-flush" id="upazilaList">
                @foreach (collect($upazilaRows)->sortByDesc('customers')->take(10) as $row)
                <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small" data-geo-focus="{{ $row['latitude'] ?? '' }}" data-geo-lng="{{ $row['longitude'] ?? '' }}" data-geo-name="{{ $row['name'] }}">
                    <span>{{ $row['name'] }}<br><small class="text-muted">{{ $row['parent_district'] }}</small></span>
                    <span class="badge bg-primary rounded-pill">{{ format_number($row['customers']) }}</span>
                </button>
                @endforeach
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
            '{{ __('Sales') }}: ' + m.sales.toLocaleString() + ' &nbsp; {{ __('Due') }}: ' + m.due.toLocaleString() + '<br>' +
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

    function scaleFor(level) {
        var key = level + ':' + currentMetric;
        if (scaleCache[key]) return scaleCache[key];

        var values = Object.keys(stats[level]).map(function (code) {
            return Number(stats[level][code][currentMetric]) || 0;
        }).filter(function (value) { return value > 0; }).sort(function (a, b) { return a - b; });
        var unique = values.filter(function (value, index) { return index === 0 || value !== values[index - 1]; });

        var result;
        if (!unique.length) {
            result = { breaks: [0, 0, 0, 0, 0], labels: [] };
        } else if (unique.length <= 6) {
            var breaks = [];
            var labels = [];
            for (var i = 0; i < 5; i++) breaks.push(unique[Math.min(i, unique.length - 1)]);
            for (var j = 0; j < 6; j++) labels.push(j < unique.length ? fmt(unique[j]) : '');
            result = { breaks: breaks, labels: labels };
        } else {
            var quantileBreaks = [0.15, 0.3, 0.5, 0.7, 0.85].map(function (p) {
                return values[Math.min(values.length - 1, Math.floor((values.length - 1) * p))];
            });
            var strictBreaks = [];
            quantileBreaks.forEach(function (value, index) {
                strictBreaks.push(Math.max(value, index ? strictBreaks[index - 1] + 1 : 1));
            });
            var rangeLabels = ['1 – ' + fmt(strictBreaks[0])];
            for (var k = 1; k < 5; k++) rangeLabels.push((strictBreaks[k - 1] + 1) + ' – ' + fmt(strictBreaks[k]));
            rangeLabels.push('> ' + fmt(strictBreaks[4]));
            result = { breaks: strictBreaks, labels: rangeLabels };
        }

        scaleCache[key] = result;
        return result;
    }

    function colorFor(value, level) {
        if (!value) return colors[0];
        var b = scaleFor(level).breaks;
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
            '<a href="' + link + '">{{ __('View customers') }}</a>';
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
                            polygon.closePopup();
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

    function showLevel(level) {
        currentLevel = level;

        document.querySelectorAll('[data-map-level]').forEach(function (button) {
            button.classList.toggle('active', button.dataset.mapLevel === level);
        });
        document.getElementById('divisionList').closest('.card').classList.toggle('d-none', level !== 'division');
        document.getElementById('districtCard').classList.toggle('d-none', level !== 'district');
        document.getElementById('upazilaCard').classList.toggle('d-none', level !== 'upazila');

        Object.keys(areaLayers).forEach(function (key) {
            if (key !== level && map.hasLayer(areaLayers[key])) map.removeLayer(areaLayers[key]);
        });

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
        var labels = ['0'].concat(scaleFor(currentLevel).labels).filter(function (label) { return label !== ''; });
        var html = '<div class="geo-legend"><strong>' + levelLabels[currentLevel] + ' · ' + metricLabels[currentMetric] + '</strong><br>';
        labels.forEach(function (label, index) {
            html += '<i style="background:' + colors[index] + '"></i> ' + label + '<br>';
        });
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
        refreshStyles();
    });

    document.querySelectorAll('[data-geo-focus]').forEach(function (button) {
        button.addEventListener('click', function () {
            var lat = parseFloat(button.dataset.geoFocus);
            var lng = parseFloat(button.dataset.geoLng);
            if (isNaN(lat) || isNaN(lng)) return;
            map.flyTo([lat, lng], 9, { duration: 1 });
        });
    });

    showLevel('division');
});
</script>
@endpush
