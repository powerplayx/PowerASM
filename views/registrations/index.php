<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array{q: string, type: string, auction_only: bool} $filters */
/** @var array{rows: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int} $result */

use App\Models\BrandLogo;
use App\Models\CustomerRegistration;

$hasFilters = $filters['q'] !== '' || $filters['type'] !== '' || !empty($filters['auction_only']);
$headActions = '<a class="btn btn--primary" href="' . e(url('register.php')) . '">'
    . icon('plus', 18) . '<span>New registration</span></a>';

page_head(
    'Customer records',
    $result['total'] . ($result['total'] === 1 ? ' customer registration' : ' customer registrations') . ($hasFilters ? ' matching your filters' : ''),
    $headActions
);
?>
<form class="filter-bar" method="get" action="<?= e(url('registrations.php')) ?>">
    <div class="filter-bar__search">
        <span class="input-wrap__icon"><?= icon('search', 18) ?></span>
        <input type="search" name="q" value="<?= e($filters['q']) ?>"
               placeholder="Search reg no., company, auction, tax ID or contact…"
               aria-label="Search customer records">
    </div>

    <label class="filter-bar__field">
        <span>Type</span>
        <select name="type">
            <option value="">All customer types</option>
            <?php foreach (CustomerRegistration::TYPES as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= selected($filters['type'], $key) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="switch filter-bar__switch">
        <input type="checkbox" name="auction_only" value="1"<?= !empty($filters['auction_only']) ? ' checked' : '' ?>>
        <span class="switch__track" aria-hidden="true"></span>
        <span class="filter-bar__switch-label">Only auction</span>
    </label>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn--secondary"><?= icon('filter', 16) ?><span>Apply</span></button>
        <?php if ($hasFilters): ?>
            <a class="btn btn--ghost" href="<?= e(url('registrations.php')) ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="card card--table">
    <?php if ($result['rows'] === []): ?>
        <div class="card__body">
            <?php
            empty_state(
                $hasFilters ? 'No customer records match' : 'No customer records yet',
                $hasFilters
                    ? 'Try another search or clear the filters, including “Only auction”.'
                    : 'Use Customer registration to add the first exhibitor.',
                'users',
                '<a class="btn btn--sm btn--primary" href="' . e(url('register.php')) . '">'
                    . icon('plus', 16) . '<span>New registration</span></a>'
            );
            ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Reg. No.</th>
                        <th scope="col">Company</th>
                        <th scope="col">Type</th>
                        <th scope="col">Auction</th>
                        <th scope="col">Created</th>
                        <th scope="col">Source</th>
                        <th scope="col" class="actions-col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['rows'] as $row): ?>
                        <?php
                        $company = (string) ($row['company_name_en'] ?: $row['company_name_th'] ?: 'Untitled company');
                        $auction = (string) ($row['auction_no'] ?? '');
                        $legacy = (string) ($row['source'] ?? 'form') === 'legacy';
                        $hasCompanyLogo = (string) ($row['logo_path'] ?? '') !== '';
                        $brandLogo = null;
                        if (!$hasCompanyLogo) {
                            foreach ((array) ($row['product_details'] ?? []) as $brandText) {
                                $brandLogo = BrandLogo::find((string) $brandText);
                                if ($brandLogo !== null) {
                                    break;
                                }
                            }
                        }
                        ?>
                        <tr>
                            <td data-label="Reg. No."><span class="mono"><?= e((string) $row['reg_no']) ?></span></td>
                            <td data-label="Company" class="cell-primary">
                                <div class="record-company">
                                    <span class="record-company__logo">
                                        <?php if ($hasCompanyLogo): ?>
                                            <img src="<?= e(url('customer-logo.php?id=' . (int) $row['id'])) ?>"
                                                 alt="<?= e($company) ?> logo">
                                        <?php elseif ($brandLogo !== null): ?>
                                            <img src="<?= e($brandLogo['url']) ?>"
                                                 alt="<?= e($brandLogo['name']) ?> logo" title="<?= e($brandLogo['name']) ?>">
                                        <?php else: ?>
                                            <span class="record-company__initial"><?= e(initials($company)) ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="record-company__text">
                                        <a class="table-title" href="<?= e(url('registration-view.php?id=' . (int) $row['id'])) ?>"><?= e($company) ?></a>
                                        <span class="table-sub"><?= e((string) ($row['type_label'] ?? '')) ?><?= $row['customer_no'] ? ' · Customer ' . e((string) $row['customer_no']) : '' ?></span>
                                    </span>
                                </div>
                            </td>
                            <td data-label="Type"><span class="badge badge--teal"><?= e((string) ($row['type_label'] ?? 'Customer')) ?></span></td>
                            <td data-label="Auction"><?= e($auction !== '' ? $auction : '—') ?></td>
                            <td data-label="Created"><?= e(fmt_date((string) $row['created_at'], 'd M Y')) ?><span class="table-sub"><?= e(fmt_time((string) $row['created_at'])) ?></span></td>
                            <td data-label="Source">
                                <span class="badge badge--<?= $legacy ? 'muted' : 'teal' ?>"><?= $legacy ? 'Imported' : 'Registered' ?></span>
                            </td>
                            <td data-label="Actions" class="actions-col">
                                <a class="icon-btn" href="<?= e(url('registration-view.php?id=' . (int) $row['id'])) ?>" title="View record">
                                    <?= icon('eye', 18) ?><span class="sr-only">View</span>
                                </a>
                                <a class="icon-btn" href="<?= e(url('register.php?id=' . (int) $row['id'])) ?>" title="Edit record">
                                    <?= icon('edit', 18) ?><span class="sr-only">Edit</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
        $page = $result['page'];
        $pages = $result['pages'];
        $total = $result['total'];
        $perPage = $result['per_page'];
        require VIEW_PATH . '/partials/pagination.php';
        ?>
    <?php endif; ?>
</div>
