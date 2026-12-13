<?php

declare(strict_types=1);

$code = 404;
$errorTitle = $errorTitle ?? 'Not found';
$errorMessage = $errorMessage ?? 'The page or record you are looking for does not exist.';
$errorIcon = 'search';

require VIEW_PATH . '/errors/_shell.php';
