<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Product-brand logo library extracted from Motor Expo exhibitor profiles.
 */
final class BrandLogo
{
    private const MANIFEST = 'brand-logos.json';
    private const DIRECTORY = 'brand-logos';

    private static ?array $brands = null;

    private function __construct()
    {
    }

    /**
     * @return array<string, array{name: string, file: string, category: string, source: string, image_source: string}>
     */
    public static function raw(): array
    {
        if (self::$brands !== null) {
            return self::$brands;
        }

        $file = STORAGE_PATH . '/' . self::MANIFEST;
        $raw = is_file($file) ? @file_get_contents($file) : false;
        $data = is_string($raw) ? json_decode($raw, true) : null;
        $brands = is_array($data['brands'] ?? null) ? $data['brands'] : [];

        $clean = [];
        foreach ($brands as $key => $brand) {
            if (!is_array($brand)) {
                continue;
            }
            $file = basename((string) ($brand['file'] ?? ''));
            $name = trim((string) ($brand['name'] ?? ''));
            if ($file === '' || $name === '' || !is_file(self::directory() . '/' . $file)) {
                continue;
            }
            $clean[(string) $key] = [
                'name' => $name,
                'file' => $file,
                'category' => (string) ($brand['category'] ?? ''),
                'source' => (string) ($brand['source'] ?? ''),
                'image_source' => (string) ($brand['image_source'] ?? ''),
            ];
        }

        return self::$brands = $clean;
    }

    /**
     * @return list<array{key: string, name: string, url: string}>
     */
    public static function all(): array
    {
        $result = [];
        foreach (self::raw() as $key => $brand) {
            $result[] = [
                'key' => $key,
                'name' => $brand['name'],
                'url' => self::url($key),
            ];
        }

        usort($result, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $result;
    }

    /**
     * @return array{key: string, name: string, url: string}|null
     */
    public static function find(string $value): ?array
    {
        $normalized = self::normalize($value);
        if ($normalized === '') {
            return null;
        }

        $brands = self::raw();
        if (isset($brands[$normalized])) {
            return self::entry($normalized, $brands[$normalized]);
        }

        $bestKey = null;
        foreach (array_keys($brands) as $key) {
            if ($key !== '' && str_starts_with($normalized, $key . ' ')
                && ($bestKey === null || mb_strlen($key) > mb_strlen($bestKey))) {
                $bestKey = $key;
            }
        }

        return $bestKey !== null ? self::entry($bestKey, $brands[$bestKey]) : null;
    }

    public static function byKey(string $key): ?array
    {
        $brands = self::raw();
        return isset($brands[$key]) ? self::entry($key, $brands[$key]) : null;
    }

    public static function url(string $key): string
    {
        $brands = self::raw();
        $file = isset($brands[$key]) ? self::filePath($brands[$key]['file']) : '';
        $version = $file !== '' && is_file($file) ? (int) filemtime($file) : 0;

        return url('brand-logo.php?b=' . rawurlencode($key) . ($version > 0 ? '&v=' . $version : ''));
    }

    public static function filePath(string $file): string
    {
        return self::directory() . '/' . basename($file);
    }

    public static function directory(): string
    {
        return STORAGE_PATH . '/' . self::DIRECTORY;
    }

    public static function normalize(string $value): string
    {
        $value = mb_strtoupper(trim($value));
        $value = str_replace('&', ' AND ', $value);
        $value = preg_replace('/[^A-Z0-9]+/u', ' ', $value) ?? $value;
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    /**
     * @param array{name: string, file: string, category: string, source: string, image_source: string} $brand
     * @return array{key: string, name: string, url: string}
     */
    private static function entry(string $key, array $brand): array
    {
        return [
            'key' => $key,
            'name' => $brand['name'],
            'url' => self::url($key),
        ];
    }
}
