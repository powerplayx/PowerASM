<?php

declare(strict_types=1);

$code = 419;
$errorTitle = $errorTitle ?? 'Session expired';
$errorMessage = $errorMessage ?? 'Your security token is missing or invalid. Please reload the page and try again.';
$errorIcon = 'refresh';

require VIEW_PATH . '/errors/_shell.php';
