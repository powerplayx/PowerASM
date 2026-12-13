<?php

declare(strict_types=1);

/** @var array<string, mixed> $filters */
/** @var list<array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var int $perPage */
/** @var bool $hasFilters */

$toneFor = static function (string $action): string {
    return match (explode('.', $action)[0]) {
        'auth' => 'info',
        'reservation' => 'teal',
        'area' => 'warning',
        'user' => 'danger',
        default => 'muted',
    };
};

page_head(
    'Activity log',
    $total . ($total === 1 ? ' recorded event' : ' recorded events') . ($hasFilters ? ' matching your filters' : '')
);
?>
<form class="filter-bar" method="get" action="<?= e(url('activity.php')) ?>">
    <div class="filter-bar__search">
        <span class="input-wrap__icon"><?= icon('search', 18) ?></span>
        <input type="search" name="q" value="<?= e($filters['q']) ?>"
               placeholder="Search description, action or user…" aria-label="Search activity">
    </div>

    <label class="filter-bar__field">
        <span>Category</span>
        <select name="category">
            <option value="">Everything</option>
            <option value="auth"<?= selected($filters['category'], 'auth') ?>>Sign in / out</option>
            <option value="reservation"<?= selected($filters['category'], 'reservation') ?>>Reservations</option>
            <option value="area"<?= selected($filters['category'], 'area') ?>>Areas</option>
            <option value="user"<?= selected($filters['category'], 'user') ?>>Users</option>
            <option value="floorplan"<?= selected($filters['category'], 'floorplan') ?>>Floor plan</option>
        </select>
    </label>

    <label class="filter-bar__field">
        <span>From</span>
        <input type="date" name="from" value="<?= e($filters['from']) ?>">
    </label>

    <label class="filter-bar__field">
        <span>To</span>
        <input type="date" name="to" value="<?= e($filters['to']) ?>">
    </label>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn--secondary"><?= icon('filter', 16) ?><span>Apply</span></button>
        <?php if ($hasFilters): ?>
            <a class="btn btn--ghost" href="<?= e(url('activity.php')) ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="card card--table">
    <?php if ($rows === []): ?>
        <div class="card__body">
            <?php
            empty_state(
                'No activity found',
                $hasFilters ? 'Try a different search term or date range.' : 'Actions across the system will be recorded here.',
                'activity',
                $hasFilters ? '<a class="btn btn--sm btn--ghost" href="' . e(url('activity.php')) . '">Clear filters</a>' : ''
            );
            ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table data-table--activity">
                <thead>
                    <tr>
                        <th scope="col">When</th>
                        <th scope="col">User</th>
                        <th scope="col">Action</th>
                        <th scope="col">Description</th>
                        <th scope="col">IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $tone = $toneFor((string) $row['action']); ?>
                        <tr>
                            <td data-label="When">
                                <span class="table-title table-title--sm"><?= e(fmt_datetime($row['created_at'], 'd M Y')) ?></span>
                                <span class="table-sub"><?= e(fmt_time($row['created_at'])) ?></span>
                            </td>
                            <td data-label="User">
                                <?php if ($row['user_name'] !== null): ?>
                                    <span class="person">
                                        <span class="avatar avatar--xs"><?= e(initials((string) $row['user_name'])) ?></span>
                                        <span class="person__text">
                                            <strong><?= e($row['user_name']) ?></strong>
                                            <small>@<?= e((string) $row['user_username']) ?></small>
                                        </span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">System</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Action">
                                <span class="badge badge--<?= e($tone) ?>"><?= e(explode('.', (string) $row['action'])[0]) ?></span>
                                <span class="table-sub mono"><?= e($row['action']) ?></span>
                            </td>
                            <td data-label="Description" class="cell-primary"><?= e($row['description']) ?></td>
                            <td data-label="IP"><span class="mono text-muted"><?= e((string) ($row['ip'] ?? '—')) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php require VIEW_PATH . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
