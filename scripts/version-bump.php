<?php

declare(strict_types=1);

/**
 * Bump the application version everywhere it is written down.
 *
 *   php scripts/version-bump.php            next release: 0.5.0 -> 0.5.1
 *                                            (0.5.99 -> 0.6.0, one minor per 100 updates)
 *   php scripts/version-bump.php --minor    0.5.1 -> 0.6.0
 *   php scripts/version-bump.php --major    0.6.0 -> 1.0.0
 *   php scripts/version-bump.php --set=0.5.0
 *
 * The version in config/config.php drives the sidebar label and the asset
 * cache-busting query string. After bumping, publish and tag the release:
 *
 *   php scripts/publish.php
 *   git add -A && git commit -m "PowerASM X.Y.Z" && git tag vX.Y.Z
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'CLI only';

    return;
}

$root = dirname(__DIR__);
$configFile = $root . '/config/config.php';
$readmeFile = $root . '/README.md';

$options = getopt('', ['major', 'minor', 'set::', 'help']);

if (isset($options['help'])) {
    echo "Usage: php scripts/version-bump.php [--major|--minor|--set=X.Y.Z]\n";
    exit(0);
}

$config = (string) file_get_contents($configFile);
if (preg_match("/'version'\\s*=>\\s*'(\\d+)\\.(\\d+)\\.(\\d+)'/", $config, $match) !== 1) {
    fwrite(STDERR, "Cannot find app.version in config/config.php\n");
    exit(1);
}

$current = $match[1] . '.' . $match[2] . '.' . $match[3];
$major = (int) $match[1];
$minor = (int) $match[2];
$patch = (int) $match[3];

if (isset($options['set']) && is_string($options['set'])) {
    if (preg_match('/^(\\d+)\\.(\\d+)\\.(\\d+)$/', trim($options['set']), $parts) !== 1) {
        fwrite(STDERR, "Use --set=X.Y.Z\n");
        exit(1);
    }
    $next = trim($options['set']);
} elseif (isset($options['major'])) {
    $next = ($major + 1) . '.0.0';
} elseif (isset($options['minor'])) {
    $next = $major . '.' . ($minor + 1) . '.0';
} else {
    // One release per update: 0.5.0 -> 0.5.1 ... -> 0.5.99, then 0.6.0.
    // Every 100 updates the minor number moves up by 0.1 and the patch resets.
    $next = $patch >= 99
        ? $major . '.' . ($minor + 1) . '.0'
        : $major . '.' . $minor . '.' . ($patch + 1);
}

$config = preg_replace(
    "/('version'\\s*=>\\s*')[^']*(')/",
    '${1}' . $next . '${2}',
    $config,
    1
);
file_put_contents($configFile, $config);

$readme = (string) file_get_contents($readmeFile);
$readme = preg_replace('/\\| Version \\| `[0-9.]+`/', '| Version | `' . $next . '`', $readme, 1);
$readme = preg_replace('/PowerASM [0-9.]+ · Built/', 'PowerASM ' . $next . ' · Built', $readme, 1);
file_put_contents($readmeFile, $readme);

echo "  Version: {$current} -> {$next}\n";
echo "  Next: php scripts/publish.php\n";
echo "        git add -A && git commit -m \"PowerASM {$next}\" && git tag v{$next}\n";
