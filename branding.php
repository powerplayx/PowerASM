<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\Branding;

$user = require_login();
require_permission('users.manage');

$branding = Branding::current();
$errors = [];

if (is_post()) {
    csrf_verify();

    $name = trim((string) ($_POST['name'] ?? ''));
    $tagline = trim((string) ($_POST['tagline'] ?? ''));
    $showName = !empty($_POST['show_name']);
    $removeLogo = !empty($_POST['remove_logo']);

    $branding['name'] = $name;
    $branding['tagline'] = $tagline;
    $branding['show_name'] = $showName;

    if ($name === '') {
        $errors['name'] = 'Enter the workspace name.';
    } elseif (mb_strlen($name) > 80) {
        $errors['name'] = 'The workspace name cannot be longer than 80 characters.';
    }
    if (mb_strlen($tagline) > 80) {
        $errors['tagline'] = 'The tagline cannot be longer than 80 characters.';
    }

    $logoFile = $_FILES['logo'] ?? null;
    $logoUpload = null;
    if (is_array($logoFile) && (int) ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ((int) $logoFile['error'] !== UPLOAD_ERR_OK) {
            $errors['logo'] = 'The logo could not be uploaded.';
        } elseif ((int) $logoFile['size'] > 2 * 1024 * 1024) {
            $errors['logo'] = 'The logo must be 2 MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file((string) $logoFile['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowed[$mime])) {
                $errors['logo'] = 'Use a JPG, PNG or WebP image.';
            } else {
                $logoUpload = ['file' => $logoFile, 'extension' => $allowed[$mime]];
            }
        }
    }

    if ($errors === []) {
        $newLogoPath = null;
        $oldLogoPath = $branding['logo_path'];

        if ($logoUpload !== null) {
            $directory = Branding::logoDirectory();
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                $errors['logo'] = 'The branding folder is not writable.';
            } else {
                $filename = 'logo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $logoUpload['extension'];
                if (move_uploaded_file((string) $logoUpload['file']['tmp_name'], $directory . '/' . $filename)) {
                    $newLogoPath = $filename;
                } else {
                    $errors['logo'] = 'The logo could not be saved.';
                }
            }
        }

        if ($errors === []) {
            if ($newLogoPath !== null) {
                $branding['logo_path'] = $newLogoPath;
            } elseif ($removeLogo) {
                $branding['logo_path'] = null;
            }

            try {
                Branding::save($branding);

                if ($newLogoPath !== null && $oldLogoPath !== null && $oldLogoPath !== $newLogoPath) {
                    @unlink(Branding::logoDirectory() . '/' . basename($oldLogoPath));
                } elseif ($removeLogo && $oldLogoPath !== null) {
                    @unlink(Branding::logoDirectory() . '/' . basename($oldLogoPath));
                }

                Audit::log(
                    'branding.update',
                    'Updated workspace branding to "' . Branding::displayName($branding) . '"',
                    'branding',
                    null
                );

                flash('success', 'Branding updated.');
                redirect('branding.php');
            } catch (Throwable $e) {
                if ($newLogoPath !== null) {
                    @unlink(Branding::logoDirectory() . '/' . $newLogoPath);
                }
                $errors['form'] = $e->getMessage();
            }
        }
    }
}

\App\View::render('branding', [
    'title' => 'Branding',
    'active' => 'branding',
    'user' => $user,
    'branding' => $branding,
    'errors' => $errors,
]);
