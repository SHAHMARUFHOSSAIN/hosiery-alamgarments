<div class="modal fade" id="geoFixModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="geoFixForm" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header"><h5 class="modal-title">{{ __('Edit customer location') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-muted mb-3" id="geoFixName"></p>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small">{{ __('Division') }}</label>
                        <select name="geo_division_id" id="geoFixDivision" class="form-select form-select-sm"><option value="">{{ __('Select') }}</option>
                            @foreach ($divisions as $division)<option value="{{ $division->id }}">{{ $division->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label small">{{ __('District') }}</label>
                        <select name="geo_district_id" id="geoFixDistrict" class="form-select form-select-sm"><option value="">{{ __('Select') }}</option></select>
                    </div>
                    <div class="col-md-6"><label class="form-label small">{{ __('Upazila / Thana') }}</label>
                        <select name="geo_upazila_id" id="geoFixUpazila" class="form-select form-select-sm"><option value="">{{ __('Select') }}</option></select>
                    </div>
                    <div class="col-md-6"><label class="form-label small">{{ __('Address') }}</label>
                        <input type="text" name="address" id="geoFixAddress" class="form-control form-control-sm"></div>
                    <div class="col-md-6"><label class="form-label small">{{ __('Latitude') }}</label>
                        <input type="number" step="any" name="latitude" id="geoFixLat" class="form-control form-control-sm"></div>
                    <div class="col-md-6"><label class="form-label small">{{ __('Longitude') }}</label>
                        <input type="number" step="any" name="longitude" id="geoFixLng" class="form-control form-control-sm"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary">{{ __('Save Location') }}</button></div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('geoFixModal');
    if (!modalEl) return;
    var modal = new bootstrap.Modal(modalEl);
    var form = document.getElementById('geoFixForm');
    var division = document.getElementById('geoFixDivision');
    var district = document.getElementById('geoFixDistrict');
    var upazila = document.getElementById('geoFixUpazila');
    var customerId = null;

    function fill(select, items, selected) {
        select.innerHTML = '<option value="">{{ __('Select') }}</option>' + items.map(function (item) {
            return '<option value="' + item.id + '"' + (String(item.id) === String(selected) ? ' selected' : '') + '>' + item.name + '</option>';
        }).join('');
    }
    function loadDistricts(divisionId, selected) {
        if (!divisionId) { fill(district, [], ''); return; }
        fetch('{{ route('crm.geo.district-options', '__DIV__') }}'.replace('__DIV__', divisionId))
            .then(function (r) { return r.json(); }).then(function (data) { fill(district, data, selected); });
    }
    function loadUpazilas(districtId, selected) {
        if (!districtId) { fill(upazila, [], ''); return; }
        fetch('{{ route('crm.geo.upazila-options', '__DIS__') }}'.replace('__DIS__', districtId))
            .then(function (r) { return r.json(); }).then(function (data) { fill(upazila, data, selected); });
    }

    division.addEventListener('change', function () { loadDistricts(division.value, ''); });
    district.addEventListener('change', function () { loadUpazilas(district.value, ''); });

    document.querySelectorAll('[data-geo-fix]').forEach(function (button) {
        button.addEventListener('click', function () {
            customerId = button.dataset.geoFix;
            document.getElementById('geoFixName').textContent = button.dataset.name || '';
            division.value = button.dataset.division || '';
            document.getElementById('geoFixAddress').value = button.dataset.address || '';
            document.getElementById('geoFixLat').value = button.dataset.lat || '';
            document.getElementById('geoFixLng').value = button.dataset.lng || '';
            loadDistricts(division.value, button.dataset.district);
            setTimeout(function () { loadUpazilas(button.dataset.district, button.dataset.upazila); }, 150);
            modal.show();
        });
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        fetch('{{ route('crm.geo.customers.location', '__ID__') }}'.replace('__ID__', customerId), {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json', 'Content-Type': 'application/json'
            },
            body: JSON.stringify(Object.fromEntries(new FormData(form).entries()))
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (data.message) location.reload();
        });
    });
});
</script>
@endpush
