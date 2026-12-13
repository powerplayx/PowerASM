<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Database;
use App\Models\CustomerRegistration;
use App\Models\Floorplan;

$user = require_login();
require_permission('areas.view');

$canManage = can('areas.manage');
$plan = Floorplan::current();

// Geometry edits are sent with fetch so the map keeps its zoom and scroll
// position. Non-AJAX submissions still fall back to the redirect flow.
$wantsJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

$respondJson = static function (array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

/**
 * Validate and normalise a shape's JSON points against the image bounds.
 *
 * @return list<array{0: float, 1: float}>
 */
$parsePoints = static function (string $json, int $imageWidth, int $imageHeight): array {
    $decoded = json_decode($json, true);

    if (!is_array($decoded) || count($decoded) < 3 || count($decoded) > 200) {
        throw new DomainException('Draw a shape with at least three points.');
    }

    $points = [];
    foreach ($decoded as $point) {
        if (!is_array($point) || !isset($point[0], $point[1])
            || !is_numeric($point[0]) || !is_numeric($point[1])) {
            throw new DomainException('The shape contains invalid coordinates.');
        }

        $x = (float) $point[0];
        $y = (float) $point[1];

        if ($x < 0 || $x > $imageWidth || $y < 0 || $y > $imageHeight) {
            throw new DomainException('The shape must stay inside the map image.');
        }

        $points[] = [round($x, 2), round($y, 2)];
    }

    return $points;
};


$parseLabel = static function (?string $label, ?string $areaName): string {
    $label = trim((string) $label);

    if ($label === '') {
        $label = $areaName ?? 'Area';
    }

    // Area labels are always stored in capitals, whatever the user types.
    $label = mb_strtoupper($label, 'UTF-8');

    if (mb_strlen($label) > 120) {
        throw new DomainException('The label cannot be longer than 120 characters.');
    }

    return $label;
};

$parseNotes = static function (?string $notes): ?string {
    $notes = trim((string) $notes);

    if (mb_strlen($notes) > 255) {
        throw new DomainException('The note cannot be longer than 255 characters.');
    }

    return $notes === '' ? null : $notes;
};

$parseColor = static function (?string $color): string {
    $color = strtolower(trim((string) $color));

    return preg_match('/^#[0-9a-f]{6}$/', $color) === 1 ? $color : '#ffffff';
};

$parseRenter = static function (mixed $value): ?int {
    $customerId = (int) $value;

    if ($customerId <= 0) {
        return null;
    }

    $customer = CustomerRegistration::find($customerId);

    if ($customer === null) {
        throw new DomainException('Choose a valid customer registration for the renter.');
    }
    if (trim((string) ($customer['auction_no'] ?? '')) === '') {
        throw new DomainException('Only customers with an Auction No. can own or rent an area.');
    }

    return $customerId;
};

/**
 * Area dimensions are optional properties stored in metres. They are either
 * both provided or both left blank.
 *
 * @return array{0: ?float, 1: ?float}
 */
$parseDimensions = static function (?string $width, ?string $height): array {
    $width = trim((string) $width);
    $height = trim((string) $height);

    if ($width === '' && $height === '') {
        return [null, null];
    }
    if ($width === '' || $height === '') {
        throw new DomainException('Enter both the width and height, or leave both blank.');
    }
    if (!is_numeric($width) || !is_numeric($height)) {
        throw new DomainException('Width and height must be numbers in metres.');
    }

    $width = round((float) $width, 2);
    $height = round((float) $height, 2);

    if ($width < 0.01 || $height < 0.01 || $width > 5000 || $height > 5000) {
        throw new DomainException('Width and height must be between 0.01 and 5,000 metres.');
    }

    return [$width, $height];
};

/**
 * @param list<array{0: float, 1: float}> $points
 * @return array{min_x: float, min_y: float, max_x: float, max_y: float, width: float, height: float}
 */
$pointsBounds = static function (array $points): array {
    $minX = $minY = PHP_FLOAT_MAX;
    $maxX = $maxY = -PHP_FLOAT_MAX;

    foreach ($points as $point) {
        $minX = min($minX, (float) $point[0]);
        $minY = min($minY, (float) $point[1]);
        $maxX = max($maxX, (float) $point[0]);
        $maxY = max($maxY, (float) $point[1]);
    }

    return [
        'min_x' => $minX,
        'min_y' => $minY,
        'max_x' => $maxX,
        'max_y' => $maxY,
        'width' => max(0.0, $maxX - $minX),
        'height' => max(0.0, $maxY - $minY),
    ];
};

$polygonArea = static function (array $points): float {
    $count = count($points);
    if ($count < 3) {
        return 0.0;
    }

    $sum = 0.0;
    for ($i = 0; $i < $count; $i++) {
        $next = ($i + 1) % $count;
        $sum += ((float) $points[$i][0] * (float) $points[$next][1])
            - ((float) $points[$next][0] * (float) $points[$i][1]);
    }

    return abs($sum) / 2;
};

/**
 * Clip a polygon to one side of a vertical (x) or horizontal (y) line.
 *
 * @param list<array{0: float, 1: float}> $points
 * @return list<array{0: float, 1: float}>
 */
$clipPolygon = static function (array $points, int $axis, float $value, bool $keepLower) use ($polygonArea): array {
    if (count($points) < 3) {
        return [];
    }

    $intersection = static function (array $a, array $b) use ($axis, $value): array {
        $denominator = (float) $b[$axis] - (float) $a[$axis];
        $t = abs($denominator) < 1e-9
            ? 0.0
            : ($value - (float) $a[$axis]) / $denominator;
        $t = max(0.0, min(1.0, $t));

        return [
            (float) $a[0] + (((float) $b[0] - (float) $a[0]) * $t),
            (float) $a[1] + (((float) $b[1] - (float) $a[1]) * $t),
        ];
    };

    $output = [];
    $previous = $points[count($points) - 1];
    $previousInside = $keepLower
        ? (float) $previous[$axis] <= $value
        : (float) $previous[$axis] >= $value;

    foreach ($points as $current) {
        $currentInside = $keepLower
            ? (float) $current[$axis] <= $value
            : (float) $current[$axis] >= $value;

        if ($currentInside) {
            if (!$previousInside) {
                $output[] = $intersection($previous, $current);
            }
            $output[] = $current;
        } elseif ($previousInside) {
            $output[] = $intersection($previous, $current);
        }

        $previous = $current;
        $previousInside = $currentInside;
    }

    $clean = [];
    foreach ($output as $point) {
        $rounded = [round((float) $point[0], 2), round((float) $point[1], 2)];
        $last = $clean === [] ? null : $clean[count($clean) - 1];
        if ($last === null
            || abs($last[0] - $rounded[0]) > 0.001
            || abs($last[1] - $rounded[1]) > 0.001) {
            $clean[] = $rounded;
        }
    }

    if (count($clean) > 1) {
        $first = $clean[0];
        $last = $clean[count($clean) - 1];
        if (abs($first[0] - $last[0]) < 0.001 && abs($first[1] - $last[1]) < 0.001) {
            array_pop($clean);
        }
    }

    return $polygonArea($clean) > 0.01 ? $clean : [];
};

if (is_post()) {
    if (!$canManage) {
        forbidden('Only managers and administrators can upload or edit the floor plan.');
    }

    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > 0 && $_POST === []) {
        flash('error', 'The upload was too large for the server. Increase post_max_size or use a smaller image.');
        redirect('floorplan.php');
    }

    csrf_verify();

    $action = (string) ($_POST['action'] ?? '');

    try {
        $geometryActions = [
            'save_shape', 'update_shape', 'delete_shape', 'move_shape',
            'resize_shape', 'move_all_shapes', 'create_area_at', 'split_shape',
        ];
        if ($plan !== null
            && (float) ($plan['px_per_meter'] ?? 0) <= 0
            && in_array($action, $geometryActions, true)) {
            throw new DomainException('Calibrate the floor plan before adding or editing areas.');
        }

        switch ($action) {
            case 'save_map':
                $name = trim((string) ($_POST['name'] ?? ''));
                $name = $name === '' ? 'Floor plan' : $name;

                if (mb_strlen($name) > 120) {
                    throw new DomainException('The map name cannot be longer than 120 characters.');
                }

                $file = $_FILES['map'] ?? null;
                $hasFile = is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                $uploaded = null;

                if ($hasFile) {
                    $error = (int) ($file['error'] ?? UPLOAD_ERR_OK);

                    if ($error !== UPLOAD_ERR_OK) {
                        throw new DomainException(match ($error) {
                            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The image is larger than the server upload limit (10 MB).',
                            UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
                            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not store the uploaded file.',
                            default => 'The image could not be uploaded (error ' . $error . ').',
                        });
                    }

                    if ((int) $file['size'] > 10 * 1024 * 1024) {
                        throw new DomainException('The map image must be 10 MB or smaller.');
                    }

                    $info = @getimagesize((string) $file['tmp_name']);
                    if ($info === false) {
                        throw new DomainException('That file is not a valid image. Upload a JPG, PNG or WebP file.');
                    }

                    $imageWidth = (int) $info[0];
                    $imageHeight = (int) $info[1];
                    $extensions = [
                        IMAGETYPE_JPEG => 'jpg',
                        IMAGETYPE_PNG => 'png',
                        IMAGETYPE_WEBP => 'webp',
                    ];
                    $imageType = (int) $info[2];

                    if (!isset($extensions[$imageType])) {
                        throw new DomainException('Upload a JPG, PNG or WebP image.');
                    }
                    if ($imageWidth < 200 || $imageHeight < 200) {
                        throw new DomainException('The map image is too small (minimum 200 × 200 pixels).');
                    }
                    if ($imageWidth > 10000 || $imageHeight > 10000) {
                        throw new DomainException('The map image is too large (maximum 10,000 × 10,000 pixels).');
                    }

                    $uploaded = [
                        'filename' => 'map-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $extensions[$imageType],
                        'width' => $imageWidth,
                        'height' => $imageHeight,
                    ];
                }

                if ($plan === null && $uploaded === null) {
                    throw new DomainException('Choose a map image to upload.');
                }

                $directory = STORAGE_PATH . '/floorplans';
                if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                    throw new DomainException('The upload folder is not writable. Check permissions on storage/floorplans.');
                }

                if ($uploaded !== null) {
                    $target = $directory . '/' . $uploaded['filename'];
                    if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
                        throw new DomainException('The image could not be saved on the server.');
                    }
                }

                try {
                    if ($plan === null) {
                        $planId = Floorplan::create([
                            'name' => $name,
                            'image_path' => $uploaded['filename'],
                            'image_width' => $uploaded['width'],
                            'image_height' => $uploaded['height'],
                            'px_per_meter' => null,
                            'calibration' => null,
                            'created_by' => (int) $user['id'],
                        ]);

                        Audit::log(
                            'floorplan.upload',
                            sprintf('Uploaded floor plan "%s" (%d × %d px)', $name, $uploaded['width'], $uploaded['height']),
                            'floorplan',
                            $planId
                        );
                        flash('warning', 'Floor plan uploaded. Calibrate the new image before adding or editing areas.');
                    } else {
                        $changes = [
                            'name' => $name,
                        ];

                        if ($uploaded !== null) {
                            $rescale = !empty($_POST['rescale_shapes']);
                            if ($rescale) {
                                $ratioX = $uploaded['width'] / max(1, (int) $plan['image_width']);
                                $ratioY = $uploaded['height'] / max(1, (int) $plan['image_height']);
                                Floorplan::rescaleShapes((int) $plan['id'], $ratioX, $ratioY);
                            }

                            $changes += [
                                'image_path' => $uploaded['filename'],
                                'image_width' => $uploaded['width'],
                                'image_height' => $uploaded['height'],
                                'px_per_meter' => null,
                                'calibration' => null,
                            ];
                        }

                        Floorplan::update((int) $plan['id'], $changes);

                        Audit::log(
                            'floorplan.update',
                            'Updated floor plan settings for "' . $name . '"',
                            'floorplan',
                            (int) $plan['id']
                        );
                        flash(
                            $uploaded !== null ? 'warning' : 'success',
                            $uploaded !== null
                                ? 'Background image replaced. Calibrate the new image before adding or editing areas.'
                                : 'Floor plan settings saved.'
                        );
                    }
                } catch (Throwable $e) {
                    if ($uploaded !== null && isset($target) && is_file($target)) {
                        @unlink($target);
                    }
                    throw $e;
                }

                if ($uploaded !== null && $plan !== null) {
                    $oldFile = STORAGE_PATH . '/floorplans/' . basename((string) $plan['image_path']);
                    if (is_file($oldFile) && $oldFile !== $target) {
                        @unlink($oldFile);
                    }
                }

                redirect($uploaded !== null ? 'floorplan.php?calibrate=1' : 'floorplan.php');

            case 'calibrate':
                if ($plan === null) {
                    throw new DomainException('Upload a map image before calibrating.');
                }

                $coordinates = [
                    'p1x' => (float) ($_POST['p1x'] ?? -1),
                    'p1y' => (float) ($_POST['p1y'] ?? -1),
                    'p2x' => (float) ($_POST['p2x'] ?? -1),
                    'p2y' => (float) ($_POST['p2y'] ?? -1),
                ];
                $meters = (float) ($_POST['meters'] ?? 0);

                foreach ($coordinates as $coordinate) {
                    if ($coordinate < 0) {
                        throw new DomainException('Click two points on the map first.');
                    }
                }

                $imageWidth = (int) $plan['image_width'];
                $imageHeight = (int) $plan['image_height'];
                foreach (['p1x', 'p2x'] as $key) {
                    if ($coordinates[$key] > $imageWidth) {
                        throw new DomainException('The calibration points must be on the image.');
                    }
                }
                foreach (['p1y', 'p2y'] as $key) {
                    if ($coordinates[$key] > $imageHeight) {
                        throw new DomainException('The calibration points must be on the image.');
                    }
                }

                $pixels = hypot($coordinates['p2x'] - $coordinates['p1x'], $coordinates['p2y'] - $coordinates['p1y']);

                if ($pixels < 10) {
                    throw new DomainException('Pick two points that are further apart (at least 10 pixels).');
                }
                if ($meters < 0.1 || $meters > 10000) {
                    throw new DomainException('Enter the real distance in metres (0.1 – 10,000).');
                }

                $pxPerMeter = $pixels / $meters;
                $calibration = json_encode([
                    'p1' => [round($coordinates['p1x'], 2), round($coordinates['p1y'], 2)],
                    'p2' => [round($coordinates['p2x'], 2), round($coordinates['p2y'], 2)],
                    'meters' => $meters,
                    'pixels' => round($pixels, 2),
                ], JSON_UNESCAPED_SLASHES);

                Floorplan::update((int) $plan['id'], [
                    'px_per_meter' => $pxPerMeter,
                    'calibration' => $calibration,
                ]);

                Audit::log(
                    'floorplan.calibrate',
                    sprintf('Calibrated floor plan at %.3f px/m (%s m reference)', $pxPerMeter, $meters),
                    'floorplan',
                    (int) $plan['id']
                );

                flash('success', sprintf('Scale calibrated: %.3f pixels per metre.', $pxPerMeter));
                redirect('floorplan.php');

            case 'delete_map':
                if ($plan !== null) {
                    $file = STORAGE_PATH . '/floorplans/' . basename((string) $plan['image_path']);
                    Floorplan::remove((int) $plan['id']);

                    if (is_file($file)) {
                        @unlink($file);
                    }

                    Audit::log('floorplan.delete', 'Removed the floor plan and its drawn areas', 'floorplan', (int) $plan['id']);
                }

                flash('success', 'Floor plan removed.');
                redirect('floorplan.php');

            case 'save_shape':
                if ($plan === null) {
                    throw new DomainException('Upload a map image before drawing areas.');
                }

                $points = $parsePoints((string) ($_POST['points'] ?? ''), (int) $plan['image_width'], (int) $plan['image_height']);
                $areaId = null;
                $areaName = null;
                $label = $parseLabel($_POST['label'] ?? null, $areaName);
                [$widthM, $heightM] = $parseDimensions($_POST['width_m'] ?? null, $_POST['height_m'] ?? null);
                $color = $parseColor($_POST['color'] ?? null);
                $notes = $parseNotes($_POST['notes'] ?? null);
                $renterId = $parseRenter($_POST['customer_registration_id'] ?? 0);
                $shapeType = 'rect';

                $newShapeScale = $plan['px_per_meter'] !== null ? (float) $plan['px_per_meter'] : 0.0;

                if ($widthM !== null && $heightM !== null && $newShapeScale > 0) {
                    $drawnBounds = $pointsBounds($points);

                    if ($drawnBounds['width'] <= 0 || $drawnBounds['height'] <= 0) {
                        throw new DomainException('The area geometry is invalid.');
                    }

                    $drawnPixelWidth = $widthM * $newShapeScale;
                    $drawnPixelHeight = $heightM * $newShapeScale;

                    if ($drawnBounds['min_x'] + $drawnPixelWidth > (int) $plan['image_width'] + 0.01
                        || $drawnBounds['min_y'] + $drawnPixelHeight > (int) $plan['image_height'] + 0.01) {
                        throw new DomainException('The new dimensions would extend outside the map. Reduce the width or height.');
                    }

                    $drawnScaleX = $drawnPixelWidth / $drawnBounds['width'];
                    $drawnScaleY = $drawnPixelHeight / $drawnBounds['height'];
                    $points = array_map(
                        static fn (array $point): array => [
                            round($drawnBounds['min_x'] + ((float) $point[0] - $drawnBounds['min_x']) * $drawnScaleX, 2),
                            round($drawnBounds['min_y'] + ((float) $point[1] - $drawnBounds['min_y']) * $drawnScaleY, 2),
                        ],
                        $points
                    );
                }

                $shapeId = Floorplan::createShape([
                    'floorplan_id' => (int) $plan['id'],
                    'area_id' => $areaId,
                    'label' => $label,
                    'shape_type' => $shapeType,
                    'points' => json_encode($points, JSON_UNESCAPED_SLASHES),
                    'width_m' => $widthM,
                    'height_m' => $heightM,
                    'color' => $color,
                    'notes' => $notes,
                    'customer_registration_id' => $renterId,
                ]);

                Audit::log(
                    'floorplan.shape_create',
                    'Drew floor plan area "' . $label . '"' . ($areaId !== null ? ' linked to an area' : ''),
                    'floorplan',
                    (int) $plan['id']
                );

                if ($wantsJson) {
                    $newBounds = $pointsBounds($points);
                    $planScale = $plan['px_per_meter'] !== null ? (float) $plan['px_per_meter'] : 0.0;
                    $displayWidthM = $widthM;
                    $displayHeightM = $heightM;

                    if ($displayWidthM === null || $displayHeightM === null) {
                        if ($planScale > 0) {
                            $displayWidthM = round($newBounds['width'] / $planScale, 2);
                            $displayHeightM = round($newBounds['height'] / $planScale, 2);
                        }
                    }

                    $displayArea = $displayWidthM !== null && $displayHeightM !== null
                        ? round($displayWidthM * $displayHeightM, 2)
                        : null;
                    $displayDimensions = $displayWidthM !== null && $displayHeightM !== null
                        ? number_format($displayWidthM, 1) . ' × ' . number_format($displayHeightM, 1) . ' m'
                        : 'Not calibrated';

                    $created = null;
                    foreach (Floorplan::shapes((int) $plan['id']) as $candidate) {
                        if ((int) $candidate['id'] === $shapeId) {
                            $created = $candidate;
                            break;
                        }
                    }

                    $respondJson([
                        'ok' => true,
                        'message' => 'Area created.',
                        'shape' => [
                            'id' => $shapeId,
                            'label' => $label,
                            'color' => $color,
                            'points' => $points,
                            'shape_type' => $shapeType,
                            'width_m' => $widthM,
                            'height_m' => $heightM,
                            'area_m2' => $displayArea,
                            'dimensions' => $displayDimensions,
                            'center_x' => round(($newBounds['min_x'] + $newBounds['max_x']) / 2, 2),
                            'center_y' => round(($newBounds['min_y'] + $newBounds['max_y']) / 2, 2),
                            'notes' => $notes,
                            'customer_registration_id' => $renterId,
                            'renter_company_en' => $created['renter_company_en'] ?? null,
                            'renter_company_th' => $created['renter_company_th'] ?? null,
                            'renter_logo_url' => $created['renter_logo_url'] ?? '',
                            'area_id' => $areaId,
                            'area_name' => $created['area_name'] ?? $areaName,
                            'area_code' => $created['area_code'] ?? null,
                            'area_location' => $created['area_location'] ?? null,
                            'area_capacity' => $created['area_capacity'] ?? null,
                            'area_active' => $created['area_active'] ?? null,
                        ],
                    ]);
                }

                flash('success', 'Area added to the floor plan.');
                redirect('floorplan.php');

            case 'create_area_at':
                if ($plan === null) {
                    throw new DomainException('Upload a map image first.');
                }

                if (!isset($_POST['x'], $_POST['y'])
                    || !is_numeric($_POST['x']) || !is_numeric($_POST['y'])) {
                    throw new DomainException('Choose a point on the map first.');
                }

                $x = (float) $_POST['x'];
                $y = (float) $_POST['y'];

                if ($x < 0 || $y < 0 || $x > (int) $plan['image_width'] || $y > (int) $plan['image_height']) {
                    throw new DomainException('The start point is outside the map.');
                }

                [$widthM, $heightM] = $parseDimensions($_POST['width_m'] ?? null, $_POST['height_m'] ?? null);

                if ($widthM === null || $heightM === null) {
                    throw new DomainException('Enter both the width and height in metres.');
                }

                $referenceId = (int) ($_POST['reference_id'] ?? 0);
                $pxPerMeter = 0.0;
                $referenceLabel = '';

                if ($referenceId > 0) {
                    $reference = Floorplan::shape($referenceId);

                    if ($reference === null || (int) $reference['floorplan_id'] !== (int) $plan['id']) {
                        throw new DomainException('That reference area does not exist on this map.');
                    }
                    if ($reference['width_m'] === null || $reference['height_m'] === null
                        || (float) $reference['width_m'] <= 0 || (float) $reference['height_m'] <= 0) {
                        throw new DomainException('The reference area needs both Width and Height in metres.');
                    }

                    $referencePoints = json_decode((string) $reference['points'], true);
                    $referencePoints = is_array($referencePoints)
                        ? array_values(array_filter($referencePoints, static fn ($point): bool => is_array($point) && count($point) >= 2))
                        : [];

                    if (count($referencePoints) < 3) {
                        throw new DomainException('The reference area has invalid geometry.');
                    }

                    $referenceBounds = $pointsBounds(array_map(
                        static fn (array $point): array => [(float) $point[0], (float) $point[1]],
                        $referencePoints
                    ));

                    if ($referenceBounds['width'] <= 0 || $referenceBounds['height'] <= 0) {
                        throw new DomainException('The reference area has invalid geometry.');
                    }

                    $scaleX = $referenceBounds['width'] / (float) $reference['width_m'];
                    $scaleY = $referenceBounds['height'] / (float) $reference['height_m'];
                    $pxPerMeter = ($scaleX + $scaleY) / 2;
                    $referenceLabel = (string) $reference['label'];
                } else {
                    $pxPerMeter = $plan['px_per_meter'] !== null ? (float) $plan['px_per_meter'] : 0.0;
                    $referenceLabel = 'map calibration';
                }

                if ($pxPerMeter <= 0 || !is_finite($pxPerMeter)) {
                    throw new DomainException('Set Width and Height on an existing area, or calibrate the map, before creating an area.');
                }

                $pixelWidth = $widthM * $pxPerMeter;
                $pixelHeight = $heightM * $pxPerMeter;
                $imageWidth = (int) $plan['image_width'];
                $imageHeight = (int) $plan['image_height'];

                if ($x + $pixelWidth > $imageWidth + 0.01 || $y + $pixelHeight > $imageHeight + 0.01) {
                    throw new DomainException('The area would extend outside the map. Start further inside or use a smaller size.');
                }

                $points = [
                    [round($x, 2), round($y, 2)],
                    [round($x + $pixelWidth, 2), round($y, 2)],
                    [round($x + $pixelWidth, 2), round($y + $pixelHeight, 2)],
                    [round($x, 2), round($y + $pixelHeight, 2)],
                ];

                $labelInput = trim((string) ($_POST['label'] ?? ''));
                $label = $labelInput !== ''
                    ? $parseLabel($labelInput, null)
                    : 'Area ' . (count(Floorplan::shapes((int) $plan['id'])) + 1);

                $shapeId = Floorplan::createShape([
                    'floorplan_id' => (int) $plan['id'],
                    'area_id' => null,
                    'label' => $label,
                    'shape_type' => 'rect',
                    'points' => json_encode($points, JSON_UNESCAPED_SLASHES),
                    'width_m' => $widthM,
                    'height_m' => $heightM,
                    'color' => '#ffffff',
                    'notes' => null,
                ]);

                Audit::log(
                    'floorplan.shape_create',
                    'Created floor plan area "' . $label . '" (' . number_format($widthM, 1) . ' × ' . number_format($heightM, 1) . ' m) from ' . $referenceLabel,
                    'floorplan',
                    (int) $plan['id']
                );

                $areaM2 = round($widthM * $heightM, 2);
                $dimensions = number_format($widthM, 1) . ' × ' . number_format($heightM, 1) . ' m';

                if ($wantsJson) {
                    $respondJson([
                        'ok' => true,
                        'message' => 'Area created.',
                        'shape' => [
                            'id' => $shapeId,
                            'label' => $label,
                            'color' => '#ffffff',
                            'points' => $points,
                            'shape_type' => 'rect',
                            'width_m' => $widthM,
                            'height_m' => $heightM,
                            'area_m2' => $areaM2,
                            'dimensions' => $dimensions,
                            'center_x' => round($x + $pixelWidth / 2, 2),
                            'center_y' => round($y + $pixelHeight / 2, 2),
                            'width_px' => round($pixelWidth, 2),
                            'height_px' => round($pixelHeight, 2),
                            'reference' => $referenceLabel,
                        ],
                    ]);
                }

                flash('success', 'Area created.');
                redirect('floorplan.php');

            case 'update_shape':
                if ($plan === null) {
                    throw new DomainException('Upload a map image first.');
                }

                $shapeId = (int) ($_POST['shape_id'] ?? 0);
                $shape = Floorplan::shape($shapeId);

                if ($shape === null || (int) $shape['floorplan_id'] !== (int) $plan['id']) {
                    throw new DomainException('That floor plan area does not exist.');
                }

                $areaId = null;
                $areaName = null;
                $label = $parseLabel($_POST['label'] ?? null, $areaName);
                [$widthM, $heightM] = $parseDimensions($_POST['width_m'] ?? null, $_POST['height_m'] ?? null);
                $color = $parseColor($_POST['color'] ?? null);
                $notes = $parseNotes($_POST['notes'] ?? null);
                $renterId = $parseRenter($_POST['customer_registration_id'] ?? 0);

                $wasAssigned = $shape['customer_registration_id'] !== null;
                $geometryLocked = $wasAssigned && $renterId !== null;

                if ($geometryLocked) {
                    // Keep the exact geometry while the area remains assigned.
                    $widthM = $shape['width_m'] !== null ? (float) $shape['width_m'] : null;
                    $heightM = $shape['height_m'] !== null ? (float) $shape['height_m'] : null;
                } elseif ($wasAssigned && $widthM === null && $heightM === null) {
                    // Unassigning without touching size preserves stored dimensions.
                    $widthM = $shape['width_m'] !== null ? (float) $shape['width_m'] : null;
                    $heightM = $shape['height_m'] !== null ? (float) $shape['height_m'] : null;
                }

                $updatedPointsJson = null;
                $planScale = $plan['px_per_meter'] !== null ? (float) $plan['px_per_meter'] : 0.0;

                // When the map scale is known, the entered metres become the
                // outline's real size. Keep the shape's top-left anchored.
                if (!$geometryLocked && $widthM !== null && $heightM !== null && $planScale > 0) {
                    $currentPoints = json_decode((string) $shape['points'], true);
                    $currentPoints = is_array($currentPoints)
                        ? array_values(array_filter($currentPoints, static fn ($point): bool => is_array($point) && count($point) >= 2))
                        : [];

                    if (count($currentPoints) < 3) {
                        throw new DomainException('The area geometry is invalid.');
                    }

                    $currentBounds = $pointsBounds(array_map(
                        static fn (array $point): array => [(float) $point[0], (float) $point[1]],
                        $currentPoints
                    ));

                    if ($currentBounds['width'] <= 0 || $currentBounds['height'] <= 0) {
                        throw new DomainException('The area geometry is invalid.');
                    }

                    $pixelWidth = $widthM * $planScale;
                    $pixelHeight = $heightM * $planScale;
                    $imageWidth = (int) $plan['image_width'];
                    $imageHeight = (int) $plan['image_height'];

                    if ($currentBounds['min_x'] + $pixelWidth > $imageWidth + 0.01
                        || $currentBounds['min_y'] + $pixelHeight > $imageHeight + 0.01) {
                        throw new DomainException('The new dimensions would extend outside the map. Reduce the width or height.');
                    }

                    $scaleX = $pixelWidth / $currentBounds['width'];
                    $scaleY = $pixelHeight / $currentBounds['height'];
                    $resizedPoints = array_map(
                        static fn (array $point): array => [
                            round($currentBounds['min_x'] + ((float) $point[0] - $currentBounds['min_x']) * $scaleX, 2),
                            round($currentBounds['min_y'] + ((float) $point[1] - $currentBounds['min_y']) * $scaleY, 2),
                        ],
                        array_map(
                            static fn (array $point): array => [(float) $point[0], (float) $point[1]],
                            $currentPoints
                        )
                    );
                    $updatedPointsJson = json_encode($resizedPoints, JSON_UNESCAPED_SLASHES);
                }

                $updateData = [
                    'area_id' => $areaId,
                    'label' => $label,
                    'width_m' => $widthM,
                    'height_m' => $heightM,
                    'color' => $color,
                    'notes' => $notes,
                    'customer_registration_id' => $renterId,
                ];

                if ($updatedPointsJson !== null) {
                    $updateData['points'] = $updatedPointsJson;
                }

                Floorplan::updateShape($shapeId, $updateData);

                Audit::log(
                    'floorplan.shape_update',
                    'Updated floor plan area "' . $label . '"',
                    'floorplan',
                    (int) $plan['id']
                );

                if ($wantsJson) {
                    $updatedRow = null;
                    foreach (Floorplan::shapes((int) $plan['id']) as $candidate) {
                        if ((int) $candidate['id'] === $shapeId) {
                            $updatedRow = $candidate;
                            break;
                        }
                    }

                    $responsePoints = $updatedPointsJson !== null
                        ? json_decode($updatedPointsJson, true)
                        : json_decode((string) ($updatedRow['points'] ?? $shape['points']), true);
                    $responsePoints = is_array($responsePoints)
                        ? array_values(array_filter($responsePoints, static fn ($point): bool => is_array($point) && count($point) >= 2))
                        : [];
                    $responseBounds = $pointsBounds(array_map(
                        static fn (array $point): array => [(float) $point[0], (float) $point[1]],
                        $responsePoints
                    ));

                    $displayWidthM = $widthM;
                    $displayHeightM = $heightM;

                    if ($displayWidthM === null || $displayHeightM === null) {
                        if ($planScale > 0) {
                            $displayWidthM = round($responseBounds['width'] / $planScale, 2);
                            $displayHeightM = round($responseBounds['height'] / $planScale, 2);
                        }
                    }

                    $displayArea = $displayWidthM !== null && $displayHeightM !== null
                        ? round($displayWidthM * $displayHeightM, 2)
                        : null;
                    $displayDimensions = $displayWidthM !== null && $displayHeightM !== null
                        ? number_format($displayWidthM, 1) . ' × ' . number_format($displayHeightM, 1) . ' m'
                        : 'Not calibrated';

                    $respondJson([
                        'ok' => true,
                        'message' => 'Update complete.',
                        'shape' => [
                            'id' => $shapeId,
                            'label' => $label,
                            'color' => $color,
                            'points' => $responsePoints,
                            'shape_type' => $updatedRow['shape_type'] ?? $shape['shape_type'],
                            'width_m' => $widthM,
                            'height_m' => $heightM,
                            'area_m2' => $displayArea,
                            'dimensions' => $displayDimensions,
                            'center_x' => round(($responseBounds['min_x'] + $responseBounds['max_x']) / 2, 2),
                            'center_y' => round(($responseBounds['min_y'] + $responseBounds['max_y']) / 2, 2),
                            'notes' => $notes,
                            'customer_registration_id' => $renterId,
                            'renter_company_en' => $updatedRow['renter_company_en'] ?? null,
                            'renter_company_th' => $updatedRow['renter_company_th'] ?? null,
                            'renter_logo_url' => $updatedRow['renter_logo_url'] ?? '',
                            'area_id' => $areaId,
                            'area_name' => $updatedRow['area_name'] ?? $areaName,
                            'area_code' => $updatedRow['area_code'] ?? null,
                            'area_location' => $updatedRow['area_location'] ?? null,
                            'area_capacity' => $updatedRow['area_capacity'] ?? null,
                            'area_active' => $updatedRow['area_active'] ?? null,
                        ],
                    ]);
                }

                flash('success', 'Floor plan area updated.');
                redirect('floorplan.php');

            case 'split_shape':
                if ($plan === null) {
                    throw new DomainException('Upload a map image first.');
                }

                $shapeId = (int) ($_POST['shape_id'] ?? 0);
                $shape = Floorplan::shape($shapeId);

                if ($shape === null || (int) $shape['floorplan_id'] !== (int) $plan['id']) {
                    throw new DomainException('That floor plan area does not exist.');
                }

                $direction = ($_POST['direction'] ?? '') === 'horizontal' ? 'horizontal' : 'vertical';
                $parts = (int) ($_POST['parts'] ?? 2);
                if ($parts < 2 || $parts > 20) {
                    throw new DomainException('Choose between 2 and 20 parts.');
                }

                $points = json_decode((string) $shape['points'], true);
                $points = is_array($points)
                    ? array_values(array_filter(
                        $points,
                        static fn ($point): bool => is_array($point) && count($point) >= 2
                    ))
                    : [];
                $points = array_map(
                    static fn (array $point): array => [(float) $point[0], (float) $point[1]],
                    $points
                );

                if (count($points) < 3) {
                    throw new DomainException('The area geometry is invalid.');
                }

                $bounds = $pointsBounds($points);
                if ($bounds['width'] <= 0 || $bounds['height'] <= 0) {
                    throw new DomainException('The area is too small to split.');
                }

                $axis = $direction === 'vertical' ? 0 : 1;
                $startValue = $direction === 'vertical' ? $bounds['min_x'] : $bounds['min_y'];
                $span = $direction === 'vertical' ? $bounds['width'] : $bounds['height'];

                $partPolygons = [];
                for ($index = 0; $index < $parts; $index++) {
                    $lower = $startValue + ($span * $index / $parts);
                    $upper = $startValue + ($span * ($index + 1) / $parts);

                    $part = $clipPolygon($points, $axis, $lower, false);
                    $part = $part === [] ? [] : $clipPolygon($part, $axis, $upper, true);

                    if ($part === [] || $polygonArea($part) <= 0.01) {
                        throw new DomainException('The area could not be split evenly into ' . $parts . ' parts. Try fewer parts or the other direction.');
                    }

                    $partPolygons[] = $part;
                }

                $planScale = $plan['px_per_meter'] !== null ? (float) $plan['px_per_meter'] : 0.0;
                $storedWidth = $shape['width_m'] !== null ? (float) $shape['width_m'] : null;
                $storedHeight = $shape['height_m'] !== null ? (float) $shape['height_m'] : null;
                $baseLabel = (string) $shape['label'];
                $renterId = $shape['customer_registration_id'] !== null ? (int) $shape['customer_registration_id'] : null;
                $shapeType = (string) $shape['shape_type'];

                $partData = [];
                foreach ($partPolygons as $index => $partPoints) {
                    $suffix = ' - ' . ($index + 1);
                    $partLabel = mb_substr($baseLabel, 0, max(1, 120 - mb_strlen($suffix))) . $suffix;

                    if ($storedWidth !== null && $storedHeight !== null && $storedWidth > 0 && $storedHeight > 0) {
                        $widthM = $direction === 'vertical' ? round($storedWidth / $parts, 2) : $storedWidth;
                        $heightM = $direction === 'horizontal' ? round($storedHeight / $parts, 2) : $storedHeight;
                    } elseif ($planScale > 0) {
                        $partBounds = $pointsBounds($partPoints);
                        $widthM = round($partBounds['width'] / $planScale, 2);
                        $heightM = round($partBounds['height'] / $planScale, 2);
                    } else {
                        $widthM = null;
                        $heightM = null;
                    }

                    $partData[] = [
                        'label' => $partLabel,
                        'points' => $partPoints,
                        'width_m' => $widthM,
                        'height_m' => $heightM,
                    ];
                }

                Database::transaction(function () use (
                    $plan,
                    $shape,
                    $shapeId,
                    $partData,
                    $renterId,
                    $shapeType
                ): void {
                    foreach ($partData as $index => $part) {
                        if ($index === 0) {
                            Floorplan::updateShape($shapeId, [
                                'area_id' => null,
                                'customer_registration_id' => $renterId,
                                'label' => $part['label'],
                                'width_m' => $part['width_m'],
                                'height_m' => $part['height_m'],
                                'color' => (string) $shape['color'],
                                'notes' => $shape['notes'] !== null ? (string) $shape['notes'] : null,
                                'points' => json_encode($part['points'], JSON_UNESCAPED_SLASHES),
                            ]);
                            continue;
                        }

                        Floorplan::createShape([
                            'floorplan_id' => (int) $plan['id'],
                            'area_id' => null,
                            'customer_registration_id' => $renterId,
                            'label' => $part['label'],
                            'shape_type' => $shapeType,
                            'points' => json_encode($part['points'], JSON_UNESCAPED_SLASHES),
                            'width_m' => $part['width_m'],
                            'height_m' => $part['height_m'],
                            'color' => (string) $shape['color'],
                            'notes' => $shape['notes'] !== null ? (string) $shape['notes'] : null,
                        ]);
                    }
                });

                Audit::log(
                    'floorplan.shape_split',
                    'Split floor plan area "' . $shape['label'] . '" ' . $direction . ' into ' . $parts . ' areas',
                    'floorplan',
                    (int) $plan['id']
                );

                flash('success', 'Area split ' . $direction . ' into ' . $parts . ' areas. All parts keep the current renter and colour.');
                redirect('floorplan.php');

            case 'move_all_shapes':
                if ($plan === null) {
                    throw new DomainException('Upload a map image first.');
                }

                $rawMoves = json_decode((string) ($_POST['moves'] ?? ''), true);

                if (!is_array($rawMoves) || $rawMoves === []) {
                    throw new DomainException('No moved areas were received.');
                }
                if (count($rawMoves) > 500) {
                    throw new DomainException('Too many areas to move at once.');
                }

                $knownShapes = [];
                foreach (Floorplan::shapes((int) $plan['id']) as $known) {
                    $knownShapes[(int) $known['id']] = $known['customer_registration_id'] !== null;
                }

                $updates = [];
                foreach ($rawMoves as $move) {
                    if (!is_array($move) || !isset($move['id'], $move['points'])) {
                        throw new DomainException('The moved area data is invalid.');
                    }

                    $moveId = (int) $move['id'];

                    if (!array_key_exists($moveId, $knownShapes)) {
                        throw new DomainException('One of the moved areas does not belong to this map.');
                    }
                    if ($knownShapes[$moveId]) {
                        throw new DomainException('Areas with an assigned owner cannot be moved. Unassign them before using Align all.');
                    }

                    $movePoints = is_string($move['points'])
                        ? $move['points']
                        : json_encode($move['points'], JSON_UNESCAPED_SLASHES);
                    $points = $parsePoints((string) $movePoints, (int) $plan['image_width'], (int) $plan['image_height']);

                    $updates[$moveId] = json_encode($points, JSON_UNESCAPED_SLASHES);
                }

                Database::transaction(static function () use ($updates): void {
                    foreach ($updates as $shapeId => $pointsJson) {
                        Floorplan::moveShape((int) $shapeId, $pointsJson);
                    }
                });

                Audit::log(
                    'floorplan.shapes_align',
                    'Moved ' . count($updates) . ' floor plan areas together',
                    'floorplan',
                    (int) $plan['id']
                );

                if ($wantsJson) {
                    $respondJson([
                        'ok' => true,
                        'message' => 'Update complete.',
                        'count' => count($updates),
                    ]);
                }

                flash('success', count($updates) . ' floor plan areas aligned.');
                redirect('floorplan.php');

            case 'assign_renter':
                if ($plan === null) {
                    throw new DomainException('Upload a map image first.');
                }

                $shapeId = (int) ($_POST['shape_id'] ?? 0);
                $shape = Floorplan::shape($shapeId);

                if ($shape === null || (int) $shape['floorplan_id'] !== (int) $plan['id']) {
                    throw new DomainException('That floor plan area does not exist.');
                }

                $customerId = (int) ($_POST['customer_registration_id'] ?? 0);
                $customer = $customerId > 0 ? CustomerRegistration::find($customerId) : null;

                if ($customerId > 0 && $customer === null) {
                    throw new DomainException('That customer registration does not exist.');
                }
                if ($customer !== null && trim((string) ($customer['auction_no'] ?? '')) === '') {
                    throw new DomainException('Only customers with an Auction No. can own or rent an area.');
                }

                Database::update('floorplan_shapes', [
                    'customer_registration_id' => $customer !== null ? (int) $customer['id'] : null,
                    'updated_at' => now(),
                ], 'id = ? AND floorplan_id = ?', [$shapeId, (int) $plan['id']]);

                if ($customer !== null) {
                    $company = (string) ($customer['company_name_en'] ?: $customer['company_name_th'] ?: $customer['reg_no']);
                    Audit::log(
                        'floorplan.assign_renter',
                        'Assigned ' . $company . ' to floor plan area "' . $shape['label'] . '"',
                        'floorplan',
                        (int) $plan['id']
                    );
                    flash('success', 'Assigned ' . $company . ' to ' . $shape['label'] . '.');
                } else {
                    Audit::log(
                        'floorplan.unassign_renter',
                        'Removed the renter from floor plan area "' . $shape['label'] . '"',
                        'floorplan',
                        (int) $plan['id']
                    );
                    flash('success', 'Removed the renter from ' . $shape['label'] . '.');
                }

                redirect('areas.php');

            case 'move_shape':
                if ($plan === null) {
                    throw new DomainException('Upload a map image first.');
                }

                $shapeId = (int) ($_POST['shape_id'] ?? 0);
                $shape = Floorplan::shape($shapeId);

                if ($shape === null || (int) $shape['floorplan_id'] !== (int) $plan['id']) {
                    throw new DomainException('That floor plan area does not exist.');
                }
                if ($shape['customer_registration_id'] !== null && empty($_POST['focus_move'])) {
                    throw new DomainException('Open this area in the Selected area editor before moving it.');
                }

                $points = $parsePoints((string) ($_POST['points'] ?? ''), (int) $plan['image_width'], (int) $plan['image_height']);

                Floorplan::moveShape($shapeId, json_encode($points, JSON_UNESCAPED_SLASHES));

                Audit::log(
                    'floorplan.shape_move',
                    'Moved floor plan area "' . $shape['label'] . '"',
                    'floorplan',
                    (int) $plan['id']
                );

                if ($wantsJson) {
                    $respondJson([
                        'ok' => true,
                        'message' => 'Update complete.',
                        'shape' => [
                            'id' => $shapeId,
                            'points' => $points,
                        ],
                    ]);
                }

                flash('success', 'Floor plan area moved.');
                redirect('floorplan.php');

            case 'resize_shape':
                if ($plan === null) {
                    throw new DomainException('Upload a map image first.');
                }

                $shapeId = (int) ($_POST['shape_id'] ?? 0);
                $shape = Floorplan::shape($shapeId);

                if ($shape === null || (int) $shape['floorplan_id'] !== (int) $plan['id']) {
                    throw new DomainException('That floor plan area does not exist.');
                }
                if ($shape['customer_registration_id'] !== null) {
                    throw new DomainException('This area has an owner assigned. Unassign the owner before resizing it.');
                }

                $points = $parsePoints((string) ($_POST['points'] ?? ''), (int) $plan['image_width'], (int) $plan['image_height']);
                $newBounds = $pointsBounds($points);

                $oldPoints = json_decode((string) $shape['points'], true);
                $oldBounds = is_array($oldPoints)
                    ? $pointsBounds(array_map(
                        static fn (array $point): array => [(float) $point[0], (float) $point[1]],
                        array_values(array_filter($oldPoints, static fn ($point): bool => is_array($point) && count($point) >= 2))
                    ))
                    : ['width' => 0.0, 'height' => 0.0];

                $scale = $plan['px_per_meter'] !== null ? (float) $plan['px_per_meter'] : 0.0;
                $newWidthM = null;
                $newHeightM = null;

                if ($scale > 0) {
                    $newWidthM = max(0.01, round($newBounds['width'] / $scale, 2));
                    $newHeightM = max(0.01, round($newBounds['height'] / $scale, 2));
                } elseif ($shape['width_m'] !== null && $shape['height_m'] !== null
                    && $oldBounds['width'] > 0 && $oldBounds['height'] > 0) {
                    // Without a map scale, keep the stored properties proportional
                    // to the change in the drawn outline.
                    $newWidthM = max(0.01, round((float) $shape['width_m'] * ($newBounds['width'] / $oldBounds['width']), 2));
                    $newHeightM = max(0.01, round((float) $shape['height_m'] * ($newBounds['height'] / $oldBounds['height']), 2));
                }

                Floorplan::resizeShape(
                    $shapeId,
                    json_encode($points, JSON_UNESCAPED_SLASHES),
                    $newWidthM,
                    $newHeightM
                );

                Audit::log(
                    'floorplan.shape_resize',
                    'Resized floor plan area "' . $shape['label'] . '"',
                    'floorplan',
                    (int) $plan['id']
                );

                if ($wantsJson) {
                    $respondJson([
                        'ok' => true,
                        'message' => 'Update complete.',
                        'shape' => [
                            'id' => $shapeId,
                            'points' => $points,
                            'width_m' => $newWidthM,
                            'height_m' => $newHeightM,
                            'area_m2' => $newWidthM !== null && $newHeightM !== null
                                ? round($newWidthM * $newHeightM, 2)
                                : null,
                            'dimensions' => $newWidthM !== null && $newHeightM !== null
                                ? number_format($newWidthM, 1) . ' × ' . number_format($newHeightM, 1) . ' m'
                                : 'Not calibrated',
                        ],
                    ]);
                }

                flash(
                    'success',
                    $newWidthM !== null
                        ? 'Floor plan area resized.'
                        : 'Floor plan area resized. Calibrate the map or set width/height to update metre dimensions.'
                );
                redirect('floorplan.php');

            case 'delete_shape':
                if ($plan === null) {
                    throw new DomainException('Upload a map image first.');
                }

                $shapeId = (int) ($_POST['shape_id'] ?? 0);
                $shape = Floorplan::shape($shapeId);

                if ($shape === null || (int) $shape['floorplan_id'] !== (int) $plan['id']) {
                    throw new DomainException('That floor plan area does not exist.');
                }

                Floorplan::deleteShape($shapeId);
                Audit::log(
                    'floorplan.shape_delete',
                    'Removed floor plan area "' . $shape['label'] . '"',
                    'floorplan',
                    (int) $plan['id']
                );

                flash('success', 'Floor plan area removed.');
                redirect('floorplan.php');

            default:
                throw new DomainException('Unknown floor plan action.');
        }
    } catch (DomainException $e) {
        if ($wantsJson) {
            $respondJson(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        flash('error', $e->getMessage());
        redirect('floorplan.php');
    } catch (Throwable $e) {
        error_log('[ASM] floor plan action failed: ' . $e->getMessage());
        if ($wantsJson) {
            $respondJson(['ok' => false, 'message' => 'The update could not be saved. Please try again.'], 500);
        }
        flash('error', 'The floor plan could not be saved. Please try again.');
        redirect('floorplan.php');
    }
}

/* -------------------------------------------------------------------------
 | Build the coordinates and measurements used by the view
 * ---------------------------------------------------------------------- */

$scale = $plan !== null && $plan['px_per_meter'] !== null ? (float) $plan['px_per_meter'] : 0.0;
$calibration = null;
$shapes = [];

if ($plan !== null) {
    $decodedCalibration = json_decode((string) ($plan['calibration'] ?? ''), true);
    if (is_array($decodedCalibration) && isset($decodedCalibration['p1'], $decodedCalibration['p2'])) {
        $calibration = $decodedCalibration;
    }

    foreach (Floorplan::shapes((int) $plan['id']) as $shape) {
        $points = json_decode((string) $shape['points'], true);
        if (!is_array($points) || count($points) < 3) {
            continue;
        }

        $normalised = [];
        $minX = $minY = PHP_FLOAT_MAX;
        $maxX = $maxY = -PHP_FLOAT_MAX;
        $sum = 0.0;
        $previous = null;

        foreach ($points as $point) {
            if (!is_array($point) || count($point) < 2 || !is_numeric($point[0]) || !is_numeric($point[1])) {
                continue 2;
            }

            $x = (float) $point[0];
            $y = (float) $point[1];
            $normalised[] = [round($x, 2), round($y, 2)];
            $minX = min($minX, $x);
            $minY = min($minY, $y);
            $maxX = max($maxX, $x);
            $maxY = max($maxY, $y);

            if ($previous !== null) {
                $sum += ($previous[0] * $y) - ($x * $previous[1]);
            }
            $previous = [$x, $y];
        }

        if (count($normalised) < 3) {
            continue;
        }

        // Close the polygon for the shoelace area calculation.
        $sum += ($previous[0] * $normalised[0][1]) - ($normalised[0][0] * $previous[1]);
        $areaPixels = abs($sum) / 2;

        $widthPixels = max(0.0, $maxX - $minX);
        $heightPixels = max(0.0, $maxY - $minY);

        $shape['points_array'] = $normalised;
        $shape['polygon'] = implode(' ', array_map(
            static fn (array $point): string => $point[0] . ',' . $point[1],
            $normalised
        ));
        $shape['center_x'] = round(($minX + $maxX) / 2, 2);
        $shape['center_y'] = round(($minY + $maxY) / 2, 2);
        $shape['width_px'] = $widthPixels;
        $shape['height_px'] = $heightPixels;
        $shape['measured_width_m'] = $scale > 0 ? $widthPixels / $scale : null;
        $shape['measured_height_m'] = $scale > 0 ? $heightPixels / $scale : null;
        $shape['area_m2'] = $scale > 0 ? $areaPixels / ($scale * $scale) : null;

        $storedWidth = $shape['width_m'] !== null ? (float) $shape['width_m'] : null;
        $storedHeight = $shape['height_m'] !== null ? (float) $shape['height_m'] : null;
        $shape['stored_width_m'] = $storedWidth;
        $shape['stored_height_m'] = $storedHeight;

        if ($storedWidth !== null && $storedHeight !== null) {
            $shape['dimensions'] = number_format($storedWidth, 1) . ' × ' . number_format($storedHeight, 1) . ' m';
            // Stored properties are authoritative for the listed size/area.
            $shape['area_m2'] = $storedWidth * $storedHeight;
        } elseif ($shape['measured_width_m'] !== null && $shape['measured_height_m'] !== null) {
            $shape['dimensions'] = number_format($shape['measured_width_m'], 1) . ' × '
                . number_format($shape['measured_height_m'], 1) . ' m';
        } else {
            $shape['dimensions'] = 'Not calibrated';
        }

        $shapes[] = $shape;
    }
}

$customers = CustomerRegistration::forSelect();
$imageUrl = url('floorplan-image.php');
$autoAlign = isset($_GET['align']) && (string) $_GET['align'] === '1';
$autoCalibrate = isset($_GET['calibrate']) && (string) $_GET['calibrate'] === '1' && $plan !== null;

\App\View::render('floorplan', [
    'title' => 'Floor plan',
    'active' => 'floorplan',
    'user' => $user,
    'plan' => $plan,
    'shapes' => $shapes,
    'customers' => $customers,
    'canManage' => $canManage,
    'canEditAreas' => $canManage && $scale > 0,
    'scale' => $scale,
    'calibration' => $calibration,
    'imageUrl' => $imageUrl,
    'autoAlign' => $autoAlign,
    'autoCalibrate' => $autoCalibrate,
]);
