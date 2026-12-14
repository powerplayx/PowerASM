<?php

declare(strict_types=1);

/**
 * Publish the application to the live copy under powerplayx.com.
 *
 *   php scripts/publish.php                  Copy changed files (default target)
 *   php scripts/publish.php --dry-run        Show what would change, copy nothing
 *   php scripts/publish.php --prune          Also delete files removed from here
 *   php scripts/publish.php --target=PATH    Publish somewhere else
 *   php scripts/publish.php --url=URL        URL used to flush OPcache (default localhost/PowerASM)
 *   php scripts/publish.php --force          Publish even if the target looks wrong
 *
 * The default target is the DocumentRoot copy served at
 * http://powerplayx.com/PowerASM/ :
 *
 *   /home/deck/Documents/www/powerplayx.com/PowerASM
 *
 * Live uploads are never overwritten or removed. The following paths exist only
 * on the live copy and are excluded from the sync:
 *
 *   storage/app-branding.json   storage/branding/     storage/customer-logos/
 *   storage/floorplans/         storage/contracts/
 *
 * Everything else — PHP pages, app/, views/, assets/, config/, database/,
 * scripts/, tests/, docs/ and the static storage seed files — is mirrored.
 *
 * Note: PHP-FPM keeps compiled files in OPcache with opcache.revalidate_freq=180,
 * so the live site can serve the previous version for up to three minutes after
 * a publish.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'This tool can only be run from the command line.';

    return;
}

const DEFAULT_TARGET = '/home/deck/Documents/www/powerplayx.com/PowerASM';

const EXCLUDED_PATHS = [
    '/storage/app-branding.json',
    '/storage/contract-layout.json',
    '/storage/branding/',
    '/storage/customer-logos/',
    '/storage/floorplans/',
    '/storage/contracts/',
    '/.git/',
    '/.gh/',
    // Working files that can land in the project root but are not part of the app.
    '/*.xlsx',
    '/*.xls',
    '/*.csv',
    '/~$*',
];

$options = getopt('', ['dry-run', 'prune', 'force', 'target::', 'url::', 'no-flush', 'help']);

if (isset($options['help'])) {
    echo <<<'TXT'
    Publish PowerASM to the live copy

      php scripts/publish.php                 Copy changed files
      php scripts/publish.php --dry-run       List changes without copying
      php scripts/publish.php --prune         Also delete files removed from here
      php scripts/publish.php --target=PATH   Publish to a different directory
      php scripts/publish.php --url=URL       Web URL of the copy, for OPcache flushing
      php scripts/publish.php --no-flush      Do not flush PHP's OPcache
      php scripts/publish.php --force         Skip the target sanity check

    Live uploads under storage/ are preserved. Override the target with
    ASM_PUBLISH_TARGET or --target, and the URL with ASM_PUBLISH_URL or --url.

    After copying, the publisher flushes PHP-FPM's OPcache through a one-shot
    token-protected script, so a refresh of the browser shows the new code.

    TXT;

    exit(0);
}

$source = dirname(__DIR__);
$target = (string) (is_string($options['target'] ?? null) && $options['target'] !== ''
    ? $options['target']
    : (getenv('ASM_PUBLISH_TARGET') ?: DEFAULT_TARGET));
$target = rtrim($target, '/');
$dryRun = isset($options['dry-run']);
$prune = isset($options['prune']);
$force = isset($options['force']);
$noFlush = isset($options['no-flush']);
$url = trim((string) (is_string($options['url'] ?? null) && $options['url'] !== ''
    ? $options['url']
    : (getenv('ASM_PUBLISH_URL') ?: 'http://localhost/' . basename($target) . '/')));
$url = rtrim($url, '/') . '/';

if (!is_dir($source) || !is_file($source . '/index.php')) {
    fwrite(STDERR, "Cannot find the application root at {$source}\n");
    exit(1);
}

if (!str_starts_with($target, '/')) {
    fwrite(STDERR, "The target must be an absolute path: {$target}\n");
    exit(1);
}

if ($target === '/') {
    fwrite(STDERR, "Refusing to publish to the filesystem root.\n");
    exit(1);
}

$realSource = realpath($source);
$realTarget = realpath($target);

if ($realTarget !== false && ($realTarget === $realSource || str_starts_with($realTarget, $realSource . '/'))) {
    fwrite(STDERR, "Refusing to publish into the application itself ({$target}).\n");
    exit(1);
}

if ($realSource !== false && str_starts_with($realSource, $target . '/')) {
    fwrite(STDERR, "Refusing to publish into a parent of the application ({$target}).\n");
    exit(1);
}

echo "\n";
echo "  PowerASM publisher\n";
echo "  Source: {$source}\n";
echo "  Target: {$target}\n";
if ($dryRun) {
    echo '  Mode:   dry run (nothing is written)' . "\n";
}
echo "\n";

if (!is_dir($target)) {
    if ($dryRun) {
        echo "  The target does not exist yet; it would be created.\n\n";
    } elseif (!mkdir($target, 0775, true) && !is_dir($target)) {
        fwrite(STDERR, "  Cannot create the target directory: {$target}\n");

        exit(1);
    }
}

if (is_dir($target) && !$force) {
    $entries = array_diff((array) scandir($target), ['.', '..']);
    $looksLikeApp = is_file($target . '/index.php') || is_file($target . '/app/bootstrap.php');

    if ($entries !== [] && !$looksLikeApp) {
        fwrite(STDERR, "  The target is not empty and does not look like a PowerASM copy:\n");
        fwrite(STDERR, "    {$target}\n");
        fwrite(STDERR, "  Re-run with --force if this is really the right directory.\n");

        exit(1);
    }
}

$command = [
    'rsync',
    '-a',
    '--human-readable',
    '--itemize-changes',
];

if ($dryRun) {
    $command[] = '--dry-run';
}

if ($prune) {
    $command[] = '--delete';
}

foreach (EXCLUDED_PATHS as $excluded) {
    $command[] = '--exclude';
    $command[] = $excluded;
}

$command[] = $source . '/';
$command[] = $target . '/';

$commandLine = implode(' ', array_map('escapeshellarg', $command));
exec($commandLine . ' 2>&1', $output, $status);

if (!$dryRun && is_dir($target)) {
    // Files created by editors/tools can carry mode 600, which the web server
    // cannot read (it runs as "http"). Web content must be world-readable.
    exec('chmod -R a+rX ' . escapeshellarg($target) . ' 2>&1', $chmodOutput, $chmodStatus);
    if ($chmodStatus !== 0) {
        fwrite(STDERR, "  Warning: could not make published files readable.\n");
    }
}

$transferred = 0;
$changed = 0;
$deleted = 0;
$lines = [];

foreach ($output as $line) {
    $line = (string) $line;

    if ($line === '') {
        continue;
    }

    if (preg_match('/^\*deleting\s+(.*)$/', $line, $match) === 1) {
        $deleted++;
        $lines[] = '  delete  ' . $match[1];

        continue;
    }

    if (str_starts_with($line, '>f')) {
        $transferred++;
    }

    // "c" lines are created links/devices; ".f"/".d" lines carry attribute or
    // timestamp changes only — still a real change worth reporting.
    if (preg_match('/^(>|c|\.f|\.d)/', $line) === 1) {
        $changed++;
    }

    $lines[] = '  ' . $line;
}

echo implode("\n", $lines) . ($lines === [] ? '' : "\n\n");

if ($status !== 0 && $status !== 24) {
    fwrite(STDERR, "  rsync failed with exit code {$status}.\n");

    exit(1);
}

// A fresh target still needs the writable upload directories the installer creates.
foreach (['storage', 'storage/floorplans', 'storage/customer-logos', 'storage/branding', 'storage/contracts/backgrounds'] as $directory) {
    $path = $target . '/' . $directory;

    if (!is_dir($path)) {
        if ($dryRun) {
            echo "  would create {$directory}/\n";
        } elseif (mkdir($path, 0775, true) || is_dir($path)) {
            echo "  created {$directory}/\n";
        }

        continue;
    }

    // rsync mirrors the source permissions, which would make the upload
    // directories read-only for the web server user (the rsync group is deck,
    // the PHP-FPM user is http). Keep them group-writable instead.
    if (!$dryRun && (fileperms($path) & 0775) !== 0775) {
        chmod($path, 0775);
    }
}

if ($dryRun) {
    echo "  Dry run: no files were written.\n\n";

    exit(0);
}

/**
 * Ask the running PHP-FPM pool to drop compiled scripts. Without this the live
 * site can keep serving the previous code for up to opcache.revalidate_freq
 * (180 s). The helper file exists for a moment and requires a random token.
 */
function flushOpcache(string $target, string $url): void
{
    $probe = rtrim($target, '/') . '/_opcache_reset.php';
    $token = bin2hex(random_bytes(16));
    $code = "<?php\n"
        . "if (!isset(\$_GET['t']) || !hash_equals('{$token}', (string) \$_GET['t'])) { http_response_code(404); exit; }\n"
        . "header('Content-Type: text/plain');\n"
        . "echo (function_exists('opcache_reset') && @opcache_reset()) ? 'ok' : 'unavailable';\n";
    if (file_put_contents($probe, $code) === false) {
        echo "  OPcache: could not write the reset probe; refresh may lag.\n";

        return;
    }
    chmod($probe, 0644);

    $context = stream_context_create(['http' => ['timeout' => 4, 'ignore_errors' => true]]);
    $response = @file_get_contents($url . '_opcache_reset.php?t=' . $token, false, $context);
    @unlink($probe);

    if ($response === 'ok') {
        echo "  OPcache flushed: a refresh in the browser shows the new code.\n";
    } else {
        echo "  OPcache not flushed (no response from {$url}); PHP may serve old code for up to 3 minutes.\n";
    }
}

if (!$noFlush) {
    flushOpcache($target, $url);
}

$summary = $changed === 0 && $deleted === 0
    ? 'Already up to date.'
    : sprintf(
        '%d file(s) copied, %d change(s) total%s.',
        $transferred,
        $changed,
        $deleted > 0 ? ", {$deleted} removed" : ''
    );

echo "\n  {$summary}\n";
echo "  Live: {$url}\n\n";
