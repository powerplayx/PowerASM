<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed>|null $floorplan */
/** @var list<array<string, mixed>> $shapes */
/** @var array{name: string, notes: string, area_ids: list<int>} $form */
/** @var array<string, string> $errors */

$selectedIds = array_map('intval', $form['area_ids']);
$headActions = '<a class="btn btn--ghost" href="' . e(url('auctions.php')) . '">'
    . icon('arrow-left', 17) . '<span>All auctions</span></a>';
page_head('Create auction', 'Set up a lucky-draw round and choose every area that is ready for auction this round.', $headActions);
?>
<?php if (isset($errors['form'])): ?>
    <div class="alert alert--error" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <p><?= e($errors['form']) ?></p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('auction-new.php')) ?>" class="form-layout auction-form">
    <?= csrf_field() ?>

    <div class="form-main">
        <section class="card">
            <header class="card__head">
                <div>
                    <h2>Round details</h2>
                    <p>Give this draw a name the stage team can recognise.</p>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="field">
                    <label for="auction-name">Auction name</label>
                    <input id="auction-name" name="name" type="text" maxlength="150"
                           value="<?= e($form['name']) ?>" placeholder="e.g. Motor Expo lucky draw — round 1">
                    <p class="field__hint">Leave blank to use the current date and time.</p>
                </div>

                <div class="field">
                    <label for="auction-notes">Notes <span class="optional">optional</span></label>
                    <textarea id="auction-notes" name="notes" rows="3" maxlength="500"
                              placeholder="Stage instructions, timing or anything the team should know."><?= e($form['notes']) ?></textarea>
                </div>
            </div>
        </section>

        <section class="card" id="areas">
            <header class="card__head auction-areas-head">
                <div>
                    <h2>Ready areas</h2>
                    <p>Select one or more unowned areas that can be won in this round.</p>
                </div>
                <?php if ($shapes !== []): ?>
                    <div class="auction-area-tools">
                        <input id="auction-area-filter" type="search" autocomplete="off"
                               placeholder="Filter areas by name or owner…" aria-label="Filter ready areas">
                        <button type="button" class="btn btn--ghost btn--xs" data-select-all-areas>Select all</button>
                        <button type="button" class="btn btn--ghost btn--xs" data-clear-areas>Clear</button>
                    </div>
                <?php endif; ?>
            </header>

            <div class="card__body">
                <?php if ($floorplan === null): ?>
                    <p class="auction-empty-note">Upload a floor plan before creating an auction round.</p>
                <?php elseif ($shapes === []): ?>
                    <p class="auction-empty-note">The current floor plan has no unowned areas available for auction.</p>
                <?php else: ?>
                    <p class="field__hint auction-selected-count">
                        <strong data-area-selected-count><?= count($selectedIds) ?></strong> selected
                    </p>
                    <div class="auction-selected-list" data-area-selected-list aria-live="polite"></div>
                    <div class="auction-area-picker">
                        <?php foreach ($shapes as $shape): ?>
                            <?php
                            $width = $shape['width_m'] !== null ? (float) $shape['width_m'] : null;
                            $height = $shape['height_m'] !== null ? (float) $shape['height_m'] : null;
                            $size = $width !== null && $height !== null && $width > 0 && $height > 0
                                ? number_format($width * $height, 1) . ' m²'
                                : 'Size not set';
                            $owner = trim((string) ($shape['renter_company_en'] ?: $shape['renter_company_th'] ?: ''));
                            ?>
                            <label class="auction-area-option">
                                <input type="checkbox" name="area_ids[]" value="<?= (int) $shape['id'] ?>"
                                       data-area-checkbox <?= in_array((int) $shape['id'], $selectedIds, true) ? 'checked' : '' ?>>
                                <span class="auction-area-option__body">
                                    <strong><?= e((string) $shape['label']) ?></strong>
                                    <small><?= e($size) ?><?= $owner !== '' ? ' · Owner: ' . e($owner) : ' · Vacant' ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="auction-empty-note" data-area-filter-empty hidden>No ready areas match that filter.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <aside class="form-side">
        <section class="card auction-create-summary">
            <header class="card__head">
                <div><h2>Create round</h2><p>Areas can be changed later.</p></div>
            </header>
            <div class="card__body">
                <div class="auction-create-fact">
                    <span>Ready areas</span>
                    <strong data-area-selected-count><?= count($selectedIds) ?></strong>
                </div>
                <button type="submit" class="btn btn--primary btn--block" <?= $floorplan === null ? 'disabled' : '' ?>>
                    <?= icon('check', 17) ?><span>Create auction</span>
                </button>
            </div>
        </section>
    </aside>
</form>

<script src="<?= e(asset('js/auctions.js')) ?>" defer></script>
