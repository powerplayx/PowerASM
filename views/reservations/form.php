<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var bool $isEdit */
/** @var array<string, mixed>|null $reservation */
/** @var list<array<string, mixed>> $areas */
/** @var array<string, mixed> $form */
/** @var array<string, string> $errors */

$action = $isEdit
    ? url('reservation-edit.php?id=' . (int) $reservation['id'])
    : url('reservation-edit.php');

$selectedArea = null;
foreach ($areas as $area) {
    if ((int) $area['id'] === (int) $form['area_id']) {
        $selectedArea = $area;
        break;
    }
}
$selectedArea = $selectedArea ?? $areas[0];

$headActions = '<a class="btn btn--ghost" href="' . e($isEdit ? url('reservation-view.php?id=' . (int) $reservation['id']) : url('dashboard.php')) . '">'
    . icon('arrow-left', 17) . '<span>Cancel</span></a>';

page_head(
    $isEdit ? 'Edit reservation' : 'New reservation',
    $isEdit ? 'Update the booking details, then save.' : 'Pick an area, a time slot and a few details.',
    $headActions
);
?>
<?php if (isset($errors['form'])): ?>
    <div class="alert alert--error" role="alert">
        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
        <p><?= e($errors['form']) ?></p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" class="form-layout" novalidate>
    <?= csrf_field() ?>

    <div class="card">
        <header class="card__head">
            <div>
                <h2>Reservation details</h2>
                <p>What is this booking for?</p>
            </div>
        </header>
        <div class="card__body form-stack">
            <div class="field<?= isset($errors['title']) ? ' has-error' : '' ?>">
                <label for="title">Title <span class="req">*</span></label>
                <input id="title"
                       name="title"
                       type="text"
                       value="<?= e($form['title']) ?>"
                       maxlength="160"
                       placeholder="e.g. Quarterly planning meeting"
                       required
                       autofocus>
                <?php if (isset($errors['title'])): ?>
                    <p class="field__error"><?= e($errors['title']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field<?= isset($errors['area_id']) ? ' has-error' : '' ?>">
                <label for="area_id">Area <span class="req">*</span></label>
                <select id="area_id" name="area_id" required data-area-select>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= (int) $area['id'] ?>"
                                data-name="<?= e($area['name']) ?>"
                                data-capacity="<?= (int) $area['capacity'] ?>"
                                data-opens="<?= e(fmt_time($area['opens_at'])) ?>"
                                data-closes="<?= e(fmt_time($area['closes_at'])) ?>"
                                data-color="<?= e($area['color']) ?>"
                                <?= selected($form['area_id'], $area['id']) ?>>
                            <?= e($area['name']) ?> · <?= e($area['code']) ?><?= (string) $area['location'] !== '' ? ' · ' . e($area['location']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['area_id'])): ?>
                    <p class="field__error"><?= e($errors['area_id']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <div class="field<?= isset($errors['attendees']) ? ' has-error' : '' ?>">
                    <label for="attendees">Attendees <span class="req">*</span></label>
                    <input id="attendees"
                           name="attendees"
                           type="number"
                           min="1"
                           max="500"
                           step="1"
                           value="<?= (int) $form['attendees'] ?>"
                           required>
                    <?php if (isset($errors['attendees'])): ?>
                        <p class="field__error"><?= e($errors['attendees']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($errors['purpose']) ? ' has-error' : '' ?>">
                    <label for="purpose">Purpose <span class="optional">optional</span></label>
                    <input id="purpose"
                           name="purpose"
                           type="text"
                           value="<?= e($form['purpose']) ?>"
                           maxlength="255"
                           placeholder="e.g. Team meeting">
                    <?php if (isset($errors['purpose'])): ?>
                        <p class="field__error"><?= e($errors['purpose']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="field<?= isset($errors['notes']) ? ' has-error' : '' ?>">
                <label for="notes">Notes for the team <span class="optional">optional</span></label>
                <textarea id="notes" name="notes" rows="4" maxlength="2000"
                          placeholder="Equipment, layout or access requirements…"><?= e($form['notes']) ?></textarea>
                <?php if (isset($errors['notes'])): ?>
                    <p class="field__error"><?= e($errors['notes']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <aside class="form-side">
        <div class="card">
            <header class="card__head">
                <div>
                    <h2>Schedule</h2>
                    <p>Choose a date and a time slot.</p>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="field<?= isset($errors['date']) ? ' has-error' : '' ?>">
                    <label for="date">Date <span class="req">*</span></label>
                    <input id="date"
                           name="date"
                           type="date"
                           value="<?= e($form['date']) ?>"
                           min="<?= e(today()) ?>"
                           required>
                    <?php if (isset($errors['date'])): ?>
                        <p class="field__error"><?= e($errors['date']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="field<?= isset($errors['start_time']) ? ' has-error' : '' ?>">
                        <label for="start_time">Start <span class="req">*</span></label>
                        <input id="start_time" name="start_time" type="time" value="<?= e($form['start_time']) ?>" required>
                        <?php if (isset($errors['start_time'])): ?>
                            <p class="field__error"><?= e($errors['start_time']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="field<?= isset($errors['end_time']) ? ' has-error' : '' ?>">
                        <label for="end_time">End <span class="req">*</span></label>
                        <input id="end_time" name="end_time" type="time" value="<?= e($form['end_time']) ?>" required>
                        <?php if (isset($errors['end_time'])): ?>
                            <p class="field__error"><?= e($errors['end_time']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="area-hint" data-area-hint<?= area_color_style((string) $selectedArea['color']) ?>>
                    <span class="area-hint__dot"></span>
                    <p>
                        <strong><?= e($selectedArea['name']) ?></strong>
                        <span>Up to <?= (int) $selectedArea['capacity'] ?> people · <?= e(fmt_time($selectedArea['opens_at'])) ?>–<?= e(fmt_time($selectedArea['closes_at'])) ?></span>
                    </p>
                </div>
            </div>

            <div class="card__foot card__foot--stack">
                <?php if (can('reservations.approve')): ?>
                    <p class="form-note form-note--success">
                        <?= icon('check-circle', 16) ?>
                        <span>Your booking is confirmed immediately.</span>
                    </p>
                <?php else: ?>
                    <p class="form-note">
                        <?= icon('info', 16) ?>
                        <span>Your request will be sent to a manager for approval.</span>
                    </p>
                <?php endif; ?>

                <button type="submit" class="btn btn--primary btn--block btn--lg">
                    <?= icon('check', 18) ?>
                    <span><?= $isEdit ? 'Save changes' : (can('reservations.approve') ? 'Create reservation' : 'Submit for approval') ?></span>
                </button>
            </div>
        </div>

        <div class="card card--muted">
            <div class="card__body">
                <h3 class="mini-title">Booking rules</h3>
                <ul class="check-list">
                    <li>Minimum <?= (int) config('reservation.min_minutes') ?> minutes, maximum <?= (int) config('reservation.max_hours') ?> hours.</li>
                    <li>Bookings must fall inside the area's opening hours.</li>
                    <li>Overlapping bookings for the same area are blocked.</li>
                    <li>Attendees cannot exceed the area capacity.</li>
                </ul>
            </div>
        </div>
    </aside>
</form>
