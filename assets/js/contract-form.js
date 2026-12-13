(function () {
    'use strict';

    var typeSelect = document.getElementById('contract-area-type');
    var calculate = document.getElementById('contract-calculate');
    if (!typeSelect) {
        return;
    }

    function numeric(key) {
        var input = document.querySelector('[name="data[' + key + ']"]');
        if (!input) {
            return 0;
        }
        var value = parseFloat(String(input.value || '').replace(/,/g, ''));
        return isFinite(value) ? value : 0;
    }

    function setField(key, value) {
        var input = document.querySelector('[name="data[' + key + ']"]');
        if (input) {
            input.value = value;
        }
    }

    function value(name) {
        var input = document.querySelector('[name="' + name + '"]');
        return input ? input.value : 0;
    }

    function checked(name) {
        return !!document.querySelector('[name="' + name + '"]:checked');
    }

    function selectedOption() {
        return typeSelect.options[typeSelect.selectedIndex];
    }

    function recalculate() {
        var option = selectedOption();
        if (!option || option.value === '' || !window.AsmPricing) {
            return;
        }

        var result = window.AsmPricing.calculate({
            total_sqm: numeric('area_size'),
            price_per_sqm: option.getAttribute('data-type-price'),
            full_percent: option.getAttribute('data-type-full'),
            half_percent: option.getAttribute('data-type-half'),
            free_percent: option.getAttribute('data-type-free'),
            discount_other: value('discount_other'),
            booked_percent: checked('booked') ? 15 : 0,
            returning_percent: checked('returning') ? 10 : 0,
            extra_percent: value('extra_percent')
        });

        var money = window.AsmPricing.money;
        var percent = window.AsmPricing.percent;

        setField('price_per_sqm', money(result.price_per_sqm));
        setField('display_pct', percent(result.free_percent));
        setField('display_area', money(result.free_sqm));
        setField('display_amount', money(result.free_amount));
        setField('other_pct', percent(result.half_percent));
        setField('other_area', money(result.half_sqm));
        setField('other_amount', money(result.half_amount));
        setField('commercial_pct', percent(result.full_percent));
        setField('commercial_area', money(result.full_sqm));
        setField('commercial_amount', money(result.full_amount));
        setField('discount_1', money(result.discount_other));
        setField('discount_2', money(result.discount_special));
        setField('discount_total', money(result.discount_total));
        setField('net_amount', money(result.net_amount));
        setField('vat', money(result.vat));
        setField('total_amount', money(result.total_amount));
    }

    if (calculate) {
        calculate.addEventListener('click', recalculate);
    }

    typeSelect.addEventListener('change', recalculate);

    ['discount_other', 'extra_percent', 'booked', 'returning'].forEach(function (name) {
        var input = document.querySelector('[name="' + name + '"]');
        if (input) {
            input.addEventListener('change', recalculate);
        }
    });
})();
