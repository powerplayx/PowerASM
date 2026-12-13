(function () {
    'use strict';

    var dateInput = document.querySelector('[name="contract_date"]');
    var styleSelect = document.querySelector('[name="date_style"]');
    var customInput = document.querySelector('[name="date_custom"]');
    var preview = document.querySelector('[data-date-preview]');
    if (!dateInput || !styleSelect || !preview) {
        return;
    }

    var THAI_MONTHS = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    var ENGLISH_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function format(iso, style, custom) {
        if (style === 'custom') {
            var text = String(custom || '').trim();
            return text === '' ? '(enter the custom date text)' : text;
        }

        var parts = String(iso || '').split('-');
        if (parts.length !== 3) {
            return '—';
        }

        var year = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10);
        var day = parseInt(parts[2], 10);
        if (!year || !month || !day || month < 1 || month > 12) {
            return '—';
        }

        if (style === 'thai') {
            return day + ' ' + THAI_MONTHS[month - 1] + ' ' + (year + 543);
        }

        return ENGLISH_MONTHS[month - 1] + ' ' + day + ', ' + year;
    }

    function update() {
        preview.textContent = format(
            dateInput.value,
            styleSelect.value,
            customInput ? customInput.value : ''
        );
    }

    [dateInput, styleSelect, customInput].forEach(function (element) {
        if (element) {
            element.addEventListener('input', update);
            element.addEventListener('change', update);
        }
    });

    update();
})();
