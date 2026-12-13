<?php

declare(strict_types=1);

/** @var int $page */
/** @var int $pages */
/** @var int $total */
/** @var int $perPage */

if (($pages ?? 1) <= 1) {
    return;
}

$page = max(1, (int) $page);
$pages = max(1, (int) $pages);
$perPage = max(1, (int) $perPage);
$total = max(0, (int) $total);

$path = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'reservations.php'));
$query = $_GET;
unset($query['page']);
$query = is_array($query) ? $query : [];

$link = static function (int $target) use ($path, $query): string {
    $query['page'] = $target;

    return url($path) . '?' . http_build_query($query);
};

$first = ($page - 1) * $perPage + 1;
$last = min($total, $page * $perPage);

$window = [];
for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) {
    $window[] = $i;
}
?>
<nav class="pagination" aria-label="Pagination">
    <p class="pagination__info">
        Showing <strong><?= $first ?></strong>–<strong><?= $last ?></strong> of <strong><?= $total ?></strong>
    </p>
    <div class="pagination__links">
        <a class="page-btn<?= $page <= 1 ? ' is-disabled' : '' ?>"
           href="<?= $page > 1 ? e($link($page - 1)) : '#' ?>"
           <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
            <?= icon('chevron-left', 16) ?>
        </a>
        <?php if ($window !== [] && $window[0] > 1): ?>
            <a class="page-btn" href="<?= e($link(1)) ?>">1</a>
            <?php if ($window[0] > 2): ?><span class="page-btn page-btn--gap">…</span><?php endif; ?>
        <?php endif; ?>
        <?php foreach ($window as $number): ?>
            <a class="page-btn<?= $number === $page ? ' is-active' : '' ?>"
               href="<?= e($link($number)) ?>"
               <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
        <?php endforeach; ?>
        <?php if ($window !== [] && $window[count($window) - 1] < $pages): ?>
            <?php if ($window[count($window) - 1] < $pages - 1): ?><span class="page-btn page-btn--gap">…</span><?php endif; ?>
            <a class="page-btn" href="<?= e($link($pages)) ?>"><?= $pages ?></a>
        <?php endif; ?>
        <a class="page-btn<?= $page >= $pages ? ' is-disabled' : '' ?>"
           href="<?= $page < $pages ? e($link($page + 1)) : '#' ?>"
           <?= $page >= $pages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
            <?= icon('chevron-right', 16) ?>
        </a>
    </div>
</nav>
