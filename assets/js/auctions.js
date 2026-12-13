(function () {
    'use strict';

    function scopeFor(button) {
        return button.closest('form') || button.closest('.auction-area-picker') || document;
    }

    function updateCounts(scope) {
        var checked = scope.querySelectorAll('[data-area-checkbox]:checked');
        scope.querySelectorAll('[data-area-selected-count]').forEach(function (element) {
            element.textContent = String(checked.length);
        });

        var list = scope.querySelector('[data-area-selected-list]');
        if (!list) {
            return;
        }

        list.innerHTML = '';
        list.classList.toggle('is-empty', checked.length === 0);
        if (checked.length === 0) {
            list.textContent = 'No areas selected yet.';
            return;
        }

        checked.forEach(function (box) {
            var option = box.closest('.auction-area-option');
            var label = option ? option.querySelector('strong') : null;
            var chip = document.createElement('span');
            chip.className = 'auction-selected-chip';
            chip.textContent = label ? label.textContent.trim() : box.value;
            list.appendChild(chip);
        });
    }

    document.querySelectorAll('[data-select-all-areas]').forEach(function (button) {
        button.addEventListener('click', function () {
            var scope = scopeFor(button);
            scope.querySelectorAll('[data-area-checkbox]').forEach(function (box) {
                var option = box.closest('.auction-area-option');
                if (option && option.classList.contains('is-filtered-out')) {
                    return;
                }
                box.checked = true;
            });
            updateCounts(scope);
        });
    });

    document.querySelectorAll('[data-clear-areas]').forEach(function (button) {
        button.addEventListener('click', function () {
            var scope = scopeFor(button);
            scope.querySelectorAll('[data-area-checkbox]').forEach(function (box) {
                box.checked = false;
            });
            updateCounts(scope);
        });
    });

    document.querySelectorAll('[data-area-checkbox]').forEach(function (box) {
        box.addEventListener('change', function () {
            updateCounts(scopeFor(box));
        });
    });

    document.querySelectorAll('.auction-create-form, form.auction-form').forEach(function (form) {
        updateCounts(form);
    });

    var areaFilter = document.getElementById('auction-area-filter');
    var filterEmpty = document.querySelector('[data-area-filter-empty]');
    if (areaFilter) {
        areaFilter.addEventListener('input', function () {
            var term = areaFilter.value.trim().toLowerCase();
            var visible = 0;

            document.querySelectorAll('.auction-area-option').forEach(function (option) {
                var match = term === '' || option.textContent.toLowerCase().indexOf(term) !== -1;
                option.classList.toggle('is-filtered-out', !match);
                if (match) {
                    visible++;
                }
            });

            if (filterEmpty) {
                filterEmpty.hidden = term === '' || visible > 0;
            }
        });
    }
})();
