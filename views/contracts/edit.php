<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed> $contract */
/** @var array<string, string> $contractData */
/** @var array<string, array{x: float, y: float, w: float, align: string, size: float}> $contractLayout */
/** @var string $background */
/** @var list<array<string, mixed>> $areas */
/** @var list<array<string, mixed>> $areaTypes */
/** @var array<string, mixed> $contractPricing */
/** @var array<string, string> $errors */
/** @var bool $canCancel */
/** @var bool $canManageBackground */
/** @var bool $isCancelled */

$headActions = '<a class="btn btn--ghost" href="' . e(url('contracts.php')) . '">'
    . icon('arrow-left', 17) . '<span>All contracts</span></a>'
    . '<a class="btn btn--secondary" href="' . e(url('contract-preview.php?id=' . (int) $contract['id'] . '&view=1')) . '" target="_blank" rel="noopener">'
    . icon('eye', 17) . '<span>Preview with background</span></a>'
    . '<a class="btn btn--ghost" href="' . e(url('contract-preview.php?id=' . (int) $contract['id'])) . '" target="_blank" rel="noopener">'
    . icon('maximize', 17) . '<span>A4 preview &amp; align</span></a>'
    . '<a class="btn btn--ghost" href="' . e(url('contract-print.php?id=' . (int) $contract['id'])) . '" target="_blank" rel="noopener">'
    . icon('download', 17) . '<span>Print values only</span></a>'
    . '<a class="btn btn--ghost" href="' . e(url('contract-print.php?id=' . (int) $contract['id'] . '&bg=1')) . '" target="_blank" rel="noopener">'
    . icon('layers', 17) . '<span>Print with background</span></a>';

if ($canCancel && !$isCancelled) {
    $headActions .= '<form method="post" action="' . e(url('contract.php?id=' . (int) $contract['id'])) . '" class="inline-form"'
        . ' data-confirm="Cancel this contract? It will remain visible as a cancelled record.">'
        . csrf_field()
        . '<input type="hidden" name="action" value="cancel_contract">'
        . '<button type="submit" class="btn btn--ghost btn--danger-text">' . icon('x-circle', 17) . '<span>Cancel contract</span></button>'
        . '</form>';
}

page_head(
    (string) $contract['contract_no'],
    'Contract date ' . e(fmt_date((string) $contract['contract_date'], 'd M Y')) . ($isCancelled ? ' · Cancelled' : ''),
    $headActions
);

$backgroundUrl = $background !== '' ? url('contract-background.php?id=' . (int) $contract['id']) : '';
$editable = !$isCancelled;
?>
<?php if ($isCancelled): ?>
    <div class="alert alert--warning" role="alert">
        <span class="alert__icon"><?= icon('x-circle', 20) ?></span>
        <p>
            <strong>This contract was cancelled</strong>
            <?php if (($contract['cancelled_at'] ?? null) !== null): ?>on <?= e(fmt_date((string) $contract['cancelled_at'], 'd M Y H:i')) ?><?php endif; ?>
            <?php if (trim((string) ($contract['cancelled_by_name'] ?? '')) !== ''): ?>by <?= e((string) $contract['cancelled_by_name']) ?><?php endif; ?>.
        </p>
    </div>
<?php endif; ?>
<?php if (isset($errors['form'])): ?>
    <div class="alert alert--error" role="alert"><span class="alert__icon"><?= icon('alert-triangle', 20) ?></span><p><?= e($errors['form']) ?></p></div>
<?php elseif ($errors !== []): ?>
    <div class="alert alert--error" role="alert"><span class="alert__icon"><?= icon('alert-triangle', 20) ?></span><p>Please correct the highlighted fields before saving.</p></div>
<?php endif; ?>

<?php if ($areas !== []): ?>
    <div class="contract-selected-areas" aria-label="Selected contract areas">
        <?php foreach ($areas as $area): ?>
            <span class="contract-selected-area">
                <strong><?= e((string) $area['label']) ?></strong>
                <?php if (trim((string) ($area['area_size'] ?? '')) !== ''): ?>
                    <small><?= e(number_format((float) $area['area_size'], 1)) ?> m²</small>
                <?php endif; ?>
            </span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('contract.php?id=' . (int) $contract['id'])) ?>" enctype="multipart/form-data" class="contract-editor contract-editor--form-only" id="contract-form">
    <?= csrf_field() ?>
    <input type="hidden" name="layout_json" id="contract-layout-json" value="<?= e(json_encode($contractLayout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">

    <div class="contract-editor__form">
        <section class="card">
            <header class="card__head"><div><h2>Contract basics</h2><p>The contract customer may differ from the area owner.</p></div></header>
            <div class="card__body form-stack">
                <div class="form-row">
                    <div class="field<?= isset($errors['contract_no']) ? ' has-error' : '' ?>">
                        <label for="contract-no">Contract number</label>
                        <input id="contract-no" name="contract_no" type="text" maxlength="40" required value="<?= e((string) $contract['contract_no']) ?>">
                        <?php if (isset($errors['contract_no'])): ?><p class="field__error"><?= e($errors['contract_no']) ?></p><?php endif; ?>
                    </div>
                    <div class="field<?= isset($errors['contract_date']) ? ' has-error' : '' ?>">
                        <label for="contract-date">Contract date</label>
                        <input id="contract-date" name="contract_date" type="date" required value="<?= e((string) $contract['contract_date']) ?>">
                        <?php if (isset($errors['contract_date'])): ?><p class="field__error"><?= e($errors['contract_date']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field<?= isset($errors['date_style']) ? ' has-error' : '' ?>">
                        <label for="contract-date-style">Contract date option</label>
                        <select id="contract-date-style" name="date_style" <?= $isCancelled ? 'disabled' : '' ?>>
                            <?php foreach (\App\Models\Contract::DATE_STYLES as $styleKey => $styleLabel): ?>
                                <option value="<?= e($styleKey) ?>"<?= selected((string) ($contract['date_style'] ?? 'thai'), $styleKey) ?>>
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
                               value="<?= e((string) ($contract['date_custom'] ?? '')) ?>" placeholder="e.g. 1 December 2026"
                               <?= $isCancelled ? 'disabled' : '' ?>>
                        <?php if (isset($errors['date_custom'])): ?><p class="field__error"><?= e($errors['date_custom']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="field<?= isset($errors['form_code']) ? ' has-error' : '' ?>">
                    <label for="contract-form-code">Pre-printed form code <span class="optional">optional</span></label>
                    <input id="contract-form-code" name="form_code" type="text" maxlength="80"
                           value="<?= e((string) ($contract['form_code'] ?? '')) ?>" placeholder="e.g. MTX2026-CAR-001"
                           <?= $isCancelled ? 'disabled' : '' ?>>
                    <?php if (isset($errors['form_code'])): ?><p class="field__error"><?= e($errors['form_code']) ?></p><?php endif; ?>
                    <p class="field__hint">Code printed on the physical pre-printed form, kept with this contract.</p>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="contract-status">Status</label>
                        <select id="contract-status" name="status" <?= $isCancelled ? 'disabled' : '' ?>>
                            <?php foreach (\App\Models\Contract::STATUSES as $statusKey => $statusLabel): ?>
                                <?php if ($statusKey === 'cancelled') { continue; } ?>
                                <option value="<?= e($statusKey) ?>"<?= selected((string) $contract['status'], $statusKey) ?>><?= e($statusLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="contract-background">Pre-printed form background</label>
                        <?php if ($canManageBackground): ?>
                            <input id="contract-background" name="background" type="file" accept="image/jpeg,image/png,image/webp" <?= $isCancelled ? 'disabled' : '' ?>>
                            <p class="field__hint">JPG, PNG or WebP, max 8 MB. The current background remains if no file is chosen.</p>
                        <?php else: ?>
                            <p class="field__hint">Only an administrator can replace the contract background.</p>
                        <?php endif; ?>
                        <?php if (isset($errors['background'])): ?><p class="field__error"><?= e($errors['background']) ?></p><?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <header class="card__head">
                <div><h2>Contract customer</h2><p>Area owner: <strong><?= e((string) ($contract['owner_name'] ?? '—')) ?></strong> · Area: <strong><?= e((string) ($contract['area_label'] ?? '—')) ?></strong></p></div>
                <a class="btn btn--ghost btn--xs" href="<?= e(url('registration-view.php?id=' . (int) $contract['customer_registration_id'])) ?>">Open customer</a>
            </header>
            <div class="card__body form-stack">
                <div class="field">
                    <label for="field-contract_person">Contract person</label>
                    <input id="field-contract_person" name="data[contract_person]" type="text" maxlength="500"
                           value="<?= e($contractData['contract_person']) ?>" data-contract-field="contract_person"
                           placeholder="Name of the person signing for the customer">
                    <p class="field__hint">Printed on the “ข้าพเจ้า” line above the company name.</p>
                </div>
                <div class="field">
                    <label for="field-customer_name">Company / customer name</label>
                    <input id="field-customer_name" name="data[customer_name]" type="text" maxlength="500" value="<?= e($contractData['customer_name']) ?>" data-contract-field="customer_name">
                </div>
                <div class="field">
                    <label for="field-customer_address">Address</label>
                    <textarea id="field-customer_address" name="data[customer_address]" rows="2" maxlength="500" data-contract-field="customer_address"><?= e($contractData['customer_address']) ?></textarea>
                </div>
                <div class="form-row">
                    <div class="field"><label for="field-customer_tax_id">Tax ID</label><input id="field-customer_tax_id" name="data[customer_tax_id]" type="text" maxlength="500" value="<?= e($contractData['customer_tax_id']) ?>" data-contract-field="customer_tax_id"></div>
                    <div class="field"><label for="field-customer_phone">Telephone</label><input id="field-customer_phone" name="data[customer_phone]" type="text" maxlength="500" value="<?= e($contractData['customer_phone']) ?>" data-contract-field="customer_phone"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label for="field-customer_fax">Fax</label><input id="field-customer_fax" name="data[customer_fax]" type="text" maxlength="500" value="<?= e($contractData['customer_fax']) ?>" data-contract-field="customer_fax"></div>
                    <div class="field"><label for="field-customer_products">Products displayed</label><input id="field-customer_products" name="data[customer_products]" type="text" maxlength="500" value="<?= e($contractData['customer_products']) ?>" data-contract-field="customer_products"></div>
                </div>
            </div>
        </section>

        <section class="card">
            <header class="card__head"><div><h2>Area type &amp; price</h2><p>Pick an area type to recalculate the amounts below, or keep manual amounts.</p></div></header>
            <div class="card__body form-stack">
                <div class="form-row">
                    <div class="field">
                        <label for="contract-area-type">Area type</label>
                        <select id="contract-area-type" name="area_type_code" <?= $isCancelled ? 'disabled' : '' ?>>
                            <option value="">— Manual amounts —</option>
                            <?php foreach ($areaTypes as $type): ?>
                                <?php
                                $typeCode = (string) $type['code'];
                                $typeFull = (float) $type['full_percent'];
                                $typeHalf = (float) $type['half_percent'];
                                $typeFree = (float) $type['free_percent'];
                                $typePrice = (float) $type['price_per_sqm'];
                                ?>
                                <option value="<?= e($typeCode) ?>"
                                        data-type-full="<?= e((string) $typeFull) ?>"
                                        data-type-half="<?= e((string) $typeHalf) ?>"
                                        data-type-free="<?= e((string) $typeFree) ?>"
                                        data-type-price="<?= e((string) $typePrice) ?>"
                                        <?= selected((string) ($contract['area_type_code'] ?? ''), $typeCode) ?>>
                                    <?= e(\App\Models\Contract::typeLabel($type)) ?> (<?= e(number_format($typePrice, 2, '.', ',')) ?> ฿/m²)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['area_type_code'])): ?><p class="field__error"><?= e($errors['area_type_code']) ?></p><?php endif; ?>
                        <p class="field__hint">Full / half / free percentages and the price per m² come from the type.</p>
                    </div>
                    <div class="field">
                        <label for="contract-discount-other">Other discount (฿)</label>
                        <input id="contract-discount-other" name="discount_other" type="number" min="0" step="0.01"
                               value="<?= e(number_format((float) ($contractPricing['discount_other'] ?? 0), 2, '.', '')) ?>"
                               <?= $isCancelled ? 'disabled' : '' ?>>
                        <p class="field__hint">Deducted from the full-price part first.</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Special discounts</label>
                        <label class="check-row">
                            <input type="checkbox" name="booked" value="1" <?= (float) ($contractPricing['booked_percent'] ?? 0) > 0 ? 'checked' : '' ?> <?= $isCancelled ? 'disabled' : '' ?>>
                            <span>Booked on event date (<?= e((string) \App\Models\Contract::BOOKED_DISCOUNT) ?>%)</span>
                        </label>
                        <label class="check-row">
                            <input type="checkbox" name="returning" value="1" <?= (float) ($contractPricing['returning_percent'] ?? 0) > 0 ? 'checked' : '' ?> <?= $isCancelled ? 'disabled' : '' ?>>
                            <span>Returning customer (<?= e((string) \App\Models\Contract::RETURNING_DISCOUNT) ?>%)</span>
                        </label>
                        <label class="check-row">
                            <span>Additional</span>
                            <input name="extra_percent" type="number" min="0" max="100" step="0.01"
                                   value="<?= e(number_format((float) ($contractPricing['extra_percent'] ?? 0), 2, '.', '')) ?>"
                                   aria-label="Additional special discount percent" <?= $isCancelled ? 'disabled' : '' ?>> %
                        </label>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <header class="card__head"><div><h2>Area and amounts</h2><p>Values printed on the contract. When an area type is selected, saving recalculates them.</p></div></header>
            <div class="card__body form-stack">
                <div class="form-row">
                    <div class="field"><label for="field-area_label">Area / booth</label><input id="field-area_label" name="data[area_label]" type="text" maxlength="500" value="<?= e($contractData['area_label']) ?>" data-contract-field="area_label"></div>
                    <div class="field"><label for="field-area_size">Area size (m²)</label><input id="field-area_size" name="data[area_size]" type="text" maxlength="500" value="<?= e(\App\Models\Contract::displayValue('area_size', $contractData['area_size'])) ?>" data-contract-field="area_size"></div>
                    <div class="field"><label for="field-price_per_sqm">Price / m²</label><input id="field-price_per_sqm" name="data[price_per_sqm]" type="text" maxlength="500" value="<?= e(\App\Models\Contract::displayValue('price_per_sqm', $contractData['price_per_sqm'])) ?>" data-contract-field="price_per_sqm"></div>
                </div>

                <div class="contract-amount-grid">
                    <span></span><span class="contract-amount-grid__head">%</span><span class="contract-amount-grid__head">Area (m²)</span><span class="contract-amount-grid__head">Amount (฿)</span>
                    <strong>Display</strong>
                    <input name="data[display_pct]" type="text" value="<?= e(\App\Models\Contract::displayValue('display_pct', $contractData['display_pct'])) ?>" data-contract-field="display_pct" aria-label="Display percent">
                    <input name="data[display_area]" type="text" value="<?= e(\App\Models\Contract::displayValue('display_area', $contractData['display_area'])) ?>" data-contract-field="display_area" aria-label="Display area">
                    <input name="data[display_amount]" type="text" value="<?= e(\App\Models\Contract::displayValue('display_amount', $contractData['display_amount'])) ?>" data-contract-field="display_amount" aria-label="Display amount">
                    <strong>Other use</strong>
                    <input name="data[other_pct]" type="text" value="<?= e(\App\Models\Contract::displayValue('other_pct', $contractData['other_pct'])) ?>" data-contract-field="other_pct" aria-label="Other percent">
                    <input name="data[other_area]" type="text" value="<?= e(\App\Models\Contract::displayValue('other_area', $contractData['other_area'])) ?>" data-contract-field="other_area" aria-label="Other area">
                    <input name="data[other_amount]" type="text" value="<?= e(\App\Models\Contract::displayValue('other_amount', $contractData['other_amount'])) ?>" data-contract-field="other_amount" aria-label="Other amount">
                    <strong>Commercial</strong>
                    <input name="data[commercial_pct]" type="text" value="<?= e(\App\Models\Contract::displayValue('commercial_pct', $contractData['commercial_pct'])) ?>" data-contract-field="commercial_pct" aria-label="Commercial percent">
                    <input name="data[commercial_area]" type="text" value="<?= e(\App\Models\Contract::displayValue('commercial_area', $contractData['commercial_area'])) ?>" data-contract-field="commercial_area" aria-label="Commercial area">
                    <input name="data[commercial_amount]" type="text" value="<?= e(\App\Models\Contract::displayValue('commercial_amount', $contractData['commercial_amount'])) ?>" data-contract-field="commercial_amount" aria-label="Commercial amount">
                </div>

                <div class="form-row">
                    <div class="field"><label for="field-discount_1">Discount 1</label><input id="field-discount_1" name="data[discount_1]" type="text" value="<?= e(\App\Models\Contract::displayValue('discount_1', $contractData['discount_1'])) ?>" data-contract-field="discount_1"></div>
                    <div class="field"><label for="field-discount_2">Discount 2</label><input id="field-discount_2" name="data[discount_2]" type="text" value="<?= e(\App\Models\Contract::displayValue('discount_2', $contractData['discount_2'])) ?>" data-contract-field="discount_2"></div>
                    <div class="field"><label for="field-discount_total">Discount total</label><input id="field-discount_total" name="data[discount_total]" type="text" value="<?= e(\App\Models\Contract::displayValue('discount_total', $contractData['discount_total'])) ?>" data-contract-field="discount_total"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label for="field-net_amount">Net</label><input id="field-net_amount" name="data[net_amount]" type="text" value="<?= e(\App\Models\Contract::displayValue('net_amount', $contractData['net_amount'])) ?>" data-contract-field="net_amount"></div>
                    <div class="field"><label for="field-vat">VAT 7%</label><input id="field-vat" name="data[vat]" type="text" value="<?= e(\App\Models\Contract::displayValue('vat', $contractData['vat'])) ?>" data-contract-field="vat"></div>
                    <div class="field"><label for="field-total_amount">Total</label><input id="field-total_amount" name="data[total_amount]" type="text" value="<?= e(\App\Models\Contract::displayValue('total_amount', $contractData['total_amount'])) ?>" data-contract-field="total_amount"></div>
                </div>
                <div class="contract-calc-actions">
                    <button type="button" class="btn btn--ghost btn--sm" id="contract-calculate"><?= icon('refresh', 16) ?><span>Recalculate amounts</span></button>
                    <span class="field__hint">Uses price × area, then discounts, VAT and total.</span>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a class="btn btn--ghost" href="<?= e(url('contracts.php')) ?>">Cancel</a>
            <a class="btn btn--ghost" href="<?= e(url('contract-preview.php?id=' . (int) $contract['id'])) ?>" target="_blank" rel="noopener">
                <?= icon('maximize', 17) ?><span>Open A4 preview</span>
            </a>
            <button type="submit" class="btn btn--primary" <?= $isCancelled ? 'disabled' : '' ?>><?= icon('check', 17) ?><span><?= $isCancelled ? 'Contract cancelled' : 'Save contract' ?></span></button>
        </div>
    </div>

</form>

<script src="<?= e(asset('js/contract-pricing.js')) ?>" defer></script>
<script src="<?= e(asset('js/contract-date.js')) ?>" defer></script>
<script src="<?= e(asset('js/contract-form.js')) ?>" defer></script>
