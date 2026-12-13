<?php

declare(strict_types=1);

use App\Models\Branding;

/** @var int $code */
/** @var string $errorTitle */
/** @var string $errorMessage */
$errorIcon = $errorIcon ?? 'alert-triangle';
$branding = Branding::current();
$appName = Branding::displayName($branding);
$showDetail = $showDetail ?? false;
$errorDetail = $errorDetail ?? '';
$signedIn = isset($_SESSION['user_id']);
$homeHref = $signedIn ? url('dashboard.php') : url('login.php');
$homeLabel = $signedIn ? 'Back to dashboard' : 'Go to sign in';

$referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
$backHref = '';
if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '')) {
    $backHref = $referer;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($errorTitle) ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="error-body">
    <main class="error-card">
        <a class="error-brand" href="<?= e(url('index.php')) ?>">
            <?php $brandSize = 'normal'; require VIEW_PATH . '/partials/brand.php'; ?>
        </a>

        <span class="error-code"><?= (int) $code ?></span>
        <span class="error-icon"><?= icon($errorIcon, 30) ?></span>
        <h1><?= e($errorTitle) ?></h1>
        <p><?= e($errorMessage) ?></p>

        <?php if ($showDetail && $errorDetail !== ''): ?>
            <pre class="error-detail"><?= e($errorDetail) ?></pre>
        <?php endif; ?>

        <div class="error-actions">
            <a class="btn btn--primary" href="<?= e($homeHref) ?>"><?= e($homeLabel) ?></a>
            <?php if ($backHref !== ''): ?>
                <a class="btn btn--ghost" href="<?= e($backHref) ?>">Go back</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
