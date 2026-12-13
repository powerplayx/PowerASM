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
})();
