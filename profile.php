<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\User;
use App\Validator;

$user = require_login();

$profileForm = [
    'full_name' => (string) $user['full_name'],
    'email' => (string) $user['email'],
    'phone' => (string) ($user['phone'] ?? ''),
    'department' => (string) ($user['department'] ?? ''),
];

$profileErrors = [];
$passwordErrors = [];
$minLength = max(8, (int) config('security.password_min_length', 8));

if (is_post()) {
    csrf_verify();

    $action = (string) ($_POST['action'] ?? 'profile');

    if ($action === 'password') {
        $input = [
            'current_password' => (string) ($_POST['current_password'] ?? ''),
            'password' => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];

        $passwordErrors = Validator::make($input, [
            'current_password' => 'required',
            'password' => 'required|minlen:' . $minLength . '|maxlen:200|confirmed',
        ], [
            'current_password' => 'Current password',
            'password' => 'New password',
        ])->errors();

        if (!isset($passwordErrors['current_password'])
            && !password_verify($input['current_password'], (string) $user['password_hash'])) {
            $passwordErrors['current_password'] = 'Your current password is incorrect.';
        }

        if ($passwordErrors === []) {
            User::setPassword((int) $user['id'], $input['password']);
            Audit::log('user.password_change', 'Changed own password', 'user', (int) $user['id']);

            session_regenerate_id(true);

            flash('success', 'Your password has been updated.');
            redirect('profile.php');
        }
    } else {
        $profileForm = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'department' => trim((string) ($_POST['department'] ?? '')),
        ];

        $profileErrors = Validator::make($profileForm, [
            'full_name' => 'required|maxlen:120',
            'email' => 'required|email|maxlen:190',
            'phone' => 'phone',
            'department' => 'maxlen:120',
        ], [
            'full_name' => 'Full name',
            'email' => 'Email',
            'phone' => 'Phone',
            'department' => 'Department',
        ])->errors();

        if (!isset($profileErrors['email']) && User::emailTaken($profileForm['email'], (int) $user['id'])) {
            $profileErrors['email'] = 'That email address is already used by another account.';
        }

        if ($profileErrors === []) {
            User::updateProfile((int) $user['id'], $profileForm);
            Audit::log('user.profile_update', 'Updated own profile', 'user', (int) $user['id']);

            flash('success', 'Your profile has been updated.');
            redirect('profile.php');
        }
    }
}

\App\View::render('profile', [
    'title' => 'My profile',
    'active' => '',
    'user' => $user,
    'profileForm' => $profileForm,
    'profileErrors' => $profileErrors,
    'passwordErrors' => $passwordErrors,
    'minLength' => $minLength,
]);
