<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (auth_check()) {
    redirect(can('dashboard.view') ? 'dashboard.php' : 'profile.php');
}

redirect('login.php');
