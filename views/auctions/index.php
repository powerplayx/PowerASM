<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var list<array<string, mixed>> $auctions */

$headActions = '<a class="btn btn--primary" href="' . e(url('auction-new.php')) . '">'
    . icon('plus', 18) . '<span>Create auction</span></a>';

$openCount = 0;
foreach ($auctions as $round) {
    if ((string) $round['status'] === 'open') {
        $openCount++;
    }
}

page_head(
    'Auctions',
    count($auctions) . ' lucky-draw ' . (count($auctions) === 1 ? 'round' : 'rounds')
        . ($openCount > 0 ? ' · ' . $openCount . ' open' : ''),
    $headActions
);
?>
<?php if ($auctions === []): ?>
    <div class="card">
        <div class="card__body">
            <?php
            empty_state(
                'No auction rounds yet',
                'Create a round, select the areas ready for the draw, then check customers in by Auction No.',
                'ticket',
                '<a class="btn btn--sm btn--primary" href="' . e(url('auction-new.php')) . '">'
                    . icon('plus', 16) . '<span>Create auction</span></a>'
            );
            ?>
        </div>
    </div>
<?php else: ?>
    <div class="auction-grid">
        <?php foreach ($auctions as $round): ?>
            <?php
            $isOpen = (string) $round['status'] === 'open';
            $href = url('auction.php?id=' . (int) $round['id']);
            ?>
            <article class="card auction-card">
                <div class="card__body">
                    <div class="auction-card__top">
                        <span class="badge badge--<?= $isOpen ? 'teal' : 'muted' ?>">
                            <?= $isOpen ? 'Open' : 'Closed' ?>
                        </span>
                        <span class="mono auction-card__code"><?= e((string) $round['code']) ?></span>
                    </div>

                    <h2 class="auction-card__title">
                        <a href="<?= e($href) ?>"><?= e(\App\Models\Auction::label($round)) ?></a>
                    </h2>

                    <div class="auction-card__stats">
                        <span><?= icon('map-pin', 15) ?><strong><?= (int) $round['area_count'] ?></strong> ready areas</span>
                        <span><?= icon('users', 15) ?><strong><?= (int) $round['entry_count'] ?></strong> on list</span>
                    </div>

                    <p class="auction-card__meta">
                        Created <?= e(fmt_date((string) $round['created_at'], 'd M Y')) ?>
                        at <?= e(fmt_time((string) $round['created_at'])) ?>
                        · <?= e((string) $round['created_by_name']) ?>
                    </p>

                    <div class="auction-card__actions">
                        <a class="btn btn--secondary btn--sm" href="<?= e($href) ?>">
                            <?= icon('eye', 16) ?><span>Open auction</span>
                        </a>
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('auction-stage.php?id=' . (int) $round['id'])) ?>" target="_blank" rel="noopener">
                            <?= icon('maximize', 16) ?><span>Stage</span>
                        </a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
