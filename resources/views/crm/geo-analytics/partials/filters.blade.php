@php
    $token = csrf_token();
@endphp
<form method="GET" action="{{ request()->url() }}" class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small mb-1">{{ __('Division') }}</label>
                <select name="division" id="geoDivisionFilter" class="form-select form-select-sm">
                    <option value="">{{ __('All Divisions') }}</option>
                    @foreach ($divisions as $division)
                    <option value="{{ $division->id }}" {{ request('division') == $division->id ? 'selected' : '' }}>{{ $division->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small mb-1">{{ __('District') }}</label>
                <select name="district" id="geoDistrictFilter" class="form-select form-select-sm">
                    <option value="">{{ __('All Districts') }}</option>
                    @foreach ($districts as $district)
                    <option value="{{ $district->id }}" {{ request('district') == $district->id ? 'selected' : '' }}>{{ $district->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small mb-1">{{ __('Upazila / Thana') }}</label>
                <select name="upazila" id="geoUpazilaFilter" class="form-select form-select-sm">
                    <option value="">{{ __('All Upazilas') }}</option>
                    @foreach ($upazilas as $upazila)
                    <option value="{{ $upazila->id }}" {{ request('upazila') == $upazila->id ? 'selected' : '' }}>{{ $upazila->name }}</option>
                    @endforeach
                </select>
            </div>
            @if (auth()->user()->isAdmin() && $users->isNotEmpty())
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small mb-1">{{ __('Sales Rep') }}</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">{{ __('All Users') }}</option>
                    @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small mb-1">{{ __('From') }}</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small mb-1">{{ __('To') }}</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small mb-1">{{ __('Data Quality') }}</label>
                <select name="quality" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    <option value="complete" {{ request('quality') === 'complete' ? 'selected' : '' }}>{{ __('Complete') }}</option>
                    <option value="tagged" {{ request('quality') === 'tagged' ? 'selected' : '' }}>{{ __('Geo Tagged') }}</option>
                    <option value="untagged" {{ request('quality') === 'untagged' ? 'selected' : '' }}>{{ __('Untagged') }}</option>
                    <option value="coords" {{ request('quality') === 'coords' ? 'selected' : '' }}>{{ __('Has Coordinates') }}</option>
                    <option value="no-coords" {{ request('quality') === 'no-coords' ? 'selected' : '' }}>{{ __('No Coordinates') }}</option>
                    <option value="legacy" {{ request('quality') === 'legacy' ? 'selected' : '' }}>{{ __('Legacy Text Only') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-6 col-xl-2">
                <label class="form-label small mb-1">{{ __('Search') }}</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Name / Mobile / Area') }}" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-xl-2">
                <div class="d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-funnel"></i> {{ __('Apply') }}</button>
                    <a href="{{ request()->url() }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
(function () {
    var division = document.getElementById('geoDivisionFilter');
    var district = document.getElementById('geoDistrictFilter');
    var upazila = document.getElementById('geoUpazilaFilter');
    if (!division || !district || !upazila) return;

    function fill(select, items, placeholder, selected) {
        select.innerHTML = '<option value="">' + placeholder + '</option>' + items.map(function (item) {
            return '<option value="' + item.id + '"' + (String(item.id) === String(selected) ? ' selected' : '') + '>' + item.name + '</option>';
        }).join('');
    }

    division.addEventListener('change', function () {
        district.innerHTML = '<option value="">{{ __('All Districts') }}</option>';
        upazila.innerHTML = '<option value="">{{ __('All Upazilas') }}</option>';
        if (!division.value) return;
        fetch('{{ route('crm.geo.district-options', '__DIV__') }}'.replace('__DIV__', division.value), {
            headers: { 'X-CSRF-TOKEN': '{{ $token }}', 'Accept': 'application/json' }
        }).then(function (r) { return r.json(); }).then(function (data) {
            fill(district, data, '{{ __('All Districts') }}', '');
        });
    });

    district.addEventListener('change', function () {
        upazila.innerHTML = '<option value="">{{ __('All Upazilas') }}</option>';
        if (!district.value) return;
        fetch('{{ route('crm.geo.upazila-options', '__DIS__') }}'.replace('__DIS__', district.value), {
            headers: { 'X-CSRF-TOKEN': '{{ $token }}', 'Accept': 'application/json' }
        }).then(function (r) { return r.json(); }).then(function (data) {
            fill(upazila, data, '{{ __('All Upazilas') }}', '');
        });
    });

    @if (request('district'))
    if (district.value && !upazila.options.length) {
        fetch('{{ route('crm.geo.upazila-options', request('district')) }}', {
            headers: { 'X-CSRF-TOKEN': '{{ $token }}', 'Accept': 'application/json' }
        }).then(function (r) { return r.json(); }).then(function (data) {
            fill(upazila, data, '{{ __('All Upazilas') }}', '{{ request('upazila') }}');
        });
    }
    @endif
})();
</script>
@endpush
