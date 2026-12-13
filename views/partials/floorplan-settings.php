<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $plan */

?>
<details class="map-settings" <?= $plan === null ? 'open' : '' ?>>
    <summary>
        <?= icon('settings', 16) ?>
        <span>Map settings</span>
        <small><?= $plan === null ? 'Upload a draft map' : (int) $plan['image_width'] . ' × ' . (int) $plan['image_height'] . ' px' ?></small>
    </summary>

    <div class="map-settings__body">
        <form method="post" action="<?= e(url('floorplan.php')) ?>" enctype="multipart/form-data" class="form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_map">

            <div class="field">
                <label for="map-name">Map name</label>
                <input id="map-name" name="name" type="text" maxlength="120"
                       value="<?= e($plan['name'] ?? 'Floor plan') ?>" placeholder="e.g. Motor Expo 2016 — Hall 1">
            </div>

            <div class="field">
                <label for="map-file"><?= $plan === null ? 'Map image' : 'Replace image' ?> <span class="optional"><?= $plan === null ? '' : 'optional' ?></span></label>
                <input id="map-file" name="map" type="file" accept="image/jpeg,image/png,image/webp" <?= $plan === null ? 'required' : '' ?>>
                <p class="field__hint">
                    JPG, PNG or WebP · max 10 MB.
                    <?= $plan !== null ? 'Replacing the image clears the current calibration; you will be asked to calibrate the new image.' : 'You will be asked to calibrate the image after uploading.' ?>
                </p>
            </div>

            <?php if ($plan !== null): ?>
                <label class="check-inline">
                    <input type="checkbox" name="rescale_shapes" value="1" checked>
                    <span>Rescale existing areas to the new image</span>
                </label>
                <p class="field__hint">
                    Uncheck to keep the areas in place after replacing the image. Calibrate the
                    new image first, then use <strong>Align all</strong> to move them together.
                </p>
            <?php endif; ?>

            <button type="submit" class="btn btn--primary btn--block">
                <?= icon('check', 17) ?>
                <span><?= $plan === null ? 'Upload draft map' : 'Save map settings' ?></span>
            </button>
        </form>

        <?php if ($plan !== null): ?>
            <dl class="map-facts">
                <div>
                    <dt>Image</dt>
                    <dd><?= (int) $plan['image_width'] ?> × <?= (int) $plan['image_height'] ?> px</dd>
                </div>
                <div>
                    <dt>Uploaded</dt>
                    <dd><?= e(fmt_date($plan['created_at'])) ?><?= $plan['created_by_name'] !== null ? ' by ' . e($plan['created_by_name']) : '' ?></dd>
                </div>
            </dl>

            <form method="post" action="<?= e(url('floorplan.php')) ?>"
                  data-confirm="Remove the floor plan and all areas drawn on it? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_map">
                <button type="submit" class="btn btn--ghost btn--danger-text btn--block btn--sm">
                    <?= icon('trash', 16) ?><span>Remove map</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</details>
