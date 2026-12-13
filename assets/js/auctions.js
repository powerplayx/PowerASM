(function () {
    'use strict';

    function scopeFor(button) {
        return button.closest('form') || button.closest('.auction-area-picker') || document;
    }

    function updateCounts(scope) {
        var checked = scope.querySelectorAll('[data-area-checkbox]:checked').length;
        scope.querySelectorAll('[data-area-selected-count]').forEach(function (element) {
            element.textContent = String(checked);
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
