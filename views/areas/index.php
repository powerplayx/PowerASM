<?php

declare(strict_types=1);

/** @var bool $canManage */
/** @var array<string, mixed>|null $floorplan */
/** @var list<array<string, mixed>> $floorplanShapes */
/** @var float $floorplanTotal */
/** @var float $assignedArea */
/** @var float $vacantArea */
/** @var int $assignedCount */
/** @var list<array<string, mixed>> $customers */

use App\Models\CustomerRegistration;

$canSeeCustomers = can('reservations.create');
$floorplanCount = count($floorplanShapes);
$vacantCount = max(0, $floorplanCount - $assignedCount);
$averageArea = $floorplanCount > 0 ? $floorplanTotal / $floorplanCount : 0.0;
$rentedPercent = $floorplanTotal > 0 ? ($assignedArea / $floorplanTotal) * 100 : 0.0;
$summary = [];
if ($floorplan !== null) {
    $summary[] = $floorplanCount . ' floor-plan ' . ($floorplanCount === 1 ? 'area' : 'areas');
    $summary[] = number_format($floorplanTotal, 1) . ' m² total';
}

// Dimensions print without trailing zeros; a value that is not a whole number
// is wrapped in red so odd sizes stand out.
$formatDimension = static function (?float $value): string {
    if ($value === null) {
        return '—';
    }
    $rounded = round($value, 2);
    if (abs($rounded - round($rounded)) < 0.005) {
        return e(number_format($rounded, 0));
    }
    $text = rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.');

    return '<span class="dimension-warning" title="Not a whole number">' . e($text) . '</span>';
};

$headActions = '<a class="btn btn--ghost" href="' . e(url('floorplan.php')) . '">'
    . icon('layers', 17) . '<span>Floor plan</span></a>';
if ($summary === []) {
    $summary[] = 'No active floor plan';
}

page_head('Areas', implode(' · ', $summary), $headActions);
?>
<?php if ($floorplan !== null && (float) ($floorplan['px_per_meter'] ?? 0) <= 0): ?>
    <div class="alert alert--warning floorplan-warning" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <div>
            <p><strong>Floor plan not calibrated.</strong> Area dimensions and the total m² may be incomplete, and adding or editing floor-plan areas is disabled until calibration.</p>
            <p class="floorplan-warning__actions"><a href="<?= e(url('floorplan.php')) ?>#map-settings">Open the floor plan to calibrate</a></p>
        </div>
    </div>
<?php endif; ?>

<section class="card floorplan-areas">
    <header class="card__head">
        <div>
            <h2>Floor-plan areas</h2>
            <p><?= $floorplan !== null ? 'Areas on the active floor plan, with size and renter.' : 'No active floor plan yet.' ?></p>
        </div>
    </header>

    <?php if ($floorplan !== null && $floorplanShapes !== []): ?>
        <div class="area-total-wrap">
            <div class="area-total-banner">
                <div class="area-total-copy">
                    <span class="area-total-eyebrow">Total exhibition area</span>
                    <div class="area-total-value">
                        <?= e(number_format($floorplanTotal, 1)) ?><small>m²</small>
                    </div>
                    <p class="area-total-sub">
                        Across <?= $floorplanCount ?> floor-plan <?= $floorplanCount === 1 ? 'area' : 'areas' ?>
                        · average <?= e(number_format($averageArea, 1)) ?> m² per area
                    </p>
                    <div class="area-total-stats">
                        <span><strong><?= $floorplanCount ?></strong> areas</span>
                        <span><strong><?= $assignedCount ?></strong> rented</span>
                        <span><strong><?= $vacantCount ?></strong> vacant</span>
                    </div>
                </div>

                <div class="area-total-occupancy">
                    <div class="area-total-ring" style="--area-rented: <?= e(number_format($rentedPercent, 2, '.', '')) ?>">
                        <div>
                            <strong><?= e(number_format($rentedPercent, 0)) ?>%</strong>
                            <span>rented</span>
                        </div>
                    </div>
                    <div class="area-total-legend">
                        <span><i class="area-total-dot area-total-dot--rented"></i>Rented <strong><?= e(number_format($assignedArea, 1)) ?> m²</strong></span>
                        <span><i class="area-total-dot area-total-dot--vacant"></i>Vacant <strong><?= e(number_format($vacantArea, 1)) ?> m²</strong></span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($floorplan === null): ?>
        <div class="card__body">
            <?php
            empty_state(
                'No floor plan yet',
                'Upload a floor plan and draw the exhibition areas first.',
                'layers',
                $canManage
                    ? '<a class="btn btn--sm btn--primary" href="' . e(url('floorplan.php')) . '">' . icon('layers', 16) . '<span>Open floor plan</span></a>'
                    : ''
            );
            ?>
        </div>
    <?php elseif ($floorplanShapes === []): ?>
        <div class="card__body">
            <?php
            empty_state(
                'No drawn areas on the floor plan',
                'Open the floor plan and draw the exhibition areas.',
                'layers',
                $canManage
                    ? '<a class="btn btn--sm btn--primary" href="' . e(url('floorplan.php')) . '">' . icon('layers', 16) . '<span>Draw areas</span></a>'
                    : ''
            );
            ?>
        </div>
    <?php else: ?>
        <?php if ($canManage): ?>
            <div class="card__body assign-renter-wrap">
                <?php if ($customers === []): ?>
                    <p class="form-note"><?= icon('info', 16) ?><span>No customer registrations yet. Add one in <a href="<?= e(url('register.php')) ?>">Customer registration</a> before assigning renters.</span></p>
                <?php else: ?>
                    <form method="post" action="<?= e(url('floorplan.php')) ?>" class="assign-renter">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="assign_renter">

                        <label class="assign-renter__field">
                            <span>Area</span>
                            <select name="shape_id" required>
                                <?php foreach ($floorplanShapes as $shape): ?>
                                    <option value="<?= (int) $shape['id'] ?>">
                                        <?= e((string) $shape['label']) ?><?= $shape['computed_area_m2'] !== null ? ' — ' . e(number_format((float) $shape['computed_area_m2'], 1)) . ' m²' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label class="assign-renter__field assign-renter__field--customer">
                            <span>Renter / owner</span>
                            <input type="search" id="renter-filter" placeholder="Search auction no. or customer…" autocomplete="off">
                            <select name="customer_registration_id" id="renter-customer" required>
                                <option value="0">— No customer / vacant —</option>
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
                        </label>

                        <button type="submit" class="btn btn--primary"><?= icon('user', 16) ?><span>Assign renter</span></button>
                    </form>
                    <p class="assign-renter__hint">Choose an area, choose the customer who owns or rents it, then assign. This updates the renter shown below.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="data-table floorplan-area-table">
                <thead>
                    <tr>
                        <th scope="col">Area</th>
                        <th scope="col">Dimensions</th>
                        <th scope="col" class="num">m²</th>
                        <th scope="col">Renter / owner</th>
                        <th scope="col">Registration</th>
                        <th scope="col">Auction</th>
                        <th scope="col" class="actions-col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($floorplanShapes as $shape): ?>
                        <?php
                        $renterName = (string) ($shape['renter_company_en'] ?: $shape['renter_company_th'] ?: '');
                        $renterId = (int) ($shape['customer_registration_id'] ?? 0);
                        ?>
                        <tr>
                            <td data-label="Area" class="cell-primary">
                                <strong><?= e((string) $shape['label']) ?></strong>
                                <?php if ((string) ($shape['notes'] ?? '') !== ''): ?><span class="table-sub"><?= e((string) $shape['notes']) ?></span><?php endif; ?>
                            </td>
                            <td data-label="Dimensions">
                                <?php if ($shape['computed_width_m'] !== null && $shape['computed_height_m'] !== null): ?>
                                    <?= $formatDimension((float) $shape['computed_width_m']) ?>
                                    ×
                                    <?= $formatDimension((float) $shape['computed_height_m']) ?> m
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td data-label="m²" class="num"><?= $shape['computed_area_m2'] !== null ? e(number_format((float) $shape['computed_area_m2'], 1)) : '—' ?></td>
                            <td data-label="Renter / owner">
                                <?php if ($renterId > 0 && $renterName !== ''): ?>
                                    <?php if ($canSeeCustomers): ?>
                                        <a class="table-title table-title--sm" href="<?= e(url('registration-view.php?id=' . $renterId)) ?>"><?= e($renterName) ?></a>
                                    <?php else: ?>
                                        <strong><?= e($renterName) ?></strong>
                                    <?php endif; ?>
                                    <span class="table-sub"><?= e(CustomerRegistration::TYPES[(string) ($shape['renter_type'] ?? '')] ?? 'Customer') ?><?= (string) ($shape['renter_source'] ?? '') === 'legacy' ? ' · Imported' : '' ?></span>
                                <?php else: ?>
                                    <span class="renter-vacant"><?= icon('user', 14) ?> Vacant / unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Registration"><span class="mono"><?= e((string) ($shape['renter_reg_no'] ?? '—')) ?></span></td>
                            <td data-label="Auction">
                            <?php
                            $renterAuctionNo = trim((string) ($shape['renter_auction_no'] ?? ''));
                            $roundName = trim((string) ($shape['auction_round_name'] ?? ''));
                            $roundCreated = trim((string) ($shape['auction_round_created_at'] ?? ''));
                            $roundCode = trim((string) ($shape['auction_round_code'] ?? ''));
                            $roundLabel = $roundCode !== ''
                                ? \App\Models\Auction::label(['name' => $roundName, 'created_at' => $roundCreated, 'code' => $roundCode])
                                : '';
                            ?>
                            <?php if ($roundLabel !== ''): ?>
                                <span class="table-title table-title--sm"><?= e($roundLabel) ?></span>
                                <?php if ($renterAuctionNo !== ''): ?><span class="table-sub">No. <?= e($renterAuctionNo) ?></span><?php endif; ?>
                            <?php else: ?>
                                <?= e($renterAuctionNo !== '' ? $renterAuctionNo : '—') ?>
                            <?php endif; ?>
                        </td>
                            <td data-label="Actions" class="actions-col">
                                <?php if ($renterId > 0 && $canSeeCustomers): ?>
                                    <a class="icon-btn" href="<?= e(url('contract-new.php?area_id=' . (int) $shape['id'])) ?>"
                                       title="Create contract for this area">
                                        <?= icon('file-text', 17) ?><span class="sr-only">Create contract</span>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script src="<?= e(asset('js/areas.js')) ?>" defer></script>
