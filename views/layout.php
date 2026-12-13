<?php

declare(strict_types=1);

use App\Models\Branding;

/** @var string $content */
/** @var string $title */
/** @var string $active */

$user = auth_user();
$active = $active ?? '';
$sectionForActive = [
    'dashboard' => 'Overview',
    'reservations' => 'Reservations',
    'calendar' => 'Reservations',
    'new-reservation' => 'Reservations',
    'register' => 'Reservations',
    'auctions' => 'Reservations',
    'contracts' => 'Reservations',
    'registrations' => 'Reservations',
    'areas' => 'Spaces',
    'floorplan' => 'Spaces',
    'users' => 'Administration',
    'branding' => 'Administration',
    'roles' => 'Administration',
    'activity' => 'Administration',
];
$sectionLabel = $sectionLabel ?? ($sectionForActive[$active] ?? 'Workspace');
if ($sectionLabel === ($title ?? '')) {
    $sectionLabel = 'Workspace';
}
$branding = Branding::current();
$appName = Branding::displayName($branding);
$pageClass = strtolower((string) preg_replace('/[^a-z0-9-]/i', '', (string) $active));
$pageClass = $pageClass === '' ? 'default' : $pageClass;
$flashMessages = \App\Flash::pull();

$navSections = [
    'Overview' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'dashboard.php', 'icon' => 'dashboard', 'perm' => 'dashboard.view'],
    ],
    'Reservations' => [
        ['key' => 'calendar', 'label' => 'Calendar', 'href' => 'calendar.php', 'icon' => 'calendar', 'perm' => 'dashboard.view'],
        ['key' => 'registrations', 'label' => 'Customer records', 'href' => 'registrations.php', 'icon' => 'list', 'perm' => 'reservations.create'],
        ['key' => 'register', 'label' => 'Customer registration', 'href' => 'register.php', 'icon' => 'edit', 'perm' => 'reservations.create'],
        ['key' => 'auctions', 'label' => 'Auctions', 'href' => 'auctions.php', 'icon' => 'ticket', 'perm' => 'reservations.create'],
        ['key' => 'contracts', 'label' => 'Contracts', 'href' => 'contracts.php', 'icon' => 'file-text', 'perm' => 'reservations.create'],
    ],
    'Spaces' => [
        ['key' => 'areas', 'label' => 'Areas', 'href' => 'areas.php', 'icon' => 'map-pin', 'perm' => 'areas.view'],
        ['key' => 'floorplan', 'label' => 'Floor plan', 'href' => 'floorplan.php', 'icon' => 'layers', 'perm' => 'areas.view'],
    ],
    'Administration' => [
        ['key' => 'area-types', 'label' => 'Area types', 'href' => 'area-types.php', 'icon' => 'ruler', 'perm' => 'settings.manage'],
        ['key' => 'branding', 'label' => 'Branding', 'href' => 'branding.php', 'icon' => 'settings', 'perm' => 'users.manage'],
        ['key' => 'users', 'label' => 'Users', 'href' => 'users.php', 'icon' => 'users', 'perm' => 'users.view'],
        ['key' => 'roles', 'label' => 'Roles & permissions', 'href' => 'roles.php', 'icon' => 'shield', 'perm' => 'roles.view'],
        ['key' => 'activity', 'label' => 'Activity log', 'href' => 'activity.php', 'icon' => 'activity', 'perm' => 'activity.view'],
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(\App\Csrf::token()) ?>">
    <title><?= e($title ?? 'Dashboard') ?> · <?= e($appName) ?></title>
    <script src="<?= e(asset('js/sidebar-state.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
</head>
<body class="app-body page-<?= e($pageClass) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>

<div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
        <div class="sidebar__brand">
            <?php $brandSize = 'normal'; require VIEW_PATH . '/partials/brand.php'; ?>
            <button type="button" class="sidebar__close" data-sidebar-close aria-label="Close menu">
                <?= icon('x', 20) ?>
            </button>
        </div>

        <nav class="sidebar__nav">
            <?php foreach ($navSections as $section => $items): ?>
                <?php
                $visible = array_values(array_filter(
                    $items,
                    static fn (array $item): bool => can($item['perm'])
                ));
                ?>
                <?php if ($visible !== []): ?>
                    <div class="nav-group">
                        <span class="nav-group__label"><?= e($section) ?></span>
                        <?php foreach ($visible as $item): ?>
                            <a href="<?= e(url($item['href'])) ?>"
                               class="nav-link<?= $active === $item['key'] ? ' is-active' : '' ?>"
                               <?= $active === $item['key'] ? 'aria-current="page"' : '' ?>>
                                <span class="nav-link__icon"><?= icon($item['icon'], 19) ?></span>
                                <span><?= e($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar__footer">
            <div class="signed-in">
                <span class="avatar avatar--sm"><?= e(initials((string) $user['full_name'])) ?></span>
                <span class="signed-in__text">
                    <strong><?= e($user['full_name']) ?></strong>
                    <small><?= e($user['role_name']) ?></small>
                </span>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="signed-in__logout">
                    <?= csrf_field() ?>
                    <button type="submit" class="icon-btn" title="Sign out" aria-label="Sign out">
                        <?= icon('logout', 18) ?>
                    </button>
                </form>
            </div>
            <p class="sidebar__version"><?= e($appName) ?> · v<?= e((string) config('app.version')) ?></p>
        </div>
    </aside>

    <div class="sidebar-scrim" data-sidebar-close hidden></div>

    <div class="app-main">
        <header class="topbar">
            <button type="button" class="icon-btn topbar__collapse" data-sidebar-collapse
                    aria-controls="sidebar" aria-expanded="true" aria-label="Hide sidebar" title="Hide sidebar">
                <span class="sidebar-toggle-icon sidebar-toggle-icon--collapse"><?= icon('chevron-left', 20) ?></span>
                <span class="sidebar-toggle-icon sidebar-toggle-icon--expand"><?= icon('chevron-right', 20) ?></span>
            </button>
            <button type="button" class="icon-btn topbar__menu" data-sidebar-open aria-label="Open menu">
                <?= icon('menu', 22) ?>
            </button>
            <div class="topbar__crumb">
                <span class="topbar__crumb-root"><?= e($sectionLabel) ?></span>
                <span class="topbar__crumb-sep" aria-hidden="true">/</span>
                <span class="topbar__crumb-current"><?= e($title ?? 'Dashboard') ?></span>
            </div>

            <div class="topbar__right">
                <button type="button" class="icon-btn topbar__fullscreen" data-fullscreen-toggle
                        aria-label="Enter fullscreen" title="Enter fullscreen" aria-pressed="false">
                    <span class="fullscreen-icon fullscreen-icon--enter"><?= icon('maximize', 20) ?></span>
                    <span class="fullscreen-icon fullscreen-icon--exit"><?= icon('minimize', 20) ?></span>
                </button>

                <span class="date-chip"><?= icon('calendar', 16) ?><span><?= e(date('D, d M Y')) ?></span></span>

                <details class="user-menu">
                    <summary class="user-chip">
                        <span class="avatar"><?= e(initials((string) $user['full_name'])) ?></span>
                        <span class="user-chip__text">
                            <strong><?= e($user['full_name']) ?></strong>
                            <small><?= e($user['role_name']) ?></small>
                        </span>
                        <?= icon('chevron-down', 16, 'user-chip__caret') ?>
                    </summary>
                    <div class="user-menu__panel">
                        <div class="user-menu__head">
                            <strong><?= e($user['full_name']) ?></strong>
                            <span><?= e($user['email']) ?></span>
                            <span class="badge badge--<?= e(role_meta((string) $user['role_slug'])['tone']) ?>">
                                <?= e($user['role_name']) ?>
                            </span>
                        </div>
                        <a class="user-menu__item" href="<?= e(url('profile.php')) ?>">
                            <?= icon('user', 18) ?><span>My profile</span>
                        </a>
                        <?php if (can('users.manage')): ?>
                            <a class="user-menu__item" href="<?= e(url('users.php')) ?>">
                                <?= icon('users', 18) ?><span>Manage users</span>
                            </a>
                        <?php endif; ?>
                        <?php if (can('areas.manage')): ?>
                            <a class="user-menu__item" href="<?= e(url('areas.php')) ?>">
                                <?= icon('map-pin', 18) ?><span>Manage areas</span>
                            </a>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('logout.php')) ?>" class="user-menu__logout">
                            <?= csrf_field() ?>
                            <button type="submit" class="user-menu__item user-menu__item--danger">
                                <?= icon('logout', 18) ?><span>Sign out</span>
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main class="content" id="main-content">
            <?php require VIEW_PATH . '/partials/flash.php'; ?>
            <?= $content ?>
        </main>

        <footer class="app-footer">
            <span>&copy; <?= date('Y') ?> <?= e($appName) ?></span>
            <span class="app-footer__dot" aria-hidden="true">·</span>
            <span>Role-based access: Administrator › Manager › Contract › Register › Viewer</span>
        </footer>
    </div>
</div>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
