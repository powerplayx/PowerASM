<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\CustomerRegistration;
use App\Models\Floorplan;

$user = require_login();
require_permission('areas.view');

$canManage = can('areas.manage');
$floorplan = Floorplan::current();
$floorplanShapes = [];
$floorplanTotal = 0.0;
$assignedCount = 0;
$assignedArea = 0.0;
$vacantArea = 0.0;

if ($floorplan !== null) {
    $scale = $floorplan['px_per_meter'] !== null ? (float) $floorplan['px_per_meter'] : 0.0;
    $floorplanShapes = Floorplan::shapes((int) $floorplan['id']);

    foreach ($floorplanShapes as &$shape) {
        $widthM = $shape['width_m'] !== null ? (float) $shape['width_m'] : 0.0;
        $heightM = $shape['height_m'] !== null ? (float) $shape['height_m'] : 0.0;
        $areaM2 = null;

        if ($widthM > 0 && $heightM > 0) {
            $areaM2 = $widthM * $heightM;
        } elseif ($scale > 0) {
            $points = json_decode((string) $shape['points'], true);
            $points = is_array($points) ? $points : [];
            $xs = [];
            $ys = [];
            foreach ($points as $point) {
                if (is_array($point) && isset($point[0], $point[1])) {
                    $xs[] = (float) $point[0];
                    $ys[] = (float) $point[1];
                }
            }
            if ($xs !== [] && $ys !== []) {
                $widthM = (max($xs) - min($xs)) / $scale;
                $heightM = (max($ys) - min($ys)) / $scale;
                $areaM2 = $widthM * $heightM;
            }
        }

        $shape['computed_area_m2'] = $areaM2;
        $shape['computed_width_m'] = $widthM > 0 ? $widthM : null;
        $shape['computed_height_m'] = $heightM > 0 ? $heightM : null;
        if ($areaM2 !== null) {
            $floorplanTotal += $areaM2;
            if ((int) ($shape['customer_registration_id'] ?? 0) > 0) {
                $assignedArea += $areaM2;
            } else {
                $vacantArea += $areaM2;
            }
        }
        if ((int) ($shape['customer_registration_id'] ?? 0) > 0) {
            $assignedCount++;
        }
    }
    unset($shape);
}

$customers = CustomerRegistration::forSelect();

\App\View::render('areas/index', [
    'title' => 'Areas',
    'active' => 'areas',
    'user' => $user,
    'canManage' => $canManage,
    'floorplan' => $floorplan,
    'floorplanShapes' => $floorplanShapes,
    'floorplanTotal' => $floorplanTotal,
    'assignedArea' => $assignedArea,
    'vacantArea' => $vacantArea,
    'assignedCount' => $assignedCount,
    'customers' => $customers,
]);
