<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var list<array<string, mixed>> $types */
/** @var list<string> $errors */

$headActions = '<a class="btn btn--ghost" href="' . e(url('contracts.php')) . '">'
    . icon('file-text', 17) . '<span>Contracts</span></a>';
page_head('Area types', 'The price formula behind every contract: full, half and free parts plus the price per m².', $headActions);
?>
<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <div>
            <p><strong>Nothing was saved.</strong></p>
            <ul class="alert__list">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('area-types.php')) ?>">
    <?= csrf_field() ?>
    <div class="card card--table">
        <div class="table-wrap">
            <table class="data-table area-type-table">
                <thead>
                    <tr>
                        <th scope="col">Type</th>
                        <th scope="col">Description</th>
                        <th scope="col" class="is-numeric">Full %</th>
                        <th scope="col" class="is-numeric">Half %</th>
                        <th scope="col" class="is-numeric">Free %</th>
                        <th scope="col" class="is-numeric">฿ / m²</th>
                        <th scope="col" class="is-numeric">Order</th>
                        <th scope="col">Active</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($types as $type): ?>
                        <?php $id = (int) $type['id']; ?>
                        <tr>
                            <td data-label="Type"><strong><?= e((string) $type['code']) ?></strong></td>
                            <td data-label="Description">
                                <input type="text" maxlength="200" required
                                       name="types[<?= $id ?>][description]"
                                       value="<?= e((string) $type['description']) ?>"
                                       aria-label="Description for type <?= e((string) $type['code']) ?>">
                            </td>
                            <td data-label="Full %" class="is-numeric">
                                <input type="number" min="0" max="100" step="0.01" class="is-numeric"
                                       name="types[<?= $id ?>][full_percent]"
                                       value="<?= e(rtrim(rtrim(number_format((float) $type['full_percent'], 2, '.', ''), '0'), '.')) ?>">
                            </td>
                            <td data-label="Half %" class="is-numeric">
                                <input type="number" min="0" max="100" step="0.01" class="is-numeric"
                                       name="types[<?= $id ?>][half_percent]"
                                       value="<?= e(rtrim(rtrim(number_format((float) $type['half_percent'], 2, '.', ''), '0'), '.')) ?>">
                            </td>
                            <td data-label="Free %" class="is-numeric">
                                <input type="number" min="0" max="100" step="0.01" class="is-numeric"
                                       name="types[<?= $id ?>][free_percent]"
                                       value="<?= e(rtrim(rtrim(number_format((float) $type['free_percent'], 2, '.', ''), '0'), '.')) ?>">
                            </td>
                            <td data-label="฿ / m²" class="is-numeric">
                                <input type="number" min="0" step="0.01" class="is-numeric"
                                       name="types[<?= $id ?>][price_per_sqm]"
                                       value="<?= e(number_format((float) $type['price_per_sqm'], 2, '.', '')) ?>">
                            </td>
                            <td data-label="Order" class="is-numeric">
                                <input type="number" min="0" step="1" class="is-numeric"
                                       name="types[<?= $id ?>][sort_order]"
                                       value="<?= (int) $type['sort_order'] ?>">
                            </td>
                            <td data-label="Active">
                                <input type="checkbox" name="types[<?= $id ?>][is_active]" value="1"
                                       <?= (int) $type['is_active'] === 1 ? 'checked' : '' ?>
                                       aria-label="Type <?= e((string) $type['code']) ?> is active">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="form-actions">
        <p class="field__hint">Percentages must add up to 100. Changes apply to new contracts and to contracts recalculated in the editor; saved contracts keep their stored amounts.</p>
        <button type="submit" class="btn btn--primary"><?= icon('check', 17) ?><span>Save area types</span></button>
    </div>
</form>
