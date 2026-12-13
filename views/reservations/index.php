<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed> $filters */
/** @var array{rows: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int} $result */
/** @var array<string, int> $statusCounts */
/** @var array<int, string> $areas */
/** @var array<string, string> $activeFilters */
/** @var callable(string): string $tabLink */

$headActions = '';
if (can('reservations.export')) {
    $exportQuery = http_build_query($activeFilters);
    $headActions .= '<a class="btn btn--ghost" href="' . e(url('export.php' . ($exportQuery !== '' ? '?' . $exportQuery : ''))) . '">'
        . icon('download', 17) . '<span>Export CSV</span></a>';
}

page_head(
    'Reservations',
    $result['total'] . ($result['total'] === 1 ? ' booking' : ' bookings') . ($hasFilters ? ' matching your filters' : ' across all areas'),
    $headActions
);

$tabs = ['' => 'All'] + \App\Models\Reservation::STATUSES;
?>
<nav class="filter-tabs" aria-label="Filter by status">
    <?php foreach ($tabs as $key => $label): ?>
        <?php $isActive = ($filters['status'] === '' && $key === '') || $filters['status'] === $key; ?>
        <a class="filter-tab<?= $isActive ? ' is-active' : '' ?>"
           href="<?= e($tabLink((string) $key)) ?>"
           <?= $isActive ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?>
            <span class="filter-tab__count"><?= (int) ($statusCounts[$key === '' ? 'all' : $key] ?? 0) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<form class="filter-bar" method="get" action="<?= e(url('reservations.php')) ?>">
    <?php if ($filters['status'] !== '' && $filters['status'] !== 'all'): ?>
        <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <?php endif; ?>
    <?php if ($filters['date'] !== ''): ?>
        <input type="hidden" name="date" value="<?= e($filters['date']) ?>">
    <?php endif; ?>

    <div class="filter-bar__search">
        <span class="input-wrap__icon"><?= icon('search', 18) ?></span>
        <input type="search"
               name="q"
               value="<?= e($filters['q']) ?>"
               placeholder="Search code, title, requester or area…"
               aria-label="Search reservations">
    </div>

    <label class="filter-bar__field">
        <span>Area</span>
        <select name="area_id">
            <option value="0">All areas</option>
            <?php foreach ($areas as $areaId => $areaLabel): ?>
                <option value="<?= (int) $areaId ?>"<?= selected($filters['area_id'], $areaId) ?>><?= e($areaLabel) ?></option>
            <?php endforeach; ?>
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

    <label class="filter-bar__check">
        <input type="checkbox" name="mine" value="1"<?= checked($filters['mine']) ?>>
        <span>Only mine</span>
    </label>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn--secondary"><?= icon('filter', 16) ?><span>Apply</span></button>
        <?php if ($hasFilters): ?>
            <a class="btn btn--ghost" href="<?= e(url('reservations.php')) ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($filters['date'] !== ''): ?>
    <?php
    $withoutDate = $activeFilters;
    unset($withoutDate['date']);
    ?>
    <div class="active-filters">
        <span class="chip chip--removable">
            <?= icon('calendar', 14) ?>
            <span><?= e(fmt_date($filters['date'], 'D, d M Y')) ?></span>
            <a href="<?= e(url('reservations.php' . ($withoutDate !== [] ? '?' . http_build_query($withoutDate) : ''))) ?>"
               aria-label="Clear date filter">&times;</a>
        </span>
    </div>
<?php endif; ?>

<div class="card card--table">
    <?php if ($result['rows'] === []): ?>
        <div class="card__body">
            <?php
            $emptyAction = '';
            $emptyAction = '';
            if ($hasFilters) {
                $emptyAction = '<a class="btn btn--sm btn--ghost" href="' . e(url('reservations.php')) . '">Clear filters</a>';
            }
            empty_state(
                $hasFilters ? 'No reservations match' : 'No reservations yet',
                $hasFilters
                    ? 'Try widening the date range or clearing the status filter.'
                    : 'Bookings will appear here as soon as you create one.',
                'calendar',
                $emptyAction
            );
            ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Code</th>
                        <th scope="col">Reservation</th>
                        <th scope="col">Area</th>
                        <th scope="col">Schedule</th>
                        <th scope="col" class="num">Pax</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="actions-col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['rows'] as $row): ?>
                        <?php $status = status_meta((string) $row['status']); ?>
                        <tr>
                            <td data-label="Code"><span class="mono"><?= e($row['code']) ?></span></td>
                            <td data-label="Reservation" class="cell-primary">
                                <a class="table-title" href="<?= e(url('reservation-view.php?id=' . (int) $row['id'])) ?>">
                                    <?= e($row['title']) ?>
                                </a>
                                <span class="table-sub"><?= e($row['requester_name']) ?><?= $row['purpose'] !== null && $row['purpose'] !== '' ? ' · ' . e($row['purpose']) : '' ?></span>
                            </td>
                            <td data-label="Area">
                                <span class="area-ref"<?= area_color_style((string) $row['area_color']) ?>>
                                    <span class="area-dot"></span><?= e($row['area_name']) ?>
                                </span>
                            </td>
                            <td data-label="Schedule">
                                <strong><?= e(fmt_date($row['starts_at'], 'd M Y')) ?></strong>
                                <span class="table-sub">
                                    <?= e(fmt_time($row['starts_at'])) ?>–<?= e(fmt_time($row['ends_at'])) ?>
                                    · <?= e(fmt_duration(reservation_minutes($row))) ?>
                                </span>
                            </td>
                            <td data-label="Pax" class="num"><?= (int) $row['attendees'] ?></td>
                            <td data-label="Status"><span class="badge badge--<?= e($status['tone']) ?>"><?= e($status['label']) ?></span></td>
                            <td data-label="Actions" class="actions-col">
                                <div class="row-actions">
                                    <a class="icon-btn" href="<?= e(url('reservation-view.php?id=' . (int) $row['id'])) ?>" title="View details">
                                        <?= icon('eye', 18) ?><span class="sr-only">View</span>
                                    </a>
                                    <?php if (\App\Models\Reservation::canEdit($row)): ?>
                                        <a class="icon-btn" href="<?= e(url('reservation-edit.php?id=' . (int) $row['id'])) ?>" title="Edit reservation">
                                            <?= icon('edit', 18) ?><span class="sr-only">Edit</span>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ((string) $row['status'] === 'pending' && can('reservations.approve')): ?>
                                        <form method="post" action="<?= e(url('reservation-action.php')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="icon-btn icon-btn--success" title="Approve request">
                                                <?= icon('check', 18) ?><span class="sr-only">Approve</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php require VIEW_PATH . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
