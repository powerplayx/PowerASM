<?php

declare(strict_types=1);

/** @var array<string, mixed> $auction */
/** @var list<array<string, mixed>> $areas */
/** @var array<string, mixed>|null $winner */
/** @var list<array<string, mixed>> $waiting */
/** @var array<string, mixed> $user */

$isOpen = (string) $auction['status'] === 'open';
$waitingCount = count($waiting);
?>
<section class="stage-hero">
    <div>
        <p class="stage-eyebrow"><?= $winner !== null ? 'Winner announced' : 'Lucky draw · waiting list' ?></p>
        <h1><?= e(\App\Models\Auction::label($auction)) ?></h1>
        <p class="stage-code"><?= e((string) $auction['code']) ?> · <?= $isOpen ? 'Open' : 'Closed' ?></p>
    </div>
    <div class="stage-counter">
        <strong><?= $waitingCount ?></strong>
        <span>waiting</span>
    </div>
</section>

<?php if ($winner !== null): ?>
    <section class="stage-winner" aria-live="polite">
        <p class="stage-winner__eyebrow"><?= icon('ticket', 15) ?> Winner</p>
        <strong class="stage-winner__company"><?= e((string) $winner['company_name']) ?></strong>
        <p class="stage-winner__meta">
            Auction No. <?= e((string) $winner['auction_no']) ?>
            <span>·</span> <?= e((string) $winner['reg_no']) ?>
            <?php if (($winner['drawn_at'] ?? null) !== null): ?>
                <span>·</span> drawn <?= e(fmt_time((string) $winner['drawn_at'])) ?>
            <?php endif; ?>
        </p>
    </section>
<?php endif; ?>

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
    <div class="stage-section-label">Waiting for lucky draw <span><?= $waitingCount ?></span></div>
    <?php if ($waiting === []): ?>
        <div class="stage-empty stage-empty--large">
            <?= icon($winner !== null ? 'check-circle' : 'users', 42) ?>
            <strong><?= $winner !== null ? 'The draw is complete' : 'Waiting for the first customer' ?></strong>
            <span>
                <?= $winner !== null
                    ? 'The winner has been announced above.'
                    : 'Check in customers by Auction No. from the auction screen.' ?>
            </span>
        </div>
    <?php else: ?>
        <div class="stage-entry-grid">
            <?php foreach ($waiting as $index => $entry): ?>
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
