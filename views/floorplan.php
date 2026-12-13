<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $plan */
/** @var list<array<string, mixed>> $shapes */
/** @var list<array<string, mixed>> $customers */
/** @var bool $canManage */
/** @var bool $canEditAreas */
/** @var bool $autoCalibrate */
/** @var float $scale */
/** @var array<string, mixed>|null $calibration */
/** @var string $imageUrl */

$hasPlan = $plan !== null;
$imageWidth = $hasPlan ? (int) $plan['image_width'] : 0;
$imageHeight = $hasPlan ? (int) $plan['image_height'] : 0;
$scaleLabel = $scale > 0 ? number_format($scale, 2) . ' px/m' : 'Not calibrated';

// A listed area turns red when one of its listed dimensions is not a whole number.
$dimensionIsWhole = static function (?float $value): bool {
    if ($value === null) {
        return true;
    }
    $rounded = round($value, 2);

    return abs($rounded - round($rounded)) < 0.005;
};
$calibrationMeters = is_array($calibration) && isset($calibration['meters']) ? (float) $calibration['meters'] : null;
$calibrationP1 = is_array($calibration['p1'] ?? null) && count($calibration['p1']) >= 2 ? $calibration['p1'] : null;
$calibrationP2 = is_array($calibration['p2'] ?? null) && count($calibration['p2']) >= 2 ? $calibration['p2'] : null;
$calibrationPixels = null;
if ($calibrationP1 !== null && $calibrationP2 !== null) {
    $calibrationPixels = hypot((float) $calibrationP2[0] - (float) $calibrationP1[0], (float) $calibrationP2[1] - (float) $calibrationP1[1]);
} elseif (is_array($calibration) && isset($calibration['pixels'])) {
    $calibrationPixels = (float) $calibration['pixels'];
}
$knownDistanceValue = $calibrationMeters !== null && $calibrationMeters > 0
    ? rtrim(rtrim(number_format($calibrationMeters, 2, '.', ''), '0'), '.')
    : '10';
$calibrationPreview = '';
if ($calibrationPixels !== null && $calibrationMeters !== null && $calibrationMeters > 0) {
    $calibrationPreview = number_format($calibrationPixels, 0) . ' px ÷ '
        . number_format($calibrationMeters, 2) . ' m = '
        . number_format($calibrationPixels / $calibrationMeters, 2) . ' px/m';
}
$canRecalculate = $calibrationP1 !== null && $calibrationP2 !== null;
$calibrationStatus = $canRecalculate
    ? 'Existing line: ' . number_format((float) $calibrationPixels, 0) . ' px. Change the known distance and save, or draw a new line with Calibrate.'
    : 'Choose Calibrate, then click the two ends of a known distance on the map.';
$totalArea = 0.0;
foreach ($shapes as $shape) {
    $totalArea += (float) ($shape['area_m2'] ?? 0);
}

$wrapShapeText = static function (string $text, int $maxChars, int $maxLines): array {
    $text = trim($text);
    if ($text === '') {
        return [];
    }

    $maxChars = max(3, $maxChars);
    $words = preg_split('/\s+/u', $text) ?: [];
    $lines = [];
    $line = '';

    foreach ($words as $word) {
        if ($line === '') {
            $candidate = $word;
        } else {
            $candidate = $line . ' ' . $word;
        }

        if (mb_strlen($candidate) <= $maxChars) {
            $line = $candidate;
            continue;
        }

        if ($line !== '') {
            $lines[] = $line;
            $line = '';
        }

        while (mb_strlen($word) > $maxChars) {
            $lines[] = mb_substr($word, 0, $maxChars);
            $word = mb_substr($word, $maxChars);
        }
        $line = $word;
    }

    if ($line !== '') {
        $lines[] = $line;
    }

    if (count($lines) > $maxLines) {
        $lines = array_slice($lines, 0, $maxLines);
        $lines[$maxLines - 1] = rtrim(mb_substr($lines[$maxLines - 1], 0, max(1, $maxChars - 1))) . '…';
    }

    return array_values(array_filter($lines, static fn (string $value): bool => $value !== ''));
};
?>
<?php if (!$hasPlan): ?>
    <div class="floorplan-empty">
        <section class="card">
            <div class="card__body map-empty-hero">
                <span class="map-empty-hero__art"><?= icon('layers', 30) ?></span>
                <h2>Start with a draft floor plan</h2>
                <p>
                    Upload an image of your venue, enter its real size, then calibrate a known distance.
                    You can then create areas for each exhibition area and record its width and
                    height in metres.
                </p>
                <ol class="map-steps">
                    <li><strong>Upload</strong><span>JPG, PNG or WebP up to 10 MB.</span></li>
                    <li><strong>Calibrate</strong><span>Click two points of a known distance and enter its length.</span></li>
                    <li><strong>Draw areas</strong><span>Trace each booth or exhibition area and set its size.</span></li>
                </ol>
            </div>
        </section>

        <?php if ($canManage): ?>
            <section class="card">
                <header class="card__head">
                    <div>
                        <h2>Map settings</h2>
                        <p>Upload the draft map and its real dimensions.</p>
                    </div>
                </header>
                <div class="card__body">
                    <?php require VIEW_PATH . '/partials/floorplan-settings.php'; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php
    $imageSrc = $imageUrl . '?v=' . rawurlencode(substr(md5((string) $plan['image_path'] . (string) $plan['updated_at']), 0, 10));
    $labelFontSize = max(16, min(44, (int) round($imageWidth * 0.016)));
    ?>
    <?php if ($scale <= 0): ?>
        <div class="alert alert--warning floorplan-warning" role="alert">
            <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
            <div>
                <p><strong>Floor plan not calibrated.</strong> Adding or editing areas is disabled until the scale is calibrated. You can still move, zoom and view the map.</p>
                <?php if ($canManage): ?>
                    <p class="floorplan-warning__actions">
                        Use <strong>Calibrate</strong> or open <a href="#map-settings">Map settings</a> to set the real map width/height.
                    </p>
                <?php else: ?>
                    <p class="floorplan-warning__actions">Ask a manager to calibrate this floor plan.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    <div class="floorplan-layout is-side-idle"
         id="floorplan-app"
         data-image-width="<?= $imageWidth ?>"
         data-image-height="<?= $imageHeight ?>"
         data-scale="<?= e((string) $scale) ?>"
         data-can-manage="<?= $canManage ? '1' : '0' ?>"
         data-can-edit-areas="<?= $canEditAreas ? '1' : '0' ?>"
         data-auto-align="<?= $autoAlign ? '1' : '0' ?>"
         data-auto-calibrate="<?= $autoCalibrate ? '1' : '0' ?>"
         data-plan-id="<?= (int) $plan['id'] ?>"
>

        <section class="card map-card">
            <div class="map-toolbar">
                <?php if ($canManage): ?>
                    <div class="tool-group" role="group" aria-label="Floor plan tools">
                        <button type="button" class="tool-btn is-active" data-map-mode="select" aria-pressed="true" title="Select areas">
                            <?= icon('cursor', 17) ?><span>Select</span>
                        </button>
                        <button type="button" class="tool-btn" data-map-mode="calibrate" aria-pressed="false" title="Calibrate the scale">
                            <?= icon('ruler', 17) ?><span>Calibrate</span>
                        </button>
                        <button type="button" class="tool-btn" data-map-mode="rect" aria-pressed="false"
                                title="<?= $canEditAreas ? 'Create a new area' : 'Calibrate the floor plan first' ?>"
                                <?= $canEditAreas ? '' : 'disabled aria-disabled="true"' ?>>
                            <?= icon('square', 17) ?><span>Create Area</span>
                        </button>
                        <?php if ($shapes !== [] && $canEditAreas): ?>
                            <button type="button" class="tool-btn" data-map-mode="move-all" aria-pressed="false" title="Move every area together">
                                <?= icon('move', 17) ?><span>Align all</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="map-toolbar__actions">
                        <button type="button" class="btn btn--xs btn--primary" data-finish-shape hidden>
                            <?= icon('check', 15) ?><span>Finish shape</span>
                        </button>
                        <button type="button" class="btn btn--xs btn--ghost" data-cancel-draft hidden>
                            <?= icon('x', 15) ?><span>Cancel</span>
                        </button>
                    </div>
                <?php else: ?>
                    <span class="map-toolbar__title">
                        <?= icon('layers', 17) ?><span><?= e($plan['name']) ?></span>
                    </span>
                <?php endif; ?>

                <button type="button" class="btn btn--sm btn--ghost map-pan-btn" data-move-area-toggle
                        aria-pressed="false" title="Enable dragging areas; otherwise dragging moves the map">
                    <?= icon('move', 17) ?><span>Move area</span>
                </button>

                <div class="zoom-group" aria-label="Zoom">
                    <button type="button" class="icon-btn" data-zoom="out" aria-label="Zoom out"><?= icon('zoom-out', 18) ?></button>
                    <span class="zoom-group__value" id="zoom-label">100%</span>
                    <button type="button" class="icon-btn" data-zoom="in" aria-label="Zoom in"><?= icon('zoom-in', 18) ?></button>
                    <button type="button" class="icon-btn" data-zoom="reset" aria-label="Reset zoom"><?= icon('maximize', 17) ?></button>
                </div>

                <label class="map-bg-toggle map-bg-toggle--toolbar" title="Show or hide the background map">
                    <input type="checkbox" id="background-toggle" checked>
                    <span class="switch__track" aria-hidden="true"></span>
                    <span>Background</span>
                </label>

                <label class="map-bg-toggle map-bg-toggle--toolbar" title="Show owner logos instead of customer names">
                    <input type="checkbox" id="logo-toggle">
                    <span class="switch__track" aria-hidden="true"></span>
                    <span>Logo</span>
                </label>

                <label class="map-owner-color" title="Border colour for areas under a contract">
                    <span>Contract</span>
                    <input type="color" id="contract-color" value="#2563eb" aria-label="Contract area border colour">
                </label>

                <label class="map-owner-color" title="Border colour for areas with an owner (auction winners and assigned owners)">
                    <span>Auction</span>
                    <input type="color" id="auction-color" value="#f97316" aria-label="Auction winner area border colour">
                </label>

                <?php if ($canManage): ?>
                    <button type="button" class="btn btn--sm btn--ghost" data-map-settings-open
                            aria-controls="map-settings-modal" aria-expanded="false"
                            title="Open Map &amp; scale settings">
                        <?= icon('settings', 17) ?><span>Map &amp; scale</span>
                    </button>
                <?php endif; ?>

                <button type="button" class="btn btn--sm btn--ghost map-panel-toggle" data-panel-toggle
                        aria-controls="floorplan-side" aria-expanded="true"
                        aria-label="Hide settings panel" title="Hide settings panel">
                    <?= icon('panel-right', 17) ?><span data-panel-toggle-label>Hide panel</span>
                </button>
            </div>

            <div class="map-viewport" id="map-viewport">
                <div class="map-stage" id="map-stage">
                    <img id="floorplan-image"
                         class="map-image"
                         src="<?= e($imageSrc) ?>"
                         alt="<?= e($plan['name']) ?>"
                         width="<?= $imageWidth ?>"
                         height="<?= $imageHeight ?>"
                         draggable="false">

                    <svg class="map-overlay"
                         id="map-overlay"
                         viewBox="0 0 <?= $imageWidth ?> <?= $imageHeight ?>"
                         preserveAspectRatio="none"
                         role="group"
                         aria-label="Areas drawn on the floor plan">
                        <?php foreach ($shapes as $shape): ?>
                            <?php
                            $shapeAreaId = $shape['area_id'] !== null ? (int) $shape['area_id'] : 0;
                            $shapeLabel = mb_strtoupper((string) $shape['label'], 'UTF-8');
                            $shapeOwner = trim((string) ($shape['renter_company_en'] ?: $shape['renter_company_th'] ?: ''));
                            $shapeOwnerLogoUrl = (string) ($shape['renter_logo_url'] ?? '');
                            $shapeDimension = trim((string) ($shape['dimensions'] ?? ''));
                            if ($shapeDimension === 'Not calibrated') {
                                $shapeDimension = '';
                            }
                            $shapeSecondary = $shapeOwner !== '' ? $shapeOwner : $shapeDimension;
                            $shapeBoxWidth = (float) $shape['width_px'];
                            $shapeBoxHeight = (float) $shape['height_px'];
                            // Every area gets its label on the map. Only slivers too small to hold
                            // a letter are skipped, and owner text/logos need a little more room.
                            $showLabel = $shapeBoxWidth >= 16 && $shapeBoxHeight >= 12;
                            $showSecondary = $showLabel && $shapeBoxWidth >= 80 && $shapeBoxHeight >= 45;
                            // Shrink the font so the longest word still fits, instead of chopping it.
                            $shapeLongestWord = 1;
                            foreach (preg_split('/\s+/u', $shapeLabel) ?: [] as $shapeWord) {
                                $shapeLongestWord = max($shapeLongestWord, mb_strlen($shapeWord));
                            }
                            $shapeFontFit = ($shapeBoxWidth * 0.84) / max(1, $shapeLongestWord * 0.60);
                            $shapeFont = $showLabel
                                ? max(6, min($labelFontSize, (int) round($shapeBoxHeight * 0.30), (int) floor($shapeFontFit)))
                                : 0;
                            $shapeOwnerFont = max(10, (int) round($shapeFont * 0.46));
                            $labelChars = max(3, (int) floor(($shapeBoxWidth * 0.84) / max(1, $shapeFont * 0.60)));
                            if ($shapeLongestWord * $shapeFont * 0.60 <= $shapeBoxWidth * 0.90) {
                                $labelChars = max($labelChars, $shapeLongestWord);
                            }
                            $ownerChars = max(3, (int) floor(($shapeBoxWidth * 0.84) / max(1, $shapeOwnerFont * 0.60)));
                            $labelLines = $showLabel ? $wrapShapeText($shapeLabel, $labelChars, 2) : [];
                            $ownerLines = $showSecondary && $shapeSecondary !== '' ? $wrapShapeText($shapeSecondary, $ownerChars, 2) : [];
                            $labelLineHeight = $shapeFont * 1.08;
                            $ownerLineHeight = $shapeOwnerFont * 1.12;
                            $shapeLogoSize = $showSecondary
                                && $shapeOwnerLogoUrl !== ''
                                && $shapeBoxWidth >= 140
                                && $shapeBoxHeight >= 90
                                ? max(64.0, min(360.0, $shapeBoxWidth * 0.45, $shapeBoxHeight * 0.55))
                                : 0.0;
                            $ownerGap = ($ownerLines !== [] || $shapeLogoSize > 0) ? $shapeFont * 0.12 : 0.0;
                            $labelBlockHeight = count($labelLines) * $labelLineHeight;
                            $ownerBlockHeight = count($ownerLines) * $ownerLineHeight;
                            $labelTop = (float) $shape['center_y']
                                - (($labelBlockHeight + $ownerGap + $ownerBlockHeight) / 2);
                            $labelStartY = $labelTop + ($labelLineHeight / 2);
                            $ownerTop = $labelTop + $labelBlockHeight + $ownerGap;
                            $ownerStartY = $ownerTop + ($ownerLineHeight / 2);
                            $ownerLogoX = ((float) $shape['center_x']) - ($shapeLogoSize / 2);
                            $ownerLogoY = $ownerTop + (($ownerBlockHeight - $shapeLogoSize) / 2);
                            ?>
                            <?php
                            $shapeContracted = (int) ($shape['has_contract'] ?? 0) > 0;
                            $shapeOwned = (int) ($shape['customer_registration_id'] ?? 0) > 0;
                            // Contract wins, then any owner uses the Auction colour.
                            $shapeStroke = $shapeContracted
                                ? '#2563eb'
                                : ($shapeOwned ? '#f97316' : '#94a3b8');
                            ?>
                            <g class="map-shape-group<?= $shapeLogoSize > 0 ? ' has-owner-logo' : '' ?>">
                                <polygon class="map-shape"
                                         points="<?= e($shape['polygon']) ?>"
                                         fill="#ffffff"
                                         fill-opacity="1"
                                         stroke="<?= e($shapeStroke) ?>"
                                         stroke-width="2"
                                         vector-effect="non-scaling-stroke"
                                         tabindex="0"
                                         role="button"
                                         aria-label="<?= e($shapeLabel . ($shape['area_name'] !== null ? ' — ' . $shape['area_name'] : '')) ?>"
                                         data-shape-id="<?= (int) $shape['id'] ?>"
                                         data-label="<?= e($shapeLabel) ?>"
                                         data-color="<?= e($shape['color']) ?>"
                                         data-area-id="<?= $shapeAreaId ?>"
                                         data-area-name="<?= e((string) ($shape['area_name'] ?? '')) ?>"
                                         data-area-code="<?= e((string) ($shape['area_code'] ?? '')) ?>"
                                         data-area-location="<?= e((string) ($shape['area_location'] ?? '')) ?>"
                                         data-area-capacity="<?= (int) ($shape['area_capacity'] ?? 0) ?>"
                                         data-area-active="<?= (int) ($shape['area_active'] ?? 0) ?>"
                                         data-dimensions="<?= e((string) $shape['dimensions']) ?>"
                                         data-sqm="<?= $shape['area_m2'] !== null ? e(number_format((float) $shape['area_m2'], 1)) : '' ?>"
                                         data-width-m="<?= $shape['stored_width_m'] !== null ? e(number_format((float) $shape['stored_width_m'], 2, '.', '')) : '' ?>"
                                         data-height-m="<?= $shape['stored_height_m'] !== null ? e(number_format((float) $shape['stored_height_m'], 2, '.', '')) : '' ?>"
                                         data-measured-width="<?= $shape['measured_width_m'] !== null ? e(number_format((float) $shape['measured_width_m'], 2, '.', '')) : '' ?>"
                                         data-measured-height="<?= $shape['measured_height_m'] !== null ? e(number_format((float) $shape['measured_height_m'], 2, '.', '')) : '' ?>"
                                         data-notes="<?= e((string) ($shape['notes'] ?? '')) ?>"
                                         data-renter-id="<?= (int) ($shape['customer_registration_id'] ?? 0) ?>"
                                         data-has-contract="<?= $shapeContracted ? '1' : '0' ?>"
                                         data-has-owner="<?= $shapeOwned ? '1' : '0' ?>"
                                         data-renter-name="<?= e($shapeOwner) ?>"
                                         data-renter-logo-url="<?= e((string) ($shape['renter_logo_url'] ?? '')) ?>"
                                         data-shape-type="<?= e((string) $shape['shape_type']) ?>"></polygon>
                                <?php if ($showLabel && $shapeFont > 0 && $labelLines !== []): ?>
                                    <text class="map-shape__label"
                                          x="<?= e((string) $shape['center_x']) ?>"
                                          y="<?= e((string) $labelStartY) ?>"
                                          font-size="<?= (int) $shapeFont ?>"
                                          text-anchor="middle"
                                          dominant-baseline="middle">
                                        <?php foreach ($labelLines as $index => $line): ?>
                                            <tspan x="<?= e((string) $shape['center_x']) ?>" dy="<?= $index === 0 ? '0' : e((string) $labelLineHeight) ?>"><?= e($line) ?></tspan>
                                        <?php endforeach; ?>
                                    </text>
                                    <?php if ($ownerLines !== []): ?>
                                        <text class="<?= $shapeOwner !== '' ? 'map-shape__owner' : 'map-shape__dimension' ?>"
                                              x="<?= e((string) $shape['center_x']) ?>"
                                              y="<?= e((string) $ownerStartY) ?>"
                                              font-size="<?= (int) $shapeOwnerFont ?>"
                                              text-anchor="middle"
                                              dominant-baseline="middle">
                                            <?php foreach ($ownerLines as $index => $line): ?>
                                                <tspan x="<?= e((string) $shape['center_x']) ?>" dy="<?= $index === 0 ? '0' : e((string) $ownerLineHeight) ?>"><?= e($line) ?></tspan>
                                            <?php endforeach; ?>
                                        </text>
                                    <?php endif; ?>
                                    <?php if ($shapeLogoSize > 0): ?>
                                        <image class="map-shape__owner-logo"
                                               href="<?= e($shapeOwnerLogoUrl) ?>"
                                               x="<?= e((string) $ownerLogoX) ?>"
                                               y="<?= e((string) $ownerLogoY) ?>"
                                               width="<?= e((string) $shapeLogoSize) ?>"
                                               height="<?= e((string) $shapeLogoSize) ?>"
                                               preserveAspectRatio="xMidYMid meet"></image>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </g>
                        <?php endforeach; ?>

                        <?php if ($calibration !== null): ?>
                            <?php
                            $p1 = $calibration['p1'] ?? null;
                            $p2 = $calibration['p2'] ?? null;
                            $midX = is_array($p1) && is_array($p2) ? ((float) $p1[0] + (float) $p2[0]) / 2 : 0;
                            $midY = is_array($p1) && is_array($p2) ? ((float) $p1[1] + (float) $p2[1]) / 2 : 0;
                            ?>
                            <?php if (is_array($p1) && is_array($p2)): ?>
                                <g class="calibration-mark" aria-hidden="true">
                                    <line x1="<?= (float) $p1[0] ?>" y1="<?= (float) $p1[1] ?>"
                                          x2="<?= (float) $p2[0] ?>" y2="<?= (float) $p2[1] ?>"
                                          class="calibration-line" vector-effect="non-scaling-stroke"></line>
                                    <circle cx="<?= (float) $p1[0] ?>" cy="<?= (float) $p1[1] ?>" r="5" class="calibration-point" vector-effect="non-scaling-stroke"></circle>
                                    <circle cx="<?= (float) $p2[0] ?>" cy="<?= (float) $p2[1] ?>" r="5" class="calibration-point" vector-effect="non-scaling-stroke"></circle>
                                    <text x="<?= $midX ?>" y="<?= $midY - 10 ?>" class="calibration-label" text-anchor="middle">
                                        <?= e(number_format((float) ($calibrationMeters ?? 0), 2)) ?> m
                                    </text>
                                </g>
                            <?php endif; ?>
                        <?php endif; ?>

                        <g id="draft-layer"></g>
                        <g id="resize-handle-layer"></g>
                    </svg>
                </div>
            </div>

            <div class="map-status">
                <span class="map-status__hint" id="map-hint">
                    <?= $canManage
                        ? 'Select or drag an area; double-click empty map to create. Drag to pan; zoom for detail.'
                        : 'Click an area for details. Drag the map to pan; use + to zoom in.' ?>
                </span>

                <div class="map-status__tools">
                    <span class="map-status__readout" id="map-readout">
                        <?= $scale > 0 ? e(number_format($scale, 2)) . ' px/m' : 'Scale not calibrated' ?>
                    </span>
                </div>
            </div>

            <div class="area-toolbar" aria-label="Select an area">
                <div class="area-toolbar__bar">
                    <div class="area-toolbar__title">
                        <strong>Areas</strong>
                        <span id="shapes-summary"><?= count($shapes) ?> drawn<?= $scale > 0 && $totalArea > 0 ? ' · ' . e(number_format($totalArea, 1)) . ' m² total' : '' ?></span>
                    </div>
                    <div class="area-toolbar__nav">
                        <button type="button" class="map-filmstrip__nav" data-filmstrip-scroll="-1" data-filmstrip-axis="x" aria-label="Scroll areas left">
                            <?= icon('chevron-left', 15) ?>
                        </button>
                        <button type="button" class="map-filmstrip__nav" data-filmstrip-scroll="1" data-filmstrip-axis="x" aria-label="Scroll areas right">
                            <?= icon('chevron-right', 15) ?>
                        </button>
                    </div>
                </div>
                <div class="shape-list area-toolbar__track" id="shape-list">
                    <?php if ($shapes === []): ?>
                        <span class="map-filmstrip__empty">
                            <?= $canManage
                                ? 'No areas yet. Choose Create Area and draw over the map.'
                                : 'No areas have been drawn on this map yet.' ?>
                        </span>
                    <?php else: ?>
                        <?php foreach ($shapes as $shape): ?>
                            <?php
                            $filmOwner = trim((string) ($shape['renter_company_en'] ?: $shape['renter_company_th'] ?: ''));
                            $filmWidth = $shape['stored_width_m'] ?? $shape['measured_width_m'] ?? null;
                            $filmHeight = $shape['stored_height_m'] ?? $shape['measured_height_m'] ?? null;
                            $filmWarning = !$dimensionIsWhole($filmWidth !== null ? (float) $filmWidth : null)
                                || !$dimensionIsWhole($filmHeight !== null ? (float) $filmHeight : null);
                            ?>
                            <button type="button" class="shape-list__item<?= $filmWarning ? ' shape-list__item--dimension-warning' : '' ?>"
                                    data-shape-select="<?= (int) $shape['id'] ?>">
                                <span class="shape-list__text">
                                    <strong><?= e($shape['label']) ?></strong>
                                    <small class="shape-list__dimensions">
                                        <?= e($shape['dimensions']) ?><?= $shape['area_m2'] !== null ? ' · ' . e(number_format((float) $shape['area_m2'], 1)) . ' m²' : '' ?>
                                    </small>
                                    <?php if ($filmOwner !== ''): ?>
                                        <small class="shape-list__owner">Owner: <?= e($filmOwner) ?></small>
                                    <?php endif; ?>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </section>

        <aside class="floorplan-side" id="floorplan-side">
            <?php if ($canManage): ?>
            <details class="card map-panel" id="shape-editor" hidden>
                    <summary class="card__head map-panel__summary">
                        <div>
                            <h2 id="editor-title">Selected area</h2>
                            <p id="editor-subtitle">Edit the details of this area.</p>
                        </div>
                        <span class="side-panel__chevron"><?= icon('chevron-down', 16) ?></span>
                    </summary>

                    <div class="shape-editor-actions">
                        <button type="button" class="btn btn--ghost" data-editor-cancel>Close</button>
                        <button type="submit" class="btn btn--primary" id="shape-submit" form="shape-form">Save area</button>
                    </div>

                    <form method="post" action="<?= e(url('floorplan.php')) ?>" class="card__body form-stack" id="shape-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" id="shape-action" value="save_shape">
                        <input type="hidden" name="shape_id" id="shape-id" value="">
                        <input type="hidden" name="points" id="shape-points" value="">
                        <input type="hidden" name="shape_type" id="shape-type" value="">

                        <div class="field">
                            <label for="shape-label">Label</label>
                            <input id="shape-label" name="label" type="text" maxlength="120" placeholder="e.g. Booth A09">
                        </div>

                        <div class="field">
                            <label for="shape-renter">Renter / owner</label>
                            <input id="shape-renter-filter" class="shape-renter-filter" type="search"
                                   placeholder="Search auction no. or customer…" autocomplete="off">
                            <select id="shape-renter" name="customer_registration_id">
                                <option value="0">— Vacant / no renter —</option>
                                <?php foreach ($customers as $customer): ?>
                                    <?php
                                    $customerName = (string) ($customer['company_name_en'] ?: $customer['company_name_th'] ?: $customer['reg_no']);
                                    $auctionNo = trim((string) ($customer['auction_no'] ?? ''));
                                    $customerText = ($auctionNo !== '' ? $auctionNo : 'No auction')
                                        . ' · ' . $customerName;
                                    ?>
                                    <option value="<?= (int) $customer['id'] ?>"><?= e($customerText) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="field__hint">Choose the customer who owns or rents this area. Changes save with the area.</p>
                            <p class="field__hint shape-renter-lock" id="shape-renter-lock" hidden>
                                <?= icon('lock', 13) ?> Owner assigned — drag this selected area to move it. Unassign the owner to resize.
                            </p>
                        </div>

                        <div class="form-row">
                            <div class="field">
                                <label for="shape-width">Width (m) <span class="optional">optional</span></label>
                                <input id="shape-width" name="width_m" type="number" min="0.01" max="5000" step="0.01"
                                       inputmode="decimal" placeholder="e.g. 9.5">
                            </div>
                            <div class="field">
                                <label for="shape-height">Height (m) <span class="optional">optional</span></label>
                                <input id="shape-height" name="height_m" type="number" min="0.01" max="5000" step="0.01"
                                       inputmode="decimal" placeholder="e.g. 4.5">
                            </div>
                        </div>
                        <div class="dimension-actions">
                            <p class="field__hint">When the map is calibrated, changing Width/Height resizes the outline from its top-left on save. Dragging the bottom-right handle also updates these values.</p>
                            <button type="button" class="btn btn--ghost btn--xs" id="use-measured" hidden>Use measured size</button>
                        </div>
                        <p class="field__hint dimension-preview" id="shape-dimension-preview" hidden aria-live="polite"></p>
                        <p class="field__hint shape-nudge-hint">Drag the selected area on the map to move it, or use the arrow keys to nudge it by 1 px. Hold Shift for 10 px.</p>

                        <div class="form-row">
                            <div class="field">
                                <label for="shape-notes">Note <span class="optional">optional</span></label>
                                <input id="shape-notes" name="notes" type="text" maxlength="255" placeholder="e.g. corner booth">
                            </div>
                        </div>

                        <div class="shape-metrics" id="shape-metrics" hidden>
                            <div class="map-stat">
                                <span>Measured size</span>
                                <strong id="metric-size">—</strong>
                            </div>
                            <div class="map-stat">
                                <span>Measured area</span>
                                <strong id="metric-area">—</strong>
                            </div>
                        </div>

                        <div class="shape-split" id="shape-split-actions" hidden>
                            <div class="shape-split__head">
                                <strong>Split area</strong>
                                <span>Divide this area into equal parts.</span>
                            </div>
                            <div class="form-row">
                                <div class="field">
                                    <label for="shape-split-direction">Direction</label>
                                    <select id="shape-split-direction">
                                        <option value="vertical">Vertical — left / right</option>
                                        <option value="horizontal">Horizontal — top / bottom</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="shape-split-parts">Parts</label>
                                    <input id="shape-split-parts" type="number" min="2" max="20" step="1" value="2"
                                           inputmode="numeric">
                                </div>
                                <button type="button" class="btn btn--ghost" id="shape-split-button">
                                    <?= icon('layout', 16) ?><span>Split area</span>
                                </button>
                            </div>
                            <p class="field__hint">Splits into equal parts (2–20). All new areas keep the current renter, colour and note.</p>
                        </div>

                    </form>

                    <form method="post" action="<?= e(url('floorplan.php')) ?>" id="shape-split-form" hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="split_shape">
                        <input type="hidden" name="shape_id" id="split-shape-id" value="">
                        <input type="hidden" name="direction" id="split-direction" value="vertical">
                        <input type="hidden" name="parts" id="split-parts" value="2">
                    </form>

                    <form method="post" action="<?= e(url('floorplan.php')) ?>" class="map-delete" id="shape-delete-form"
                          data-confirm="Remove this area from the floor plan?" hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_shape">
                        <input type="hidden" name="shape_id" id="shape-delete-id" value="">
                        <button type="submit" class="btn btn--ghost btn--danger-text btn--sm">
                            <?= icon('trash', 15) ?><span>Delete area</span>
                        </button>
                    </form>

                    <form method="post" action="<?= e(url('floorplan.php')) ?>" id="shape-move-form" hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="move_shape">
                        <input type="hidden" name="shape_id" id="move-shape-id" value="">
                        <input type="hidden" name="points" id="move-shape-points" value="">
                        <input type="hidden" name="focus_move" id="move-focus" value="0">
                    </form>

                    <form method="post" action="<?= e(url('floorplan.php')) ?>" id="shapes-move-form" hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="move_all_shapes">
                        <input type="hidden" name="moves" id="shapes-move-input" value="">
                    </form>

                    <form method="post" action="<?= e(url('floorplan.php')) ?>" id="shape-resize-form" hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="resize_shape">
                        <input type="hidden" name="shape_id" id="resize-shape-id" value="">
                        <input type="hidden" name="points" id="resize-shape-points" value="">
                    </form>

                </section>
            <?php else: ?>
                <section class="card map-panel" id="viewer-selected" hidden>
                    <header class="card__head">
                        <div>
                            <h2>Selected area</h2>
                            <p>Details from the floor plan.</p>
                        </div>
                    </header>
                    <div class="card__body">
                        <h3 class="map-selected-title" id="viewer-label">—</h3>
                        <p class="map-meta" id="viewer-dims"></p>
                        <p class="map-meta" id="viewer-notes" hidden></p>
                        <a class="btn btn--ghost btn--block" href="<?= e(url('areas.php')) ?>">Browse all areas</a>
                    </div>
                </details>
            <?php endif; ?>
        </aside>
    </div>

    <?php if ($canManage): ?>
        <div class="create-modal map-settings-modal" id="map-settings-modal" hidden>
            <div class="create-modal__backdrop" data-map-settings-close></div>
            <div class="create-modal__dialog map-settings-dialog" role="dialog" aria-modal="true"
                 aria-labelledby="map-settings-modal-title">
                <header class="create-modal__head">
                    <div>
                        <h2 id="map-settings-modal-title">Map &amp; scale</h2>
                        <p>Background image, calibration and real size.</p>
                    </div>
                    <button type="button" class="icon-btn" data-map-settings-close aria-label="Close map settings">&times;</button>
                </header>
                <div class="map-settings-dialog__body">
            <details class="map-panel map-settings-panel" id="map-settings" <?= $scale <= 0 || $autoCalibrate ? 'open' : '' ?>>
                <summary class="card__head map-panel__summary">
                    <div>
                        <h2>Map &amp; scale</h2>
                        <p>Background image, calibration and real size.</p>
                    </div>
                    <span class="map-panel__state">
                        <span class="badge badge--<?= $scale > 0 ? 'teal' : 'muted' ?>"><?= e($scaleLabel) ?></span>
                        <span class="side-panel__chevron"><?= icon('chevron-down', 16) ?></span>
                    </span>
                </summary>
                <div class="card__body">
                    <?php if ($canManage): ?>
                        <?php require VIEW_PATH . '/partials/floorplan-settings.php'; ?>
                    <?php endif; ?>

                    <div class="map-scale-section">
                        <div class="map-scale-section__head">
                            <h3>Scale</h3>
                            <p>Pixels per metre used for measurements.</p>
                        </div>

                        <div class="scale-readout">
                            <strong><?= $scale > 0 ? e(number_format($scale, 2)) : '—' ?></strong>
                            <span>pixels / metre</span>
                        </div>

                        <?php if ($calibration !== null && $calibrationMeters !== null): ?>
                            <p class="map-meta">
                                <?= icon('ruler', 14) ?>
                                Calibrated with <?= e(number_format($calibrationMeters, 2)) ?> m =
                                <?= e(number_format((float) ($calibration['pixels'] ?? 0), 0)) ?> px
                            </p>
                        <?php endif; ?>

                        <?php if ($canManage): ?>
                            <form method="post" action="<?= e(url('floorplan.php')) ?>" class="form-stack" id="calibrate-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="calibrate">
                                <input type="hidden" name="p1x" id="cal-p1x" value="<?= $calibrationP1 !== null ? e((string) (float) $calibrationP1[0]) : '' ?>">
                                <input type="hidden" name="p1y" id="cal-p1y" value="<?= $calibrationP1 !== null ? e((string) (float) $calibrationP1[1]) : '' ?>">
                                <input type="hidden" name="p2x" id="cal-p2x" value="<?= $calibrationP2 !== null ? e((string) (float) $calibrationP2[0]) : '' ?>">
                                <input type="hidden" name="p2y" id="cal-p2y" value="<?= $calibrationP2 !== null ? e((string) (float) $calibrationP2[1]) : '' ?>">

                                <div class="field">
                                    <label for="cal-meters">Known distance (m)</label>
                                    <input id="cal-meters" name="meters" type="number" min="0.1" max="10000" step="0.01"
                                           value="<?= e($knownDistanceValue) ?>">
                                    <p class="field__hint" id="calib-status"><?= e($calibrationStatus) ?></p>
                                    <p class="field__hint calib-preview" id="calib-preview" aria-live="polite"><?= e($calibrationPreview) ?></p>
                                </div>

                                <button type="submit" class="btn btn--secondary btn--block" id="calib-save" <?= $canRecalculate ? '' : 'disabled' ?>>
                                    <?= icon('check', 16) ?><span><?= $canRecalculate ? 'Recalculate scale' : 'Save calibration' ?></span>
                                </button>
                            </form>
                        <?php elseif ($scale <= 0): ?>
                            <p class="map-meta">A manager has not calibrated this map yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </details>
                </div>
            </div>
        </div>

        <div class="create-modal" id="create-area-modal" hidden>
            <div class="create-modal__backdrop" data-create-close></div>
            <div class="create-modal__dialog" role="dialog" aria-modal="true"
                 aria-labelledby="create-area-title" aria-describedby="create-area-desc">
                <header class="create-modal__head">
                    <div>
                        <h2 id="create-area-title">Create area</h2>
                        <p id="create-area-desc">The double-clicked point is the area's top-left corner.</p>
                    </div>
                    <button type="button" class="icon-btn" data-create-close aria-label="Close">&times;</button>
                </header>

                <form method="post" action="<?= e(url('floorplan.php')) ?>" id="create-area-form" class="create-modal__body">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_area_at">
                    <input type="hidden" name="x" id="create-area-x" value="">
                    <input type="hidden" name="y" id="create-area-y" value="">

                    <div class="create-modal__point">
                        <span>Top-left position</span>
                        <strong id="create-area-point">—</strong>
                    </div>

                    <div class="form-row">
                        <div class="field">
                            <label for="create-area-width">Width (m)</label>
                            <input id="create-area-width" name="width_m" type="number" min="0.01" max="5000"
                                   step="0.01" inputmode="decimal" placeholder="e.g. 9.5" required>
                        </div>
                        <div class="field">
                            <label for="create-area-height">Height (m)</label>
                            <input id="create-area-height" name="height_m" type="number" min="0.01" max="5000"
                                   step="0.01" inputmode="decimal" placeholder="e.g. 4.5" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="create-area-reference">Reference scale</label>
                        <select id="create-area-reference" name="reference_id" required></select>
                        <p class="field__hint" id="create-area-reference-hint">
                            Pixels per metre is taken from another area's stored width and height, or from the map calibration.
                        </p>
                    </div>

                    <div class="create-modal__preview">
                        <div><span>Pixel size</span><strong id="create-area-pixels">—</strong></div>
                        <div><span>Bottom-right</span><strong id="create-area-bottom">—</strong></div>
                    </div>

                    <p class="create-modal__summary" id="create-area-summary">
                        Enter the width and height in metres, then confirm.
                    </p>
                    <p class="create-modal__error" id="create-area-error" hidden></p>

                    <footer class="create-modal__footer">
                        <button type="button" class="btn btn--ghost" data-create-close>Cancel</button>
                        <button type="submit" class="btn btn--primary" id="create-area-submit" disabled>Create area</button>
                    </footer>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= e(asset('js/floorplan.js')) ?>" defer></script>
<?php endif; ?>
