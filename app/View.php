<?php

declare(strict_types=1);

namespace App;

/**
 * Minimal view renderer: renders a view to a buffer, then wraps it in a layout.
 */
final class View
{
    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = [], string $layout = 'layout'): void
    {
        $viewFile = VIEW_PATH . '/' . $view . '.php';

        if (!is_file($viewFile)) {
            throw new \RuntimeException('View not found: ' . $view);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $layoutFile = VIEW_PATH . '/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            echo $content;

            return;
        }

        require $layoutFile;
    }

    public static function exists(string $view): bool
    {
        return is_file(VIEW_PATH . '/' . $view . '.php');
    }
}
