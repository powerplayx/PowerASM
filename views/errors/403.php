<?php

declare(strict_types=1);

$code = 403;
$errorTitle = $errorTitle ?? 'Access denied';
$errorMessage = $errorMessage ?? 'You do not have permission to access this page.';
$errorIcon = 'shield';

require VIEW_PATH . '/errors/_shell.php';
