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

    var customerFilter = document.getElementById('contract-customer-filter');
    var customerOptions = [];
    if (customer && customerFilter) {
        customerOptions = Array.prototype.slice.call(customer.options).filter(function (option) {
            return option.value !== '0' && option.value !== '';
        });
    }

    function rebuildCustomers() {
        if (!customer || !customerFilter) {
            return;
        }

        var term = customerFilter.value.trim().toLowerCase();
        var current = customer.value;

        while (customer.options.length > 1) {
            customer.remove(1);
        }

        customerOptions.forEach(function (option) {
            if (term === '' || option.text.toLowerCase().indexOf(term) !== -1) {
                customer.appendChild(option);
            }
        });

        var stillThere = Array.prototype.some.call(customer.options, function (option) {
            return option.value === current;
        });
        customer.value = stillThere ? current : '0';
    }

    if (customerFilter) {
        customerFilter.addEventListener('input', rebuildCustomers);
    }

    ownerSelect.addEventListener('change', function () {
        filterByOwner();
        if (customerFilter) {
            customerFilter.value = '';
            rebuildCustomers();
        }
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
