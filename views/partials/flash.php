<?php

declare(strict_types=1);

/** @var list<array{type: string, message: string}> $flashMessages */
$flashMessages = $flashMessages ?? \App\Flash::pull();

if ($flashMessages === []) {
    return;
}
?>
<div class="flash-stack" role="status" aria-live="polite">
    <?php foreach ($flashMessages as $flash): ?>
        <?php
        $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info';
        $flashIcon = match ($type) {
            'success' => 'check-circle',
            'error' => 'x-circle',
            'warning' => 'alert-triangle',
            default => 'info',
        };
        ?>
        <div class="flash flash--<?= e($type) ?>" data-flash>
            <span class="flash__icon"><?= icon($flashIcon, 20) ?></span>
            <p><?= e($flash['message']) ?></p>
            <button type="button" class="flash__close" data-flash-close aria-label="Dismiss">
                <?= icon('x', 16) ?>
            </button>
        </div>
    <?php endforeach; ?>
</div>
