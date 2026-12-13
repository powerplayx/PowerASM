<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, string> $profileForm */
/** @var array<string, string> $profileErrors */
/** @var array<string, string> $passwordErrors */
/** @var int $minLength */

$role = role_meta((string) $user['role_slug']);

page_head(
    'My profile',
    'Manage your personal details and sign-in password.'
);
?>
<div class="detail-grid">
    <div class="form-main">
        <div class="card">
            <header class="card__head">
                <div>
                    <h2>Personal details</h2>
                    <p>This information appears next to your reservations.</p>
                </div>
            </header>
            <form method="post" action="<?= e(url('profile.php')) ?>" class="card__body form-stack" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">

                <div class="field<?= isset($profileErrors['full_name']) ? ' has-error' : '' ?>">
                    <label for="full_name">Full name <span class="req">*</span></label>
                    <input id="full_name" name="full_name" type="text" value="<?= e($profileForm['full_name']) ?>"
                           maxlength="120" required>
                    <?php if (isset($profileErrors['full_name'])): ?><p class="field__error"><?= e($profileErrors['full_name']) ?></p><?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="field<?= isset($profileErrors['email']) ? ' has-error' : '' ?>">
                        <label for="email">Email <span class="req">*</span></label>
                        <input id="email" name="email" type="email" value="<?= e($profileForm['email']) ?>"
                               maxlength="190" required>
                        <?php if (isset($profileErrors['email'])): ?><p class="field__error"><?= e($profileErrors['email']) ?></p><?php endif; ?>
                    </div>

                    <div class="field<?= isset($profileErrors['phone']) ? ' has-error' : '' ?>">
                        <label for="phone">Phone <span class="optional">optional</span></label>
                        <input id="phone" name="phone" type="tel" value="<?= e($profileForm['phone']) ?>" maxlength="32">
                        <?php if (isset($profileErrors['phone'])): ?><p class="field__error"><?= e($profileErrors['phone']) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="field<?= isset($profileErrors['department']) ? ' has-error' : '' ?>">
                    <label for="department">Department <span class="optional">optional</span></label>
                    <input id="department" name="department" type="text" value="<?= e($profileForm['department']) ?>" maxlength="120">
                    <?php if (isset($profileErrors['department'])): ?><p class="field__error"><?= e($profileErrors['department']) ?></p><?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary"><?= icon('check', 17) ?><span>Save details</span></button>
                </div>
            </form>
        </div>

        <div class="card">
            <header class="card__head">
                <div>
                    <h2>Change password</h2>
                    <p>Use at least <?= (int) $minLength ?> characters. You will stay signed in.</p>
                </div>
            </header>
            <form method="post" action="<?= e(url('profile.php')) ?>" class="card__body form-stack" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">

                <div class="field<?= isset($passwordErrors['current_password']) ? ' has-error' : '' ?>">
                    <label for="current_password">Current password <span class="req">*</span></label>
                    <input id="current_password" name="current_password" type="password"
                           autocomplete="current-password" required>
                    <?php if (isset($passwordErrors['current_password'])): ?>
                        <p class="field__error"><?= e($passwordErrors['current_password']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="field<?= isset($passwordErrors['password']) ? ' has-error' : '' ?>">
                        <label for="new_password">New password <span class="req">*</span></label>
                        <input id="new_password" name="password" type="password"
                               minlength="<?= (int) $minLength ?>" maxlength="200"
                               autocomplete="new-password" required>
                        <?php if (isset($passwordErrors['password'])): ?>
                            <p class="field__error"><?= e($passwordErrors['password']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirm new password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password"
                               minlength="<?= (int) $minLength ?>" maxlength="200"
                               autocomplete="new-password" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary"><?= icon('key', 17) ?><span>Update password</span></button>
                </div>
            </form>
        </div>
    </div>

    <aside class="detail-side">
        <section class="card">
            <div class="card__body profile-summary">
                <span class="avatar avatar--xl"><?= e(initials((string) $user['full_name'])) ?></span>
                <h2><?= e($user['full_name']) ?></h2>
                <span class="badge badge--<?= e($role['tone']) ?>"><?= e($user['role_name']) ?></span>
                <p class="profile-summary__username">@<?= e($user['username']) ?></p>

                <dl class="summary-list">
                    <div>
                        <dt>Email</dt>
                        <dd><?= e($user['email']) ?></dd>
                    </div>
                    <div>
                        <dt>Department</dt>
                        <dd><?= e((string) ($user['department'] ?? '—')) ?></dd>
                    </div>
                    <div>
                        <dt>Member since</dt>
                        <dd><?= e(fmt_date($user['created_at'])) ?></dd>
                    </div>
                    <div>
                        <dt>Last sign-in</dt>
                        <dd><?= e(fmt_datetime($user['last_login_at'])) ?></dd>
                    </div>
                    <div>
                        <dt>Last IP</dt>
                        <dd class="mono"><?= e((string) ($user['last_login_ip'] ?? '—')) ?></dd>
                    </div>
                </dl>

                <p class="profile-summary__note">
                    <?= icon('shield-check', 16) ?>
                    <span>Your role is assigned by an administrator and cannot be changed here.</span>
                </p>
            </div>
        </section>
    </aside>
</div>
