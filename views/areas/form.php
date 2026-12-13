<?php

declare(strict_types=1);

/** @var bool $isEdit */
/** @var array<string, mixed>|null $area */
/** @var array<string, mixed> $form */
/** @var array<string, string> $errors */

$action = $isEdit
    ? url('area-edit.php?id=' . (int) $area['id'])
    : url('area-edit.php');

$headActions = '<a class="btn btn--ghost" href="' . e(url('areas.php')) . '">'
    . icon('arrow-left', 17) . '<span>Cancel</span></a>';

page_head(
    $isEdit ? 'Edit area' : 'New area',
    $isEdit ? 'Update the space details and availability.' : 'Describe the space, its capacity and when it can be booked.',
    $headActions
);
?>
<form method="post" action="<?= e($action) ?>" class="form-layout" novalidate>
    <?= csrf_field() ?>

    <div class="card">
        <header class="card__head">
            <div>
                <h2>Space details</h2>
                <p>How the area appears to people making bookings.</p>
            </div>
        </header>
        <div class="card__body form-stack">
            <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
                <label for="name">Name <span class="req">*</span></label>
                <input id="name" name="name" type="text" value="<?= e($form['name']) ?>" maxlength="120"
                       placeholder="e.g. Main Hall" required autofocus>
                <?php if (isset($errors['name'])): ?><p class="field__error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>

            <div class="form-row">
                <div class="field<?= isset($errors['code']) ? ' has-error' : '' ?>">
                    <label for="code">Code <span class="req">*</span></label>
                    <input id="code" name="code" type="text" value="<?= e($form['code']) ?>" maxlength="24"
                           placeholder="e.g. MAIN" required
                           style="text-transform: uppercase">
                    <p class="field__hint">Short reference used on the calendar and in codes.</p>
                    <?php if (isset($errors['code'])): ?><p class="field__error"><?= e($errors['code']) ?></p><?php endif; ?>
                </div>

                <div class="field<?= isset($errors['location']) ? ' has-error' : '' ?>">
                    <label for="location">Location <span class="optional">optional</span></label>
                    <input id="location" name="location" type="text" value="<?= e($form['location']) ?>" maxlength="190"
                           placeholder="e.g. Building A · Ground floor">
                    <?php if (isset($errors['location'])): ?><p class="field__error"><?= e($errors['location']) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="field<?= isset($errors['description']) ? ' has-error' : '' ?>">
                <label for="description">Description <span class="optional">optional</span></label>
                <textarea id="description" name="description" rows="3" maxlength="500"
                          placeholder="Equipment, layout and any house rules…"><?= e($form['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?><p class="field__error"><?= e($errors['description']) ?></p><?php endif; ?>
            </div>
        </div>
    </div>

    <aside class="form-side">
        <div class="card">
            <header class="card__head">
                <div>
                    <h2>Availability</h2>
                    <p>Capacity and bookable hours.</p>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="field<?= isset($errors['capacity']) ? ' has-error' : '' ?>">
                    <label for="capacity">Capacity <span class="req">*</span></label>
                    <input id="capacity" name="capacity" type="number" min="1" max="5000" step="1"
                           value="<?= (int) $form['capacity'] ?>" required>
                    <?php if (isset($errors['capacity'])): ?><p class="field__error"><?= e($errors['capacity']) ?></p><?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="field<?= isset($errors['opens_at']) ? ' has-error' : '' ?>">
                        <label for="opens_at">Opens <span class="req">*</span></label>
                        <input id="opens_at" name="opens_at" type="time" value="<?= e($form['opens_at']) ?>" required>
                        <?php if (isset($errors['opens_at'])): ?><p class="field__error"><?= e($errors['opens_at']) ?></p><?php endif; ?>
                    </div>
                    <div class="field<?= isset($errors['closes_at']) ? ' has-error' : '' ?>">
                        <label for="closes_at">Closes <span class="req">*</span></label>
                        <input id="closes_at" name="closes_at" type="time" value="<?= e($form['closes_at']) ?>" required>
                        <?php if (isset($errors['closes_at'])): ?><p class="field__error"><?= e($errors['closes_at']) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="field<?= isset($errors['color']) ? ' has-error' : '' ?>">
                    <label for="color">Calendar colour</label>
                    <div class="color-field">
                        <input id="color" name="color" type="color" value="<?= e($form['color']) ?>">
                        <span class="mono"><?= e($form['color']) ?></span>
                    </div>
                    <?php if (isset($errors['color'])): ?><p class="field__error"><?= e($errors['color']) ?></p><?php endif; ?>
                </div>

                <label class="switch">
                    <input type="checkbox" name="is_active" value="1"<?= checked($form['is_active']) ?>>
                    <span class="switch__track" aria-hidden="true"></span>
                    <span class="switch__text">
                        <strong>Area is active</strong>
                        <small>Inactive areas cannot be booked.</small>
                    </span>
                </label>
            </div>

            <div class="card__foot">
                <button type="submit" class="btn btn--primary btn--block btn--lg">
                    <?= icon('check', 18) ?>
                    <span><?= $isEdit ? 'Save changes' : 'Create area' ?></span>
                </button>
            </div>
        </div>
    </aside>
</form>
