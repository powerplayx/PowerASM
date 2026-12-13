<?php

declare(strict_types=1);

/** @var DateTimeImmutable $monthStart */
/** @var array<string, array{date: DateTimeImmutable, events: list<array<string, mixed>>}> $days */
/** @var list<array<string, mixed>> $areas */
/** @var array<int, array{id: int, name: string}> $owners */
/** @var int $ownerId */
/** @var int $totalEvents */
/** @var int $totalContracts */
/** @var bool $showContracts */

$headActions = '';

$summary = $monthStart->format('F Y') . ' · ' . $totalEvents . ($totalEvents === 1 ? ' booking' : ' bookings');
if ($showContracts) {
    $summary .= ' · ' . $totalContracts . ($totalContracts === 1 ? ' contract' : ' contracts');
}

page_head('Calendar', $summary . ' in view', $headActions);

$monthQuery = static function (array $overrides = []) use ($ownerId): string {
    $query = array_filter([
        'owner_id' => $ownerId > 0 ? (string) $ownerId : '',
    ], static fn (string $value): bool => $value !== '');

    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) {
            unset($query[$key]);
        } else {
            $query[$key] = (string) $value;
        }
    }

    return $query !== [] ? '?' . http_build_query($query) : '';
};
?>
<div class="calendar-toolbar">
    <div class="calendar-nav">
        <a class="icon-btn" href="<?= e(url('calendar.php' . $monthQuery(['month' => $prevMonth]))) ?>" aria-label="Previous month">
            <?= icon('chevron-left', 18) ?>
        </a>
        <h2 class="calendar-nav__label"><?= e($monthStart->format('F Y')) ?></h2>
        <a class="icon-btn" href="<?= e(url('calendar.php' . $monthQuery(['month' => $nextMonth]))) ?>" aria-label="Next month">
            <?= icon('chevron-right', 18) ?>
        </a>
        <a class="btn btn--sm btn--ghost" href="<?= e(url('calendar.php' . $monthQuery(['month' => date('Y-m')]))) ?>">Today</a>
    </div>

    <?php if ($showContracts): ?>
        <form class="calendar-filter" method="get" action="<?= e(url('calendar.php')) ?>">
            <input type="hidden" name="month" value="<?= e($monthStart->format('Y-m')) ?>">
            <label class="sr-only" for="cal-owner">Filter by contract owner</label>
            <select id="cal-owner" name="owner_id" data-auto-submit>
                <option value="0">All contract owners</option>
                <?php foreach ($owners as $owner): ?>
                    <option value="<?= (int) $owner['id'] ?>"<?= selected($ownerId, $owner['id']) ?>><?= e($owner['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn btn--sm btn--secondary">Apply</button></noscript>
        </form>
    <?php endif; ?>
</div>

<div class="calendar-legend">
    <?php foreach ($areas as $area): ?>
        <?php if ((int) $area['is_active'] === 1): ?>
            <span class="legend-item legend-item--static" title="Booking colour for this area">
                <span class="area-dot"<?= area_color_style((string) $area['color']) ?>></span>
                <?= e($area['name']) ?>
            </span>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($showContracts): ?>
        <span class="legend-item legend-item--static">
            <span class="area-dot"<?= area_color_style('#4338ca') ?>></span>
            Contracts
        </span>
    <?php endif; ?>
</div>

<div class="calendar-scroll">
    <div class="calendar-grid">
        <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday): ?>
            <div class="calendar-weekday"><?= e($weekday) ?></div>
        <?php endforeach; ?>

        <?php foreach ($days as $key => $day): ?>
            <?php
            $date = $day['date'];
            $isCurrentMonth = $date->format('Y-m') === $monthStart->format('Y-m');
            $isToday = $key === today();
            $eventCount = count($day['events']);
            ?>
            <div class="calendar-cell<?= $isCurrentMonth ? '' : ' is-outside' ?><?= $isToday ? ' is-today' : '' ?>">
                <div class="calendar-cell__head">
                    <span class="calendar-day"><?= e($date->format('j')) ?></span>
                    <?php if ($eventCount > 0): ?>
                        <span class="calendar-count"><?= $eventCount ?></span>
                    <?php endif; ?>
                </div>

                <div class="calendar-events">
                    <?php foreach (array_slice($day['contracts'], 0, 2) as $contract): ?>
                        <?php
                        $contractOwner = trim((string) ($contract['owner_label'] ?? ''));
                        if ($contractOwner === '') {
                            $contractOwner = trim((string) ($contract['customer_name'] ?? ''));
                        }
                        $contractSize = (float) ($contract['area_total'] ?? 0);
                        $contractStatus = (string) $contract['status'];
                        $contractMeta = \App\Models\Contract::STATUSES[$contractStatus] ?? ucfirst($contractStatus);
                        $contractTitle = 'Contract ' . (string) $contract['contract_no']
                            . ' · ' . fmt_date((string) $contract['contract_date'], 'd M Y')
                            . ' · ' . ($contractOwner !== '' ? $contractOwner : 'No owner')
                            . (trim((string) $contract['area_labels']) !== '' ? ' · ' . $contract['area_labels'] : '')
                            . ' · ' . number_format($contractSize, 1) . ' m²'
                            . ' · ' . $contractMeta;
                        ?>
                        <a class="cal-chip cal-chip--contract"
                           href="<?= e(url('contract.php?id=' . (int) $contract['id'])) ?>"
                           title="<?= e($contractTitle) ?>">
                            <span class="cal-chip__icon"><?= icon('file-text', 11) ?></span>
                            <span class="cal-chip__title"><?= e($contractOwner !== '' ? $contractOwner : 'Contract') ?> · <?= e(number_format($contractSize, 1)) ?> m²</span>
                        </a>
                    <?php endforeach; ?>
                    <?php if (count($day['contracts']) > 2): ?>
                        <span class="cal-more">+<?= count($day['contracts']) - 2 ?> contracts</span>
                    <?php endif; ?>

                    <?php foreach (array_slice($day['events'], 0, 4) as $event): ?>
                        <?php $status = status_meta((string) $event['status']); ?>
                        <a class="cal-chip cal-chip--<?= e($status['tone']) ?>"
                           href="<?= e(url('reservation-view.php?id=' . (int) $event['id'])) ?>"
                           title="<?= e(fmt_time($event['starts_at']) . '–' . fmt_time($event['ends_at']) . ' · ' . $event['title'] . ' · ' . $status['label']) ?>"
                           <?= area_color_style((string) $event['area_color']) ?>>
                            <span class="cal-chip__time"><?= e(fmt_time($event['starts_at'])) ?></span>
                            <span class="cal-chip__title"><?= e($event['title']) ?></span>
                        </a>
                    <?php endforeach; ?>

                    <?php if ($eventCount > 4): ?>
                        <span class="cal-more">+<?= $eventCount - 4 ?> more</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
