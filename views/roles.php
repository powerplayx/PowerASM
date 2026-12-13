<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $roles */
/** @var array<int, list<string>> $permissionsByRole */

$permissionGroups = \App\Permissions::GROUPS;
$highestPriority = max(1, ...array_map(static fn (array $role): int => (int) $role['priority'], $roles));

page_head(
    'Roles & permissions',
    'Access is granted by role priority: Administrator › Manager › Contract › Register › Viewer.'
);
?>
<section class="role-ladder">
    <?php foreach ($roles as $role): ?>
        <?php
        $meta = role_meta((string) $role['slug']);
        $barWidth = max(12, (int) round(((int) $role['priority'] / $highestPriority) * 100));
        $permissionCount = count($permissionsByRole[(int) $role['id']] ?? []);
        ?>
        <article class="role-card role-card--<?= e($meta['tone']) ?>"<?= area_color_style(match ((string) $role['slug']) {
            'administrator' => '#e11d48',
            'manager' => '#2563eb',
            'register' => '#0d9488',
            default => '#64748b',
        }) ?>>
            <div class="role-card__head">
                <span class="role-card__priority"><?= (int) $role['priority'] ?></span>
                <div>
                    <h2><?= e($role['name']) ?></h2>
                    <span class="mono"><?= e($role['slug']) ?></span>
                </div>
                <span class="badge badge--<?= e($meta['tone']) ?>"><?= (int) $role['active_users'] ?> active</span>
            </div>
            <p class="role-card__desc"><?= e((string) $role['description']) ?></p>
            <div class="role-card__meter" aria-hidden="true">
                <span style="width: <?= $barWidth ?>%"></span>
            </div>
            <div class="role-card__foot">
                <span><?= $permissionCount ?> permissions</span>
                <span>Priority <?= (int) $role['priority'] ?></span>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<section class="card card--table">
    <header class="card__head">
        <div>
            <h2>Permission matrix</h2>
            <p>Every capability granted to each role. Higher roles inherit the same capabilities plus more.</p>
        </div>
    </header>

    <div class="table-wrap">
        <table class="permission-table">
            <thead>
                <tr>
                    <th scope="col">Capability</th>
                    <?php foreach ($roles as $role): ?>
                        <th scope="col" class="center">
                            <span class="badge badge--<?= e(role_meta((string) $role['slug'])['tone']) ?>"><?= e($role['name']) ?></span>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($permissionGroups as $group => $permissions): ?>
                    <tr class="permission-group">
                        <th colspan="<?= count($roles) + 1 ?>" scope="colgroup"><?= e($group) ?></th>
                    </tr>
                    <?php foreach ($permissions as $permission => $label): ?>
                        <tr>
                            <td>
                                <span class="permission-name"><?= e($label) ?></span>
                                <code class="permission-key"><?= e($permission) ?></code>
                            </td>
                            <?php foreach ($roles as $role): ?>
                                <?php $granted = in_array($permission, $permissionsByRole[(int) $role['id']] ?? [], true); ?>
                                <td class="center">
                                    <?php if ($granted): ?>
                                        <span class="perm-yes" title="Granted"><?= icon('check', 15) ?></span>
                                    <?php else: ?>
                                        <span class="perm-no" title="Not granted">–</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="notice-card">
    <?= icon('shield', 22) ?>
    <div>
        <h3>How the priority ladder works</h3>
        <p>
            A role with higher priority can act on everything a lower role can, and more. Administrators manage
            users and the system; Managers approve bookings and manage areas; Register staff create bookings and
            check guests in; Viewers can only read the schedule. Change a person's role from the
            <a href="<?= e(url('users.php')) ?>">Users</a> screen.
        </p>
    </div>
</div>
