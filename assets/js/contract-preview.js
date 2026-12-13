(function () {
    'use strict';

    var stage = document.getElementById('contract-zoom-stage');
    var sheet = document.querySelector('[data-contract-sheet]');
    var layoutInput = document.getElementById('contract-layout-json');
    var zoomValue = document.getElementById('contract-zoom-value');
    if (!stage || !sheet || !layoutInput) {
        return;
    }

    var moveAllButton = document.querySelector('[data-move-all]');
    var moveAll = false;

    var DEFAULT_ZOOM = 1.0;
    var zoom = DEFAULT_ZOOM;
    var layout = {};
    try {
        layout = JSON.parse(layoutInput.value || '{}');
    } catch (error) {
        layout = {};
    }

    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }

    function applyZoom(value) {
        zoom = clamp(Math.round(value * 100) / 100, 0.5, 2.5);
        stage.style.setProperty('--zoom', zoom.toFixed(2));
        if (zoomValue) {
            zoomValue.textContent = Math.round(zoom * 100) + '%';
        }
    }

    document.querySelectorAll('[data-preview-zoom]').forEach(function (button) {
        button.addEventListener('click', function () {
            var action = button.getAttribute('data-preview-zoom');
            if (action === 'reset') {
                applyZoom(DEFAULT_ZOOM);
            } else {
                applyZoom(zoom + 0.1 * (Number(action) || 1));
            }
        });
    });

    function saveLayout() {
        layoutInput.value = JSON.stringify(layout);
    }

    function paintFields() {
        sheet.querySelectorAll('.contract-field[data-field-key]').forEach(function (field) {
            var key = field.getAttribute('data-field-key');
            var position = key ? layout[key] : null;
            if (!position) {
                return;
            }
            field.style.left = (Number(position.x) || 0).toFixed(3) + '%';
            field.style.top = (Number(position.y) || 0).toFixed(3) + '%';
        });
    }

    function setMoveAll(active) {
        moveAll = !!active;
        if (moveAllButton) {
            moveAllButton.setAttribute('aria-pressed', moveAll ? 'true' : 'false');
            moveAllButton.classList.toggle('is-active', moveAll);
        }
        sheet.classList.toggle('is-move-all', moveAll);
    }

    function moveAllBy(dx, dy) {
        Object.keys(layout).forEach(function (key) {
            var position = layout[key] || {};
            position.x = clamp((Number(position.x) || 0) + dx, 0, 96);
            position.y = clamp((Number(position.y) || 0) + dy, 0, 98);
            layout[key] = position;
        });
        paintFields();
        saveLayout();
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

    if (moveAllButton) {
        moveAllButton.addEventListener('click', function () {
            setMoveAll(!moveAll);
        });
    }

    // Move all: drag anywhere on the sheet to shift every field together.
    sheet.addEventListener('pointerdown', function (event) {
        if (!moveAll || event.button !== 0) {
            return;
        }
        if (event.target && event.target.closest && event.target.closest('input, textarea, select, button, a')) {
            return;
        }

        event.preventDefault();
        var rect = sheet.getBoundingClientRect();
        var startX = event.clientX;
        var startY = event.clientY;
        var snapshot = JSON.parse(JSON.stringify(layout));
        document.body.classList.add('contract-field-dragging');

        function move(moveEvent) {
            var dx = ((moveEvent.clientX - startX) / rect.width) * 100;
            var dy = ((moveEvent.clientY - startY) / rect.height) * 100;
            Object.keys(snapshot).forEach(function (key) {
                var position = snapshot[key] || {};
                layout[key] = {
                    x: clamp((Number(position.x) || 0) + dx, 0, 96),
                    y: clamp((Number(position.y) || 0) + dy, 0, 98)
                };
            });
            paintFields();
            saveLayout();
        }

        function end() {
            document.body.classList.remove('contract-field-dragging');
            document.removeEventListener('pointermove', move);
            document.removeEventListener('pointerup', end);
            document.removeEventListener('pointercancel', end);
        }

        document.addEventListener('pointermove', move);
        document.addEventListener('pointerup', end);
        document.addEventListener('pointercancel', end);
    });

    document.addEventListener('keydown', function (event) {
        if (!moveAll) {
            return;
        }
        if (event.target && ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(event.target.tagName) !== -1) {
            return;
        }
        var step = event.shiftKey ? 1 : 0.1;
        var dx = 0;
        var dy = 0;
        if (event.key === 'ArrowLeft') dx = -step;
        else if (event.key === 'ArrowRight') dx = step;
        else if (event.key === 'ArrowUp') dy = -step;
        else if (event.key === 'ArrowDown') dy = step;
        else return;
        event.preventDefault();
        moveAllBy(dx, dy);
    });

    sheet.querySelectorAll('.contract-field--editable').forEach(function (field) {
        field.addEventListener('pointerdown', function (event) {
            if (moveAll || event.button !== 0) {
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
            if (moveAll) {
                return;
            }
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

    applyZoom(DEFAULT_ZOOM);
})();
