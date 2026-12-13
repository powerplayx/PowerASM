/**
 * Filter the renter dropdown on the Areas page.
 */
(function () {
    'use strict';

    var filter = document.getElementById('renter-filter');
    var select = document.getElementById('renter-customer');

    if (!filter || !select) {
        return;
    }

    var options = Array.prototype.slice.call(select.options);

    filter.addEventListener('input', function () {
        var query = filter.value.trim().toLowerCase();

        options.forEach(function (option, index) {
            if (index === 0) {
                option.hidden = false;
                return;
            }
            option.hidden = query !== '' && option.textContent.toLowerCase().indexOf(query) === -1;
        });
    });
})();
