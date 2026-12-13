(function () {
    'use strict';

    var sheet = document.querySelector('[data-contract-sheet]');
    var layoutInput = document.getElementById('contract-layout-json');
    if (!sheet || !layoutInput) {
        return;
    }

    var layout = {};
    try {
        layout = JSON.parse(layoutInput.value || '{}');
    } catch (error) {
        layout = {};
    }

    function saveLayout() {
        layoutInput.value = JSON.stringify(layout);
    }

    function fieldElement(key) {
        return sheet.querySelector('[data-field-key="' + key + '"]');
    }

    function setFieldValue(key, value) {
        var input = document.querySelector('[name="data[' + key + ']"]');
        if (input) {
            input.value = value;
        }
        var field = fieldElement(key);
        if (field) {
            field.textContent = value;
            field.classList.toggle('is-empty', String(value).trim() === '');
        }
    }

    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }

    function moveField(field, x, y) {
        var key = field.getAttribute('data-field-key');
        if (!key) {
            return;
        }

        x = clamp(x, 0, 96);
        y = clamp(y, 0, 98);
        field.style.left = x.toFixed(3) + '%';
        field.style.top = y.toFixed(3) + '%';
        layout[key] = layout[key] || {};
        layout[key].x = x;
        layout[key].y = y;
        saveLayout();
    }

    sheet.querySelectorAll('.contract-field--editable').forEach(function (field) {
        field.addEventListener('pointerdown', function (event) {
            if (event.button !== 0) {
                return;
            }

            event.preventDefault();
            var rect = sheet.getBoundingClientRect();
            field.classList.add('is-dragging');
            document.body.classList.add('contract-field-dragging');

            try {
                field.setPointerCapture(event.pointerId);
            } catch (error) {
                /* best effort */
            }

            function move(moveEvent) {
                moveField(
                    field,
                    ((moveEvent.clientX - rect.left) / rect.width) * 100,
                    ((moveEvent.clientY - rect.top) / rect.height) * 100
                );
            }

            function end() {
                field.classList.remove('is-dragging');
                document.body.classList.remove('contract-field-dragging');
                document.removeEventListener('pointermove', move);
                document.removeEventListener('pointerup', end);
                document.removeEventListener('pointercancel', end);
            }

            document.addEventListener('pointermove', move);
            document.addEventListener('pointerup', end);
            document.addEventListener('pointercancel', end);
        });

        field.addEventListener('keydown', function (event) {
            var key = field.getAttribute('data-field-key');
            var position = key ? layout[key] : null;
            if (!position || ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].indexOf(event.key) === -1) {
                return;
            }
            event.preventDefault();
            var step = event.shiftKey ? 1 : 0.1;
            var x = Number(position.x) || 0;
            var y = Number(position.y) || 0;
            if (event.key === 'ArrowLeft') x -= step;
            if (event.key === 'ArrowRight') x += step;
            if (event.key === 'ArrowUp') y -= step;
            if (event.key === 'ArrowDown') y += step;
            moveField(field, x, y);
        });
    });

    document.querySelectorAll('[data-contract-field]').forEach(function (input) {
        input.addEventListener('input', function () {
            setFieldValue(input.getAttribute('data-contract-field'), input.value);
        });
    });

    function numeric(key) {
        var input = document.querySelector('[name="data[' + key + ']"]');
        if (!input) {
            return 0;
        }
        var value = parseFloat(String(input.value || '').replace(/,/g, ''));
        return isFinite(value) ? value : 0;
    }

    function amount(value) {
        return value.toFixed(2);
    }

    var calculate = document.getElementById('contract-calculate');
    if (calculate) {
        calculate.addEventListener('click', function () {
            var price = numeric('price_per_sqm');
            var displayArea = numeric('display_area');
            var otherArea = numeric('other_area');
            var commercialArea = numeric('commercial_area');
            var displayAmount = price * displayArea;
            var otherAmount = price * otherArea;
            var commercialAmount = price * commercialArea;
            var discount = numeric('discount_1') + numeric('discount_2');
            var net = displayAmount + otherAmount + commercialAmount - discount;
            var vat = net * 0.07;
            var total = net + vat;

            setFieldValue('display_amount', amount(displayAmount));
            setFieldValue('other_amount', amount(otherAmount));
            setFieldValue('commercial_amount', amount(commercialAmount));
            setFieldValue('discount_total', amount(discount));
            setFieldValue('net_amount', amount(net));
            setFieldValue('vat', amount(vat));
            setFieldValue('total_amount', amount(total));
        });
    }
})();
