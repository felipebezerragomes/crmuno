<?php

declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }

    public static function plain(string $content): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        echo $content;
    }

    public static function view(string $view, array $data = [], int $statusCode = 200): void
    {
        http_response_code($statusCode);

        $viewPath = BASE_PATH . '/app/Views/' . $view . '.php';

        if (!is_file($viewPath)) {
            http_response_code(500);
            self::plain('View não encontrada.');

            return;
        }

        $app = require BASE_PATH . '/config/app.php';
        $currentUser = Auth::user();
        $bodyClass = $data['bodyClass'] ?? '';
        $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $flashMessages = Flash::pullAll();
        $showSidebar = $data['showSidebar'] ?? true;
        $title = $data['title'] ?? $app['name'];

        extract($data, EXTR_SKIP);

        require BASE_PATH . '/app/Views/layout/header.php';

        if ($showSidebar) {
            require BASE_PATH . '/app/Views/layout/sidebar.php';
        }

        require $viewPath;
        require BASE_PATH . '/app/Views/layout/footer.php';
    }
}
