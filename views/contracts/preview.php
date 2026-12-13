<?php

declare(strict_types=1);

/** @var array<string, mixed> $contract */
/** @var array<string, string> $contractData */
/** @var array<string, array{x: float, y: float, w: float, align: string, size: float}> $contractLayout */
/** @var string $background */
/** @var bool $isCancelled */
/** @var bool $viewMode */
/** @var bool $canManage */

$data = $contractData;
$sheetLayout = $contractLayout;
$editable = !$isCancelled && !$viewMode && $canManage;
$backgroundUrl = $background !== '' ? url('contract-background.php?id=' . (int) $contract['id']) : '';
$initialZoom = 1.0;
?>
<form method="post" action="<?= e(url('contract-preview.php?id=' . (int) $contract['id'])) ?>" id="contract-layout-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_layout">
    <input type="hidden" name="layout_json" id="contract-layout-json" value="<?= e(json_encode($contractLayout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
</form>

<?php if ($isCancelled): ?>
    <div class="contract-preview-notice">This contract is cancelled and read-only.</div>
<?php endif; ?>

<div class="contract-zoom-stage" id="contract-zoom-stage" style="--zoom: <?= e((string) $initialZoom) ?>">
    <div class="contract-preview-sheet">
        <?php require VIEW_PATH . '/contracts/_sheet.php'; ?>
    </div>
</div>
