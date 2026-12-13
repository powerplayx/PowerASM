<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (auth_check()) {
    redirect('dashboard.php');
}

$errors = [];
$login = '';
$next = safe_next((string) ($_GET['next'] ?? ''));

if (is_post()) {
    csrf_verify();

    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $next = safe_next((string) ($_POST['next'] ?? ''));

    if ($login === '' || $password === '') {
        $errors['form'] = 'Enter your username or email and your password.';
    } else {
        $result = \App\Auth::attempt($login, $password, client_ip());

        if ($result['ok'] && $result['user'] !== null) {
            \App\Auth::login($result['user']);

            flash('success', 'Welcome back, ' . $result['user']['full_name'] . '.');
            redirect($next !== '' ? $next : 'dashboard.php');
        }

        $errors['form'] = $result['message'];
    }
}

\App\View::render('auth/login', [
    'title' => 'Sign in',
    'errors' => $errors,
    'login' => $login,
    'next' => $next,
], 'layout-auth');
