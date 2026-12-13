<?php

declare(strict_types=1);

/** @var DateTimeImmutable $monthStart */
/** @var array<string, array{date: DateTimeImmutable, events: list<array<string, mixed>>}> $days */
/** @var list<array<string, mixed>> $areas */
/** @var int $areaId */
/** @var int $totalEvents */

$headActions = '';

page_head(
    'Calendar',
    $monthStart->format('F Y') . ' · ' . $totalEvents . ($totalEvents === 1 ? ' booking' : ' bookings') . ' in view',
    $headActions
);

$monthQuery = static function (array $overrides = []) use ($areaId): string {
    $query = array_filter([
        'area_id' => $areaId > 0 ? (string) $areaId : '',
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

    <form class="calendar-filter" method="get" action="<?= e(url('calendar.php')) ?>">
        <input type="hidden" name="month" value="<?= e($monthStart->format('Y-m')) ?>">
        <label class="sr-only" for="cal-area">Filter by area</label>
        <select id="cal-area" name="area_id" data-auto-submit>
            <option value="0">All areas</option>
            <?php foreach ($areas as $area): ?>
                <option value="<?= (int) $area['id'] ?>"<?= selected($areaId, $area['id']) ?>><?= e($area['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn--sm btn--secondary">Apply</button></noscript>
    </form>
</div>

<div class="calendar-legend">
    <?php foreach ($areas as $area): ?>
        <?php if ((int) $area['is_active'] === 1): ?>
            <a class="legend-item" href="<?= e(url('calendar.php' . $monthQuery(['month' => $monthStart->format('Y-m'), 'area_id' => (int) $area['id']]))) ?>">
                <span class="area-dot"<?= area_color_style((string) $area['color']) ?>></span>
                <?= e($area['name']) ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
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
