#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * One-shot release: bump the version, publish, commit, tag and push.
 *
 *   php scripts/release.php             patch bump (0.5.0 -> 0.5.1)
 *   php scripts/release.php --minor     0.5.1 -> 0.6.0
 *   php scripts/release.php --major     0.6.0 -> 1.0.0
 *   php scripts/release.php --no-push   stop before git push
 *
 * Requires a configured git remote with push access; the push step prints the
 * git error and leaves the commit and tag in place when credentials are missing.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'CLI only';

    return;
}

$root = dirname(__DIR__);
chdir($root);

$args = array_slice($argv, 1);
$bumpArgs = array_values(array_filter(
    $args,
    static fn (string $arg): bool => in_array($arg, ['--minor', '--major'], true)
));
$noPush = in_array('--no-push', $args, true);

passthru('php scripts/version-bump.php' . ($bumpArgs !== [] ? ' ' . implode(' ', $bumpArgs) : ''), $status);
if ($status !== 0) {
    exit($status);
}

$config = (string) file_get_contents($root . '/config/config.php');
if (preg_match("/'version'\\s*=>\\s*'([0-9.]+)'/", $config, $match) !== 1) {
    fwrite(STDERR, "Cannot read the new version.\n");
    exit(1);
}
$version = $match[1];

passthru('php scripts/publish.php', $status);
if ($status !== 0) {
    exit($status);
}

passthru('git add -A');
passthru('git commit -m ' . escapeshellarg('PowerASM ' . $version));
passthru('git tag -a v' . $version . ' -m ' . escapeshellarg('PowerASM ' . $version));

if ($noPush) {
    echo "\n  Committed and tagged v{$version}; push it with:\n";
    echo "    git push origin main && git push origin v{$version}\n";

    exit(0);
}

passthru('git push origin main', $status);
if ($status === 0) {
    passthru('git push origin v' . $version);
}

echo "\n  Release v{$version} ready.\n";
