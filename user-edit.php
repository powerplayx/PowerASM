<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\Role;
use App\Models\User;
use App\Validator;

$user = require_login();
require_permission('users.manage');

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$target = null;

if ($isEdit) {
    $target = User::find($id);
    if ($target === null) {
        not_found('That user does not exist.');
    }
}

$isSelf = $isEdit && (int) $target['id'] === (int) $user['id'];
$roles = Role::all();
$defaultRole = Role::bySlug('register');

if ($isEdit && $target !== null) {
    $form = [
        'full_name' => (string) $target['full_name'],
        'username' => (string) $target['username'],
        'email' => (string) $target['email'],
        'phone' => (string) ($target['phone'] ?? ''),
        'department' => (string) ($target['department'] ?? ''),
        'role_id' => (int) $target['role_id'],
        'is_active' => (int) $target['is_active'] === 1,
        'password' => '',
        'password_confirmation' => '',
    ];
} else {
    $form = [
        'full_name' => '',
        'username' => '',
        'email' => '',
        'phone' => '',
        'department' => '',
        'role_id' => (int) ($defaultRole['id'] ?? ($roles[0]['id'] ?? 0)),
        'is_active' => true,
        'password' => '',
        'password_confirmation' => '',
    ];
}

$errors = [];
$minLength = max(8, (int) config('security.password_min_length', 8));

if (is_post()) {
    csrf_verify();

    $form = [
        'full_name' => trim((string) ($_POST['full_name'] ?? '')),
        'username' => trim((string) ($_POST['username'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
        'department' => trim((string) ($_POST['department'] ?? '')),
        'role_id' => (int) ($_POST['role_id'] ?? 0),
        'is_active' => !empty($_POST['is_active']),
        'password' => (string) ($_POST['password'] ?? ''),
        'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
    ];

    // Role and status changes on your own account are not allowed.
    if ($isSelf) {
        $form['role_id'] = (int) $target['role_id'];
        $form['is_active'] = true;
    }

    $rules = [
        'full_name' => 'required|maxlen:120',
        'username' => 'required|username',
        'email' => 'required|email|maxlen:190',
        'phone' => 'phone',
        'department' => 'maxlen:120',
        'role_id' => 'required|integer',
        'password' => ($isEdit ? 'minlen:' : 'required|minlen:') . $minLength . '|maxlen:200|confirmed',
    ];

    $errors = Validator::make($form, $rules, [
        'full_name' => 'Full name',
        'username' => 'Username',
        'email' => 'Email',
        'phone' => 'Phone',
        'department' => 'Department',
        'role_id' => 'Role',
        'password' => 'Password',
    ])->errors();

    $role = Role::find((int) $form['role_id']);
    if ($role === null && !isset($errors['role_id'])) {
        $errors['role_id'] = 'Choose a valid role.';
    }

    if (!isset($errors['username']) && User::usernameTaken($form['username'], $isEdit ? $id : null)) {
        $errors['username'] = 'That username is already taken.';
    }
    if (!isset($errors['email']) && User::emailTaken($form['email'], $isEdit ? $id : null)) {
        $errors['email'] = 'That email address is already registered.';
    }

    if (!$isEdit && $form['password'] === '' && !isset($errors['password'])) {
        $errors['password'] = 'Set an initial password for this account.';
    }

    if ($isEdit && $target !== null && $role !== null) {
        $wasActiveAdmin = (string) $target['role_slug'] === 'administrator' && (int) $target['is_active'] === 1;
        $willBeActiveAdmin = (string) $role['slug'] === 'administrator' && $form['is_active'];

        if (!$isSelf && $wasActiveAdmin && !$willBeActiveAdmin && User::countActiveAdmins() <= 1) {
            $errors['role_id'] = 'At least one active administrator must remain.';
        }
    }

    if ($errors === [] && $role !== null) {
        $data = [
            'role_id' => (int) $role['id'],
            'full_name' => $form['full_name'],
            'username' => $form['username'],
            'email' => $form['email'],
            'phone' => $form['phone'],
            'department' => $form['department'],
            'is_active' => (bool) $form['is_active'],
        ];

        if ($isEdit && $target !== null) {
            User::update($id, $data);

            $messages = ['Account updated.'];
            if ($form['password'] !== '') {
                User::setPassword($id, $form['password']);
                $messages[] = 'Password reset.';
                Audit::log('user.password_reset', 'Reset password for ' . $target['username'], 'user', $id);
            }

            Audit::log('user.update', 'Updated user ' . $form['username'] . ' (' . $role['name'] . ')', 'user', $id);

            if ((int) $target['is_active'] === 1 && !$form['is_active']) {
                Audit::log('user.deactivate', 'Deactivated user ' . $form['username'], 'user', $id);
            } elseif ((int) $target['is_active'] === 0 && $form['is_active']) {
                Audit::log('user.activate', 'Activated user ' . $form['username'], 'user', $id);
            }

            flash('success', implode(' ', $messages));
        } else {
            $newId = User::create($data + ['password' => $form['password']]);
            Audit::log('user.create', 'Created user ' . $form['username'] . ' (' . $role['name'] . ')', 'user', $newId);
            flash('success', 'User created.');
        }

        redirect('users.php');
    }
}

\App\View::render('users/form', [
    'title' => $isEdit ? 'Edit user' : 'New user',
    'active' => 'users',
    'user' => $user,
    'isEdit' => $isEdit,
    'isSelf' => $isSelf,
    'target' => $target,
    'roles' => $roles,
    'form' => $form,
    'errors' => $errors,
    'minLength' => $minLength,
]);
