<?php

declare(strict_types=1);

use App\Models\Branding;

/** @var string $content */
/** @var string $title */

$branding = Branding::current();
$appName = Branding::displayName($branding);
$flashMessages = \App\Flash::pull();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
</head>
<body class="auth-body">
<main class="auth-shell">
    <section class="auth-panel" aria-hidden="true">
        <div class="auth-panel__glow auth-panel__glow--one"></div>
        <div class="auth-panel__glow auth-panel__glow--two"></div>

        <a class="auth-brand" href="<?= e(url('index.php')) ?>">
            <?php $brandSize = 'large'; require VIEW_PATH . '/partials/brand.php'; ?>
        </a>

        <div class="auth-panel__body">
            <p class="eyebrow">Smart space management</p>
            <h1>Every room, court and hall — booked with confidence.</h1>
            <p class="auth-panel__lead">
                One shared calendar for your team, with approvals that follow your
                organisation's roles and priorities.
            </p>

            <ul class="auth-features">
                <li>
                    <span class="auth-features__icon"><?= icon('calendar', 18) ?></span>
                    <div><strong>Live availability</strong><span>Double bookings are blocked the moment a slot is taken.</span></div>
                </li>
                <li>
                    <span class="auth-features__icon"><?= icon('shield-check', 18) ?></span>
                    <div><strong>Role-based approvals</strong><span>Administrator, Manager, Contract, Register and Viewer, in priority order.</span></div>
                </li>
                <li>
                    <span class="auth-features__icon"><?= icon('activity', 18) ?></span>
                    <div><strong>Full activity trail</strong><span>Every booking, approval and change is recorded.</span></div>
                </li>
            </ul>
        </div>

        <p class="auth-panel__foot">&copy; <?= date('Y') ?> <?= e($appName) ?></p>
    </section>

    <section class="auth-form-panel">
        <?php require VIEW_PATH . '/partials/flash.php'; ?>
        <?= $content ?>
    </section>
</main>
</body>
</html>
