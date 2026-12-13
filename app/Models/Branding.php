<?php

declare(strict_types=1);

namespace App\Models;

/**
 * File-backed application branding. Kept outside the document root and read
 * on every request through the lightweight JSON settings file.
 */
final class Branding
{
    private const FILE = 'app-branding.json';
    private const LOGO_DIR = 'branding';

    private static ?array $cache = null;

    private function __construct()
    {
    }

    /**
     * @return array{name: string, tagline: string, logo_path: ?string, show_name: bool}
     */
    public static function defaults(): array
    {
        return [
            'name' => 'Area Smart',
            'tagline' => 'Reservation',
            'logo_path' => null,
            'show_name' => true,
        ];
    }

    /**
     * @return array{name: string, tagline: string, logo_path: ?string, show_name: bool}
     */
    public static function current(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $data = self::defaults();
        $file = self::filePath();

        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $stored = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($stored)) {
                $name = trim((string) ($stored['name'] ?? ''));
                if ($name !== '') {
                    $data['name'] = mb_substr($name, 0, 80);
                }

                if (array_key_exists('tagline', $stored)) {
                    $data['tagline'] = mb_substr(trim((string) $stored['tagline']), 0, 80);
                }

                $logoPath = basename(trim((string) ($stored['logo_path'] ?? '')));
                if ($logoPath !== '' && is_file(self::logoDirectory() . '/' . $logoPath)) {
                    $data['logo_path'] = $logoPath;
                }

                if (array_key_exists('show_name', $stored)) {
                    $data['show_name'] = (bool) $stored['show_name'];
                }
            }
        }

        return self::$cache = $data;
    }

    /**
     * @param array{name: string, tagline: string, logo_path: ?string, show_name: bool} $data
     */
    public static function save(array $data): void
    {
        $normalized = [
            'name' => mb_substr(trim((string) $data['name']), 0, 80),
            'tagline' => mb_substr(trim((string) $data['tagline']), 0, 80),
            'logo_path' => $data['logo_path'] !== null ? basename((string) $data['logo_path']) : null,
            'show_name' => (bool) $data['show_name'],
        ];

        $directory = STORAGE_PATH;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('The storage folder is not writable.');
        }

        $tmp = self::filePath() . '.tmp';
        $json = json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || @file_put_contents($tmp, $json, LOCK_EX) === false) {
            throw new \RuntimeException('Cannot write branding settings.');
        }
        if (!@rename($tmp, self::filePath())) {
            @unlink($tmp);
            throw new \RuntimeException('Cannot save branding settings.');
        }
        @chmod(self::filePath(), 0644);

        self::$cache = $normalized;
    }

    public static function displayName(?array $branding = null): string
    {
        $branding = $branding ?? self::current();
        $name = trim((string) ($branding['name'] ?? ''));
        $tagline = trim((string) ($branding['tagline'] ?? ''));

        if ($name === '') {
            $name = 'Area Smart';
        }

        return $tagline === '' ? $name : $name . ' ' . $tagline;
    }

    public static function filePath(): string
    {
        return STORAGE_PATH . '/' . self::FILE;
    }

    public static function logoDirectory(): string
    {
        return STORAGE_PATH . '/' . self::LOGO_DIR;
    }
}
