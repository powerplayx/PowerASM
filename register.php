<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\BrandLogo;
use App\Models\CustomerRegistration;

$user = require_login();
// Registration desk staff, managers and administrators can create and edit records.
require_permission('reservations.create');

$editId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $editId > 0;
$registration = null;

if ($isEdit) {
    $registration = CustomerRegistration::find($editId);
    if ($registration === null) {
        not_found('That customer registration does not exist.');
    }
}

$existingLogoPath = $isEdit ? (string) ($registration['logo_path'] ?? '') : null;

$textLimits = [
    'auction_no' => 64,
    'customer_type_other' => 160,
    'company_name_th' => 190,
    'company_name_en' => 190,
    'address_no' => 80,
    'address_building' => 120,
    'address_floor' => 60,
    'address_village' => 120,
    'address_moo' => 20,
    'address_soi' => 120,
    'address_road' => 120,
    'address_sub_district' => 120,
    'address_district' => 120,
    'address_province' => 120,
    'address_country' => 120,
    'address_postal_code' => 20,
    'tel' => 40,
    'fax' => 40,
    'email' => 190,
    'website' => 190,
    'contact1_name' => 120,
    'contact1_position' => 120,
    'contact2_name' => 120,
    'contact2_position' => 120,
    'tax_id' => 20,
    'customer_no' => 40,
    'acc_company_name_th' => 190,
    'acc_company_name_en' => 190,
    'acc_address_no' => 80,
    'acc_address_building' => 120,
    'acc_address_floor' => 60,
    'acc_address_village' => 120,
    'acc_address_moo' => 20,
    'acc_address_soi' => 120,
    'acc_address_road' => 120,
    'acc_address_sub_district' => 120,
    'acc_address_district' => 120,
    'acc_address_province' => 120,
    'acc_address_country' => 120,
    'acc_address_postal_code' => 20,
    'acc_tax_id' => 20,
    'acc_customer_no' => 40,
    'acc_contact_name' => 120,
    'acc_contact_position' => 120,
    'product_other' => 255,
    'salesperson' => 120,
    'sales_contact' => 160,
    'sales_notes' => 500,
];

$form = array_fill_keys(array_keys($textLimits), '');
$form['address_country'] = 'Thailand';
$form['customer_type'] = '';
$form['product_categories'] = [];
$form['product_brands'] = [];
$form['accounting_same'] = false;
$errors = [];
$logoUpload = null;

if ($isEdit && !is_post()) {
    foreach (array_keys($textLimits) as $field) {
        $form[$field] = (string) ($registration[$field] ?? '');
    }
    $form['customer_type'] = (string) ($registration['customer_type'] ?? '');
    $form['product_categories'] = is_array($registration['product_categories'] ?? null)
        ? array_values(array_map('intval', $registration['product_categories']))
        : [];
    $form['product_brands'] = is_array($registration['product_details'] ?? null)
        ? array_map('strval', $registration['product_details'])
        : [];
}

$canSeeAll = true;

if (is_post()) {
    csrf_verify();

    foreach (array_keys($textLimits) as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    $form['customer_type'] = trim((string) ($_POST['customer_type'] ?? ''));

    $postedCategories = $_POST['product_categories'] ?? [];
    $postedCategories = is_array($postedCategories) ? $postedCategories : [];
    $form['product_categories'] = [];
    foreach ($postedCategories as $category) {
        $category = (int) $category;
        if (isset(CustomerRegistration::PRODUCT_CATEGORIES[$category])) {
            $form['product_categories'][] = $category;
        }
    }
    $form['product_categories'] = array_values(array_unique($form['product_categories']));
    sort($form['product_categories']);

    $postedBrands = $_POST['product_brands'] ?? [];
    $postedBrands = is_array($postedBrands) ? $postedBrands : [];
    $form['product_brands'] = [];
    foreach ($form['product_categories'] as $category) {
        $brand = trim((string) ($postedBrands[$category] ?? ''));
        if ($brand !== '') {
            $form['product_brands'][$category] = $brand;
        }
    }

    $form['accounting_same'] = !empty($_POST['accounting_same']);

    $form['tax_id'] = preg_replace('/\D+/', '', $form['tax_id']) ?? '';
    $form['acc_tax_id'] = preg_replace('/\D+/', '', $form['acc_tax_id']) ?? '';
    $form['address_postal_code'] = preg_replace('/\s+/', '', $form['address_postal_code']) ?? '';
    $form['acc_address_postal_code'] = preg_replace('/\s+/', '', $form['acc_address_postal_code']) ?? '';

    if ($form['accounting_same']) {
        $copy = [
            'acc_company_name_th' => 'company_name_th',
            'acc_company_name_en' => 'company_name_en',
            'acc_address_no' => 'address_no',
            'acc_address_building' => 'address_building',
            'acc_address_floor' => 'address_floor',
            'acc_address_village' => 'address_village',
            'acc_address_moo' => 'address_moo',
            'acc_address_soi' => 'address_soi',
            'acc_address_road' => 'address_road',
            'acc_address_sub_district' => 'address_sub_district',
            'acc_address_district' => 'address_district',
            'acc_address_province' => 'address_province',
            'acc_address_country' => 'address_country',
            'acc_address_postal_code' => 'address_postal_code',
            'acc_tax_id' => 'tax_id',
            'acc_customer_no' => 'customer_no',
            'acc_contact_name' => 'contact1_name',
            'acc_contact_position' => 'contact1_position',
        ];
        foreach ($copy as $target => $source) {
            $form[$target] = $form[$source];
        }
    }

    foreach ($textLimits as $field => $limit) {
        if (mb_strlen($form[$field]) > $limit) {
            $errors[$field] = 'This value is too long (maximum ' . $limit . ' characters).';
        }
    }

    foreach ($form['product_brands'] as $category => $brand) {
        if (mb_strlen($brand) > 255) {
            $errors['product_brands_' . (int) $category] = 'Brand / product name is too long (maximum 255 characters).';
        }
    }

    if ($form['auction_no'] === '') {
        $errors['auction_no'] = $isEdit
            ? 'The Auction No. is required to save these changes.'
            : 'Enter the Auction No. to confirm this registration.';
    } elseif (CustomerRegistration::auctionExists($form['auction_no'], $isEdit ? $editId : null)) {
        $errors['auction_no'] = 'That Auction No. is already used by another registration.';
    }

    if (!isset(CustomerRegistration::TYPES[$form['customer_type']])) {
        $errors['customer_type'] = 'Choose a customer type.';
    }
    if ($form['customer_type'] === 'other' && $form['customer_type_other'] === '') {
        $errors['customer_type_other'] = 'Describe the other customer type.';
    }

    if ($form['company_name_th'] === '' && $form['company_name_en'] === '') {
        $errors['company_name_th'] = 'Enter the company name in Thai or English.';
    }

    foreach (['address_no', 'address_sub_district', 'address_district', 'address_province', 'address_postal_code'] as $field) {
        if ($form[$field] === '') {
            $errors[$field] = 'This field is required.';
        }
    }
    if ($form['address_postal_code'] !== '' && preg_match('/^\d{5}$/', $form['address_postal_code']) !== 1) {
        $errors['address_postal_code'] = 'Enter a 5-digit postal code.';
    }
    if ($form['acc_address_postal_code'] !== '' && preg_match('/^\d{5}$/', $form['acc_address_postal_code']) !== 1) {
        $errors['acc_address_postal_code'] = 'Enter a 5-digit postal code.';
    }

    if ($form['contact1_name'] === '') {
        $errors['contact1_name'] = 'Enter the primary contact person.';
    }
    if ($form['tel'] === '' && $form['email'] === '') {
        $errors['tel'] = 'Provide a telephone number or an email address.';
    }

    if ($form['email'] !== '') {
        $emails = preg_split('/[,;]+/', $form['email']) ?: [];
        foreach ($emails as $email) {
            $email = trim($email);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'One of the email addresses is invalid.';
                break;
            }
        }
    }

    foreach (['tax_id' => 'Tax ID', 'acc_tax_id' => 'Accounting Tax ID'] as $field => $label) {
        if ($form[$field] !== '' && preg_match('/^\d{13}$/', $form[$field]) !== 1) {
            $errors[$field] = $label . ' must contain 13 digits.';
        }
    }

    if ($form['product_categories'] === []) {
        $errors['product_categories'] = 'Choose at least one product category.';
    }
    if (in_array(33, $form['product_categories'], true) && $form['product_other'] === '') {
        $errors['product_other'] = 'Describe the other product category.';
    }

    $logoFile = $_FILES['logo'] ?? null;
    if (is_array($logoFile) && (int) ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ((int) $logoFile['error'] !== UPLOAD_ERR_OK) {
            $errors['logo'] = 'The logo could not be uploaded.';
        } elseif ((int) $logoFile['size'] > 2 * 1024 * 1024) {
            $errors['logo'] = 'The logo must be 2 MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file((string) $logoFile['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowed[$mime])) {
                $errors['logo'] = 'Use a JPG, PNG or WebP logo.';
            } else {
                $logoUpload = ['file' => $logoFile, 'extension' => $allowed[$mime]];
            }
        }
    }

    if ($errors === []) {
        $logoPath = null;

        if ($logoUpload !== null) {
            $directory = STORAGE_PATH . '/customer-logos';
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                $errors['logo'] = 'The logo folder is not writable. Check storage/customer-logos.';
            } else {
                $filename = 'logo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $logoUpload['extension'];
                if (move_uploaded_file((string) $logoUpload['file']['tmp_name'], $directory . '/' . $filename)) {
                    $logoPath = $filename;
                } else {
                    $errors['logo'] = 'The logo could not be saved.';
                }
            }
        }

        if ($errors === []) {
            $registrationData = [
                    'auction_no' => $form['auction_no'],
                    'customer_type' => $form['customer_type'],
                    'customer_type_other' => $form['customer_type_other'] !== '' ? $form['customer_type_other'] : null,
                    'company_name_th' => $form['company_name_th'] !== '' ? $form['company_name_th'] : null,
                    'company_name_en' => $form['company_name_en'] !== '' ? $form['company_name_en'] : null,
                    'logo_path' => $logoPath ?? ($isEdit ? $existingLogoPath : null),
                    'address_no' => $form['address_no'] ?: null,
                    'address_building' => $form['address_building'] ?: null,
                    'address_floor' => $form['address_floor'] ?: null,
                    'address_village' => $form['address_village'] ?: null,
                    'address_moo' => $form['address_moo'] ?: null,
                    'address_soi' => $form['address_soi'] ?: null,
                    'address_road' => $form['address_road'] ?: null,
                    'address_sub_district' => $form['address_sub_district'] ?: null,
                    'address_district' => $form['address_district'] ?: null,
                    'address_province' => $form['address_province'] ?: null,
                    'address_country' => $form['address_country'] ?: null,
                    'address_postal_code' => $form['address_postal_code'] ?: null,
                    'tel' => $form['tel'] ?: null,
                    'fax' => $form['fax'] ?: null,
                    'email' => $form['email'] ?: null,
                    'website' => $form['website'] ?: null,
                    'contact1_name' => $form['contact1_name'] ?: null,
                    'contact1_position' => $form['contact1_position'] ?: null,
                    'contact2_name' => $form['contact2_name'] ?: null,
                    'contact2_position' => $form['contact2_position'] ?: null,
                    'tax_id' => $form['tax_id'] ?: null,
                    'customer_no' => $form['customer_no'] ?: null,
                    'acc_company_name_th' => $form['acc_company_name_th'] ?: null,
                    'acc_company_name_en' => $form['acc_company_name_en'] ?: null,
                    'acc_address_no' => $form['acc_address_no'] ?: null,
                    'acc_address_building' => $form['acc_address_building'] ?: null,
                    'acc_address_floor' => $form['acc_address_floor'] ?: null,
                    'acc_address_village' => $form['acc_address_village'] ?: null,
                    'acc_address_moo' => $form['acc_address_moo'] ?: null,
                    'acc_address_soi' => $form['acc_address_soi'] ?: null,
                    'acc_address_road' => $form['acc_address_road'] ?: null,
                    'acc_address_sub_district' => $form['acc_address_sub_district'] ?: null,
                    'acc_address_district' => $form['acc_address_district'] ?: null,
                    'acc_address_province' => $form['acc_address_province'] ?: null,
                    'acc_address_country' => $form['acc_address_country'] ?: null,
                    'acc_address_postal_code' => $form['acc_address_postal_code'] ?: null,
                    'acc_tax_id' => $form['acc_tax_id'] ?: null,
                    'acc_customer_no' => $form['acc_customer_no'] ?: null,
                    'acc_contact_name' => $form['acc_contact_name'] ?: null,
                    'acc_contact_position' => $form['acc_contact_position'] ?: null,
                    'product_categories' => $form['product_categories'],
                    'product_details' => $form['product_brands'],
                    'product_other' => $form['product_other'] ?: null,
                    'salesperson' => $form['salesperson'] ?: null,
                    'sales_contact' => $form['sales_contact'] ?: null,
                    'sales_notes' => $form['sales_notes'] ?: null,
                    'created_by' => (int) $user['id'],
                ];

            try {
                if ($isEdit) {
                    CustomerRegistration::update($editId, $registrationData);

                    if ($logoPath !== null && $existingLogoPath !== null && $existingLogoPath !== $logoPath) {
                        @unlink(STORAGE_PATH . '/customer-logos/' . $existingLogoPath);
                    }

                    Audit::log(
                        'customer.update',
                        'Updated "' . ($form['company_name_en'] ?: $form['company_name_th']) . '" for auction ' . $form['auction_no'] . ' (' . $registration['reg_no'] . ')',
                        'customer_registration',
                        $editId
                    );

                    flash('success', 'Registration ' . $registration['reg_no'] . ' updated and confirmed for auction ' . $form['auction_no'] . '.');
                    redirect('registration-view.php?id=' . $editId);
                }

                $created = CustomerRegistration::create($registrationData);

                Audit::log(
                    'customer.register',
                    'Registered "' . ($form['company_name_en'] ?: $form['company_name_th']) . '" for auction ' . $form['auction_no'] . ' (' . $created['reg_no'] . ')',
                    'customer_registration',
                    $created['id']
                );

                flash('success', 'Registration ' . $created['reg_no'] . ' saved and confirmed for auction ' . $form['auction_no'] . '.');
                redirect('register.php');
            } catch (\PDOException $e) {
                if ($logoPath !== null) {
                    @unlink(STORAGE_PATH . '/customer-logos/' . $logoPath);
                }
                error_log('[ASM] customer registration failed: ' . $e->getMessage());

                if ((string) $e->getCode() === '23000' && stripos($e->getMessage(), 'auction') !== false) {
                    $errors['auction_no'] = 'That Auction No. is already used by another registration.';
                } else {
                    $errors['form'] = 'The registration could not be saved. Please try again.';
                }
            } catch (Throwable $e) {
                if ($logoPath !== null) {
                    @unlink(STORAGE_PATH . '/customer-logos/' . $logoPath);
                }
                error_log('[ASM] customer registration failed: ' . $e->getMessage());
                $errors['form'] = 'The registration could not be saved. Please try again.';
            }
        }
    }
}

$recent = CustomerRegistration::recent((int) $user['id'], $canSeeAll, 6);
$brandLogos = BrandLogo::all();

\App\View::render('register', [
    'title' => $isEdit ? 'Edit customer registration' : 'Customer registration',
    'active' => 'register',
    'user' => $user,
    'form' => $form,
    'errors' => $errors,
    'recent' => $recent,
    'canSeeAll' => $canSeeAll,
    'brandLogos' => $brandLogos,
    'isEdit' => $isEdit,
    'registration' => $registration,
    'existingLogoPath' => $existingLogoPath,
]);
