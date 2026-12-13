<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed> $form */
/** @var array<string, string> $errors */
/** @var list<array<string, mixed>> $recent */
/** @var bool $canSeeAll */
/** @var list<array{key: string, name: string, url: string}> $brandLogos */
/** @var bool $isEdit */
/** @var array<string, mixed>|null $registration */
/** @var string|null $existingLogoPath */

use App\Models\CustomerRegistration;

$value = static fn (string $key): string => (string) ($form[$key] ?? '');
$hasError = static fn (string $key): bool => isset($errors[$key]);
$error = static fn (string $key): string => (string) ($errors[$key] ?? '');
$fieldClass = static fn (string $key): string => 'field' . (isset($errors[$key]) ? ' has-error' : '');

$selectedType = (string) ($form['customer_type'] ?? '');
$currentAuction = $isEdit ? (string) ($registration['auction_no'] ?? '') : '';
$formAction = $isEdit ? url('register.php?id=' . (int) $registration['id']) : url('register.php');
$selectedCategories = is_array($form['product_categories'] ?? null) ? $form['product_categories'] : [];
$productBrands = is_array($form['product_brands'] ?? null) ? $form['product_brands'] : [];
$accError = false;
foreach (array_keys($errors) as $errorKey) {
    if (str_starts_with($errorKey, 'acc_') || $errorKey === 'accounting_same') {
        $accError = true;
        break;
    }
}

$addressFields = [
    'address_no' => ['Address no.', true, '80', ''],
    'address_building' => ['Building', false, '120', ''],
    'address_floor' => ['Floor', false, '60', ''],
    'address_village' => ['Village', false, '120', ''],
    'address_moo' => ['Moo', false, '20', ''],
    'address_soi' => ['Soi', false, '120', ''],
    'address_road' => ['Road', false, '120', ''],
    'address_sub_district' => ['Sub-district', true, '120', ''],
    'address_district' => ['District', true, '120', ''],
    'address_province' => ['Province', true, '120', ''],
    'address_postal_code' => ['Postal code', true, '20', '\\d{5}'],
    'address_country' => ['Country', false, '120', ''],
];

$accountingAddressFields = [
    'acc_address_no' => ['Address no.', '80'],
    'acc_address_building' => ['Building', '120'],
    'acc_address_floor' => ['Floor', '60'],
    'acc_address_village' => ['Village', '120'],
    'acc_address_moo' => ['Moo', '20'],
    'acc_address_soi' => ['Soi', '120'],
    'acc_address_road' => ['Road', '120'],
    'acc_address_sub_district' => ['Sub-district', '120'],
    'acc_address_district' => ['District', '120'],
    'acc_address_province' => ['Province', '120'],
    'acc_address_postal_code' => ['Postal code', '20'],
    'acc_address_country' => ['Country', '120'],
];

$headActions = $isEdit
    ? '<a class="btn btn--ghost" href="' . e(url('registration-view.php?id=' . (int) $registration['id'])) . '">'
        . icon('arrow-left', 17) . '<span>Back to record</span></a>'
    : '<a class="btn btn--ghost" href="' . e(url('registrations.php')) . '">'
        . icon('arrow-left', 17) . '<span>Customer records</span></a>';

page_head(
    $isEdit ? 'Edit customer registration' : 'Customer registration',
    $isEdit
        ? 'Update the record and confirm the Auction No. shown for this save.'
        : 'Register an exhibitor for the auction. The Auction No. is required to confirm the record.',
    $headActions
);
?>
<?php if (isset($errors['form'])): ?>
    <div class="alert alert--error" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <p><?= e($errors['form']) ?></p>
    </div>
<?php elseif ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <p>Please correct the highlighted fields before saving.</p>
    </div>
<?php endif; ?>

<div class="alert alert--info reg-intro" role="note">
    <span class="alert__icon"><?= icon('info', 20) ?></span>
    <p><?= $isEdit ? 'Edit the registration details, then confirm the' : 'Complete the registration details, then enter the' ?> <strong>Auction No.</strong> in the confirmation panel. The record is only saved once that number is confirmed and is not already used by another registration.</p>
</div>

<form method="post" action="<?= e($formAction) ?>" class="form-layout reg-form" id="registration-form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $registration['id'] ?>">
    <?php endif; ?>

    <div class="form-main">
        <section class="card reg-section">
            <header class="card__head">
                <div class="reg-section__title">
                    <span class="reg-section__num">01</span>
                    <div>
                        <h2>Customer type</h2>
                        <p>Select the customer group for this exhibitor.</p>
                    </div>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="field<?= $hasError('customer_type') ? ' has-error' : '' ?>">
                    <label for="customer_type">Customer type <span class="req">*</span></label>
                    <select id="customer_type" name="customer_type" required>
                        <option value="" disabled <?= $selectedType === '' ? 'selected' : '' ?>>--- Please select ---</option>
                        <?php foreach (CustomerRegistration::TYPES as $typeKey => $typeLabel): ?>
                            <option value="<?= e($typeKey) ?>"
                                    data-code="<?= e(CustomerRegistration::GROUP_CODES[$typeKey]) ?>"
                                    <?= $selectedType === $typeKey ? 'selected' : '' ?>>
                                <?= e($typeLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field__hint">The group is stored with the registration for reporting.</p>
                    <?php if ($hasError('customer_type')): ?>
                        <p class="field__error"><?= e($error('customer_type')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="field reg-other<?= $hasError('customer_type_other') ? ' has-error' : '' ?>" id="customer-type-other-field">
                    <label for="customer_type_other">Other customer type</label>
                    <input id="customer_type_other" name="customer_type_other" type="text"
                           value="<?= e($value('customer_type_other')) ?>" maxlength="160"
                           placeholder="Describe the other customer type">
                    <?php if ($hasError('customer_type_other')): ?>
                        <p class="field__error"><?= e($error('customer_type_other')) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="card reg-section">
            <header class="card__head">
                <div class="reg-section__title">
                    <span class="reg-section__num">02</span>
                    <div>
                        <h2>Company information</h2>
                        <p>At least one company name is required.</p>
                    </div>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="reg-grid">
                    <div class="<?= $fieldClass('company_name_th') ?>">
                        <label for="company_name_th">Company name (Thai) <span class="optional">optional</span></label>
                        <input id="company_name_th" name="company_name_th" type="text" maxlength="190"
                               value="<?= e($value('company_name_th')) ?>" placeholder="บริษัท … จำกัด">
                        <?php if ($hasError('company_name_th')): ?><p class="field__error"><?= e($error('company_name_th')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('company_name_en') ?>">
                        <label for="company_name_en">Company name (English) <span class="optional">optional</span></label>
                        <input id="company_name_en" name="company_name_en" type="text" maxlength="190"
                               value="<?= e($value('company_name_en')) ?>" placeholder="Company Co., Ltd.">
                        <?php if ($hasError('company_name_en')): ?><p class="field__error"><?= e($error('company_name_en')) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="<?= $fieldClass('tax_id') ?>">
                        <label for="tax_id">Tax ID <span class="optional">optional</span></label>
                        <input id="tax_id" name="tax_id" type="text" inputmode="numeric" maxlength="17"
                               value="<?= e($value('tax_id')) ?>" placeholder="13 digits" pattern="\d{13}">
                        <?php if ($hasError('tax_id')): ?><p class="field__error"><?= e($error('tax_id')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('customer_no') ?>">
                        <label for="customer_no">Customer No. <span class="optional">optional</span></label>
                        <input id="customer_no" name="customer_no" type="text" maxlength="40"
                               value="<?= e($value('customer_no')) ?>" placeholder="e.g. MTK025">
                        <?php if ($hasError('customer_no')): ?><p class="field__error"><?= e($error('customer_no')) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="reg-logo">
                    <div class="reg-logo__preview" id="reg-logo-preview" aria-hidden="true">
                        <?php if ($isEdit && (string) ($existingLogoPath ?? '') !== ''): ?>
                            <img src="<?= e(url('customer-logo.php?id=' . (int) $registration['id'])) ?>" alt="">
                        <?php else: ?>
                            <span>LOGO</span>
                        <?php endif; ?>
                    </div>
                    <div class="reg-logo__controls">
                        <label for="logo">Company logo <span class="optional">optional</span></label>
                        <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
                        <p class="field__hint">JPG, PNG or WebP, up to 2 MB.</p>
                        <?php if ($hasError('logo')): ?><p class="field__error"><?= e($error('logo')) ?></p><?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card reg-section">
            <header class="card__head">
                <div class="reg-section__title">
                    <span class="reg-section__num">03</span>
                    <div>
                        <h2>Address</h2>
                        <p>Company address used for this registration.</p>
                    </div>
                </div>
            </header>
            <div class="card__body">
                <div class="field address-search">
                    <label for="address-search">Search address <span class="optional">Thai</span></label>
                    <div class="address-search__box">
                        <?= icon('search', 18) ?>
                        <input id="address-search" type="search" placeholder="Type part of a sub-district, district, province or postal code"
                               autocomplete="off" spellcheck="false"
                               role="combobox" aria-autocomplete="list" aria-expanded="false"
                               aria-controls="address-search-results" aria-describedby="address-search-status"
                               data-address-search-url="<?= e(url('address-search.php')) ?>">
                        <div class="address-search__results" id="address-search-results" role="listbox" hidden></div>
                    </div>
                    <p class="field__hint" id="address-search-status" aria-live="polite">
                        Suggestions fill the sub-district, district, province and postal code.
                    </p>
                </div>

                <div class="reg-grid reg-grid--3">
                    <?php foreach ($addressFields as $fieldName => [$label, $required, $max, $pattern]): ?>
                        <div class="<?= $fieldClass($fieldName) ?>">
                            <label for="<?= e($fieldName) ?>"><?= e($label) ?><?= $required ? ' <span class="req">*</span>' : '' ?></label>
                            <input id="<?= e($fieldName) ?>" name="<?= e($fieldName) ?>" type="text"
                                   maxlength="<?= e($max) ?>" value="<?= e($value($fieldName)) ?>"
                                   <?= $pattern !== '' ? 'pattern="' . e($pattern) . '"' : '' ?>
                                   <?= $required ? 'required' : '' ?>>
                            <?php if ($hasError($fieldName)): ?><p class="field__error"><?= e($error($fieldName)) ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="card reg-section">
            <header class="card__head">
                <div class="reg-section__title">
                    <span class="reg-section__num">04</span>
                    <div>
                        <h2>Contact</h2>
                        <p>Phone or email is required; the primary contact is required.</p>
                    </div>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="reg-grid">
                    <div class="<?= $fieldClass('tel') ?>">
                        <label for="tel">Telephone</label>
                        <input id="tel" name="tel" type="text" maxlength="40" value="<?= e($value('tel')) ?>" placeholder="0 2018 8664">
                        <?php if ($hasError('tel')): ?><p class="field__error"><?= e($error('tel')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('fax') ?>">
                        <label for="fax">Fax</label>
                        <input id="fax" name="fax" type="text" maxlength="40" value="<?= e($value('fax')) ?>" placeholder="0 2222 4654">
                        <?php if ($hasError('fax')): ?><p class="field__error"><?= e($error('fax')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('email') ?>">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="text" inputmode="email" maxlength="190"
                               value="<?= e($value('email')) ?>" placeholder="name@company.com">
                        <?php if ($hasError('email')): ?><p class="field__error"><?= e($error('email')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('website') ?>">
                        <label for="website">Website</label>
                        <input id="website" name="website" type="text" maxlength="190"
                               value="<?= e($value('website')) ?>" placeholder="www.company.com">
                        <?php if ($hasError('website')): ?><p class="field__error"><?= e($error('website')) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="reg-grid">
                    <div class="<?= $fieldClass('contact1_name') ?>">
                        <label for="contact1_name">Contact person 1 <span class="req">*</span></label>
                        <input id="contact1_name" name="contact1_name" type="text" maxlength="120" required
                               value="<?= e($value('contact1_name')) ?>" placeholder="Full name">
                        <?php if ($hasError('contact1_name')): ?><p class="field__error"><?= e($error('contact1_name')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('contact1_position') ?>">
                        <label for="contact1_position">Position</label>
                        <input id="contact1_position" name="contact1_position" type="text" maxlength="120"
                               value="<?= e($value('contact1_position')) ?>" placeholder="e.g. Marketing Manager">
                        <?php if ($hasError('contact1_position')): ?><p class="field__error"><?= e($error('contact1_position')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('contact2_name') ?>">
                        <label for="contact2_name">Contact person 2 <span class="optional">optional</span></label>
                        <input id="contact2_name" name="contact2_name" type="text" maxlength="120"
                               value="<?= e($value('contact2_name')) ?>" placeholder="Full name">
                        <?php if ($hasError('contact2_name')): ?><p class="field__error"><?= e($error('contact2_name')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('contact2_position') ?>">
                        <label for="contact2_position">Position</label>
                        <input id="contact2_position" name="contact2_position" type="text" maxlength="120"
                               value="<?= e($value('contact2_position')) ?>" placeholder="e.g. Coordinator">
                        <?php if ($hasError('contact2_position')): ?><p class="field__error"><?= e($error('contact2_position')) ?></p><?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <details class="card reg-section reg-details"<?= $accError ? ' open' : '' ?>>
            <summary>
                <span class="reg-section__num">05</span>
                <span>
                    <strong>Accounting &amp; tax</strong>
                    <small>Optional — billing address, tax ID and accounting contact.</small>
                </span>
                <?= icon('chevron-down', 18) ?>
            </summary>
            <div class="card__body form-stack">
                <label class="reg-check reg-check--inline">
                    <input type="checkbox" name="accounting_same" value="1" id="accounting_same"
                           <?= !empty($form['accounting_same']) ? 'checked' : '' ?>>
                    <span>Same company, address and contact as above</span>
                </label>

                <div class="reg-address-copy">
                    <button type="button" class="btn btn--sm btn--ghost" id="copy-account-address">
                        <?= icon('copy', 16) ?><span>Copy address from Address</span>
                    </button>
                    <span class="reg-address-copy__status" id="copy-account-address-status" aria-live="polite"></span>
                </div>

                <div class="reg-grid">
                    <div class="<?= $fieldClass('acc_company_name_th') ?>">
                        <label for="acc_company_name_th">Accounting company name (Thai)</label>
                        <input id="acc_company_name_th" name="acc_company_name_th" type="text" maxlength="190"
                               value="<?= e($value('acc_company_name_th')) ?>">
                        <?php if ($hasError('acc_company_name_th')): ?><p class="field__error"><?= e($error('acc_company_name_th')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('acc_company_name_en') ?>">
                        <label for="acc_company_name_en">Accounting company name (English)</label>
                        <input id="acc_company_name_en" name="acc_company_name_en" type="text" maxlength="190"
                               value="<?= e($value('acc_company_name_en')) ?>">
                        <?php if ($hasError('acc_company_name_en')): ?><p class="field__error"><?= e($error('acc_company_name_en')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('acc_tax_id') ?>">
                        <label for="acc_tax_id">Accounting Tax ID</label>
                        <input id="acc_tax_id" name="acc_tax_id" type="text" inputmode="numeric" maxlength="17"
                               value="<?= e($value('acc_tax_id')) ?>" pattern="\d{13}">
                        <?php if ($hasError('acc_tax_id')): ?><p class="field__error"><?= e($error('acc_tax_id')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('acc_customer_no') ?>">
                        <label for="acc_customer_no">Accounting Customer No.</label>
                        <input id="acc_customer_no" name="acc_customer_no" type="text" maxlength="40"
                               value="<?= e($value('acc_customer_no')) ?>">
                        <?php if ($hasError('acc_customer_no')): ?><p class="field__error"><?= e($error('acc_customer_no')) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="reg-grid reg-grid--3">
                    <?php foreach ($accountingAddressFields as $fieldName => [$label, $max]): ?>
                        <div class="<?= $fieldClass($fieldName) ?>">
                            <label for="<?= e($fieldName) ?>"><?= e($label) ?></label>
                            <input id="<?= e($fieldName) ?>" name="<?= e($fieldName) ?>" type="text"
                                   maxlength="<?= e($max) ?>" value="<?= e($value($fieldName)) ?>">
                            <?php if ($hasError($fieldName)): ?><p class="field__error"><?= e($error($fieldName)) ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="reg-grid">
                    <div class="<?= $fieldClass('acc_contact_name') ?>">
                        <label for="acc_contact_name">Accounting contact name</label>
                        <input id="acc_contact_name" name="acc_contact_name" type="text" maxlength="120"
                               value="<?= e($value('acc_contact_name')) ?>">
                        <?php if ($hasError('acc_contact_name')): ?><p class="field__error"><?= e($error('acc_contact_name')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('acc_contact_position') ?>">
                        <label for="acc_contact_position">Accounting contact position</label>
                        <input id="acc_contact_position" name="acc_contact_position" type="text" maxlength="120"
                               value="<?= e($value('acc_contact_position')) ?>">
                        <?php if ($hasError('acc_contact_position')): ?><p class="field__error"><?= e($error('acc_contact_position')) ?></p><?php endif; ?>
                    </div>
                </div>
            </div>
        </details>

        <section class="card reg-section">
            <header class="card__head">
                <div class="reg-section__title">
                    <span class="reg-section__num">06</span>
                    <div>
                        <h2>Product categories</h2>
                        <p>Select the categories shown at the exhibition and enter the brand or product name for each.</p>
                    </div>
                </div>
            </header>
            <div class="card__body">
                <div class="reg-category-grid<?= $hasError('product_categories') ? ' has-error' : '' ?>">
                    <?php foreach (CustomerRegistration::PRODUCT_CATEGORIES as $number => $label): ?>
                        <label class="reg-check reg-check--compact">
                            <input type="checkbox" name="product_categories[]" value="<?= (int) $number ?>"
                                   <?= in_array($number, $selectedCategories, true) ? 'checked' : '' ?>>
                            <span class="reg-check__num"><?= (int) $number ?></span>
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if ($hasError('product_categories')): ?>
                    <p class="field__error"><?= e($error('product_categories')) ?></p>
                <?php endif; ?>

                <div class="reg-brand-block">
                    <div class="reg-brand-block__head">
                        <h3>Brand / product per category</h3>
                        <p>Optional. These names appear on the customer record.</p>
                    </div>
                    <div class="reg-brand-grid">
                        <?php foreach (CustomerRegistration::PRODUCT_CATEGORIES as $number => $label): ?>
                            <?php $isSelected = in_array($number, $selectedCategories, true); ?>
                            <div class="field reg-brand-field" data-brand-category="<?= (int) $number ?>" <?= $isSelected ? '' : 'hidden' ?>>
                                <label for="product_brand_<?= (int) $number ?>">
                                    <span class="reg-brand-field__num"><?= (int) $number ?></span>
                                    <?= e($label) ?>
                                </label>
                                <input id="product_brand_<?= (int) $number ?>"
                                       name="product_brands[<?= (int) $number ?>]"
                                       type="text" maxlength="255"
                                       list="product-brand-options"
                                       value="<?= e((string) ($productBrands[$number] ?? '')) ?>"
                                       placeholder="Brand or product name"
                                       <?= $isSelected ? '' : 'disabled' ?>>
                                <span class="product-brand-logo" data-brand-logo-for="<?= (int) $number ?>" hidden></span>
                                <?php if ($hasError('product_brands_' . $number)): ?>
                                    <p class="field__error"><?= e($error('product_brands_' . $number)) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <datalist id="product-brand-options">
                    <?php foreach ($brandLogos as $brandLogo): ?>
                        <option value="<?= e((string) $brandLogo['name']) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <div id="product-brand-logo-data" data-brands="<?= e(json_encode($brandLogos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" hidden></div>

                <div class="field reg-other<?= $hasError('product_other') ? ' has-error' : '' ?>" id="product-other-field">
                    <label for="product_other">Other product category</label>
                    <input id="product_other" name="product_other" type="text" maxlength="255"
                           value="<?= e($value('product_other')) ?>" placeholder="Please specify">
                    <?php if ($hasError('product_other')): ?><p class="field__error"><?= e($error('product_other')) ?></p><?php endif; ?>
                </div>
            </div>
        </section>

        <section class="card reg-section">
            <header class="card__head">
                <div class="reg-section__title">
                    <span class="reg-section__num">07</span>
                    <div>
                        <h2>Sales &amp; internal notes</h2>
                        <p>Optional details for the sales team.</p>
                    </div>
                </div>
            </header>
            <div class="card__body">
                <div class="reg-grid">
                    <div class="<?= $fieldClass('salesperson') ?>">
                        <label for="salesperson">Salesperson</label>
                        <input id="salesperson" name="salesperson" type="text" maxlength="120"
                               value="<?= e($value('salesperson')) ?>" placeholder="Sales staff name">
                        <?php if ($hasError('salesperson')): ?><p class="field__error"><?= e($error('salesperson')) ?></p><?php endif; ?>
                    </div>
                    <div class="<?= $fieldClass('sales_contact') ?>">
                        <label for="sales_contact">Sales contact</label>
                        <input id="sales_contact" name="sales_contact" type="text" maxlength="160"
                               value="<?= e($value('sales_contact')) ?>" placeholder="Phone or email">
                        <?php if ($hasError('sales_contact')): ?><p class="field__error"><?= e($error('sales_contact')) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="<?= $fieldClass('sales_notes') ?>">
                    <label for="sales_notes">Notes</label>
                    <textarea id="sales_notes" name="sales_notes" rows="3" maxlength="500"
                              placeholder="Any internal notes for this registration…"><?= e($value('sales_notes')) ?></textarea>
                    <?php if ($hasError('sales_notes')): ?><p class="field__error"><?= e($error('sales_notes')) ?></p><?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <aside class="form-side">
        <div class="card reg-confirm-card">
            <div class="reg-confirm-card__head">
                <span class="reg-confirm-card__eyebrow">Confirmation</span>
                <h2>Confirm &amp; save</h2>
                <p><?= $isEdit ? 'Confirm the Auction No. for these changes.' : 'Enter the Auction No. to confirm this registration.' ?></p>
            </div>
            <div class="reg-confirm-card__body">
                <div class="reg-meta">
                    <div><span>Registration</span><strong><?= e($isEdit ? (string) $registration['reg_no'] : 'New record') ?></strong></div>
                    <div><span>Type group</span><strong id="reg-group-code">—</strong></div>
                    <div><span>Date</span><strong><?= e(date('d M Y')) ?></strong></div>
                    <div><span>Staff</span><strong><?= e((string) $user['full_name']) ?></strong></div>
                </div>

                <div class="field<?= $hasError('auction_no') ? ' has-error' : '' ?> reg-auction">
                    <label for="auction_no">Auction No. <span class="req">*</span></label>
                    <input id="auction_no" name="auction_no" type="text" maxlength="64" required
                           autocomplete="off" value="<?= e($value('auction_no')) ?>"
                           placeholder="Enter auction number">
                    <?php if ($hasError('auction_no')): ?>
                        <p class="field__error"><?= e($error('auction_no')) ?></p>
                    <?php elseif ($isEdit && $currentAuction !== ''): ?>
                        <p class="field__hint">Loaded from this record <strong><?= $currentAuction !== '' ? ': ' . e($currentAuction) : '' ?></strong>. It must remain unique and cannot be left blank.</p>
                    <?php else: ?>
                        <p class="field__hint">Required. It must not match another registration.</p>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn--primary btn--block btn--lg" id="registration-save">
                    <?= icon('check', 18) ?><span><?= $isEdit ? 'Save changes' : 'Save registration' ?></span>
                </button>
                <p class="reg-confirm-note"><?= icon('lock', 13) ?><span>Auction No. is required on every save and must be unique.</span></p>
            </div>
        </div>

        <div class="card reg-recent-card">
            <header class="card__head">
                <div>
                    <h2>Recent registrations</h2>
                    <p>Latest records from all staff.</p>
                </div>
                <a class="btn btn--ghost btn--xs" href="<?= e(url('registrations.php')) ?>">View all</a>
            </header>
            <div class="card__body">
                <?php if ($recent === []): ?>
                    <p class="reg-empty">No customer registrations yet.</p>
                <?php else: ?>
                    <div class="reg-recent">
                        <?php foreach ($recent as $row): ?>
                            <?php
                            $company = (string) ($row['company_name_en'] ?: $row['company_name_th'] ?: 'Untitled company');
                            $initial = mb_strtoupper(mb_substr($company, 0, 1));
                            ?>
                            <div class="reg-recent__item">
                                <?php if ((string) ($row['logo_path'] ?? '') !== ''): ?>
                                    <img class="reg-logo-thumb" src="<?= e(url('customer-logo.php?id=' . (int) $row['id'])) ?>" alt="">
                                <?php else: ?>
                                    <span class="reg-logo-thumb reg-logo-thumb--letter"><?= e($initial) ?></span>
                                <?php endif; ?>
                                <div class="reg-recent__text">
                                    <strong><?= e($company) ?></strong>
                                    <small><?= e((string) $row['reg_no']) ?> · Auction <?= e((string) $row['auction_no'] !== '' ? (string) $row['auction_no'] : '—') ?> · <?= e((string) ($row['type_label'] ?? 'Customer')) ?></small>
                                </div>
                                <a class="reg-recent__open" href="<?= e(url('registration-view.php?id=' . (int) $row['id'])) ?>" aria-label="View <?= e((string) $row['reg_no']) ?>"><?= icon('arrow-right', 15) ?></a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </aside>
</form>

<script src="<?= e(asset('js/register.js')) ?>" defer></script>
