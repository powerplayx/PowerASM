<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (!is_post()) {
    redirect(auth_check() ? 'dashboard.php' : 'login.php');
}

csrf_verify();

\App\Auth::logout();

flash('success', 'You have been signed out.');
redirect('login.php');
