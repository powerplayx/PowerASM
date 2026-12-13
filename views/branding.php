<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array{name: string, tagline: string, logo_path: ?string, show_name: bool} $branding */
/** @var array<string, string> $errors */

use App\Models\Branding;

$hasError = static fn (string $key): bool => isset($errors[$key]);
$error = static fn (string $key): string => (string) ($errors[$key] ?? '');
$logoPath = (string) ($branding['logo_path'] ?? '');
$logoUrl = $logoPath !== ''
    ? url('branding-logo.php?v=' . rawurlencode(substr(md5($logoPath), 0, 8)))
    : '';
$showName = !empty($branding['show_name']);
$logoOnly = $logoUrl !== '' && !$showName;

page_head(
    'Branding',
    'Set the workspace name and upload your company logo for the sidebar and sign-in page.',
    ''
);
?>
<?php if (isset($errors['form'])): ?>
    <div class="alert alert--error" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <p><?= e($errors['form']) ?></p>
    </div>
<?php elseif ($errors !== []): ?>
    <div class="alert alert--error" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <p>Please correct the highlighted fields before saving.</p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('branding.php')) ?>" class="form-layout" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="form-main">
        <section class="card">
            <header class="card__head">
                <div>
                    <h2>Workspace identity</h2>
                    <p>This name and logo replace the default Area Smart branding.</p>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="field<?= $hasError('name') ? ' has-error' : '' ?>">
                    <label for="brand-name">Workspace name <span class="req">*</span></label>
                    <input id="brand-name" name="name" type="text" maxlength="80" required
                           value="<?= e((string) $branding['name']) ?>" placeholder="e.g. Area Smart">
                    <?php if ($hasError('name')): ?><p class="field__error"><?= e($error('name')) ?></p><?php endif; ?>
                </div>

                <div class="field<?= $hasError('tagline') ? ' has-error' : '' ?>">
                    <label for="brand-tagline">Tagline <span class="optional">optional</span></label>
                    <input id="brand-tagline" name="tagline" type="text" maxlength="80"
                           value="<?= e((string) $branding['tagline']) ?>" placeholder="e.g. Reservation">
                    <?php if ($hasError('tagline')): ?><p class="field__error"><?= e($error('tagline')) ?></p><?php endif; ?>
                </div>

                <div class="field<?= $hasError('logo') ? ' has-error' : '' ?>">
                    <label for="brand-logo">Company logo <span class="optional">JPG, PNG or WebP, max 2 MB</span></label>
                    <input id="brand-logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
                    <p class="field__hint">A wide or square logo works best. A transparent PNG is recommended.</p>
                    <?php if ($hasError('logo')): ?><p class="field__error"><?= e($error('logo')) ?></p><?php endif; ?>
                </div>

                <label class="check-inline">
                    <input type="checkbox" name="show_name" value="1" <?= $showName ? 'checked' : '' ?>>
                    <span>Show the workspace name and tagline next to the logo</span>
                </label>

                <?php if ($logoUrl !== ''): ?>
                    <label class="check-inline">
                        <input type="checkbox" name="remove_logo" value="1">
                        <span>Remove the current logo</span>
                    </label>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <aside class="form-side">
        <section class="card branding-preview-card">
            <header class="card__head">
                <div>
                    <h2>Preview</h2>
                    <p>How the brand appears in the sidebar.</p>
                </div>
            </header>
            <div class="card__body">
                <div class="branding-preview">
                    <div class="branding-preview__brand">
                        <span class="brand-mark<?= $logoUrl !== '' ? ($logoOnly ? ' brand-mark--wide' : ' brand-mark--compact') : '' ?>">
                            <?php if ($logoUrl !== ''): ?>
                                <img class="brand-logo" src="<?= e($logoUrl) ?>" alt="">
                            <?php else: ?>
                                <?= icon('calendar', 20) ?>
                            <?php endif; ?>
                        </span>
                        <?php if (!$logoOnly): ?>
                            <span class="brand-text">
                                <strong><?= e((string) $branding['name']) ?></strong>
                                <?php if (trim((string) $branding['tagline']) !== ''): ?>
                                    <small><?= e((string) $branding['tagline']) ?></small>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn--primary btn--block">
                    <?= icon('check', 17) ?><span>Save branding</span>
                </button>
                <p class="field__hint">Changes apply immediately to the sidebar, sign-in page and error screens.</p>
            </div>
        </section>
    </aside>
</form>
