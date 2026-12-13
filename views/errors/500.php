<?php

declare(strict_types=1);

$code = 500;
$errorTitle = 'Something went wrong';
$errorMessage = 'The application hit an unexpected error. Please try again, and contact an administrator if the problem continues.';
$errorIcon = 'alert-triangle';
$showDetail = $showDetail ?? false;
$errorDetail = $errorDetail ?? '';

require VIEW_PATH . '/errors/_shell.php';
