/**
 * Area Smart Reservation — floor plan editor.
 *
 * Draws rectangle/polygon areas over an uploaded map in the image's natural
 * pixel coordinate space and calibrates pixels-per-metre. No external libraries
 * are used.
 */
(function () {
    'use strict';

    var app = document.getElementById('floorplan-app');
    if (!app) {
        return;
    }

    var cfg = {
        width: parseInt(app.getAttribute('data-image-width') || '0', 10),
        height: parseInt(app.getAttribute('data-image-height') || '0', 10),
        scale: parseFloat(app.getAttribute('data-scale') || '0'),
        canManage: app.getAttribute('data-can-manage') === '1',
        canEditAreas: app.getAttribute('data-can-edit-areas') === '1',
        autoAlign: app.getAttribute('data-auto-align') === '1'
    };

    var image = document.getElementById('floorplan-image');
    var svg = document.getElementById('map-overlay');
    var stage = document.getElementById('map-stage');
    var viewport = document.getElementById('map-viewport');
    var areaMoveToggle = document.querySelector('[data-move-area-toggle]');
    var backgroundToggle = document.getElementById('background-toggle');
    var logoToggle = document.getElementById('logo-toggle');
    var ownerColorInput = document.getElementById('owner-color');
    var contractColorInput = document.getElementById('contract-color');
    var mapSettingsModal = document.getElementById('map-settings-modal');
    var mapSettingsOpeners = Array.prototype.slice.call(document.querySelectorAll('[data-map-settings-open]'));
    var mapSettingsClosers = Array.prototype.slice.call(document.querySelectorAll('[data-map-settings-close]'));
    var mapSettingsLastFocus = null;
    var panelToggle = document.querySelector('[data-panel-toggle]');
    var panelToggleLabel = document.querySelector('[data-panel-toggle-label]');
    var root = document.documentElement;
    var panelKey = 'asm.floorplan.panel.hidden';
    var createModal = document.getElementById('create-area-modal');
    var createForm = document.getElementById('create-area-form');
    var createXInput = document.getElementById('create-area-x');
    var createYInput = document.getElementById('create-area-y');
    var createPointText = document.getElementById('create-area-point');
    var createWidthInput = document.getElementById('create-area-width');
    var createHeightInput = document.getElementById('create-area-height');
    var createReferenceSelect = document.getElementById('create-area-reference');
    var createReferenceHint = document.getElementById('create-area-reference-hint');
    var createPixels = document.getElementById('create-area-pixels');
    var createBottom = document.getElementById('create-area-bottom');
    var createSummary = document.getElementById('create-area-summary');
    var createError = document.getElementById('create-area-error');
    var createSubmit = document.getElementById('create-area-submit');
    var draftLayer = document.getElementById('draft-layer');
    var hint = document.getElementById('map-hint');
    var readout = document.getElementById('map-readout');
    var zoomLabel = document.getElementById('zoom-label');

    var finishButton = document.querySelector('[data-finish-shape]');
    var cancelButton = document.querySelector('[data-cancel-draft]');
    var modeButtons = Array.prototype.slice.call(document.querySelectorAll('.tool-btn[data-map-mode]'));

    var editor = document.getElementById('shape-editor');
    var shapeForm = document.getElementById('shape-form');
    var deleteForm = document.getElementById('shape-delete-form');
    var actionInput = document.getElementById('shape-action');
    var shapeIdInput = document.getElementById('shape-id');
    var pointsInput = document.getElementById('shape-points');
    var typeInput = document.getElementById('shape-type');
    var labelInput = document.getElementById('shape-label');
    var colorInput = document.getElementById('shape-color');
    var colorValue = document.getElementById('shape-color-value');
    var renterSelect = document.getElementById('shape-renter');
    var renterFilter = document.getElementById('shape-renter-filter');
    var renterOptions = renterSelect ? Array.prototype.slice.call(renterSelect.options) : [];
    var renterLock = document.getElementById('shape-renter-lock');
    var notesInput = document.getElementById('shape-notes');
    var widthInput = document.getElementById('shape-width');
    var heightInput = document.getElementById('shape-height');
    var useMeasuredButton = document.getElementById('use-measured');
    var dimensionPreview = document.getElementById('shape-dimension-preview');
    var metrics = document.getElementById('shape-metrics');
    var metricSize = document.getElementById('metric-size');
    var metricArea = document.getElementById('metric-area');
    var editorTitle = document.getElementById('editor-title');
    var editorSubtitle = document.getElementById('editor-subtitle');
    var deleteShapeId = document.getElementById('shape-delete-id');
    var submitButton = document.getElementById('shape-submit');
    var splitActions = document.getElementById('shape-split-actions');
    var splitDirection = document.getElementById('shape-split-direction');
    var splitParts = document.getElementById('shape-split-parts');
    var splitButton = document.getElementById('shape-split-button');
    var splitForm = document.getElementById('shape-split-form');
    var splitShapeIdInput = document.getElementById('split-shape-id');
    var splitDirectionInput = document.getElementById('split-direction');
    var splitPartsInput = document.getElementById('split-parts');

    var viewerPanel = document.getElementById('viewer-selected');
    var viewerLabel = document.getElementById('viewer-label');
    var viewerDims = document.getElementById('viewer-dims');
    var viewerNotes = document.getElementById('viewer-notes');
    var moveForm = document.getElementById('shape-move-form');
    var moveShapeIdInput = document.getElementById('move-shape-id');
    var movePointsInput = document.getElementById('move-shape-points');
    var moveFocusInput = document.getElementById('move-focus');
    var shapesMoveForm = document.getElementById('shapes-move-form');
    var shapesMoveInput = document.getElementById('shapes-move-input');
    var handleLayer = document.getElementById('resize-handle-layer');
    var resizeForm = document.getElementById('shape-resize-form');
    var resizeShapeIdInput = document.getElementById('resize-shape-id');
    var resizePointsInput = document.getElementById('resize-shape-points');

    var calibForm = document.getElementById('calibrate-form');
    var calibSave = document.getElementById('calib-save');
    var calibStatus = document.getElementById('calib-status');
    var calibPreview = document.getElementById('calib-preview');
    var calibFields = {
        p1x: document.getElementById('cal-p1x'),
        p1y: document.getElementById('cal-p1y'),
        p2x: document.getElementById('cal-p2x'),
        p2y: document.getElementById('cal-p2y'),
        meters: document.getElementById('cal-meters')
    };
    var initialCalibration = {
        p1x: calibFields.p1x ? calibFields.p1x.value : '',
        p1y: calibFields.p1y ? calibFields.p1y.value : '',
        p2x: calibFields.p2x ? calibFields.p2x.value : '',
        p2y: calibFields.p2y ? calibFields.p2y.value : '',
        meters: calibFields.meters ? calibFields.meters.value : '10',
        status: calibStatus ? calibStatus.textContent : ''
    };

    if (!image || !svg || !draftLayer || cfg.width <= 0 || cfg.height <= 0) {
        return;
    }

    var SVG_NS = 'http://www.w3.org/2000/svg';
    var mode = 'select';
    var zoom = 100;
    var zoomSteps = [50, 75, 100, 125, 150, 200, 300, 400, 500];
    var polygonPoints = [];
    var calibrationPoints = [];
    var rectState = null;
    var draftShape = null;
    var editorOpen = false;
    var selectedShapeId = null;
    var dragState = null;
    var nudgeState = null;
    var nudgeTimer = null;
    var nudgeQueued = false;
    var bulkState = null;
    var areaMoveMode = false;
    var logoDisplayMode = false;
    var ownerBorderColor = '#f59e0b';
    var contractBorderColor = '#2563eb';
    var panState = null;
    var resizeState = null;
    var resizeHandleEl = null;
    var createPoint = null;
    var createView = null;
    var newShapeView = null;
    var geometrySaving = false;
    var suppressShapeClick = false;
    var defaultHint = cfg.canManage
        ? 'Click an area to select. Drag to move the map; use Move area to reposition an area.'
        : 'Click an area for details. Drag the map to move around; use + to zoom in.';

    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }

    function toPoint(event) {
        var rect = image.getBoundingClientRect();
        if (!rect.width || !rect.height) {
            return { x: 0, y: 0 };
        }

        return {
            x: clamp((event.clientX - rect.left) / rect.width * cfg.width, 0, cfg.width),
            y: clamp((event.clientY - rect.top) / rect.height * cfg.height, 0, cfg.height)
        };
    }

    function svgElement(name, attributes) {
        var element = document.createElementNS(SVG_NS, name);
        Object.keys(attributes).forEach(function (key) {
            element.setAttribute(key, String(attributes[key]));
        });

        return element;
    }

    function metres(pixels) {
        return cfg.scale > 0 ? pixels / cfg.scale : 0;
    }

    function formatMm(pixels) {
        return cfg.scale > 0 ? metres(pixels).toFixed(1) + ' m' : '—';
    }

    function shoelace(points) {
        var sum = 0;
        for (var i = 0; i < points.length; i++) {
            var next = points[(i + 1) % points.length];
            sum += points[i].x * next.y - next.x * points[i].y;
        }

        return Math.abs(sum) / 2;
    }

    function bounds(points) {
        var minX = Infinity;
        var minY = Infinity;
        var maxX = -Infinity;
        var maxY = -Infinity;

        points.forEach(function (point) {
            minX = Math.min(minX, point.x);
            minY = Math.min(minY, point.y);
            maxX = Math.max(maxX, point.x);
            maxY = Math.max(maxY, point.y);
        });

        return { minX: minX, minY: minY, maxX: maxX, maxY: maxY, width: maxX - minX, height: maxY - minY };
    }

    function pointsToAttribute(points) {
        return points.map(function (point) {
            return point.x.toFixed(2) + ',' + point.y.toFixed(2);
        }).join(' ');
    }

    function pointsToJson(points) {
        return JSON.stringify(points.map(function (point) {
            return [Math.round(point.x * 100) / 100, Math.round(point.y * 100) / 100];
        }));
    }

    function parsePointsAttribute(value) {
        return String(value || '').trim().split(/\s+/).filter(Boolean).map(function (pair) {
            var parts = pair.split(',');
            return { x: parseFloat(parts[0]), y: parseFloat(parts[1]) };
        }).filter(function (point) {
            return isFinite(point.x) && isFinite(point.y);
        });
    }

    function setHint(message) {
        if (hint) {
            hint.textContent = message;
        }
    }

    function showToast(message, type) {
        var toast = document.createElement('div');
        toast.className = 'map-toast map-toast--' + (type === 'error' ? 'error' : 'success');
        toast.setAttribute('role', 'status');
        toast.textContent = message;
        document.body.appendChild(toast);

        window.setTimeout(function () {
            toast.classList.add('is-hiding');
            window.setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 260);
        }, 3000);
    }

    function saveGeometry(form) {
        if (!form || geometrySaving) {
            return Promise.reject(new Error('Please wait for the current update to finish.'));
        }

        geometrySaving = true;
        var action = form.getAttribute('action') || window.location.href;

        return fetch(action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).then(function (response) {
            return response.text().then(function (text) {
                var data = null;
                try {
                    data = JSON.parse(text);
                } catch (error) {
                    data = null;
                }

                if (!response.ok || !data || data.ok !== true) {
                    throw new Error(data && data.message
                        ? data.message
                        : 'The update could not be saved. Please reload and try again.');
                }

                return data;
            });
        }).finally(function () {
            geometrySaving = false;
        });
    }

    function updateShapesSummary() {
        var summary = document.getElementById('shapes-summary');
        if (!summary) {
            return;
        }

        var shapes = document.querySelectorAll('.map-shape');
        var total = 0;

        shapes.forEach(function (shape) {
            var value = parseFloat(shape.getAttribute('data-sqm'));
            if (isFinite(value)) {
                total += value;
            }
        });

        summary.textContent = shapes.length + ' drawn'
            + (cfg.scale > 0 && total > 0 ? ' · ' + total.toFixed(1) + ' m² total' : '');
    }

    function updateShapeListEntry(shape) {
        var item = document.querySelector('.shape-list__item[data-shape-select="' + shape.id + '"]');
        if (!item) {
            return;
        }

        var small = item.querySelector('.shape-list__text small');
        if (!small) {
            return;
        }

        var text = shape.dimensions || 'Not calibrated';
        if (shape.area_m2 !== null && shape.area_m2 !== undefined && isFinite(Number(shape.area_m2))) {
            text += ' · ' + Number(shape.area_m2).toFixed(1) + ' m²';
        }
        small.textContent = text;
    }

    function updateShapeDimensionData(polygon, shape) {
        if (!polygon || !shape) {
            return;
        }

        polygon.setAttribute('data-dimensions', shape.dimensions || 'Not calibrated');
        polygon.setAttribute('data-sqm', shape.area_m2 !== null && shape.area_m2 !== undefined
            ? Number(shape.area_m2).toFixed(1)
            : '');
        polygon.setAttribute('data-width-m', shape.width_m !== null && shape.width_m !== undefined
            ? Number(shape.width_m).toFixed(2)
            : '');
        polygon.setAttribute('data-height-m', shape.height_m !== null && shape.height_m !== undefined
            ? Number(shape.height_m).toFixed(2)
            : '');
    }

    function closeCreateAreaModal() {
        if (!createModal) {
            return;
        }

        createModal.hidden = true;
        document.body.classList.remove('modal-open');
        createPoint = null;
        createView = null;

        if (createForm) {
            createForm.reset();
        }
        if (createError) {
            createError.hidden = true;
            createError.textContent = '';
        }
        if (createSubmit) {
            createSubmit.disabled = true;
            createSubmit.textContent = 'Create area';
        }
    }

    function updateCreateAreaPreview() {
        if (!createPoint || !createWidthInput || !createHeightInput || !createReferenceSelect) {
            return;
        }

        var option = createReferenceSelect.selectedOptions[0] || null;
        var scale = option ? parseFloat(option.getAttribute('data-scale')) : 0;
        var referenceLabel = option ? (option.getAttribute('data-label') || option.textContent) : '';
        var width = parseFloat(createWidthInput.value);
        var height = parseFloat(createHeightInput.value);
        var hasSize = isFinite(width) && isFinite(height) && width > 0 && height > 0;

        if (createError) {
            createError.hidden = true;
            createError.textContent = '';
        }

        if (!option || !isFinite(scale) || scale <= 0) {
            if (createReferenceHint) {
                createReferenceHint.textContent = 'No reference scale yet. Open an existing area and set Width and Height, or calibrate the map first.';
            }
            if (createPixels) createPixels.textContent = '—';
            if (createBottom) createBottom.textContent = '—';
            if (createSummary) {
                createSummary.textContent = 'A reference scale is required before an area can be created.';
            }
            if (createSubmit) createSubmit.disabled = true;
            return;
        }

        if (createReferenceHint) {
            createReferenceHint.textContent = scale.toFixed(2) + ' px/m from ' + referenceLabel + '.';
        }

        if (!hasSize) {
            if (createPixels) createPixels.textContent = '—';
            if (createBottom) createBottom.textContent = '—';
            if (createSummary) {
                createSummary.textContent = 'Enter the width and height in metres, then confirm.';
            }
            if (createSubmit) createSubmit.disabled = true;
            return;
        }

        var pixelWidth = width * scale;
        var pixelHeight = height * scale;
        var bottomX = createPoint.x + pixelWidth;
        var bottomY = createPoint.y + pixelHeight;
        var outside = bottomX > cfg.width + 0.01 || bottomY > cfg.height + 0.01;

        if (createPixels) {
            createPixels.textContent = pixelWidth.toFixed(1) + ' × ' + pixelHeight.toFixed(1) + ' px';
        }
        if (createBottom) {
            createBottom.textContent = bottomX.toFixed(1) + ', ' + bottomY.toFixed(1) + ' px';
        }

        if (outside) {
            if (createError) {
                createError.textContent = 'The area would extend outside the map. Start further inside or use a smaller size.';
                createError.hidden = false;
            }
            if (createSummary) {
                createSummary.textContent = 'Choose a point further inside the map or reduce the width/height.';
            }
            if (createSubmit) createSubmit.disabled = true;
            return;
        }

        if (createSummary) {
            createSummary.textContent = 'Confirm: create a ' + width.toFixed(2) + ' × ' + height.toFixed(2)
                + ' m rectangle with its top-left corner at ' + createPoint.x.toFixed(1) + ', '
                + createPoint.y.toFixed(1) + ' px, using ' + referenceLabel + ' (' + scale.toFixed(2)
                + ' px/m). Click Create area to confirm.';
        }
        if (createSubmit) createSubmit.disabled = false;
    }

    function openCreateAreaModal(point) {
        if (!cfg.canEditAreas || !createModal || !createForm || !createPointText
            || !createWidthInput || !createHeightInput || !createReferenceSelect) {
            return;
        }

        createPoint = {
            x: clamp(point.x, 0, cfg.width),
            y: clamp(point.y, 0, cfg.height)
        };
        createView = {
            pageX: window.scrollX,
            pageY: window.scrollY,
            mapLeft: viewport ? viewport.scrollLeft : 0,
            mapTop: viewport ? viewport.scrollTop : 0
        };

        createForm.reset();
        createPointText.textContent = createPoint.x.toFixed(1) + ', ' + createPoint.y.toFixed(1) + ' px';
        if (createXInput) createXInput.value = String(createPoint.x);
        if (createYInput) createYInput.value = String(createPoint.y);
        if (createError) {
            createError.hidden = true;
            createError.textContent = '';
        }

        createReferenceSelect.innerHTML = '';
        var firstOption = null;

        document.querySelectorAll('.map-shape').forEach(function (polygon) {
            var widthM = parseFloat(polygon.getAttribute('data-width-m'));
            var heightM = parseFloat(polygon.getAttribute('data-height-m'));
            if (!isFinite(widthM) || !isFinite(heightM) || widthM <= 0 || heightM <= 0) {
                return;
            }

            var points = parsePointsAttribute(polygon.getAttribute('points'));
            if (points.length < 3) {
                return;
            }

            var box = bounds(points);
            if (box.width <= 0 || box.height <= 0) {
                return;
            }

            var scale = ((box.width / widthM) + (box.height / heightM)) / 2;
            if (!isFinite(scale) || scale <= 0) {
                return;
            }

            var label = polygon.getAttribute('data-label') || 'Area';
            var option = document.createElement('option');
            option.value = polygon.getAttribute('data-shape-id') || '';
            option.textContent = label + ' — ' + scale.toFixed(2) + ' px/m';
            option.setAttribute('data-scale', String(scale));
            option.setAttribute('data-label', label);
            createReferenceSelect.appendChild(option);
            firstOption = firstOption || option;
        });

        if (cfg.scale > 0) {
            var mapOption = document.createElement('option');
            mapOption.value = '0';
            mapOption.textContent = 'Map calibration — ' + cfg.scale.toFixed(2) + ' px/m';
            mapOption.setAttribute('data-scale', String(cfg.scale));
            mapOption.setAttribute('data-label', 'map calibration');
            createReferenceSelect.appendChild(mapOption);
            firstOption = firstOption || mapOption;
        }

        if (!firstOption) {
            var emptyOption = document.createElement('option');
            emptyOption.value = '';
            emptyOption.textContent = 'No reference available';
            createReferenceSelect.appendChild(emptyOption);
            createReferenceSelect.value = '';
            createReferenceSelect.disabled = true;
        } else {
            createReferenceSelect.disabled = false;
            createReferenceSelect.value = firstOption.value;
        }

        createWidthInput.value = '';
        createHeightInput.value = '';
        if (createPixels) createPixels.textContent = '—';
        if (createBottom) createBottom.textContent = '—';
        if (createSubmit) {
            createSubmit.disabled = true;
            createSubmit.textContent = 'Create area';
        }

        createModal.hidden = false;
        document.body.classList.add('modal-open');
        updateCreateAreaPreview();

        if (createWidthInput) {
            createWidthInput.focus();
        }
    }

    function ensureShapeList() {
        var list = document.getElementById('shape-list');
        if (list) {
            var empty = list.querySelector('.map-filmstrip__empty');
            if (empty) {
                empty.remove();
            }
            return list;
        }

        var filmstrip = document.querySelector('.area-toolbar');
        if (!filmstrip) {
            return null;
        }

        list = document.createElement('div');
        list.id = 'shape-list';
        list.className = 'shape-list area-toolbar__track';
        filmstrip.appendChild(list);
        return list;
    }

    function shapeOwnerName(shape) {
        return String(shape.renter_company_en || shape.renter_company_th || '').trim();
    }

    function shapeOwnerLogoUrl(shape) {
        return String(shape.renter_logo_url || '').trim();
    }

    function shapeStrokeColor(color) {
        return String(color || '#ffffff').toLowerCase() === '#ffffff' ? '#94a3b8' : String(color || '#94a3b8');
    }

    function shapeHasOwner(polygon) {
        return (polygon.getAttribute('data-renter-id') || '0') !== '0';
    }

    function shapeHasContract(polygon) {
        return (polygon.getAttribute('data-has-contract') || '0') === '1';
    }

    // A contract is the most specific state, so it wins over an owner colour.
    function shapeStrokeFor(polygon) {
        var color = polygon.getAttribute('data-color') || '#ffffff';
        if (shapeHasContract(polygon)) {
            return contractBorderColor;
        }
        if (shapeHasOwner(polygon)) {
            return ownerBorderColor;
        }

        return shapeStrokeColor(color);
    }

    function refreshShapeStrokes() {
        document.querySelectorAll('.map-shape').forEach(function (polygon) {
            polygon.setAttribute('stroke', shapeStrokeFor(polygon));
        });
    }

    function applyOwnerBorderColor(value, remember) {
        if (!/^#[0-9a-f]{6}$/i.test(value)) {
            return;
        }

        ownerBorderColor = value.toLowerCase();
        if (ownerColorInput) {
            ownerColorInput.value = ownerBorderColor;
        }
        refreshShapeStrokes();

        if (remember) {
            try {
                window.localStorage.setItem(
                    'asm.floorplan.ownerColor.' + (app.getAttribute('data-plan-id') || 'default'),
                    ownerBorderColor
                );
            } catch (error) {
                /* localStorage can be unavailable */
            }
            setHint('Owner area border colour updated.');
        }
    }

    function applyContractBorderColor(value, remember) {
        if (!/^#[0-9a-f]{6}$/i.test(value)) {
            return;
        }

        contractBorderColor = value.toLowerCase();
        if (contractColorInput) {
            contractColorInput.value = contractBorderColor;
        }
        refreshShapeStrokes();

        if (remember) {
            try {
                window.localStorage.setItem(
                    'asm.floorplan.contractColor.' + (app.getAttribute('data-plan-id') || 'default'),
                    contractBorderColor
                );
            } catch (error) {
                /* localStorage can be unavailable */
            }
            setHint('Contract area border colour updated.');
        }
    }

    function wrapSvgText(value, maxChars, maxLines) {
        var text = String(value || '').trim();
        if (text === '') {
            return [];
        }

        maxChars = Math.max(3, maxChars);
        var words = text.split(/\s+/);
        var lines = [];
        var line = '';

        words.forEach(function (word) {
            var candidate = line === '' ? word : line + ' ' + word;
            if (candidate.length <= maxChars) {
                line = candidate;
                return;
            }

            if (line !== '') {
                lines.push(line);
                line = '';
            }

            while (word.length > maxChars) {
                lines.push(word.slice(0, maxChars));
                word = word.slice(maxChars);
            }
            line = word;
        });

        if (line !== '') {
            lines.push(line);
        }

        if (lines.length > maxLines) {
            lines = lines.slice(0, maxLines);
            lines[maxLines - 1] = lines[maxLines - 1].slice(0, Math.max(1, maxChars - 1)).trimEnd() + '…';
        }

        return lines.filter(function (value) { return value !== ''; });
    }

    function renderShapeLabels(group, label, ownerName, ownerLogoUrl, dimensionText, box) {
        if (!group) {
            return;
        }

        var labelElement = group.querySelector('.map-shape__label');
        var ownerElement = group.querySelector('.map-shape__owner, .map-shape__dimension');
        var ownerLogoElement = group.querySelector('.map-shape__owner-logo');
        var labelBase = Math.max(16, Math.min(44, Math.round(cfg.width * 0.016)));
        // Labels always render; only slivers too small to hold a letter are skipped.
        var showLabel = box.width >= 16 && box.height >= 12;
        // Owner name, dimensions and owner logo need a little more room to stay legible.
        var showSecondary = showLabel && box.width >= 80 && box.height >= 45;
        var labelText = String(label || 'Area').toLocaleUpperCase();
        // Shrink the font so the longest word still fits, instead of chopping it.
        var longestWord = labelText.split(/\s+/).reduce(function (longest, word) {
            return Math.max(longest, word.length);
        }, 1);
        var fontFit = (box.width * 0.84) / Math.max(1, longestWord * 0.60);
        var fontSize = showLabel
            ? Math.max(6, Math.min(labelBase, Math.round(box.height * 0.30), Math.floor(fontFit)))
            : 0;

        if (fontSize <= 0) {
            if (labelElement) {
                labelElement.remove();
            }
            if (ownerElement) {
                ownerElement.remove();
            }
            if (ownerLogoElement) {
                ownerLogoElement.remove();
            }
            group.classList.remove('has-owner-logo');
            return;
        }

        var ownerFont = Math.max(10, Math.round(fontSize * 0.46));
        var labelChars = Math.max(3, Math.floor((box.width * 0.84) / Math.max(1, fontSize * 0.60)));
        var ownerChars = Math.max(3, Math.floor((box.width * 0.84) / Math.max(1, ownerFont * 0.60)));
        if (longestWord * fontSize * 0.60 <= box.width * 0.90) {
            labelChars = Math.max(labelChars, longestWord);
        }
        var labelLines = wrapSvgText(labelText, labelChars, 2);
        var secondaryName = showSecondary ? (ownerName !== '' ? ownerName : String(dimensionText || '').trim()) : '';
        if (secondaryName === 'Not calibrated') {
            secondaryName = '';
        }
        var ownerLines = secondaryName !== '' ? wrapSvgText(secondaryName, ownerChars, 2) : [];
        var labelLineHeight = fontSize * 1.08;
        var ownerLineHeight = ownerFont * 1.12;
        var showLogo = showSecondary
            && logoDisplayMode
            && ownerLogoUrl !== ''
            && box.width >= 140
            && box.height >= 90;
        var logoSize = showLogo
            ? Math.max(64, Math.min(360, box.width * 0.45, box.height * 0.55))
            : 0;
        var ownerGap = (ownerLines.length > 0 || showLogo) ? fontSize * 0.12 : 0;
        var labelBlockHeight = labelLines.length * labelLineHeight;
        var ownerBlockHeight = showLogo ? logoSize + 2 : ownerLines.length * ownerLineHeight;
        var centerX = (box.minX + box.maxX) / 2;
        var centerY = (box.minY + box.maxY) / 2;
        var labelTop = centerY - ((labelBlockHeight + ownerGap + ownerBlockHeight) / 2);
        var labelStartY = labelTop + (labelLineHeight / 2);
        var ownerTop = labelTop + labelBlockHeight + ownerGap;
        var ownerStartY = ownerTop + (ownerLineHeight / 2);

        group.classList.toggle('has-owner-logo', logoSize > 0);

        function fillTextElement(element, lines, startY, lineHeight) {
            while (element.firstChild) {
                element.removeChild(element.firstChild);
            }
            element.setAttribute('x', centerX.toFixed(2));
            element.setAttribute('y', startY.toFixed(2));
            element.setAttribute('text-anchor', 'middle');
            element.setAttribute('dominant-baseline', 'middle');
            lines.forEach(function (line, index) {
                var tspan = svgElement('tspan', {
                    x: centerX.toFixed(2),
                    dy: index === 0 ? '0' : lineHeight.toFixed(2)
                });
                tspan.textContent = line;
                element.appendChild(tspan);
            });
        }

        if (!labelElement) {
            labelElement = svgElement('text', {
                'class': 'map-shape__label',
                'text-anchor': 'middle',
                'dominant-baseline': 'middle'
            });
            group.appendChild(labelElement);
        }
        labelElement.setAttribute('font-size', String(fontSize));
        fillTextElement(labelElement, labelLines, labelStartY, labelLineHeight);

        if (ownerLines.length > 0) {
            if (!ownerElement) {
                ownerElement = svgElement('text', {
                    'text-anchor': 'middle',
                    'dominant-baseline': 'middle'
                });
                group.appendChild(ownerElement);
            }
            ownerElement.setAttribute('class', ownerName !== '' ? 'map-shape__owner' : 'map-shape__dimension');
            ownerElement.setAttribute('font-size', String(ownerFont));
            fillTextElement(ownerElement, ownerLines, ownerStartY, ownerLineHeight);
        } else if (ownerElement) {
            ownerElement.remove();
        }

        if (logoSize > 0) {
            var logoX = centerX - logoSize / 2;
            var logoY = ownerTop + ((ownerBlockHeight - logoSize) / 2);

            if (!ownerLogoElement) {
                ownerLogoElement = svgElement('image', {
                    'class': 'map-shape__owner-logo',
                    preserveAspectRatio: 'xMidYMid meet'
                });
                group.appendChild(ownerLogoElement);
            }
            ownerLogoElement.setAttribute('href', ownerLogoUrl);
            ownerLogoElement.setAttribute('x', logoX.toFixed(2));
            ownerLogoElement.setAttribute('y', logoY.toFixed(2));
            ownerLogoElement.setAttribute('width', logoSize.toFixed(2));
            ownerLogoElement.setAttribute('height', logoSize.toFixed(2));
        } else if (ownerLogoElement) {
            ownerLogoElement.remove();
        }
    }

    function addCreatedShape(shape) {
        if (!shape || !Array.isArray(shape.points) || shape.points.length < 3 || !svg || !draftLayer) {
            return;
        }

        var color = shape.color || '#ffffff';
        var points = shape.points.map(function (point) {
            return { x: Number(point[0]), y: Number(point[1]) };
        });
        var box = bounds(points);
        var dimensions = shape.dimensions || 'Not calibrated';
        var area = shape.area_m2 !== null && shape.area_m2 !== undefined
            ? Number(shape.area_m2).toFixed(1)
            : '';
        var widthM = shape.width_m !== null && shape.width_m !== undefined
            ? Number(shape.width_m).toFixed(2)
            : '';
        var heightM = shape.height_m !== null && shape.height_m !== undefined
            ? Number(shape.height_m).toFixed(2)
            : '';
        var measuredWidth = cfg.scale > 0 ? (box.width / cfg.scale).toFixed(2) : '';
        var measuredHeight = cfg.scale > 0 ? (box.height / cfg.scale).toFixed(2) : '';
        var label = String(shape.label || 'Area').toLocaleUpperCase();
        var areaId = shape.area_id !== null && shape.area_id !== undefined && shape.area_id !== ''
            ? String(shape.area_id)
            : '0';
        var areaName = shape.area_name || '';
        var areaCode = shape.area_code || '';
        var areaLocation = shape.area_location || '';
        var areaCapacity = shape.area_capacity !== null && shape.area_capacity !== undefined
            ? String(shape.area_capacity)
            : '';
        var areaActive = shape.area_active !== null && shape.area_active !== undefined
            ? String(shape.area_active)
            : '0';
        var notes = shape.notes || '';
        var renterId = shape.customer_registration_id !== null && shape.customer_registration_id !== undefined
            ? String(shape.customer_registration_id)
            : '0';
        var ownerName = shapeOwnerName(shape);
        var accessibleLabel = label + (areaName ? ' — ' + areaName : '');

        var group = document.createElementNS(SVG_NS, 'g');
        group.setAttribute('class', 'map-shape-group');

        var polygon = svgElement('polygon', {
            'class': 'map-shape',
            points: pointsToAttribute(points),
            fill: '#ffffff',
            'fill-opacity': '1',
            stroke: renterId !== '0' ? ownerBorderColor : shapeStrokeColor(color),
            'stroke-width': '2',
            'vector-effect': 'non-scaling-stroke',
            tabindex: '0',
            role: 'button',
            'aria-label': accessibleLabel,
            'data-shape-id': String(shape.id),
            'data-label': label,
            'data-color': color,
            'data-area-id': areaId,
            'data-area-name': areaName,
            'data-area-code': areaCode,
            'data-area-location': areaLocation,
            'data-area-capacity': areaCapacity,
            'data-area-active': areaActive,
            'data-dimensions': dimensions,
            'data-sqm': area,
            'data-width-m': widthM,
            'data-height-m': heightM,
            'data-measured-width': measuredWidth,
            'data-measured-height': measuredHeight,
            'data-notes': notes,
            'data-renter-id': renterId,
            'data-has-contract': '0',
            'data-renter-name': ownerName,
            'data-renter-logo-url': shapeOwnerLogoUrl(shape),
            'data-shape-type': shape.shape_type || 'rect'
        });
        group.appendChild(polygon);

        renderShapeLabels(group, label, ownerName, shapeOwnerLogoUrl(shape), dimensions, box);

        svg.insertBefore(group, draftLayer);
        bindShapeInteractions(polygon);

        var list = ensureShapeList();
        if (list) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'shape-list__item';
            button.setAttribute('data-shape-select', String(shape.id));

            var swatch = document.createElement('span');
            swatch.className = 'shape-swatch';
            swatch.style.setProperty('--shape-color', color);

            var text = document.createElement('span');
            text.className = 'shape-list__text';
            var strong = document.createElement('strong');
            strong.textContent = label;
            var small = document.createElement('small');
            small.textContent = dimensions + (area !== '' ? ' · ' + area + ' m²' : '');
            text.appendChild(strong);
            text.appendChild(small);
            if (ownerName !== '') {
                var ownerSmall = document.createElement('small');
                ownerSmall.className = 'shape-list__owner';
                ownerSmall.textContent = 'Owner: ' + ownerName;
                text.appendChild(ownerSmall);
            }

            button.appendChild(swatch);
            button.appendChild(text);
            list.appendChild(button);
            bindShapeListButton(button);
            if (button.scrollIntoView) {
                button.scrollIntoView({ behavior: 'smooth', inline: 'end', block: 'nearest' });
            }
        }

        updateShapesSummary();
    }

    function handleCreateAreaSubmit(event) {
        if (!createForm || !createPoint) {
            return;
        }

        event.preventDefault();
        updateCreateAreaPreview();

        if (!createSubmit || createSubmit.disabled) {
            return;
        }

        if (createError) {
            createError.hidden = true;
            createError.textContent = '';
        }

        createSubmit.disabled = true;
        createSubmit.textContent = 'Creating…';

        saveGeometry(createForm).then(function (data) {
            var shape = data.shape;
            if (!shape) {
                throw new Error('The area was created but the response was incomplete.');
            }

            var view = createView || {
                pageX: window.scrollX,
                pageY: window.scrollY,
                mapLeft: viewport ? viewport.scrollLeft : 0,
                mapTop: viewport ? viewport.scrollTop : 0
            };

            closeCreateAreaModal();
            addCreatedShape(shape);
            selectShape(String(shape.id), { keepScroll: true });

            if (viewport) {
                viewport.scrollLeft = view.mapLeft;
                viewport.scrollTop = view.mapTop;
            }
            window.scrollTo(view.pageX, view.pageY);
            createView = null;

            var createdMessage = 'Area created'
                + (shape.dimensions ? ' — ' + shape.dimensions : '')
                + (shape.area_m2 !== null && shape.area_m2 !== undefined
                    ? ' · ' + Number(shape.area_m2).toFixed(2) + ' m²'
                    : '');
            showToast(createdMessage);
            setHint(createdMessage + '. Edit its name or properties.');
        }).catch(function (error) {
            if (createSubmit) {
                createSubmit.disabled = false;
                createSubmit.textContent = 'Create area';
            }
            if (createError) {
                createError.textContent = error.message || 'The area could not be created. Please try again.';
                createError.hidden = false;
            }
            setHint('Area not created.');
        });
    }

    function saveNewShape() {
        if (!shapeForm || !actionInput || actionInput.value !== 'save_shape' || geometrySaving) {
            return;
        }

        var view = newShapeView || {
            pageX: window.scrollX,
            pageY: window.scrollY,
            mapLeft: viewport ? viewport.scrollLeft : 0,
            mapTop: viewport ? viewport.scrollTop : 0
        };
        var label = submitButton ? submitButton.textContent : 'Save area';

        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Saving…';
        }
        setHint('Saving area…');

        saveGeometry(shapeForm).then(function (data) {
            var shape = data.shape;
            if (!shape) {
                throw new Error('The area was created but the response was incomplete.');
            }

            clearDraftLayers();
            draftShape = null;
            hideEditorPanel();
            clearSelection();
            addCreatedShape(shape);

            if (viewport) {
                viewport.scrollLeft = view.mapLeft;
                viewport.scrollTop = view.mapTop;
            }
            window.scrollTo(view.pageX, view.pageY);
            newShapeView = null;

            var createdMessage = 'Area created'
                + (shape.dimensions ? ' — ' + shape.dimensions : '')
                + (shape.area_m2 !== null && shape.area_m2 !== undefined
                    ? ' · ' + Number(shape.area_m2).toFixed(2) + ' m²'
                    : '');
            showToast(createdMessage);
            setHint(createdMessage + '.');
        }).catch(function (error) {
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = label;
            }
            showToast(error.message || 'The area could not be saved.', 'error');
            setHint('Area not saved.');
        });
    }

    function applyUpdatedShape(shape) {
        if (!shape || !Array.isArray(shape.points)) {
            return;
        }

        var polygon = document.querySelector('.map-shape[data-shape-id="' + shape.id + '"]');
        if (!polygon) {
            return;
        }

        var points = shape.points.map(function (point) {
            return { x: Number(point[0]), y: Number(point[1]) };
        });
        var box = bounds(points);
        var label = String(shape.label || polygon.getAttribute('data-label') || 'Area').toLocaleUpperCase();
        var color = shape.color || '#ffffff';
        var dimensions = shape.dimensions || 'Not calibrated';
        var area = shape.area_m2 !== null && shape.area_m2 !== undefined
            ? Number(shape.area_m2).toFixed(1)
            : '';
        var widthM = shape.width_m !== null && shape.width_m !== undefined
            ? Number(shape.width_m).toFixed(2)
            : '';
        var heightM = shape.height_m !== null && shape.height_m !== undefined
            ? Number(shape.height_m).toFixed(2)
            : '';
        var measuredWidth = cfg.scale > 0 ? (box.width / cfg.scale).toFixed(2) : '';
        var measuredHeight = cfg.scale > 0 ? (box.height / cfg.scale).toFixed(2) : '';
        var areaId = shape.area_id !== null && shape.area_id !== undefined && shape.area_id !== ''
            ? String(shape.area_id)
            : '0';
        var areaName = shape.area_name || '';
        var areaCode = shape.area_code || '';
        var areaLocation = shape.area_location || '';
        var areaCapacity = shape.area_capacity !== null && shape.area_capacity !== undefined
            ? String(shape.area_capacity)
            : '';
        var areaActive = shape.area_active !== null && shape.area_active !== undefined
            ? String(shape.area_active)
            : '0';
        var notes = shape.notes || '';
        var renterId = shape.customer_registration_id !== null && shape.customer_registration_id !== undefined
            ? String(shape.customer_registration_id)
            : (polygon.getAttribute('data-renter-id') || '0');
        var ownerName = shapeOwnerName(shape);
        var accessibleLabel = label + (areaName ? ' — ' + areaName : '');

        polygon.setAttribute('points', pointsToAttribute(points));
        polygon.setAttribute('fill', '#ffffff');
        polygon.setAttribute('fill-opacity', '1');
        polygon.setAttribute('stroke', shapeHasContract(polygon)
            ? contractBorderColor
            : (renterId !== '0' ? ownerBorderColor : shapeStrokeColor(color)));
        polygon.setAttribute('aria-label', accessibleLabel);
        polygon.setAttribute('data-label', label);
        polygon.setAttribute('data-color', color);
        polygon.setAttribute('data-area-id', areaId);
        polygon.setAttribute('data-area-name', areaName);
        polygon.setAttribute('data-area-code', areaCode);
        polygon.setAttribute('data-area-location', areaLocation);
        polygon.setAttribute('data-area-capacity', areaCapacity);
        polygon.setAttribute('data-area-active', areaActive);
        polygon.setAttribute('data-dimensions', dimensions);
        polygon.setAttribute('data-sqm', area);
        polygon.setAttribute('data-width-m', widthM);
        polygon.setAttribute('data-height-m', heightM);
        polygon.setAttribute('data-measured-width', measuredWidth);
        polygon.setAttribute('data-measured-height', measuredHeight);
        polygon.setAttribute('data-notes', notes);
        polygon.setAttribute('data-renter-id', renterId);
        polygon.setAttribute('data-renter-name', ownerName);
        polygon.setAttribute('data-renter-logo-url', shapeOwnerLogoUrl(shape));
        polygon.setAttribute('data-shape-type', shape.shape_type || 'rect');

        var group = polygon.closest('.map-shape-group');
        if (group) {
            renderShapeLabels(group, label, ownerName, shapeOwnerLogoUrl(shape), dimensions, box);
        }

        var item = document.querySelector('.shape-list__item[data-shape-select="' + shape.id + '"]');
        if (item) {
            var strong = item.querySelector('strong');
            var small = item.querySelector('small');
            var swatch = item.querySelector('.shape-swatch');

            if (strong) {
                strong.textContent = label;
            }
            if (small) {
                small.textContent = dimensions + (area !== '' ? ' · ' + area + ' m²' : '');
            }
            var ownerSmall = item.querySelector('.shape-list__owner');
            if (ownerName !== '') {
                if (!ownerSmall) {
                    ownerSmall = document.createElement('small');
                    ownerSmall.className = 'shape-list__owner';
                    var textWrap = item.querySelector('.shape-list__text');
                    if (textWrap) {
                        textWrap.appendChild(ownerSmall);
                    }
                }
                ownerSmall.textContent = 'Owner: ' + ownerName;
            } else if (ownerSmall) {
                ownerSmall.remove();
            }
            if (swatch) {
                swatch.style.setProperty('--shape-color', color);
            }
        }

        if (labelInput) {
            labelInput.value = label;
        }
        if (colorInput) {
            colorInput.value = color;
        }
        if (colorValue) {
            colorValue.textContent = color;
        }
        if (notesInput) {
            notesInput.value = notes;
        }
        if (widthInput) {
            widthInput.value = widthM;
        }
        if (heightInput) {
            heightInput.value = heightM;
        }
        if (metricSize) {
            metricSize.textContent = dimensions;
        }
        if (metricArea) {
            metricArea.textContent = area !== '' ? area + ' m²' : '—';
        }
        if (metrics) {
            metrics.hidden = false;
        }
        if (useMeasuredButton) {
            useMeasuredButton.hidden = cfg.scale <= 0;
        }
        showResizeHandle(points);
        updateDimensionPreview();
        updateShapesSummary();
    }

    function saveExistingShape() {
        if (!shapeForm || !actionInput || actionInput.value !== 'update_shape' || geometrySaving) {
            return;
        }

        var label = submitButton ? submitButton.textContent : 'Save changes';

        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Saving…';
        }
        setHint('Saving changes…');

        saveGeometry(shapeForm).then(function (data) {
            var shape = data.shape;
            if (!shape) {
                throw new Error('The area was saved but the response was incomplete.');
            }

            applyUpdatedShape(shape);

            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = 'Save changes';
            }

            var areaText = shape.area_m2 !== null && shape.area_m2 !== undefined
                ? ' · ' + Number(shape.area_m2).toFixed(2) + ' m²'
                : '';
            var message = 'Update complete — ' + (shape.dimensions || 'area saved') + areaText;
            if (cfg.scale <= 0 && shape.width_m !== null && shape.width_m !== undefined) {
                message += '. Calibrate the map to apply this to the outline.';
            }

            showToast(message);
            setHint(message);
        }).catch(function (error) {
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = label;
            }
            showToast(error.message || 'The area could not be saved.', 'error');
            setHint('Area not saved.');
        });
    }

    function refreshShapeLabels() {
        document.querySelectorAll('.map-shape').forEach(function (polygon) {
            var group = polygon.closest('.map-shape-group');
            if (!group) {
                return;
            }
            var points = parsePointsAttribute(polygon.getAttribute('points'));
            if (points.length < 3) {
                return;
            }
            renderShapeLabels(
                group,
                polygon.getAttribute('data-label') || '',
                polygon.getAttribute('data-renter-name') || '',
                polygon.getAttribute('data-renter-logo-url') || '',
                polygon.getAttribute('data-dimensions') || '',
                bounds(points)
            );
        });
    }

    function setLogoMode(enabled, remember) {
        var active = !!enabled;
        logoDisplayMode = active;
        app.classList.toggle('is-logo-mode', active);
        if (logoToggle) {
            logoToggle.checked = active;
        }

        refreshShapeLabels();

        if (remember) {
            try {
                window.localStorage.setItem(
                    'asm.floorplan.logos.' + (app.getAttribute('data-plan-id') || 'default'),
                    active ? '1' : '0'
                );
            } catch (error) {
                /* localStorage can be unavailable */
            }
            setHint(active
                ? 'Showing owner logos on assigned areas.'
                : 'Showing owner names on assigned areas.');
        }
    }

    function setBackgroundVisible(visible, remember) {
        if (!stage) {
            return;
        }

        stage.classList.toggle('no-background', !visible);

        var sidePanels = Array.prototype.slice.call(document.querySelectorAll('.floorplan-side details.map-panel'));

    function openMapSettingsPanel() {
        if (!mapSettingsModal) {
            return;
        }

        mapSettingsLastFocus = document.activeElement;
        mapSettingsModal.hidden = false;
        document.body.classList.add('modal-open');
        mapSettingsOpeners.forEach(function (button) {
            button.setAttribute('aria-expanded', 'true');
        });

        var mapPanel = document.getElementById('map-settings');
        if (mapPanel) {
            mapPanel.open = true;
        }
        var settings = mapPanel ? mapPanel.querySelector('details.map-settings') : null;
        if (settings) {
            settings.open = true;
        }

        var closeButton = mapSettingsModal.querySelector('.icon-btn[data-map-settings-close]');
        if (closeButton) {
            closeButton.focus();
        }
    }

    function closeMapSettingsPanel() {
        if (!mapSettingsModal) {
            return;
        }

        mapSettingsModal.hidden = true;
        document.body.classList.remove('modal-open');
        mapSettingsOpeners.forEach(function (button) {
            button.setAttribute('aria-expanded', 'false');
        });

        if (mapSettingsLastFocus && typeof mapSettingsLastFocus.focus === 'function') {
            mapSettingsLastFocus.focus();
        }
    }

    mapSettingsOpeners.forEach(function (button) {
        button.addEventListener('click', openMapSettingsPanel);
    });
    mapSettingsClosers.forEach(function (button) {
        button.addEventListener('click', closeMapSettingsPanel);
    });

    sidePanels.forEach(function (panel) {
        panel.addEventListener('toggle', function () {
            if (!panel.open) {
                if (panel === editor) {
                    hideEditorPanel();
                }
                return;
            }

            sidePanels.forEach(function (other) {
                if (other !== panel && other.open) {
                    other.open = false;
                }
            });

            if (panel !== editor && editor && !editor.hidden && editor.open) {
                editor.open = false;
                hideEditorPanel();
            }
        });
    });

    var initiallyOpenPanels = sidePanels.filter(function (panel) {
        return panel.open;
    });
    initiallyOpenPanels.slice(1).forEach(function (panel) {
        panel.open = false;
    });

    if (window.location.hash === '#map-settings') {
        openMapSettingsPanel();
    }
    window.addEventListener('hashchange', function () {
        if (window.location.hash === '#map-settings') {
            openMapSettingsPanel();
        }
    });

    if (backgroundToggle) {
            backgroundToggle.checked = visible;
        }

        if (remember) {
            try {
                window.localStorage.setItem(
                    'asm.floorplan.background.' + (app.getAttribute('data-plan-id') || 'default'),
                    visible ? '1' : '0'
                );
            } catch (error) {
                /* localStorage may be unavailable */
            }
        }
    }

    function resetReadout() {
        if (readout) {
            readout.textContent = cfg.scale > 0
                ? cfg.scale.toFixed(2) + ' px/m'
                : 'Scale not calibrated';
        }
    }

    function updateReadout(point) {
        if (!readout || !point) {
            return;
        }

        if (cfg.scale > 0) {
            readout.textContent = metres(point.x).toFixed(1) + ' m, ' + metres(point.y).toFixed(1) + ' m';
        } else {
            readout.textContent = Math.round(point.x) + ', ' + Math.round(point.y) + ' px';
        }
    }

    function clearDraftLayers() {
        while (draftLayer.firstChild) {
            draftLayer.removeChild(draftLayer.firstChild);
        }
    }

    function hideEditorPanel() {
        if (editor) {
            editor.open = false;
            editor.hidden = true;
        }
        if (splitActions) {
            splitActions.hidden = true;
        }
        if (renterLock) {
            renterLock.hidden = true;
        }
        if (selectedShapeId) {
            var openPolygon = document.querySelector('.map-shape[data-shape-id="' + selectedShapeId + '"]');
            if (openPolygon && (openPolygon.getAttribute('data-renter-id') || '0') !== '0') {
                openPolygon.classList.remove('is-draggable');
            }
        }
        if (viewerPanel) {
            viewerPanel.hidden = true;
        }
        hideResizeHandle();
        if (dimensionPreview) {
            dimensionPreview.hidden = true;
            dimensionPreview.classList.remove('is-error');
        }
        editorOpen = false;
        updateSidePanelIdle();
    }

    function updateSidePanelIdle() {
        if (!app) {
            return;
        }

        var active = editorOpen || (viewerPanel && !viewerPanel.hidden);
        app.classList.toggle('is-side-idle', !active);
    }

    function clearSelection() {
        selectedShapeId = null;
        document.querySelectorAll('.map-shape.is-selected').forEach(function (shape) {
            shape.classList.remove('is-selected');
        });
        document.querySelectorAll('.shape-list__item.is-selected').forEach(function (item) {
            item.classList.remove('is-selected');
        });
    }

    function updateToolButtons() {
        var canCancel = ['rect', 'polygon', 'calibrate', 'move-all'].indexOf(mode) !== -1;
        if (cancelButton) {
            cancelButton.hidden = !canCancel;
        }
        if (finishButton) {
            finishButton.hidden = mode !== 'polygon' || polygonPoints.length < 3;
        }

        modeButtons.forEach(function (button) {
            var active = button.getAttribute('data-map-mode') === mode;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        var drawingMode = mode === 'rect' || mode === 'polygon' || mode === 'calibrate';
        svg.classList.toggle('is-drawing', drawingMode);
        svg.classList.toggle('is-aligning', mode === 'move-all');
    }

    function setMode(next) {
        if (!cfg.canManage && next !== 'select') {
            return;
        }
        if (cfg.canManage && !cfg.canEditAreas && ['rect', 'polygon', 'move-all'].indexOf(next) !== -1) {
            setHint('Calibrate the floor plan before adding or editing areas.');
            return;
        }
        if (next === 'polygon') {
            setHint('Polygon drawing is disabled. Use Create Area to draw an area.');
            return;
        }
        if (next === 'move-all'
            && document.querySelector('.map-shape[data-renter-id]:not([data-renter-id="0"])')) {
            setHint('Some areas have an assigned owner. Unassign them before using Align all.');
            return;
        }
        if (editorOpen) {
            return;
        }

        disableAreaMoveMode();
        hideResizeHandle();
        if (next === 'move-all' && document.querySelectorAll('.map-shape').length === 0) {
            setHint('Draw at least one area before aligning.');
            return;
        }

        mode = next;
        clearDraftLayers();
        polygonPoints = [];
        rectState = null;
        draftShape = null;

        if (next !== 'calibrate') {
            resetCalibrationDraft();
        }

        updateToolButtons();
        resetReadout();

        if (next === 'calibrate') {
            openMapSettingsPanel();
            setHint('Click the two ends of a known distance on the map.');
        } else if (next === 'rect') {
            setHint('Drag over the map to create the area, then name it.');
        } else if (next === 'polygon') {
            setHint('Click to add points. Double-click or press “Finish shape” to close the polygon.');
        } else if (next === 'move-all') {
            var count = document.querySelectorAll('.map-shape').length;
            setHint('Drag the map to move all ' + count + ' areas together. Release to save.');
        } else {
            setHint(defaultHint);
        }
    }

    function hasCalibrationPoints() {
        return !!(calibFields.p1x && calibFields.p1y && calibFields.p2x && calibFields.p2y
            && calibFields.p1x.value !== '' && calibFields.p1y.value !== ''
            && calibFields.p2x.value !== '' && calibFields.p2y.value !== '');
    }

    function updateCalibrationPreview() {
        if (!calibPreview) {
            return;
        }

        var meters = calibFields.meters ? parseFloat(calibFields.meters.value) : NaN;
        if (!hasCalibrationPoints() || !isFinite(meters) || meters <= 0) {
            calibPreview.textContent = '';
            return;
        }

        var pixels = Math.hypot(
            parseFloat(calibFields.p2x.value) - parseFloat(calibFields.p1x.value),
            parseFloat(calibFields.p2y.value) - parseFloat(calibFields.p1y.value)
        );

        if (!isFinite(pixels) || pixels <= 0) {
            calibPreview.textContent = '';
            return;
        }

        calibPreview.textContent = Math.round(pixels) + ' px ÷ '
            + meters.toFixed(2) + ' m = '
            + (pixels / meters).toFixed(2) + ' px/m';
    }

    function restoreInitialCalibration() {
        if (calibFields.p1x) {
            calibFields.p1x.value = initialCalibration.p1x;
            calibFields.p1y.value = initialCalibration.p1y;
            calibFields.p2x.value = initialCalibration.p2x;
            calibFields.p2y.value = initialCalibration.p2y;
        }
        if (calibFields.meters) {
            calibFields.meters.value = initialCalibration.meters;
        }
        if (calibSave) {
            calibSave.disabled = !hasCalibrationPoints();
        }
        if (calibStatus) {
            calibStatus.textContent = hasCalibrationPoints()
                ? initialCalibration.status
                : 'Choose Calibrate, then click the two ends of a known distance on the map.';
        }
        updateCalibrationPreview();
    }

    function resetCalibrationDraft() {
        calibrationPoints = [];
        restoreInitialCalibration();
    }

    function drawCalibrationDraft() {
        clearDraftLayers();

        if (calibrationPoints.length === 0) {
            return;
        }

        var layer = svgElement('g', { 'class': 'calibration-mark calibration-mark--draft' });
        calibrationPoints.forEach(function (point) {
            layer.appendChild(svgElement('circle', {
                cx: point.x,
                cy: point.y,
                r: 5,
                'class': 'calibration-point',
                'vector-effect': 'non-scaling-stroke'
            }));
        });

        if (calibrationPoints.length === 2) {
            layer.appendChild(svgElement('line', {
                x1: calibrationPoints[0].x,
                y1: calibrationPoints[0].y,
                x2: calibrationPoints[1].x,
                y2: calibrationPoints[1].y,
                'class': 'calibration-line',
                'vector-effect': 'non-scaling-stroke'
            }));

            var midpoint = {
                x: (calibrationPoints[0].x + calibrationPoints[1].x) / 2,
                y: (calibrationPoints[0].y + calibrationPoints[1].y) / 2
            };
            layer.appendChild(svgElement('text', {
                x: midpoint.x,
                y: midpoint.y - 10,
                'class': 'calibration-label',
                'text-anchor': 'middle'
            })).textContent = Math.round(Math.hypot(
                calibrationPoints[1].x - calibrationPoints[0].x,
                calibrationPoints[1].y - calibrationPoints[0].y
            )) + ' px';
        }

        draftLayer.appendChild(layer);
    }

    function addCalibrationPoint(point) {
        calibrationPoints.push(point);

        if (calibrationPoints.length > 2) {
            calibrationPoints = [point];
        }

        drawCalibrationDraft();

        if (calibrationPoints.length === 2) {
            var pixels = Math.hypot(
                calibrationPoints[1].x - calibrationPoints[0].x,
                calibrationPoints[1].y - calibrationPoints[0].y
            );

            if (calibFields.p1x) {
                calibFields.p1x.value = calibrationPoints[0].x.toFixed(2);
                calibFields.p1y.value = calibrationPoints[0].y.toFixed(2);
                calibFields.p2x.value = calibrationPoints[1].x.toFixed(2);
                calibFields.p2y.value = calibrationPoints[1].y.toFixed(2);
            }
            if (calibSave) {
                calibSave.disabled = false;
            }
            if (calibStatus) {
                calibStatus.textContent = 'Sampled ' + Math.round(pixels) + ' px. Enter the real length of this line and save.';
            }
            updateCalibrationPreview();

            var metersInput = document.getElementById('cal-meters');
            if (metersInput) {
                metersInput.focus();
                metersInput.select();
            }
        } else {
            if (calibFields.p1x) {
                calibFields.p1x.value = '';
                calibFields.p1y.value = '';
                calibFields.p2x.value = '';
                calibFields.p2y.value = '';
            }
            if (calibSave) {
                calibSave.disabled = true;
            }
            if (calibStatus) {
                calibStatus.textContent = 'Now click the second point.';
            }
            updateCalibrationPreview();
            setHint('First point set. Click the second point.');
        }
    }

    function drawPolygonDraft() {
        clearDraftLayers();

        if (polygonPoints.length === 0) {
            return;
        }

        var layer = svgElement('g', { 'class': 'polygon-draft' });
        polygonPoints.forEach(function (point) {
            layer.appendChild(svgElement('circle', {
                cx: point.x,
                cy: point.y,
                r: 4,
                'class': 'draft-vertex',
                'vector-effect': 'non-scaling-stroke'
            }));
        });

        if (polygonPoints.length >= 2) {
            layer.appendChild(svgElement('polyline', {
                points: pointsToAttribute(polygonPoints),
                'class': 'draft-line',
                'vector-effect': 'non-scaling-stroke'
            }));
        }

        draftLayer.appendChild(layer);
        updateToolButtons();
    }

    function finishPolygon() {
        if (mode !== 'polygon' || polygonPoints.length < 3) {
            return;
        }

        // A double-click can add two near-identical points; trim them.
        while (polygonPoints.length > 3) {
            var last = polygonPoints[polygonPoints.length - 1];
            var previous = polygonPoints[polygonPoints.length - 2];
            if (Math.hypot(last.x - previous.x, last.y - previous.y) < 3) {
                polygonPoints.pop();
            } else {
                break;
            }
        }

        if (polygonPoints.length < 3) {
            return;
        }

        openNewShape('polygon', polygonPoints.slice());
    }

    function finishRectangle(start, end) {
        var x1 = Math.min(start.x, end.x);
        var y1 = Math.min(start.y, end.y);
        var x2 = Math.max(start.x, end.x);
        var y2 = Math.max(start.y, end.y);

        if (x2 - x1 < 4 || y2 - y1 < 4) {
            clearDraftLayers();
            setHint('The area was too small. Drag again.');
            return;
        }

        openNewShape('rect', [
            { x: x1, y: y1 },
            { x: x2, y: y1 },
            { x: x2, y: y2 },
            { x: x1, y: y2 }
        ]);
    }

    function renderDraftShape(type, points, color) {
        clearDraftLayers();

        var polygon = svgElement('polygon', {
            points: pointsToAttribute(points),
            fill: '#ffffff',
            'fill-opacity': 1,
            stroke: shapeStrokeColor(color || '#ffffff'),
            'stroke-width': 2,
            'vector-effect': 'non-scaling-stroke',
            'class': 'draft-shape'
        });

        draftLayer.appendChild(polygon);
        draftShape = { type: type, points: points, color: color };
    }

    function updateMetrics(points) {
        if (!metrics || !metricSize || !metricArea) {
            return;
        }

        var box = bounds(points);
        metrics.hidden = false;
        metricSize.textContent = cfg.scale > 0
            ? metres(box.width).toFixed(1) + ' × ' + metres(box.height).toFixed(1) + ' m'
            : 'Not calibrated';
        metricArea.textContent = cfg.scale > 0
            ? (shoelace(points) / (cfg.scale * cfg.scale)).toFixed(1) + ' m²'
            : '—';
    }

    function setRenterSelection(value) {
        if (!renterSelect) {
            return;
        }

        var normalized = String(value || '0');
        renterSelect.value = normalized;
        if (renterSelect.value !== normalized) {
            renterSelect.value = '0';
        }

        if (renterFilter) {
            renterFilter.value = '';
        }
        renterOptions.forEach(function (option) {
            option.hidden = false;
        });

        syncRenterLock();
    }

    function syncRenterLock() {
        var assigned = !!(renterSelect && renterSelect.value !== '0');

        if (renterLock) {
            renterLock.hidden = !assigned;
        }
        if (widthInput) {
            widthInput.disabled = assigned;
        }
        if (heightInput) {
            heightInput.disabled = assigned;
        }
        if (useMeasuredButton) {
            useMeasuredButton.hidden = assigned || cfg.scale <= 0;
        }

        var polygon = selectedShapeId
            ? document.querySelector('.map-shape[data-shape-id="' + selectedShapeId + '"]')
            : null;

        if (polygon) {
            var focused = editorOpen && selectedShapeId !== null
                && String(selectedShapeId) === String(polygon.getAttribute('data-shape-id'));
            polygon.classList.toggle('is-draggable', cfg.canEditAreas && (!assigned || focused));
            if (assigned) {
                hideResizeHandle();
            } else if (editorOpen) {
                showResizeHandle(parsePointsAttribute(polygon.getAttribute('points')));
            }
        }
    }

    if (renterSelect) {
        renterSelect.addEventListener('change', syncRenterLock);
    }

    if (renterFilter && renterSelect) {
        renterFilter.addEventListener('input', function () {
            var query = renterFilter.value.trim().toLowerCase();
            renterOptions.forEach(function (option, index) {
                if (index === 0) {
                    option.hidden = false;
                    return;
                }
                option.hidden = query !== '' && option.textContent.toLowerCase().indexOf(query) === -1;
            });
        });
    }

    if (splitButton && splitForm) {
        splitButton.addEventListener('click', function () {
            if (!selectedShapeId || !splitShapeIdInput || !splitDirectionInput) {
                return;
            }

            var direction = splitDirection ? splitDirection.value : 'vertical';
            var directionLabel = direction === 'horizontal'
                ? 'horizontally (top / bottom)'
                : 'vertically (left / right)';
            var parts = splitParts ? parseInt(splitParts.value, 10) : 2;

            if (!isFinite(parts) || parts < 2 || parts > 20) {
                window.alert('Choose between 2 and 20 parts.');
                if (splitParts) {
                    splitParts.focus();
                }
                return;
            }

            if (!window.confirm('Split this area into ' + parts + ' areas ' + directionLabel + '? All new areas keep the current renter.')) {
                return;
            }

            splitShapeIdInput.value = selectedShapeId;
            splitDirectionInput.value = direction;
            if (splitPartsInput) {
                splitPartsInput.value = String(parts);
            }
            splitButton.disabled = true;
            splitForm.submit();
        });
    }

    function formatDimension(value) {
        if (value === null || !isFinite(value)) {
            return '';
        }

        return String(Math.round(value * 100) / 100);
    }

    function setMeasuredDimensions(points) {
        if (!widthInput || !heightInput) {
            return;
        }

        if (cfg.scale <= 0) {
            widthInput.value = '';
            heightInput.value = '';
            return;
        }

        var box = bounds(points);
        widthInput.value = formatDimension(metres(box.width));
        heightInput.value = formatDimension(metres(box.height));
    }

    function usesMeasuredSize() {
        if (cfg.scale <= 0) {
            return [];
        }

        if (draftShape && draftShape.points) {
            return draftShape.points;
        }

        if (selectedShapeId) {
            var polygon = document.querySelector('.map-shape[data-shape-id="' + selectedShapeId + '"]');
            if (polygon) {
                return parsePointsAttribute(polygon.getAttribute('points'));
            }
        }

        return [];
    }

    function openNewShape(type, points) {
        if (!cfg.canManage || !editor) {
            return;
        }

        newShapeView = {
            pageX: window.scrollX,
            pageY: window.scrollY,
            mapLeft: viewport ? viewport.scrollLeft : 0,
            mapTop: viewport ? viewport.scrollTop : 0
        };

        mode = 'select';
        priorityUpdateTools();
        editorOpen = true;
        clearSelection();

        if (shapeForm) {
            shapeForm.reset();
        }
        setRenterSelection('0');
        if (actionInput) {
            actionInput.value = 'save_shape';
        }
        if (shapeIdInput) {
            shapeIdInput.value = '';
        }
        if (pointsInput) {
            pointsInput.value = pointsToJson(points);
        }
        if (typeInput) {
            typeInput.value = type;
        }
        if (labelInput) {
            labelInput.value = '';
        }
        if (colorInput) {
            colorInput.value = '#ffffff';
        }
        if (colorValue) {
            colorValue.textContent = '#ffffff';
        }
        if (notesInput) {
            notesInput.value = '';
        }
        if (deleteForm) {
            deleteForm.hidden = true;
        }
        if (splitActions) {
            splitActions.hidden = true;
        }
        if (editorTitle) {
            editorTitle.textContent = 'New area';
        }
        if (editorSubtitle) {
            editorSubtitle.textContent = 'Name the drawn area and link it to a bookable space.';
        }
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = 'Save area';
        }

        renderDraftShape(type, points, '#ffffff');
        updateMetrics(points);
        setMeasuredDimensions(points);

        if (useMeasuredButton) {
            useMeasuredButton.hidden = cfg.scale <= 0;
        }

        showResizeHandle(points);
        updateDimensionPreview();
        editor.hidden = false;
        editor.open = true;
        updateSidePanelIdle();
        editor.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        if (labelInput) {
            labelInput.focus();
        }

        setHint('Name the new area, then save it.');
    }

    function openExistingShape(polygon, options) {
        if (!cfg.canManage || !editor) {
            return;
        }

        editorOpen = true;
        clearSelection();
        selectedShapeId = polygon.getAttribute('data-shape-id');
        polygon.classList.add('is-selected');

        var listItem = document.querySelector('[data-shape-select="' + selectedShapeId + '"]');
        if (listItem) {
            listItem.classList.add('is-selected');
        }

        if (shapeForm) {
            shapeForm.reset();
        }
        if (actionInput) {
            actionInput.value = 'update_shape';
        }
        if (shapeIdInput) {
            shapeIdInput.value = selectedShapeId;
        }
        if (pointsInput) {
            pointsInput.value = '';
        }
        if (typeInput) {
            typeInput.value = polygon.getAttribute('data-shape-type') || 'rect';
        }
        if (labelInput) {
            labelInput.value = polygon.getAttribute('data-label') || '';
        }
        if (colorInput) {
            colorInput.value = polygon.getAttribute('data-color') || '#ffffff';
        }
        if (colorValue) {
            colorValue.textContent = colorInput ? colorInput.value : '#ffffff';
        }
        if (notesInput) {
            notesInput.value = polygon.getAttribute('data-notes') || '';
        }
        setRenterSelection(polygon.getAttribute('data-renter-id') || '0');
        if (widthInput) {
            widthInput.value = polygon.getAttribute('data-width-m') || '';
        }
        if (heightInput) {
            heightInput.value = polygon.getAttribute('data-height-m') || '';
        }
        if (useMeasuredButton) {
            useMeasuredButton.hidden = cfg.scale <= 0;
        }
        if (metrics) {
            metrics.hidden = false;
        }
        if (metricSize) {
            metricSize.textContent = polygon.getAttribute('data-dimensions') || '—';
        }
        if (metricArea) {
            var sqm = polygon.getAttribute('data-sqm');
            metricArea.textContent = sqm ? sqm + ' m²' : '—';
        }
        if (editorTitle) {
            editorTitle.textContent = 'Edit area';
        }
        if (editorSubtitle) {
            editorSubtitle.textContent = 'Update the label or colour.';
        }
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = 'Save changes';
        }
        if (deleteForm) {
            deleteForm.hidden = false;
        }
        if (splitActions) {
            splitActions.hidden = false;
        }
        if (deleteShapeId) {
            deleteShapeId.value = selectedShapeId;
        }
        showResizeHandle(parsePointsAttribute(polygon.getAttribute('points')));
        updateDimensionPreview();
        editor.hidden = false;
        editor.open = true;
        if (!options || options.keepScroll !== true) {
            editor.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        updateSidePanelIdle();
        setHint('Editing “' + (polygon.getAttribute('data-label') || 'area') + '”.');
    }

    function openViewerShape(polygon) {
        if (!viewerPanel) {
            return;
        }

        clearSelection();
        selectedShapeId = polygon.getAttribute('data-shape-id');
        polygon.classList.add('is-selected');

        var listItem = document.querySelector('[data-shape-select="' + selectedShapeId + '"]');
        if (listItem) {
            listItem.classList.add('is-selected');
        }

        var notes = polygon.getAttribute('data-notes') || '';
        var sqm = polygon.getAttribute('data-sqm') || '';

        if (viewerLabel) {
            viewerLabel.textContent = polygon.getAttribute('data-label') || 'Area';
        }
        if (viewerDims) {
            viewerDims.textContent = (polygon.getAttribute('data-dimensions') || 'Not calibrated')
                + (sqm ? ' · ' + sqm + ' m²' : '');
        }
        if (viewerNotes) {
            viewerNotes.textContent = notes;
            viewerNotes.hidden = notes === '';
        }
        viewerPanel.hidden = false;
        updateSidePanelIdle();
        viewerPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        setHint('Showing “' + (polygon.getAttribute('data-label') || 'area') + '”.');
    }

    function priorityUpdateTools() {
        updateToolButtons();
        svg.classList.remove('is-drawing');
        if (finishButton) {
            finishButton.hidden = true;
        }
        if (cancelButton) {
            cancelButton.hidden = true;
        }
    }

    function focusShapeInViewport(polygon) {
        if (!viewport || !polygon) {
            return;
        }

        if (zoom <= 100 && !mapHasOverflow()) {
            applyZoom(150);
        }

        window.requestAnimationFrame(function () {
            var shapeRect = polygon.getBoundingClientRect();
            var viewportRect = viewport.getBoundingClientRect();
            var targetLeft = viewport.scrollLeft
                + (shapeRect.left + shapeRect.width / 2)
                - (viewportRect.left + viewportRect.width / 2);
            var targetTop = viewport.scrollTop
                + (shapeRect.top + shapeRect.height / 2)
                - (viewportRect.top + viewportRect.height / 2);

            viewport.scrollTo({
                left: Math.max(0, targetLeft),
                top: Math.max(0, targetTop),
                behavior: 'smooth'
            });

            setHint('Focused on “' + (polygon.getAttribute('data-label') || 'area') + '”.');
        });
    }

    function selectShape(id, options) {
        if (cfg.canManage && !cfg.canEditAreas) {
            setHint('Calibrate the floor plan before adding or editing areas.');
            return;
        }
        if (geometrySaving) {
            return;
        }

        var polygon = document.querySelector('.map-shape[data-shape-id="' + id + '"]');
        if (!polygon) {
            return;
        }

        if (editorOpen) {
            if (String(id) === String(selectedShapeId)) {
                if (options && options.focus) {
                    focusShapeInViewport(polygon);
                }
                return;
            }

            // Switching to another area discards the previous editor cleanly.
            cancelEditor();
        }

        if (cfg.canManage) {
            openExistingShape(polygon, options);
        } else {
            openViewerShape(polygon);
        }

        if (options && options.focus) {
            focusShapeInViewport(polygon);
        }
    }

    function mapHasOverflow() {
        if (!viewport) {
            return false;
        }

        return viewport.scrollWidth > viewport.clientWidth + 2
            || viewport.scrollHeight > viewport.clientHeight + 2;
    }

    function setAreaMoveMode(active) {
        areaMoveMode = active;

        if (viewport) {
            viewport.classList.toggle('is-area-move-mode', active);
        }
        if (areaMoveToggle) {
            areaMoveToggle.classList.toggle('is-active', active);
            areaMoveToggle.setAttribute('aria-pressed', active ? 'true' : 'false');
        }

        if (active) {
            hideResizeHandle();
            setHint('Move area active — drag an area to reposition it. Click Move area again to move the map.');
        } else if (editorOpen) {
            refreshResizeHandle();
        }
    }

    function disableAreaMoveMode() {
        if (panState) {
            endPan();
        }
        setAreaMoveMode(false);
    }

    function startPan(event) {
        if (!viewport || !mapHasOverflow()) {
            setHint('The whole map fits. Use + to zoom in, then drag to move around.');
            return;
        }

        panState = {
            startX: event.clientX,
            startY: event.clientY,
            startLeft: viewport.scrollLeft,
            startTop: viewport.scrollTop,
            moved: false,
            pointerId: event.pointerId
        };

        viewport.classList.add('is-panning-active');
        setHint('Move the map — release to stop.');
        document.addEventListener('pointerup', endPan);
        document.addEventListener('pointercancel', endPan);
    }

    function movePan(event) {
        if (!panState || !viewport) {
            return;
        }

        viewport.scrollLeft = panState.startLeft - (event.clientX - panState.startX);
        viewport.scrollTop = panState.startTop - (event.clientY - panState.startY);

        if (!panState.moved
            && (Math.abs(event.clientX - panState.startX) > 4 || Math.abs(event.clientY - panState.startY) > 4)) {
            panState.moved = true;
            suppressShapeClick = true;
            try {
                viewport.setPointerCapture(panState.pointerId);
            } catch (error) {
                /* best effort */
            }
        }
    }

    function endPan() {
        if (!panState || !viewport) {
            return;
        }

        try {
            if (viewport.hasPointerCapture(panState.pointerId)) {
                viewport.releasePointerCapture(panState.pointerId);
            }
        } catch (error) {
            /* ignore */
        }

        var moved = panState.moved;
        panState = null;
        viewport.classList.remove('is-panning-active');
        document.removeEventListener('pointerup', endPan);
        document.removeEventListener('pointercancel', endPan);

        if (moved) {
            window.setTimeout(function () {
                suppressShapeClick = false;
            }, 400);
        }

        setHint(areaMoveMode
            ? 'Move area active — drag an area to reposition it.'
            : (moved ? 'Drag the map to move the view. Use + / − to zoom.' : defaultHint));
    }

    function resizeHandleSize() {
        var base = Math.max(18, Math.min(100, Math.round(cfg.width * 0.018)));
        // Keep the handle roughly constant on screen as the map zooms.
        return Math.max(6, Math.round(base * 100 / Math.max(50, zoom)));
    }

    function hideResizeHandle() {
        if (handleLayer) {
            while (handleLayer.firstChild) {
                handleLayer.removeChild(handleLayer.firstChild);
            }
        }
        resizeHandleEl = null;
    }

    function positionResizeHandle(points) {
        if (!resizeHandleEl) {
            return;
        }

        var size = parseFloat(resizeHandleEl.getAttribute('width')) || resizeHandleSize();
        var half = size / 2;
        var box = bounds(points);
        var cx = clamp(box.maxX, half, cfg.width - half);
        var cy = clamp(box.maxY, half, cfg.height - half);

        resizeHandleEl.setAttribute('x', (cx - half).toFixed(2));
        resizeHandleEl.setAttribute('y', (cy - half).toFixed(2));
    }

    function showResizeHandle(points) {
        if (!cfg.canEditAreas || !handleLayer || !Array.isArray(points) || points.length < 3) {
            hideResizeHandle();
            return;
        }

        if (selectedShapeId) {
            var selectedPolygon = document.querySelector('.map-shape[data-shape-id="' + selectedShapeId + '"]');
            if (selectedPolygon && (selectedPolygon.getAttribute('data-renter-id') || '0') !== '0') {
                hideResizeHandle();
                return;
            }
        }

        hideResizeHandle();

        var size = resizeHandleSize();
        var handle = svgElement('rect', {
            x: 0,
            y: 0,
            width: size,
            height: size,
            rx: Math.max(2, Math.round(size * 0.2)),
            'class': 'resize-handle',
            'data-resize-handle': '1',
            'vector-effect': 'non-scaling-stroke'
        });
        var title = document.createElementNS(SVG_NS, 'title');
        title.textContent = 'Drag to resize';
        handle.appendChild(title);
        handleLayer.appendChild(handle);
        resizeHandleEl = handle;
        positionResizeHandle(points);
    }

    function currentResizeTarget() {
        if (selectedShapeId) {
            var polygon = document.querySelector('.map-shape[data-shape-id="' + selectedShapeId + '"]');
            if (polygon) {
                var group = polygon.closest('.map-shape-group');
                return {
                    target: 'existing',
                    polygon: polygon,
                    points: parsePointsAttribute(polygon.getAttribute('points')),
                    label: group ? group.querySelector('.map-shape__label') : null,
                    shapeId: selectedShapeId
                };
            }
        }

        if (draftShape && Array.isArray(draftShape.points) && draftShape.points.length >= 3) {
            return {
                target: 'draft',
                polygon: draftLayer.querySelector('polygon'),
                points: draftShape.points.map(function (point) {
                    return { x: point.x, y: point.y };
                }),
                label: null,
                shapeId: null
            };
        }

        return null;
    }

    function refreshResizeHandle() {
        if (!editorOpen) {
            hideResizeHandle();
            return;
        }

        var target = currentResizeTarget();
        if (target) {
            showResizeHandle(target.points);
        } else {
            hideResizeHandle();
        }
    }

    function applyResizeDimensions(newPoints, oldBox, initialWidth, initialHeight) {
        if (!widthInput || !heightInput) {
            return;
        }

        var box = bounds(newPoints);

        if (cfg.scale > 0) {
            widthInput.value = formatDimension(metres(box.width));
            heightInput.value = formatDimension(metres(box.height));
            return;
        }

        var width = parseFloat(initialWidth);
        var height = parseFloat(initialHeight);

        if (isFinite(width) && isFinite(height) && width > 0 && height > 0
            && oldBox.width > 0 && oldBox.height > 0) {
            widthInput.value = formatDimension(width * (box.width / oldBox.width));
            heightInput.value = formatDimension(height * (box.height / oldBox.height));
        }

        updateDimensionPreview();
    }

    function updateDimensionPreview() {
        if (!dimensionPreview) {
            return;
        }

        if (!editorOpen || !widthInput || !heightInput) {
            dimensionPreview.hidden = true;
            dimensionPreview.classList.remove('is-error');
            return;
        }

        var width = parseFloat(widthInput.value);
        var height = parseFloat(heightInput.value);

        if (!isFinite(width) || !isFinite(height) || width <= 0 || height <= 0) {
            dimensionPreview.hidden = true;
            dimensionPreview.classList.remove('is-error');
            return;
        }

        var area = width * height;
        dimensionPreview.hidden = false;
        dimensionPreview.classList.remove('is-error');

        if (cfg.scale <= 0) {
            dimensionPreview.textContent = 'Calculated area: ' + area.toFixed(2)
                + ' m² (' + width.toFixed(2) + ' × ' + height.toFixed(2)
                + ' m). Calibrate the map to resize the outline from these dimensions.';
            return;
        }

        var pixelWidth = width * cfg.scale;
        var pixelHeight = height * cfg.scale;
        var target = currentResizeTarget();
        var outside = false;

        if (target) {
            var box = bounds(target.points);
            outside = box.minX + pixelWidth > cfg.width + 0.01
                || box.minY + pixelHeight > cfg.height + 0.01;
        }

        if (outside) {
            dimensionPreview.classList.add('is-error');
            dimensionPreview.textContent = 'Calculated area: ' + area.toFixed(2)
                + ' m² — but the outline would extend outside the map. Reduce the width or height.';
            return;
        }

        dimensionPreview.textContent = 'Calculated area: ' + area.toFixed(2) + ' m² · outline '
            + pixelWidth.toFixed(1) + ' × ' + pixelHeight.toFixed(1)
            + ' px. It will resize from the top-left on save.';
    }

    function startResize(event) {
        if (!cfg.canEditAreas || !editorOpen || mode !== 'select' || areaMoveMode
            || dragState || bulkState || resizeState || geometrySaving) {
            return;
        }

        var target = currentResizeTarget();
        if (!target || target.points.length < 3) {
            return;
        }

        var box = bounds(target.points);
        if (box.width < 1 || box.height < 1) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        resizeState = {
            target: target.target,
            polygon: target.polygon,
            label: target.label,
            shapeId: target.shapeId,
            points: target.points,
            box: box,
            start: toPoint(event),
            initialWidth: widthInput ? widthInput.value : '',
            initialHeight: heightInput ? heightInput.value : '',
            newPoints: target.points,
            moved: false
        };

        if (resizeHandleEl) {
            resizeHandleEl.classList.add('is-resizing');
        }

        document.addEventListener('pointermove', handleResizeMove);
        document.addEventListener('pointerup', endResize);
        document.addEventListener('pointercancel', endResize);

        setHint('Resizing' + (target.target === 'draft' ? ' the new area' : ' the area') + ' — release to save.');
    }

    function handleResizeMove(event) {
        if (!resizeState) {
            return;
        }

        var point = toPoint(event);
        var minSize = Math.max(6, cfg.width * 0.0012);
        var maxWidth = Math.max(minSize, cfg.width - resizeState.box.minX);
        var maxHeight = Math.max(minSize, cfg.height - resizeState.box.minY);
        var newWidth = clamp(point.x - resizeState.box.minX, Math.min(minSize, maxWidth), maxWidth);
        var newHeight = clamp(point.y - resizeState.box.minY, Math.min(minSize, maxHeight), maxHeight);
        var scaleX = resizeState.box.width > 0 ? newWidth / resizeState.box.width : 1;
        var scaleY = resizeState.box.height > 0 ? newHeight / resizeState.box.height : 1;

        resizeState.moved = Math.abs(newWidth - resizeState.box.width) > 0.5
            || Math.abs(newHeight - resizeState.box.height) > 0.5;

        var newPoints = resizeState.points.map(function (source) {
            return {
                x: resizeState.box.minX + (source.x - resizeState.box.minX) * scaleX,
                y: resizeState.box.minY + (source.y - resizeState.box.minY) * scaleY
            };
        });

        resizeState.newPoints = newPoints;

        if (resizeState.polygon) {
            resizeState.polygon.setAttribute('points', pointsToAttribute(newPoints));
        }

        if (resizeState.label) {
            resizeState.label.setAttribute('x', (resizeState.box.minX + newWidth / 2).toFixed(2));
            resizeState.label.setAttribute('y', (resizeState.box.minY + newHeight / 2).toFixed(2));
        }

        positionResizeHandle(newPoints);
        updateMetrics(newPoints);
        applyResizeDimensions(newPoints, resizeState.box, resizeState.initialWidth, resizeState.initialHeight);

        setHint(cfg.scale > 0
            ? 'Resizing — ' + metres(newWidth).toFixed(1) + ' × ' + metres(newHeight).toFixed(1) + ' m'
            : 'Resizing — release to save.');
    }

    function endResize() {
        if (!resizeState) {
            return;
        }

        document.removeEventListener('pointermove', handleResizeMove);
        document.removeEventListener('pointerup', endResize);
        document.removeEventListener('pointercancel', endResize);

        var state = resizeState;
        resizeState = null;

        if (resizeHandleEl) {
            resizeHandleEl.classList.remove('is-resizing');
        }

        if (!state.moved) {
            setHint('Drag the bottom-right handle to resize the area.');
            return;
        }

        suppressShapeClick = true;
        window.setTimeout(function () {
            suppressShapeClick = false;
        }, 500);

        if (state.target === 'draft') {
            if (draftShape) {
                draftShape.points = state.newPoints;
            }
            if (pointsInput) {
                pointsInput.value = pointsToJson(state.newPoints);
            }
            updateMetrics(state.newPoints);
            showResizeHandle(state.newPoints);
            setHint('Size updated. Save the area to keep it.');
            return;
        }

        if (!resizeForm || !resizeShapeIdInput || !resizePointsInput) {
            setHint('The new size could not be saved.');
            return;
        }

        resizeShapeIdInput.value = state.shapeId;
        resizePointsInput.value = pointsToJson(state.newPoints);
        setHint('Saving new size…');

        var originalPoints = state.points;
        var originalBox = state.box;
        var originalWidth = state.initialWidth;
        var originalHeight = state.initialHeight;

        saveGeometry(resizeForm).then(function (data) {
            var shape = data.shape || {};
            shape.id = shape.id || state.shapeId;

            if (widthInput && shape.width_m !== null && shape.width_m !== undefined) {
                widthInput.value = formatDimension(shape.width_m);
            }
            if (heightInput && shape.height_m !== null && shape.height_m !== undefined) {
                heightInput.value = formatDimension(shape.height_m);
            }

            updateShapeDimensionData(state.polygon, shape);
            updateShapeListEntry(shape);
            updateShapesSummary();

            setHint('Update complete.');
            showToast('Update complete.');
        }).catch(function (error) {
            if (state.polygon) {
                state.polygon.setAttribute('points', pointsToAttribute(originalPoints));
            }
            if (state.label) {
                state.label.setAttribute('x', ((originalBox.minX + originalBox.maxX) / 2).toFixed(2));
                state.label.setAttribute('y', ((originalBox.minY + originalBox.maxY) / 2).toFixed(2));
            }

            positionResizeHandle(originalPoints);
            updateMetrics(originalPoints);

            if (widthInput) {
                widthInput.value = originalWidth;
            }
            if (heightInput) {
                heightInput.value = originalHeight;
            }

            setHint('Resize not saved.');
            showToast(error.message || 'The update could not be saved.', 'error');
        });
    }

    function isNudgeTypingTarget(target) {
        if (!target) {
            return false;
        }
        var tag = String(target.tagName || '').toUpperCase();
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target.isContentEditable === true;
    }

    function updateNudgeLabelPositions(state) {
        var centerX = (state.box.minX + state.box.maxX) / 2;
        var centerY = (state.box.minY + state.box.maxY) / 2;

        if (state.label) {
            state.label.setAttribute('x', centerX.toFixed(2));
            state.label.setAttribute('y', (centerY + state.labelOffsetY).toFixed(2));
        }
        if (state.owner) {
            state.owner.setAttribute('x', centerX.toFixed(2));
            state.owner.setAttribute('y', (centerY + state.ownerOffsetY).toFixed(2));
        }
        if (state.ownerLogo) {
            state.ownerLogo.setAttribute('x', centerX.toFixed(2));
            state.ownerLogo.setAttribute('y', (centerY + state.ownerLogoOffsetY).toFixed(2));
        }
    }

    function saveNudgePosition() {
        if (!nudgeState || !moveForm || !moveShapeIdInput || !movePointsInput) {
            return;
        }

        if (geometrySaving) {
            nudgeQueued = true;
            window.clearTimeout(nudgeTimer);
            nudgeTimer = window.setTimeout(saveNudgePosition, 200);
            return;
        }

        var state = nudgeState;
        moveShapeIdInput.value = state.polygon.getAttribute('data-shape-id');
        movePointsInput.value = pointsToJson(state.points);
        if (moveFocusInput) {
            moveFocusInput.value = (state.polygon.getAttribute('data-renter-id') || '0') !== '0' ? '1' : '0';
        }

        saveGeometry(moveForm).then(function () {
            state.savedPoints = state.points.slice();
            setHint('Position updated.');
        }).catch(function (error) {
            state.points = state.savedPoints.slice();
            state.box = bounds(state.points);
            state.polygon.setAttribute('points', pointsToAttribute(state.points));
            updateNudgeLabelPositions(state);
            setHint('Position not saved.');
            showToast(error.message || 'The position could not be saved.', 'error');
        }).finally(function () {
            if (nudgeQueued) {
                nudgeQueued = false;
                scheduleNudgeSave();
            }
        });
    }

    function scheduleNudgeSave() {
        window.clearTimeout(nudgeTimer);
        nudgeTimer = window.setTimeout(saveNudgePosition, 400);
    }

    function nudgeSelectedShape(dx, dy) {
        if (!editorOpen || selectedShapeId === null || mode !== 'select'
            || dragState || resizeState || bulkState) {
            return false;
        }

        var polygon = document.querySelector('.map-shape[data-shape-id="' + selectedShapeId + '"]');
        if (!polygon) {
            return false;
        }

        var points = parsePointsAttribute(polygon.getAttribute('points'));
        if (points.length < 3) {
            return false;
        }

        var box = bounds(points);
        var actualDx = clamp(dx, -box.minX, cfg.width - box.maxX);
        var actualDy = clamp(dy, -box.minY, cfg.height - box.maxY);

        if (actualDx === 0 && actualDy === 0) {
            return false;
        }

        var group = polygon.closest('.map-shape-group');
        if (!nudgeState || nudgeState.polygon !== polygon) {
            var centerY = (box.minY + box.maxY) / 2;
            var label = group ? group.querySelector('.map-shape__label') : null;
            var owner = group ? group.querySelector('.map-shape__owner, .map-shape__dimension') : null;
            var ownerLogo = group ? group.querySelector('.map-shape__owner-logo') : null;
            nudgeState = {
                polygon: polygon,
                points: points,
                savedPoints: points.slice(),
                box: box,
                label: label,
                owner: owner,
                ownerLogo: ownerLogo,
                labelOffsetY: label ? (parseFloat(label.getAttribute('y')) - centerY) : 0,
                ownerOffsetY: owner ? (parseFloat(owner.getAttribute('y')) - centerY) : 0,
                ownerLogoOffsetY: ownerLogo ? (parseFloat(ownerLogo.getAttribute('y')) - centerY) : 0
            };
        }

        nudgeState.points = points.map(function (point) {
            return { x: point.x + actualDx, y: point.y + actualDy };
        });
        nudgeState.box = bounds(nudgeState.points);
        polygon.setAttribute('points', pointsToAttribute(nudgeState.points));
        updateNudgeLabelPositions(nudgeState);

        setHint('Nudging selected area — release the arrow keys to save.');
        scheduleNudgeSave();
        return true;
    }

    function startShapeDrag(polygon, event) {
        if (!cfg.canEditAreas || geometrySaving) {
            return;
        }

        window.clearTimeout(nudgeTimer);
        nudgeTimer = null;
        nudgeState = null;

        var assigned = (polygon.getAttribute('data-renter-id') || '0') !== '0';
        var focused = editorOpen && selectedShapeId !== null
            && String(selectedShapeId) === String(polygon.getAttribute('data-shape-id'));
        if (assigned && !focused) {
            return;
        }

        var points = parsePointsAttribute(polygon.getAttribute('points'));
        if (points.length < 3) {
            return;
        }

        var box = bounds(points);
        var group = polygon.closest('.map-shape-group');
        var focusMove = focused;
        var centerY = (box.minY + box.maxY) / 2;
        var label = group ? group.querySelector('.map-shape__label') : null;
        var owner = group ? group.querySelector('.map-shape__owner, .map-shape__dimension') : null;
        var ownerLogo = group ? group.querySelector('.map-shape__owner-logo') : null;

        if (!focusMove) {
            clearSelection();
        }
        polygon.classList.add('is-selected');
        dragState = {
            polygon: polygon,
            points: points,
            box: box,
            start: toPoint(event),
            label: label,
            labelOffsetY: label ? (parseFloat(label.getAttribute('y')) - centerY) : 0,
            owner: owner,
            ownerOffsetY: owner ? (parseFloat(owner.getAttribute('y')) - centerY) : 0,
            ownerLogo: ownerLogo,
            ownerLogoOffsetY: ownerLogo ? (parseFloat(ownerLogo.getAttribute('y')) - centerY) : 0,
            focusMove: focusMove,
            movedPoints: points,
            moved: false,
            pointerId: event.pointerId
        };

        event.preventDefault();
        hideResizeHandle();
        polygon.classList.add('is-dragging');
        if (group) {
            group.classList.add('is-area-moving');
        }

        try {
            polygon.setPointerCapture(event.pointerId);
        } catch (error) {
            /* best effort */
        }

        document.addEventListener('pointermove', handleShapeDragMove);
        document.addEventListener('pointerup', handleShapeDragEnd);
        document.addEventListener('pointercancel', handleShapeDragEnd);

        setHint('Move “' + (polygon.getAttribute('data-label') || 'area') + '” — release to save.');
    }

    function handleShapeDragMove(event) {
        if (!dragState) {
            return;
        }

        var point = toPoint(event);
        var dx = point.x - dragState.start.x;
        var dy = point.y - dragState.start.y;

        if (!dragState.moved && Math.hypot(dx, dy) < 2) {
            return;
        }

        dx = clamp(dx, -dragState.box.minX, cfg.width - dragState.box.maxX);
        dy = clamp(dy, -dragState.box.minY, cfg.height - dragState.box.maxY);
        dragState.moved = Math.abs(dx) > 0.5 || Math.abs(dy) > 0.5;

        var movedPoints = dragState.points.map(function (source) {
            return { x: source.x + dx, y: source.y + dy };
        });

        dragState.movedPoints = movedPoints;
        dragState.polygon.setAttribute('points', pointsToAttribute(movedPoints));

        if (dragState.label) {
            dragState.label.setAttribute('x', ((dragState.box.minX + dragState.box.maxX) / 2 + dx).toFixed(2));
            dragState.label.setAttribute('y', ((dragState.box.minY + dragState.box.maxY) / 2 + dragState.labelOffsetY + dy).toFixed(2));
        }
        if (dragState.owner) {
            dragState.owner.setAttribute('x', ((dragState.box.minX + dragState.box.maxX) / 2 + dx).toFixed(2));
            dragState.owner.setAttribute('y', ((dragState.box.minY + dragState.box.maxY) / 2 + dragState.ownerOffsetY + dy).toFixed(2));
        }
        if (dragState.ownerLogo) {
            dragState.ownerLogo.setAttribute('x', ((dragState.box.minX + dragState.box.maxX) / 2 + dx).toFixed(2));
            dragState.ownerLogo.setAttribute('y', ((dragState.box.minY + dragState.box.maxY) / 2 + dragState.ownerLogoOffsetY + dy).toFixed(2));
        }

        setHint(cfg.scale > 0
            ? 'Moving — ' + metres(dx).toFixed(1) + ' m, ' + metres(dy).toFixed(1) + ' m'
            : 'Moving — release to save the new position.');
    }

    function handleShapeDragEnd() {
        if (!dragState) {
            return;
        }

        document.removeEventListener('pointermove', handleShapeDragMove);
        document.removeEventListener('pointerup', handleShapeDragEnd);
        document.removeEventListener('pointercancel', handleShapeDragEnd);

        var state = dragState;
        dragState = null;
        state.polygon.classList.remove('is-dragging');

        try {
            if (state.polygon.hasPointerCapture(state.pointerId)) {
                state.polygon.releasePointerCapture(state.pointerId);
            }
        } catch (error) {
            /* ignore */
        }

        if (!state.moved) {
            var idleGroup = state.polygon.closest('.map-shape-group');
            if (idleGroup) {
                idleGroup.classList.remove('is-area-moving');
            }
            // Treat a simple press as a click even if the browser suppresses the
            // compatibility click event after pointer capture.
            suppressShapeClick = true;
            window.setTimeout(function () {
                suppressShapeClick = false;
            }, 300);
            if (state.focusMove && editorOpen) {
                refreshResizeHandle();
            }
            selectShape(state.polygon.getAttribute('data-shape-id'));
            return;
        }

        suppressShapeClick = true;
        window.setTimeout(function () {
            suppressShapeClick = false;
        }, 600);

        if (!moveForm || !moveShapeIdInput || !movePointsInput) {
            setHint('The new position could not be saved.');
            return;
        }

        moveShapeIdInput.value = state.polygon.getAttribute('data-shape-id');
        movePointsInput.value = pointsToJson(state.movedPoints);
        if (moveFocusInput) {
            moveFocusInput.value = state.focusMove ? '1' : '0';
        }
        setHint('Saving new position…');

        saveGeometry(moveForm).then(function () {
            var group = state.polygon.closest('.map-shape-group');
            if (group) {
                group.classList.remove('is-area-moving');
                renderShapeLabels(
                    group,
                    state.polygon.getAttribute('data-label') || '',
                    state.polygon.getAttribute('data-renter-name') || '',
                    state.polygon.getAttribute('data-renter-logo-url') || '',
                    state.polygon.getAttribute('data-dimensions') || '',
                    bounds(state.movedPoints)
                );
            }
            if (state.focusMove && editorOpen) {
                refreshResizeHandle();
            }
            if (!state.focusMove) {
                clearSelection();
            }
            setHint(state.focusMove ? 'Area moved. It is still open in the editor.' : 'Update complete.');
            showToast('Update complete.');
        }).catch(function (error) {
            state.polygon.setAttribute('points', pointsToAttribute(state.points));

            if (state.label) {
                state.label.setAttribute('x', ((state.box.minX + state.box.maxX) / 2).toFixed(2));
                state.label.setAttribute('y', ((state.box.minY + state.box.maxY) / 2 + state.labelOffsetY).toFixed(2));
            }
            if (state.owner) {
                state.owner.setAttribute('x', ((state.box.minX + state.box.maxX) / 2).toFixed(2));
                state.owner.setAttribute('y', ((state.box.minY + state.box.maxY) / 2 + state.ownerOffsetY).toFixed(2));
            }
            if (state.ownerLogo) {
                state.ownerLogo.setAttribute('x', ((state.box.minX + state.box.maxX) / 2).toFixed(2));
                state.ownerLogo.setAttribute('y', ((state.box.minY + state.box.maxY) / 2 + state.ownerLogoOffsetY).toFixed(2));
            }

            var failedGroup = state.polygon.closest('.map-shape-group');
            if (failedGroup) {
                failedGroup.classList.remove('is-area-moving');
                renderShapeLabels(
                    failedGroup,
                    state.polygon.getAttribute('data-label') || '',
                    state.polygon.getAttribute('data-renter-name') || '',
                    state.polygon.getAttribute('data-renter-logo-url') || '',
                    state.polygon.getAttribute('data-dimensions') || '',
                    state.box
                );
            }

            if (state.focusMove && editorOpen) {
                refreshResizeHandle();
            }
            if (!state.focusMove) {
                clearSelection();
            }
            setHint('Move not saved.');
            showToast(error.message || 'The update could not be saved.', 'error');
        });
    }

    function startBulkAlignment(event) {
        if (!cfg.canEditAreas || geometrySaving) {
            return;
        }

        var entries = [];
        var union = { minX: Infinity, minY: Infinity, maxX: -Infinity, maxY: -Infinity };

        document.querySelectorAll('.map-shape').forEach(function (polygon) {
            var points = parsePointsAttribute(polygon.getAttribute('points'));
            if (points.length < 3) {
                return;
            }

            var box = bounds(points);
            var group = polygon.closest('.map-shape-group');

            entries.push({
                polygon: polygon,
                points: points,
                box: box,
                label: group ? group.querySelector('.map-shape__label') : null,
                movedPoints: points
            });

            union.minX = Math.min(union.minX, box.minX);
            union.minY = Math.min(union.minY, box.minY);
            union.maxX = Math.max(union.maxX, box.maxX);
            union.maxY = Math.max(union.maxY, box.maxY);
        });

        if (entries.length === 0) {
            setHint('Draw at least one area before aligning.');
            return;
        }

        clearSelection();
        bulkState = {
            entries: entries,
            union: union,
            start: toPoint(event),
            moved: false,
            pointerId: event.pointerId
        };

        event.preventDefault();
        svg.classList.add('is-aligning-active');

        try {
            svg.setPointerCapture(event.pointerId);
        } catch (error) {
            /* best effort */
        }

        setHint('Move all ' + entries.length + ' areas — release to save.');
    }

    function handleBulkAlignmentMove(event) {
        if (!bulkState) {
            return;
        }

        var point = toPoint(event);
        var dx = point.x - bulkState.start.x;
        var dy = point.y - bulkState.start.y;

        if (!bulkState.moved && Math.hypot(dx, dy) < 2) {
            return;
        }

        dx = clamp(dx, -bulkState.union.minX, cfg.width - bulkState.union.maxX);
        dy = clamp(dy, -bulkState.union.minY, cfg.height - bulkState.union.maxY);
        bulkState.moved = Math.abs(dx) > 0.5 || Math.abs(dy) > 0.5;

        bulkState.entries.forEach(function (entry) {
            var movedPoints = entry.points.map(function (source) {
                return { x: source.x + dx, y: source.y + dy };
            });

            entry.movedPoints = movedPoints;
            entry.polygon.setAttribute('points', pointsToAttribute(movedPoints));

            if (entry.label) {
                entry.label.setAttribute('x', ((entry.box.minX + entry.box.maxX) / 2 + dx).toFixed(2));
                entry.label.setAttribute('y', ((entry.box.minY + entry.box.maxY) / 2 + dy).toFixed(2));
            }
        });

        setHint(cfg.scale > 0
            ? 'Moving all areas — ' + metres(dx).toFixed(1) + ' m, ' + metres(dy).toFixed(1) + ' m'
            : 'Moving all areas — release to save.');
    }

    function endBulkAlignment() {
        if (!bulkState) {
            return;
        }

        var state = bulkState;
        bulkState = null;
        svg.classList.remove('is-aligning-active');

        try {
            if (svg.hasPointerCapture(state.pointerId)) {
                svg.releasePointerCapture(state.pointerId);
            }
        } catch (error) {
            /* ignore */
        }

        if (!state.moved) {
            setHint(defaultHint);
            return;
        }

        if (!shapesMoveForm || !shapesMoveInput) {
            setHint('The aligned position could not be saved.');
            return;
        }

        shapesMoveInput.value = JSON.stringify(state.entries.map(function (entry) {
            return {
                id: parseInt(entry.polygon.getAttribute('data-shape-id'), 10),
                points: entry.movedPoints.map(function (point) {
                    return [Math.round(point.x * 100) / 100, Math.round(point.y * 100) / 100];
                })
            };
        }));

        setHint('Saving aligned positions…');

        saveGeometry(shapesMoveForm).then(function () {
            setHint('Update complete.');
            showToast('Update complete.');
        }).catch(function (error) {
            state.entries.forEach(function (entry) {
                if (!entry.polygon) {
                    return;
                }

                entry.polygon.setAttribute('points', pointsToAttribute(entry.points));

                if (entry.label) {
                    entry.label.setAttribute('x', ((entry.box.minX + entry.box.maxX) / 2).toFixed(2));
                    entry.label.setAttribute('y', ((entry.box.minY + entry.box.maxY) / 2).toFixed(2));
                }
            });

            setHint('Alignment not saved.');
            showToast(error.message || 'The update could not be saved.', 'error');
        });
    }

    /* ---------------------------------------------------------------------
     | Pointer handling
     * ------------------------------------------------------------------ */

    svg.addEventListener('pointerdown', function (event) {
        if (!cfg.canManage || mode === 'select' || event.button !== 0) {
            return;
        }

        event.preventDefault();
        var point = toPoint(event);

        if (mode === 'move-all') {
            startBulkAlignment(event);
            return;
        }

        if (mode === 'calibrate') {
            addCalibrationPoint(point);
            return;
        }

        if (mode === 'rect') {
            rectState = {
                start: point,
                element: svgElement('rect', {
                    x: point.x,
                    y: point.y,
                    width: 0,
                    height: 0,
                    fill: 'rgba(13, 148, 136, 0.18)',
                    stroke: '#ffffff',
                    'stroke-width': 2,
                    'vector-effect': 'non-scaling-stroke',
                    'class': 'draft-rect'
                }),
                pointerId: event.pointerId
            };
            clearDraftLayers();
            draftLayer.appendChild(rectState.element);

            try {
                svg.setPointerCapture(event.pointerId);
            } catch (error) {
                /* Pointer capture is best-effort. */
            }
        }
    });

    svg.addEventListener('pointermove', function (event) {
        var point = toPoint(event);
        updateReadout(point);

        if (bulkState) {
            handleBulkAlignmentMove(event);
            return;
        }

        if (!rectState) {
            return;
        }

        var x = Math.min(rectState.start.x, point.x);
        var y = Math.min(rectState.start.y, point.y);
        var width = Math.abs(point.x - rectState.start.x);
        var height = Math.abs(point.y - rectState.start.y);

        rectState.element.setAttribute('x', x);
        rectState.element.setAttribute('y', y);
        rectState.element.setAttribute('width', width);
        rectState.element.setAttribute('height', height);

        setHint('New area: ' + formatMm(width) + ' × ' + formatMm(height));
    });

    svg.addEventListener('pointerup', function (event) {
        if (bulkState) {
            endBulkAlignment();
            return;
        }

        if (!rectState) {
            return;
        }

        var end = toPoint(event);
        var state = rectState;
        rectState = null;

        try {
            if (svg.hasPointerCapture(state.pointerId)) {
                svg.releasePointerCapture(state.pointerId);
            }
        } catch (error) {
            /* ignore */
        }

        finishRectangle(state.start, end);
    });

    svg.addEventListener('click', function (event) {
        if (!cfg.canManage || mode !== 'polygon' || editorOpen) {
            return;
        }

        event.preventDefault();
        polygonPoints.push(toPoint(event));
        drawPolygonDraft();
        setHint('Points: ' + polygonPoints.length + '. Double-click or press “Finish shape” to close.');
    });

    svg.addEventListener('dblclick', function (event) {
        if (!cfg.canManage || mode !== 'polygon') {
            return;
        }

        event.preventDefault();
        finishPolygon();
    });

    document.addEventListener('keydown', function (event) {
        var directions = {
            ArrowLeft: [-1, 0],
            ArrowRight: [1, 0],
            ArrowUp: [0, -1],
            ArrowDown: [0, 1]
        };
        var direction = directions[event.key];

        if (!direction || event.ctrlKey || event.metaKey || event.altKey
            || !editorOpen || selectedShapeId === null || mode !== 'select'
            || (createModal && !createModal.hidden)
            || (mapSettingsModal && !mapSettingsModal.hidden)
            || isNudgeTypingTarget(document.activeElement)) {
            return;
        }

        event.preventDefault();
        var step = event.shiftKey ? 10 : 1;
        nudgeSelectedShape(direction[0] * step, direction[1] * step);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && mapSettingsModal && !mapSettingsModal.hidden) {
            closeMapSettingsPanel();
            event.preventDefault();
            return;
        }

        if (event.key === 'Escape' && createModal && !createModal.hidden) {
            closeCreateAreaModal();
            event.preventDefault();
            return;
        }

        if (event.key === 'Escape') {
            if (editorOpen) {
                cancelEditor();
            } else if (areaMoveMode) {
                disableAreaMoveMode();
                setHint(defaultHint);
            } else if (mode !== 'select') {
                setMode('select');
            }
        }

        if ((event.key === 'Enter' || event.key === ' ') && mode === 'polygon' && polygonPoints.length >= 3) {
            if (document.activeElement === svg) {
                event.preventDefault();
                finishPolygon();
            }
        }
    });

    /* ---------------------------------------------------------------------
     | Shapes, list and editor
     * ------------------------------------------------------------------ */

    if (handleLayer) {
        handleLayer.addEventListener('pointerdown', function (event) {
            if (event.target && event.target.closest && event.target.closest('.resize-handle')) {
                event.stopPropagation();
                startResize(event);
            }
        });
    }

    function bindShapeInteractions(polygon) {
        if (cfg.canEditAreas && (polygon.getAttribute('data-renter-id') || '0') === '0') {
            polygon.classList.add('is-draggable');
        }

        polygon.addEventListener('pointerdown', function (event) {
            if (!cfg.canEditAreas || mode !== 'select' || event.button !== 0 || dragState) {
                return;
            }

            var assigned = (polygon.getAttribute('data-renter-id') || '0') !== '0';
            var focused = editorOpen && selectedShapeId !== null
                && String(selectedShapeId) === String(polygon.getAttribute('data-shape-id'));

            if (!areaMoveMode && !focused) {
                return;
            }
            if (assigned && !focused) {
                return;
            }

            startShapeDrag(polygon, event);
        });

        polygon.addEventListener('click', function (event) {
            if (suppressShapeClick || mode !== 'select') {
                return;
            }
            event.stopPropagation();
            if (cfg.canManage && !cfg.canEditAreas) {
                setHint('Calibrate the floor plan before adding or editing areas.');
                return;
            }
            selectShape(polygon.getAttribute('data-shape-id'));
        });

        polygon.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectShape(polygon.getAttribute('data-shape-id'));
            }
        });
    }

    document.querySelectorAll('.map-shape').forEach(bindShapeInteractions);

    function bindShapeListButton(button) {
        button.addEventListener('click', function () {
            selectShape(button.getAttribute('data-shape-select'), { focus: true });
        });
    }

    document.querySelectorAll('[data-shape-select]').forEach(bindShapeListButton);

    document.querySelectorAll('[data-filmstrip-scroll]').forEach(function (button) {
        button.addEventListener('click', function () {
            var track = document.getElementById('shape-list');
            if (!track) {
                return;
            }
            var direction = Number(button.getAttribute('data-filmstrip-scroll')) || 1;
            var axis = button.getAttribute('data-filmstrip-axis') === 'x' ? 'left' : 'top';
            if (axis === 'left') {
                track.scrollBy({
                    left: direction * Math.max(180, track.clientWidth * 0.75),
                    behavior: 'smooth'
                });
            } else {
                track.scrollBy({
                    top: direction * Math.max(180, track.clientHeight * 0.75),
                    behavior: 'smooth'
                });
            }
        });
    });

    if (stage) {
        stage.addEventListener('dblclick', function (event) {
            if (!cfg.canEditAreas || mode !== 'select' || editorOpen || areaMoveMode || geometrySaving) {
                return;
            }
            if (createModal && !createModal.hidden) {
                return;
            }
            if (event.target && event.target.closest
                && event.target.closest('.map-shape, .resize-handle')) {
                return;
            }

            var point = toPoint(event);
            if (!isFinite(point.x) || !isFinite(point.y)
                || point.x < 0 || point.y < 0
                || point.x > cfg.width || point.y > cfg.height) {
                return;
            }

            event.preventDefault();
            openCreateAreaModal(point);
        });
    }

    if (createModal) {
        createModal.querySelectorAll('[data-create-close]').forEach(function (button) {
            button.addEventListener('click', closeCreateAreaModal);
        });
    }

    if (createForm) {
        createForm.addEventListener('submit', handleCreateAreaSubmit);
    }

    if (shapeForm) {
        shapeForm.addEventListener('submit', function (event) {
            if (!actionInput) {
                return;
            }

            if (actionInput.value === 'save_shape') {
                event.preventDefault();
                saveNewShape();
            } else if (actionInput.value === 'update_shape') {
                event.preventDefault();
                saveExistingShape();
            }
        });
    }

    if (widthInput) {
        widthInput.addEventListener('input', updateDimensionPreview);
    }

    if (heightInput) {
        heightInput.addEventListener('input', updateDimensionPreview);
    }

    if (createWidthInput) {
        createWidthInput.addEventListener('input', updateCreateAreaPreview);
    }

    if (createHeightInput) {
        createHeightInput.addEventListener('input', updateCreateAreaPreview);
    }

    if (createReferenceSelect) {
        createReferenceSelect.addEventListener('change', updateCreateAreaPreview);
    }

    document.querySelectorAll('[data-map-mode]').forEach(function (button) {
        button.addEventListener('click', function () {
            setMode(button.getAttribute('data-map-mode'));
        });
    });

    if (finishButton) {
        finishButton.addEventListener('click', finishPolygon);
    }

    if (cancelButton) {
        cancelButton.addEventListener('click', function () {
            setMode('select');
        });
    }

    if (useMeasuredButton) {
        useMeasuredButton.addEventListener('click', function () {
            var points = usesMeasuredSize();
            if (points.length === 0) {
                setHint('Draw or select a shape first to use its measured size.');
                return;
            }

            setMeasuredDimensions(points);
            updateDimensionPreview();
            setHint('Measured size copied from the map scale.');
        });
    }

    if (colorInput) {
        colorInput.addEventListener('input', function () {
            if (colorValue) {
                colorValue.textContent = colorInput.value;
            }
            if (draftShape) {
                draftShape.color = colorInput.value;
                var draftPolygon = draftLayer.querySelector('polygon');
                if (draftPolygon) {
                    draftPolygon.setAttribute('fill', '#ffffff');
                    draftPolygon.setAttribute('stroke', shapeStrokeColor(colorInput.value));
                }
            }
        });
    }

    function cancelEditor() {
        if (shapeForm) {
            shapeForm.reset();
        }
        clearDraftLayers();
        hideEditorPanel();
        clearSelection();
        setMode('select');
        setHint(defaultHint);
    }

    document.querySelectorAll('[data-editor-cancel]').forEach(function (button) {
        button.addEventListener('click', cancelEditor);
    });

    /* ---------------------------------------------------------------------
     | Zoom
     * ------------------------------------------------------------------ */

    function applyZoom(value) {
        zoom = clamp(value, zoomSteps[0], zoomSteps[zoomSteps.length - 1]);
        stage.style.width = zoom + '%';
        if (zoomLabel) {
            zoomLabel.textContent = zoom + '%';
        }

        if (editorOpen && !areaMoveMode) {
            var target = currentResizeTarget();
            if (target) {
                showResizeHandle(target.points);
            } else {
                hideResizeHandle();
            }
        }
    }

    if (areaMoveToggle) {
        areaMoveToggle.addEventListener('click', function () {
            if (areaMoveMode) {
                setAreaMoveMode(false);
                setHint(defaultHint);
                return;
            }

            if (mode !== 'select') {
                setMode('select');
            }
            setAreaMoveMode(true);
        });
    }

    if (viewport) {
        viewport.addEventListener('pointerdown', function (event) {
            if (event.button !== 0 || panState || mode !== 'select') {
                return;
            }

            var target = event.target;
            if (target && target.closest && target.closest('.resize-handle')) {
                return;
            }

            var shape = target && target.closest ? target.closest('.map-shape') : null;
            var focused = editorOpen && selectedShapeId !== null && shape
                && String(selectedShapeId) === String(shape.getAttribute('data-shape-id'));
            if (shape && (areaMoveMode || focused) && shape.classList.contains('is-draggable')) {
                // The shape's own pointerdown handler starts the area drag.
                return;
            }

            startPan(event);
        });

        viewport.addEventListener('pointermove', function (event) {
            if (panState) {
                movePan(event);
            }
        });

        viewport.addEventListener('pointerup', function () {
            endPan();
        });

        viewport.addEventListener('pointercancel', function () {
            endPan();
        });
    }

    document.querySelectorAll('[data-zoom]').forEach(function (button) {
        button.addEventListener('click', function () {
            var action = button.getAttribute('data-zoom');

            if (action === 'reset') {
                applyZoom(100);
                return;
            }

            var index = zoomSteps.indexOf(zoom);
            if (index === -1) {
                index = 2;
            }

            applyZoom(zoomSteps[clamp(index + (action === 'in' ? 1 : -1), 0, zoomSteps.length - 1)]);
        });
    });

    svg.addEventListener('pointerleave', resetReadout);

    svg.addEventListener('pointercancel', function () {
        if (bulkState) {
            endBulkAlignment();
        }
    });

    /* ---------------------------------------------------------------------
     | Layout panel
     * ------------------------------------------------------------------ */

    function setPanelHidden(hidden, persist) {
        root.classList.toggle('is-floorplan-panel-hidden', hidden);

        if (panelToggle) {
            panelToggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
            panelToggle.setAttribute('aria-label', hidden ? 'Show settings panel' : 'Hide settings panel');
            panelToggle.setAttribute('title', hidden ? 'Show settings panel' : 'Hide settings panel');
        }
        if (panelToggleLabel) {
            panelToggleLabel.textContent = hidden ? 'Show panel' : 'Hide panel';
        }

        if (persist) {
            try {
                window.localStorage.setItem(panelKey, hidden ? '1' : '0');
            } catch (error) {
                /* localStorage may be unavailable */
            }
        }

        window.setTimeout(function () {
            window.dispatchEvent(new Event('resize'));
        }, 220);
    }

    if (panelToggle) {
        var panelStored = null;
        try {
            panelStored = window.localStorage.getItem(panelKey);
        } catch (error) {
            panelStored = null;
        }

        setPanelHidden(
            root.classList.contains('is-floorplan-panel-hidden') || panelStored === '1',
            false
        );

        panelToggle.addEventListener('click', function () {
            setPanelHidden(!root.classList.contains('is-floorplan-panel-hidden'), true);
        });
    }

    /* ---------------------------------------------------------------------
     | Init
     * ------------------------------------------------------------------ */

    if (backgroundToggle) {
        var backgroundStored = null;
        try {
            backgroundStored = window.localStorage.getItem(
                'asm.floorplan.background.' + (app.getAttribute('data-plan-id') || 'default')
            );
        } catch (error) {
            backgroundStored = null;
        }

        if (backgroundStored === '0') {
            setBackgroundVisible(false, false);
        } else {
            setBackgroundVisible(true, false);
        }

        backgroundToggle.addEventListener('change', function () {
            var visible = backgroundToggle.checked;
            setBackgroundVisible(visible, true);
            setHint(visible
                ? defaultHint
                : 'Background hidden — toggle Background to show the map.');
        });

        if (backgroundStored === '0') {
            setHint('Background hidden — toggle Background to show the map.');
        }
    }

    if (logoToggle) {
        var logoStored = null;
        try {
            logoStored = window.localStorage.getItem(
                'asm.floorplan.logos.' + (app.getAttribute('data-plan-id') || 'default')
            );
        } catch (error) {
            logoStored = null;
        }

        setLogoMode(logoStored === '1', false);
        logoToggle.addEventListener('change', function () {
            setLogoMode(logoToggle.checked, true);
        });
    }

    if (ownerColorInput) {
        var storedOwnerColor = null;
        try {
            storedOwnerColor = window.localStorage.getItem(
                'asm.floorplan.ownerColor.' + (app.getAttribute('data-plan-id') || 'default')
            );
        } catch (error) {
            storedOwnerColor = null;
        }

        if (storedOwnerColor && /^#[0-9a-f]{6}$/i.test(storedOwnerColor)) {
            applyOwnerBorderColor(storedOwnerColor, false);
        } else {
            refreshShapeStrokes();
        }

        ownerColorInput.addEventListener('input', function () {
            applyOwnerBorderColor(ownerColorInput.value, false);
        });
        ownerColorInput.addEventListener('change', function () {
            applyOwnerBorderColor(ownerColorInput.value, true);
        });
    }

    if (contractColorInput) {
        var storedContractColor = null;
        try {
            storedContractColor = window.localStorage.getItem(
                'asm.floorplan.contractColor.' + (app.getAttribute('data-plan-id') || 'default')
            );
        } catch (error) {
            storedContractColor = null;
        }

        if (storedContractColor && /^#[0-9a-f]{6}$/i.test(storedContractColor)) {
            applyContractBorderColor(storedContractColor, false);
        } else {
            refreshShapeStrokes();
        }

        contractColorInput.addEventListener('input', function () {
            applyContractBorderColor(contractColorInput.value, false);
        });
        contractColorInput.addEventListener('change', function () {
            applyContractBorderColor(contractColorInput.value, true);
        });
    }

    if (cfg.canManage && (cfg.autoCalibrate || cfg.scale <= 0)) {
        openMapSettingsPanel();
    }

    updateSidePanelIdle();
    applyZoom(100);
    updateToolButtons();
    setHint(defaultHint);

    if (backgroundToggle && backgroundToggle.checked === false) {
        setHint('Background hidden — toggle Background to show the map.');
    }

    if (cfg.canManage && cfg.autoCalibrate) {
        setMode('calibrate');
        setHint('New background image — click two points of a known distance, then enter its real length.');
    } else if (cfg.canManage && cfg.autoAlign && document.querySelectorAll('.map-shape').length > 0) {
        setMode('move-all');
        setHint('Image replaced — drag the map to line up all areas, then release to save.');
    }

    if (calibFields.meters) {
        calibFields.meters.addEventListener('input', updateCalibrationPreview);
    }
    updateCalibrationPreview();

    if (calibForm) {
        calibForm.addEventListener('submit', function (event) {
            if (!calibFields.p1x || calibFields.p1x.value === '') {
                event.preventDefault();
                setHint('Click two points on the map before saving the calibration.');
            }
        });
    }
})();
