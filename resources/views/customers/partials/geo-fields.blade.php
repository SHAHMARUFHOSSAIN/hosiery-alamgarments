<div class="col-12 mt-2"><hr class="my-1"><h6 class="small fw-bold text-muted mb-0"><i class="bi bi-geo-alt"></i> {{ __('Geo Location') }}</h6></div>
<div class="col-md-4">
    <label for="geo_division_id" class="form-label small">{{ __('Division') }}</label>
    <select name="geo_division_id" id="custGeoDivision" class="form-select form-select-sm @error('geo_division_id') is-invalid @enderror">
        <option value="">{{ __('Select Division') }}</option>
        @foreach ($divisions as $division)
        <option value="{{ $division->id }}" {{ old('geo_division_id', $customer->geo_division_id ?? null) == $division->id ? 'selected' : '' }}>{{ $division->name }}</option>
        @endforeach
    </select>
    @error('geo_division_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label for="geo_district_id" class="form-label small">{{ __('District') }}</label>
    <select name="geo_district_id" id="custGeoDistrict" class="form-select form-select-sm @error('geo_district_id') is-invalid @enderror">
        <option value="">{{ __('Select District') }}</option>
        @foreach ($districts as $district)
        <option value="{{ $district->id }}" {{ old('geo_district_id', $customer->geo_district_id ?? null) == $district->id ? 'selected' : '' }}>{{ $district->name }}</option>
        @endforeach
    </select>
    @error('geo_district_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label for="geo_upazila_id" class="form-label small">{{ __('Upazila / Thana') }}</label>
    <select name="geo_upazila_id" id="custGeoUpazila" class="form-select form-select-sm @error('geo_upazila_id') is-invalid @enderror">
        <option value="">{{ __('Select Upazila') }}</option>
        @foreach ($upazilas as $upazila)
        <option value="{{ $upazila->id }}" {{ old('geo_upazila_id', $customer->geo_upazila_id ?? null) == $upazila->id ? 'selected' : '' }}>{{ $upazila->name }}</option>
        @endforeach
    </select>
    @error('geo_upazila_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-6">
    <label for="address" class="form-label small">{{ __('Detailed Address') }}</label>
    <input type="text" name="address" id="address" class="form-control form-control-sm @error('address') is-invalid @enderror"
           value="{{ old('address', $customer->address ?? '') }}">
    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-3">
    <label for="latitude" class="form-label small">{{ __('Latitude') }}</label>
    <input type="number" step="any" name="latitude" id="latitude" class="form-control form-control-sm @error('latitude') is-invalid @enderror"
           value="{{ old('latitude', $customer->latitude ?? '') }}">
    @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-3">
    <label for="longitude" class="form-label small">{{ __('Longitude') }}</label>
    <input type="number" step="any" name="longitude" id="longitude" class="form-control form-control-sm @error('longitude') is-invalid @enderror"
           value="{{ old('longitude', $customer->longitude ?? '') }}">
    @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var division = document.getElementById('custGeoDivision');
    var district = document.getElementById('custGeoDistrict');
    var upazila = document.getElementById('custGeoUpazila');
    if (!division || !district || !upazila) return;

    function fill(select, items, selected) {
        select.innerHTML = '<option value="">{{ __('Select') }}</option>' + items.map(function (item) {
            return '<option value="' + item.id + '"' + (String(item.id) === String(selected) ? ' selected' : '') + '>' + item.name + '</option>';
        }).join('');
    }
    division.addEventListener('change', function () {
        fill(district, [], '');
        fill(upazila, [], '');
        if (!division.value) return;
        fetch('{{ route('crm.geo.district-options', '__DIV__') }}'.replace('__DIV__', division.value))
            .then(function (r) { return r.json(); }).then(function (data) { fill(district, data, ''); });
    });
    district.addEventListener('change', function () {
        fill(upazila, [], '');
        if (!district.value) return;
        fetch('{{ route('crm.geo.upazila-options', '__DIS__') }}'.replace('__DIS__', district.value))
            .then(function (r) { return r.json(); }).then(function (data) { fill(upazila, data, ''); });
    });
    @if (old('geo_district_id'))
    if (district.value) {
        fetch('{{ route('crm.geo.upazila-options', old('geo_district_id')) }}')
            .then(function (r) { return r.json(); }).then(function (data) { fill(upazila, data, '{{ old('geo_upazila_id') }}'); });
    }
    @endif
});
</script>
@endpush
