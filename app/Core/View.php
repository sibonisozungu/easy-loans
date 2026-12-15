<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /**
     * Render resources/views/{$view}.php inside resources/views/layouts/{$layout}.php.
     * Layouts: 'public' (website, sign-in, registration) and 'app' (signed-in portals).
     */
    public static function render(string $view, array $data = [], string $layout = 'public'): string
    {
        $content = self::capture($view, $data);
        if ($layout === '') {
            return $content;
        }
        return self::capture('layouts/' . $layout, $data + ['content' => $content]);
    }

    private static function capture(string $view, array $data): string
    {
        $file = BASE_PATH . '/resources/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$view}");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
