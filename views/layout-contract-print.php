<?php

declare(strict_types=1);

/** @var string $content */
/** @var string $title */
/** @var array<string, mixed> $contract */
/** @var bool $showBackground */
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
        <a class="btn btn--ghost btn--sm" href="<?= e(url('contract-print.php?id=' . (int) $contract['id'])) ?>">Values only</a>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('contract-print.php?id=' . (int) $contract['id'] . '&bg=1')) ?>">With background</a>
        <button type="button" class="btn btn--primary btn--sm" onclick="window.print()"><?= icon('download', 16) ?><span>Print</span></button>
    </div>
</header>

<main class="contract-print-wrap">
    <?= $content ?>
</main>
</body>
</html>
