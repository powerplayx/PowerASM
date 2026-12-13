<?php

declare(strict_types=1);

/** @var string $content */
/** @var string $title */
/** @var array<string, mixed> $contract */
/** @var bool $showBackground */
/** @var float $offsetX */
/** @var float $offsetY */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Print contract') ?> · <?= e((string) $contract['contract_no']) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="contract-print-body">
<header class="print-toolbar">
    <div class="print-toolbar__left">
        <a class="btn btn--ghost btn--sm" href="<?= e(url('contract.php?id=' . (int) $contract['id'])) ?>">
            <?= icon('arrow-left', 16) ?><span>Back to editor</span>
        </a>
        <strong><?= e((string) $contract['contract_no']) ?></strong>
        <span class="print-toolbar__hint"><?= $showBackground ? 'Background preview' : 'Values-only preview for pre-printed forms' ?></span>
    </div>
    <div class="print-toolbar__actions">
        <form method="post" class="print-offset-form"
              action="<?= e(url('contract-print.php?id=' . (int) $contract['id'] . ($showBackground ? '&bg=1' : ''))) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_offset">
            <span class="print-offset-form__hint" title="Negative X moves the printout left, positive Y moves it down">Print offset (mm)</span>
            <label>X <input name="offset_x_mm" type="number" step="0.5" min="-50" max="50"
                             value="<?= e(number_format($offsetX, 2, '.', '')) ?>" aria-label="X offset in millimetres"></label>
            <label>Y <input name="offset_y_mm" type="number" step="0.5" min="-50" max="50"
                             value="<?= e(number_format($offsetY, 2, '.', '')) ?>" aria-label="Y offset in millimetres"></label>
            <button type="submit" class="btn btn--ghost btn--sm">Apply</button>
        </form>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('contract-print.php?id=' . (int) $contract['id'])) ?>">Values only</a>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('contract-print.php?id=' . (int) $contract['id'] . '&bg=1')) ?>">With background</a>
        <a class="btn btn--primary btn--sm"
           href="<?= e(url('contract-pdf.php?id=' . (int) $contract['id'] . '&bg=' . ($showBackground ? '1' : '0'))) ?>"
           target="_blank" rel="noopener">
            <?= icon('download', 16) ?><span>Print PDF</span>
        </a>
    </div>
</header>

<main class="contract-print-wrap">
    <?= $content ?>
</main>
</body>
</html>
