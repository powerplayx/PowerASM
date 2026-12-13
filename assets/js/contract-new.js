(function () {
    'use strict';

    var ownerSelect = document.getElementById('contract-owner');
    var picker = document.getElementById('contract-area-picker');
    var count = document.getElementById('contract-area-count');
    var customer = document.getElementById('contract-customer');
    if (!ownerSelect || !picker || !count) {
        return;
    }

    function ownerId() {
        return String(ownerSelect.value || '0');
    }

    function visibleOptions() {
        var selected = ownerId();
        if (selected === '0') {
            return [];
        }
        return Array.prototype.slice.call(picker.querySelectorAll('.contract-area-option')).filter(function (option) {
            return option.getAttribute('data-owner-id') === selected;
        });
    }

    function updateCount() {
        count.textContent = String(picker.querySelectorAll('[data-contract-area]:checked').length);
    }

    function filterByOwner() {
        var selected = ownerId();
        picker.querySelectorAll('.contract-area-option').forEach(function (option) {
            var visible = selected !== '0' && option.getAttribute('data-owner-id') === selected;
            option.hidden = !visible;
            var checkbox = option.querySelector('[data-contract-area]');
            if (checkbox) {
                checkbox.disabled = !visible;
                if (!visible) {
                    checkbox.checked = false;
                }
            }
        });
        updateCount();
    }

    ownerSelect.addEventListener('change', function () {
        filterByOwner();
        if (customer && (customer.value === '0' || customer.value === '')) {
            customer.value = ownerSelect.value;
        }
    });

    picker.addEventListener('change', function (event) {
        if (event.target && event.target.matches('[data-contract-area]')) {
            updateCount();
        }
    });

    var selectAll = document.getElementById('contract-select-all');
    if (selectAll) {
        selectAll.addEventListener('click', function () {
            visibleOptions().forEach(function (option) {
                var checkbox = option.querySelector('[data-contract-area]');
                if (checkbox) {
                    checkbox.checked = true;
                }
            });
            updateCount();
        });
    }

    var clear = document.getElementById('contract-clear-areas');
    if (clear) {
        clear.addEventListener('click', function () {
            picker.querySelectorAll('[data-contract-area]').forEach(function (checkbox) {
                checkbox.checked = false;
            });
            updateCount();
        });
    }

    filterByOwner();
})();
