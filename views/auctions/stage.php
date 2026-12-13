<?php

declare(strict_types=1);

/** @var array<string, mixed> $auction */
/** @var list<array<string, mixed>> $areas */
/** @var list<array<string, mixed>> $entries */
/** @var array<string, mixed> $user */

$isOpen = (string) $auction['status'] === 'open';
?>
<section class="stage-hero">
    <div>
        <p class="stage-eyebrow">Lucky draw · waiting list</p>
        <h1><?= e((string) $auction['name']) ?></h1>
        <p class="stage-code"><?= e((string) $auction['code']) ?> · <?= $isOpen ? 'Open' : 'Closed' ?></p>
    </div>
    <div class="stage-counter">
        <strong><?= count($entries) ?></strong>
        <span>on the list</span>
    </div>
</section>

<section class="stage-areas">
    <div class="stage-section-label">Ready areas <span><?= count($areas) ?></span></div>
    <?php if ($areas === []): ?>
        <p class="stage-empty">No areas selected yet.</p>
    <?php else: ?>
        <div class="stage-area-list">
            <?php foreach ($areas as $area): ?>
                <div class="stage-area">
                    <strong><?= e((string) $area['label']) ?></strong>
                    <span><?= $area['area_m2'] !== null ? e(number_format((float) $area['area_m2'], 1)) . ' m²' : 'Size not set' ?></span>
                    <?php if (trim((string) ($area['owner_name'] ?? '')) !== ''): ?>
                        <small><?= e((string) $area['owner_name']) ?></small>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="stage-entries">
    <div class="stage-section-label">Waiting for lucky draw <span><?= count($entries) ?></span></div>
    <?php if ($entries === []): ?>
        <div class="stage-empty stage-empty--large">
            <?= icon('users', 42) ?>
            <strong>Waiting for the first customer</strong>
            <span>Check in customers by Auction No. from the auction screen.</span>
        </div>
    <?php else: ?>
        <div class="stage-entry-grid">
            <?php foreach ($entries as $index => $entry): ?>
                <article class="stage-entry">
                    <span class="stage-entry__index"><?= $index + 1 ?></span>
                    <div>
                        <strong class="stage-entry__auction"><?= e((string) $entry['auction_no']) ?></strong>
                        <span class="stage-entry__company"><?= e((string) $entry['company_name']) ?></span>
                        <small><?= e((string) $entry['reg_no']) ?> · checked in <?= e(fmt_time((string) $entry['entered_at'])) ?></small>
                    </div>
                    <span class="stage-entry__status">Waiting</span>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
