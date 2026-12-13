<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed>|null $floorplan */
/** @var list<array<string, mixed>> $assignedShapes */
/** @var array<int, array{id: int, name: string, auction: string}> $owners */
/** @var list<array<string, mixed>> $customers */
/** @var array{contract_no: string, contract_date: string, form_code: string, owner_customer_id: int, area_shape_ids: list<int>, customer_registration_id: int, area_type_code: string, discount_other: float, booked: bool, returning: bool, extra_percent: float} $form */
/** @var list<array<string, mixed>> $areaTypes */
/** @var array<int, float|null> $shapeSqm */
/** @var array<string, float>|null $estimate */
/** @var float $estimateSqm */
/** @var array<string, string> $errors */

$headActions = '<a class="btn btn--ghost" href="' . e(url('contracts.php')) . '">'
    . icon('arrow-left', 17) . '<span>All contracts</span></a>';
page_head('Create contract', 'Choose the area owner first, then select the areas included in this contract.', $headActions);
?>
<?php if (isset($errors['form'])): ?>
    <div class="alert alert--error" role="alert"><span class="alert__icon"><?= icon('alert-triangle', 20) ?></span><p><?= e($errors['form']) ?></p></div>
<?php endif; ?>

<?php if ($assignedShapes === []): ?>
    <div class="alert alert--warning" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <p>No owner-assigned areas are available. Assign an owner to a floor-plan area first.</p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('contract-new.php')) ?>" class="form-layout" id="contract-create-form">
    <?= csrf_field() ?>
    <div class="form-main">
        <section class="card contract-step">
            <header class="card__head"><div><h2>1. Select area owner</h2><p>Only areas owned by this customer will be available.</p></div></header>
            <div class="card__body form-stack">
                <div class="field<?= isset($errors['owner_customer_id']) ? ' has-error' : '' ?>">
                    <label for="contract-owner">Area owner</label>
                    <select id="contract-owner" name="owner_customer_id" required>
                        <option value="0">— Choose the owner —</option>
                        <?php foreach ($owners as $owner): ?>
                            <option value="<?= (int) $owner['id'] ?>"<?= selected($form['owner_customer_id'], $owner['id']) ?>>
                                <?= $owner['auction'] !== '' ? e($owner['auction']) . ' : ' : '' ?><?= e($owner['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['owner_customer_id'])): ?><p class="field__error"><?= e($errors['owner_customer_id']) ?></p><?php endif; ?>
                </div>
            </div>
        </section>

        <section class="card contract-step">
            <header class="card__head">
                <div><h2>2. Select areas</h2><p>Select each available area for this contract, or use Select all available.</p></div>
                <div class="auction-area-tools">
                    <button type="button" class="btn btn--ghost btn--xs" id="contract-select-all">Select all available</button>
                    <button type="button" class="btn btn--ghost btn--xs" id="contract-clear-areas">Clear</button>
                </div>
            </header>
            <div class="card__body">
                <p class="field__hint"><strong id="contract-area-count"><?= count($form['area_shape_ids']) ?></strong> selected</p>
                <?php if (isset($errors['area_shape_ids'])): ?><p class="field__error"><?= e($errors['area_shape_ids']) ?></p><?php endif; ?>
                <div class="contract-area-picker" id="contract-area-picker">
                    <?php foreach ($assignedShapes as $shape): ?>
                        <?php
                        $ownerId = (int) ($shape['customer_registration_id'] ?? 0);
                        $ownerName = trim((string) ($shape['renter_company_en'] ?: $shape['renter_company_th'] ?: ''));
                        $shapeWidth = $shape['width_m'] !== null ? (float) $shape['width_m'] : 0.0;
                        $shapeHeight = $shape['height_m'] !== null ? (float) $shape['height_m'] : 0.0;
                        $size = $shapeWidth > 0 && $shapeHeight > 0 ? number_format($shapeWidth * $shapeHeight, 1) . ' m²' : 'Size not set';
                        ?>
                        <label class="contract-area-option" data-owner-id="<?= $ownerId ?>">
                            <input type="checkbox" name="area_shape_ids[]" value="<?= (int) $shape['id'] ?>"
                                   data-contract-area
                                   data-area-sqm="<?= $shapeSqm[(int) $shape['id']] !== null ? e(number_format((float) $shapeSqm[(int) $shape['id']], 2, '.', '')) : '' ?>"
                                   <?= in_array((int) $shape['id'], $form['area_shape_ids'], true) ? 'checked' : '' ?>>
                            <span>
                                <strong><?= e((string) $shape['label']) ?></strong>
                                <small><?= e($size) ?> · <?= e($ownerName) ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="card contract-step" id="contract-pricing-step">
            <header class="card__head">
                <div>
                    <h2>3. Area type &amp; price</h2>
                    <p>The area type sets the price per m² and splits the booked area into full-price, half-price and free parts.</p>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="contract-type-grid" role="radiogroup" aria-label="Area type">
                    <?php foreach ($areaTypes as $type): ?>
                        <?php
                        $typeCode = (string) $type['code'];
                        $typeFull = (float) $type['full_percent'];
                        $typeHalf = (float) $type['half_percent'];
                        $typeFree = (float) $type['free_percent'];
                        $typePrice = (float) $type['price_per_sqm'];
                        ?>
                        <label class="contract-type-option">
                            <input type="radio" name="area_type_code" value="<?= e($typeCode) ?>" required
                                   data-type-full="<?= e((string) $typeFull) ?>"
                                   data-type-half="<?= e((string) $typeHalf) ?>"
                                   data-type-free="<?= e((string) $typeFree) ?>"
                                   data-type-price="<?= e((string) $typePrice) ?>"
                                   <?= selected($form['area_type_code'], $typeCode) ?>>
                            <span>
                                <strong><?= e(\App\Models\Contract::typeLabel($type)) ?></strong>
                                <small>
                                    <?= e(rtrim(rtrim(number_format($typeFull, 2, '.', ''), '0'), '.')) ?>% full ·
                                    <?= e(rtrim(rtrim(number_format($typeHalf, 2, '.', ''), '0'), '.')) ?>% half ·
                                    <?= e(rtrim(rtrim(number_format($typeFree, 2, '.', ''), '0'), '.')) ?>% free ·
                                    <?= e(number_format($typePrice, 2, '.', ',')) ?> ฿/m²
                                </small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (isset($errors['area_type_code'])): ?><p class="field__error"><?= e($errors['area_type_code']) ?></p><?php endif; ?>

                <div class="form-row">
                    <div class="field">
                        <label for="contract-discount-other">Other discount (฿)</label>
                        <input id="contract-discount-other" name="discount_other" type="number" min="0" step="0.01"
                               value="<?= e(number_format((float) $form['discount_other'], 2, '.', '')) ?>">
                        <p class="field__hint">Deducted from the full-price part before the special discounts.</p>
                    </div>
                    <div class="field">
                        <label>Special discounts</label>
                        <label class="check-row">
                            <input type="checkbox" name="booked" value="1" <?= $form['booked'] ? 'checked' : '' ?>>
                            <span>Booked on event date (<?= e((string) \App\Models\Contract::BOOKED_DISCOUNT) ?>%)</span>
                        </label>
                        <label class="check-row">
                            <input type="checkbox" name="returning" value="1" <?= $form['returning'] ? 'checked' : '' ?>>
                            <span>Returning customer (<?= e((string) \App\Models\Contract::RETURNING_DISCOUNT) ?>%)</span>
                        </label>
                        <label class="check-row">
                            <span>Additional</span>
                            <input name="extra_percent" type="number" min="0" max="100" step="0.01"
                                   value="<?= e(number_format((float) $form['extra_percent'], 2, '.', '')) ?>" aria-label="Additional special discount percent"> %
                        </label>
                    </div>
                </div>

                <div class="contract-quote" id="contract-quote"
                     data-quote-total-sqm="<?= e(number_format($estimateSqm, 2, '.', '')) ?>"
                     data-quote-price="<?= $estimate !== null ? e(number_format((float) $estimate['price_per_sqm'], 2, '.', '')) : '0.00' ?>">
                    <div class="contract-quote__row contract-quote__row--head">
                        <span>Part of the area</span><span>%</span><span>Area (m²)</span><span>Amount (฿)</span>
                    </div>
                    <div class="contract-quote__row">
                        <span>Special display — free</span>
                        <span data-quote="free_percent">0</span>
                        <span data-quote="free_sqm">0.00</span>
                        <span data-quote="free_amount">0.00</span>
                    </div>
                    <div class="contract-quote__row">
                        <span>Semi-commercial — half price</span>
                        <span data-quote="half_percent">0</span>
                        <span data-quote="half_sqm">0.00</span>
                        <span data-quote="half_amount">0.00</span>
                    </div>
                    <div class="contract-quote__row">
                        <span>Commercial — full price</span>
                        <span data-quote="full_percent">0</span>
                        <span data-quote="full_sqm">0.00</span>
                        <span data-quote="full_amount">0.00</span>
                    </div>
                    <div class="contract-quote__row contract-quote__row--muted">
                        <span>Area size · price per m²</span>
                        <span></span>
                        <span data-quote="total_sqm">0.00</span>
                        <span data-quote="price_per_sqm">0.00</span>
                    </div>
                    <div class="contract-quote__row">
                        <span>Other discount</span><span></span><span></span>
                        <span data-quote="discount_other">0.00</span>
                    </div>
                    <div class="contract-quote__row">
                        <span>Special discount</span><span></span><span></span>
                        <span data-quote="discount_special">0.00</span>
                    </div>
                    <div class="contract-quote__row">
                        <span>Discount total</span><span></span><span></span>
                        <span data-quote="discount_total">0.00</span>
                    </div>
                    <div class="contract-quote__row contract-quote__row--net">
                        <span>Net amount</span><span></span><span></span>
                        <span data-quote="net_amount">0.00</span>
                    </div>
                    <div class="contract-quote__row">
                        <span>VAT 7%</span><span></span><span></span>
                        <span data-quote="vat">0.00</span>
                    </div>
                    <div class="contract-quote__row contract-quote__row--total">
                        <span>Total</span><span></span><span></span>
                        <span data-quote="total_amount">0.00</span>
                    </div>
                </div>
                <p class="field__hint">The server recalculates the amounts when the contract is created, using the same formulas.</p>
            </div>
        </section>

        <section class="card contract-step">
            <header class="card__head"><div><h2>4. Contract details</h2><p>Contract number and issue date.</p></div></header>
            <div class="card__body form-stack">
                <div class="form-row">
                    <div class="field<?= isset($errors['contract_no']) ? ' has-error' : '' ?>">
                        <label for="contract-no">Contract number</label>
                        <input id="contract-no" name="contract_no" type="text" maxlength="40" required value="<?= e($form['contract_no']) ?>">
                        <?php if (isset($errors['contract_no'])): ?><p class="field__error"><?= e($errors['contract_no']) ?></p><?php endif; ?>
                    </div>
                    <div class="field<?= isset($errors['contract_date']) ? ' has-error' : '' ?>">
                        <label for="contract-date">Contract date</label>
                        <input id="contract-date" name="contract_date" type="date" required value="<?= e($form['contract_date']) ?>">
                        <?php if (isset($errors['contract_date'])): ?><p class="field__error"><?= e($errors['contract_date']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field<?= isset($errors['date_style']) ? ' has-error' : '' ?>">
                        <label for="contract-date-style">Contract date option</label>
                        <select id="contract-date-style" name="date_style">
                            <?php foreach (\App\Models\Contract::DATE_STYLES as $styleKey => $styleLabel): ?>
                                <option value="<?= e($styleKey) ?>"<?= selected($form['date_style'], $styleKey) ?>>
                                    <?= e($styleLabel) ?> — <?= e(match ($styleKey) {
                                        'thai' => '1 ธ.ค. 2569',
                                        'english' => 'Dec 1, 2026',
                                        default => 'your own text',
                                    }) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['date_style'])): ?><p class="field__error"><?= e($errors['date_style']) ?></p><?php endif; ?>
                        <p class="field__hint">Prints as <strong data-date-preview>—</strong></p>
                    </div>
                    <div class="field<?= isset($errors['date_custom']) ? ' has-error' : '' ?>">
                        <label for="contract-date-custom">Custom date text <span class="optional">used when Custom</span></label>
                        <input id="contract-date-custom" name="date_custom" type="text" maxlength="120"
                               value="<?= e($form['date_custom']) ?>" placeholder="e.g. 1 December 2026">
                        <?php if (isset($errors['date_custom'])): ?><p class="field__error"><?= e($errors['date_custom']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="field<?= isset($errors['form_code']) ? ' has-error' : '' ?>">
                    <label for="contract-form-code">Pre-printed form code <span class="optional">optional</span></label>
                    <input id="contract-form-code" name="form_code" type="text" maxlength="80" value="<?= e($form['form_code']) ?>" placeholder="e.g. MTX2026-CAR-001">
                    <?php if (isset($errors['form_code'])): ?><p class="field__error"><?= e($errors['form_code']) ?></p><?php endif; ?>
                    <p class="field__hint">Record the code printed on the physical carbon/pre-printed form.</p>
                </div>
            </div>
        </section>

        <section class="card contract-step">
            <header class="card__head"><div><h2>5. Company signing the contract</h2><p>This can be a different customer or holding company from the area owner.</p></div></header>
            <div class="card__body form-stack">
                <div class="field<?= isset($errors['customer_registration_id']) ? ' has-error' : '' ?>">
                    <label for="contract-customer">Contract customer</label>
                    <input id="contract-customer-filter" type="search" autocomplete="off"
                           placeholder="Filter customers by name…" aria-label="Filter customers by name">
                    <select id="contract-customer" name="customer_registration_id" required>
                        <option value="0">— Choose the contract customer —</option>
                        <?php foreach ($customers as $customer): ?>
                            <?php
                            $name = trim((string) ($customer['company_name_en'] ?: $customer['company_name_th'] ?: $customer['reg_no']));
                            $auction = trim((string) ($customer['auction_no'] ?? ''));
                            ?>
                            <option value="<?= (int) $customer['id'] ?>"<?= selected($form['customer_registration_id'], $customer['id']) ?>>
                                <?= $auction !== '' ? e($auction) . ' : ' : '' ?><?= e($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['customer_registration_id'])): ?><p class="field__error"><?= e($errors['customer_registration_id']) ?></p><?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <aside class="form-side">
        <section class="card"><div class="card__body">
            <button type="submit" class="btn btn--primary btn--block" <?= $assignedShapes === [] ? 'disabled' : '' ?>>
                <?= icon('arrow-right', 17) ?><span>Create and open editor</span>
            </button>
            <p class="field__hint">Only the selected areas are placed on the contract. Other areas owned by the same customer remain available separately.</p>
        </div></section>
    </aside>
</form>

<script src="<?= e(asset('js/contract-pricing.js')) ?>" defer></script>
<script src="<?= e(asset('js/contract-date.js')) ?>" defer></script>
<script src="<?= e(asset('js/contract-new.js')) ?>" defer></script>
