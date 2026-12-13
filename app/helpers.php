<?php

declare(strict_types=1);

require_once __DIR__ . '/icons.php';

/* -------------------------------------------------------------------------
 | Configuration
 * ---------------------------------------------------------------------- */

if (!function_exists('config')) {
    /**
     * Read a dot-notation configuration value.
     */
    function config(string $key, mixed $default = null): mixed
    {
        $value = $GLOBALS['asm_config'] ?? [];

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}

/* -------------------------------------------------------------------------
 | Output & URLs
 * ---------------------------------------------------------------------- */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Web path the application is mounted on (auto-detected unless configured).
 */
function base_path(): string
{
    static $base = null;
    if (is_string($base)) {
        return $base;
    }

    $configured = trim((string) config('app.base_path', ''), '/');
    if ($configured !== '') {
        return $base = '/' . $configured;
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(dirname($script), '/');

    return $base = ($dir === '' || $dir === '.' || $dir === '/') ? '' : $dir;
}

function url(string $path = ''): string
{
    if (preg_match('#^(https?:)?//#i', $path)) {
        return $path;
    }

    $base = base_path();
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return $base . '/' . $path;
}

function asset(string $path): string
{
    $version = (string) config('app.version', '1.0.0');

    return url('assets/' . ltrim($path, '/')) . '?v=' . rawurlencode($version);
}

function redirect(string $path, int $code = 302): never
{
    $target = preg_match('#^(https?:)?//#i', $path) ? $path : url($path);

    if (!headers_sent()) {
        header('Location: ' . $target, true, $code);
    }
    exit;
}

/**
 * Redirect back to the same-origin referrer, or a fallback page.
 */
function back(string $fallback = 'dashboard.php'): never
{
    $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');

    if ($referer !== '') {
        $parts = parse_url($referer);
        $refHost = (string) ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if ($refHost === $host && !str_contains($referer, 'login.php')) {
            redirect($referer);
        }
    }

    redirect($fallback);
}

function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/* -------------------------------------------------------------------------
 | Dates & presentation
 * ---------------------------------------------------------------------- */

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

function fmt_datetime(?string $value, string $format = 'd M Y, H:i'): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $ts = strtotime($value);

    return $ts === false ? '—' : date($format, $ts);
}

function fmt_date(?string $value, string $format = 'd M Y'): string
{
    return fmt_datetime($value, $format);
}

function fmt_time(?string $value): string
{
    return fmt_datetime($value, 'H:i');
}

function fmt_duration(int $minutes): string
{
    if ($minutes <= 0) {
        return '0m';
    }
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    if ($hours === 0) {
        return $mins . 'm';
    }
    if ($mins === 0) {
        return $hours . 'h';
    }

    return $hours . 'h ' . $mins . 'm';
}

/**
 * Reservation duration in minutes, derived from stored start/end.
 */
function reservation_minutes(array $reservation): int
{
    $start = strtotime((string) $reservation['starts_at']);
    $end = strtotime((string) $reservation['ends_at']);

    return ($start === false || $end === false) ? 0 : max(0, (int) round(($end - $start) / 60));
}

function fmt_relative(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return '—';
    }

    $diff = $ts - time();
    $abs = abs($diff);

    if ($abs < 60) {
        return $diff >= 0 ? 'now' : 'just now';
    }
    if ($abs < 3600) {
        $mins = (int) round($abs / 60);

        return $diff > 0 ? "in {$mins} min" : "{$mins} min ago";
    }
    if ($abs < 86400) {
        $hours = (int) round($abs / 3600);

        return $diff > 0 ? "in {$hours} h" : "{$hours} h ago";
    }
    $days = (int) round($abs / 86400);

    return $diff > 0 ? "in {$days} d" : "{$days} d ago";
}

function initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '?';
    }

    $parts = preg_split('/\s+/u', $name) ?: [];
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));

    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 2));
    }

    return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
}

/**
 * Display metadata for a reservation status.
 *
 * @return array{label: string, tone: string}
 */
function status_meta(string $status): array
{
    return match ($status) {
        'pending' => ['label' => 'Pending approval', 'tone' => 'warning'],
        'approved' => ['label' => 'Approved', 'tone' => 'info'],
        'rejected' => ['label' => 'Rejected', 'tone' => 'danger'],
        'checked_in' => ['label' => 'Checked in', 'tone' => 'active'],
        'completed' => ['label' => 'Completed', 'tone' => 'success'],
        'cancelled' => ['label' => 'Cancelled', 'tone' => 'muted'],
        default => ['label' => ucfirst(str_replace('_', ' ', $status)), 'tone' => 'muted'],
    };
}

/**
 * Role display metadata.
 *
 * @return array{label: string, tone: string}
 */
function role_meta(string $slug): array
{
    return match ($slug) {
        'administrator' => ['label' => 'Administrator', 'tone' => 'danger'],
        'manager' => ['label' => 'Manager', 'tone' => 'info'],
        'register' => ['label' => 'Register', 'tone' => 'teal'],
        'viewer' => ['label' => 'Viewer', 'tone' => 'muted'],
        default => ['label' => ucfirst($slug), 'tone' => 'muted'],
    };
}

function icon(string $name, int $size = 20, string $class = ''): string
{
    $icons = asm_icons();
    $body = $icons[$name] ?? '<circle cx="12" cy="12" r="9"/>';
    $classes = trim('icon ' . $class);

    return '<svg class="' . e($classes) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" '
        . 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" '
        . 'aria-hidden="true" focusable="false">' . $body . '</svg>';
}

function selected(mixed $value, mixed $expected): string
{
    return (string) $value === (string) $expected ? ' selected' : '';
}

function checked(mixed $value): string
{
    return $value ? ' checked' : '';
}

/**
 * Current request URI (path + query) for "next" redirects.
 */
function current_url(): string
{
    return (string) ($_SERVER['REQUEST_URI'] ?? '/');
}

/**
 * Only allow local paths as post-login redirect targets.
 */
function safe_next(string $next): string
{
    $next = trim($next);

    if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
        return '';
    }
    if (str_contains($next, '\\') || str_contains($next, "\n") || str_contains($next, "\r")) {
        return '';
    }

    return $next;
}

/* -------------------------------------------------------------------------
 | Flash messages
 * ---------------------------------------------------------------------- */

function flash(string $type, string $message): void
{
    \App\Flash::add($type, $message);
}

/* -------------------------------------------------------------------------
 | Session auth shortcuts
 * ---------------------------------------------------------------------- */

function auth_user(): ?array
{
    return \App\Auth::user();
}

function auth_check(): bool
{
    return \App\Auth::check();
}

function can(string $permission): bool
{
    return \App\Auth::can($permission);
}

function at_least(string $roleSlug): bool
{
    return \App\Auth::atLeast($roleSlug);
}

function require_login(): array
{
    \App\Auth::requireLogin();

    return \App\Auth::user() ?? [];
}

function require_permission(string $permission): void
{
    \App\Auth::requirePermission($permission);
}

function require_role(string $roleSlug): void
{
    \App\Auth::requireRole($roleSlug);
}

function csrf_field(): string
{
    return \App\Csrf::field();
}

function csrf_verify(): void
{
    \App\Csrf::verify();
}

/**
 * Render a 403 page and stop.
 */
function forbidden(string $message = 'You do not have permission to access this page.'): never
{
    http_response_code(403);
    $errorTitle = 'Access denied';
    $errorMessage = $message;
    require VIEW_PATH . '/errors/403.php';
    exit;
}

/**
 * Render a 404 page and stop.
 */
function not_found(string $message = 'The page or record you are looking for does not exist.'): never
{
    http_response_code(404);
    $errorTitle = 'Not found';
    $errorMessage = $message;
    require VIEW_PATH . '/errors/404.php';
    exit;
}

/* -------------------------------------------------------------------------
 | View building blocks
 * ---------------------------------------------------------------------- */

/**
 * Standard page heading with optional action buttons.
 *
 * @param string $actions Pre-rendered, trusted HTML for the action area.
 */
function page_head(string $title, string $subtitle = '', string $actions = ''): void
{
    echo '<div class="page-head">';
    echo '<div class="page-head__text"><h1>' . e($title) . '</h1>';
    if ($subtitle !== '') {
        echo '<p>' . e($subtitle) . '</p>';
    }
    echo '</div>';
    if ($actions !== '') {
        echo '<div class="page-head__actions">' . $actions . '</div>';
    }
    echo '</div>';
}

/**
 * Friendly empty-state block.
 *
 * @param string $action Pre-rendered, trusted HTML (usually a link/button).
 */
function empty_state(
    string $title,
    string $message,
    string $iconName = 'calendar',
    string $action = ''
): void {
    echo '<div class="empty-state">';
    echo '<span class="empty-state__icon">' . icon($iconName, 26) . '</span>';
    echo '<h3>' . e($title) . '</h3>';
    echo '<p>' . e($message) . '</p>';
    if ($action !== '') {
        echo '<div class="empty-state__action">' . $action . '</div>';
    }
    echo '</div>';
}

/**
 * CSS custom property declaration for an area's colour.
 */
function area_color_style(?string $color): string
{
    $color = (string) $color;

    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1
        ? ' style="--area-color:' . e($color) . '"'
        : '';
}
