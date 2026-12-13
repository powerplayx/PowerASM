<?php

declare(strict_types=1);

/** @var array<string, mixed> $contract */
/** @var array<string, string> $contractData */
/** @var array<string, array{x: float, y: float, w: float, align: string, size: float}> $contractLayout */
/** @var string $background */
/** @var bool $showBackground */

$data = $contractData;
$sheetLayout = $contractLayout;
$backgroundUrl = $background !== '' ? url('contract-background.php?id=' . (int) $contract['id']) : '';
$editable = false;
if (!$showBackground) {
    $background = '';
}
?>
<div class="contract-print-sheet">
    <?php require VIEW_PATH . '/contracts/_sheet.php'; ?>
</div>
