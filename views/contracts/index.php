<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var list<array<string, mixed>> $contracts */

$headActions = '<a class="btn btn--primary" href="' . e(url('contract-new.php')) . '">'
    . icon('plus', 18) . '<span>Create contract</span></a>';
page_head('Contracts', count($contracts) . ' exhibition-space ' . (count($contracts) === 1 ? 'contract' : 'contracts'), $headActions);
?>
<?php if ($contracts === []): ?>
    <div class="card"><div class="card__body">
        <?php
        empty_state(
            'No contracts yet',
            'Create a contract for an area that already has an owner. The contract customer can differ from the owner company.',
            'edit',
            '<a class="btn btn--sm btn--primary" href="' . e(url('contract-new.php')) . '">'
                . icon('plus', 16) . '<span>Create contract</span></a>'
        );
        ?>
    </div></div>
<?php else: ?>
    <div class="card card--table">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Contract</th>
                        <th scope="col">Contract customer</th>
                        <th scope="col">Area / owner</th>
                        <th scope="col" class="is-numeric">Total</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="actions-col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contracts as $contract): ?>
                        <tr>
                            <td data-label="Contract">
                                <a class="table-title" href="<?= e(url('contract.php?id=' . (int) $contract['id'])) ?>"><?= e((string) $contract['contract_no']) ?></a>
                                <span class="table-sub"><?= e(fmt_date((string) $contract['contract_date'], 'd M Y')) ?><?= trim((string) ($contract['form_code'] ?? '')) !== '' ? ' · Form ' . e((string) $contract['form_code']) : '' ?></span>
                            </td>
                            <td data-label="Contract customer"><?= e((string) ($contract['customer_name'] ?? '—')) ?></td>
                            <td data-label="Area / owner">
                                <strong><?= e((string) ($contract['area_label'] ?? '—')) ?></strong>
                                <span class="table-sub">Owner: <?= e((string) ($contract['owner_name'] ?? '—')) ?></span>
                            </td>
                            <td data-label="Total" class="is-numeric"><?= $contract['total_amount'] !== null ? '฿' . e(number_format((float) $contract['total_amount'], 2, '.', ',')) : '—' ?></td>
                            <?php
                            $contractStatus = (string) $contract['status'];
                            $statusTone = $contractStatus === 'cancelled' ? 'danger' : ($contractStatus === 'final' ? 'teal' : 'muted');
                            ?>
                            <td data-label="Status"><span class="badge badge--<?= $statusTone ?>"><?= e(\App\Models\Contract::STATUSES[$contractStatus] ?? ucfirst($contractStatus)) ?></span></td>
                            <td data-label="Actions" class="actions-col">
                                <a class="icon-btn" href="<?= e(url('contract.php?id=' . (int) $contract['id'])) ?>" title="Edit contract"><?= icon('edit', 17) ?></a>
                                <a class="icon-btn" href="<?= e(url('contract-print.php?id=' . (int) $contract['id'])) ?>" target="_blank" rel="noopener" title="Print contract"><?= icon('download', 17) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
