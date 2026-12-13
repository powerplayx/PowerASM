<?php

declare(strict_types=1);

/** @var array{name: string, tagline: string, logo_path: ?string, show_name: bool} $branding */
/** @var string $brandSize */

$brandSize = $brandSize ?? 'normal';
$logoPath = (string) ($branding['logo_path'] ?? '');
$hasLogo = $logoPath !== '';
$showText = !$hasLogo || !empty($branding['show_name']);
$markClass = 'brand-mark';

if ($brandSize === 'large') {
    $markClass .= ' brand-mark--lg';
}
if ($hasLogo) {
    $markClass .= !empty($branding['show_name']) ? ' brand-mark--compact' : ' brand-mark--wide';
}

$logoUrl = $hasLogo
    ? url('branding-logo.php?v=' . rawurlencode(substr(md5($logoPath), 0, 8)))
    : '';
?>
<span class="<?= e($markClass) ?>">
    <?php if ($hasLogo): ?>
        <img class="brand-logo" src="<?= e($logoUrl) ?>" alt="<?= e((string) $branding['name']) ?>">
    <?php else: ?>
        <?= icon('calendar', $brandSize === 'large' ? 24 : 20) ?>
    <?php endif; ?>
</span>
<?php if ($showText): ?>
    <span class="brand-text">
        <strong><?= e((string) $branding['name']) ?></strong>
        <?php if (trim((string) $branding['tagline']) !== ''): ?>
            <small><?= e((string) $branding['tagline']) ?></small>
        <?php endif; ?>
    </span>
<?php endif; ?>
