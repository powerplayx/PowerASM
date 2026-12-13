(function () {
    'use strict';

    // Port of App\Models\Contract::calculatePricing(). Keep both in step: the
    // server recalculates before saving, this only previews the numbers.
    function number(value) {
        var parsed = parseFloat(String(value === undefined || value === null ? '' : value).replace(/,/g, ''));
        return isFinite(parsed) ? parsed : 0;
    }

    function round(value) {
        return Math.round((value + Number.EPSILON) * 100) / 100;
    }

    function percent(value) {
        return round(Math.max(0, Math.min(100, number(value))));
    }

    function calculate(input) {
        var totalSqm = round(Math.max(0, number(input.total_sqm)));
        var price = round(Math.max(0, number(input.price_per_sqm)));
        var fullPercent = percent(input.full_percent);
        var halfPercent = percent(input.half_percent);
        var freePercent = percent(input.free_percent);

        var fullSqm = round(totalSqm * fullPercent / 100);
        var halfSqm = round(totalSqm * halfPercent / 100);
        var freeSqm = round(totalSqm * freePercent / 100);

        var fullAmount = round(fullSqm * price);
        var halfAmount = round(halfSqm * price * 0.5);
        var freeAmount = 0;

        var discountOther = round(Math.max(0, number(input.discount_other)));
        var afterOther = fullAmount - discountOther;
        var bookedAmount = round(afterOther * percent(input.booked_percent) / 100);
        var afterBooked = afterOther - bookedAmount;
        var returningAmount = round(afterBooked * percent(input.returning_percent) / 100);
        var afterReturning = afterBooked - returningAmount;
        var extraAmount = round(afterReturning * percent(input.extra_percent) / 100);

        var discountSpecial = round(bookedAmount + returningAmount + extraAmount);
        var discountTotal = round(discountOther + discountSpecial);
        var net = round(fullAmount + halfAmount + freeAmount - discountTotal);
        var vat = round(net * 0.07);

        return {
            total_sqm: totalSqm,
            price_per_sqm: price,
            full_percent: fullPercent,
            half_percent: halfPercent,
            free_percent: freePercent,
            full_sqm: fullSqm,
            half_sqm: halfSqm,
            free_sqm: freeSqm,
            full_amount: fullAmount,
            half_amount: halfAmount,
            free_amount: freeAmount,
            discount_other: discountOther,
            booked_percent: percent(input.booked_percent),
            returning_percent: percent(input.returning_percent),
            extra_percent: percent(input.extra_percent),
            discount_special: discountSpecial,
            discount_total: discountTotal,
            net_amount: net,
            vat: vat,
            total_amount: round(net + vat)
        };
    }

    function money(value) {
        return Number(value || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function plainPercent(value) {
        var rounded = round(number(value));
        return rounded === Math.floor(rounded) ? String(Math.round(rounded)) : rounded.toFixed(2);
    }

    window.AsmPricing = {
        calculate: calculate,
        money: money,
        percent: plainPercent
    };

    function selectedType() {
        return document.querySelector('input[name="area_type_code"]:checked');
    }

    function totalSqm() {
        var total = 0;
        document.querySelectorAll('[data-contract-area]:checked').forEach(function (checkbox) {
            total += number(checkbox.getAttribute('data-area-sqm'));
        });
        return round(total);
    }

    function bindQuote() {
        var quote = document.getElementById('contract-quote');
        if (!quote) {
            return;
        }

        function render() {
            var type = selectedType();
            var result = calculate({
                total_sqm: totalSqm(),
                price_per_sqm: type ? type.getAttribute('data-type-price') : 0,
                full_percent: type ? type.getAttribute('data-type-full') : 0,
                half_percent: type ? type.getAttribute('data-type-half') : 0,
                free_percent: type ? type.getAttribute('data-type-free') : 0,
                discount_other: document.getElementById('contract-discount-other') ? document.getElementById('contract-discount-other').value : 0,
                booked_percent: document.querySelector('input[name="booked"]:checked') ? 15 : 0,
                returning_percent: document.querySelector('input[name="returning"]:checked') ? 10 : 0,
                extra_percent: document.querySelector('input[name="extra_percent"]') ? document.querySelector('input[name="extra_percent"]').value : 0
            });

            quote.querySelectorAll('[data-quote]').forEach(function (element) {
                var key = element.getAttribute('data-quote');
                if (key === 'full_percent' || key === 'half_percent' || key === 'free_percent') {
                    element.textContent = plainPercent(result[key]) + '%';
                } else if (key === 'total_sqm' || key === 'full_sqm' || key === 'half_sqm' || key === 'free_sqm') {
                    element.textContent = money(result[key]);
                } else {
                    element.textContent = money(result[key]);
                }
            });
        }

        ['change', 'input'].forEach(function (eventName) {
            var form = quote.closest('form');
            if (form) {
                form.addEventListener(eventName, function (event) {
                    if (event.target && event.target.matches('input')) {
                        render();
                    }
                });
            }
        });

        render();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindQuote);
    } else {
        bindQuote();
    }
})();
