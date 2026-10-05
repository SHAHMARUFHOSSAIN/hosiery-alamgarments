<div class="modal fade" id="groupNameModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0" id="groupModalTitle">{{ __('Add New') }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">{{ __('Name') }}</label>
                <input type="text" id="groupNameInput" class="form-control form-control-sm" autocomplete="off">
                <div class="text-danger small mt-1" id="groupNameError" style="display: none;"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="button" class="btn btn-sm btn-primary" id="groupNameSave">{{ __('Save') }}</button>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>
(function () {
    'use strict';

    var urls = {
        category: @json(route('products.categories.store')),
        subcategory: @json(route('products.subcategories.store'))
    };
    var labels = {
        category: @json(__('Category')),
        subcategory: @json(__('Sub Category'))
    };

    var pendingSelect = null;
    var input = document.getElementById('groupNameInput');
    var titleEl = document.getElementById('groupModalTitle');
    var errorEl = document.getElementById('groupNameError');

    function renderSelect(select, options, selectedKey) {
        if (!select) return;
        var placeholder = select.options.length ? select.options[0].text : '';
        select.innerHTML = '';
        var blank = document.createElement('option');
        blank.value = '';
        blank.text = placeholder;
        select.appendChild(blank);
        Object.keys(options).forEach(function (key) {
            var option = document.createElement('option');
            option.value = key;
            option.text = options[key];
            select.appendChild(option);
        });
        select.value = selectedKey || '';
    }

    var modalEl = document.getElementById('groupNameModal');
    var groupModal = modalEl ? new bootstrap.Modal(modalEl) : null;

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-add-group]');
        if (!trigger) return;

        var group = trigger.getAttribute('data-add-group');
        var wrapper = trigger.closest('.input-group');
        pendingSelect = wrapper ? wrapper.querySelector('select') : null;

        if (titleEl) titleEl.textContent = labels[group] + ' — ' + @json(__('Add New'));
        if (errorEl) errorEl.style.display = 'none';
        if (input) {
            input.value = '';
            input.setAttribute('data-group', group);
        }
        if (groupModal) groupModal.show();
    });

    if (modalEl && input) {
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('groupNameSave').click();
            }
        });
    }

    var saveBtn = document.getElementById('groupNameSave');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var group = (input && input.getAttribute('data-group')) || 'category';
            var name = ((input && input.value) || '').trim();

            if (name === '') {
                if (errorEl) {
                    errorEl.textContent = @json(__('Please enter a name.'));
                    errorEl.style.display = 'block';
                }
                return;
            }

            saveBtn.disabled = true;

            fetch(urls[group], {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ name: name })
            })
            .then(function (response) {
                // A 500 or a non-JSON body would otherwise throw a confusing
                // parser error instead of showing the real problem.
                return response.json().catch(function () {
                    throw new Error(@json(__('Could not save. Please try again.')));
                });
            })
            .then(function (data) {
                if (!data.success) throw new Error(data.message || @json(__('Could not save. Please try again.')));

                var key = data.key;
                var options = group === 'category' ? data.categories : data.subcategories;

                // Refresh every dropdown for this dimension so the new option is
                // available in all the product modals at once. The dropdown the
                // user is filling in gets the new value selected; the others keep
                // whatever they already had.
                document.querySelectorAll('[data-group-select="' + group + '"]').forEach(function (select) {
                    renderSelect(select, options, select === pendingSelect ? key : select.value);
                });

                if (groupModal) groupModal.hide();
            })
            .catch(function (error) {
                if (errorEl) {
                    errorEl.textContent = error.message || @json(__('Could not save. Please try again.'));
                    errorEl.style.display = 'block';
                }
            })
            .finally(function () {
                saveBtn.disabled = false;
            });
        });
    }
})();
</script>
@endsection
