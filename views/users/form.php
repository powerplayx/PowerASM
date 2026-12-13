<?php

declare(strict_types=1);

/** @var bool $isEdit */
/** @var bool $isSelf */
/** @var array<string, mixed>|null $target */
/** @var list<array<string, mixed>> $roles */
/** @var array<string, mixed> $form */
/** @var array<string, string> $errors */
/** @var int $minLength */

$action = $isEdit
    ? url('user-edit.php?id=' . (int) $target['id'])
    : url('user-edit.php');

$headActions = '<a class="btn btn--ghost" href="' . e(url('users.php')) . '">'
    . icon('arrow-left', 17) . '<span>Cancel</span></a>';

page_head(
    $isEdit ? 'Edit user' : 'New user',
    $isEdit ? 'Update the account, role and password.' : 'Create an account and choose what it can do.',
    $headActions
);
?>
<?php if ($isSelf): ?>
    <div class="alert alert--info">
        <span class="alert__icon"><?= icon('info', 20) ?></span>
        <p>You are editing your own account. Your role and active status cannot be changed here.</p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" class="form-layout" novalidate>
    <?= csrf_field() ?>

    <div class="form-main">
        <div class="card">
            <header class="card__head">
                <div>
                    <h2>Account details</h2>
                    <p>Who this person is and how they sign in.</p>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="field<?= isset($errors['full_name']) ? ' has-error' : '' ?>">
                    <label for="full_name">Full name <span class="req">*</span></label>
                    <input id="full_name" name="full_name" type="text" value="<?= e($form['full_name']) ?>"
                           maxlength="120" placeholder="e.g. Somchai Jaidee" required autofocus>
                    <?php if (isset($errors['full_name'])): ?><p class="field__error"><?= e($errors['full_name']) ?></p><?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="field<?= isset($errors['username']) ? ' has-error' : '' ?>">
                        <label for="username">Username <span class="req">*</span></label>
                        <input id="username" name="username" type="text" value="<?= e($form['username']) ?>"
                               maxlength="48" placeholder="e.g. somchai" autocomplete="off" required>
                        <?php if (isset($errors['username'])): ?><p class="field__error"><?= e($errors['username']) ?></p><?php endif; ?>
                    </div>

                    <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                        <label for="email">Email <span class="req">*</span></label>
                        <input id="email" name="email" type="email" value="<?= e($form['email']) ?>"
                               maxlength="190" placeholder="name@example.com" autocomplete="off" required>
                        <?php if (isset($errors['email'])): ?><p class="field__error"><?= e($errors['email']) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="field<?= isset($errors['phone']) ? ' has-error' : '' ?>">
                        <label for="phone">Phone <span class="optional">optional</span></label>
                        <input id="phone" name="phone" type="tel" value="<?= e($form['phone']) ?>"
                               maxlength="32" placeholder="+66 …">
                        <?php if (isset($errors['phone'])): ?><p class="field__error"><?= e($errors['phone']) ?></p><?php endif; ?>
                    </div>

                    <div class="field<?= isset($errors['department']) ? ' has-error' : '' ?>">
                        <label for="department">Department <span class="optional">optional</span></label>
                        <input id="department" name="department" type="text" value="<?= e($form['department']) ?>"
                               maxlength="120" placeholder="e.g. Operations">
                        <?php if (isset($errors['department'])): ?><p class="field__error"><?= e($errors['department']) ?></p><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <header class="card__head">
                <div>
                    <h2><?= $isEdit ? 'Reset password' : 'Initial password' ?></h2>
                    <p><?= $isEdit ? 'Leave both fields blank to keep the current password.' : 'At least ' . (int) $minLength . ' characters.' ?></p>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="form-row">
                    <div class="field<?= isset($errors['password']) ? ' has-error' : '' ?>">
                        <label for="password">
                            <?= $isEdit ? 'New password' : 'Password' ?>
                            <?php if (!$isEdit): ?><span class="req">*</span><?php else: ?><span class="optional">optional</span><?php endif; ?>
                        </label>
                        <input id="password" name="password" type="password"
                               minlength="<?= (int) $minLength ?>" maxlength="200"
                               autocomplete="new-password"
                               <?= $isEdit ? '' : 'required' ?>>
                        <?php if (isset($errors['password'])): ?><p class="field__error"><?= e($errors['password']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password"
                               minlength="<?= (int) $minLength ?>" maxlength="200" autocomplete="new-password"
                               <?= $isEdit ? '' : 'required' ?>>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <aside class="form-side">
        <div class="card">
            <header class="card__head">
                <div>
                    <h2>Role &amp; access</h2>
                    <p>Roles are ordered by priority.</p>
                </div>
            </header>
            <div class="card__body form-stack">
                <div class="field<?= isset($errors['role_id']) ? ' has-error' : '' ?>">
                    <label for="role_id">Role</label>
                    <?php if ($isSelf): ?>
                        <input type="text" value="<?= e((string) $target['role_name']) ?>" disabled>
                    <?php else: ?>
                        <select id="role_id" name="role_id" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= (int) $role['id'] ?>"<?= selected($form['role_id'], $role['id']) ?>>
                                    <?= e($role['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <?php if (isset($errors['role_id'])): ?><p class="field__error"><?= e($errors['role_id']) ?></p><?php endif; ?>
                </div>

                <div class="role-hints">
                    <?php foreach ($roles as $role): ?>
                        <?php $meta = role_meta((string) $role['slug']); ?>
                        <div class="role-hint">
                            <span class="badge badge--<?= e($meta['tone']) ?>"><?= e($role['name']) ?></span>
                            <span><?= e((string) $role['description']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <label class="switch<?= $isSelf ? ' is-disabled' : '' ?>">
                    <input type="checkbox" name="is_active" value="1"
                        <?= checked($form['is_active']) ?><?= $isSelf ? ' disabled' : '' ?>>
                    <span class="switch__track" aria-hidden="true"></span>
                    <span class="switch__text">
                        <strong>Account is active</strong>
                        <small><?= $isSelf ? 'You cannot deactivate your own account.' : 'Inactive users cannot sign in.' ?></small>
                    </span>
                </label>
            </div>

            <div class="card__foot">
                <button type="submit" class="btn btn--primary btn--block btn--lg">
                    <?= icon('check', 18) ?>
                    <span><?= $isEdit ? 'Save changes' : 'Create user' ?></span>
                </button>
            </div>
        </div>
    </aside>
</form>
