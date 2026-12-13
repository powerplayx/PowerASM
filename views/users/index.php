<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed> $filters */
/** @var array{rows: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int} $result */
/** @var list<array<string, mixed>> $roles */
/** @var bool $hasFilters */

$canManage = can('users.manage');

$headActions = '';
if ($canManage) {
    $headActions = '<a class="btn btn--primary" href="' . e(url('user-edit.php')) . '">'
        . icon('plus', 18) . '<span>New user</span></a>';
}

page_head(
    'Users',
    $result['total'] . ($result['total'] === 1 ? ' account' : ' accounts') . ($hasFilters ? ' matching your filters' : ' with access to the workspace'),
    $headActions
);
?>
<form class="filter-bar" method="get" action="<?= e(url('users.php')) ?>">
    <div class="filter-bar__search">
        <span class="input-wrap__icon"><?= icon('search', 18) ?></span>
        <input type="search" name="q" value="<?= e($filters['q']) ?>"
               placeholder="Search name, username, email or department…" aria-label="Search users">
    </div>

    <label class="filter-bar__field">
        <span>Role</span>
        <select name="role_id">
            <option value="0">All roles</option>
            <?php foreach ($roles as $role): ?>
                <option value="<?= (int) $role['id'] ?>"<?= selected($filters['role_id'], $role['id']) ?>>
                    <?= e($role['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="filter-bar__field">
        <span>Status</span>
        <select name="status">
            <option value="">All</option>
            <option value="active"<?= selected($filters['status'], 'active') ?>>Active</option>
            <option value="inactive"<?= selected($filters['status'], 'inactive') ?>>Inactive</option>
        </select>
    </label>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn--secondary"><?= icon('filter', 16) ?><span>Apply</span></button>
        <?php if ($hasFilters): ?>
            <a class="btn btn--ghost" href="<?= e(url('users.php')) ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="card card--table">
    <?php if ($result['rows'] === []): ?>
        <div class="card__body">
            <?php
            $emptyAction = $canManage
                ? '<a class="btn btn--sm btn--primary" href="' . e(url('user-edit.php')) . '">'
                    . icon('plus', 16) . '<span>Create a user</span></a>'
                : '';
            empty_state(
                $hasFilters ? 'No users match' : 'No users yet',
                $hasFilters ? 'Try a different search term or role.' : 'Create the first account to get started.',
                'users',
                $emptyAction
            );
            ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">User</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Role</th>
                        <th scope="col">Department</th>
                        <th scope="col">Status</th>
                        <th scope="col">Last sign-in</th>
                        <th scope="col" class="actions-col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['rows'] as $row): ?>
                        <?php
                        $role = role_meta((string) $row['role_slug']);
                        $isActive = (int) $row['is_active'] === 1;
                        $isSelf = (int) $row['id'] === (int) $user['id'];
                        ?>
                        <tr class="<?= $isActive ? '' : 'is-muted' ?>">
                            <td data-label="User" class="cell-primary">
                                <span class="person person--stacked">
                                    <span class="avatar avatar--sm"><?= e(initials((string) $row['full_name'])) ?></span>
                                    <span class="person__text">
                                        <strong><?= e($row['full_name']) ?><?= $isSelf ? ' <span class="badge badge--muted">You</span>' : '' ?></strong>
                                        <small>@<?= e($row['username']) ?></small>
                                    </span>
                                </span>
                            </td>
                            <td data-label="Contact">
                                <span class="table-title table-title--sm"><?= e($row['email']) ?></span>
                                <span class="table-sub"><?= e((string) ($row['phone'] ?? '')) !== '' ? e($row['phone']) : 'No phone' ?></span>
                            </td>
                            <td data-label="Role"><span class="badge badge--<?= e($role['tone']) ?>"><?= e($row['role_name']) ?></span></td>
                            <td data-label="Department"><?= e((string) ($row['department'] ?? '')) !== '' ? e($row['department']) : '—' ?></td>
                            <td data-label="Status">
                                <span class="badge badge--<?= $isActive ? 'success' : 'muted' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span>
                            </td>
                            <td data-label="Last sign-in">
                                <?php if ($row['last_login_at'] !== null): ?>
                                    <span class="table-title table-title--sm"><?= e(fmt_datetime($row['last_login_at'])) ?></span>
                                    <span class="table-sub"><?= e(fmt_relative($row['last_login_at'])) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">Never</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Actions" class="actions-col">
                                <?php if ($canManage): ?>
                                    <div class="row-actions">
                                        <a class="icon-btn" href="<?= e(url('user-edit.php?id=' . (int) $row['id'])) ?>" title="Edit user">
                                            <?= icon('edit', 18) ?><span class="sr-only">Edit</span>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php require VIEW_PATH . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
