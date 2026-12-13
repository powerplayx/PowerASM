<?php

declare(strict_types=1);

namespace App;

/**
 * One-shot flash notifications stored in the session.
 */
final class Flash
{
    private const SESSION_KEY = '_flash';

    private function __construct()
    {
    }

    public static function add(string $type, string $message): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        $type = in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info';
        $_SESSION[self::SESSION_KEY][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public static function pull(): array
    {
        if (PHP_SAPI === 'cli') {
            return [];
        }

        $messages = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);

        return is_array($messages) ? array_values($messages) : [];
    }

    public static function has(): bool
    {
        return PHP_SAPI !== 'cli' && !empty($_SESSION[self::SESSION_KEY]);
    }
}
