<?php

declare(strict_types=1);

/** @var string $content */
/** @var string $title */
/** @var array<string, mixed> $contract */
/** @var bool $isCancelled */
/** @var bool $viewMode */
/** @var bool $canManage */

$viewMode = $viewMode ?? false;
$canManage = $canManage ?? false;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'A4 preview') ?> · <?= e((string) $contract['contract_no']) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="contract-preview-body">
<header class="contract-preview-toolbar">
    <div class="contract-preview-toolbar__left">
        <a class="btn btn--ghost btn--sm" href="<?= e(url('contract.php?id=' . (int) $contract['id'])) ?>">
            <?= icon('arrow-left', 16) ?><span>Back to contract</span>
        </a>
        <strong><?= e((string) $contract['contract_no']) ?></strong>
        <span class="badge badge--<?= (string) $contract['status'] === 'cancelled' ? 'danger' : ((string) $contract['status'] === 'final' ? 'teal' : 'muted') ?>">
            <?= e(\App\Models\Contract::STATUSES[(string) $contract['status']] ?? ucfirst((string) $contract['status'])) ?>
        </span>
    </div>
    <div class="contract-preview-toolbar__center">
        <div class="contract-zoom-controls">
            <button type="button" class="icon-btn" data-preview-zoom="-1" aria-label="Zoom out"><?= icon('zoom-out', 17) ?></button>
            <span class="contract-zoom-value" id="contract-zoom-value">100%</span>
            <button type="button" class="icon-btn" data-preview-zoom="1" aria-label="Zoom in"><?= icon('zoom-in', 17) ?></button>
            <button type="button" class="btn btn--ghost btn--xs" data-preview-zoom="reset">Reset</button>
        </div>
        <?php if ($canManage && !$isCancelled): ?>
            <button type="button" class="btn btn--ghost btn--sm" data-move-all aria-pressed="false"
                    title="Drag the sheet to move every field together; arrow keys nudge all fields">
                <?= icon('move', 16) ?><span>Move all</span>
            </button>
        <?php endif; ?>
    </div>
    <div class="contract-preview-toolbar__right">
        <?php if ($viewMode): ?>
            <span class="contract-preview-toolbar__hint">On-screen preview on the scanned form</span>
            <?php if (!$isCancelled && $canManage): ?>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('contract-preview.php?id=' . (int) $contract['id'])) ?>">
                    <?= icon('move', 16) ?><span>Edit &amp; align</span>
                </a>
            <?php endif; ?>
        <?php else: ?>
            <?php if (!$isCancelled && $canManage): ?>
                <button type="submit" form="contract-layout-form" class="btn btn--primary btn--sm"
                        title="Save these positions for every user and every contract">
                    <?= icon('check', 16) ?><span>Save global positions</span>
                </button>
            <?php elseif (!$canManage): ?>
                <span class="contract-preview-toolbar__hint">Only an administrator can change the global positions.</span>
            <?php endif; ?>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('contract-preview.php?id=' . (int) $contract['id'] . '&view=1')) ?>">
                <?= icon('eye', 16) ?><span>Preview</span>
            </a>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('contract-print.php?id=' . (int) $contract['id'])) ?>" target="_blank" rel="noopener">Values only</a>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('contract-print.php?id=' . (int) $contract['id'] . '&bg=1')) ?>" target="_blank" rel="noopener">With background</a>
        <?php endif; ?>
    </div>
</header>

<main class="contract-preview-workspace" id="contract-preview-workspace">
    <?= $content ?>
</main>

<script src="<?= e(asset('js/contract-preview.js')) ?>" defer></script>
</body>
</html>
