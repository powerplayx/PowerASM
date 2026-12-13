<?php

declare(strict_types=1);

use App\Models\Branding;

/** @var array<string, string> $errors */
/** @var string $login */
/** @var string $next */

$errors = $errors ?? [];
$branding = Branding::current();
?>
<div class="auth-card">
    <div class="auth-mobile-brand">
        <?php $brandSize = 'normal'; require VIEW_PATH . '/partials/brand.php'; ?>
    </div>

    <div class="auth-card__head">
        <p class="eyebrow">Welcome back</p>
        <h2>Sign in to your workspace</h2>
        <p class="auth-sub">Use the account your administrator created for you.</p>
    </div>

    <?php if (isset($errors['form'])): ?>
        <div class="alert alert--error" role="alert">
            <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
            <p><?= e($errors['form']) ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>" class="form" autocomplete="on" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <div class="field">
            <label for="login">Username or email</label>
            <div class="input-wrap">
                <span class="input-wrap__icon"><?= icon('user', 18) ?></span>
                <input id="login"
                       name="login"
                       type="text"
                       value="<?= e($login) ?>"
                       placeholder="e.g. admin"
                       autocomplete="username"
                       autocapitalize="none"
                       spellcheck="false"
                       required
                       autofocus>
            </div>
        </div>

        <div class="field">
            <div class="field__row">
                <label for="password">Password</label>
            </div>
            <div class="input-wrap">
                <span class="input-wrap__icon"><?= icon('lock', 18) ?></span>
                <input id="password"
                       name="password"
                       type="password"
                       placeholder="Your password"
                       autocomplete="current-password"
                       required>
                <button type="button" class="input-wrap__action" data-password-toggle="password" aria-label="Show password">
                    <?= icon('eye', 18) ?>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn--primary btn--block btn--lg">
            <span>Sign in</span>
            <?= icon('arrow-right', 18) ?>
        </button>
    </form>

    <?php if ((string) config('app.env') === 'development'): ?>
        <details class="demo-box">
            <summary>Seeded accounts for this installation</summary>
            <div class="demo-box__body">
                <p>Use these usernames with the passwords printed by the installer (see <code>README.md</code>):</p>
                <div class="demo-box__grid">
                    <span><strong>admin</strong> Administrator</span>
                    <span><strong>manager</strong> Manager</span>
                    <span><strong>register</strong> Register</span>
                    <span><strong>viewer</strong> Viewer</span>
                </div>
            </div>
        </details>
    <?php endif; ?>

    <p class="auth-help">
        <?= icon('info', 16) ?>
        <span>Trouble signing in? Contact your system administrator to reset your password.</span>
    </p>
</div>
