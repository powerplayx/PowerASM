<?php

declare(strict_types=1);

/** @var string $content */
/** @var string $title */
/** @var array<string, mixed> $user */

use App\Models\Branding;

$branding = Branding::current();
$appName = Branding::displayName($branding);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Auction stage') ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
</head>
<body class="stage-body">
<header class="stage-topbar">
    <div class="stage-brand">
        <?php $brandSize = 'normal'; require VIEW_PATH . '/partials/brand.php'; ?>
    </div>
    <div class="stage-topbar__actions">
        <span class="stage-live-dot" aria-hidden="true"></span>
        <span>Live · refresh 15s</span>
        <button type="button" class="btn btn--ghost btn--sm" data-fullscreen-toggle>
            <?= icon('maximize', 16) ?><span>Fullscreen</span>
        </button>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('auction.php?id=' . (int) ($auction['id'] ?? 0))) ?>">
            <?= icon('arrow-left', 16) ?><span>Back</span>
        </a>
    </div>
</header>

<main class="stage-main">
    <?= $content ?>
</main>

<script>
window.setTimeout(function () { window.location.reload(); }, 15000);
</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
