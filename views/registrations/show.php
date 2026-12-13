<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed> $registration */

use App\Models\BrandLogo;
use App\Models\CustomerRegistration;

$company = (string) ($registration['company_name_en'] ?: $registration['company_name_th'] ?: 'Untitled company');
$auction = (string) ($registration['auction_no'] ?? '');
$legacy = (string) ($registration['source'] ?? 'form') === 'legacy';
$addressParts = array_filter([
    (string) ($registration['address_no'] ?? ''),
    (string) ($registration['address_building'] ?? ''),
    (string) ($registration['address_floor'] ?? ''),
    (string) ($registration['address_village'] ?? ''),
    (string) ($registration['address_moo'] ?? ''),
    (string) ($registration['address_soi'] ?? ''),
    (string) ($registration['address_road'] ?? ''),
    (string) ($registration['address_sub_district'] ?? ''),
    (string) ($registration['address_district'] ?? ''),
    (string) ($registration['address_province'] ?? ''),
    (string) ($registration['address_postal_code'] ?? ''),
    (string) ($registration['address_country'] ?? ''),
], static fn (string $part): bool => trim($part) !== '');
$accountingAddress = array_filter([
    (string) ($registration['acc_address_no'] ?? ''),
    (string) ($registration['acc_address_building'] ?? ''),
    (string) ($registration['acc_address_floor'] ?? ''),
    (string) ($registration['acc_address_village'] ?? ''),
    (string) ($registration['acc_address_moo'] ?? ''),
    (string) ($registration['acc_address_soi'] ?? ''),
    (string) ($registration['acc_address_road'] ?? ''),
    (string) ($registration['acc_address_sub_district'] ?? ''),
    (string) ($registration['acc_address_district'] ?? ''),
    (string) ($registration['acc_address_province'] ?? ''),
    (string) ($registration['acc_address_postal_code'] ?? ''),
    (string) ($registration['acc_address_country'] ?? ''),
], static fn (string $part): bool => trim($part) !== '');
$accountingFilled = trim(implode('', array_map('strval', [
    $registration['acc_company_name_th'] ?? '',
    $registration['acc_company_name_en'] ?? '',
    $registration['acc_tax_id'] ?? '',
    $registration['acc_customer_no'] ?? '',
    $registration['acc_contact_name'] ?? '',
    implode('', $accountingAddress),
]))) !== '';
$details = is_array($registration['product_details'] ?? null) ? $registration['product_details'] : [];
$categories = is_array($registration['product_categories'] ?? null) ? $registration['product_categories'] : [];
foreach (array_keys($details) as $detailCategory) {
    if (!in_array((int) $detailCategory, $categories, true)) {
        $categories[] = (int) $detailCategory;
    }
}
sort($categories);

$primaryBrandLogo = null;
if ((string) ($registration['logo_path'] ?? '') === '') {
    foreach ($details as $brandText) {
        $primaryBrandLogo = BrandLogo::find((string) $brandText);
        if ($primaryBrandLogo !== null) {
            break;
        }
    }
}

$headActions = '<a class="btn btn--ghost" href="' . e(url('registrations.php')) . '">'
    . icon('arrow-left', 17) . '<span>Customer records</span></a>'
    . '<a class="btn btn--primary" href="' . e(url('register.php?id=' . (int) $registration['id'])) . '">'
    . icon('edit', 17) . '<span>Edit record</span></a>'
    . '<a class="btn btn--ghost" href="' . e(url('register.php')) . '">'
    . icon('plus', 17) . '<span>New registration</span></a>';

page_head('Customer record', (string) $registration['reg_no'] . ' · ' . $company, $headActions);
?>
<div class="reg-detail">
    <section class="card reg-detail__summary">
        <div class="card__body">
            <div class="reg-detail__identity">
                <?php if ((string) ($registration['logo_path'] ?? '') !== ''): ?>
                    <img class="reg-detail__logo" src="<?= e(url('customer-logo.php?id=' . (int) $registration['id'])) ?>" alt="<?= e($company) ?> logo">
                <?php elseif ($primaryBrandLogo !== null): ?>
                    <img class="reg-detail__logo" src="<?= e($primaryBrandLogo['url']) ?>" alt="<?= e($primaryBrandLogo['name']) ?> logo">
                <?php else: ?>
                    <span class="reg-detail__logo reg-detail__logo--letter"><?= e(mb_strtoupper(mb_substr($company, 0, 1))) ?></span>
                <?php endif; ?>
                <div>
                    <h2><?= e($company) ?></h2>
                    <?php if ((string) ($registration['company_name_th'] ?? '') !== '' && (string) $registration['company_name_en'] !== ''): ?>
                        <p><?= e((string) $registration['company_name_th']) ?></p>
                    <?php endif; ?>
                    <div class="reg-detail__badges">
                        <span class="badge badge--teal"><?= e((string) ($registration['type_label'] ?? 'Customer')) ?></span>
                        <span class="badge badge--muted">Group <?= e((string) $registration['customer_group_code']) ?></span>
                        <span class="badge badge--<?= $legacy ? 'muted' : 'teal' ?>"><?= $legacy ? 'Imported legacy record' : 'Registered' ?></span>
                    </div>
                </div>
            </div>
            <div class="reg-detail__metrics">
                <div><span>Registration</span><strong class="mono"><?= e((string) $registration['reg_no']) ?></strong></div>
                <div><span>Auction No.</span><strong><?= e($auction !== '' ? $auction : '—') ?></strong></div>
                <div><span>Created</span><strong><?= e(fmt_date((string) $registration['created_at'], 'd M Y')) ?></strong><small><?= e(fmt_time((string) $registration['created_at'])) ?></small></div>
                <div><span>Staff</span><strong><?= e((string) ($registration['created_by_name'] ?? '—')) ?></strong></div>
                <div><span>Tax ID</span><strong><?= e((string) ($registration['tax_id'] ?? '—')) ?></strong></div>
                <div><span>Customer No.</span><strong><?= e((string) ($registration['customer_no'] ?? '—')) ?></strong></div>
            </div>
        </div>
    </section>

    <div class="reg-detail__grid">
        <section class="card">
            <header class="card__head"><div><h2>Company &amp; contact</h2><p>Registration contact details.</p></div></header>
            <div class="card__body reg-detail__fields">
                <div><span>Company (English)</span><strong><?= e((string) ($registration['company_name_en'] ?? '—')) ?></strong></div>
                <div><span>Company (Thai)</span><strong><?= e((string) ($registration['company_name_th'] ?? '—')) ?></strong></div>
                <div class="reg-detail__wide"><span>Address</span><strong><?= $addressParts !== [] ? e(implode(' ', $addressParts)) : '—' ?></strong></div>
                <div><span>Telephone</span><strong><?= e((string) ($registration['tel'] ?? '—')) ?></strong></div>
                <div><span>Fax</span><strong><?= e((string) ($registration['fax'] ?? '—')) ?></strong></div>
                <div><span>Email</span><strong><?= e((string) ($registration['email'] ?? '—')) ?></strong></div>
                <div><span>Website</span><strong><?= e((string) ($registration['website'] ?? '—')) ?></strong></div>
                <div><span>Contact person 1</span><strong><?= e((string) ($registration['contact1_name'] ?? '—')) ?><?= (string) ($registration['contact1_position'] ?? '') !== '' ? ' · ' . e((string) $registration['contact1_position']) : '' ?></strong></div>
                <div><span>Contact person 2</span><strong><?= e((string) ($registration['contact2_name'] ?? '—')) ?><?= (string) ($registration['contact2_position'] ?? '') !== '' ? ' · ' . e((string) $registration['contact2_position']) : '' ?></strong></div>
            </div>
        </section>

        <section class="card">
            <header class="card__head"><div><h2>Accounting</h2><p>Billing details on the record.</p></div></header>
            <div class="card__body reg-detail__fields">
                <?php if (!$accountingFilled): ?>
                    <p class="reg-empty">No separate accounting details.</p>
                <?php else: ?>
                    <div><span>Accounting company (English)</span><strong><?= e((string) ($registration['acc_company_name_en'] ?? '—')) ?></strong></div>
                    <div><span>Accounting company (Thai)</span><strong><?= e((string) ($registration['acc_company_name_th'] ?? '—')) ?></strong></div>
                    <div class="reg-detail__wide"><span>Address</span><strong><?= $accountingAddress !== [] ? e(implode(' ', $accountingAddress)) : '—' ?></strong></div>
                    <div><span>Tax ID</span><strong><?= e((string) ($registration['acc_tax_id'] ?? '—')) ?></strong></div>
                    <div><span>Customer No.</span><strong><?= e((string) ($registration['acc_customer_no'] ?? '—')) ?></strong></div>
                    <div><span>Contact</span><strong><?= e((string) ($registration['acc_contact_name'] ?? '—')) ?><?= (string) ($registration['acc_contact_position'] ?? '') !== '' ? ' · ' . e((string) $registration['acc_contact_position']) : '' ?></strong></div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <section class="card">
        <header class="card__head"><div><h2>Product categories</h2><p>Categories and the brands or products recorded for each.</p></div></header>
        <div class="card__body">
            <?php if ($categories === []): ?>
                <p class="reg-empty">No product categories recorded.</p>
            <?php else: ?>
                <div class="reg-product-list">
                    <?php foreach ($categories as $category): ?>
                        <?php $number = (int) $category; ?>
                        <?php
                        $brandText = (string) ($details[$number] ?? '');
                        $brandLogo = BrandLogo::find($brandText);
                        ?>
                        <div class="reg-product">
                            <span class="reg-product__num"><?= $number ?></span>
                            <?php if ($brandLogo !== null): ?>
                                <img class="reg-product__logo" src="<?= e($brandLogo['url']) ?>"
                                     alt="<?= e($brandLogo['name']) ?>" title="<?= e($brandLogo['name']) ?>">
                            <?php endif; ?>
                            <div>
                                <strong><?= e(CustomerRegistration::PRODUCT_CATEGORIES[$number] ?? 'Category ' . $number) ?></strong>
                                <small><?= e($brandText !== '' ? $brandText : 'No brand / product recorded') ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ((string) ($registration['product_other'] ?? '') !== ''): ?>
                    <p class="reg-detail__note"><strong>Other:</strong> <?= e((string) $registration['product_other']) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <header class="card__head"><div><h2>Sales &amp; notes</h2><p>Internal follow-up information.</p></div></header>
        <div class="card__body reg-detail__fields">
            <div><span>Salesperson</span><strong><?= e((string) ($registration['salesperson'] ?? '—')) ?></strong></div>
            <div><span>Sales contact</span><strong><?= e((string) ($registration['sales_contact'] ?? '—')) ?></strong></div>
            <div class="reg-detail__wide"><span>Notes</span><strong class="reg-detail__pre"><?= e((string) ($registration['sales_notes'] ?? '—')) ?></strong></div>
        </div>
    </section>
</div>
