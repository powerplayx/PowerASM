<?php

declare(strict_types=1);

/** @var array<string, string> $data */
/** @var array<string, array{x: float, y: float, w: float, align: string, size: float}> $sheetLayout */
/** @var string $background */
/** @var string $backgroundUrl */
/** @var bool $editable */
/** @var int $contractId */

$editable = $editable ?? false;
$background = $background ?? '';
?>
<div class="contract-sheet<?= $editable ? ' contract-sheet--edit' : '' ?>" data-contract-sheet>
    <?php if ($background !== ''): ?>
        <img class="contract-sheet__bg" src="<?= e($backgroundUrl) ?>" alt="">
    <?php endif; ?>

    <?php foreach ($sheetLayout as $key => $position): ?>
        <?php
        $value = \App\Models\Contract::displayValue((string) $key, (string) ($data[$key] ?? ''));
        $label = \App\Models\Contract::FIELDS[$key]['label'] ?? $key;
        $style = 'left:' . number_format((float) $position['x'], 3, '.', '') . '%;'
            . 'top:' . number_format((float) $position['y'], 3, '.', '') . '%;'
            . 'width:' . number_format((float) $position['w'], 3, '.', '') . '%;'
            . 'text-align:' . e($position['align']) . ';'
            . '--field-size:' . number_format((float) $position['size'], 2, '.', '') . ';';
        ?>
        <div class="contract-field<?= $editable ? ' contract-field--editable' : '' ?><?= trim($value) === '' ? ' is-empty' : '' ?>"
             data-field-key="<?= e($key) ?>"
             data-label="<?= e($label) ?>"
             <?= $editable ? 'tabindex="0"' : '' ?>
             style="<?= $style ?>"><?= e($value) ?></div>
    <?php endforeach; ?>
</div>
