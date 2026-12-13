<?php

declare(strict_types=1);

/** @var array<string, mixed> $reservation */
/** @var list<array{icon: string, tone: string, title: string, time: ?string, text: string}> $timeline */

$status = status_meta((string) $reservation['status']);
$minutes = reservation_minutes($reservation);

$headActions = '<a class="btn btn--ghost" href="' . e(url('dashboard.php')) . '">'
    . icon('arrow-left', 17) . '<span>Dashboard</span></a>';
if ($canEdit) {
    $headActions .= '<a class="btn btn--primary" href="' . e(url('reservation-edit.php?id=' . (int) $reservation['id'])) . '">'
        . icon('edit', 17) . '<span>Edit</span></a>';
}

page_head(
    (string) $reservation['title'],
    $reservation['code'] . ' · ' . $reservation['area_name'],
    $headActions
);
?>
<?php if ((string) $reservation['status'] === 'rejected'): ?>
    <div class="alert alert--error">
        <span class="alert__icon"><?= icon('x-circle', 20) ?></span>
        <p>
            <strong>This request was rejected.</strong>
            <?= e((string) ($reservation['decision_note'] ?? 'No reason was recorded.')) ?>
        </p>
    </div>
<?php elseif ((string) $reservation['status'] === 'cancelled'): ?>
    <div class="alert alert--warning">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <p>
            <strong>This reservation was cancelled.</strong>
            <?= e((string) ($reservation['cancel_note'] ?? 'No reason was recorded.')) ?>
        </p>
    </div>
<?php endif; ?>

<div class="detail-grid">
    <section class="card">
        <header class="card__head">
            <div>
                <h2>Booking details</h2>
                <p>Everything recorded for this reservation.</p>
            </div>
            <span class="badge badge--<?= e($status['tone']) ?>"><?= e($status['label']) ?></span>
        </header>
        <div class="card__body">
            <div class="meta-grid">
                <div class="meta-block">
                    <span class="meta-block__label"><?= icon('map-pin', 15) ?> Area</span>
                    <span class="area-ref"<?= area_color_style((string) $reservation['area_color']) ?>>
                        <span class="area-dot"></span><?= e($reservation['area_name']) ?>
                    </span>
                    <?php if ((string) ($reservation['area_location'] ?? '') !== ''): ?>
                        <small><?= e($reservation['area_location']) ?></small>
                    <?php endif; ?>
                </div>
                <div class="meta-block">
                    <span class="meta-block__label"><?= icon('calendar', 15) ?> Date</span>
                    <strong><?= e(fmt_date($reservation['starts_at'], 'D, d M Y')) ?></strong>
                </div>
                <div class="meta-block">
                    <span class="meta-block__label"><?= icon('clock', 15) ?> Time</span>
                    <strong><?= e(fmt_time($reservation['starts_at'])) ?>–<?= e(fmt_time($reservation['ends_at'])) ?></strong>
                    <small><?= e(fmt_duration($minutes)) ?></small>
                </div>
                <div class="meta-block">
                    <span class="meta-block__label"><?= icon('users', 15) ?> Attendees</span>
                    <strong><?= (int) $reservation['attendees'] ?> people</strong>
                </div>
                <div class="meta-block">
                    <span class="meta-block__label"><?= icon('user', 15) ?> Requested by</span>
                    <span class="person">
                        <span class="avatar avatar--xs"><?= e(initials((string) $reservation['requester_name'])) ?></span>
                        <strong><?= e($reservation['requester_name']) ?></strong>
                    </span>
                    <small><?= e($reservation['requester_email']) ?></small>
                    <?php if ((string) ($reservation['requester_department'] ?? '') !== ''): ?>
                        <small><?= e($reservation['requester_department']) ?></small>
                    <?php endif; ?>
                </div>
                <div class="meta-block">
                    <span class="meta-block__label"><?= icon('ticket', 15) ?> Reference</span>
                    <strong class="mono"><?= e($reservation['code']) ?></strong>
                    <small>Created <?= e(fmt_datetime($reservation['created_at'])) ?></small>
                </div>
            </div>

            <div class="detail-sections">
                <div class="detail-section">
                    <h3>Purpose</h3>
                    <p><?= $reservation['purpose'] !== null && $reservation['purpose'] !== '' ? e($reservation['purpose']) : '—' ?></p>
                </div>
                <div class="detail-section">
                    <h3>Notes</h3>
                    <p><?= $reservation['notes'] !== null && $reservation['notes'] !== '' ? nl2br(e($reservation['notes'])) : '—' ?></p>
                </div>
            </div>
        </div>
    </section>

    <aside class="detail-side">
        <section class="card">
            <header class="card__head">
                <div>
                    <h2>Status &amp; timeline</h2>
                    <p>How this booking progressed.</p>
                </div>
            </header>
            <div class="card__body">
                <div class="status-banner status-banner--<?= e($status['tone']) ?>">
                    <span class="status-banner__icon"><?= icon((string) $reservation['status'] === 'pending' ? 'clock' : 'check-circle', 22) ?></span>
                    <div>
                        <strong><?= e($status['label']) ?></strong>
                        <span>
                            <?php if ((string) $reservation['status'] === 'pending'): ?>
                                Waiting for a manager decision
                            <?php elseif ((string) $reservation['status'] === 'approved'): ?>
                                Confirmed for <?= e(fmt_date($reservation['starts_at'], 'd M Y')) ?>
                            <?php elseif ((string) $reservation['status'] === 'checked_in'): ?>
                                Guest is currently on site
                            <?php elseif ((string) $reservation['status'] === 'completed'): ?>
                                Finished on <?= e(fmt_date($reservation['completed_at'], 'd M Y')) ?>
                            <?php elseif ((string) $reservation['status'] === 'rejected'): ?>
                                Request declined
                            <?php else: ?>
                                Booking cancelled
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <ol class="timeline">
                    <?php foreach ($timeline as $event): ?>
                        <li class="timeline__item timeline__item--<?= e($event['tone']) ?>">
                            <span class="timeline__dot"><?= icon($event['icon'], 14) ?></span>
                            <div class="timeline__body">
                                <div class="timeline__head">
                                    <strong><?= e($event['title']) ?></strong>
                                    <?php if ($event['time'] !== null): ?>
                                        <span><?= e(fmt_datetime($event['time'], 'd M, H:i')) ?></span>
                                    <?php endif; ?>
                                </div>
                                <p><?= e($event['text']) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>

        <?php if ($canCheckIn || $canComplete || $canCancel || $canDelete): ?>
            <section class="card">
                <header class="card__head">
                    <div>
                        <h2>Actions</h2>
                        <p>Available for your role.</p>
                    </div>
                </header>
                <div class="card__body action-stack">
                    <?php if ($canCheckIn): ?>
                        <p class="form-note">
                            <?= icon('info', 16) ?>
                            <span>Check-in opens <?= (int) config('reservation.checkin_early_minutes') ?> minutes before the start time.</span>
                        </p>
                        <form method="post" action="<?= e(url('reservation-action.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                            <input type="hidden" name="action" value="checkin">
                            <button type="submit" class="btn btn--primary btn--block">
                                <?= icon('user', 17) ?><span>Check in guest</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($canComplete): ?>
                        <form method="post" action="<?= e(url('reservation-action.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                            <input type="hidden" name="action" value="complete">
                            <button type="submit" class="btn btn--primary btn--block">
                                <?= icon('check', 17) ?><span>Mark as completed</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($canCancel): ?>
                        <details class="action-details">
                            <summary class="btn btn--secondary btn--block"><?= icon('x-circle', 17) ?><span>Cancel reservation</span></summary>
                            <form method="post" action="<?= e(url('reservation-action.php')) ?>" class="action-details__form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                                <input type="hidden" name="action" value="cancel">
                                <label class="field">
                                    <span>Reason <span class="optional">optional</span></span>
                                    <textarea name="note" rows="2" maxlength="255" placeholder="Why is this booking cancelled?"></textarea>
                                </label>
                                <button type="submit" class="btn btn--danger btn--block">Confirm cancellation</button>
                            </form>
                        </details>
                    <?php endif; ?>

                    <?php if ($canDelete): ?>
                        <form method="post" action="<?= e(url('reservation-action.php')) ?>"
                              data-confirm="Delete this reservation permanently? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn--ghost btn--block btn--danger-text">
                                <?= icon('trash', 17) ?><span>Delete permanently</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </aside>
</div>

<?php if ($canDecide): ?>
    <section class="card decision-card">
        <header class="card__head">
            <div>
                <h2>Review this request</h2>
                <p>Approve to confirm the booking, or reject it with a reason.</p>
            </div>
            <span class="badge badge--warning">Pending approval</span>
        </header>
        <div class="card__body decision-grid">
            <form method="post" action="<?= e(url('reservation-action.php')) ?>" class="decision-form decision-form--approve">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                <input type="hidden" name="action" value="approve">
                <label class="field">
                    <span>Approval note <span class="optional">optional</span></span>
                    <textarea name="note" rows="3" maxlength="255" placeholder="Anything the requester should know…"></textarea>
                </label>
                <button type="submit" class="btn btn--primary btn--block">
                    <?= icon('check', 17) ?><span>Approve reservation</span>
                </button>
            </form>

            <form method="post" action="<?= e(url('reservation-action.php')) ?>" class="decision-form decision-form--reject">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <label class="field">
                    <span>Reason for rejection <span class="req">*</span></span>
                    <textarea name="note" rows="3" maxlength="255" minlength="3" required
                              placeholder="Explain why this request cannot be approved…"></textarea>
                </label>
                <button type="submit" class="btn btn--danger btn--block">
                    <?= icon('x', 17) ?><span>Reject request</span>
                </button>
            </form>
        </div>
    </section>
<?php endif; ?>
