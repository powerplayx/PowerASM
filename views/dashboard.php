<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array{today: int, pending: int, upcoming: int, week: int} $stats */
/** @var list<array<string, mixed>> $todayList */
/** @var list<array<string, mixed>> $pending */
/** @var list<array<string, mixed>> $upcoming */
/** @var list<array{date: string, count: int}> $weekSeries */
/** @var list<array<string, mixed>> $areas */
/** @var int $maxDay */
/** @var int $weekTotal */
/** @var int $confirmedToday */
/** @var int $activeAreaCount */

$showPending = can('reservations.approve');

$headActions = '';

page_head(
    $greeting . ', ' . $firstName,
    date('l, j F Y') . ' · ' . ($stats['today'] === 1 ? '1 reservation' : $stats['today'] . ' reservations') . ' today',
    $headActions
);
?>
<section class="stat-grid" aria-label="Key figures">
    <article class="stat-card stat-card--teal">
        <span class="stat-card__icon"><?= icon('calendar', 22) ?></span>
        <div class="stat-card__text">
            <span class="stat-card__value"><?= (int) $stats['today'] ?></span>
            <span class="stat-card__label">Today's reservations</span>
        </div>
        <span class="stat-card__foot"><?= (int) $confirmedToday ?> confirmed</span>
    </article>

    <article class="stat-card stat-card--amber">
        <span class="stat-card__icon"><?= icon('clock', 22) ?></span>
        <div class="stat-card__text">
            <span class="stat-card__value"><?= (int) $stats['pending'] ?></span>
            <span class="stat-card__label"><?= $showPending ? 'Awaiting approval' : 'Pending requests' ?></span>
        </div>
        <span class="stat-card__foot"><?= $showPending ? 'Needs your review' : 'In the queue' ?></span>
    </article>

    <article class="stat-card stat-card--indigo">
        <span class="stat-card__icon"><?= icon('ticket', 22) ?></span>
        <div class="stat-card__text">
            <span class="stat-card__value"><?= (int) $stats['upcoming'] ?></span>
            <span class="stat-card__label">Upcoming · 7 days</span>
        </div>
        <span class="stat-card__foot">Confirmed bookings</span>
    </article>

    <article class="stat-card stat-card--green">
        <span class="stat-card__icon"><?= icon('activity', 22) ?></span>
        <div class="stat-card__text">
            <span class="stat-card__value"><?= (int) $weekTotal ?></span>
            <span class="stat-card__label">Last 7 days</span>
        </div>
        <span class="stat-card__foot"><?= (int) $activeAreaCount ?> active areas</span>
    </article>
</section>

<div class="dash-grid">
    <section class="card">
        <header class="card__head">
            <div>
                <h2>Today's schedule</h2>
                <p>Every booking happening across your spaces today.</p>
            </div>
        </header>

        <div class="card__body">
            <?php if ($todayList === []): ?>
                <?php
                empty_state('Nothing scheduled today', 'There are no reservations for today yet.', 'calendar');
                ?>
            <?php else: ?>
                <ul class="schedule-list">
                    <?php foreach ($todayList as $row): ?>
                        <?php $status = status_meta((string) $row['status']); ?>
                        <li class="schedule-item">
                            <div class="schedule-item__time">
                                <strong><?= e(fmt_time($row['starts_at'])) ?></strong>
                                <span><?= e(fmt_time($row['ends_at'])) ?></span>
                            </div>
                            <span class="schedule-item__bar"<?= area_color_style((string) $row['area_color']) ?>></span>
                            <div class="schedule-item__body">
                                <a class="schedule-item__title" href="<?= e(url('reservation-view.php?id=' . (int) $row['id'])) ?>">
                                    <?= e($row['title']) ?>
                                </a>
                                <div class="schedule-item__meta">
                                    <span><?= e($row['area_name']) ?></span>
                                    <span class="meta-dot" aria-hidden="true">·</span>
                                    <span><?= (int) $row['attendees'] ?> attendees</span>
                                    <span class="meta-dot" aria-hidden="true">·</span>
                                    <span><?= e($row['requester_name']) ?></span>
                                </div>
                            </div>
                            <span class="badge badge--<?= e($status['tone']) ?>"><?= e($status['label']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($showPending): ?>
        <section class="card card--accent">
            <header class="card__head">
                <div>
                    <h2><?= icon('clock', 18) ?> Needs approval</h2>
                    <p>Requests waiting for a decision.</p>
                </div>
            </header>
            <div class="card__body">
                <?php if ($pending === []): ?>
                    <?php empty_state('All caught up', 'No reservation requests are waiting for approval.', 'check-circle'); ?>
                <?php else: ?>
                    <ul class="approval-list">
                        <?php foreach ($pending as $row): ?>
                            <li class="approval-item">
                                <div class="approval-item__top">
                                    <a href="<?= e(url('reservation-view.php?id=' . (int) $row['id'])) ?>"><?= e($row['title']) ?></a>
                                    <span class="badge badge--warning">Pending</span>
                                </div>
                                <p class="approval-item__meta">
                                    <?= e($row['area_name']) ?> · <?= e(fmt_date($row['starts_at'], 'd M')) ?>,
                                    <?= e(fmt_time($row['starts_at'])) ?>–<?= e(fmt_time($row['ends_at'])) ?>
                                </p>
                                <div class="approval-item__foot">
                                    <span class="person">
                                        <span class="avatar avatar--xs"><?= e(initials((string) $row['requester_name'])) ?></span>
                                        <?= e($row['requester_name']) ?>
                                    </span>
                                    <form method="post" action="<?= e(url('reservation-action.php')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn--xs btn--primary">Approve</button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="card">
            <header class="card__head">
                <div>
                    <h2>Areas at a glance</h2>
                    <p>Capacity and opening hours.</p>
                </div>
                <a class="link" href="<?= e(url('areas.php')) ?>">All areas <?= icon('arrow-right', 15) ?></a>
            </header>
            <div class="card__body">
                <ul class="mini-list">
                    <?php foreach ($areas as $area): ?>
                        <li class="mini-list__item">
                            <span class="area-dot"<?= area_color_style((string) $area['color']) ?>></span>
                            <div class="mini-list__text">
                                <strong><?= e($area['name']) ?></strong>
                                <span><?= (int) $area['capacity'] ?> seats · <?= e(fmt_time($area['opens_at'])) ?>–<?= e(fmt_time($area['closes_at'])) ?></span>
                            </div>
                            <span class="mini-list__meta"><?= (int) $area['upcoming_count'] ?> upcoming</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>
</div>

<div class="dash-grid dash-grid--even">
    <section class="card">
        <header class="card__head">
            <div>
                <h2>Booking activity</h2>
                <p>Reservations over the last 7 days.</p>
            </div>
            <span class="chip"><?= (int) $weekTotal ?> total</span>
        </header>
        <div class="card__body">
            <div class="chart" role="img" aria-label="Reservations per day over the last seven days">
                <?php foreach ($weekSeries as $day): ?>
                    <?php
                    $height = max(6, (int) round(((int) $day['count'] / $maxDay) * 100));
                    $isToday = $day['date'] === today();
                    ?>
                    <div class="chart__col<?= $isToday ? ' is-today' : '' ?>" title="<?= e(fmt_date($day['date'], 'D, d M')) ?>: <?= (int) $day['count'] ?>">
                        <span class="chart__value"><?= (int) $day['count'] ?></span>
                        <span class="chart__track">
                            <span class="chart__bar" style="height: <?= $height ?>%"></span>
                        </span>
                        <span class="chart__label"><?= e(date('D', strtotime($day['date']))) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="card">
        <header class="card__head">
            <div>
                <h2>Your upcoming</h2>
                <p>Bookings you created that are still ahead.</p>
            </div>
        </header>
        <div class="card__body">
            <?php if ($upcoming === []): ?>
                <?php
                empty_state('No upcoming bookings', 'Reservations you create will appear here.', 'ticket');
                ?>
            <?php else: ?>
                <ul class="upcoming-list">
                    <?php foreach ($upcoming as $row): ?>
                        <?php $status = status_meta((string) $row['status']); ?>
                        <li class="upcoming-item">
                            <span class="date-block">
                                <strong><?= e(date('d', strtotime((string) $row['starts_at']))) ?></strong>
                                <span><?= e(date('M', strtotime((string) $row['starts_at']))) ?></span>
                            </span>
                            <div class="upcoming-item__body">
                                <a href="<?= e(url('reservation-view.php?id=' . (int) $row['id'])) ?>"><?= e($row['title']) ?></a>
                                <span><?= e($row['area_name']) ?> · <?= e(fmt_time($row['starts_at'])) ?>–<?= e(fmt_time($row['ends_at'])) ?></span>
                            </div>
                            <span class="badge badge--<?= e($status['tone']) ?>"><?= e($status['label']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>
