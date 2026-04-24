<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        extract($data);
        $viewFile = __DIR__ . '/../Views/' . $template . '.php';

        if (!is_file($viewFile)) {
            http_response_code(404);
            echo 'View não encontrada: ' . htmlspecialchars($template, ENT_QUOTES, 'UTF-8');
            return;
        }

        include __DIR__ . '/../Views/layout/header.php';
        include $viewFile;
        include __DIR__ . '/../Views/layout/footer.php';
    }
}
