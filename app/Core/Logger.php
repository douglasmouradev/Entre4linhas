<?php

declare(strict_types=1);

namespace App\Core;

final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        $dir = __DIR__ . '/../../storage/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $line = sprintf(
            "[%s] ERROR %s %s\n",
            date('Y-m-d H:i:s'),
            $message,
            $context !== [] ? json_encode($context, JSON_UNESCAPED_UNICODE) : ''
        );

        file_put_contents($dir . '/app.log', $line, FILE_APPEND);
    }
}
